@extends('layouts.admin')

@php($activeMenu = 'categories')

@section('title', 'Manajemen Kategori')
@section('page_code', 'ADM-06')
@section('page_title', 'Manajemen Kategori')

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb & Subtitle --}}
    <div>
        <nav class="mb-1.5 flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}" class="font-medium transition hover:text-slate-600">Admin Panel</a>
            <span aria-hidden="true">›</span>
            <span class="font-semibold text-slate-700">Manajemen Kategori</span>
        </nav>
        <p class="text-sm text-slate-500">Kategori terpusat untuk produk, bisnis, dan eksplorasi.</p>
    </div>

    {{-- Real-time disconnect alert --}}
    <div id="sync-error-banner" class="hidden items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
        <span>Koneksi real-time terputus. Menampilkan data terakhir yang berhasil dimuat — mencoba menyambung ulang...</span>
    </div>

    {{-- 2 Stat Cards (matching ADM-06 design) --}}
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="adm-card adm-card-hover p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Kategori produk</p>
                    <p id="stat-product-categories" class="mt-2.5 text-3xl font-extrabold tracking-tight text-[#009e91] tabular-nums">{{ number_format($stats['product_categories_count'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">Digunakan pada katalog produk UMKM</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-[#009e91]">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"/></svg>
                </span>
            </div>
        </div>
        <div class="adm-card adm-card-hover p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Kategori bisnis</p>
                    <p id="stat-business-categories" class="mt-2.5 text-3xl font-extrabold tracking-tight text-[#f97316] tabular-nums">{{ number_format($stats['business_categories_count'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">Digunakan pada profil usaha UMKM</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-[#f97316]">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                </span>
            </div>
        </div>
    </div>

    {{-- Daftar Kategori Card --}}
    <section class="adm-card p-5 sm:p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Daftar kategori</h2>
                <p class="mt-0.5 text-xs text-slate-500">Kelola pengelompokan produk dan jenis usaha pada UMatch.</p>
            </div>
            <button type="button" id="btn-add-category" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#009e91] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#00857a]">
                <span>+</span> Tambah kategori
            </button>
        </div>

        {{-- Search & Filter --}}
        <form method="GET" action="{{ route('admin.categories') }}" class="mt-4 flex flex-col gap-3 rounded-xl border border-slate-200/70 bg-slate-50/70 p-3 sm:flex-row sm:items-center">
            <div class="relative flex-1 sm:max-w-xs">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/></svg>
                <input
                    id="filter-search"
                    name="q"
                    type="search"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari kategori..."
                    class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 text-xs text-slate-900 outline-none transition focus:border-[#009e91] focus:ring-2 focus:ring-[#009e91]/15"
                >
            </div>

            <select id="filter-jenis" name="jenis" class="h-10 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 outline-none transition focus:border-[#009e91]">
                <option value="all" @selected($filters['jenis'] === 'all')>Semua jenis</option>
                <option value="produk" @selected($filters['jenis'] === 'produk')>Produk</option>
                <option value="bisnis" @selected($filters['jenis'] === 'bisnis')>Bisnis</option>
            </select>

            <select id="filter-sort" name="sort" class="h-10 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 outline-none transition focus:border-[#009e91]">
                <option value="latest" @selected($filters['sort'] === 'latest')>Terbaru</option>
                <option value="name_asc" @selected($filters['sort'] === 'name_asc')>Nama A–Z</option>
                <option value="name_desc" @selected($filters['sort'] === 'name_desc')>Nama Z–A</option>
            </select>

            <span id="cat-loading" class="hidden text-xs font-semibold text-[#009e91]">Memuat...</span>
        </form>

        {{-- 2-Column Category Cards Grid --}}
        <div id="categories-grid" class="mt-5 grid gap-4 md:grid-cols-2">
            @forelse ($formattedRows as $cat)
                @php($isBisnis = $cat['jenis'] === 'bisnis')
                <div class="flex items-center justify-between gap-4 rounded-2xl border border-slate-100 bg-white p-4 shadow-[0_1px_4px_rgba(0,0,0,0.03)] transition hover:border-slate-200">
                    <div class="flex min-w-0 items-center gap-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $isBisnis ? 'bg-orange-50 text-orange-500' : 'bg-teal-50 text-[#009e91]' }}">
                            @if ($isBisnis)
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            @else
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"/></svg>
                            @endif
                        </span>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <p class="truncate text-sm font-bold text-slate-900">{{ $cat['nama_kategori'] }}</p>
                                @if ($cat['status'] === 'nonaktif')
                                    <span class="rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">Nonaktif</span>
                                @endif
                            </div>
                            <p class="mt-0.5 truncate text-[11px] text-slate-400">
                                {{ $cat['jenis_label'] }} · {{ $cat['usage_label'] }} · diperbarui {{ $cat['updated_at_label'] }}
                            </p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <button type="button" data-cat-edit="{{ json_encode($cat) }}" title="Edit kategori" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                        </button>
                        <button type="button" data-cat-delete="{{ json_encode($cat) }}" title="Hapus kategori" class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>
            @empty
                <div class="col-span-2 py-12 text-center text-xs font-medium text-slate-400">
                    Belum ada kategori yang sesuai dengan filter.
                </div>
            @endforelse
        </div>

        <div id="categories-pagination" class="mt-5">
            {{ $categories->links() }}
        </div>
    </section>
</div>

{{-- Create / Edit Category Modal --}}
<div id="category-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/45 px-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <h3 id="cat-modal-title" class="text-base font-extrabold text-slate-900">Tambah Kategori</h3>
        <form id="category-form" class="mt-4 space-y-4">
            <input type="hidden" id="cat-id">
            <div>
                <label for="cat-name" class="block text-xs font-bold text-slate-700">Nama Kategori <span class="text-rose-600">*</span></label>
                <input id="cat-name" type="text" required placeholder="Contoh: Makanan & Minuman" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 px-3.5 text-xs text-slate-900 outline-none focus:border-[#009e91] focus:ring-2 focus:ring-[#009e91]/15">
            </div>
            <div>
                <label for="cat-jenis" class="block text-xs font-bold text-slate-700">Jenis Kategori <span class="text-rose-600">*</span></label>
                <select id="cat-jenis" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 outline-none focus:border-[#009e91]">
                    <option value="produk">Produk</option>
                    <option value="bisnis">Bisnis</option>
                </select>
            </div>
            <div>
                <label for="cat-desc" class="block text-xs font-bold text-slate-700">Deskripsi</label>
                <textarea id="cat-desc" rows="2" placeholder="Deskripsi singkat kategori..." class="mt-1.5 w-full rounded-xl border border-slate-200 p-3 text-xs text-slate-900 outline-none focus:border-[#009e91]"></textarea>
            </div>
            <div>
                <label for="cat-status" class="block text-xs font-bold text-slate-700">Status</label>
                <select id="cat-status" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 outline-none focus:border-[#009e91]">
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>
            <p id="cat-form-error" class="hidden text-xs font-semibold text-rose-600"></p>
            <div class="flex justify-end gap-2.5 pt-2">
                <button type="button" id="cat-modal-cancel" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" id="cat-modal-submit" class="rounded-xl bg-[#009e91] px-4 py-2 text-xs font-bold text-white hover:bg-[#00857a]">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Delete / Deactivate Confirmation Modal --}}
<div id="cat-delete-modal" class="fixed inset-0 z-[55] hidden items-center justify-center bg-slate-900/45 px-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <h3 id="del-title" class="text-base font-extrabold text-slate-900">Hapus Kategori?</h3>
        <p id="del-desc" class="mt-2 text-xs text-slate-500"></p>
        <div id="del-actions" class="mt-6 flex flex-wrap justify-end gap-2.5">
            <button type="button" id="del-cancel" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
            <button type="button" id="del-deactivate" class="hidden rounded-xl bg-amber-600 px-4 py-2 text-xs font-bold text-white hover:bg-amber-700">Nonaktifkan Saja</button>
            <button type="button" id="del-confirm" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700">Ya, Hapus</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const indexUrl = @json(route('admin.categories'));
    const storeUrl = @json(route('admin.categories.store'));
    const updateUrlTemplate = @json(route('admin.categories.update', ['category' => '__ID__']));
    const deleteUrlTemplate = @json(route('admin.categories.destroy', ['category' => '__ID__']));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const searchInput = document.getElementById('filter-search');
    const jenisSelect = document.getElementById('filter-jenis');
    const sortSelect = document.getElementById('filter-sort');
    const gridEl = document.getElementById('categories-grid');
    const paginationEl = document.getElementById('categories-pagination');
    const loadingEl = document.getElementById('cat-loading');
    const syncBanner = document.getElementById('sync-error-banner');

    const catModal = document.getElementById('category-modal');
    const catForm = document.getElementById('category-form');
    const catModalTitle = document.getElementById('cat-modal-title');
    const catIdInput = document.getElementById('cat-id');
    const catNameInput = document.getElementById('cat-name');
    const catJenisSelect = document.getElementById('cat-jenis');
    const catDescInput = document.getElementById('cat-desc');
    const catStatusSelect = document.getElementById('cat-status');
    const catFormErr = document.getElementById('cat-form-error');

    const delModal = document.getElementById('cat-delete-modal');
    const delTitle = document.getElementById('del-title');
    const delDesc = document.getElementById('del-desc');
    const delDeactivateBtn = document.getElementById('del-deactivate');
    const delConfirmBtn = document.getElementById('del-confirm');

    let currentPage = {{ $categories->currentPage() }};
    let deleteTarget = null;
    let searchTimer = null;

    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v ?? '';
        return d.innerHTML;
    }

    function buildQueryUrl(page) {
        const p = new URLSearchParams();
        if (searchInput.value.trim()) { p.set('q', searchInput.value.trim()); }
        if (jenisSelect.value !== 'all') { p.set('jenis', jenisSelect.value); }
        if (sortSelect.value !== 'latest') { p.set('sort', sortSelect.value); }
        if (page > 1) { p.set('page', String(page)); }
        p.set('partial', '1');
        return `${indexUrl}?${p.toString()}`;
    }

    function renderGrid(rows) {
        if (!rows || rows.length === 0) {
            gridEl.innerHTML = '<div class="col-span-2 py-12 text-center text-xs font-medium text-slate-400">Belum ada kategori yang sesuai dengan filter.</div>';
            return;
        }
        gridEl.innerHTML = rows.map(function (cat) {
            const isBisnis = cat.jenis === 'bisnis';
            const iconBox = isBisnis
                ? 'bg-orange-50 text-orange-500'
                : 'bg-teal-50 text-[#009e91]';
            const iconSvg = isBisnis
                ? '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>'
                : '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"/></svg>';

            const payload = esc(JSON.stringify(cat));
            return `
                <div class="flex items-center justify-between gap-4 rounded-2xl border border-slate-100 bg-white p-4 shadow-[0_1px_4px_rgba(0,0,0,0.03)] transition hover:border-slate-200">
                    <div class="flex min-w-0 items-center gap-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${iconBox}">${iconSvg}</span>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <p class="truncate text-sm font-bold text-slate-900">${esc(cat.nama_kategori)}</p>
                                ${cat.status === 'nonaktif' ? '<span class="rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">Nonaktif</span>' : ''}
                            </div>
                            <p class="mt-0.5 truncate text-[11px] text-slate-400">${esc(cat.jenis_label)} · ${esc(cat.usage_label)} · diperbarui ${esc(cat.updated_at_label)}</p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <button type="button" data-cat-edit="${payload}" title="Edit kategori" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                        </button>
                        <button type="button" data-cat-delete="${payload}" title="Hapus kategori" class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>
            `;
        }).join('');
    }

    async function fetchCategories(page = currentPage, showLoader = false) {
        currentPage = page;
        if (showLoader) { loadingEl.classList.remove('hidden'); }
        try {
            const res = await fetch(buildQueryUrl(page), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            if (!res.ok) { throw new Error('Network'); }
            const data = await res.json();
            renderGrid(data.rows);
            document.getElementById('stat-product-categories').textContent = Number(data.stats.product_categories_count).toLocaleString('id-ID');
            document.getElementById('stat-business-categories').textContent = Number(data.stats.business_categories_count).toLocaleString('id-ID');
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

    function openFormModal(cat = null) {
        catFormErr.classList.add('hidden');
        if (cat) {
            catModalTitle.textContent = 'Edit Kategori';
            catIdInput.value = cat.id;
            catNameInput.value = cat.nama_kategori;
            catJenisSelect.value = cat.jenis;
            catJenisSelect.disabled = true;
            catDescInput.value = cat.deskripsi || '';
            catStatusSelect.value = cat.status || 'aktif';
        } else {
            catModalTitle.textContent = 'Tambah Kategori';
            catIdInput.value = '';
            catNameInput.value = '';
            catJenisSelect.value = 'produk';
            catJenisSelect.disabled = false;
            catDescInput.value = '';
            catStatusSelect.value = 'aktif';
        }
        catModal.classList.remove('hidden');
        catModal.classList.add('flex');
    }

    function openDeleteModal(cat) {
        deleteTarget = cat;
        delTitle.textContent = `Hapus kategori "${cat.nama_kategori}"?`;
        if (cat.usage_count > 0) {
            delDesc.textContent = `Kategori ini masih digunakan oleh ${cat.usage_label}. Untuk menjaga integritas data, kategori tidak dapat dihapus langsung. Anda dapat menonaktifkannya agar tidak dipilih pada data baru.`;
            delDeactivateBtn.classList.remove('hidden');
            delConfirmBtn.classList.add('hidden');
        } else {
            delDesc.textContent = 'Kategori ini belum digunakan oleh produk atau UMKM mana pun dan dapat dihapus secara aman.';
            delDeactivateBtn.classList.add('hidden');
            delConfirmBtn.classList.remove('hidden');
        }
        delModal.classList.remove('hidden');
        delModal.classList.add('flex');
    }

    async function executeDelete(deactivateInstead = false) {
        if (!deleteTarget) { return; }
        try {
            const url = deleteUrlTemplate.replace('__ID__', deleteTarget.id) + (deactivateInstead ? '?deactivate_instead=1' : '');
            const res = await fetch(url, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            if (res.status === 409) {
                delDesc.textContent = data.message;
                delDeactivateBtn.classList.remove('hidden');
                delConfirmBtn.classList.add('hidden');
                return;
            }
            if (!res.ok) {
                window.admShowToast?.(data.message || 'Gagal memproses kategori.', true);
                return;
            }
            delModal.classList.add('hidden');
            delModal.classList.remove('flex');
            window.admShowToast?.(data.message);
            await fetchCategories(currentPage);
        } catch (e) {
            window.admShowToast?.('Terjadi kesalahan jaringan.', true);
        }
    }

    catForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        catFormErr.classList.add('hidden');
        const id = catIdInput.value;
        const isEdit = id !== '';
        const url = isEdit ? updateUrlTemplate.replace('__ID__', id) : storeUrl;

        try {
            const res = await fetch(url, {
                method: isEdit ? 'PUT' : 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({
                    nama_kategori: catNameInput.value.trim(),
                    jenis: catJenisSelect.value,
                    deskripsi: catDescInput.value.trim() || null,
                    status: catStatusSelect.value,
                }),
            });
            const data = await res.json();
            if (!res.ok) {
                catFormErr.textContent = data.message || 'Validasi gagal.';
                catFormErr.classList.remove('hidden');
                return;
            }
            catModal.classList.add('hidden');
            catModal.classList.remove('flex');
            window.admShowToast?.(data.message);
            await fetchCategories(currentPage);
        } catch (e) {
            catFormErr.textContent = 'Terjadi kesalahan jaringan.';
            catFormErr.classList.remove('hidden');
        }
    });

    document.getElementById('btn-add-category').addEventListener('click', () => openFormModal());
    document.getElementById('cat-modal-cancel').addEventListener('click', () => { catModal.classList.add('hidden'); catModal.classList.remove('flex'); });
    document.getElementById('del-cancel').addEventListener('click', () => { delModal.classList.add('hidden'); delModal.classList.remove('flex'); });
    delConfirmBtn.addEventListener('click', () => executeDelete(false));
    delDeactivateBtn.addEventListener('click', () => executeDelete(true));

    document.addEventListener('click', function (e) {
        const editBtn = e.target.closest('[data-cat-edit]');
        if (editBtn) { openFormModal(JSON.parse(editBtn.dataset.catEdit)); return; }
        const delBtn = e.target.closest('[data-cat-delete]');
        if (delBtn) { openDeleteModal(JSON.parse(delBtn.dataset.catDelete)); return; }
        const pageLink = e.target.closest('#categories-pagination a');
        if (pageLink) {
            e.preventDefault();
            const url = new URL(pageLink.href);
            fetchCategories(Number(url.searchParams.get('page') || 1), true);
        }
    });

    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => fetchCategories(1, true), 300);
    });
    [jenisSelect, sortSelect].forEach(el => el.addEventListener('change', () => fetchCategories(1, true)));

setInterval(() => fetchCategories(currentPage, false), 15000);
}());
</script>
@endpush
