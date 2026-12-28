<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerCartController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $cart = $user->customerProfile?->cart()->with('items.product.umkmProfile')->first();

        return view('customer.cart.index', [
            'user' => $user,
            'activeRoles' => $this->activeRoles($user),
            'cart' => $cart,
            'subtotal' => $cart?->items->sum(fn ($item) => $item->jumlah * (float) $item->product->harga) ?? 0,
            'itemCount' => $cart?->items->sum('jumlah') ?? 0,
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate(['jumlah' => ['sometimes', 'integer', 'min:1']]);
        $quantity = $validated['jumlah'] ?? 1;
        $profile = $request->user()->customerProfile;
        abort_if($profile === null, 403);

        DB::transaction(function () use ($profile, $product, $quantity): void {
            $cart = $profile->cart()->firstOrCreate([], ['tanggal_dibuat' => now()]);
            $cart = $profile->cart()->lockForUpdate()->firstOrFail();
            $lockedProduct = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();

            if (! Product::query()->availableForCustomers()->whereKey($lockedProduct->getKey())->exists()) {
                throw ValidationException::withMessages(['product' => 'Produk ini sudah tidak tersedia.']);
            }

            $existingItem = $cart->items()->where('product_id', $lockedProduct->getKey())->first();
            $newQuantity = ($existingItem?->jumlah ?? 0) + $quantity;

            if ($newQuantity > $lockedProduct->jumlah_stok) {
                throw ValidationException::withMessages(['jumlah' => 'Jumlah melebihi stok yang tersedia.']);
            }

            DB::table('cart_items')->updateOrInsert(
                ['cart_id' => $cart->getKey(), 'product_id' => $lockedProduct->getKey()],
                ['jumlah' => $newQuantity],
            );
        });

        return back()->with('status', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate(['jumlah' => ['required', 'integer', 'min:1']]);
        $profile = $request->user()->customerProfile;
        abort_if($profile === null, 403);

        DB::transaction(function () use ($profile, $product, $validated): void {
            $cart = $profile->cart()->lockForUpdate()->firstOrFail();
            abort_unless($cart->items()->where('product_id', $product->getKey())->exists(), 404);
            $lockedProduct = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();

            if (! Product::query()->availableForCustomers()->whereKey($lockedProduct->getKey())->exists()) {
                throw ValidationException::withMessages(['product' => 'Produk ini sudah tidak tersedia.']);
            }

            if ($validated['jumlah'] > $lockedProduct->jumlah_stok) {
                throw ValidationException::withMessages(['jumlah' => 'Jumlah melebihi stok yang tersedia.']);
            }

            DB::table('cart_items')
                ->where('cart_id', $cart->getKey())
                ->where('product_id', $lockedProduct->getKey())
                ->update(['jumlah' => $validated['jumlah']]);
        });

        return back()->with('status', 'Jumlah produk di keranjang diperbarui.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $cart = $request->user()->customerProfile?->cart;
        abort_if($cart === null, 404);

        $deleted = DB::table('cart_items')
            ->where('cart_id', $cart->getKey())
            ->where('product_id', $product->getKey())
            ->delete();

        abort_if($deleted === 0, 404);

        return back()->with('status', 'Produk dihapus dari keranjang.');
    }

    /** @return Collection<int, Role> */
    private function activeRoles(User $user): Collection
    {
        return $user->roles()->whereIn('nama_role', array_keys(config('umatch.roles', [])))->get();
    }
}
