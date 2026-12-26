@extends('layouts.customer')

@section('page-title', 'Beranda Customer | UMatch')

@section('customer-content')
<section class="overflow-hidden rounded-[28px] bg-gradient-to-r from-[#08a88f] via-[#078b91] to-[#0d4d96] px-6 py-8 text-white sm:px-9 sm:py-10">
    <p class="text-sm font-semibold text-white/80">Selamat datang kembali, {{ $user->nama }}</p>
    <h1 class="mt-2 max-w-2xl text-3xl font-extrabold tracking-tight sm:text-4xl">Temukan Produk Lokal Favoritmu</h1>
    <p class="mt-3 max-w-xl text-sm leading-6 text-white/80">Jelajahi produk pilihan dari UMKM Indonesia dan temukan sesuatu yang tepat untukmu.</p>
    <a href="{{ route('customer.products.index') }}" class="mt-6 inline-flex items-center gap-2 rounded-full bg-white px-5 py-3 text-sm font-bold text-[#087d83] transition hover:bg-teal-50">Jelajahi produk <x-icon name="arrow-right" size="17"/></a>
</section>

<section class="mt-6 grid grid-cols-2 gap-3 xl:grid-cols-4">
    @foreach ([['Total pesanan',$totalOrders,'clipboard'],['Sedang diproses',$processingOrders,'package'],['Pesanan selesai',$completedOrders,'check'],['Produk di keranjang',$cartCount,'shopping-bag']] as [$label,$value,$icon])
        <article class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm sm:p-5"><div class="flex items-center justify-between gap-2"><p class="text-xs font-medium text-slate-500 sm:text-sm">{{ $label }}</p><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-[#087d83]"><x-icon :name="$icon" size="18"/></span></div><p class="mt-3 text-2xl font-extrabold tracking-tight">{{ number_format($value, 0, ',', '.') }}</p></article>
    @endforeach
</section>

@if (($activePromotions ?? collect())->isNotEmpty())
<section class="mt-6 rounded-2xl border border-teal-100 bg-white p-4 shadow-sm sm:p-5">
    <div class="flex items-center justify-between gap-2">
        <div><p class="text-xs font-bold uppercase tracking-wider text-[#087d83]">Promo aktif</p><h2 class="mt-0.5 text-base font-extrabold">Penawaran spesial untuk kamu</h2></div>
    </div>
    <div class="mt-3 grid gap-3 sm:grid-cols-3">
        @foreach ($activePromotions as $promo)
            <div class="rounded-xl border border-slate-100 bg-teal-50/50 p-3.5">
                <span class="inline-block rounded-full bg-white px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#087d83]">{{ str_replace('_', ' ', $promo->jenis ?? 'promo') }}</span>
                <p class="mt-2 font-extrabold text-slate-900">{{ $promo->judul }}</p>
                <p class="mt-1 text-xs font-bold text-[#087d83]">Diskon {{ rtrim(rtrim(number_format((float) $promo->diskon, 2, ',', '.'), '0'), ',') }}% · s/d {{ $promo->tanggal_selesai?->format('d M Y') }}</p>
            </div>
        @endforeach
    </div>
</section>
@endif

<section class="mt-9">
    <div class="flex flex-wrap items-end justify-between gap-2"><div><p class="text-xs font-bold uppercase tracking-[.16em] text-[#087d83]">Dipilih dari katalog</p><h2 class="mt-1 text-xl font-extrabold">Produk terbaru</h2></div><a href="{{ route('customer.products.index') }}" class="text-sm font-bold text-[#087d83] hover:underline">Lihat semua</a></div>
    @if ($recentProducts->isEmpty())
        <div class="mt-4 rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-12 text-center"><span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-[#087d83]"><x-icon name="package" size="23"/></span><h3 class="mt-3 font-bold">Produk belum tersedia</h3><p class="mt-1 text-sm text-slate-500">Produk UMKM yang aktif akan muncul di sini setelah tersedia di katalog.</p></div>
    @else
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">@foreach ($recentProducts as $product)<x-customer-product-card :product="$product" :favorite-ids="$favoriteIds"/>@endforeach</div>
    @endif
</section>

<section class="mt-8 grid gap-4 xl:grid-cols-2">
    <a href="{{ route('customer.orders.index') }}" class="flex items-center justify-between gap-4 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm transition hover:border-teal-100"><div><p class="text-xs font-bold uppercase tracking-wider text-[#087d83]">Pantau belanja</p><h2 class="mt-1 font-extrabold">Pesanan saya</h2><p class="mt-1 text-sm text-slate-500">Lihat status dan detail pesananmu.</p></div><span class="flex h-10 w-10 items-center justify-center rounded-full bg-teal-50 text-[#087d83]"><x-icon name="arrow-right" size="18"/></span></a>
    <a href="{{ route('customer.profile.edit') }}" class="flex items-center justify-between gap-4 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm transition hover:border-teal-100"><div><p class="text-xs font-bold uppercase tracking-wider text-[#087d83]">Akun kamu</p><h2 class="mt-1 font-extrabold">Profil customer</h2><p class="mt-1 text-sm text-slate-500">{{ $profile?->kota ?: 'Lengkapi alamat dan kota pengiriman.' }}</p></div><span class="flex h-10 w-10 items-center justify-center rounded-full bg-teal-50 text-[#087d83]"><x-icon name="user" size="18"/></span></a>
</section>

<section class="mt-8 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6">
    <div class="flex items-center justify-between gap-2"><div><p class="text-xs font-bold uppercase tracking-wider text-[#087d83]">Aktivitas akun</p><h2 class="mt-1 text-lg font-extrabold">Notifikasi terbaru</h2></div><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">{{ $unreadNotifications }} belum dibaca</span></div>
    @forelse ($recentNotifications as $notification)<article class="mt-4 border-t border-slate-100 pt-4"><div class="flex items-start justify-between gap-3"><h3 class="text-sm font-bold">{{ $notification->judul }}</h3><time class="shrink-0 text-[11px] text-slate-400">{{ \Illuminate\Support\Carbon::parse($notification->waktu)->format('d M Y, H:i') }}</time></div><p class="mt-1 text-sm leading-5 text-slate-500">{{ $notification->isi }}</p></article>@empty<p class="mt-4 border-t border-slate-100 pt-4 text-sm text-slate-500">Belum ada notifikasi.</p>@endforelse
</section>
@endsection
