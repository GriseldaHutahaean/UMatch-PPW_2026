@extends('layouts.customer')

@section('page-title', 'Favorit Saya | UMatch')

@section('customer-content')
<div><p class="text-xs font-bold uppercase tracking-[.16em] text-[#087d83]">Koleksi tersimpan</p><h1 class="mt-1 text-2xl font-extrabold tracking-tight">Favorit saya</h1><p class="mt-2 text-sm text-slate-500">Produk yang kamu simpan untuk dilihat kembali.</p></div>
@if ($products->isEmpty())
    <div class="mt-5 rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-14 text-center"><span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-[#087d83]"><x-icon name="heart" size="22"/></span><h2 class="mt-3 font-bold">Belum ada produk favorit</h2><p class="mt-1 text-sm text-slate-500">Simpan produk dari katalog agar mudah ditemukan lagi.</p><a href="{{ route('customer.products.index') }}" class="mt-4 inline-flex rounded-xl bg-[#087d83] px-4 py-2.5 text-sm font-bold text-white">Jelajahi produk</a></div>
@else
    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">@foreach ($products as $product)<x-customer-product-card :product="$product" :favorite-ids="$products->getCollection()->pluck('product_id')"/>@endforeach</div><div class="mt-6">{{ $products->links() }}</div>
@endif
@endsection
