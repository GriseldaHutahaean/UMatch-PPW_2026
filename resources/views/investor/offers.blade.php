@extends('layouts.investor')

@section('title', 'Tawaran Saya — UMatch')

@php
    $statuses = \App\Models\InvestmentOffer::STATUSES;
@endphp

@section('content')
<div class="mx-auto max-w-7xl space-y-7">
    @if($errors->any())<p role="alert" class="rounded-xl bg-red-50 p-3 text-red-800">{{ $errors->first() }}</p>@endif
    <section>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900">Tawaran Saya</h1>
        <p class="mt-0.5 text-sm text-gray-400">{{ $totalOffers }} tawaran investasi dikirim ke UMKM</p>
    </section>

    <nav class="flex flex-wrap gap-2" aria-label="Filter status tawaran">
        <a href="{{ route('investor.offers') }}" @if (! $status) aria-current="page" @endif class="rounded-full border px-4 py-2 text-xs font-semibold transition {{ ! $status ? 'border-[#1E4E8C] bg-[#1E4E8C] text-white' : 'border-gray-200 bg-white text-gray-600 hover:bg-blue-50' }}">Semua ({{ $totalOffers }})</a>
        @foreach ($statuses as $statusKey => $statusOption)
            <a href="{{ route('investor.offers', ['status' => $statusKey]) }}" @if ($status === $statusKey) aria-current="page" @endif class="rounded-full border px-4 py-2 text-xs font-semibold transition {{ $status === $statusKey ? 'border-[#1E4E8C] bg-[#1E4E8C] text-white' : 'border-gray-200 bg-white text-gray-600 hover:bg-blue-50' }}">{{ $statusOption['label'] }} ({{ $statusCounts->get($statusKey, 0) }})</a>
        @endforeach
    </nav>

    @if ($offers->isEmpty())
        <section class="rounded-2xl border border-[#F1F5F9] bg-white p-10 text-center shadow-[0_2px_10px_rgba(0,0,0,0.03)]">
            <p class="text-sm font-semibold text-gray-900">{{ $status ? 'Tidak ada tawaran dengan status ini' : 'Kamu belum mengirim tawaran' }}</p>
            <p class="mt-1 text-xs text-gray-400">Temukan UMKM yang membuka peluang pendanaan.</p>
            <a href="{{ route('investor.explore') }}" class="mt-5 inline-flex rounded-xl bg-[#1E4E8C] px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#173F73]">Jelajahi UMKM</a>
        </section>
    @else
        <section class="space-y-4" aria-label="Daftar tawaran investasi">
            @foreach ($offers as $offer)
                @php($capacity = $offer->umkmProfile->fundingCapacity())
                @php($badge = $statuses[$offer->status_penawaran] ?? ['label' => ucfirst($offer->status_penawaran), 'class' => 'bg-gray-100 text-gray-500'])
                <article class="rounded-2xl border border-[#F1F5F9] bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)]">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#EAF1FA] text-[#1E4E8C]"><x-icon name="store" size="20" /></span>
                            <div class="min-w-0">
                                <h2 class="truncate text-sm font-bold text-gray-900">{{ $offer->umkmProfile->nama_usaha }}</h2>
                                <p class="mt-1 text-xs text-gray-400">{{ $offer->umkmProfile->kategori_usaha }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                    </div>
                    <dl class="mt-4 grid grid-cols-1 gap-3 border-t border-gray-100 pt-4 sm:grid-cols-3">
                        <div><dt class="text-xs text-gray-400">Nominal Tawaran</dt><dd class="mt-1 text-sm font-semibold text-gray-900">Rp {{ number_format((float) $offer->jumlah_penawaran, 0, ',', '.') }}</dd></div>
                        <div><dt class="text-xs text-gray-400">Skema Investasi</dt><dd class="mt-1 text-sm font-semibold text-gray-900">{{ $offer->skema_investasi }}</dd></div>
                        <div><dt class="text-xs text-gray-400">Tanggal Pengajuan</dt><dd class="mt-1 text-sm font-semibold text-gray-900">{{ $offer->tanggal_pengajuan->locale('id')->translatedFormat('d M Y') }}</dd></div>
                    </dl>
                    @if ($offer->umkmProfile->user)
                        <a href="{{ route('chat.start', $offer->umkmProfile->user) }}" class="mt-3 inline-block text-xs font-semibold text-emerald-800 hover:underline">Kirim Pesan ke UMKM</a>
                    @endif
                    @if ($offer->status_penawaran === 'menunggu')
                        @php($formFailed = $errors->hasAny(['jumlah_penawaran', 'persentase_ekuitas']) && (int) old('offer') === $offer->getKey())
                        <details class="mt-4 rounded-xl border border-gray-200 bg-gray-50 p-4" @if ($formFailed) open @endif>
                            <summary class="cursor-pointer text-sm font-semibold text-[#1E4E8C]">Ubah atau batalkan tawaran</summary>
                            <p class="mt-3 text-xs text-gray-500">Tawaran masih bisa diubah atau dibatalkan selama UMKM belum menanggapinya. UMKM akan diberi tahu.</p>
                            <form method="POST" action="{{ route('investor.offers.update', $offer) }}" class="mt-3 space-y-3">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="offer" value="{{ $offer->getKey() }}">
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label for="jumlah-{{ $offer->getKey() }}" class="text-xs font-semibold text-gray-600">Jumlah tawaran (Rp)</label>
                                        <input id="jumlah-{{ $offer->getKey() }}" name="jumlah_penawaran" type="number" inputmode="numeric" min="{{ \App\Http\Requests\Investor\StoreInvestmentOfferRequest::MIN_AMOUNT }}" max="{{ $capacity['amount'] }}" step="1" required value="{{ $formFailed ? old('jumlah_penawaran') : (int) $offer->jumlah_penawaran }}" class="mt-1.5 w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm focus:border-[#1E4E8C] focus:outline-none focus:ring-2 focus:ring-blue-100">
                                        @if ($formFailed && $errors->has('jumlah_penawaran'))<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $errors->first('jumlah_penawaran') }}</p>@endif
                                    </div>
                                    <div>
                                        <label for="ekuitas-{{ $offer->getKey() }}" class="text-xs font-semibold text-gray-600">Ekuitas yang diminta (%)</label>
                                        <input id="ekuitas-{{ $offer->getKey() }}" name="persentase_ekuitas" type="number" inputmode="numeric" min="1" max="{{ floor($capacity['equity']) }}" step="1" required value="{{ $formFailed ? old('persentase_ekuitas') : (int) $offer->skema_investasi }}" class="mt-1.5 w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm focus:border-[#1E4E8C] focus:outline-none focus:ring-2 focus:ring-blue-100">
                                        @if ($formFailed && $errors->has('persentase_ekuitas'))<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $errors->first('persentase_ekuitas') }}</p>@endif
                                    </div>
                                </div>
                                <label class="block text-sm">Return yang diharapkan (%) &mdash; bukan keuntungan yang dijamin<input class="block rounded-xl border p-2" name="expected_return" type="number" min="0" max="999999.99" step=".01" value="{{ old('expected_return', $offer->expected_return) }}"></label>
                                <button type="submit" class="rounded-xl bg-[#1E4E8C] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#173F73]">Simpan Perubahan</button>
                            </form>
                            <form method="POST" action="{{ route('investor.offers.cancel', $offer) }}" onsubmit="return confirm('Batalkan tawaran ke {{ addslashes($offer->umkmProfile->nama_usaha) }}?')" class="mt-3 border-t border-gray-200 pt-3">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="rounded-xl border border-red-200 bg-white px-4 py-2 text-xs font-bold text-red-600 transition hover:bg-red-50">Batalkan Tawaran</button>
                            </form>
                        </details>
                    @endif
                    @if ($offer->expected_return !== null)<p>Ekspektasi return: {{ $offer->expected_return }}% (tidak dijamin)</p>@endif
                    @if ($offer->status_penawaran === 'negosiasi' && $offer->proposed_by === 'umkm')
                        <x-offer-response :capacity="$capacity" :offer="$offer" :action="route('investor.offers.respond', $offer)" />
                    @endif
                    @if ($offer->status_penawaran === 'negosiasi')
                        <form method="POST" action="{{ route('investor.offers.cancel', $offer) }}" class="mt-3">
                            @csrf @method('PATCH')
                            <button class="rounded-lg border px-3 py-2 text-red-700">Batalkan Tawaran</button>
                        </form>
                    @endif
                    @if ($offer->investment)
                        <p class="mt-4 flex items-center justify-between gap-3 rounded-xl bg-[#ECFDF5] px-4 py-3 text-xs font-semibold text-[#047857]"><span>Sudah diinvestasikan</span><a href="{{ route('investor.portfolio') }}" class="hover:underline">Lihat di Portofolio</a></p>
                    @elseif ($offer->status_penawaran === 'diterima')
                        @php($pendingPayment = $offer->payments->firstWhere('status_bayar', 'pending'))
                        @if ($pendingPayment)
                            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4">
                                <p class="text-sm font-semibold text-amber-800">Pembayaran Rp {{ number_format((float) $pendingPayment->jumlah_bayar, 0, ',', '.') }} menunggu diselesaikan</p>
                                <p class="mt-1 text-xs text-amber-700">Selesaikan di halaman Midtrans, lalu tekan Cek Status. Investasi baru tercatat setelah pembayaran berhasil.</p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <a href="{{ $pendingPayment->redirect_url }}" class="rounded-xl bg-[#1E4E8C] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#173F73]">Lanjutkan Pembayaran</a>
                                    <form method="POST" action="{{ route('investor.payments.check', $pendingPayment) }}">
                                        @csrf
                                        <button type="submit" class="rounded-xl border border-amber-300 bg-white px-4 py-2 text-xs font-bold text-amber-800 transition hover:bg-amber-100">Cek Status Pembayaran</button>
                                    </form>
                                </div>
                            </div>
                        @else
                            <details class="mt-4 rounded-xl border border-[#BFD3EC] bg-[#EAF1FA] p-4">
                                <summary class="cursor-pointer text-sm font-semibold text-[#1E4E8C]">Investasikan sekarang</summary>
                                @if ($paymentMode === 'midtrans')
                                    <p class="mt-3 text-sm text-gray-600">UMKM menerima tawaranmu. Kamu akan diarahkan ke halaman pembayaran Midtrans untuk membayar investasi Rp {{ number_format((float) $offer->jumlah_penawaran, 0, ',', '.') }} di {{ $offer->umkmProfile->nama_usaha }}.</p>
                                    <p class="mt-1 text-xs text-gray-500">Memakai Midtrans Sandbox, tanpa rekening nyata. Investasi tercatat di portofolio setelah pembayaran berhasil.</p>
                                @elseif ($paymentMode === 'simulasi')
                                    <p class="mt-3 text-sm text-gray-600">UMKM menerima tawaranmu. Konfirmasi untuk mencatat investasi Rp {{ number_format((float) $offer->jumlah_penawaran, 0, ',', '.') }} di {{ $offer->umkmProfile->nama_usaha }} ke portofoliomu.</p>
                                    <p class="mt-1 text-xs text-gray-500">Pembayaran hanya simulasi dan tidak memakai rekening nyata.</p>
                                @else
                                    <p class="mt-3 text-sm text-gray-600">UMKM menerima tawaranmu, tetapi pembayaran investasi belum tersedia saat ini. Hubungi admin UMatch.</p>
                                @endif
                                <form method="POST" action="{{ route('investor.offers.invest', $offer) }}" class="mt-4">
                                    @csrf
                                    <button type="submit" @disabled($paymentMode === 'tidak-tersedia') class="rounded-xl bg-[#1E4E8C] px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#173F73] disabled:cursor-not-allowed disabled:opacity-50">{{ $paymentMode === 'simulasi' ? 'Konfirmasi & Bayar' : 'Bayar Sekarang' }}</button>
                                </form>
                            </details>
                        @endif
                    @endif
                </article>
            @endforeach
        </section>
    @endif
</div>
@endsection
