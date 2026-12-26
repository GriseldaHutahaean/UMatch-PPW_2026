<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\AdminNotificationService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'metode' => ['required', 'string', Rule::in(['transfer_bank', 'e_wallet'])],
            'hasil_simulasi' => ['required', 'string', Rule::in(['berhasil', 'gagal'])],
            'alamat_pengiriman' => ['required', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $profile = $user->customerProfile;
        abort_if($profile === null, 403);

        if ($validated['hasil_simulasi'] === 'gagal') {
            $notification = new UserNotification;
            $notification->user_id = $user->getKey();
            $notification->jenis = 'pembayaran';
            $notification->judul = 'Pembayaran gagal';
            $notification->isi = 'Pembayaran simulasi belum berhasil. Pesanan belum dibuat dan isi keranjang tetap tersimpan.';
            $notification->status_baca = false;
            $notification->waktu = now();
            $notification->save();

            app(AdminNotificationService::class)->notifyAdmins(
                jenis: 'transaksi_gagal',
                judul: 'Pembayaran checkout gagal',
                isi: "Simulasi pembayaran oleh {$user->nama} gagal diproses.",
                senderRole: 'customer',
                targetUrl: route('admin.transactions'),
            );

            return redirect()->route('customer.checkout.create')->withInput()
                ->withErrors(['pembayaran' => 'Pembayaran simulasi gagal. Coba kembali atau pilih metode lain.']);
        }

        $createdOrders = DB::transaction(function () use ($profile, $user, $validated): array {
            $cart = $profile->cart()->lockForUpdate()->firstOrFail();
            $cartItems = $cart->items()->orderBy('product_id')->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Keranjang kosong. Tambahkan produk sebelum checkout.']);
            }

            $itemsBySeller = [];

            foreach ($cartItems as $cartItem) {
                $product = Product::query()->whereKey($cartItem->product_id)->lockForUpdate()->first();

                if ($product === null || ! Product::query()->availableForCustomers()->whereKey($cartItem->product_id)->exists()) {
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

            foreach ($itemsBySeller as $sellerId => $sellerItems) {
                $total = collect($sellerItems)->sum(fn (array $item) => $item['quantity'] * (float) $item['product']->harga);
                $order = new Order;
                $order->customer_profile_id = $profile->getKey();
                $order->umkm_profile_id = $sellerId;
                $order->tanggal_pesanan = now();
                $order->total = $total;
                $order->status_pesanan = 'baru';
                $order->alamat_pengiriman = $validated['alamat_pengiriman'];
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
                $payment->metode = $validated['metode'];
                $payment->jumlah_bayar = $total;
                $payment->status_bayar = 'berhasil';
                $payment->tanggal_bayar = now();
                $payment->save();

                $seller = $sellerItems[0]['product']->umkmProfile;
                if ($seller?->user_id !== null) {
                    $notification = new UserNotification;
                    $notification->user_id = $seller->user_id;
                    $notification->jenis = 'pesanan';
                    $notification->judul = 'Pesanan baru';
                    $notification->isi = 'Pesanan #'.$order->getKey().' dari '.$user->nama.' menunggu diproses.';
                    $notification->status_baca = false;
                    $notification->waktu = now();
                    $notification->save();
                }

                $orders[] = $order;
            }

            DB::table('cart_items')->where('cart_id', $cart->getKey())->delete();

            return $orders;
        });

        return redirect()->route('customer.orders.show', $createdOrders[0]->getKey())
            ->with('status', 'Pembayaran simulasi berhasil dan pesananmu sudah dikirim ke UMKM.');
    }

    /** @return Collection<int, Role> */
    private function activeRoles(User $user): Collection
    {
        return $user->roles()->whereIn('nama_role', array_keys(config('umatch.roles', [])))->get();
    }
}
