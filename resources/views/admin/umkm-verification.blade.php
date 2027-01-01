@extends('layouts.admin')

@php($activeMenu = 'umkm')

@section('title', 'Verifikasi Bisnis UMKM')
@section('page_code', 'ADM-03')
@section('page_title', 'Verifikasi Bisnis UMKM')

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb & Subtitle --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <nav class="mb-1.5 flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
                <a href="{{ route('admin.dashboard') }}" class="font-medium transition hover:text-slate-600">Admin Panel</a>
                <span aria-hidden="true">›</span>
                <span class="font-semibold text-slate-700">Verifikasi Bisnis UMKM</span>
            </nav>
            <p class="text-sm text-slate-500">Tinjau profil usaha, identitas pemilik, dan dokumen legalitas secara terstruktur.</p>
        </div>
    </div>

    <div id="sync-error-banner" class="hidden items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
        <span>Koneksi real-time terputus. Menampilkan data terakhir — mencoba menyambung ulang...</span>
    </div>

    {{-- 3 Stat Cards --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="adm-card adm-card-hover p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Menunggu ditinjau</p>
                    <p id="stat-pending-count" class="mt-2.5 text-3xl font-extrabold tracking-tight text-amber-500 tabular-nums">{{ $stats['pending_count_formatted'] }}</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-500">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
        </div>
        <div class="adm-card adm-card-hover p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Disetujui bulan ini</p>
                    <p id="stat-approved-month" class="mt-2.5 text-3xl font-extrabold tracking-tight text-[#009e91] tabular-nums">{{ $stats['approved_this_month_formatted'] }}</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-[#009e91]">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
        </div>
        <div class="adm-card adm-card-hover p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Rata-rata waktu proses</p>
                    <p id="stat-avg-process" class="mt-2.5 text-3xl font-extrabold tracking-tight text-blue-700 tabular-nums">{{ $stats['avg_process_days_formatted'] }}</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </span>
            </div>
        </div>
    </div>

    {{-- Main Table Card --}}
    <section class="adm-card p-5 sm:p-6">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Pengajuan KYB terbaru</h2>
                <p class="mt-0.5 text-xs text-slate-500">Pilih pengajuan untuk memeriksa dokumen legalitas dan menentukan keputusan.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-500">Riwayat keputusan tersimpan otomatis</span>
        </div>

        {{-- Filters --}}
        <form id="kyb-filter-form" method="GET" action="{{ route('admin.umkm-verification') }}" class="mt-4 flex flex-col gap-3 rounded-xl border border-slate-200/70 bg-slate-50/70 p-3 sm:flex-row sm:items-center">
            <div class="relative flex-1 sm:max-w-xs">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/></svg>
                <input
                    id="kyb-search"
                    name="q"
                    type="search"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari UMKM, pemilik, atau ID..."
                    class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 text-xs text-slate-900 outline-none transition focus:border-[#009e91] focus:ring-2 focus:ring-[#009e91]/15"
                >
            </div>

            <select id="kyb-status" name="status" class="h-10 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 outline-none transition focus:border-[#009e91]">
                <option value="all" @selected($filters['status'] === 'all')>Semua status</option>
                <option value="pending" @selected($filters['status'] === 'pending')>Pending</option>
                <option value="under_review" @selected($filters['status'] === 'under_review')>Under Review</option>
                <option value="approved" @selected($filters['status'] === 'approved')>Approved</option>
                <option value="rejected" @selected($filters['status'] === 'rejected')>Rejected</option>
                <option value="revision_required" @selected($filters['status'] === 'revision_required')>Revision Required</option>
            </select>

            <select id="kyb-sort" name="sort" class="h-10 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 outline-none transition focus:border-[#009e91]">
                <option value="latest" @selected($filters['sort'] === 'latest')>Terbaru</option>
                <option value="oldest" @selected($filters['sort'] === 'oldest')>Terlama</option>
            </select>

            <span id="kyb-loading" class="hidden text-xs font-semibold text-[#009e91]">Memuat...</span>
        </form>

        {{-- Table --}}
        <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200/80">
            <table class="adm-table w-full min-w-[780px] text-left">
                <thead>
                    <tr>
                        <th class="px-4 py-3">ID / UMKM</th>
                        <th class="px-4 py-3">Pemilik &amp; Kategori</th>
                        <th class="px-4 py-3">Dokumen</th>
                        <th class="px-4 py-3">Diajukan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody id="kyb-table-body" class="divide-y divide-slate-100">
                    @forelse ($formattedRows as $row)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="py-4 pr-4">
                                <p class="text-sm font-bold text-slate-900">{{ $row['nama_usaha'] }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $row['code'] }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <p class="text-xs font-semibold text-slate-800">{{ $row['owner_name'] }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $row['kategori_usaha'] }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-[#009e91]">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    {{ $row['documents_count'] }} dokumen
                                </span>
                            </td>
                            <td class="px-4 py-4 text-xs text-slate-500">{{ $row['submitted_at_label'] }}</td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $row['status']['badgeClass'] }}">
                                    {{ $row['status']['label'] }}
                                </span>
                            </td>
                            <td class="py-4 pl-4 text-right">
                                <button
                                    type="button"
                                    data-kyb-detail="{{ $row['id'] }}"
                                    class="rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-700 transition hover:border-[#009e91] hover:text-[#009e91]"
                                >
                                    Tinjau detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-xs font-semibold text-slate-400">
                                Belum ada pengajuan verifikasi UMKM yang sesuai dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="kyb-pagination" class="mt-5">
            {{ $submissions->links() }}
        </div>
    </section>

    {{-- Riwayat Verifikasi --}}
    <section class="adm-card p-5 sm:p-6">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-extrabold text-slate-900">Riwayat verifikasi</h2>
            <span class="text-[11px] font-medium text-slate-400">Log keputusan terbaru</span>
        </div>
        <div id="kyb-history-list" class="mt-4 space-y-2.5">
            @forelse ($history as $item)
                <div class="flex items-center gap-3 rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3">
                    @if ($item['action'] === 'approve')
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </span>
                    @elseif ($item['action'] === 'reject')
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </span>
                    @else
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-bold text-slate-900">{{ $item['nama_usaha'] }} · {{ $item['decision_label'] }}</p>
                        <p class="mt-0.5 truncate text-[11px] text-slate-500">
                            @if ($item['reason'])
                                {{ $item['reason'] }} ·
                            @endif
                            oleh {{ $item['admin_name'] }} · {{ $item['decided_at_label'] }}
                        </p>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-xs font-semibold text-slate-400">Belum ada riwayat keputusan verifikasi UMKM.</p>
            @endforelse
        </div>
    </section>
</div>

{{-- Detail & Verification Decision Modal --}}
<div id="kyb-detail-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div class="flex max-h-[88vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="kyb-modal-title">
        <div class="flex shrink-0 items-center justify-between border-b border-slate-100 px-6 py-4">
            <div>
                <p id="kyb-modal-code" class="text-[11px] font-bold uppercase tracking-wider text-[#009e91]">KYB-00001</p>
                <h3 id="kyb-modal-title" class="text-base font-extrabold text-slate-900">Detail Verifikasi UMKM</h3>
            </div>
            <button type="button" id="kyb-modal-close" class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div id="kyb-modal-body" class="flex-1 space-y-5 overflow-y-auto px-6 py-5 text-xs">
            <p class="py-8 text-center text-slate-400">Memuat data pengajuan...</p>
        </div>

        <div class="shrink-0 space-y-3 border-t border-slate-100 bg-slate-50 px-6 py-4">
            <div>
                <label for="kyb-reason-input" class="mb-1 block text-[11px] font-bold text-slate-700">Catatan / Alasan (wajib untuk Tolak atau Minta Perbaikan)</label>
                <textarea id="kyb-reason-input" rows="2" maxlength="1000" placeholder="Tulis alasan penolakan atau catatan perbaikan dokumen..." class="w-full rounded-xl border border-slate-200 bg-white p-2.5 text-xs outline-none focus:border-[#009e91]"></textarea>
                <p id="kyb-action-error" class="mt-1 hidden text-[11px] font-semibold text-rose-600"></p>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <button type="button" data-kyb-decide="under_review" class="rounded-xl border border-blue-200 bg-blue-50 px-3.5 py-2 text-xs font-bold text-blue-700 transition hover:bg-blue-100 disabled:opacity-50">
                    Under Review
                </button>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" data-kyb-decide="reject" class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-bold text-rose-700 transition hover:bg-rose-100 disabled:opacity-50">
                        Tolak UMKM
                    </button>
                    <button type="button" data-kyb-decide="revision_required" class="rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-bold text-amber-800 transition hover:bg-amber-100 disabled:opacity-50">
                        Minta Perbaikan
                    </button>
                    <button type="button" data-kyb-decide="approve" class="rounded-xl bg-[#009e91] px-4 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-[#00857a] disabled:opacity-50">
                        Setujui UMKM
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Document Preview Modal --}}
<div id="kyb-doc-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-900/65 p-4 backdrop-blur-xs">
    <div class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="kyb-doc-title">
        <div class="flex shrink-0 items-center justify-between border-b border-slate-100 px-5 py-3.5">
            <h4 id="kyb-doc-title" class="text-sm font-extrabold text-slate-900">Preview Dokumen</h4>
            <div class="flex items-center gap-2">
                <a id="kyb-doc-download" href="#" class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50">Unduh</a>
                <button type="button" id="kyb-doc-close" class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <div id="kyb-doc-body" class="flex-1 overflow-auto bg-slate-100 p-4 text-center"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const endpoint = @json(route('admin.umkm-verification'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const form = document.getElementById('kyb-filter-form');
    const searchInput = document.getElementById('kyb-search');
    const statusSelect = document.getElementById('kyb-status');
    const sortSelect = document.getElementById('kyb-sort');
    const loadingEl = document.getElementById('kyb-loading');
    const tbody = document.getElementById('kyb-table-body');
    const paginationEl = document.getElementById('kyb-pagination');
    const historyEl = document.getElementById('kyb-history-list');
    const errorBanner = document.getElementById('sync-error-banner');

    const modal = document.getElementById('kyb-detail-modal');
    const modalCode = document.getElementById('kyb-modal-code');
    const modalTitle = document.getElementById('kyb-modal-title');
    const modalBody = document.getElementById('kyb-modal-body');
    const reasonInput = document.getElementById('kyb-reason-input');
    const actionError = document.getElementById('kyb-action-error');

    const docModal = document.getElementById('kyb-doc-modal');
    const docTitle = document.getElementById('kyb-doc-title');
    const docDownload = document.getElementById('kyb-doc-download');
    const docBody = document.getElementById('kyb-doc-body');

    let currentPage = 1;
    let activeId = null;
    let debounceTimer = null;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function buildParams() {
        const params = new URLSearchParams();
        if (searchInput.value.trim()) { params.set('q', searchInput.value.trim()); }
        if (statusSelect.value !== 'all') { params.set('status', statusSelect.value); }
        if (sortSelect.value !== 'latest') { params.set('sort', sortSelect.value); }
        if (currentPage > 1) { params.set('page', String(currentPage)); }
        return params;
    }

    function renderRows(rows) {
        if (!rows || rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="py-12 text-center text-xs font-semibold text-slate-400">Belum ada pengajuan verifikasi UMKM yang sesuai dengan filter saat ini.</td></tr>';
            return;
        }

        tbody.innerHTML = rows.map(function (row) {
            return '<tr class="transition hover:bg-slate-50/70">' +
                '<td class="py-4 pr-4"><p class="text-sm font-bold text-slate-900">' + escapeHtml(row.nama_usaha) + '</p><p class="mt-0.5 text-[11px] text-slate-400">' + escapeHtml(row.code) + '</p></td>' +
                '<td class="px-4 py-4"><p class="text-xs font-semibold text-slate-800">' + escapeHtml(row.owner_name) + '</p><p class="mt-0.5 text-[11px] text-slate-400">' + escapeHtml(row.kategori_usaha) + '</p></td>' +
                '<td class="px-4 py-4"><span class="inline-flex items-center gap-1.5 text-xs font-bold text-[#009e91]"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>' + escapeHtml(String(row.documents_count)) + ' dokumen</span></td>' +
                '<td class="px-4 py-4 text-xs text-slate-500">' + escapeHtml(row.submitted_at_label) + '</td>' +
                '<td class="px-4 py-4"><span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold ' + escapeHtml(row.status.badgeClass) + '">' + escapeHtml(row.status.label) + '</span></td>' +
                '<td class="py-4 pl-4 text-right"><button type="button" data-kyb-detail="' + escapeHtml(String(row.id)) + '" class="rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-700 transition hover:border-[#009e91] hover:text-[#009e91]">Tinjau detail</button></td>' +
            '</tr>';
        }).join('');
    }

    function renderHistory(items) {
        if (!items || items.length === 0) {
            historyEl.innerHTML = '<p class="py-6 text-center text-xs font-semibold text-slate-400">Belum ada riwayat keputusan verifikasi UMKM.</p>';
            return;
        }

        historyEl.innerHTML = items.map(function (item) {
            let iconHtml = '<span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span>';
            if (item.action === 'approve') {
                iconHtml = '<span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>';
            } else if (item.action === 'reject') {
                iconHtml = '<span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-700"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></span>';
            }

            return '<div class="flex items-center gap-3 rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3">' +
                iconHtml +
                '<div class="min-w-0 flex-1">' +
                    '<p class="truncate text-xs font-bold text-slate-900">' + escapeHtml(item.nama_usaha) + ' · ' + escapeHtml(item.decision_label) + '</p>' +
                    '<p class="mt-0.5 truncate text-[11px] text-slate-500">' + (item.reason ? escapeHtml(item.reason) + ' · ' : '') + 'oleh ' + escapeHtml(item.admin_name) + ' · ' + escapeHtml(item.decided_at_label) + '</p>' +
                '</div>' +
            '</div>';
        }).join('');
    }

    async function refreshData(showSpinner = false) {
        if (showSpinner) { loadingEl.classList.remove('hidden'); }
        const params = buildParams();
        params.set('partial', '1');

        try {
            const response = await fetch(endpoint + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            if (!response.ok) { throw new Error('Failed'); }
            const data = await response.json();

            document.getElementById('stat-pending-count').textContent = data.stats.pending_count_formatted;
            document.getElementById('stat-approved-month').textContent = data.stats.approved_this_month_formatted;
            document.getElementById('stat-avg-process').textContent = data.stats.avg_process_days_formatted;
            renderRows(data.rows);
            renderHistory(data.history);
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

    async function openDetail(id) {
        activeId = id;
        actionError.classList.add('hidden');
        reasonInput.value = '';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modalBody.innerHTML = '<p class="py-8 text-center text-slate-400">Memuat data pengajuan...</p>';

        try {
            const response = await fetch(endpoint + '/' + encodeURIComponent(id), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) { throw new Error('Gagal memuat detail'); }
            const d = await response.json();

            modalCode.textContent = d.code;
            modalTitle.textContent = d.umkm.nama_usaha;

            const docsHtml = d.documents.length > 0
                ? d.documents.map(function (doc) {
                    const previewBtn = doc.exists
                        ? '<button type="button" data-doc-preview=\'' + escapeHtml(JSON.stringify(doc)) + '\' class="rounded-lg bg-teal-50 px-2.5 py-1 text-[11px] font-bold text-[#009e91] hover:bg-teal-100">Preview</button>'
                        : '<span class="text-[11px] text-rose-500">File tidak tersedia</span>';
                    const downloadBtn = doc.exists
                        ? '<a href="' + escapeHtml(doc.download_url) + '" class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:bg-slate-50">Unduh</a>'
                        : '';

                    return '<div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5">' +
                        '<div><p class="font-bold text-slate-800">' + escapeHtml(doc.jenis_dokumen) + '</p><p class="text-[10.5px] text-slate-400">Diunggah ' + escapeHtml(doc.tanggal_unggah_label) + '</p></div>' +
                        '<div class="flex items-center gap-1.5">' + previewBtn + downloadBtn + '</div>' +
                    '</div>';
                }).join('')
                : '<p class="rounded-xl border border-dashed border-slate-200 p-4 text-center text-slate-400">Belum ada dokumen legalitas yang diunggah.</p>';

            modalBody.innerHTML =
                '<div class="grid gap-4 sm:grid-cols-2">' +
                    '<div class="rounded-xl border border-slate-100 bg-slate-50 p-4 space-y-2">' +
                        '<p class="text-[10px] font-bold uppercase tracking-wider text-[#009e91]">Informasi UMKM</p>' +
                        '<p><span class="text-slate-400">Nama Usaha:</span> <strong class="text-slate-900">' + escapeHtml(d.umkm.nama_usaha) + '</strong></p>' +
                        '<p><span class="text-slate-400">Kategori:</span> <strong>' + escapeHtml(d.umkm.kategori_usaha) + '</strong></p>' +
                        '<p><span class="text-slate-400">Alamat:</span> ' + escapeHtml(d.umkm.alamat_usaha) + '</p>' +
                        '<p><span class="text-slate-400">Telepon:</span> ' + escapeHtml(d.umkm.kontak_usaha) + '</p>' +
                        '<p><span class="text-slate-400">Email:</span> ' + escapeHtml(d.umkm.email) + '</p>' +
                        '<p><span class="text-slate-400">Tahun Berdiri:</span> ' + escapeHtml(String(d.umkm.tahun_berdiri)) + '</p>' +
                        '<p><span class="text-slate-400">Status:</span> <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-bold ' + escapeHtml(d.umkm.status.badgeClass) + '">' + escapeHtml(d.umkm.status.label) + '</span></p>' +
                    '</div>' +
                    '<div class="rounded-xl border border-slate-100 bg-slate-50 p-4 space-y-2">' +
                        '<p class="text-[10px] font-bold uppercase tracking-wider text-[#009e91]">Informasi Pemilik</p>' +
                        '<p><span class="text-slate-400">Nama Lengkap:</span> <strong class="text-slate-900">' + escapeHtml(d.owner.nama) + '</strong></p>' +
                        '<p><span class="text-slate-400">Email:</span> ' + escapeHtml(d.owner.email) + '</p>' +
                        '<p><span class="text-slate-400">Nomor Telepon:</span> ' + escapeHtml(d.owner.no_hp) + '</p>' +
                        '<p><span class="text-slate-400">Status Akun:</span> ' + escapeHtml(d.owner.status_akun) + '</p>' +
                        '<p><span class="text-slate-400">Diajukan:</span> ' + escapeHtml(d.umkm.submitted_at_label) + '</p>' +
                    '</div>' +
                '</div>' +
                '<div><p class="mb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Deskripsi Usaha</p><p class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 text-slate-700">' + escapeHtml(d.umkm.deskripsi) + '</p></div>' +
                '<div><p class="mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Dokumen Legalitas</p><div class="space-y-2">' + docsHtml + '</div></div>';
        } catch (err) {
            modalBody.innerHTML = '<p class="py-8 text-center font-semibold text-rose-600">Gagal memuat detail UMKM. Silakan coba kembali.</p>';
        }
    }

    function closeDetail() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        activeId = null;
    }

    function openDocPreview(doc) {
        docTitle.textContent = doc.jenis_dokumen;
        docDownload.href = doc.download_url;
        if (doc.is_image) {
            docBody.innerHTML = '<img src="' + escapeHtml(doc.preview_url) + '" alt="' + escapeHtml(doc.jenis_dokumen) + '" class="mx-auto max-h-[72vh] rounded-xl object-contain">';
        } else if (doc.is_pdf) {
            docBody.innerHTML = '<iframe src="' + escapeHtml(doc.preview_url) + '" class="h-[72vh] w-full rounded-xl border-0 bg-white"></iframe>';
        } else {
            docBody.innerHTML = '<div class="py-10 text-xs text-slate-600"><p>Preview tidak tersedia untuk format ini.</p><a href="' + escapeHtml(doc.download_url) + '" class="mt-3 inline-block rounded-xl bg-[#009e91] px-4 py-2 font-bold text-white">Unduh Dokumen</a></div>';
        }
        docModal.classList.remove('hidden');
        docModal.classList.add('flex');
    }

    function closeDocPreview() {
        docModal.classList.add('hidden');
        docModal.classList.remove('flex');
        docBody.innerHTML = '';
    }

    tbody.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-kyb-detail]');
        if (btn) { openDetail(btn.dataset.kybDetail); }
    });

    modalBody.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-doc-preview]');
        if (btn) { openDocPreview(JSON.parse(btn.dataset.docPreview)); }
    });

    document.querySelectorAll('[data-kyb-decide]').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            if (!activeId) { return; }
            actionError.classList.add('hidden');
            const action = btn.dataset.kybDecide;
            const reason = reasonInput.value.trim();

            if ((action === 'reject' || action === 'revision_required') && !reason) {
                actionError.textContent = 'Alasan atau catatan perbaikan wajib diisi.';
                actionError.classList.remove('hidden');
                reasonInput.focus();
                return;
            }

            document.querySelectorAll('[data-kyb-decide]').forEach((b) => { b.disabled = true; });

            try {
                const response = await fetch(endpoint + '/' + encodeURIComponent(activeId) + '/decide', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ action, reason }),
                });

                const data = await response.json();
                if (!response.ok) {
                    const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                    throw new Error(firstErr || data.message || 'Gagal menyimpan keputusan.');
                }

                closeDetail();
                window.admShowToast?.(data.message);
                refreshData(false);
            } catch (err) {
                actionError.textContent = err.message;
                actionError.classList.remove('hidden');
            } finally {
                document.querySelectorAll('[data-kyb-decide]').forEach((b) => { b.disabled = false; });
            }
        });
    });

    paginationEl.addEventListener('click', function (e) {
        const link = e.target.closest('a');
        if (!link) { return; }
        e.preventDefault();
        currentPage = Number(new URL(link.href).searchParams.get('page') || 1);
        refreshData(true);
    });

    document.getElementById('kyb-modal-close')?.addEventListener('click', closeDetail);
    document.getElementById('kyb-doc-close')?.addEventListener('click', closeDocPreview);
    modal?.addEventListener('click', function (e) { if (e.target === modal) { closeDetail(); } });
    docModal?.addEventListener('click', function (e) { if (e.target === docModal) { closeDocPreview(); } });

    statusSelect.addEventListener('change', () => { currentPage = 1; refreshData(true); });
    sortSelect.addEventListener('change', () => { currentPage = 1; refreshData(true); });
    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => { currentPage = 1; refreshData(true); }, 300);
    });
    form.addEventListener('submit', (e) => { e.preventDefault(); currentPage = 1; refreshData(true); });

    setInterval(() => { if (!document.hidden) { refreshData(false); } }, 5000);
}());
</script>
@endpush
