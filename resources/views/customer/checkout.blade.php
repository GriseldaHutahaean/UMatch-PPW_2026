@extends('layouts.customer')

@section('page-title', 'Checkout | UMatch')

@section('customer-content')
<a href="{{ route('customer.cart.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-[#087d83]"><x-icon name="arrow-left" size="16"/> Kembali ke keranjang</a>
<div class="mt-3"><p class="text-xs font-bold uppercase tracking-[.16em] text-[#087d83]">Konfirmasi pesanan</p><h1 class="mt-1 text-2xl font-extrabold tracking-tight">Checkout</h1><p class="mt-2 text-sm text-slate-500">Bayar melalui Midtrans Sandbox. Setiap UMKM memiliki tagihan sendiri; lanjutkan tagihan lain melalui riwayat pesanan.</p></div>
<form action="{{ route('customer.checkout.store') }}" method="POST" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Membuka Midtrans…'" class="mt-5 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">@csrf
    <div class="space-y-5">
        <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6"><h2 class="font-extrabold">Alamat pengiriman</h2><label for="alamat_pengiriman" class="mt-4 block text-xs font-semibold text-slate-600">Alamat lengkap</label><textarea id="alamat_pengiriman" name="alamat_pengiriman" rows="3" maxlength="2000" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#0aa995] focus:ring-4 focus:ring-teal-50">{{ $shippingAddress }}</textarea><p class="mt-1 text-xs text-slate-400">Alamat ini hanya disimpan bersama pesanan.</p></section>
        <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6"><h2 class="font-extrabold">Produk dipesan</h2><div class="mt-3 divide-y divide-slate-100">@foreach ($cart->items as $item)<div class="flex items-start justify-between gap-3 py-3">@if ($item->product->foto)<img src="{{ asset('storage/'.$item->product->foto) }}" alt="" class="size-12 rounded-lg object-cover">@endif<div class="min-w-0 flex-1"><p class="text-sm font-bold">{{ $item->product->nama_produk }}</p><p class="mt-1 text-xs text-slate-500">{{ $item->product->umkmProfile?->nama_usaha ?? 'UMKM' }} · {{ $item->jumlah }} × Rp {{ number_format((float) $item->product->harga, 0, ',', '.') }}</p></div><p class="shrink-0 text-sm font-semibold">Rp {{ number_format($item->jumlah * (float) $item->product->harga, 0, ',', '.') }}</p></div>@endforeach</div></section>
    </div>
    <div class="space-y-3">
@foreach($cart->items->groupBy('product.umkm_profile_id') as $sellerId=>$items)
@php($shop=$items->first()->product->umkmProfile)
@php($ops=$shop->store_settings['operasional']??[])
<label class="block rounded-xl bg-white p-3 text-sm">{{ $shop->nama_usaha }} · {{ $ops['status']??'Buka' }}
<select class="block w-full rounded border p-2" name="fulfillment[{{ $sellerId }}]" onchange="updateTotal()">
@if(($ops['pemenuhan']??'delivery')!=='pickup')<option value="delivery" data-fee="{{ (int)($ops['ongkir']??0) }}">Pengiriman · Rp {{ number_format($ops['ongkir']??0,0,',','.') }}</option>@endif
@if(($ops['pemenuhan']??'delivery')!=='delivery')<option value="pickup" data-fee="0">Ambil di toko</option>@endif
</select></label>@endforeach
<aside class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm"><h2 class="text-lg font-extrabold">Ringkasan</h2><div class="mt-4 flex justify-between text-sm text-slate-500"><span>Subtotal</span><span>Rp {{ number_format((float) $subtotal, 0, ',', '.') }}</span></div><div class="mt-4 flex justify-between border-t border-slate-100 pt-4 text-sm font-extrabold"><span>Total pembayaran</span><span id="checkout-total" class="text-[#087d83]">Rp {{ number_format((float) $subtotal, 0, ',', '.') }}</span></div><button type="submit" class="mt-5 flex h-11 w-full items-center justify-center rounded-xl bg-[#087d83] px-4 text-sm font-bold text-white transition hover:bg-[#06696f]">Bayar sekarang</button><p class="mt-3 text-center text-[11px] leading-5 text-slate-400">Stok direservasi saat checkout. Pilih kanal yang tersedia di Midtrans Sandbox.</p></aside></div>
</form>
<script>function updateTotal(){let amount=Number(@json($subtotal));document.querySelectorAll("select[name^=fulfillment]").forEach(el=>amount+=Number(el.selectedOptions[0].dataset.fee));document.querySelector("#checkout-total").textContent="Rp "+amount.toLocaleString("id-ID")}updateTotal()</script>
@endsection
