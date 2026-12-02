@extends('layouts.umkm')

@section('title', 'Kelola Produk — UMatch')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div><p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Katalog usaha</p><h1 class="mt-1 text-2xl font-extrabold tracking-tight">Kelola Produk</h1><p class="mt-1 text-sm text-slate-500">{{ count($products) }} produk milik usaha ini</p></div>
        <a href="{{ route('umkm.products.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800"><x-icon name="plus" size="17" /> Tambah Produk</a>
    </div>
    @if (session('success'))<div role="status" class="rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>@endif
    @if (count($products) === 0)
        <div class="rounded-2xl border border-dashed border-slate-200 bg-white p-12 text-center text-sm text-slate-500">Belum ada produk. Tambahkan produk pertama untuk mulai membangun katalog.</div>
    @else
        <section class="overflow-hidden rounded-2xl border border-emerald-100 bg-white shadow-sm">
            <div class="divide-y divide-slate-100">
                @foreach ($products as $product)
                    @php($statusLabel = match ($product['publication_status']) { 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', default => 'Draft' })
                    <article class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-5">
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <div class="h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-gradient-to-br from-emerald-50 via-teal-100 to-amber-100">@if ($product['photo'])<img src="{{ asset('storage/'.$product['photo']) }}" alt="{{ $product['name'] }}" class="h-full w-full object-cover">@else<div class="flex h-full items-center justify-center text-emerald-700/40"><x-icon name="package" size="24" /></div>@endif</div>
                            <div class="min-w-0"><h2 class="truncate text-sm font-extrabold">{{ $product['name'] }}</h2><p class="mt-1 truncate text-xs text-slate-500">{{ $product['category'] }} · {{ $product['price'] }} · {{ $product['stock'] }} {{ $product['unit'] ?? 'unit' }}</p></div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $statusLabel === 'Aktif' ? 'bg-emerald-50 text-emerald-700' : ($statusLabel === 'Draft' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">{{ $statusLabel }}</span>
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $product['status'] === 'Stok Habis' ? 'bg-rose-50 text-rose-600' : 'bg-slate-50 text-slate-600' }}">{{ $product['status'] }}</span>
                            <a href="{{ route('umkm.products.edit', $product['id']) }}" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 hover:border-emerald-300 hover:text-emerald-700">Edit</a>
                            <form action="{{ route('umkm.products.destroy', $product['id']) }}" method="POST" onsubmit="return confirm('Hapus produk ini?')">@csrf @method('DELETE')<button type="submit" class="rounded-xl border border-rose-200 px-3 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50">Hapus</button></form>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
