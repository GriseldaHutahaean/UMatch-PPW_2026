@extends('layouts.customer')

@section('page-title', 'Pesanan Saya | UMatch')

@section('customer-content')
<div class="flex flex-wrap items-end justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[.16em] text-[#087d83]">Riwayat belanja</p><h1 class="mt-1 text-2xl font-extrabold tracking-tight">Pesanan saya</h1><p class="mt-2 text-sm text-slate-500">Pantau pesanan dan pembayaran simulasi.</p></div>
    @if ($statuses->isNotEmpty())<form action="{{ route('customer.orders.index') }}" method="GET"><label for="status" class="sr-only">Filter status pesanan</label><select id="status" name="status" onchange="this.form.submit()" class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-600"><option value="">Semua status</option>@foreach ($statuses as $status)<option value="{{ $status }}" @selected($selectedStatus === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></form>@endif
</div>
@if ($orders->isEmpty())
    <div class="mt-5 rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-14 text-center"><span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-[#087d83]"><x-icon name="clipboard" size="22"/></span><h2 class="mt-3 font-bold">Belum ada pesanan</h2><p class="mt-1 text-sm text-slate-500">Pesanan yang kamu buat akan muncul di halaman ini.</p><a href="{{ route('customer.products.index') }}" class="mt-4 inline-flex rounded-xl bg-[#087d83] px-4 py-2.5 text-sm font-bold text-white">Mulai belanja</a></div>
@else
    <div class="mt-5 space-y-3">@foreach ($orders as $order)<a href="{{ route('customer.orders.show', $order) }}" class="block rounded-2xl border border-slate-100 bg-white p-5 shadow-sm transition hover:border-teal-100 hover:shadow-md"><div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pesanan #{{ $order->order_id }}</p><h2 class="mt-1 text-sm font-extrabold">{{ $order->umkmProfile?->nama_usaha ?? 'UMKM' }}</h2><p class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($order->tanggal_pesanan)->format('d M Y, H:i') }}</p></div><span class="rounded-full bg-teal-50 px-3 py-1.5 text-xs font-bold text-[#087d83]">{{ ucfirst(str_replace('_', ' ', $order->status_pesanan)) }}</span></div><div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4"><span class="text-xs text-slate-500">Pembayaran: {{ $order->payment?->status_bayar ? ucfirst($order->payment->status_bayar) : 'Belum tersedia' }}</span><strong class="text-sm">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</strong></div></a>@endforeach</div><div class="mt-6">{{ $orders->links() }}</div>
@endif
@endsection
