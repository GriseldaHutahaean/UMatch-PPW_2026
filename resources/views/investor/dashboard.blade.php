@extends('layouts.investor')

@section('title', 'Dashboard Investor — UMatch')

@php
    $offerStatuses = [
        'menunggu' => ['label' => 'Menunggu', 'class' => 'bg-[#FFFBEB] text-[#D97706]'],
        'diterima' => ['label' => 'Diterima', 'class' => 'bg-[#ECFDF5] text-[#10B981]'],
        'ditolak' => ['label' => 'Ditolak', 'class' => 'bg-[#FEF2F2] text-[#EF4444]'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'bg-gray-100 text-gray-500'],
    ];
    $cardClass = 'rounded-2xl border border-[#F1F5F9] bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6';
    $menuClass = 'flex min-h-28 flex-col items-center justify-center gap-3 rounded-2xl border border-gray-100 p-4 text-center transition hover:-translate-y-0.5 hover:border-blue-200 hover:bg-blue-50/40 hover:shadow-sm';
@endphp

@section('content')
<div class="mx-auto max-w-7xl space-y-7">
    <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900">Dashboard Investor</h1>
            <p class="mt-0.5 text-sm text-gray-400">{{ $user->nama }} <span aria-hidden="true">•</span> {{ $today }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($riskProfile)
                <span class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600">Profil Risiko: {{ $riskProfile }}</span>
            @endif
        </div>
    </section>

    <div class="grid grid-cols-1 items-start gap-7 lg:grid-cols-3">
    <section class="{{ $cardClass }} lg:col-span-2">
        <div class="flex items-center justify-between">
            <div><h2 class="text-base font-bold text-gray-900">Tawaran Investasi Terbaru</h2><p class="mt-1 text-xs text-gray-400">Status tawaran yang kamu kirim ke UMKM</p></div>
            <a href="{{ route('investor.offers') }}" class="text-xs font-semibold text-[#1E4E8C] hover:underline">Lihat Semua</a>
        </div>
        <div class="mt-5 space-y-2">
            @forelse ($offers as $offer)
                @php($offerStatus = $offerStatuses[$offer->status_penawaran] ?? ['label' => ucfirst($offer->status_penawaran), 'class' => 'bg-gray-100 text-gray-600'])
                <a href="{{ route('investor.offers') }}" class="flex items-center justify-between gap-3 rounded-xl px-2 py-2.5 transition hover:bg-gray-50">
                    <div class="min-w-0"><p class="truncate text-sm font-semibold text-gray-900">{{ $offer->umkmProfile->nama_usaha }}</p><p class="mt-1 text-xs text-gray-400">Rp {{ number_format((float) $offer->jumlah_penawaran, 0, ',', '.') }} <span aria-hidden="true">•</span> {{ $offer->skema_investasi }} <span aria-hidden="true">•</span> {{ $offer->tanggal_pengajuan->format('d M Y') }}</p></div>
                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $offerStatus['class'] }}">{{ $offerStatus['label'] }}</span>
                </a>
            @empty
                <div class="rounded-xl border border-dashed border-gray-200 px-4 py-8 text-center">
                    <p class="text-sm font-semibold text-gray-700">Belum ada tawaran investasi</p>
                    <p class="mt-1 text-xs text-gray-400">Pilih UMKM yang membuka pendanaan, lalu kirim tawaran pertamamu.</p>
                    <a href="{{ route('investor.explore') }}" class="mt-4 inline-flex rounded-xl bg-[#1E4E8C] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#173F73]">Jelajahi UMKM</a>
                </div>
            @endforelse
        </div>
    </section>

    <section class="{{ $cardClass }}">
        <h2 class="mb-5 text-base font-bold text-gray-900">Menu</h2>
        <div class="grid grid-cols-2 gap-3">
            @foreach ($menus as $menu)
                @if (isset($menu['route']))
                    <a href="{{ route($menu['route']) }}" class="{{ $menuClass }} {{ $loop->last && $loop->count % 2 === 1 ? 'col-span-2' : '' }}"><span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $menu['iconClass'] }}"><x-icon name="{{ $menu['icon'] }}" size="18" /></span><span class="text-xs font-medium text-gray-700">{{ $menu['label'] }}</span></a>
                @else
                    <button type="button" data-toast="{{ $menu['label'] }} akan segera tersedia" class="{{ $menuClass }} {{ $loop->last && $loop->count % 2 === 1 ? 'col-span-2' : '' }}"><span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $menu['iconClass'] }}"><x-icon name="{{ $menu['icon'] }}" size="18" /></span><span class="text-xs font-medium text-gray-700">{{ $menu['label'] }}</span></button>
                @endif
            @endforeach
        </div>
    </section>
    </div>
</div>
@endsection
