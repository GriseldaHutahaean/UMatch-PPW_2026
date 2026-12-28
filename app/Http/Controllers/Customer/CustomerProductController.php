<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $categoryId = $request->integer('category');
        $sort = $request->string('sort')->toString();

        $products = Product::query()->availableForCustomers()->with(['category', 'umkmProfile']);

        if ($search !== '') {
            $products->where(function ($query) use ($search): void {
                $query->where('nama_produk', 'like', '%'.$search.'%')
                    ->orWhere('deskripsi', 'like', '%'.$search.'%')
                    ->orWhereHas('umkmProfile', fn ($sellerQuery) => $sellerQuery->where('nama_usaha', 'like', '%'.$search.'%'));
            });
        }

        if ($categoryId > 0) {
            $products->where('category_id', $categoryId);
        }

        match ($sort) {
            'price_asc' => $products->orderBy('harga')->orderBy('product_id'),
            'price_desc' => $products->orderByDesc('harga')->orderByDesc('product_id'),
            default => $products->orderByDesc('product_id'),
        };

        $user = $request->user();

        return view('customer.products.index', [
            'user' => $user,
            'activeRoles' => $this->activeRoles($user),
            'categories' => ProductCategory::query()->orderBy('nama_kategori')->get(),
            'products' => $products->paginate(12)->withQueryString(),
            'favoriteIds' => $user->customerProfile?->favorites()->pluck('products.product_id') ?? collect(),
            'search' => $search,
            'categoryId' => $categoryId,
            'sort' => $sort,
        ]);
    }

    public function show(Request $request, Product $product): View
    {
        abort_unless(Product::query()->availableForCustomers()->whereKey($product->getKey())->exists(), 404);

        $user = $request->user();

        return view('customer.products.show', [
            'user' => $user,
            'activeRoles' => $this->activeRoles($user),
            'product' => $product->load(['category', 'umkmProfile']),
            'isFavorite' => $user->customerProfile?->favorites()->whereKey($product->getKey())->exists() ?? false,
        ]);
    }

    /** @return Collection<int, Role> */
    private function activeRoles(User $user): Collection
    {
        return $user->roles()->whereIn('nama_role', array_keys(config('umatch.roles', [])))->get();
    }
}
