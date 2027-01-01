@extends('layouts.admin')

@php($activeMenu = 'tx')

@section('title', 'Transaksi & Investasi')
@section('page_code', 'ADM-08')
@section('page_title', 'Transaksi & Investasi')

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb & Subtitle --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <nav class="mb-1.5 flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
                <a href="{{ route('admin.dashboard') }}" class="font-medium transition hover:text-slate-600">Admin Panel</a>
                <span aria-hidden="true">›</span>
                <span class="font-semibold text-slate-700">Transaksi &amp; Investasi</span>
            </nav>
            <p class="text-sm text-slate-500">Pemantauan menyeluruh transaksi pesanan Customer–UMKM dan aktivitas investasi platform.</p>
        </div>
        <span class="inline-flex w-fit items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-[11px] font-bold text-slate-600 shadow-xs">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="text-[#009e91]" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            Mode Pemantauan Read-Only
        </span>
    </div>

    {{-- Read-Only & Connection Alerts --}}
    <div class="flex items-start gap-3 rounded-2xl border border-teal-200 bg-teal-50/70 px-4 py-3 text-xs text-teal-900">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="mt-0.5 shrink-0 text-[#009e91]" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" d="M12 16v-4m0-4h.01"/></svg>
        <p><strong>Integritas Finansial Terjaga:</strong> Admin hanya dapat memantau detail transaksi dan menandai aktivitas yang perlu ditinjau sistem tanpa mengubah nominal, status pembayaran, atau saldo pengguna.</p>
    </div>

    <div id="sync-error-banner" class="hidden items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
        <span>Koneksi real-time terputus. Menampilkan data terakhir yang berhasil dimuat — mencoba menyambung ulang...</span>
        <button type="button" id="tx-retry-btn" class="rounded-lg border border-rose-300 bg-white px-2.5 py-1 text-[11px] font-bold text-rose-700 hover:bg-rose-50">Coba lagi</button>
    </div>

    {{-- 3 Summary Cards --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="adm-card adm-card-hover p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Nilai Pesanan Bulan Ini</p>
                    <p id="stat-monthly-orders" class="mt-2.5 text-2xl font-extrabold tracking-tight text-[#009e91] tabular-nums sm:text-3xl">{{ $stats['monthly_order_value_formatted'] }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">Pesanan aktif &amp; selesai periode berjalan</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-[#009e91]">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                </span>
            </div>
        </div>
        <div class="adm-card adm-card-hover p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Investasi Selesai</p>
                    <p id="stat-completed-investments" class="mt-2.5 text-2xl font-extrabold tracking-tight text-blue-600 tabular-nums sm:text-3xl">{{ $stats['completed_investment_value_formatted'] }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">Akumulasi pendanaan terverifikasi</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
        </div>
        <div class="adm-card adm-card-hover p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Aktivitas Ditandai Sistem</p>
                    <p id="stat-flagged-count" class="mt-2.5 text-2xl font-extrabold tracking-tight text-amber-500 tabular-nums sm:text-3xl">{{ $stats['flagged_count_formatted'] }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">Memerlukan peninjauan lanjutan</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-500">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9"/></svg>
                </span>
            </div>
        </div>
    </div>

    {{-- Main Table Card --}}
    <section class="adm-card p-5 sm:p-6">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Catatan Transaksi &amp; Investasi</h2>
                <p class="mt-0.5 text-xs text-slate-500">Data finansial real-time dengan mode inspeksi aman.</p>
            </div>
            <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-500">Pembaruan otomatis setiap 5 detik dari database</span>
        </div>

        {{-- Filters --}}
        <form id="tx-filter-form" method="GET" action="{{ route('admin.transactions') }}" class="mt-4 flex flex-col gap-3 rounded-xl border border-slate-200/70 bg-slate-50/70 p-3 lg:flex-row lg:items-center">
            <div class="relative flex-1 lg:max-w-xs">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/></svg>
                <input
                    id="tx-search"
                    name="q"
                    type="search"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari ID transaksi atau pihak terlibat..."
                    class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 text-xs text-slate-900 outline-none transition focus:border-[#009e91] focus:ring-2 focus:ring-[#009e91]/15"
                >
            </div>

            <select id="tx-type" name="type" class="h-10 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 outline-none transition focus:border-[#009e91]">
                <option value="all" @selected($filters['type'] === 'all')>Semua Jenis</option>
                <option value="order" @selected($filters['type'] === 'order')>Transaksi Pesanan</option>
                <option value="investment" @selected($filters['type'] === 'investment')>Transaksi Investasi</option>
            </select>

            <select id="tx-range" name="range" class="h-10 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 outline-none transition focus:border-[#009e91]">
                <option value="all" @selected($filters['range'] === 'all')>Semua Waktu</option>
                <option value="today" @selected($filters['range'] === 'today')>Hari Ini</option>
                <option value="7d" @selected($filters['range'] === '7d')>7 Hari Terakhir</option>
                <option value="30d" @selected($filters['range'] === '30d')>30 Hari Terakhir</option>
                <option value="custom" @selected($filters['range'] === 'custom')>Rentang Kustom</option>
            </select>

            <div id="tx-custom-dates" class="{{ $filters['range'] === 'custom' ? 'flex' : 'hidden' }} flex-wrap items-center gap-2">
                <input id="tx-start-date" name="start_date" type="date" value="{{ $filters['start_date'] }}" class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-xs text-slate-700 outline-none focus:border-[#009e91]">
                <span class="text-xs text-slate-400">s/d</span>
                <input id="tx-end-date" name="end_date" type="date" value="{{ $filters['end_date'] }}" class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-xs text-slate-700 outline-none focus:border-[#009e91]">
                <button type="submit" class="h-10 rounded-xl bg-[#009e91] px-3.5 text-xs font-bold text-white transition hover:bg-[#00857a]">Terapkan</button>
            </div>

            <span id="tx-loading-indicator" class="hidden text-xs font-semibold text-[#009e91]">Memuat...</span>
        </form>

        {{-- Table --}}
        <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200/80">
            <table class="adm-table w-full min-w-[860px] text-left">
                <thead>
                    <tr>
                        <th class="px-4 py-3">ID Transaksi</th>
                        <th class="px-3 py-3">Jenis</th>
                        <th class="px-3 py-3">Tanggal &amp; Waktu</th>
                        <th class="px-3 py-3">Pihak Terlibat</th>
                        <th class="px-3 py-3">Nilai</th>
                        <th class="px-3 py-3">Metode Pembayaran</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody id="tx-table-body" class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="py-4 pr-4">
                                <span class="text-xs font-extrabold text-slate-900">{{ $row['code'] }}</span>
                            </td>
                            <td class="px-3 py-4">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $row['type_badge'] }}">{{ $row['type_label'] }}</span>
                            </td>
                            <td class="px-3 py-4">
                                <p class="text-xs font-semibold text-slate-800">{{ $row['date_label'] }}</p>
                                <p class="text-[11px] text-slate-400">{{ $row['time_label'] }}</p>
                            </td>
                            <td class="px-3 py-4 text-xs font-semibold text-slate-700">{{ $row['parties'] }}</td>
                            <td class="px-3 py-4 text-xs font-extrabold text-slate-900">{{ $row['amount_formatted'] }}</td>
                            <td class="px-3 py-4 text-xs text-slate-600">{{ $row['payment_method'] }}</td>
                            <td class="px-3 py-4">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $row['status']['badgeClass'] }}">{{ $row['status']['label'] }}</span>
                            </td>
                            <td class="py-4 pl-3 text-right">
                                <button
                                    type="button"
                                    data-tx-detail-type="{{ $row['type'] }}"
                                    data-tx-detail-id="{{ $row['id'] }}"
                                    class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:border-[#009e91] hover:text-[#009e91]"
                                >
                                    Lihat
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-xs font-semibold text-slate-400">
                                Belum ada catatan transaksi atau investasi yang sesuai dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="tx-pagination" class="mt-5">
            {{ $paginator->links() }}
        </div>
    </section>
</div>

{{-- Detail Modal (Read-Only + Activity Flag) --}}
<div id="tx-detail-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="tx-modal-title">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <div>
                <p id="tx-modal-code" class="text-[11px] font-bold uppercase tracking-wider text-[#009e91]">#ORD-00001</p>
                <h3 id="tx-modal-title" class="text-base font-extrabold text-slate-900">Detail Transaksi</h3>
            </div>
            <button type="button" id="tx-modal-close" class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div id="tx-modal-body" class="max-h-[70vh] space-y-4 overflow-y-auto px-5 py-4 text-xs">
            <p class="py-6 text-center text-slate-400">Memuat rincian...</p>
        </div>

        <div class="flex items-center justify-between gap-3 border-t border-slate-100 bg-slate-50 px-5 py-3.5">
            <button type="button" id="tx-flag-btn" class="rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-bold text-amber-800 transition hover:bg-amber-100 disabled:opacity-50">
                Tandai Aktivitas
            </button>
            <button type="button" id="tx-modal-ok" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100">
                Tutup
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const endpoint = @json(route('admin.transactions'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const form = document.getElementById('tx-filter-form');
    const searchInput = document.getElementById('tx-search');
    const typeSelect = document.getElementById('tx-type');
    const rangeSelect = document.getElementById('tx-range');
    const customDates = document.getElementById('tx-custom-dates');
    const startDate = document.getElementById('tx-start-date');
    const endDate = document.getElementById('tx-end-date');
    const loadingEl = document.getElementById('tx-loading-indicator');
    const errorBanner = document.getElementById('sync-error-banner');
    const tbody = document.getElementById('tx-table-body');
    const paginationEl = document.getElementById('tx-pagination');

    const modal = document.getElementById('tx-detail-modal');
    const modalCode = document.getElementById('tx-modal-code');
    const modalTitle = document.getElementById('tx-modal-title');
    const modalBody = document.getElementById('tx-modal-body');
    const flagBtn = document.getElementById('tx-flag-btn');

    let currentPage = 1;
    let activeDetail = null;
    let debounceTimer = null;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function buildParams() {
        const params = new URLSearchParams();
        if (searchInput.value.trim()) { params.set('q', searchInput.value.trim()); }
        if (typeSelect.value !== 'all') { params.set('type', typeSelect.value); }
        if (rangeSelect.value !== 'all') { params.set('range', rangeSelect.value); }
        if (rangeSelect.value === 'custom') {
            if (startDate.value) { params.set('start_date', startDate.value); }
            if (endDate.value) { params.set('end_date', endDate.value); }
        }
        if (currentPage > 1) { params.set('page', String(currentPage)); }
        return params;
    }

    function renderRows(rows) {
        if (!rows || rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="py-12 text-center text-xs font-semibold text-slate-400">Belum ada catatan transaksi atau investasi yang sesuai dengan filter saat ini.</td></tr>';
            return;
        }

        tbody.innerHTML = rows.map(function (row) {
            return '<tr class="transition hover:bg-slate-50/70">' +
                '<td class="py-4 pr-4"><span class="text-xs font-extrabold text-slate-900">' + escapeHtml(row.code) + '</span></td>' +
                '<td class="px-3 py-4"><span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold ' + escapeHtml(row.type_badge) + '">' + escapeHtml(row.type_label) + '</span></td>' +
                '<td class="px-3 py-4"><p class="text-xs font-semibold text-slate-800">' + escapeHtml(row.date_label) + '</p><p class="text-[11px] text-slate-400">' + escapeHtml(row.time_label) + '</p></td>' +
                '<td class="px-3 py-4 text-xs font-semibold text-slate-700">' + escapeHtml(row.parties) + '</td>' +
                '<td class="px-3 py-4 text-xs font-extrabold text-slate-900">' + escapeHtml(row.amount_formatted) + '</td>' +
                '<td class="px-3 py-4 text-xs text-slate-600">' + escapeHtml(row.payment_method) + '</td>' +
                '<td class="px-3 py-4"><span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold ' + escapeHtml(row.status.badgeClass) + '">' + escapeHtml(row.status.label) + '</span></td>' +
                '<td class="py-4 pl-3 text-right"><button type="button" data-tx-detail-type="' + escapeHtml(row.type) + '" data-tx-detail-id="' + escapeHtml(String(row.id)) + '" class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:border-[#009e91] hover:text-[#009e91]">Lihat</button></td>' +
            '</tr>';
        }).join('');
    }

    async function fetchTransactions(showSpinner = false) {
        if (showSpinner) { loadingEl.classList.remove('hidden'); }
        const params = buildParams();
        params.set('partial', '1');

        try {
            const response = await fetch(endpoint + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            if (!response.ok) { throw new Error('Network error'); }

            const data = await response.json();
            document.getElementById('stat-monthly-orders').textContent = data.stats.monthly_order_value_formatted;
            document.getElementById('stat-completed-investments').textContent = data.stats.completed_investment_value_formatted;
            document.getElementById('stat-flagged-count').textContent = data.stats.flagged_count_formatted;
            renderRows(data.rows);
            paginationEl.innerHTML = data.pagination?.links_html || '';

            window.admUpdateSidebarBadges?.(data.sidebar_counts);
            window.admSetConnectionState?.(true, data.updated_at);
            errorBanner.classList.add('hidden');
            errorBanner.classList.remove('flex');
        } catch (err) {
            window.admSetConnectionState?.(false);
            errorBanner.classList.remove('hidden');
            errorBanner.classList.add('flex');
        } finally {
            loadingEl.classList.add('hidden');
        }
    }

    async function openDetail(type, id) {
        activeDetail = { type, id };
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modalBody.innerHTML = '<p class="py-6 text-center text-slate-400">Memuat rincian...</p>';

        try {
            const url = endpoint + '/' + encodeURIComponent(type) + '/' + encodeURIComponent(id);
            const response = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) { throw new Error('Gagal memuat detail'); }
            const d = await response.json();

            modalCode.textContent = d.code + ' · ' + d.type_label;
            modalTitle.textContent = d.parties.primary_value + ' → ' + d.parties.secondary_value;
            flagBtn.textContent = d.is_flagged ? 'Lepas Penandaan' : 'Tandai Aktivitas';

            let itemsHtml = '';
            if (d.items && d.items.length > 0) {
                itemsHtml = '<div class="rounded-xl border border-slate-100 bg-slate-50 p-3"><p class="mb-2 font-bold text-slate-700">Item Pesanan</p><div class="space-y-1.5">' +
                    d.items.map((it) => '<div class="flex justify-between"><span>' + escapeHtml(it.name) + ' × ' + escapeHtml(String(it.qty)) + '</span><span class="font-bold text-slate-900">' + escapeHtml(it.subtotal) + '</span></div>').join('') +
                    '</div></div>';
            }

            modalBody.innerHTML =
                '<div class="grid grid-cols-2 gap-3 rounded-xl border border-slate-100 bg-slate-50 p-3">' +
                    '<div><p class="text-[10px] font-bold uppercase text-slate-400">' + escapeHtml(d.parties.primary_label) + '</p><p class="mt-0.5 font-bold text-slate-900">' + escapeHtml(d.parties.primary_value) + '</p></div>' +
                    '<div><p class="text-[10px] font-bold uppercase text-slate-400">' + escapeHtml(d.parties.secondary_label) + '</p><p class="mt-0.5 font-bold text-slate-900">' + escapeHtml(d.parties.secondary_value) + '</p></div>' +
                    '<div><p class="text-[10px] font-bold uppercase text-slate-400">Nilai Transaksi</p><p class="mt-0.5 font-extrabold text-[#009e91]">' + escapeHtml(d.amount_formatted) + '</p></div>' +
                    '<div><p class="text-[10px] font-bold uppercase text-slate-400">Waktu</p><p class="mt-0.5 font-semibold text-slate-800">' + escapeHtml(d.date_label) + '</p></div>' +
                    '<div><p class="text-[10px] font-bold uppercase text-slate-400">Metode Pembayaran</p><p class="mt-0.5 font-semibold text-slate-800">' + escapeHtml(d.payment_method) + '</p></div>' +
                    '<div><p class="text-[10px] font-bold uppercase text-slate-400">Status</p><p class="mt-0.5 font-bold text-slate-800">' + escapeHtml(d.status.label) + '</p></div>' +
                '</div>' +
                (d.address ? '<div><p class="text-[10px] font-bold uppercase text-slate-400">Alamat Pengiriman</p><p class="mt-1 rounded-xl border border-slate-100 p-2.5 text-slate-700">' + escapeHtml(d.address) + '</p></div>' : '') +
                (d.return_formatted ? '<div><p class="text-[10px] font-bold uppercase text-slate-400">Return Diterima</p><p class="mt-1 font-bold text-slate-800">' + escapeHtml(d.return_formatted) + '</p></div>' : '') +
                itemsHtml;
        } catch (err) {
            modalBody.innerHTML = '<p class="py-6 text-center font-semibold text-rose-600">Gagal memuat detail transaksi. Silakan coba kembali.</p>';
        }
    }

    function closeDetail() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        activeDetail = null;
    }

    tbody.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-tx-detail-type]');
        if (!btn) { return; }
        openDetail(btn.dataset.txDetailType, btn.dataset.txDetailId);
    });

    paginationEl.addEventListener('click', function (e) {
        const link = e.target.closest('a');
        if (!link) { return; }
        e.preventDefault();
        const url = new URL(link.href);
        currentPage = Number(url.searchParams.get('page') || 1);
        fetchTransactions(true);
    });

    flagBtn.addEventListener('click', async function () {
        if (!activeDetail) { return; }
        flagBtn.disabled = true;
        try {
            const url = endpoint + '/' + encodeURIComponent(activeDetail.type) + '/' + encodeURIComponent(activeDetail.id) + '/flag';
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({}),
            });
            const data = await response.json();
            if (!response.ok) { throw new Error(data.message || 'Gagal memperbarui penandaan.'); }
            window.admShowToast?.(data.message);
            closeDetail();
            fetchTransactions(false);
        } catch (err) {
            window.admShowToast?.(err.message || 'Gagal memperbarui penandaan.', true);
        } finally {
            flagBtn.disabled = false;
        }
    });

    document.getElementById('tx-modal-close')?.addEventListener('click', closeDetail);
    document.getElementById('tx-modal-ok')?.addEventListener('click', closeDetail);
    modal?.addEventListener('click', function (e) { if (e.target === modal) { closeDetail(); } });
    document.getElementById('tx-retry-btn')?.addEventListener('click', () => fetchTransactions(true));

    rangeSelect.addEventListener('change', function () {
        const isCustom = rangeSelect.value === 'custom';
        customDates.classList.toggle('hidden', !isCustom);
        customDates.classList.toggle('flex', isCustom);
        if (!isCustom) {
            currentPage = 1;
            fetchTransactions(true);
        }
    });

    typeSelect.addEventListener('change', function () {
        currentPage = 1;
        fetchTransactions(true);
    });

    searchInput.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function () {
            currentPage = 1;
            fetchTransactions(true);
        }, 300);
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        currentPage = 1;
        fetchTransactions(true);
    });

    setInterval(function () {
        if (!document.hidden) { fetchTransactions(false); }
}, 15000);
}());
</script>
@endpush
