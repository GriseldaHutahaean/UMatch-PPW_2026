@extends('layouts.customer')

@section('page-title', 'Detail Pesanan #'.$order->order_id.' | UMatch')

@section('customer-content')
<a href="{{ route('customer.orders.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-[#087d83]"><x-icon name="arrow-left" size="16"/> Kembali ke pesanan</a>
<div class="mt-4 flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[.16em] text-[#087d83]">Detail transaksi</p><h1 class="mt-1 text-2xl font-extrabold">Pesanan #{{ $order->order_id }}</h1><p class="mt-2 text-sm text-slate-500">{{ \Illuminate\Support\Carbon::parse($order->tanggal_pesanan)->format('d M Y, H:i') }}</p></div><span class="rounded-full bg-teal-50 px-3 py-1.5 text-xs font-bold text-[#087d83]">{{ ucfirst(str_replace('_', ' ', $order->status_pesanan)) }}</span></div>
<a href="{{ route('customer.orders.chat', $order) }}" class="mt-4 inline-flex items-center gap-2 rounded-xl bg-[#087d83] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#06696f]"><x-icon name="mail" size="16"/>Chat dengan UMKM terkait pesanan ini</a>
<div class="mt-5 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">
    <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6"><h2 class="font-extrabold">Produk pesanan</h2><div class="mt-3 divide-y divide-slate-100">@foreach ($order->items as $item)<article class="flex flex-wrap items-start justify-between gap-3 py-4"><div><h3 class="text-sm font-bold">{{ $item->product?->nama_produk ?? 'Produk tidak tersedia' }}</h3><p class="mt-1 text-xs text-slate-500">{{ $item->jumlah }} × Rp {{ number_format((float) $item->harga_saat_pesan, 0, ',', '.') }}</p></div><p class="text-sm font-semibold">Rp {{ number_format($item->jumlah * (float) $item->harga_saat_pesan, 0, ',', '.') }}</p></article>@endforeach</div><div class="mt-4 border-t border-slate-100 pt-4"><p class="text-xs font-bold text-slate-500">Alamat pengiriman</p><p class="mt-1 whitespace-pre-line text-sm leading-5">{{ $order->alamat_pengiriman }}</p></div></section>
    <aside class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm"><h2 class="text-lg font-extrabold">Ringkasan pembayaran</h2><p class="mt-4 flex justify-between text-sm text-slate-500"><span>@if($order->umkmProfile)<x-store-logo :store="$order->umkmProfile" class="size-7"/> @endif UMKM</span><strong class="max-w-40 truncate text-right text-slate-800">{{ $order->umkmProfile?->nama_usaha ?? 'UMKM' }}</strong></p><p class="mt-3 flex justify-between text-sm text-slate-500"><span>Status bayar</span><x-payment-badge :status="$order->payment?->status_bayar" /></p><p class="mt-3 flex justify-between text-sm text-slate-500"><span>Metode</span><strong class="text-slate-800">{{ $order->payment?->metode ? ucfirst(str_replace('_', ' ', $order->payment->metode)) : '—' }}</strong></p>@if ($order->fulfillment_method)<p class="mt-3 text-sm">Pemenuhan: {{ $order->fulfillment_method === 'pickup' ? 'Ambil di toko' : 'Pengiriman' }} · Ongkir Rp {{ number_format($order->shipping_fee,0,',','.') }}</p>@endif<div class="mt-4 flex justify-between border-t border-slate-100 pt-4 font-extrabold"><span>Total</span><span class="text-[#087d83]">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</span></div><p class="mt-4 rounded-xl bg-slate-50 p-3 text-xs leading-5 text-slate-500">Status pesanan diperbarui oleh UMKM. Kamu dapat memantau perubahan pada halaman ini.</p></aside>
</div>
@if ($order->payment?->snap_url && $order->payment->status_bayar === 'pending')
<a href="{{ $order->payment->snap_url }}" class="mt-4 inline-flex rounded-xl bg-emerald-700 px-4 py-3 font-bold text-white">Lanjutkan pembayaran</a>
<script>
    async function refreshPayment() {
        try {
            if (!document.hidden) {
                const response = await fetch(location.pathname, {headers: {Accept: 'application/json'}, cache: 'no-store'});
                if (response.ok && (await response.json()).payment !== 'pending') {
                    location.reload();
                    return;
                }
            }
        } finally {
            setTimeout(refreshPayment, 30000);
        }
    }
    setTimeout(refreshPayment, 30000);
</script>
@elseif ($order->payment?->status_bayar === 'berhasil')
<p class="mt-4 break-all text-sm">Referensi: {{ $order->payment->gateway_transaction_id ?? $order->order_id }} · {{ $order->payment->tanggal_bayar }}</p>
<button type="button" onclick="window.print()" class="mt-4 rounded-xl border px-4 py-2 print:hidden">Cetak bukti pembayaran</button>
@endif
@endsection
