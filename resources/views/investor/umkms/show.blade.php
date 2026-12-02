@extends('layouts.investor')

@section('title', $umkm->nama_usaha.' — UMatch')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <a href="{{ route('investor.explore') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-emerald-700"><x-icon name="arrow-left" size="16" /> Kembali ke Jelajahi UMKM</a>
    <section class="rounded-3xl border border-emerald-100 bg-gradient-to-br from-emerald-50 via-white to-teal-50 p-6 shadow-sm sm:p-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Profil UMKM terverifikasi</p>
                <h1 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $umkm->nama_usaha }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-gray-600">{{ $umkm->deskripsi ?: 'Profil usaha belum memiliki deskripsi.' }}</p>
                <p class="mt-3 text-xs text-gray-500">{{ $umkm->kategori_usaha }}@if ($umkm->alamat_usaha) · {{ $umkm->alamat_usaha }}@endif</p>
            </div>
            @if ($umkm->user)
                <a href="{{ route('chat.start', $umkm->user) }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white transition hover:bg-emerald-800"><x-icon name="message-circle" size="17" /> Hubungi UMKM</a>
            @endif
        </div>
    </section>

    <section>
        <div class="flex items-end justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Katalog usaha</p><h2 class="mt-1 text-xl font-extrabold">Produk aktif</h2></div><p class="text-xs text-gray-500">{{ $products->count() }} produk</p></div>
        @if ($products->isEmpty())
            <div class="mt-4 rounded-2xl border border-dashed border-gray-200 bg-white p-10 text-center text-sm text-gray-500">Belum ada produk aktif yang dipublikasikan.</div>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($products as $product)
                    <article class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                        <div class="aspect-[4/3] overflow-hidden bg-gradient-to-br from-emerald-50 via-teal-50 to-amber-50">@if ($product->foto)<img src="{{ asset('storage/'.$product->foto) }}" alt="{{ $product->nama_produk }}" class="h-full w-full object-cover">@else<div class="flex h-full items-center justify-center text-emerald-700/30"><x-icon name="package" size="42" /></div>@endif</div>
                        <div class="p-4"><p class="text-[11px] font-semibold text-emerald-700">{{ $product->category?->nama_kategori ?? 'Produk' }}</p><h3 class="mt-1 text-sm font-extrabold">{{ $product->nama_produk }}</h3><p class="mt-2 text-sm font-extrabold text-emerald-700">Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</p><p class="mt-1 text-xs text-gray-500">{{ $product->jumlah_stok > 0 ? 'Tersedia' : 'Pre-order / stok habis' }} · {{ $product->satuan ?? 'unit' }}</p><p class="mt-3 line-clamp-3 text-xs leading-5 text-gray-600">{{ $product->deskripsi ?: 'Belum ada deskripsi produk.' }}</p></div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
