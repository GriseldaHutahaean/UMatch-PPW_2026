@extends('layouts.umkm')
@section('title', $title.' — UMatch')
@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"><div class="flex items-start gap-3"><a href="{{ route('umkm.dashboard') }}" class="mt-1 rounded-lg p-1 text-slate-500 hover:bg-slate-100" aria-label="Kembali"><x-icon name="arrow-left" size="20" /></a><div><h1 class="text-2xl font-extrabold tracking-tight">{{ $title }}</h1><p class="mt-1 text-sm text-slate-400">{{ $subtitle }}</p></div></div>@if($page === 'finance')<button type="button" data-finance-modal-open class="inline-flex items-center gap-2 self-start rounded-xl bg-[#FF7043] px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-orange-600"><x-icon name="plus" size="17" />Catat Transaksi</button>@endif</div>
    @if (session('success'))<div role="status" class="rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>@endif
    @if($page === 'orders')
        @include('umkm.partials.orders-list')
        <script>
            (() => {
                const interval = 5000;
                let delay = interval;
                let timer = null;
                let inFlight = false;

                const schedule = (nextDelay) => {
                    window.clearTimeout(timer);
                    if (!document.hidden) {
                        timer = window.setTimeout(refresh, nextDelay);
                    }
                };

                const refresh = async () => {
                    if (document.hidden || inFlight) {
                        return;
                    }

                    inFlight = true;
                    try {
                        const url = new URL(window.location.href);
                        url.searchParams.set('partial', '1');
                        const response = await fetch(url, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'text/html',
                            },
                        });
                        if (!response.ok) {
                            throw new Error(`Permintaan pembaruan pesanan gagal (${response.status}).`);
                        }

                        const updatedList = new DOMParser().parseFromString(await response.text(), 'text/html')
                            .getElementById('umkm-orders-list');
                        const currentList = document.getElementById('umkm-orders-list');
                        if (!updatedList || !currentList) {
                            throw new Error('Elemen daftar pesanan tidak ditemukan pada respons.');
                        }
                        if (updatedList.innerHTML !== currentList.innerHTML && !currentList.contains(document.activeElement)) {
                            currentList.innerHTML = updatedList.innerHTML;
                        }
                        delay = interval;
                    } catch (error) {
                        console.error('Gagal memperbarui daftar pesanan UMKM.', error);
                        delay = Math.min(delay * 2, 120000);
                    } finally {
                        inFlight = false;
                        schedule(delay);
                    }
                };

                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) {
                        window.clearTimeout(timer);
                    } else {
                        delay = interval;
                        refresh();
                    }
                });

                schedule(interval);
            })();
        </script>
    @elseif($page === 'stock')
        <div class="grid gap-4 sm:grid-cols-3"><x-stat-card :value="$stockCounts['empty']" label="Produk Habis" color="red" /><x-stat-card :value="$stockCounts['low']" label="Produk Menipis" color="amber" /><x-stat-card :value="$stockCounts['safe']" label="Produk Aman" color="emerald" /></div>
        @if($stockItems === [])
            <p class="rounded-2xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-500">Belum ada produk yang terdaftar.</p>
        @else
        <section class="space-y-7">
            @foreach([
                'empty' => ['Stok Habis — Perlu Segera Diisi', 'text-rose-700', 'border-rose-100', 'bg-rose-50'],
                'low' => ['Stok Menipis — Segera Restok', 'text-amber-700', 'border-amber-100', 'bg-amber-50'],
                'safe' => ['Stok Aman', 'text-emerald-700', 'border-emerald-100', 'bg-emerald-50'],
            ] as $state => $heading)
                <div>
                    <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold {{ $heading[1] }}"><x-icon name="{{ $state === 'safe' ? 'check' : 'alert-triangle' }}" size="17" />{{ $heading[0] }}</h2>
                    <div class="grid gap-3 {{ $state === 'safe' ? 'md:grid-cols-3' : '' }}">
                        @foreach($stockItems as $item)
                            @if($item['state'] === $state)
                                <article class="flex items-center gap-3 rounded-xl border {{ $heading[2] }} {{ $heading[3] }} px-4 py-3">
                                    <div class="min-w-0 flex-1"><p class="truncate text-xs font-bold">{{ $item['name'] }}</p><p class="mt-1 text-[10px] {{ $heading[1] }}">Stok: {{ $item['stock'] }} {{ $item['unit'] }}</p></div>
                                    <a href="{{ route('umkm.products.edit', $item['id']) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-[10px] font-bold text-slate-700 hover:border-emerald-300">Ubah stok</a>
                                </article>
                            @endif
                        @endforeach
                        @if(!collect($stockItems)->contains('state', $state))
                            <p class="text-sm text-slate-500">Tidak ada produk pada kategori stok ini.</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </section>
        @endif
    @elseif($page === 'finance')
        @php
            $chartData = $cashFlow->groupBy(fn ($item) => $item->tanggal->format('Y-m-d'))->map(fn ($items, $date) => ['label' => \Carbon\Carbon::parse($date)->format('d M'), 'income' => (float) $items->where('jenis', 'pemasukan')->sum('total'), 'expense' => (float) $items->where('jenis', 'pengeluaran')->sum('total')])->values();
            $chartMax = max(1, (float) $chartData->flatMap(fn ($item) => [$item['income'], $item['expense']])->max());
            $expenseTotal = max(1, $expense);
            $donutStops = [];
            $donutColors = ['#047857', '#34D399', '#F59E0B', '#94A3B8'];
            $donutStart = 0;
            foreach ($expenseDistribution->take(4) as $index => $item) {
                $donutEnd = $donutStart + ($item['total'] / $expenseTotal * 360);
                $donutStops[] = $donutColors[$index]." {$donutStart}deg {$donutEnd}deg";
                $donutStart = $donutEnd;
            }
            if ($donutStart < 360) {
                $donutStops[] = '#E2E8F0 '.$donutStart.'deg 360deg';
            }
        @endphp
        <div class="space-y-5">
            <form class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:flex-wrap sm:items-end" method="GET" action="{{ route('umkm.finance') }}">
                <label class="flex-1 text-xs font-semibold text-slate-500">Dari<input type="date" name="from" value="{{ $from }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-emerald-600"></label>
                <label class="flex-1 text-xs font-semibold text-slate-500">Sampai<input type="date" name="to" value="{{ $to }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-emerald-600"></label>
                <button class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800" type="submit">Terapkan</button>
                <a href="{{ route('umkm.finance') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
            </form>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach([['Saldo Kas', $balance, 'emerald', 'trend'], ['Total Pemasukan', $income, 'emerald', 'trending-up'], ['Total Pengeluaran', $expense, 'red', 'bar-chart'], ['Arus Kas Bersih', $balance, $balance >= 0 ? 'emerald' : 'red', 'trend']] as [$label, $value, $color, $icon])
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div class="flex items-start justify-between"><p class="text-xs font-semibold text-slate-500">{{ $label }}</p><span class="rounded-xl p-2 {{ $color === 'red' ? 'bg-red-50 text-red-600' : 'bg-emerald-50 text-emerald-600' }}"><x-icon name="{{ $icon }}" size="17" /></span></div><p class="mt-4 text-xl font-extrabold tracking-tight text-slate-900">Rp {{ number_format($value, 0, ',', '.') }}</p><p class="mt-1 text-[11px] text-slate-400">Periode {{ \Carbon\Carbon::parse($from)->format('d M Y') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</p></article>
                @endforeach
            </div>
            <div class="grid gap-5 xl:grid-cols-[1.6fr_1fr]">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div class="flex items-center justify-between"><div><h2 class="font-extrabold">Arus kas</h2><p class="mt-1 text-xs text-slate-400">Pemasukan dan pengeluaran per hari</p></div><div class="flex gap-3 text-[11px] font-semibold"><span class="text-emerald-700">● Masuk</span><span class="text-red-600">● Keluar</span></div></div><div class="mt-8 flex h-56 items-end gap-2 overflow-x-auto border-b border-slate-100 pb-7">@forelse($chartData as $bar)<div class="flex min-w-10 flex-1 items-end justify-center gap-1 self-stretch" title="{{ $bar['label'] }}"><div class="w-3 rounded-t-md bg-emerald-500" style="height: {{ max(4, $bar['income'] / $chartMax * 100) }}%"></div><div class="w-3 rounded-t-md bg-red-400" style="height: {{ max(4, $bar['expense'] / $chartMax * 100) }}%"></div><span class="absolute mt-64 text-[10px] text-slate-400">{{ $bar['label'] }}</span></div>@empty<div class="flex w-full items-center justify-center text-sm text-slate-400">Belum ada arus kas pada periode ini.</div>@endforelse</div></section>
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="font-extrabold">Distribusi pengeluaran</h2><p class="mt-1 text-xs text-slate-400">Berdasarkan kategori tercatat</p><div class="mt-5 flex items-center gap-5">@if($expenseDistribution->isNotEmpty())<div class="h-32 w-32 shrink-0 rounded-full" style="background: conic-gradient({{ implode(', ', $donutStops) }}); mask: radial-gradient(transparent 52%, #000 53%); -webkit-mask: radial-gradient(transparent 52%, #000 53%);"></div><div class="space-y-2 text-xs">@foreach($expenseDistribution->take(4) as $index => $item)<div class="flex items-center justify-between gap-4"><span class="flex items-center gap-2 text-slate-600"><i class="h-2 w-2 rounded-full" style="background-color: {{ $donutColors[$index] }}"></i>{{ $item['label'] }}</span><strong>Rp {{ number_format($item['total'], 0, ',', '.') }}</strong></div>@endforeach</div>@else<div class="flex h-32 w-full items-center justify-center text-sm text-slate-400">Belum ada pengeluaran.</div>@endif</div></section>
            </div>
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div class="flex items-center justify-between"><div><h2 class="font-extrabold">Smart Financial Insights</h2><p class="mt-1 text-xs text-slate-400">Saran berbasis pola transaksi periode ini</p></div><x-icon name="trend" size="20" class="text-emerald-600" /></div><div class="mt-4 grid gap-3 md:grid-cols-2">@foreach($insights as $insight)<div class="rounded-xl p-4 {{ match($insight['tone']) { 'red' => 'bg-red-50', 'amber' => 'bg-amber-50', 'blue' => 'bg-blue-50', 'emerald' => 'bg-emerald-50', default => 'bg-slate-50' } }}"><p class="text-sm font-bold {{ match($insight['tone']) { 'red' => 'text-red-700', 'amber' => 'text-amber-700', 'blue' => 'text-blue-700', 'emerald' => 'text-emerald-700', default => 'text-slate-700' } }}">{{ $insight['title'] }}</p><p class="mt-1 text-xs leading-5 text-slate-600">{{ $insight['body'] }}</p></div>@endforeach</div></section>
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><div class="flex flex-col gap-3 border-b border-slate-200 p-5 lg:flex-row lg:items-end lg:justify-between"><div><h2 class="font-extrabold">Riwayat transaksi</h2><p class="mt-1 text-xs text-slate-400">{{ $transactions->total() }} transaksi ditemukan</p></div><div class="flex flex-col gap-2 sm:flex-row"><form class="flex flex-col gap-2 sm:flex-row" method="GET"><input type="hidden" name="from" value="{{ $from }}"><input type="hidden" name="to" value="{{ $to }}"><input name="q" value="{{ request('q') }}" placeholder="Cari transaksi..." class="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-emerald-600"><select name="jenis" class="rounded-xl border border-slate-200 px-3 py-2 text-sm" onchange="this.form.submit()"><option value="">Semua jenis</option><option value="pemasukan" @selected(request('jenis') === 'pemasukan')>Pemasukan</option><option value="pengeluaran" @selected(request('jenis') === 'pengeluaran')>Pengeluaran</option></select><button class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold" type="submit">Cari</button></form><button type="button" data-finance-modal-open class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-800"><x-icon name="plus" size="16" />Catat transaksi</button></div></div><div class="overflow-x-auto"><table class="w-full min-w-[680px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-400"><tr><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Deskripsi</th><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Jenis</th><th class="px-5 py-3 text-right">Nominal</th></tr></thead><tbody class="divide-y divide-slate-100">@forelse($transactions as $transaction)<tr><td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ $transaction->tanggal->format('d M Y') }}</td><td class="px-5 py-4 font-semibold">{{ $transaction->deskripsi ?: 'Tanpa deskripsi' }}</td><td class="px-5 py-4 text-slate-500">{{ $transaction->category?->nama_kategori ?? 'Tanpa kategori' }}</td><td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $transaction->jenis === 'pemasukan' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-600' }}">{{ ucfirst($transaction->jenis) }}</span></td><td class="px-5 py-4 text-right font-extrabold {{ $transaction->jenis === 'pemasukan' ? 'text-emerald-700' : 'text-red-600' }}">{{ $transaction->jenis === 'pemasukan' ? '+' : '-' }} Rp {{ number_format((float) $transaction->nominal, 0, ',', '.') }}</td></tr>@empty<tr><td colspan="5" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada transaksi yang sesuai filter.</td></tr>@endforelse</tbody></table></div><div class="border-t border-slate-100 px-5 py-4">{{ $transactions->links() }}</div></section>
        </div>
        <div class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4" data-finance-modal><div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl"><div class="flex items-center justify-between"><div><h2 class="text-lg font-extrabold">Catat transaksi</h2><p class="mt-1 text-xs text-slate-400">Simpan catatan kas usaha kamu.</p></div><button type="button" data-finance-modal-close class="rounded-lg p-2 text-slate-400 hover:bg-slate-50" aria-label="Tutup"><x-icon name="x" size="18" /></button></div><form class="mt-5 space-y-4" method="POST" action="{{ route('umkm.finance.transactions.store') }}">@csrf<div class="grid gap-4 sm:grid-cols-2"><label class="text-xs font-semibold text-slate-500">Jenis<select name="jenis" required class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"><option value="pemasukan">Pemasukan</option><option value="pengeluaran">Pengeluaran</option></select></label><label class="text-xs font-semibold text-slate-500">Kategori<select name="fin_category_id" required class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->getKey() }}">{{ ucfirst($category->jenis) }} · {{ $category->nama_kategori }}</option>@endforeach</select></label></div><label class="block text-xs font-semibold text-slate-500">Nominal<input type="number" name="nominal" min="1" step="0.01" required class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm" placeholder="0"></label><label class="block text-xs font-semibold text-slate-500">Tanggal<input type="date" name="tanggal" value="{{ now('Asia/Jakarta')->toDateString() }}" required class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label><label class="block text-xs font-semibold text-slate-500">Deskripsi<textarea name="deskripsi" rows="3" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm" placeholder="Contoh: Penjualan produk...">{{ old('deskripsi') }}</textarea></label><div class="flex justify-end gap-2 pt-2"><button type="button" data-finance-modal-close class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600">Batal</button><button class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">Simpan transaksi</button></div></form></div></div>
        <script>const financeModal=document.querySelector('[data-finance-modal]');const openFinanceModal=()=>{financeModal?.classList.remove('hidden');financeModal?.classList.add('flex')};document.querySelectorAll('[data-finance-modal-open]').forEach((button)=>button.addEventListener('click',openFinanceModal));document.querySelectorAll('[data-finance-modal-close]').forEach((button)=>button.addEventListener('click',()=>{financeModal?.classList.add('hidden');financeModal?.classList.remove('flex')}));financeModal?.addEventListener('click',(event)=>{if(event.target===financeModal){financeModal.classList.add('hidden');financeModal.classList.remove('flex')}});</script>
    @elseif($page === 'investors')
        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card :value="'Rp '.number_format($investmentSummary['recorded_amount'], 0, ',', '.')" label="Investasi Tercatat" color="emerald" />
            <x-stat-card :value="$investmentSummary['pending_offers']" label="Penawaran Menunggu" color="orange" />
            <x-stat-card :value="$investmentSummary['investor_count']" label="Investor dengan Investasi" color="blue" />
        </div>
        <section class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">
            <h2 class="border-b border-slate-100 p-5 text-base font-extrabold">Penawaran Investasi Masuk</h2>
            @forelse($offers as $offer)
                @php($investorName = $offer->investorProfile?->user?->nama ?? 'Investor')
                @php($offerStatus = ['menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'][$offer->status_penawaran] ?? ucfirst($offer->status_penawaran))
                <article class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-emerald-50 font-bold text-emerald-700">{{ mb_strtoupper(mb_substr($investorName, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1"><p class="text-sm font-bold">{{ $investorName }}</p><p class="text-[11px] text-slate-400">{{ $offer->tanggal_pengajuan?->format('d M Y, H:i') }} · {{ $offer->skema_investasi }}</p></div>
                    <div class="text-left sm:text-right"><p class="text-sm font-extrabold">Rp {{ number_format((float) $offer->jumlah_penawaran, 0, ',', '.') }}</p><p class="text-[11px] text-slate-500">{{ $offerStatus }} · {{ $offer->investment ? 'Investasi tercatat' : 'Belum ada investasi' }}</p></div>
                    @if($offer->status_penawaran === 'menunggu')
                        <form method="POST" action="{{ route('umkm.investors.update', $offer) }}" class="flex gap-2">
                            @csrf
                            @method('PATCH')
                            <button name="status_penawaran" value="diterima" class="rounded-xl bg-emerald-700 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-800">Terima</button>
                            <button name="status_penawaran" value="ditolak" class="rounded-xl border border-rose-200 px-3 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50">Tolak</button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="p-8 text-center text-sm text-slate-500">Belum ada penawaran investasi untuk toko ini.</p>
            @endforelse
        </section>
    @elseif($page === 'store')
        <section class="mx-auto max-w-3xl rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-7">
            <div class="mb-6 flex items-center gap-4">
                @if($profile->user?->foto_profil)
                    <img src="{{ asset('storage/'.$profile->user->foto_profil) }}" alt="" class="h-14 w-14 rounded-2xl object-cover">
                @else
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-lg font-extrabold text-emerald-700">{{ mb_strtoupper(mb_substr($profile->nama_usaha, 0, 1)) }}</span>
                @endif
                <div><h2 class="text-lg font-extrabold">{{ $profile->nama_usaha }}</h2><p class="text-sm text-slate-500">Pemilik: {{ $profile->user?->nama ?? '—' }} · {{ ucfirst(str_replace('_', ' ', $profile->status_verifikasi)) }}</p></div>
            </div>
            @if (filled($profile->catatan_verifikasi) && in_array($profile->status_verifikasi, ['rejected', 'revision_required'], true))
                <div class="mb-5 rounded-xl border {{ $profile->status_verifikasi === 'rejected' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-amber-200 bg-amber-50 text-amber-800' }} px-4 py-3 text-xs">
                    <p class="font-bold">Catatan Verifikasi Admin ({{ $profile->status_verifikasi === 'rejected' ? 'Ditolak' : 'Perlu Perbaikan' }}):</p>
                    <p class="mt-1">{{ $profile->catatan_verifikasi }}</p>
                </div>
            @endif
            <form method="POST" action="{{ route('umkm.store.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <label class="block text-sm font-semibold text-slate-600">Nama toko<input name="nama_usaha" value="{{ old('nama_usaha', $profile->nama_usaha) }}" required maxlength="255" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                <label class="block text-sm font-semibold text-slate-600">Kategori usaha<input name="kategori_usaha" value="{{ old('kategori_usaha', $profile->kategori_usaha) }}" required maxlength="255" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                <label class="block text-sm font-semibold text-slate-600">Deskripsi<textarea name="deskripsi" rows="4" maxlength="5000" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">{{ old('deskripsi', $profile->deskripsi) }}</textarea></label>
                <label class="block text-sm font-semibold text-slate-600">Alamat toko<textarea name="alamat_usaha" rows="2" maxlength="2000" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">{{ old('alamat_usaha', $profile->alamat_usaha) }}</textarea></label>
                <label class="block text-sm font-semibold text-slate-600">Kontak toko<input name="kontak_usaha" value="{{ old('kontak_usaha', $profile->kontak_usaha) }}" maxlength="255" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                @if($errors->any())<ul class="text-sm text-rose-600">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
                <button class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">Simpan Profil Toko</button>
            </form>
        </section>
    @endif
</div>
@endsection
