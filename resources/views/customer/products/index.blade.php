@extends('layouts.customer')

@section('page-title', 'Jelajahi Produk | UMatch')

@section('customer-content')
<div><p class="text-xs font-bold uppercase tracking-[.16em] text-[#087d83]">Marketplace UMatch</p><h1 class="mt-1 text-2xl font-extrabold tracking-tight">Jelajahi produk</h1><p class="mt-2 text-sm text-slate-500">Produk aktif dari UMKM, langsung dari katalog.</p></div>

<form action="{{ route('customer.products.index') }}" method="GET" class="mt-5 grid gap-3 rounded-2xl border border-slate-100 bg-white p-4 shadow-sm sm:grid-cols-[minmax(0,1fr)_190px_170px_auto]">
    <label class="relative"><span class="sr-only">Cari produk</span><x-icon name="search" size="17" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"/><input type="search" name="q" value="{{ $search }}" placeholder="Cari nama produk atau UMKM" class="h-11 w-full rounded-xl border border-slate-200 pl-10 pr-3 text-sm outline-none focus:border-[#0aa995] focus:ring-4 focus:ring-teal-50"></label>
    <label><span class="sr-only">Kategori</span><select name="category" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-600 outline-none focus:border-[#0aa995]"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->category_id }}" @selected($categoryId === $category->category_id)>{{ $category->nama_kategori }}</option>@endforeach</select></label>
    <label><span class="sr-only">Urutkan produk</span><select name="sort" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-600 outline-none focus:border-[#0aa995]"><option value="latest" @selected($sort === '' || $sort === 'latest')>Terbaru</option><option value="price_asc" @selected($sort === 'price_asc')>Harga terendah</option><option value="price_desc" @selected($sort === 'price_desc')>Harga tertinggi</option></select></label>
    <button type="submit" class="h-11 rounded-xl bg-[#087d83] px-5 text-sm font-bold text-white transition hover:bg-[#06696f]">Terapkan</button>
</form>

@if ($products->isEmpty())
    <div class="mt-5 rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-14 text-center"><span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-[#087d83]"><x-icon name="search" size="22"/></span><h2 class="mt-3 font-bold">Produk tidak ditemukan</h2><p class="mt-1 text-sm text-slate-500">Coba kata kunci atau kategori lain, atau cek kembali nanti.</p></div>
@else
    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">@foreach ($products as $product)<x-customer-product-card :product="$product" :favorite-ids="$favoriteIds"/>@endforeach</div>
    <div class="mt-6">{{ $products->links() }}</div>
@endif
@endsection
