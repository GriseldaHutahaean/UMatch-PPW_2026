<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerFavoriteController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $profile = $user->customerProfile;
        $products = $profile === null
            ? Product::query()->whereRaw('1 = 0')->paginate(12)
            : $profile->favorites()->with(['category', 'umkmProfile'])
                ->orderByDesc('favorites.waktu_ditambahkan')->paginate(12);

        return view('customer.favorites.index', [
            'user' => $user,
            'activeRoles' => $this->activeRoles($user),
            'products' => $products,
        ]);
    }

    public function toggle(Request $request, Product $product): RedirectResponse
    {
        abort_unless(Product::query()->availableForCustomers()->whereKey($product->getKey())->exists(), 404);

        $profile = $request->user()->customerProfile;
        abort_if($profile === null, 403);

        $favorite = $profile->favorites()->whereKey($product->getKey())->exists();

        if ($favorite) {
            $profile->favorites()->detach($product->getKey());

            return back()->with('status', 'Produk dihapus dari favorit.');
        }

        $profile->favorites()->attach($product->getKey(), ['waktu_ditambahkan' => now()]);

        return back()->with('status', 'Produk disimpan ke favorit.');
    }

    /** @return Collection<int, Role> */
    private function activeRoles(User $user): Collection
    {
        return $user->roles()->whereIn('nama_role', array_keys(config('umatch.roles', [])))->get();
    }
}
