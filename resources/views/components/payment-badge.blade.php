@props(['status'])
@php
    [$label, $color] = match ($status) {
        'berhasil' => ['Pembayaran berhasil', 'bg-emerald-50 text-emerald-800'],
        'pending' => ['Menunggu pembayaran', 'bg-amber-50 text-amber-800'],
        'gagal' => ['Pembayaran gagal', 'bg-red-50 text-red-700'],
        'kedaluwarsa' => ['Pembayaran kedaluwarsa', 'bg-red-50 text-red-700'],
        'dibatalkan' => ['Pembayaran dibatalkan', 'bg-slate-100 text-slate-700'],
        default => [ucfirst($status ?? 'Belum tersedia'), 'bg-slate-100 text-slate-700'],
    };
@endphp
<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $color }}">{{ $label }}</span>