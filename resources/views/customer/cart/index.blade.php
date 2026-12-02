@extends('layouts.customer')

@section('page-title', 'Keranjang Belanja | UMatch')

@section('customer-content')
<div><p class="text-xs font-bold uppercase tracking-[.16em] text-[#087d83]">Belanja</p><h1 class="mt-1 text-2xl font-extrabold tracking-tight">Keranjang belanja</h1><p class="mt-2 text-sm text-slate-500">Periksa produk dan jumlahnya sebelum melanjutkan.</p></div>
@if (!$cart || $cart->items->isEmpty())
    <div class="mt-5 rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-14 text-center"><span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-[#087d83]"><x-icon name="shopping-bag" size="22"/></span><h2 class="mt-3 font-bold">Keranjang masih kosong</h2><p class="mt-1 text-sm text-slate-500">Yuk, tambahkan produk ke keranjangmu.</p><a href="{{ route('customer.products.index') }}" class="mt-4 inline-flex rounded-xl bg-[#087d83] px-4 py-2.5 text-sm font-bold text-white">Belanja sekarang</a></div>
@else
    <div class="mt-5 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">
        <section class="divide-y divide-slate-100 rounded-2xl border border-slate-100 bg-white px-4 shadow-sm sm:px-6">
            @foreach ($cart->items as $item)
                <article class="grid gap-4 py-5 sm:grid-cols-[100px_minmax(0,1fr)]">
                    <div class="aspect-square overflow-hidden rounded-xl bg-teal-50">@if ($item->product->foto)<img src="{{ asset('storage/'.$item->product->foto) }}" alt="{{ $item->product->nama_produk }}" class="h-full w-full object-cover">@else<div class="flex h-full items-center justify-center text-[#087d83]/40"><x-icon name="package" size="28"/></div>@endif</div>
                    <div class="min-w-0"><div class="flex flex-wrap items-start justify-between gap-2"><div class="min-w-0"><p class="text-[11px] font-semibold text-[#087d83]">{{ $item->product->umkmProfile?->nama_usaha ?? 'UMKM' }}</p><h2 class="mt-1 truncate text-sm font-bold">{{ $item->product->nama_produk }}</h2></div><p class="text-sm font-extrabold">Rp {{ number_format((float) $item->product->harga, 0, ',', '.') }}</p></div>
                        @if ($item->jumlah > $item->product->jumlah_stok)<p class="mt-2 text-xs font-semibold text-rose-600">Stok tersisa {{ $item->product->jumlah_stok }}. Ubah jumlah sebelum checkout.</p>@endif
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3"><form action="{{ route('customer.cart.update', $item->product) }}" method="POST" class="flex items-center gap-2">@csrf @method('PATCH')<label for="quantity-{{ $item->product->product_id }}" class="text-xs text-slate-500">Jumlah</label><input id="quantity-{{ $item->product->product_id }}" name="jumlah" type="number" min="1" max="{{ max(1, $item->product->jumlah_stok) }}" value="{{ $item->jumlah }}" required class="h-9 w-20 rounded-lg border border-slate-200 px-2 text-center text-sm"><button type="submit" class="rounded-lg px-2 py-2 text-xs font-bold text-[#087d83] hover:bg-teal-50">Perbarui</button></form><form action="{{ route('customer.cart.destroy', $item->product) }}" method="POST">@csrf @method('DELETE')<button type="submit" class="rounded-lg px-2 py-2 text-xs font-semibold text-slate-500 hover:bg-rose-50 hover:text-rose-600">Hapus</button></form></div>
                        <p class="mt-2 text-xs text-slate-500">Subtotal: <strong class="text-slate-800">Rp {{ number_format($item->jumlah * (float) $item->product->harga, 0, ',', '.') }}</strong></p>
                    </div>
                </article>
            @endforeach
        </section>
        <aside class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm"><h2 class="text-lg font-extrabold">Ringkasan belanja</h2><div class="mt-4 flex justify-between text-sm text-slate-500"><span>{{ $itemCount }} produk</span><span>Rp {{ number_format((float) $subtotal, 0, ',', '.') }}</span></div><div class="mt-4 flex justify-between border-t border-slate-100 pt-4 text-sm font-bold"><span>Total</span><span class="text-[#087d83]">Rp {{ number_format((float) $subtotal, 0, ',', '.') }}</span></div><a href="{{ route('customer.checkout.create') }}" class="mt-5 flex h-11 items-center justify-center rounded-xl bg-[#087d83] px-4 text-sm font-bold text-white hover:bg-[#06696f]">Lanjut ke checkout</a><p class="mt-3 text-center text-[11px] leading-5 text-slate-400">Pembayaran pada checkout merupakan simulasi.</p></aside>
    </div>
@endif
@endsection
