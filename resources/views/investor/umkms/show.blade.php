@extends('layouts.investor')

@section('title', $umkm->nama_usaha.' — UMatch')

@php
    $rupiah = fn (float $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $periodNames = ['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan', 'tahunan' => 'Tahunan'];
    $stockStatuses = [
        'aman' => ['label' => 'Stok Aman', 'class' => 'bg-emerald-50 text-emerald-700'],
        'menipis' => ['label' => 'Stok Menipis', 'class' => 'bg-amber-50 text-amber-700'],
        'habis' => ['label' => 'Stok Habis', 'class' => 'bg-red-50 text-red-600'],
    ];
    $cardClass = 'rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6';
    $hasCashFlow = $cashFlow->contains(fn ($month) => $month['income'] > 0 || $month['expense'] > 0);
@endphp

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <a href="{{ route('investor.explore') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-emerald-700"><x-icon name="arrow-left" size="16" /> Kembali ke Jelajahi UMKM</a>
    <section class="rounded-3xl border border-emerald-100 bg-gradient-to-br from-emerald-50 via-white to-teal-50 p-6 shadow-sm sm:p-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Profil UMKM</p>
                <x-store-logo :store="$umkm" class="size-12"/><p>{{ $umkm->store_settings['info']['tahun']??'' }} {{ $umkm->store_settings['info']['skala']??'' }}</p><h1 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $umkm->nama_usaha }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-gray-600">{{ $umkm->deskripsi ?: 'Profil usaha belum memiliki deskripsi.' }}</p>
                <p class="mt-3 text-xs text-gray-500">{{ $umkm->kategori_usaha }}@if ($umkm->store_settings['alamat']['lokasi_publik']??false) · {{ $umkm->store_settings['alamat']['kota']??'' }}@endif</p>
                <p class="mt-3">
                    @if ($umkm->terima_investasi)
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">Pendanaan terbuka</span>
                    @else
                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-bold text-gray-500">Pendanaan tertutup</span>
                    @endif
                </p>
            </div>
            @if ($umkm->user)
                <a href="{{ route('chat.start', $umkm->user) }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white transition hover:bg-emerald-800"><x-icon name="message-circle" size="17" /> Hubungi UMKM</a>
            @endif
        </div>
    </section>

    <section id="tawaran" class="{{ $cardClass }}" aria-label="Kirim tawaran investasi">
        <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Tawaran investasi</p>
        @error('expected_return')<p role="alert" class="text-red-700">{{ $message }}</p>@enderror
        <h2 class="mt-1 text-xl font-extrabold">Ajukan tawaran ke {{ $umkm->nama_usaha }}</h2>

        @if (! $investorProfile)
            <p class="mt-3 rounded-xl bg-gray-50 p-4 text-sm text-gray-600">Profil investor belum tersedia.</p>
        @elseif (! $umkm->terima_investasi)
            <p class="mt-3 rounded-xl bg-gray-50 p-4 text-sm text-gray-600">UMKM ini sedang tidak membuka pendanaan, jadi belum bisa menerima tawaran baru.</p>
        @elseif ($pendingOffer)
            <div class="mt-3 flex flex-col gap-3 rounded-xl border border-emerald-100 bg-emerald-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-emerald-800">Tawaranmu sebesar <strong>{{ $rupiah((float) $pendingOffer->jumlah_penawaran) }}</strong> untuk <strong>{{ $pendingOffer->skema_investasi }}</strong> masih menunggu tanggapan UMKM.</p>
                <a href="{{ route('investor.offers') }}" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-800">Lihat Tawaran Saya</a>
            </div>
        @elseif ($capacity['amount'] < 1000000 || $capacity['equity'] < 1)
            <p>Sisa kapasitas pendanaan belum mencukupi.</p>
        @else
            <form method="POST" action="{{ route('investor.umkms.offers.store', $umkm) }}" class="mt-4 space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="jumlah_penawaran" class="text-sm font-semibold text-gray-700">Jumlah tawaran (Rp)</label>
                        <input id="jumlah_penawaran" name="jumlah_penawaran" type="number" inputmode="numeric" min="{{ \App\Http\Requests\Investor\StoreInvestmentOfferRequest::MIN_AMOUNT }}" max="{{ $capacity['amount'] }}" step="1" value="{{ old('jumlah_penawaran') }}" required placeholder="Contoh: 50000000" class="mt-1.5 w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100 @error('jumlah_penawaran') border-red-300 @enderror">
                        @error('jumlah_penawaran')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="persentase_ekuitas" class="text-sm font-semibold text-gray-700">Ekuitas yang diminta (%)</label>
                        <input id="persentase_ekuitas" name="persentase_ekuitas" type="number" inputmode="numeric" min="1" max="{{ floor($capacity['equity']) }}" step="1" value="{{ old('persentase_ekuitas') }}" required placeholder="Contoh: 15" class="mt-1.5 w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100 @error('persentase_ekuitas') border-red-300 @enderror">
                        @error('persentase_ekuitas')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <label class="block text-sm">Return yang diharapkan (%) &mdash; bukan keuntungan yang dijamin<input class="block rounded-xl border p-2" name="expected_return" type="number" min="0" max="999999.99" step=".01" value="{{ old('expected_return') }}"></label>
                <p class="text-xs leading-5 text-gray-500">Tawaran akan dikirim ke UMKM untuk ditinjau. Setelah UMKM menerima, kamu bisa melanjutkan ke pembayaran dari halaman Tawaran Saya. Pastikan kamu sudah mempelajari keuangan dan stok usaha di bawah.</p>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white transition hover:bg-emerald-800"><x-icon name="send" size="17" /> Kirim Tawaran</button>
            </form>
        @endif
    </section>
    <section id="keuangan" class="space-y-4" aria-label="Ringkasan keuangan">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div><p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Keuangan usaha</p><h2 class="mt-1 text-xl font-extrabold">Ringkasan {{ $periodNames[$period] }} <span class="text-sm font-semibold text-gray-400">· {{ $periodLabel }}</span></h2></div>
            <nav class="flex flex-wrap gap-2" aria-label="Periode laporan">
                @foreach ($periods as $option)
                    <a href="{{ route('investor.umkms.show', ['umkm' => $umkm, 'periode' => $option, 'rentang' => $cashFlowMonths]) }}#keuangan" @if ($period === $option) aria-current="page" @endif class="rounded-full border px-4 py-1.5 text-xs font-bold transition {{ $period === $option ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-gray-200 bg-white text-gray-600 hover:bg-emerald-50' }}">{{ $periodNames[$option] }}</a>
                @endforeach
            </nav>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['Pemasukan', $rupiah($summary['income']), 'text-emerald-700'],
                ['Pengeluaran', $rupiah($summary['expense']), 'text-red-600'],
                ['Saldo Bersih', ($summary['balance'] < 0 ? '-' : '').$rupiah(abs($summary['balance'])), $summary['balance'] < 0 ? 'text-red-600' : 'text-gray-900'],
                ['Jumlah Transaksi', (string) $summary['count'], 'text-gray-900'],
            ] as [$label, $value, $valueClass])
                <article class="{{ $cardClass }}"><p class="text-xs font-semibold text-gray-400">{{ $label }}</p><p class="mt-2 break-words text-xl font-extrabold {{ $valueClass }}">{{ $value }}</p></article>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
            <article class="{{ $cardClass }} xl:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-3"><h3 class="text-base font-extrabold">Arus Kas {{ $cashFlowMonths }} Bulan Terakhir</h3><p class="flex items-center gap-3 text-[11px] font-semibold text-gray-500"><span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-600"></span>Pemasukan</span><span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-red-400"></span>Pengeluaran</span></p></div>
                <nav class="mt-3 flex flex-wrap gap-2" aria-label="Rentang arus kas">
                    @foreach ($cashFlowRanges as $range)
                        <a href="{{ route('investor.umkms.show', ['umkm' => $umkm, 'periode' => $period, 'rentang' => $range]) }}#keuangan" @if ($cashFlowMonths === $range) aria-current="page" @endif class="rounded-full border px-3 py-1 text-[11px] font-bold transition {{ $cashFlowMonths === $range ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-gray-200 bg-white text-gray-600 hover:bg-emerald-50' }}">{{ $range }} bulan</a>
                    @endforeach
                </nav>
                @if ($hasCashFlow)
                    <div class="mt-6 flex h-44 items-end border-b border-gray-100 {{ $cashFlowMonths > 6 ? 'gap-1.5 sm:gap-3' : 'gap-3 sm:gap-5' }}">
                        @foreach ($cashFlow as $month)
                            <div class="flex h-full min-w-0 flex-1 flex-col justify-end">
                                <div class="flex h-36 items-end justify-center gap-1">
                                    <div class="w-full max-w-5 rounded-t-md bg-emerald-600" style="height: {{ $month['incomeHeight'] }}%" title="Pemasukan {{ $rupiah($month['income']) }}"></div>
                                    <div class="w-full max-w-5 rounded-t-md bg-red-400" style="height: {{ $month['expenseHeight'] }}%" title="Pengeluaran {{ $rupiah($month['expense']) }}"></div>
                                </div>
                                <p class="mt-2 text-center text-[11px] font-semibold text-gray-400">{{ $month['month'] }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-6 rounded-xl border border-dashed border-gray-200 p-8 text-center text-sm text-gray-500">Belum ada data transaksi.</p>
                @endif
            </article>

            <article class="{{ $cardClass }}">
                <h3 class="text-base font-extrabold">Distribusi Pengeluaran</h3>
                @forelse ($expenseDistribution as $item)
                    <div class="mt-4">
                        <div class="flex items-center justify-between gap-2 text-xs"><span class="truncate font-semibold text-gray-800">{{ $item['label'] }}</span><span class="shrink-0 text-gray-400">{{ $rupiah($item['total']) }} <span class="font-bold text-gray-700">{{ $item['percentage'] }}%</span></span></div>
                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full bg-red-400" style="width: {{ $item['percentage'] }}%"></div></div>
                    </div>
                @empty
                    <p class="mt-4 text-sm text-gray-500">Belum ada pengeluaran pada periode ini.</p>
                @endforelse
            </article>
        </div>
        <p class="text-[11px] text-gray-400">Data keuangan dicatat sendiri oleh UMKM di UMatch dan belum diaudit.</p>
    </section>

    <section id="stok" class="space-y-4" aria-label="Kondisi stok">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div><p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Operasional usaha</p><h2 class="mt-1 text-xl font-extrabold">Kondisi Stok</h2></div>
            <p class="flex flex-wrap gap-2 text-xs font-bold">
                @foreach ($stockStatuses as $key => $status)
                    <span class="rounded-full px-3 py-1 {{ $status['class'] }}">{{ $stockCounts->get($key, 0) }} {{ $status['label'] }}</span>
                @endforeach
            </p>
        </div>
        @if ($stockProducts->isEmpty())
            <p class="rounded-2xl border border-dashed border-gray-200 bg-white p-10 text-center text-sm text-gray-500">Belum ada produk yang tercatat.</p>
        @else
            <div class="{{ $cardClass }} divide-y divide-gray-100 !py-2">
                @foreach ($stockProducts as $product)
                    @php($status = $stockStatuses[$product->stockStatus()])
                    <div class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0"><p class="truncate text-sm font-bold text-gray-900">{{ $product->nama_produk }}</p><p class="mt-0.5 text-xs text-gray-400">Stok {{ $product->jumlah_stok }} {{ $product->satuan ?? 'unit' }} · batas minimum {{ $product->batas_minimum }}</p></div>
                        <span class="shrink-0 rounded-full px-3 py-1 text-[11px] font-bold {{ $status['class'] }}">{{ $status['label'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section>
        <div class="flex items-end justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Katalog usaha</p><h2 class="mt-1 text-xl font-extrabold">Produk aktif</h2></div><p class="text-xs text-gray-500">{{ $products->count() }} produk</p></div>
        @if ($products->isEmpty())
            <div class="mt-4 rounded-2xl border border-dashed border-gray-200 bg-white p-10 text-center text-sm text-gray-500">Belum ada produk aktif yang dipublikasikan.</div>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($products as $product)
                    <article class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                        <div class="aspect-[4/3] overflow-hidden bg-gradient-to-br from-emerald-50 via-teal-50 to-amber-50">@if ($product->foto)<img src="{{ asset('storage/'.$product->foto) }}" alt="{{ $product->nama_produk }}" class="h-full w-full object-cover">@else<div class="flex h-full items-center justify-center text-emerald-700/30"><x-icon name="package" size="42" /></div>@endif</div>
                        <div class="p-4"><p class="text-[11px] font-semibold text-emerald-700">{{ $product->category?->nama_kategori ?? 'Produk' }}</p><h3 class="mt-1 text-sm font-extrabold">{{ $product->nama_produk }}</h3><p class="mt-2 text-sm font-extrabold text-emerald-700">Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</p><p class="mt-1 text-xs text-gray-500">{{ $product->jumlah_stok > 0 ? 'Tersedia' : 'Pre-order / stok habis' }} · {{ $product->satuan ?? 'unit' }}</p><p class="mt-3 line-clamp-3 text-xs leading-5 text-gray-600">{{ $product->deskripsi ?: 'Belum ada deskripsi produk.' }}</p></div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const amount = document.querySelector('#jumlah_penawaran');
    const equity = document.querySelector('#persentase_ekuitas');
    let updating = false;
    async function refreshFunding() {
        if (document.hidden || updating) return;
        updating = true;
        try {
            const response = await fetch(@js(route('investor.umkms.show', $umkm)), {
                headers: { Accept: 'application/json' }, cache: 'no-store'
            });
            if (response.status === 404) {
                location.replace(@js(route('investor.explore')));
            } else if (response.ok && amount && equity) {
                const capacity = await response.json();
                amount.max = capacity.amount;
                equity.max = Math.floor(capacity.equity);
            }
        } catch {
            // Keep the form intact; submitting always rechecks capacity on the server.
        } finally {
            updating = false;
        }
    }
    setInterval(refreshFunding, 15000);
    document.addEventListener('visibilitychange', refreshFunding);
})();
</script>
@endpush
