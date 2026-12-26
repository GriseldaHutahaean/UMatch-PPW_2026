<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerStoreController extends Controller
{
    public function show(Request $request, UmkmProfile $umkm): View
    {
        abort_unless(in_array(mb_strtolower($umkm->status_verifikasi), ['verified', 'disetujui'], true), 404);

        return $this->storefront($request, $umkm);
    }

    public function preview(Request $request): View
    {
        return $this->storefront($request, $request->user()->umkmProfile()->firstOrFail());
    }

    private function storefront(Request $request, UmkmProfile $umkm): View
    {
        $products = $umkm->products()
            ->published()
            ->where('jumlah_stok', '>', 0)
            ->with('category')
            ->orderByDesc('product_id')
            ->paginate(12)
            ->withQueryString();
        $user = $request->user();

        return view('customer.stores.show', [
            'user' => $user,
            'activeRoles' => $this->activeRoles($user),
            'store' => $umkm->load('user'),
            'products' => $products,
            'favoriteIds' => $user->customerProfile?->favorites()->pluck('products.product_id') ?? collect(),
        ]);
    }

    /** @return Collection<int, Role> */
    private function activeRoles(User $user): Collection
    {
        return $user->roles()->whereIn('nama_role', array_keys(config('umatch.roles', [])))->get();
    }
}
