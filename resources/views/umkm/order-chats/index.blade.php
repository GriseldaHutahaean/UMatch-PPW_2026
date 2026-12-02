@extends('layouts.umkm')

@section('title', 'Chat Pesanan | UMatch')

@section('content')
    <div class="mx-auto max-w-7xl space-y-5">
        <header>
            <p class="text-xs font-bold uppercase tracking-[.16em] text-[#FF7043]">Pesanan UMKM</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight">Chat Pesanan</h1>
            <p class="mt-2 text-sm text-slate-500">Percakapan dengan Customer yang terkait dengan pesanan usahamu.</p>
        </header>

        @if ($orders->isEmpty())
            <section class="rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-orange-50 text-[#FF7043]"><x-icon name="mail" size="22"/></span>
                <h2 class="mt-3 font-bold">Belum ada chat pesanan</h2>
                <p class="mt-1 text-sm text-slate-500">Chat baru akan muncul saat Customer mengirim pesan dari detail pesanan.</p>
            </section>
        @else
            <section class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">
                @foreach ($orders as $order)
                    <a href="{{ route('umkm.orders.chat', $order) }}" class="flex items-start gap-3 p-4 transition hover:bg-orange-50/40 sm:items-center sm:p-5">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-orange-50 font-extrabold text-[#FF7043]">{{ mb_substr($order->customerProfile?->user?->nama ?? 'C', 0, 1) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center justify-between gap-2">
                                <span class="truncate text-sm font-bold text-slate-900">{{ $order->customerProfile?->user?->nama ?? 'Customer' }}</span>
                                <span class="text-[11px] text-slate-400">Pesanan #{{ $order->order_id }}</span>
                            </span>
                            <span class="mt-1 block truncate text-xs text-slate-500">{{ $order->latestMessage?->message ?? 'Buka percakapan' }}</span>
                        </span>
                        <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600">{{ $order->messages_count }} pesan</span>
                    </a>
                @endforeach
            </section>
            <div>{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
