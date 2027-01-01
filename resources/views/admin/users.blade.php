@extends('layouts.admin')

@php($activeMenu = 'users')

@section('title', 'Manajemen Pengguna')
@section('page_code', 'ADM-05')
@section('page_title', 'Manajemen Pengguna')

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb & Subtitle --}}
    <div>
        <nav class="mb-1.5 flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}" class="font-medium transition hover:text-slate-600">Admin Panel</a>
            <span aria-hidden="true">›</span>
            <span class="font-semibold text-slate-700">Manajemen Pengguna</span>
        </nav>
        <p class="text-sm text-slate-500">Pantau dan kelola seluruh akun Customer, UMKM, dan Investor pada platform UMatch.</p>
    </div>

    {{-- Real-time disconnect alert --}}
    <div id="sync-error-banner" class="hidden items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
        <span>Koneksi real-time terputus. Menampilkan data terakhir yang berhasil dimuat — mencoba menyambung ulang...</span>
    </div>

    {{-- Platform Account Summary Cards --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="adm-card adm-card-hover p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Akun Platform</p>
                    <p id="stat-total-accounts" class="mt-2.5 text-3xl font-extrabold tracking-tight text-[#009e91] tabular-nums">{{ $stats['total_accounts_formatted'] }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">Seluruh pengguna terdaftar</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-[#009e91]">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
            </div>
        </div>
        <div class="adm-card adm-card-hover p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Akun Active</p>
                    <p id="stat-active-accounts" class="mt-2.5 text-3xl font-extrabold tracking-tight text-emerald-600 tabular-nums">{{ number_format($stats['active_accounts'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">Dapat mengakses platform</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
        </div>
        <div class="adm-card adm-card-hover p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Akun Inactive</p>
                    <p id="stat-inactive-accounts" class="mt-2.5 text-3xl font-extrabold tracking-tight text-amber-500 tabular-nums">{{ number_format($stats['inactive_accounts'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">Dinonaktifkan sementara</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-500">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                </span>
            </div>
        </div>
        <div class="adm-card adm-card-hover p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Akun Blocked</p>
                    <p id="stat-blocked-accounts" class="mt-2.5 text-3xl font-extrabold tracking-tight text-rose-600 tabular-nums">{{ number_format($stats['blocked_accounts'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">Diblokir karena pelanggaran</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </span>
            </div>
        </div>
    </div>

    {{-- Main Table Card --}}
    <section class="adm-card p-5 sm:p-6">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Semua akun platform</h2>
                <p class="mt-0.5 text-xs text-slate-500">Kelola status akses akun dan tinjau detail peran pengguna.</p>
            </div>
            <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-500">Perubahan status tersinkronisasi ke seluruh aplikasi</span>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('admin.users') }}" class="mt-4 flex flex-col gap-3 rounded-xl border border-slate-200/70 bg-slate-50/70 p-3 lg:flex-row lg:items-center">
            <div class="relative flex-1 lg:max-w-xs">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/></svg>
                <input
                    id="filter-search"
                    name="q"
                    type="search"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari nama, email, atau User ID..."
                    class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 text-xs text-slate-900 outline-none transition focus:border-[#009e91] focus:ring-2 focus:ring-[#009e91]/15"
                >
            </div>

            <select id="filter-role" name="role" class="h-10 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 outline-none transition focus:border-[#009e91]">
                <option value="all" @selected($filters['role'] === 'all')>Semua peran</option>
                <option value="customer" @selected($filters['role'] === 'customer')>Customer</option>
                <option value="umkm" @selected($filters['role'] === 'umkm')>UMKM</option>
                <option value="investor" @selected($filters['role'] === 'investor')>Investor</option>
            </select>

            <select id="filter-status" name="status" class="h-10 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 outline-none transition focus:border-[#009e91]">
                <option value="all" @selected($filters['status'] === 'all')>Semua status</option>
                <option value="aktif" @selected($filters['status'] === 'aktif')>Active</option>
                <option value="nonaktif" @selected($filters['status'] === 'nonaktif')>Inactive</option>
                <option value="diblokir" @selected($filters['status'] === 'diblokir')>Blocked</option>
            </select>

            <select id="filter-sort" name="sort" class="h-10 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 outline-none transition focus:border-[#009e91]">
                <option value="latest" @selected($filters['sort'] === 'latest')>Bergabung Terbaru</option>
                <option value="oldest" @selected($filters['sort'] === 'oldest')>Bergabung Terlama</option>
            </select>

            <span id="table-loading-indicator" class="hidden text-xs font-semibold text-[#009e91]">Memuat...</span>
        </form>

        {{-- Table --}}
        <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200/80">
            <table class="adm-table w-full min-w-[820px] text-left">
                <thead>
                    <tr>
                        <th class="px-4 py-3">Pengguna</th>
                        <th class="px-4 py-3">Peran Aktif</th>
                        <th class="px-4 py-3">Bergabung</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Tindakan Akun</th>
                    </tr>
                </thead>
                <tbody id="users-table-body" class="divide-y divide-slate-100">
                    @forelse ($formattedRows as $row)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="py-4 pr-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold uppercase text-slate-700">
                                        {{ $row['initials'] }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-slate-900">{{ $row['nama'] }}</p>
                                        <p class="truncate text-[11px] text-slate-400">{{ $row['email'] }} · {{ $row['code'] }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse ($row['roles'] as $r)
                                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $r['badgeClass'] }}">{{ $r['label'] }}</span>
                                    @empty
                                        <span class="text-xs text-slate-400">—</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-4 text-xs text-slate-500">{{ $row['joined_at_label'] }}</td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $row['status']['badgeClass'] }}">
                                    {{ $row['status']['label'] }}
                                </span>
                            </td>
                            <td class="py-4 pl-4 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button type="button" data-user-detail="{{ $row['id'] }}" title="Lihat Detail" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:border-[#009e91] hover:text-[#009e91]">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                    @if ($row['status']['key'] === 'aktif')
                                        <button type="button" data-user-action="deactivate" data-user-id="{{ $row['id'] }}" data-user-name="{{ $row['nama'] }}" data-expected-status="{{ $row['status_raw'] }}" class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-[11px] font-bold text-amber-700 transition hover:bg-amber-100">
                                            Nonaktifkan
                                        </button>
                                        <button type="button" data-user-action="block" data-user-id="{{ $row['id'] }}" data-user-name="{{ $row['nama'] }}" data-expected-status="{{ $row['status_raw'] }}" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-700 transition hover:bg-rose-100">
                                            Blokir
                                        </button>
                                    @else
                                        <button type="button" data-user-action="activate" data-user-id="{{ $row['id'] }}" data-user-name="{{ $row['nama'] }}" data-expected-status="{{ $row['status_raw'] }}" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-100">
                                            Aktifkan Kembali
                                        </button>
                                        @if ($row['status']['key'] === 'nonaktif')
                                            <button type="button" data-user-action="block" data-user-id="{{ $row['id'] }}" data-user-name="{{ $row['nama'] }}" data-expected-status="{{ $row['status_raw'] }}" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-700 transition hover:bg-rose-100">
                                                Blokir
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center text-xs font-medium text-slate-400">
                                Tidak ada akun pengguna yang sesuai dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="users-pagination" class="mt-4">
            {{ $users->links() }}
        </div>
    </section>
</div>

{{-- Detail Slide-over Drawer --}}
<div id="user-drawer" class="fixed inset-0 z-50 hidden justify-end bg-slate-900/40">
    <div class="flex h-full w-full max-w-xl flex-col bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
            <div>
                <p id="drawer-user-code" class="text-[11px] font-bold uppercase tracking-wider text-[#009e91]">USR-0000</p>
                <h3 id="drawer-user-name" class="text-base font-extrabold text-slate-900">Detail Pengguna</h3>
            </div>
            <button type="button" id="drawer-close" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div id="drawer-body" class="flex-1 space-y-5 overflow-y-auto p-6 text-xs">
            <p class="text-slate-400">Memuat detail pengguna...</p>
        </div>

        <div id="drawer-footer" class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4"></div>
    </div>
</div>

{{-- Action Confirmation Modal --}}
<div id="user-action-modal" class="fixed inset-0 z-[55] hidden items-center justify-center bg-slate-900/45 px-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <h3 id="modal-action-title" class="text-base font-extrabold text-slate-900">Konfirmasi Tindakan</h3>
        <p id="modal-action-desc" class="mt-2 text-xs text-slate-500"></p>

        <div id="modal-reason-wrapper" class="mt-4">
            <label for="modal-reason-input" class="block text-xs font-bold text-slate-700">
                Alasan <span id="modal-reason-required" class="text-rose-600">*</span>
            </label>
            <textarea id="modal-reason-input" rows="3" placeholder="Tuliskan alasan tindakan ini..." class="mt-1.5 w-full rounded-xl border border-slate-200 p-3 text-xs text-slate-900 outline-none focus:border-[#009e91] focus:ring-2 focus:ring-[#009e91]/15"></textarea>
            <p id="modal-reason-error" class="mt-1 hidden text-[11px] font-semibold text-rose-600"></p>
        </div>

        <div class="mt-6 flex justify-end gap-2.5">
            <button type="button" id="modal-cancel" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
            <button type="button" id="modal-confirm" class="rounded-xl bg-[#009e91] px-4 py-2 text-xs font-bold text-white hover:bg-[#00857a]">Konfirmasi</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const indexUrl = @json(route('admin.users'));
    const showUrlTemplate = @json(route('admin.users.show', ['user' => '__ID__']));
    const statusUrlTemplate = @json(route('admin.users.status', ['user' => '__ID__']));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const searchInput = document.getElementById('filter-search');
    const roleSelect = document.getElementById('filter-role');
    const statusSelect = document.getElementById('filter-status');
    const sortSelect = document.getElementById('filter-sort');
    const tableBody = document.getElementById('users-table-body');
    const paginationEl = document.getElementById('users-pagination');
    const loadingEl = document.getElementById('table-loading-indicator');
    const syncBanner = document.getElementById('sync-error-banner');

    const drawer = document.getElementById('user-drawer');
    const drawerClose = document.getElementById('drawer-close');
    const drawerCode = document.getElementById('drawer-user-code');
    const drawerName = document.getElementById('drawer-user-name');
    const drawerBody = document.getElementById('drawer-body');
    const drawerFooter = document.getElementById('drawer-footer');

    const modal = document.getElementById('user-action-modal');
    const modalTitle = document.getElementById('modal-action-title');
    const modalDesc = document.getElementById('modal-action-desc');
    const modalReasonWrap = document.getElementById('modal-reason-wrapper');
    const modalReasonReq = document.getElementById('modal-reason-required');
    const modalReasonInput = document.getElementById('modal-reason-input');
    const modalReasonErr = document.getElementById('modal-reason-error');
    const modalCancel = document.getElementById('modal-cancel');
    const modalConfirm = document.getElementById('modal-confirm');

    let currentPage = {{ $users->currentPage() }};
    let pendingAction = null;
    let searchTimer = null;

    function esc(value) {
        const div = document.createElement('div');
        div.textContent = value ?? '';
        return div.innerHTML;
    }

    function buildQueryUrl(page) {
        const params = new URLSearchParams();
        if (searchInput.value.trim()) { params.set('q', searchInput.value.trim()); }
        if (roleSelect.value !== 'all') { params.set('role', roleSelect.value); }
        if (statusSelect.value !== 'all') { params.set('status', statusSelect.value); }
        if (sortSelect.value !== 'latest') { params.set('sort', sortSelect.value); }
        if (page > 1) { params.set('page', String(page)); }
        params.set('partial', '1');
        return `${indexUrl}?${params.toString()}`;
    }

    function renderRows(rows) {
        if (!rows || rows.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="5" class="px-4 py-12 text-center text-xs font-medium text-slate-400">Tidak ada akun pengguna yang sesuai dengan filter saat ini.</td></tr>';
            return;
        }

        tableBody.innerHTML = rows.map(function (row) {
            const rolesHtml = row.roles.length
                ? row.roles.map(r => `<span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold ${esc(r.badgeClass)}">${esc(r.label)}</span>`).join('')
                : '<span class="text-xs text-slate-400">—</span>';

            let actionsHtml = `<button type="button" data-user-detail="${row.id}" title="Lihat Detail" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:border-[#009e91] hover:text-[#009e91]"><svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg></button>`;

            if (row.status.key === 'aktif') {
                actionsHtml += ` <button type="button" data-user-action="deactivate" data-user-id="${row.id}" data-user-name="${esc(row.nama)}" data-expected-status="${esc(row.status_raw)}" class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-[11px] font-bold text-amber-700 transition hover:bg-amber-100">Nonaktifkan</button>`;
                actionsHtml += ` <button type="button" data-user-action="block" data-user-id="${row.id}" data-user-name="${esc(row.nama)}" data-expected-status="${esc(row.status_raw)}" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-700 transition hover:bg-rose-100">Blokir</button>`;
            } else {
                actionsHtml += ` <button type="button" data-user-action="activate" data-user-id="${row.id}" data-user-name="${esc(row.nama)}" data-expected-status="${esc(row.status_raw)}" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-100">Aktifkan Kembali</button>`;
                if (row.status.key === 'nonaktif') {
                    actionsHtml += ` <button type="button" data-user-action="block" data-user-id="${row.id}" data-user-name="${esc(row.nama)}" data-expected-status="${esc(row.status_raw)}" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-700 transition hover:bg-rose-100">Blokir</button>`;
                }
            }

            return `
                <tr class="transition hover:bg-slate-50/70">
                    <td class="py-4 pr-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold uppercase text-slate-700">${esc(row.initials)}</span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-slate-900">${esc(row.nama)}</p>
                                <p class="truncate text-[11px] text-slate-400">${esc(row.email)} · ${esc(row.code)}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-4"><div class="flex flex-wrap gap-1.5">${rolesHtml}</div></td>
                    <td class="px-4 py-4 text-xs text-slate-500">${esc(row.joined_at_label)}</td>
                    <td class="px-4 py-4"><span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold ${esc(row.status.badgeClass)}">${esc(row.status.label)}</span></td>
                    <td class="py-4 pl-4 text-right"><div class="inline-flex items-center justify-end gap-1.5">${actionsHtml}</div></td>
                </tr>
            `;
        }).join('');
    }

    function updateStats(stats) {
        if (!stats) { return; }
        document.getElementById('stat-total-accounts').textContent = stats.total_accounts_formatted;
        document.getElementById('stat-active-accounts').textContent = Number(stats.active_accounts).toLocaleString('id-ID');
        document.getElementById('stat-inactive-accounts').textContent = Number(stats.inactive_accounts).toLocaleString('id-ID');
        document.getElementById('stat-blocked-accounts').textContent = Number(stats.blocked_accounts).toLocaleString('id-ID');
    }

    async function fetchTable(page = currentPage, showLoader = false) {
        currentPage = page;
        if (showLoader) { loadingEl.classList.remove('hidden'); }
        try {
            const res = await fetch(buildQueryUrl(page), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            if (!res.ok) { throw new Error('Network error'); }
            const data = await res.json();
            renderRows(data.rows);
            updateStats(data.stats);
            paginationEl.innerHTML = data.pagination.links_html || '';
            window.admUpdateSidebarBadges?.(data.sidebar_counts);
            window.admSetConnectionState?.(true, data.updated_at);
            syncBanner.classList.add('hidden');
            syncBanner.classList.remove('flex');
        } catch (e) {
            window.admSetConnectionState?.(false);
            syncBanner.classList.remove('hidden');
            syncBanner.classList.add('flex');
        } finally {
            loadingEl.classList.add('hidden');
        }
    }

    async function openUserDetail(userId) {
        drawer.classList.remove('hidden');
        drawer.classList.add('flex');
        drawerBody.innerHTML = '<p class="text-slate-400">Memuat detail pengguna...</p>';
        drawerFooter.innerHTML = '';

        try {
            const res = await fetch(showUrlTemplate.replace('__ID__', userId), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!res.ok) { throw new Error('Failed'); }
            const data = await res.json();

            drawerCode.textContent = data.code;
            drawerName.textContent = data.nama;

            const rolesBadges = data.roles.map(r => `<span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold ${esc(r.badgeClass)}">${esc(r.label)}</span>`).join(' ');

            let umkmHtml = '';
            if (data.umkm_profile) {
                umkmHtml = `
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                        <p class="font-bold text-slate-800">Informasi UMKM</p>
                        <dl class="mt-2 grid grid-cols-2 gap-2">
                            <div><dt class="text-slate-400">Nama Usaha</dt><dd class="font-semibold text-slate-800">${esc(data.umkm_profile.nama_usaha)}</dd></div>
                            <div><dt class="text-slate-400">Kategori</dt><dd class="font-semibold text-slate-800">${esc(data.umkm_profile.kategori_usaha)}</dd></div>
                            <div><dt class="text-slate-400">Alamat</dt><dd class="font-semibold text-slate-800">${esc(data.umkm_profile.alamat_usaha)}</dd></div>
                        </dl>
                    </div>
                `;
            }

            let investorHtml = '';
            if (data.investor_profile) {
                investorHtml = `
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                        <p class="font-bold text-slate-800">Informasi Investor</p>
                        <dl class="mt-2 grid grid-cols-2 gap-2">
                            <div><dt class="text-slate-400">Jenis</dt><dd class="font-semibold text-slate-800">${esc(data.investor_profile.jenis_investor)}</dd></div>
                            <div><dt class="text-slate-400">Pekerjaan</dt><dd class="font-semibold text-slate-800">${esc(data.investor_profile.pekerjaan)}</dd></div>
                            <div><dt class="text-slate-400">Profil Risiko</dt><dd class="font-semibold text-slate-800">${esc(data.investor_profile.tingkat_risiko)}</dd></div>
                        </dl>
                    </div>
                `;
            }

            const historyHtml = data.history.length
                ? data.history.map(h => `
                    <div class="rounded-xl border border-slate-100 p-3">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-800">${esc(h.action_label)}</span>
                            <span class="text-[11px] text-slate-400">${esc(h.decided_at_label)}</span>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-500">Oleh <span class="font-semibold text-slate-700">${esc(h.admin_name)}</span> · ${esc(h.previous_status)} → ${esc(h.new_status)}</p>
                        ${h.reason ? `<p class="mt-1 text-[11px] text-slate-600">Alasan: ${esc(h.reason)}</p>` : ''}
                    </div>
                `).join('')
                : '<p class="text-slate-400">Belum ada riwayat tindakan admin.</p>';

            drawerBody.innerHTML = `
                <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <div>
                        <p class="text-slate-400">Status Akun</p>
                        <span class="mt-1 inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold ${esc(data.status.badgeClass)}">${esc(data.status.label)}</span>
                    </div>
                    <div class="text-right">
                        <p class="text-slate-400">Peran</p>
                        <div class="mt-1 flex flex-wrap justify-end gap-1">${rolesBadges}</div>
                    </div>
                </div>
                ${data.catatan_status ? `<div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-amber-800"><span class="font-bold">Catatan Status:</span> ${esc(data.catatan_status)}</div>` : ''}
                <dl class="grid grid-cols-2 gap-3 rounded-xl border border-slate-100 p-4">
                    <div><dt class="text-slate-400">Nama Lengkap</dt><dd class="mt-0.5 font-semibold text-slate-900">${esc(data.nama)}</dd></div>
                    <div><dt class="text-slate-400">Email</dt><dd class="mt-0.5 font-semibold text-slate-900">${esc(data.email)}</dd></div>
                    <div><dt class="text-slate-400">Nomor Telepon</dt><dd class="mt-0.5 font-semibold text-slate-900">${esc(data.no_hp)}</dd></div>
                    <div><dt class="text-slate-400">Bergabung</dt><dd class="mt-0.5 font-semibold text-slate-900">${esc(data.joined_at_label)}</dd></div>
                </dl>
                ${umkmHtml}
                ${investorHtml}
                <div>
                    <p class="mb-2 font-bold text-slate-800">Riwayat Tindakan Akun</p>
                    <div class="space-y-2">${historyHtml}</div>
                </div>
            `;

            if (data.status.key === 'aktif') {
                drawerFooter.innerHTML = `
                    <button type="button" data-user-action="deactivate" data-user-id="${data.id}" data-user-name="${esc(data.nama)}" data-expected-status="${esc(data.status_raw)}" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-xs font-bold text-amber-700 hover:bg-amber-100">Nonaktifkan Akun</button>
                    <button type="button" data-user-action="block" data-user-id="${data.id}" data-user-name="${esc(data.nama)}" data-expected-status="${esc(data.status_raw)}" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700">Blokir Akun</button>
                `;
            } else {
                drawerFooter.innerHTML = `
                    <button type="button" data-user-action="activate" data-user-id="${data.id}" data-user-name="${esc(data.nama)}" data-expected-status="${esc(data.status_raw)}" class="rounded-xl bg-[#009e91] px-4 py-2 text-xs font-bold text-white hover:bg-[#00857a]">Aktifkan Kembali</button>
                `;
            }
        } catch (e) {
            drawerBody.innerHTML = '<p class="text-rose-600">Gagal memuat detail pengguna.</p>';
        }
    }

    function openActionModal(action, userId, userName, expectedStatus) {
        pendingAction = { action, userId, userName, expectedStatus };
        modalReasonInput.value = '';
        modalReasonErr.classList.add('hidden');

        if (action === 'block') {
            modalTitle.textContent = `Blokir Akun ${userName}?`;
            modalDesc.textContent = 'Pengguna yang diblokir akan langsung dikeluarkan dari sesi aktif dan tidak dapat mengakses platform.';
            modalReasonWrap.classList.remove('hidden');
            modalReasonReq.classList.remove('hidden');
            modalConfirm.className = 'rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700';
            modalConfirm.textContent = 'Ya, Blokir Akun';
        } else if (action === 'deactivate') {
            modalTitle.textContent = `Nonaktifkan Akun ${userName}?`;
            modalDesc.textContent = 'Akun akan dinonaktifkan sementara dan dapat diaktifkan kembali kapan saja oleh admin.';
            modalReasonWrap.classList.remove('hidden');
            modalReasonReq.classList.add('hidden');
            modalConfirm.className = 'rounded-xl bg-amber-600 px-4 py-2 text-xs font-bold text-white hover:bg-amber-700';
            modalConfirm.textContent = 'Ya, Nonaktifkan';
        } else {
            modalTitle.textContent = `Aktifkan Kembali ${userName}?`;
            modalDesc.textContent = 'Akun akan kembali berstatus Active dan pengguna dapat login kembali.';
            modalReasonWrap.classList.add('hidden');
            modalConfirm.className = 'rounded-xl bg-[#009e91] px-4 py-2 text-xs font-bold text-white hover:bg-[#00857a]';
            modalConfirm.textContent = 'Ya, Aktifkan';
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        pendingAction = null;
    }

    async function submitAction() {
        if (!pendingAction) { return; }
        const reason = modalReasonInput.value.trim();

        if (pendingAction.action === 'block' && reason.length < 5) {
            modalReasonErr.textContent = 'Alasan pemblokiran wajib diisi (minimal 5 karakter).';
            modalReasonErr.classList.remove('hidden');
            return;
        }

        modalConfirm.disabled = true;
        try {
            const res = await fetch(statusUrlTemplate.replace('__ID__', pendingAction.userId), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    action: pendingAction.action,
                    reason: reason || null,
                    expected_status: pendingAction.expectedStatus,
                }),
            });
            const data = await res.json();
            if (!res.ok) {
                modalReasonErr.textContent = data.message || 'Gagal memperbarui status akun.';
                modalReasonErr.classList.remove('hidden');
                return;
            }
            const uid = pendingAction.userId;
            closeModal();
            window.admShowToast?.(data.message);
            await fetchTable(currentPage);
            if (!drawer.classList.contains('hidden')) {
                openUserDetail(uid);
            }
        } catch (e) {
            modalReasonErr.textContent = 'Terjadi kesalahan jaringan.';
            modalReasonErr.classList.remove('hidden');
        } finally {
            modalConfirm.disabled = false;
        }
    }

    document.addEventListener('click', function (e) {
        const detailBtn = e.target.closest('[data-user-detail]');
        if (detailBtn) {
            openUserDetail(detailBtn.dataset.userDetail);
            return;
        }
        const actionBtn = e.target.closest('[data-user-action]');
        if (actionBtn) {
            openActionModal(actionBtn.dataset.userAction, actionBtn.dataset.userId, actionBtn.dataset.userName, actionBtn.dataset.expectedStatus);
            return;
        }
        const pageLink = e.target.closest('#users-pagination a');
        if (pageLink) {
            e.preventDefault();
            const url = new URL(pageLink.href);
            fetchTable(Number(url.searchParams.get('page') || 1), true);
        }
    });

    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => fetchTable(1, true), 300);
    });
    [roleSelect, statusSelect, sortSelect].forEach(el => el.addEventListener('change', () => fetchTable(1, true)));
    drawerClose.addEventListener('click', () => { drawer.classList.add('hidden'); drawer.classList.remove('flex'); });
    drawer.addEventListener('click', e => { if (e.target === drawer) { drawer.classList.add('hidden'); drawer.classList.remove('flex'); } });
    modalCancel.addEventListener('click', closeModal);
    modalConfirm.addEventListener('click', submitAction);

setInterval(() => fetchTable(currentPage, false), 15000);
}());
</script>
@endpush
