<div id="umkm-dashboard-metrics" class="space-y-6">
    @php
        $growthLabel = $dashboard['revenueGrowth'] === null
            ? 'Belum ada data pembanding'
            : (($dashboard['revenueGrowth'] >= 0 ? '+' : '').number_format($dashboard['revenueGrowth'], 1, ',', '.').'% dari bulan lalu');
    @endphp

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan performa">
        <article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-500">Omzet Bulan Ini</p>
            <p class="mt-4 text-2xl font-extrabold tracking-tight">Rp {{ number_format($dashboard['monthRevenue'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ $dashboard['monthTransactions'] }} transaksi berhasil · {{ $growthLabel }}</p>
        </article>
        <article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-500">Total Pesanan</p>
            <p class="mt-4 text-2xl font-extrabold tracking-tight">{{ number_format($dashboard['totalOrders'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">Sepanjang waktu</p>
        </article>
        <article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-500">Total Pelanggan</p>
            <p class="mt-4 text-2xl font-extrabold tracking-tight">{{ number_format($dashboard['totalCustomers'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">Pelanggan dengan pembayaran berhasil</p>
        </article>
        <article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-500">Stok Perlu Perhatian</p>
            <p class="mt-4 text-2xl font-extrabold tracking-tight">{{ number_format($dashboard['lowStockProducts'], 0, ',', '.') }} menipis</p>
            <p class="mt-1 text-xs text-slate-400">{{ number_format($dashboard['outOfStockProducts'], 0, ',', '.') }} produk habis</p>
        </article>
    </section>

    <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6">
        <div>
            <h2 class="text-base font-bold">Omzet 7 Hari Terakhir</h2>
            <p class="mt-1 text-xs text-slate-400">Pembayaran berhasil, berdasarkan tanggal lokal Asia/Jakarta</p>
        </div>
        @if ($dashboard['hasWeeklySales'])
            <div class="mt-6 grid h-48 grid-cols-7 items-end gap-2 border-b border-slate-100 pb-2 sm:gap-4">
                @foreach ($dashboard['weeklySales'] as $day)
                    <div class="group flex h-full min-w-0 flex-col items-center justify-end gap-2 text-center" title="{{ $day['formatted'] }}">
                        <div class="flex h-36 w-full items-end">
                            <div class="w-full rounded-t-lg bg-emerald-600 transition-colors group-hover:bg-emerald-700" style="height: {{ $day['height'] }}%"></div>
                        </div>
                        <span class="text-[10px] text-slate-400 sm:text-xs">{{ $day['day'] }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <div class="mt-6 flex h-36 items-center justify-center rounded-xl bg-slate-50 text-sm text-slate-500">Belum ada pembayaran berhasil dalam 7 hari terakhir.</div>
        @endif
    </section>

    <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6">
        <div>
            <h2 class="text-base font-bold">Ringkasan pesanan</h2>
            <dl class="my-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach (['menunggu_pembayaran'=>'Menunggu pembayaran','baru'=>'Masuk','diproses'=>'Diproses','selesai'=>'Selesai'] as $key=>$label)
                    <div><dt class="text-xs text-slate-600">{{ $label }}</dt><dd class="font-bold">{{ $dashboard['orderCounts']->get($key,0) }}</dd></div>
                @endforeach
            </dl>
            @foreach ($dashboard['periodSales'] as $label=>$periods)
                <details class="mb-3 rounded-xl bg-emerald-50 p-3">
                    <summary class="cursor-pointer font-semibold">Omzet {{ $label }}</summary>
                    @foreach ($periods as $period=>$amount)
                        <div class="mt-2 grid grid-cols-[6rem_1fr] gap-2 text-xs"><span>{{ $period }}</span><div>Rp {{ number_format($amount,0,',','.') }}<div class="h-2 rounded bg-emerald-600" style="width: {{ max($periods) ? $amount/max($periods)*100 : 0 }}%"></div></div></div>
                    @endforeach
                </details>
            @endforeach
            <h2 class="text-base font-bold">Produk Terlaris</h2>
            <p class="mt-1 text-xs text-slate-400">Diurutkan dari jumlah unit pada pesanan yang telah dibayar</p>
        </div>
        @if ($dashboard['bestSellingProducts'] !== [])
            <div class="mt-5 divide-y divide-slate-100">
                @foreach ($dashboard['bestSellingProducts'] as $index => $product)
                    <article class="grid grid-cols-[24px_48px_minmax(0,1fr)] items-center gap-3 py-3 sm:grid-cols-[24px_48px_minmax(0,1fr)_minmax(120px,0.8fr)]">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-50 text-xs font-bold text-emerald-700">{{ $index + 1 }}</span>
                        <div class="h-12 w-12 overflow-hidden rounded-xl bg-slate-50">
                            @if ($product['photo'])
                                <img src="{{ asset('storage/'.$product['photo']) }}" alt="" class="h-full w-full object-cover">
                            @else
                                <span class="flex h-full items-center justify-center text-emerald-700"><x-icon name="package" size="21" /></span>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold">{{ $product['name'] }}</p>
                            <p class="mt-1 text-xs text-slate-400">{{ number_format($product['quantity'], 0, ',', '.') }} unit terjual</p>
                        </div>
                        <p class="col-span-3 pl-[84px] text-sm font-bold text-emerald-700 sm:col-span-1 sm:pl-0">Rp {{ number_format($product['revenue'], 0, ',', '.') }}</p>
                    </article>
                @endforeach
            </div>
        @else
            <div class="mt-5 rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-500">Belum ada penjualan dengan pembayaran berhasil.</div>
        @endif
        <a href="{{ route('umkm.products') }}" class="mt-4 inline-flex text-sm font-semibold text-emerald-700 hover:text-emerald-800">Kelola produk</a>
    </section>

    <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6">
        <div>
            <h2 class="text-base font-bold">Aktivitas Terkini</h2>
            <p class="mt-1 text-xs text-slate-400">Notifikasi sistem yang tercatat untuk akun usaha ini</p>
        </div>
        @forelse ($dashboard['recentActivity'] as $activity)
            <article class="border-b border-slate-100 py-4 last:border-0">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold">{{ $activity['title'] }}</p>
                        <p class="mt-1 text-xs leading-5 text-slate-500">{{ $activity['description'] }}</p>
                    </div>
                    <time class="shrink-0 text-[10px] text-slate-400">{{ \Carbon\Carbon::parse($activity['timestamp'], 'UTC')->setTimezone('Asia/Jakarta')->format('d M, H:i') }}</time>
                </div>
            </article>
        @empty
            <p class="mt-5 rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-500">Belum ada aktivitas yang tercatat.</p>
        @endforelse
    </section>
</div>
