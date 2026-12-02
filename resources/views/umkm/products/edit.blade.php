@extends('layouts.umkm')

@section('title', 'Edit Produk — UMatch')

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    <div class="flex items-start gap-3">
        <a href="{{ route('umkm.products') }}" class="mt-1 rounded-lg p-1 text-slate-500 hover:bg-slate-100" aria-label="Kembali"><x-icon name="arrow-left" size="20" /></a>
        <div>
            <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Katalog UMKM</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight">Edit Produk</h1>
            <p class="mt-1 text-sm text-slate-500">Perbarui informasi, stok, harga, dan status publikasi produk.</p>
        </div>
    </div>
    @include('components.umkm-product-form', ['product' => $product])
</div>
@endsection
