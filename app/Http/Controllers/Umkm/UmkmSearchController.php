<?php

namespace App\Http\Controllers\Umkm;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class UmkmSearchController extends Controller
{
    public function index(Request $request): View
    {
        $profile = $request->user()->umkmProfile;
        abort_unless($profile, 403, 'Profil UMKM belum tersedia.');

        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = trim($validated['q'] ?? '');
        $pattern = '%'.$term.'%';
        $products = collect();
        $orders = collect();
        $transactions = collect();
        $offers = collect();

        if ($term !== '') {
            $products = $profile->products()
                ->with('category')
                ->where(function (Builder $query) use ($pattern): void {
                    $query->where('nama_produk', 'like', $pattern)
                        ->orWhere('deskripsi', 'like', $pattern)
                        ->orWhereHas('category', fn (Builder $categoryQuery): Builder => $categoryQuery->where('nama_kategori', 'like', $pattern));
                })
                ->latest('product_id')
                ->limit(10)
                ->get();

            $orders = $profile->orders()
                ->with('customerProfile.user')
                ->where(function (Builder $query) use ($pattern): void {
                    $query->where('status_pesanan', 'like', $pattern)
                        ->orWhere('order_id', 'like', $pattern)
                        ->orWhereHas('customerProfile.user', fn (Builder $userQuery): Builder => $userQuery
                            ->where('nama', 'like', $pattern)
                            ->orWhere('email', 'like', $pattern));
                })
                ->latest('tanggal_pesanan')
                ->limit(10)
                ->get();

            $transactions = $profile->financialTransactions()
                ->with('category')
                ->where(function (Builder $query) use ($pattern): void {
                    $query->where('deskripsi', 'like', $pattern)
                        ->orWhereHas('category', fn (Builder $categoryQuery): Builder => $categoryQuery->where('nama_kategori', 'like', $pattern));
                })
                ->latest('tanggal')
                ->limit(10)
                ->get();

            $offers = $profile->investmentOffers()
                ->with('investorProfile.user')
                ->where(function (Builder $query) use ($pattern): void {
                    $query->where('status_penawaran', 'like', $pattern)
                        ->orWhere('skema_investasi', 'like', $pattern)
                        ->orWhereHas('investorProfile.user', fn (Builder $userQuery): Builder => $userQuery
                            ->where('nama', 'like', $pattern)
                            ->orWhere('email', 'like', $pattern));
                })
                ->latest('tanggal_pengajuan')
                ->limit(10)
                ->get();
        }

        return view('umkm.search', compact('term', 'products', 'orders', 'transactions', 'offers'));
    }
}
