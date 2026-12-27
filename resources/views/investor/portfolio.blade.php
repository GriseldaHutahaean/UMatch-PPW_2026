@extends('layouts.investor')

@section('title', 'Portofolio — UMatch')

@php
    $rupiah = fn (float $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $statuses = [
        'aktif' => ['label' => 'Aktif', 'class' => 'bg-[#ECFDF5] text-[#10B981]'],
        'selesai' => ['label' => 'Selesai', 'class' => 'bg-gray-100 text-gray-500'],
    ];
    $barColors = ['bg-[#00A88F]', 'bg-[#FF7043]', 'bg-[#1E4E8C]'];
    $cardClass = 'rounded-2xl border border-[#F1F5F9] bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6';
    $tabClass = fn (bool $active): string => 'rounded-full border px-4 py-2 text-xs font-semibold transition '.($active ? 'border-[#1E4E8C] bg-[#1E4E8C] text-white' : 'border-gray-200 bg-white text-gray-600 hover:bg-blue-50');
@endphp

@section('content')
<div class="mx-auto max-w-7xl space-y-7">
    <section>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900">Portofolio</h1>
        <p class="mt-0.5 text-sm text-gray-400">Investasi dan return dari UMKM yang kamu danai</p>
    </section>

    <section class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4" aria-label="Ringkasan portofolio">
        @foreach ([
            ['Total Investasi', $rupiah($totalInvested), $fundedUmkmCount.' UMKM', 'bg-[#EAF1FA] text-[#1E4E8C]'],
            ['Return Diterima', $rupiah($totalReturn), null, 'bg-[#E6F7F4] text-[#00A88F]'],
            ['Return Investasi', number_format($returnPercentage, 1, ',', '.').'%', null, 'bg-[#E6F7F4] text-[#00A88F]'],
            ['Investasi Aktif', (string) $statusCounts->get('aktif', 0), null, 'bg-[#FFF1EB] text-[#FF7043]'],
        ] as [$label, $value, $chip, $iconClass])
            <article class="flex min-h-36 flex-col rounded-2xl border border-[#F1F5F9] bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)]">
                <div class="flex items-start justify-between">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $iconClass }}"><x-icon name="trending-up" size="18" /></span>
                    @if ($chip)
                        <span class="rounded-full bg-[#E6F7F4] px-2.5 py-0.5 text-xs font-semibold text-[#00A88F]">{{ $chip }}</span>
                    @endif
                </div>
                <p class="mt-auto break-words pt-5 text-2xl font-extrabold tracking-tight text-gray-900">{{ $value }}</p>
                <p class="mt-1 text-xs text-gray-400">{{ $label }}</p>
            </article>
        @endforeach
    </section>

    @if ($totalInvestments === 0)
        <section class="{{ $cardClass }} text-center">
            <p class="text-sm font-semibold text-gray-900">Portofolio masih kosong</p>
            <p class="mt-1 text-xs text-gray-400">Investasi tercatat setelah tawaran kamu diterima UMKM dan kamu mengonfirmasinya.</p>
            <a href="{{ route('investor.offers') }}" class="mt-5 inline-flex rounded-xl bg-[#1E4E8C] px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#173F73]">Lihat Tawaran Saya</a>
        </section>
    @else
        <section class="{{ $cardClass }}">
            <h2 class="text-base font-bold text-gray-900">Alokasi Investasi</h2>
            <div class="mt-6 space-y-5">
                @foreach ($allocations as $allocation)
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <p class="truncate text-sm font-semibold text-gray-900">{{ $allocation['name'] }}</p>
                            <p class="shrink-0 text-xs text-gray-400">{{ $rupiah($allocation['amount']) }} <span class="ml-1 font-bold text-gray-700">{{ $allocation['percentage'] }}%</span></p>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100">
                            <div class="h-full rounded-full {{ $barColors[$loop->index % count($barColors)] }}" style="width: {{ $allocation['percentage'] }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="space-y-4">
            <nav class="flex flex-wrap gap-2" aria-label="Filter status investasi">
                <a href="{{ route('investor.portfolio') }}" @if (! $status) aria-current="page" @endif class="{{ $tabClass(! $status) }}">Semua ({{ $totalInvestments }})</a>
                @foreach ($statuses as $statusKey => $statusOption)
                    <a href="{{ route('investor.portfolio', ['status' => $statusKey]) }}" @if ($status === $statusKey) aria-current="page" @endif class="{{ $tabClass($status === $statusKey) }}">{{ $statusOption['label'] }} ({{ $statusCounts->get($statusKey, 0) }})</a>
                @endforeach
            </nav>

            @forelse ($investments as $investment)
                @php($badge = $statuses[$investment->status_investasi] ?? ['label' => ucfirst($investment->status_investasi), 'class' => 'bg-gray-100 text-gray-500'])
                <article class="{{ $cardClass }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#EAF1FA] text-[#1E4E8C]"><x-icon name="store" size="20" /></span>
                            <div class="min-w-0">
                                <h2 class="truncate text-sm font-bold text-gray-900">{{ $investment->offer->umkmProfile->nama_usaha }}</h2>
                                <p class="mt-1 text-xs text-gray-400">{{ $investment->offer->umkmProfile->kategori_usaha }} <span aria-hidden="true">•</span> {{ $investment->offer->skema_investasi }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                    </div>
                    <dl class="mt-4 grid grid-cols-1 gap-3 border-t border-gray-100 pt-4 sm:grid-cols-3">
                        <div><dt class="text-xs text-gray-400">Nominal Investasi</dt><dd class="mt-1 text-sm font-semibold text-gray-900">{{ $rupiah((float) $investment->nominal) }}</dd></div>
                        <div><dt class="text-xs text-gray-400">Tanggal Investasi</dt><dd class="mt-1 text-sm font-semibold text-gray-900">{{ $investment->tanggal_investasi->locale('id')->translatedFormat('d M Y') }}</dd></div>
                        <div><dt class="text-xs text-gray-400">Return Diterima</dt><dd class="mt-1 text-sm font-semibold text-gray-900">{{ $investment->return_diterima === null ? 'Belum ada return' : $rupiah((float) $investment->return_diterima) }}</dd></div>
                    </dl>
                    @if ($investment->status_investasi === 'aktif')
                        <details class="mt-4 border-t border-gray-100 pt-4" @if ($errors->has('return_diterima') && (int) old('investment') === $investment->getKey()) open @endif>
                            <summary class="cursor-pointer text-sm font-semibold text-[#1E4E8C] hover:underline">Catat return</summary>
                            <form method="POST" action="{{ route('investor.portfolio.return', $investment) }}" class="mt-3 space-y-3">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="investment" value="{{ $investment->getKey() }}">
                                <div>
                                    <label for="return-{{ $investment->getKey() }}" class="text-xs font-semibold text-gray-600">Total return yang sudah kamu terima (Rp)</label>
                                    <input id="return-{{ $investment->getKey() }}" name="return_diterima" type="number" inputmode="numeric" min="0" step="1" required value="{{ (int) old('investment') === $investment->getKey() ? old('return_diterima') : (int) $investment->return_diterima }}" class="mt-1.5 w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm focus:border-[#1E4E8C] focus:outline-none focus:ring-2 focus:ring-blue-100">
                                    @if ($errors->has('return_diterima') && (int) old('investment') === $investment->getKey())<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $errors->first('return_diterima') }}</p>@endif
                                </div>
                                <label class="flex items-start gap-2 text-xs text-gray-600"><input type="checkbox" name="tandai_selesai" value="1" class="mt-0.5 rounded border-gray-300"> <span>Tandai investasi ini selesai. Setelah selesai, return tidak bisa diubah lagi.</span></label>
                                <button type="submit" class="rounded-xl bg-[#1E4E8C] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#173F73]">Simpan Return</button>
                            </form>
                        </details>
                    @endif
                </article>
            @empty
                <div class="{{ $cardClass }} text-center"><p class="text-sm font-semibold text-gray-900">Tidak ada investasi dengan status ini</p></div>
            @endforelse
        </section>
    @endif
</div>
@endsection
