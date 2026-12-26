@extends('layouts.customer')

@section('page-title', $store->nama_usaha.' | UMatch')

@section('customer-content')
<section class="rounded-3xl border border-emerald-100 bg-gradient-to-br from-emerald-50 via-white to-teal-50 p-6 shadow-sm sm:p-8">
    @if($banner=$store->store_settings['banner']??null)<img src="{{ Storage::disk(config('filesystems.store_media'))->url($banner) }}" alt="" onerror="this.hidden=true" class="mb-4 h-32 w-full rounded-xl object-cover">@endif
    <x-store-logo :store="$store" class="size-12"/>
    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.16em] text-[#087d83]">Profil toko UMKM</p>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $store->nama_usaha }}</h1>
            <p class="mt-2 text-sm text-slate-500">{{ $store->kategori_usaha }} · {{ $store->deskripsi ?: 'Usaha lokal di UMatch.' }}</p>
        </div>
                <div class="text-sm text-slate-600"><p>{{ $store->status_verifikasi }} · {{ $store->isOpenForCheckout()?'Buka':'Tutup' }}</p>
            @if ($store->store_settings['alamat']['lokasi_publik']??false){{ $store->store_settings['alamat']['kota'] }} · {{ $store->store_settings['alamat']['provinsi'] }}@endif
            @foreach($store->store_settings['operasional']['jam']??[] as $day=>$hours)
                <p>{{ $day }}: {{ $hours['aktif']?$hours['buka'].'–'.$hours['tutup']:'Tutup' }}</p>
            @endforeach
        </div>
        @if ($store->user && $store->user_id!==auth()->id())
            <a href="{{ route('chat.start', $store->user) }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white transition hover:bg-emerald-800"><x-icon name="message-circle" size="17" /> Hubungi UMKM</a>
        @endif
    </div>
</section>

<div class="mt-6 flex items-end justify-between gap-3">
    <div><p class="text-xs font-bold uppercase tracking-[.16em] text-[#087d83]">Katalog toko</p><h2 class="mt-1 text-xl font-extrabold">Produk aktif</h2></div>
    <p class="text-xs text-slate-500">{{ $products->total() }} produk tersedia</p>
</div>

@if ($products->isEmpty())
    <div class="mt-5 rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-14 text-center text-sm text-slate-500">Belum ada produk aktif dari toko ini.</div>
@else
    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">@foreach ($products as $product)<x-customer-product-card :product="$product" :favorite-ids="$favoriteIds" />@endforeach</div>
    <div class="mt-6">{{ $products->links() }}</div>
@endif
@endsection
