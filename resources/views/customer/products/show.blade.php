@extends('layouts.customer')

@section('page-title', $product->nama_produk.' | UMatch')

@section('customer-content')
<a href="{{ route('customer.products.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-[#087d83]"><x-icon name="arrow-left" size="16"/> Kembali ke Jelajahi</a>
<article class="mt-5 grid gap-6 rounded-3xl border border-slate-100 bg-white p-4 shadow-sm md:grid-cols-2 md:p-6">
    <div class="aspect-square overflow-hidden rounded-2xl bg-gradient-to-br from-teal-50 via-sky-50 to-amber-50">@if ($product->foto)<img src="{{ asset('storage/'.$product->foto) }}" alt="{{ $product->nama_produk }}" class="h-full w-full object-cover">@else<div class="flex h-full items-center justify-center text-[#087d83]/35"><x-icon name="package" size="64"/></div>@endif</div>
    <div class="flex flex-col py-1 md:py-3">
        <p class="text-xs font-bold uppercase tracking-wider text-[#087d83]">{{ $product->category?->nama_kategori ?? 'Produk UMKM' }}</p><h1 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $product->nama_produk }}</h1>
        <p class="mt-3 text-sm text-slate-500">@if($product->umkmProfile)<x-store-logo :store="$product->umkmProfile" class="size-7"/> @endif Dijual oleh <strong class="text-slate-700">{{ $product->umkmProfile?->nama_usaha ?? 'UMKM' }}</strong></p>
        <p class="mt-5 text-2xl font-extrabold text-[#087d83]">Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</p>
        <p class="mt-2 text-sm font-medium text-slate-600">Stok tersedia: {{ number_format($product->jumlah_stok, 0, ',', '.') }} {{ $product->satuan ?? 'unit' }}</p>
        <div class="mt-5 border-t border-slate-100 pt-5"><h2 class="text-sm font-bold">Deskripsi produk</h2><p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $product->deskripsi ?: 'Belum ada deskripsi untuk produk ini.' }}</p></div>
        <div class="mt-auto flex flex-wrap gap-3 pt-7">
            <form action="{{ route('customer.cart.store', $product) }}" method="POST" class="flex flex-1 items-center gap-2">@csrf<label class="sr-only" for="jumlah">Jumlah produk</label><input id="jumlah" type="number" name="jumlah" min="1" max="{{ $product->jumlah_stok }}" value="1" required class="h-12 w-20 rounded-xl border border-slate-200 px-3 text-center text-sm font-semibold"><button type="submit" class="flex h-12 flex-1 items-center justify-center rounded-xl bg-[#087d83] px-4 text-sm font-bold text-white transition hover:bg-[#06696f]">Tambah ke keranjang</button></form>
            <form action="{{ route('customer.favorites.toggle', $product) }}" method="POST">@csrf<button type="submit" class="flex h-12 items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 text-sm font-bold {{ $isFavorite ? 'text-rose-500' : 'text-slate-600' }}"><x-icon name="heart" size="17"/>{{ $isFavorite ? 'Tersimpan' : 'Favorit' }}</button></form>
            @if ($product->umkmProfile?->user)
                <a href="{{ route('chat.start', $product->umkmProfile->user) }}" class="flex h-12 items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 text-sm font-bold text-emerald-800 transition hover:bg-emerald-100"><x-icon name="message-circle" size="17"/>Chat UMKM</a>
            @endif
        </div>
    </div>
</article>
@endsection
