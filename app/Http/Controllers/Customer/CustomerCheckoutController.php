<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Services\Api\Midtrans\MidtransGateway;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerCheckoutController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $profile = $user->customerProfile;
        abort_if($profile === null, 403);

        $cart = $profile->cart()->with('items.product.umkmProfile')->first();

        if ($cart === null || $cart->items->isEmpty()) {
            return redirect()->route('customer.cart.index')->with('status', 'Keranjang masih kosong.');
        }

        return view('customer.checkout', [
            'user' => $user,
            'activeRoles' => $this->activeRoles($user),
            'cart' => $cart,
            'subtotal' => $cart->items->sum(fn ($item) => $item->jumlah * (float) $item->product->harga),
            'shippingAddress' => old('alamat_pengiriman', $profile->alamat),
        ]);
    }

    public function store(Request $request, MidtransGateway $gateway): RedirectResponse
    {
        $validated = $request->validate([
            'fulfillment' => ['sometimes', 'array'],
            'fulfillment.*' => ['in:delivery,pickup'],
            'alamat_pengiriman' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $profile = $user->customerProfile;
        abort_if($profile === null, 403);

        $createdOrders = DB::transaction(function () use ($profile, $gateway, $validated): array {
            $cart = $profile->cart()->lockForUpdate()->firstOrFail();
            $cartItems = $cart->items()->orderBy('product_id')->lockForUpdate()->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Keranjang kosong. Tambahkan produk sebelum checkout.']);
            }

            $products = Product::query()->availableForCustomers()
                ->whereKey($cartItems->pluck('product_id')->all())
                ->orderBy('product_id')->lockForUpdate()->get()->keyBy('product_id');
            $itemsBySeller = [];
            foreach ($cartItems as $cartItem) {
                $product = $products->get($cartItem->product_id);
                if ($product === null) {
                    throw ValidationException::withMessages(['cart' => 'Ada produk di keranjang yang sudah tidak tersedia. Periksa kembali keranjangmu.']);
                }

                if ($cartItem->jumlah > $product->jumlah_stok) {
                    throw ValidationException::withMessages(['cart' => 'Stok '.$product->nama_produk.' tidak mencukupi untuk jumlah yang dipilih.']);
                }

                $itemsBySeller[$product->umkm_profile_id][] = [
                    'product' => $product,
                    'quantity' => (int) $cartItem->jumlah,
                ];
            }

            $orders = [];

            ksort($itemsBySeller);
            $shops = UmkmProfile::query()->whereKey(array_keys($itemsBySeller))
                ->orderBy('umkm_profile_id')->lockForUpdate()->get()->keyBy('umkm_profile_id');
            foreach ($itemsBySeller as $sellerId => $sellerItems) {
                $total = collect($sellerItems)->sum(fn (array $item) => $item['quantity'] * (float) $item['product']->harga);
                $shop = $shops->get($sellerId);
                $ops = $shop->store_settings['operasional'] ?? [];
                $mode = $ops['pemenuhan'] ?? 'delivery';
                $chosen = $validated['fulfillment'][$sellerId] ?? ($mode === 'pickup' ? 'pickup' : 'delivery');
                if (! $shop->isOpenForCheckout() || ($mode !== 'keduanya' && $chosen !== $mode)) {
                    throw ValidationException::withMessages(['cart' => 'Toko tutup atau metode pemenuhan tidak tersedia.']);
                }
                if ($total < ($ops['minimum'] ?? 0)) {
                    throw ValidationException::withMessages(['cart' => 'Minimum pembelian '.$shop->nama_usaha.' belum tercapai.']);
                }
                $address = $chosen === 'pickup' ? (($shop->store_settings['alamat']['pickup_sama'] ?? true) ? $shop->alamat_usaha : ($shop->store_settings['alamat']['pickup'] ?? null)) : ($validated['alamat_pengiriman'] ?? null);
                if (blank($address)) {
                    throw ValidationException::withMessages(['alamat_pengiriman' => 'Alamat pengiriman atau pengambilan belum lengkap.']);
                }
                $fee = $chosen === 'delivery' ? (int) ($ops['ongkir'] ?? 0) : 0;
                $total += $fee;
                $order = new Order;
                $order->fulfillment_method = $chosen;
                $order->shipping_fee = $fee;
                $order->customer_profile_id = $profile->getKey();
                $order->umkm_profile_id = $sellerId;
                $order->tanggal_pesanan = now();
                $order->total = $total;
                $order->status_pesanan = 'menunggu_pembayaran';
                $order->alamat_pengiriman = $address;
                $order->save();

                foreach ($sellerItems as $sellerItem) {
                    DB::table('order_items')->insert([
                        'order_id' => $order->getKey(),
                        'product_id' => $sellerItem['product']->getKey(),
                        'jumlah' => $sellerItem['quantity'],
                        'harga_saat_pesan' => $sellerItem['product']->harga,
                    ]);
                    $sellerItem['product']->decrement('jumlah_stok', $sellerItem['quantity']);
                }

                $payment = new Payment;
                $payment->order_id = $order->getKey();
                if ($total < 1 || floor($total) != $total) {
                    throw ValidationException::withMessages(['pembayaran' => 'Total harus berupa rupiah bulat positif.']);
                }
                $payment->metode = 'midtrans';
                $payment->jumlah_bayar = $total;
                $payment->status_bayar = 'pending';
                $payment->gateway_order_id = (string) Str::uuid();
                $snap = $gateway->create($payment);
                $payment->snap_url = $snap->redirect_url;
                $payment->snap_token = $snap->token;
                $payment->save();
                $order->setRelation('payment', $payment);
                $orders[] = $order;
            }

            DB::table('cart_items')->where('cart_id', $cart->getKey())->whereIn('product_id', $cartItems->pluck('product_id'))->delete();

            return $orders;
        });

        return redirect()->away($createdOrders[0]->payment->snap_url);
    }

    /** @return Collection<int, Role> */
    private function activeRoles(User $user): Collection
    {
        return $user->roles()->whereIn('nama_role', array_keys(config('umatch.roles', [])))->get();
    }
}
