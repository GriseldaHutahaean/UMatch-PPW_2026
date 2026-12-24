@extends('layouts.umkm')

@section('title', 'Pencarian Usaha — UMatch')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <header>
        <h1 class="text-2xl font-extrabold tracking-tight">Pencarian Usaha</h1>
        <p class="mt-1 text-sm text-slate-500">Hasil hanya mencakup data milik usaha yang sedang aktif.</p>
    </header>

    @if ($term === '')
        <p class="rounded-2xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-500">Masukkan kata kunci untuk mencari produk, pesanan, keuangan, atau penawaran investor.</p>
    @else
        <p class="text-sm text-slate-500">Hasil untuk <strong class="text-slate-800">{{ $term }}</strong></p>

        <section class="space-y-3">
            <h2 class="text-base font-bold">Produk ({{ $products->count() }})</h2>
            @forelse ($products as $product)
                <a href="{{ route('umkm.products.edit', $product) }}" class="block rounded-xl border border-slate-100 bg-white p-4 hover:border-emerald-200">
                    <p class="text-sm font-bold">{{ $product->nama_produk }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $product->category?->nama_kategori ?? 'Tanpa kategori' }} · {{ $product->jumlah_stok }} {{ $product->satuan }}</p>
                </a>
            @empty
                <p class="rounded-xl bg-white p-4 text-sm text-slate-500">Tidak ada produk yang cocok.</p>
            @endforelse
        </section>

        <section class="space-y-3">
            <h2 class="text-base font-bold">Pesanan ({{ $orders->count() }})</h2>
            @forelse ($orders as $order)
                <a href="{{ route('umkm.orders') }}" class="block rounded-xl border border-slate-100 bg-white p-4 hover:border-emerald-200">
                    <p class="text-sm font-bold">Pesanan #{{ $order->getKey() }} · {{ $order->customerProfile?->user?->nama ?? 'Customer' }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $order->status_pesanan }} · Rp {{ number_format((float) $order->total, 0, ',', '.') }}</p>
                </a>
            @empty
                <p class="rounded-xl bg-white p-4 text-sm text-slate-500">Tidak ada pesanan yang cocok.</p>
            @endforelse
        </section>

        <section class="space-y-3">
            <h2 class="text-base font-bold">Keuangan ({{ $transactions->count() }})</h2>
            @forelse ($transactions as $transaction)
                <a href="{{ route('umkm.finance') }}" class="block rounded-xl border border-slate-100 bg-white p-4 hover:border-emerald-200">
                    <p class="text-sm font-bold">{{ $transaction->deskripsi ?: 'Transaksi #'.$transaction->getKey() }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $transaction->category?->nama_kategori ?? 'Tanpa kategori' }} · Rp {{ number_format((float) $transaction->nominal, 0, ',', '.') }}</p>
                </a>
            @empty
                <p class="rounded-xl bg-white p-4 text-sm text-slate-500">Tidak ada transaksi yang cocok.</p>
            @endforelse
        </section>

        <section class="space-y-3">
            <h2 class="text-base font-bold">Investor ({{ $offers->count() }})</h2>
            @forelse ($offers as $offer)
                <a href="{{ route('umkm.investors') }}" class="block rounded-xl border border-slate-100 bg-white p-4 hover:border-emerald-200">
                    <p class="text-sm font-bold">{{ $offer->investorProfile?->user?->nama ?? 'Investor' }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $offer->status_penawaran }} · Rp {{ number_format((float) $offer->jumlah_penawaran, 0, ',', '.') }}</p>
                </a>
            @empty
                <p class="rounded-xl bg-white p-4 text-sm text-slate-500">Tidak ada penawaran investor yang cocok.</p>
            @endforelse
        </section>
    @endif
</div>
@endsection
