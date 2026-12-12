@extends('layouts.umkm')
@section('title', $title.' — UMatch')
@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"><div class="flex items-start gap-3"><a href="{{ route('umkm.dashboard') }}" class="mt-1 rounded-lg p-1 text-slate-500 hover:bg-slate-100" aria-label="Kembali"><x-icon name="arrow-left" size="20" /></a><div><h1 class="text-2xl font-extrabold tracking-tight">{{ $title }}</h1><p class="mt-1 text-sm text-slate-400">{{ $subtitle }}</p></div></div>@if(in_array($page, ['products','finance']))<a href="{{ $page === 'products' ? route('umkm.products.create') : '#' }}" class="inline-flex items-center gap-2 self-start rounded-xl bg-[#FF7043] px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-orange-600"><x-icon name="plus" size="17" />{{ $page === 'products' ? 'Tambah Produk' : 'Catat Transaksi' }}</a>@endif</div>
    @if($page === 'products')
        <div class="grid gap-4 sm:grid-cols-3"><x-stat-card value="17" label="Stok Tersedia" color="emerald" /><x-stat-card value="2" label="Stok Menipis" color="amber" /><x-stat-card value="1" label="Stok Habis" color="red" /></div>
        <section class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm"><div class="flex flex-col gap-3 border-b border-slate-100 p-4 md:flex-row"><div class="relative flex-1"><x-icon name="search" size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" /><input placeholder="Cari produk..." class="w-full rounded-xl border border-slate-200 py-2.5 pl-10 pr-4 text-sm outline-none focus:border-orange-300"></div><div class="flex gap-2 overflow-x-auto"><button class="rounded-xl bg-[#FF7043] px-4 py-2 text-xs font-bold text-white">Semua</button><button class="rounded-xl bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-500">Makanan</button><button class="rounded-xl bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-500">Snack</button><button class="rounded-xl bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-500">Minuman</button></div></div><div class="divide-y divide-slate-100">@foreach($products as $product)<div class="grid items-center gap-4 px-4 py-4 md:grid-cols-[2fr_1fr_1fr_1fr_1.5fr]"><div class="flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-orange-200 to-emerald-600 text-xl">🍲</span><div><p class="text-sm font-bold">{{ $product['name'] }}</p><p class="text-[11px] text-slate-400">PRD-000{{ $loop->iteration }} • 234 terjual</p></div></div><span class="text-xs text-slate-500">{{ $product['category'] }}</span><span class="text-sm font-bold">{{ $product['price'] }}</span><div><p class="text-xs font-bold">{{ $product['stock'] }} unit</p><div class="mt-1 h-1.5 rounded-full bg-slate-100"><div class="h-full rounded-full {{ $product['stock'] === 0 ? 'bg-red-400' : ($product['stock'] < 10 ? 'bg-amber-400' : 'bg-emerald-500') }}" style="width: {{ min(100, $product['stock'] / $product['max'] * 100) }}%"></div></div></div><div class="flex items-center gap-2"><span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $product['status'] === 'Stok Habis' ? 'bg-red-50 text-red-500' : ($product['status'] === 'Stok Menipis' ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600') }}">{{ $product['status'] }}</span><button type="button" data-toast="Menu edit {{ $product['name'] }}" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:border-orange-300">Edit</button></div></div>@endforeach</div></section>
    @elseif($page === 'orders')
        @include('umkm.partials.orders-list')
        <script>
            (() => {
                let isRefreshing = false;

                window.setInterval(async () => {
                    if (document.hidden || isRefreshing) {
                        return;
                    }

                    isRefreshing = true;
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

                        const updatedList = new DOMParser()
                            .parseFromString(await response.text(), 'text/html')
                            .getElementById('umkm-orders-list');
                        const currentList = document.getElementById('umkm-orders-list');

                        if (!updatedList || !currentList) {
                            throw new Error('Elemen daftar pesanan tidak ditemukan pada respons.');
                        }

                        currentList.replaceWith(updatedList);
                    } catch (error) {
                        console.error('Gagal memperbarui daftar pesanan UMKM.', error);
                    } finally {
                        isRefreshing = false;
                    }
                }, 5000);
            })();
        </script>
    @elseif($page === 'stock')
        <div class="grid gap-4 sm:grid-cols-3"><x-stat-card value="1" label="Produk Habis" color="red" /><x-stat-card value="2" label="Produk Menipis" color="amber" /><x-stat-card value="17" label="Produk Aman" color="emerald" /></div><section class="space-y-7">@foreach(['empty' => ['Stok Habis — Perlu Segera Diisi','red-50','red-500'], 'low' => ['Stok Menipis — Segera Restok','amber-50','amber-600'], 'safe' => ['Stok Aman','emerald-50','emerald-600']] as $state => $heading)<div><h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-{{ $heading[2] }}"><x-icon name="{{ $state === 'safe' ? 'check' : 'alert-triangle' }}" size="17" />{{ $heading[0] }}</h2><div class="grid gap-3 {{ $state === 'safe' ? 'md:grid-cols-3' : '' }}">@foreach($stockItems as $item) @if($item['state'] === $state)<div class="flex items-center gap-3 rounded-xl border border-{{ $heading[2] }}/20 bg-{{ $heading[1] }} px-4 py-3"><span class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-orange-200 to-emerald-600 text-lg">🍲</span><div class="min-w-0 flex-1"><p class="truncate text-xs font-bold">{{ $item['name'] }}</p><p class="mt-1 text-[10px] text-{{ $heading[2] }}">Stok: {{ $item['stock'] }} / {{ $item['max'] }}</p></div>@if($state !== 'safe')<button type="button" data-toast="Form restok {{ $item['name'] }}" class="rounded-lg bg-{{ $heading[2] }} px-3 py-2 text-[10px] font-bold text-white">{{ $state === 'empty' ? 'Isi Stok' : 'Restok' }}</button>@endif</div>@endif @endforeach</div></div>@endforeach</section>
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
        <div class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4" data-finance-modal><div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl"><div class="flex items-center justify-between"><div><h2 class="text-lg font-extrabold">Catat transaksi</h2><p class="mt-1 text-xs text-slate-400">Simpan catatan kas usaha kamu.</p></div><button type="button" data-finance-modal-close class="rounded-lg p-2 text-slate-400 hover:bg-slate-50" aria-label="Tutup"><x-icon name="x" size="18" /></button></div><form class="mt-5 space-y-4" method="POST" action="{{ route('umkm.finance.transactions.store') }}">@csrf<div class="grid gap-4 sm:grid-cols-2"><label class="text-xs font-semibold text-slate-500">Jenis<select name="jenis" required class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"><option value="pemasukan">Pemasukan</option><option value="pengeluaran">Pengeluaran</option></select></label><label class="text-xs font-semibold text-slate-500">Kategori<select name="fin_category_id" required class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->getKey() }}">{{ ucfirst($category->jenis) }} · {{ $category->nama_kategori }}</option>@endforeach</select></label></div><label class="block text-xs font-semibold text-slate-500">Nominal<input type="number" name="nominal" min="1" step="0.01" required class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm" placeholder="0"></label><label class="block text-xs font-semibold text-slate-500">Tanggal<input type="date" name="tanggal" value="{{ now()->toDateString() }}" required class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label><label class="block text-xs font-semibold text-slate-500">Deskripsi<textarea name="deskripsi" rows="3" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm" placeholder="Contoh: Penjualan produk...">{{ old('deskripsi') }}</textarea></label><div class="flex justify-end gap-2 pt-2"><button type="button" data-finance-modal-close class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600">Batal</button><button class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">Simpan transaksi</button></div></form></div></div>
        <script>const financeModal=document.querySelector('[data-finance-modal]');const openFinanceModal=()=>{financeModal?.classList.remove('hidden');financeModal?.classList.add('flex')};document.querySelector('[data-finance-modal-open]')?.addEventListener('click',openFinanceModal);document.querySelectorAll('[data-finance-modal-close]').forEach((button)=>button.addEventListener('click',()=>{financeModal?.classList.add('hidden');financeModal?.classList.remove('flex')}));financeModal?.addEventListener('click',(event)=>{if(event.target===financeModal){financeModal.classList.add('hidden');financeModal.classList.remove('flex')}});</script>
    @elseif($page === 'investors')
        <div class="grid gap-4 sm:grid-cols-3"><x-stat-card value="Rp 80 juta" label="Total Dana Masuk" color="emerald" /><x-stat-card value="2" label="Penawaran Aktif" color="orange" /><x-stat-card value="3" label="Mitra Investor" color="blue" /></div><section class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm"><h2 class="border-b border-slate-100 p-5 text-base font-extrabold">Penawaran Investasi Masuk</h2>@foreach($investors as $investor)<div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-slate-200 font-bold text-slate-500">{{ substr($investor['name'], 0, 1) }}</span><div class="flex-1"><p class="text-sm font-bold">{{ $investor['name'] }}</p><p class="text-[11px] text-slate-400">{{ $investor['location'] }} • {{ $investor['date'] }}</p></div><div class="text-left sm:text-right"><p class="text-sm font-extrabold">{{ $investor['amount'] }}</p><p class="text-[11px] text-slate-400">untuk {{ $investor['equity'] }}</p></div><button type="button" data-toast="Meninjau penawaran {{ $investor['name'] }}" class="rounded-xl bg-[#FF7043] px-4 py-2 text-xs font-bold text-white">Tinjau</button></div>@endforeach</section>
    @elseif($page === 'reports')
        <div class="grid gap-5 md:grid-cols-3">@foreach($reports as $report)<article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm"><h2 class="text-base font-extrabold">Laporan {{ $report['label'] }}</h2><p class="mt-1 text-xs text-slate-400">{{ $report['date'] }}</p><div class="mt-5 grid grid-cols-2 gap-3"><div><p class="text-[10px] text-slate-400">Pemasukan</p><p class="mt-1 text-sm font-extrabold text-emerald-500">Rp {{ number_format($report['income'], 0, ',', '.') }}</p></div><div><p class="text-[10px] text-slate-400">Pengeluaran</p><p class="mt-1 text-sm font-extrabold text-red-500">Rp {{ number_format($report['expense'], 0, ',', '.') }}</p></div></div><p class="mt-4 text-xs text-slate-400">{{ $report['count'] }} transaksi tercatat</p></article>@endforeach</div>
        <div class="grid gap-5 md:grid-cols-2">@foreach([['Harian','26 Sep 2026','Rp 2.100.000','28'],['Mingguan','20–26 Sep 2026','Rp 10.280.000','147'],['Bulanan','September 2026','Rp 38.500.000','512'],['Tahunan','2026','Rp 285.000.000','4820']] as $report)<article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm"><div class="flex items-start justify-between"><div><h2 class="text-base font-extrabold">Laporan {{ $report[0] }}</h2><p class="mt-1 text-xs text-slate-400">{{ $report[1] }}</p></div><span class="rounded-xl bg-orange-50 p-2 text-[#FF7043]"><x-icon name="file-text" size="18" /></span></div><div class="mt-6 grid grid-cols-2"><div><p class="text-[10px] text-slate-400">Total Omzet</p><p class="mt-1 text-lg font-extrabold">{{ $report[2] }}</p></div><div><p class="text-[10px] text-slate-400">Total Pesanan</p><p class="mt-1 text-lg font-extrabold">{{ $report[3] }}</p></div></div><button type="button" data-toast="Laporan {{ $report[0] }} sedang disiapkan" class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl border border-[#FF7043] py-2 text-xs font-bold text-[#FF7043] hover:bg-orange-50"><x-icon name="arrow-right" size="15" />Unduh PDF</button></article>@endforeach</div>
    @else
        <section class="mx-auto max-w-2xl space-y-5"><div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm"><div class="h-20 bg-gradient-to-r from-[#FF7043] to-amber-400"></div><div class="-mt-8 px-6 pb-6"><span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white text-3xl shadow-lg">🏪</span><div class="mt-4 flex items-center gap-2"><h2 class="text-xl font-extrabold">Dapur Batak</h2><span class="rounded-full bg-emerald-100 px-2 py-1 text-[10px] font-bold text-emerald-600">✓ Verified</span></div><p class="text-sm text-slate-400">Kuliner & Makanan</p><div class="mt-5 grid grid-cols-4 gap-2">@foreach([['20','Produk'],['2.4K','Terjual'],['4.8','Rating'],['312','Ulasan']] as $stat)<div class="rounded-xl bg-orange-50 p-3 text-center"><p class="font-extrabold">{{ $stat[0] }}</p><p class="text-[10px] text-slate-400">{{ $stat[1] }}</p></div>@endforeach</div></div></div><div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm"><h2 class="font-extrabold">Informasi Toko</h2><div class="mt-5 grid gap-5 text-sm sm:grid-cols-2"><div><p class="text-[11px] text-slate-400">Nama Toko</p><p class="mt-2 font-semibold">Dapur Batak</p></div><div><p class="text-[11px] text-slate-400">Nama Pemilik</p><p class="mt-2 font-semibold">Barbie Hutahean</p></div><div class="sm:col-span-2"><p class="text-[11px] text-slate-400">Bio Toko</p><p class="mt-2 leading-6 text-slate-600">Restoran masakan tradisional Batak khas Sumatera Utara. Nikmati cita rasa autentik Arsik, Naniura, dan Saksang langsung dari dapur kami.</p></div><div><p class="text-[11px] text-slate-400">Alamat</p><p class="mt-2 font-semibold">Jl. Letjen Jamin Ginting No.5, Medan</p></div><div><p class="text-[11px] text-slate-400">Jam Operasional</p><p class="mt-2 font-semibold">Sen–Sab 08.00–21.00</p></div></div></div></section>
    @endif
</div>
@if($page === 'products')
<script>
const productSearchInput = document.querySelector('[placeholder="Cari produk..."]');
const productSection = productSearchInput?.closest('section');
const productRows = productSection ? [...productSection.querySelectorAll('.divide-y > div')] : [];
const categoryBar = productSearchInput?.parentElement?.nextElementSibling;
let activeProductCategory = 'Semua';

if (productSearchInput && categoryBar) {
    const productCategories = ['Semua', ...new Set(productRows.map((row) => row.querySelector('span.text-xs')?.textContent.trim()).filter(Boolean))];
    categoryBar.innerHTML = productCategories.map((category) => `<button type="button" data-product-category="${category}" class="rounded-xl px-4 py-2 text-xs font-semibold ${category === 'Semua' ? 'bg-[#FF7043] text-white' : 'bg-slate-50 text-slate-500'}">${category}</button>`).join('');

    const filterProducts = () => {
        const keyword = productSearchInput.value.trim().toLowerCase();
        productRows.forEach((row) => {
            const category = row.querySelector('span.text-xs')?.textContent.trim() || '';
            const matchesCategory = activeProductCategory === 'Semua' || category === activeProductCategory;
            const matchesSearch = row.textContent.toLowerCase().includes(keyword);
            row.classList.toggle('hidden', !matchesCategory || !matchesSearch);
        });
    };

    categoryBar.addEventListener('click', (event) => {
        const button = event.target.closest('[data-product-category]');
        if (!button) return;
        activeProductCategory = button.dataset.productCategory;
        categoryBar.querySelectorAll('[data-product-category]').forEach((categoryButton) => {
            const isActive = categoryButton === button;
            categoryButton.classList.toggle('bg-[#FF7043]', isActive);
            categoryButton.classList.toggle('text-white', isActive);
            categoryButton.classList.toggle('bg-slate-50', !isActive);
            categoryButton.classList.toggle('text-slate-500', !isActive);
        });
        filterProducts();
    });

    productSearchInput.addEventListener('input', filterProducts);
}
</script>
@endif
@endsection
