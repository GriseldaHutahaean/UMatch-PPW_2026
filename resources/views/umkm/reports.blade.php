@extends('layouts.umkm')

@section('title', 'Laporan Usaha — UMatch')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <div class="flex items-start gap-3">
        <a href="{{ route('umkm.dashboard') }}" class="mt-1 rounded-lg p-1 text-slate-500 hover:bg-slate-100" aria-label="Kembali"><x-icon name="arrow-left" size="20" /></a>
        <div><h1 class="text-2xl font-extrabold tracking-tight">Laporan Usaha</h1><p class="mt-1 text-sm text-slate-400">Omzet dari pembayaran berhasil; ringkasan kas dari transaksi yang dicatat.</p></div>
    </div>
    <section class="grid gap-4 sm:grid-cols-3">
        <article class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5"><p class="text-xs font-semibold text-emerald-800">Omzet terverifikasi bulan ini</p><p class="mt-3 text-xl font-extrabold text-emerald-900">Rp {{ number_format($salesMetrics['monthRevenue'], 0, ',', '.') }}</p><p class="mt-1 text-xs text-emerald-700">{{ $salesMetrics['monthTransactions'] }} transaksi berhasil · sama dengan dashboard</p></article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-xs font-semibold text-slate-500">Total pesanan</p><p class="mt-3 text-xl font-extrabold">{{ number_format($salesMetrics['totalOrders'], 0, ',', '.') }}</p><p class="mt-1 text-xs text-slate-400">Sepanjang waktu</p></article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-xs font-semibold text-slate-500">Pelanggan dengan pembayaran berhasil</p><p class="mt-3 text-xl font-extrabold">{{ number_format($salesMetrics['totalCustomers'], 0, ',', '.') }}</p><p class="mt-1 text-xs text-slate-400">Pelanggan unik</p></article>
    </section>
    <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($reports as $report)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between"><div><h2 class="text-base font-extrabold">{{ $report['label'] }}</h2><p class="mt-1 text-xs text-slate-400">{{ $report['date'] }}</p></div><span class="rounded-xl bg-emerald-50 p-2 text-emerald-700"><x-icon name="file-text" size="18" /></span></div>
                <div class="mt-6 grid grid-cols-2 gap-3"><div><p class="text-[10px] text-slate-400">Pemasukan</p><p class="mt-1 text-sm font-extrabold text-emerald-700">Rp {{ number_format($report['income'], 0, ',', '.') }}</p></div><div><p class="text-[10px] text-slate-400">Pengeluaran</p><p class="mt-1 text-sm font-extrabold text-red-600">Rp {{ number_format($report['expense'], 0, ',', '.') }}</p></div></div>
                <div class="mt-4 flex items-end justify-between border-t border-slate-100 pt-4"><div><p class="text-[10px] text-slate-400">Arus kas bersih</p><p class="mt-1 text-base font-extrabold {{ $report['balance'] >= 0 ? 'text-emerald-700' : 'text-red-600' }}">Rp {{ number_format($report['balance'], 0, ',', '.') }}</p></div><p class="text-xs text-slate-400">{{ $report['count'] }} transaksi</p></div>
            </article>
        @endforeach
    </section>
    <section class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5"><div class="flex gap-3"><x-icon name="trend" size="20" class="mt-0.5 text-emerald-700" /><div><h2 class="font-extrabold text-emerald-900">Satu sumber data</h2><p class="mt-1 text-sm leading-6 text-emerald-800">Laporan Bulanan menggunakan periode yang sama dengan kartu dashboard dan filter awal halaman Keuangan. Setelah transaksi dicatat, ketiganya akan ikut berubah dari database yang sama.</p></div></div></section>
</div>
@endsection
