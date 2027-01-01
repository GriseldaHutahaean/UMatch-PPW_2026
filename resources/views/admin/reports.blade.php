@extends('layouts.admin')

@php($activeMenu = 'report')

@section('title', 'Laporan Platform')
@section('page_code', 'ADM-11')
@section('page_title', 'Laporan Platform')

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb & Header --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <nav class="mb-1.5 flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
                <a href="{{ route('admin.dashboard') }}" class="font-medium transition hover:text-slate-600">Admin Panel</a>
                <span aria-hidden="true">›</span>
                <span class="font-semibold text-slate-700">Laporan Platform</span>
            </nav>
            <p class="text-sm text-slate-500">Analisis pertumbuhan pengguna dan aktivitas transaksi platform berdasarkan data aktual.</p>
        </div>

        {{-- Date Range Filter & Export --}}
        <form id="rep-filter-form" method="GET" action="{{ route('admin.reports') }}" class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200/80 bg-white p-2 shadow-xs">
            <input id="rep-start" name="start_date" type="date" value="{{ $filters['start_date'] }}" class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 outline-none focus:border-[#009e91]">
            <span class="text-xs text-slate-400">s/d</span>
            <input id="rep-end" name="end_date" type="date" value="{{ $filters['end_date'] }}" class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 outline-none focus:border-[#009e91]">
            <button type="submit" class="h-9 rounded-lg bg-[#009e91] px-4 text-xs font-bold text-white transition hover:bg-[#00857a]">
                Terapkan rentang
            </button>
            <a
                id="rep-export-link"
                href="{{ route('admin.reports.export', ['start_date' => $filters['start_date'], 'end_date' => $filters['end_date']]) }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3.5 text-xs font-bold text-slate-700 transition hover:border-[#009e91] hover:bg-teal-50 hover:text-[#009e91]"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Unduh laporan
            </a>
        </form>
    </div>

    <div id="sync-error-banner" class="hidden items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
        <span>Koneksi real-time terputus. Menampilkan laporan terakhir — mencoba menyambung ulang...</span>
    </div>

    {{-- Summary Cards (Cumulative Actual Data) --}}
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="adm-card adm-card-hover p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Pengguna</p>
                    <p id="rep-total-users" class="mt-2.5 text-3xl font-extrabold tracking-tight text-slate-900 tabular-nums">{{ $report['summary']['total_users_formatted'] }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">Akun pengguna terdaftar (kumulatif)</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-[#009e91]">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
            </div>
        </div>
        <div class="adm-card adm-card-hover p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Nilai Investasi</p>
                    <p id="rep-investment-total" class="mt-2.5 text-2xl font-extrabold tracking-tight text-slate-900 tabular-nums sm:text-3xl">{{ $report['summary']['completed_investment_formatted'] }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">Investasi selesai (kumulatif)</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
        </div>
    </div>

    {{-- Chart + Activity Table --}}
    <div class="grid gap-6 lg:grid-cols-2">

        {{-- Horizontal Bar Chart: Akun Berdasarkan Peran --}}
        <section class="adm-card p-5 sm:p-6">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Akun Berdasarkan Peran</h2>
                    <p id="rep-period-label" class="mt-0.5 text-[11px] text-slate-400">Pendaftaran baru periode {{ $report['period_label'] }}</p>
                </div>
            </div>

            <div id="rep-role-chart" class="mt-6 space-y-5">
                @foreach ($report['role_chart'] as $bar)
                    <div>
                        <div class="mb-1.5 flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-700">{{ $bar['label'] }}</span>
                            <span class="font-extrabold text-slate-900 tabular-nums">{{ $bar['count_formatted'] }} akun</span>
                        </div>
                        <div class="h-3 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full transition-all duration-300 {{ $bar['bar_class'] }}" style="width: {{ $bar['width_percent'] }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Activity Summary Table --}}
        <section class="adm-card p-5 sm:p-6">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Ringkasan Aktivitas Platform</h2>
                <p class="mt-0.5 text-[11px] text-slate-400">Perbandingan periode terpilih terhadap periode sebelumnya dengan durasi sama</p>
            </div>

            <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200/80">
                <table class="adm-table w-full text-left">
                    <thead>
                        <tr>
                            <th class="px-4 py-3">Metrik</th>
                            <th class="px-3 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-right">Perubahan</th>
                        </tr>
                    </thead>
                    <tbody id="rep-activity-body" class="divide-y divide-slate-100 text-xs">
                        @foreach ($report['activity_rows'] as $row)
                            <tr>
                                <td class="px-4 py-3.5 font-semibold text-slate-800">{{ $row['metric'] }}</td>
                                <td class="px-3 py-3.5 text-right font-extrabold text-slate-900 tabular-nums">{{ $row['total_formatted'] }}</td>
                                <td class="px-4 py-3.5 text-right font-bold tabular-nums {{ $row['change_class'] }}">{{ $row['change_label'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

    </div>
</div>
<section class="adm-card mt-6 p-5 sm:p-6">
    <div class="flex items-center justify-between gap-2">
        <div>
            <h2 class="text-sm font-extrabold text-slate-900">Riwayat tawaran investasi</h2>
            <p class="mt-0.5 text-[11px] text-slate-400">Log perubahan status dan nominal penawaran investasi terbaru.</p>
        </div>
    </div>
    <div class="mt-4 divide-y divide-slate-100">
        @forelse($offerHistory as $entry)
            <div class="flex flex-col gap-1 py-3 text-xs sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="font-bold text-slate-900">#{{ $entry->offer_id }} · {{ $entry->nama_usaha }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-500">
                        {{ $entry->nama ?? 'Status awal saat migrasi' }} · {{ $entry->skema_investasi }}
                        @if($entry->expected_return !== null) · Ekspektasi {{ $entry->expected_return }}% (tidak dijamin) @endif
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-3">
                    <span class="font-extrabold text-slate-900 tabular-nums">Rp {{ number_format($entry->jumlah_penawaran, 0, ',', '.') }}</span>
                    <span class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[10px] font-bold text-slate-700">{{ \App\Models\InvestmentOffer::STATUSES[$entry->status_penawaran]['label'] ?? $entry->status_penawaran }}</span>
                    <span class="text-[11px] text-slate-400 tabular-nums">{{ $entry->created_at }}</span>
                </div>
            </div>
        @empty
            <p class="py-6 text-center text-xs font-medium text-slate-400">Belum ada perubahan tawaran.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $offerHistory->links() }}</div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const endpoint = @json(route('admin.reports'));
    const exportBase = @json(route('admin.reports.export'));
    const form = document.getElementById('rep-filter-form');
    const startInput = document.getElementById('rep-start');
    const endInput = document.getElementById('rep-end');
    const exportLink = document.getElementById('rep-export-link');
    const errorBanner = document.getElementById('sync-error-banner');

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function updateExportLink() {
        const params = new URLSearchParams();
        if (startInput.value) { params.set('start_date', startInput.value); }
        if (endInput.value) { params.set('end_date', endInput.value); }
        exportLink.href = exportBase + '?' + params.toString();
    }

    async function refreshReport() {
        const params = new URLSearchParams();
        if (startInput.value) { params.set('start_date', startInput.value); }
        if (endInput.value) { params.set('end_date', endInput.value); }
        params.set('partial', '1');
        updateExportLink();

        try {
            const response = await fetch(endpoint + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            if (!response.ok) { throw new Error('Failed'); }
            const data = await response.json();
            const r = data.report;

            document.getElementById('rep-total-users').textContent = r.summary.total_users_formatted;
            document.getElementById('rep-investment-total').textContent = r.summary.completed_investment_formatted;
            document.getElementById('rep-period-label').textContent = 'Pendaftaran baru periode ' + r.period_label;

            document.getElementById('rep-role-chart').innerHTML = r.role_chart.map(function (bar) {
                return '<div>' +
                    '<div class="mb-1.5 flex items-center justify-between text-xs">' +
                        '<span class="font-bold text-slate-700">' + escapeHtml(bar.label) + '</span>' +
                        '<span class="font-extrabold text-slate-900">' + escapeHtml(bar.count_formatted) + ' akun</span>' +
                    '</div>' +
                    '<div class="h-3.5 w-full overflow-hidden rounded-full bg-slate-100">' +
                        '<div class="h-full rounded-full transition-all duration-300 ' + escapeHtml(bar.bar_class) + '" style="width: ' + Number(bar.width_percent) + '%"></div>' +
                    '</div>' +
                '</div>';
            }).join('');

            document.getElementById('rep-activity-body').innerHTML = r.activity_rows.map(function (row) {
                return '<tr>' +
                    '<td class="py-3.5 pr-3 font-semibold text-slate-800">' + escapeHtml(row.metric) + '</td>' +
                    '<td class="px-3 py-3.5 text-right font-extrabold text-slate-900">' + escapeHtml(row.total_formatted) + '</td>' +
                    '<td class="py-3.5 pl-3 text-right font-bold ' + escapeHtml(row.change_class) + '">' + escapeHtml(row.change_label) + '</td>' +
                '</tr>';
            }).join('');

            window.admUpdateSidebarBadges?.(data.sidebar_counts);
            window.admSetConnectionState?.(true, data.updated_at);
            errorBanner.classList.add('hidden');
            errorBanner.classList.remove('flex');
        } catch (err) {
            window.admSetConnectionState?.(false);
            errorBanner.classList.remove('hidden');
            errorBanner.classList.add('flex');
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        refreshReport();
    });

    startInput.addEventListener('change', updateExportLink);
    endInput.addEventListener('change', updateExportLink);

    setInterval(function () {
        if (!document.hidden) { refreshReport(); }
}, 15000);
}());
</script>
@endpush
