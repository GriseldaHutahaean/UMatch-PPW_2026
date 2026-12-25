@extends('layouts.admin')

@php($activeMenu = 'moderation')

@section('title', 'Moderasi Konten')
@section('page_code', 'ADM-07')
@section('page_title', 'Moderasi Konten')

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb & Subtitle --}}
    <div>
        <nav class="mb-2 flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-600">Admin Panel</a>
            <span aria-hidden="true">›</span>
            <span class="font-semibold text-slate-700">Moderasi Konten</span>
        </nav>
        <p class="text-sm text-slate-500">Jaga kualitas produk dan publikasi UMKM.</p>
    </div>

    {{-- Real-time disconnect alert --}}
    <div id="sync-error-banner" class="hidden items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
        <span>Koneksi real-time terputus. Menampilkan data terakhir yang berhasil dimuat — mencoba menyambung ulang...</span>
    </div>

    {{-- 6 Stat Cards (matching ADM-07 screenshot) --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-[0_2px_10px_rgba(0,0,0,0.03)]">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Published Products</p>
            <p id="stat-published-products" class="mt-2 text-2xl font-extrabold text-[#009e91]">{{ $stats['published_products_formatted'] }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Tampil di katalog</p>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-[0_2px_10px_rgba(0,0,0,0.03)]">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Promotional Posts</p>
            <p id="stat-promotional-posts" class="mt-2 text-2xl font-extrabold text-indigo-600">{{ $stats['promotional_posts_formatted'] }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Publikasi aktif</p>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-[0_2px_10px_rgba(0,0,0,0.03)]">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pending Review</p>
            <p id="stat-pending-review" class="mt-2 text-2xl font-extrabold text-amber-500">{{ $stats['pending_review_formatted'] }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Butuh keputusan</p>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-[0_2px_10px_rgba(0,0,0,0.03)]">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Under Review</p>
            <p id="stat-under-review" class="mt-2 text-2xl font-extrabold text-orange-500">{{ $stats['under_review_formatted'] }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Ditinjau admin</p>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-[0_2px_10px_rgba(0,0,0,0.03)]">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Hidden Content</p>
            <p id="stat-hidden-content" class="mt-2 text-2xl font-extrabold text-slate-600">{{ $stats['hidden_content_formatted'] }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Tidak tampil publik</p>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-[0_2px_10px_rgba(0,0,0,0.03)]">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Deleted Content</p>
            <p id="stat-deleted-content" class="mt-2 text-2xl font-extrabold text-rose-600">{{ $stats['deleted_content_formatted'] }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Arsip audit tersimpan</p>
        </div>
    </div>

    {{-- Tab Bar --}}
    <div class="flex flex-wrap items-center gap-2 rounded-2xl border border-slate-100 bg-white p-2 shadow-[0_2px_10px_rgba(0,0,0,0.03)]">
        @foreach ([
            ['key' => 'overview',      'label' => 'Overview',          'badge' => null],
            ['key' => 'products',      'label' => 'Published Products','badge' => $stats['published_products']],
            ['key' => 'promotions',    'label' => 'Promotional Posts', 'badge' => $stats['promotional_posts']],
            ['key' => 'queue',         'label' => 'Review Queue',      'badge' => $stats['queue_total']],
            ['key' => 'history',       'label' => 'Moderation History','badge' => null],
            ['key' => 'notifications', 'label' => 'UMKM Notifications','badge' => null],
        ] as $t)
            <button
                type="button"
                data-mod-tab="{{ $t['key'] }}"
                class="{{ $tab === $t['key'] ? 'bg-[#0f172a] text-white' : 'text-slate-600 hover:bg-slate-100' }} inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold transition"
            >
                <span>{{ $t['label'] }}</span>
                @if ($t['badge'] !== null)
                    <span data-tab-badge="{{ $t['key'] }}" class="rounded-full bg-slate-200/80 px-2 py-0.5 text-[10px] font-bold text-slate-700">{{ $t['badge'] }}</span>
                @endif
            </button>
        @endforeach
    </div>

    {{-- Dynamic Tab Content Area --}}
    <div id="moderation-tab-content">
        {{-- Initial SSR render for Overview (or active tab) --}}
        @if ($tab === 'overview')
            <div class="grid gap-6 lg:grid-cols-2">
                <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-extrabold text-slate-900">Review priority</h2>
                        <button type="button" data-mod-tab="queue" class="text-xs font-bold text-[#009e91] hover:underline">Open full queue</button>
                    </div>
                    <div class="mt-4 space-y-3">
                        @forelse ($payload['review_priority'] as $item)
                            <button type="button" data-mod-detail-type="{{ $item['type'] }}" data-mod-detail-id="{{ $item['id'] }}" class="flex w-full items-center justify-between gap-3 rounded-2xl border border-slate-100 p-3 text-left transition hover:border-[#009e91]/40 hover:bg-slate-50/70">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-100 text-xs font-bold text-slate-400">
                                        @if ($item['image_url'])
                                            <img src="{{ $item['image_url'] }}" alt="{{ $item['title'] }}" class="h-full w-full object-cover">
                                        @else
                                            {{ mb_substr($item['title'], 0, 2) }}
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-bold text-slate-900">{{ $item['title'] }}</p>
                                        <p class="truncate text-[11px] text-slate-400">{{ $item['type_label'] }} · {{ $item['umkm_name'] }}</p>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-bold {{ $item['status']['badgeClass'] }}">{{ $item['status']['label'] }}</span>
                                    <span class="text-slate-400">›</span>
                                </div>
                            </button>
                        @empty
                            <p class="py-8 text-center text-xs text-slate-400">Tidak ada konten yang menunggu peninjauan.</p>
                        @endforelse
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6">
                    <h2 class="text-sm font-extrabold text-slate-900">Recent enforcement</h2>
                    <div class="mt-4 divide-y divide-slate-100">
                        @forelse ($payload['recent_enforcement'] as $log)
                            <div class="py-3.5 first:pt-0 last:pb-0">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-bold text-slate-900">{{ $log['content_title'] }}</p>
                                        <p class="mt-0.5 text-[11px] text-slate-400">{{ $log['action_label'] }} by {{ $log['admin_name'] }} · {{ $log['decided_at_label'] }}</p>
                                    </div>
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-bold {{ $log['action_badge_class'] }}">{{ $log['action_label'] }}</span>
                                </div>
                                @if ($log['reason'])
                                    <p class="mt-1.5 text-[11px] text-slate-600">{{ $log['reason'] }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="py-8 text-center text-xs text-slate-400">Belum ada riwayat penindakan moderasi.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @endif
    </div>
</div>

{{-- Detail Slide-over Drawer --}}
<div id="mod-drawer" class="fixed inset-0 z-50 hidden justify-end bg-slate-900/40">
    <div class="flex h-full w-full max-w-xl flex-col bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
            <div>
                <p id="mod-drawer-type" class="text-[11px] font-bold uppercase tracking-wider text-[#009e91]">CONTENT</p>
                <h3 id="mod-drawer-title" class="text-base font-extrabold text-slate-900">Detail Konten</h3>
            </div>
            <button type="button" id="mod-drawer-close" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div id="mod-drawer-body" class="flex-1 space-y-5 overflow-y-auto p-6 text-xs">
            <p class="text-slate-400">Memuat detail konten...</p>
        </div>

        <div id="mod-drawer-footer" class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4"></div>
    </div>
</div>

{{-- Decision Confirmation Modal --}}
<div id="mod-decision-modal" class="fixed inset-0 z-[55] hidden items-center justify-center bg-slate-900/45 px-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <h3 id="mod-modal-title" class="text-base font-extrabold text-slate-900">Konfirmasi Moderasi</h3>
        <p id="mod-modal-desc" class="mt-2 text-xs text-slate-500"></p>

        <div id="mod-reason-wrap" class="mt-4">
            <label for="mod-reason-input" class="block text-xs font-bold text-slate-700">Alasan / Catatan Moderasi <span class="text-rose-600">*</span></label>
            <textarea id="mod-reason-input" rows="3" placeholder="Tuliskan alasan atau catatan revisi untuk UMKM..." class="mt-1.5 w-full rounded-xl border border-slate-200 p-3 text-xs text-slate-900 outline-none focus:border-[#009e91]"></textarea>
            <p id="mod-reason-err" class="mt-1 hidden text-[11px] font-semibold text-rose-600"></p>
        </div>

        <div id="mod-delete-confirm-wrap" class="mt-4 hidden rounded-xl border border-rose-200 bg-rose-50 p-3">
            <label class="flex items-start gap-2 text-xs font-semibold text-rose-800">
                <input type="checkbox" id="mod-delete-checkbox" class="mt-0.5 rounded border-rose-300 text-rose-600">
                <span>Saya mengerti konten ini akan dihapus (soft delete) dari platform dan UMKM terkait akan menerima notifikasi.</span>
            </label>
        </div>

        <div class="mt-6 flex justify-end gap-2.5">
            <button type="button" id="mod-modal-cancel" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
            <button type="button" id="mod-modal-submit" class="rounded-xl bg-[#009e91] px-4 py-2 text-xs font-bold text-white hover:bg-[#00857a]">Konfirmasi</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const indexUrl = @json(route('admin.content-moderation'));
    const showUrlTemplate = @json(route('admin.content-moderation.show', ['type' => '__TYPE__', 'id' => '__ID__']));
    const decideUrlTemplate = @json(route('admin.content-moderation.decide', ['type' => '__TYPE__', 'id' => '__ID__']));
    const categoriesList = @json($categories);
    const adminsList = @json($admins);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const tabContent = document.getElementById('moderation-tab-content');
    const syncBanner = document.getElementById('sync-error-banner');

    const drawer = document.getElementById('mod-drawer');
    const drawerType = document.getElementById('mod-drawer-type');
    const drawerTitle = document.getElementById('mod-drawer-title');
    const drawerBody = document.getElementById('mod-drawer-body');
    const drawerFooter = document.getElementById('mod-drawer-footer');

    const modal = document.getElementById('mod-decision-modal');
    const modalTitle = document.getElementById('mod-modal-title');
    const modalDesc = document.getElementById('mod-modal-desc');
    const reasonWrap = document.getElementById('mod-reason-wrap');
    const reasonInput = document.getElementById('mod-reason-input');
    const reasonErr = document.getElementById('mod-reason-err');
    const deleteConfirmWrap = document.getElementById('mod-delete-confirm-wrap');
    const deleteCheckbox = document.getElementById('mod-delete-checkbox');
    const modalSubmit = document.getElementById('mod-modal-submit');

    let activeTab = @json($tab);
    let currentPage = 1;
    let filterState = { q: '', category_id: '', status: 'all', sort: 'latest', action: 'all', content_type: 'all', admin_id: '', date_from: '', date_to: '' };
    let pendingDecision = null;

    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v ?? '';
        return d.innerHTML;
    }

    function updateStats(stats) {
        if (!stats) { return; }
        document.getElementById('stat-published-products').textContent = stats.published_products_formatted;
        document.getElementById('stat-promotional-posts').textContent = stats.promotional_posts_formatted;
        document.getElementById('stat-pending-review').textContent = stats.pending_review_formatted;
        document.getElementById('stat-under-review').textContent = stats.under_review_formatted;
        document.getElementById('stat-hidden-content').textContent = stats.hidden_content_formatted;
        document.getElementById('stat-deleted-content').textContent = stats.deleted_content_formatted;

        const bProd = document.querySelector('[data-tab-badge="products"]');
        const bPromo = document.querySelector('[data-tab-badge="promotions"]');
        const bQueue = document.querySelector('[data-tab-badge="queue"]');
        if (bProd) { bProd.textContent = stats.published_products; }
        if (bPromo) { bPromo.textContent = stats.promotional_posts; }
        if (bQueue) { bQueue.textContent = stats.queue_total; }
    }

    function buildUrl(page = currentPage) {
        const p = new URLSearchParams({ tab: activeTab, partial: '1', page: String(page) });
        Object.entries(filterState).forEach(([k, v]) => {
            if (v && v !== 'all') { p.set(k, v); }
        });
        return `${indexUrl}?${p.toString()}`;
    }

    function renderOverview(data) {
        const priorityHtml = (data.review_priority || []).length
            ? data.review_priority.map(item => `
                <button type="button" data-mod-detail-type="${esc(item.type)}" data-mod-detail-id="${item.id}" class="flex w-full items-center justify-between gap-3 rounded-2xl border border-slate-100 p-3 text-left transition hover:border-[#009e91]/40 hover:bg-slate-50/70">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-100 text-xs font-bold text-slate-400">
                            ${item.image_url ? `<img src="${esc(item.image_url)}" alt="" class="h-full w-full object-cover">` : esc((item.title || '').slice(0, 2))}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-slate-900">${esc(item.title)}</p>
                            <p class="truncate text-[11px] text-slate-400">${esc(item.type_label)} · ${esc(item.umkm_name)}</p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-bold ${esc(item.status.badgeClass)}">${esc(item.status.label)}</span>
                        <span class="text-slate-400">›</span>
                    </div>
                </button>
            `).join('')
            : '<p class="py-8 text-center text-xs text-slate-400">Tidak ada konten yang menunggu peninjauan.</p>';

        const enforceHtml = (data.recent_enforcement || []).length
            ? data.recent_enforcement.map(log => `
                <div class="py-3.5 first:pt-0 last:pb-0">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-xs font-bold text-slate-900">${esc(log.content_title)}</p>
                            <p class="mt-0.5 text-[11px] text-slate-400">${esc(log.action_label)} by ${esc(log.admin_name)} · ${esc(log.decided_at_label)}</p>
                        </div>
                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-bold ${esc(log.action_badge_class)}">${esc(log.action_label)}</span>
                    </div>
                    ${log.reason ? `<p class="mt-1.5 text-[11px] text-slate-600">${esc(log.reason)}</p>` : ''}
                </div>
            `).join('')
            : '<p class="py-8 text-center text-xs text-slate-400">Belum ada riwayat penindakan moderasi.</p>';

        tabContent.innerHTML = `
            <div class="grid gap-6 lg:grid-cols-2">
                <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-extrabold text-slate-900">Review priority</h2>
                        <button type="button" data-mod-tab="queue" class="text-xs font-bold text-[#009e91] hover:underline">Open full queue</button>
                    </div>
                    <div class="mt-4 space-y-3">${priorityHtml}</div>
                </section>
                <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6">
                    <h2 class="text-sm font-extrabold text-slate-900">Recent enforcement</h2>
                    <div class="mt-4 divide-y divide-slate-100">${enforceHtml}</div>
                </section>
            </div>
        `;
    }

    function renderProducts(data) {
        const catOptions = categoriesList.map(c => `<option value="${c.category_id}" ${String(filterState.category_id) === String(c.category_id) ? 'selected' : ''}>${esc(c.nama_kategori)}</option>`).join('');
        const rowsHtml = (data.rows || []).length
            ? data.rows.map(r => `
                <tr class="transition hover:bg-slate-50/70">
                    <td class="py-3.5 pr-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-100 text-[10px] font-bold text-slate-400">
                                ${r.image_url ? `<img src="${esc(r.image_url)}" alt="" class="h-full w-full object-cover">` : esc((r.title || '').slice(0, 2))}
                            </span>
                            <div>
                                <p class="text-xs font-bold text-slate-900">${esc(r.title)}</p>
                                <p class="text-[11px] text-slate-400">${esc(r.umkm_name)}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3.5 text-xs text-slate-600">${esc(r.category_name)}</td>
                    <td class="px-4 py-3.5 text-xs font-semibold text-slate-800">${esc(r.price_formatted)}</td>
                    <td class="px-4 py-3.5 text-xs text-slate-500">${esc(r.published_at_label)}</td>
                    <td class="px-4 py-3.5"><span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-bold ${esc(r.status.badgeClass)}">${esc(r.status.label)}</span></td>
                    <td class="py-3.5 pl-4 text-right">
                        <button type="button" data-mod-detail-type="product" data-mod-detail-id="${r.id}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-[#009e91] hover:text-[#009e91]">Detail & Moderasi</button>
                    </td>
                </tr>
            `).join('')
            : '<tr><td colspan="6" class="py-10 text-center text-xs text-slate-400">Tidak ada produk yang cocok dengan filter.</td></tr>';

        tabContent.innerHTML = `
            <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6">
                <div class="flex flex-wrap gap-3">
                    <input data-mod-filter="q" type="search" value="${esc(filterState.q)}" placeholder="Cari produk atau UMKM..." class="h-10 w-full rounded-xl border border-slate-200 px-3.5 text-xs sm:max-w-xs">
                    <select data-mod-filter="category_id" class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700">
                        <option value="">Semua kategori</option>${catOptions}
                    </select>
                    <select data-mod-filter="status" class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700">
                        <option value="all" ${filterState.status === 'all' ? 'selected' : ''}>Semua status</option>
                        <option value="disetujui" ${filterState.status === 'disetujui' ? 'selected' : ''}>Published</option>
                        <option value="menunggu" ${filterState.status === 'menunggu' ? 'selected' : ''}>Pending Review</option>
                        <option value="under_review" ${filterState.status === 'under_review' ? 'selected' : ''}>Under Review</option>
                        <option value="tersembunyi" ${filterState.status === 'tersembunyi' ? 'selected' : ''}>Hidden</option>
                        <option value="perlu_revisi" ${filterState.status === 'perlu_revisi' ? 'selected' : ''}>Perlu Revisi</option>
                    </select>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left">
                        <thead><tr class="border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-400"><th class="pb-3 pr-4">Produk & UMKM</th><th class="px-4 pb-3">Kategori</th><th class="px-4 pb-3">Harga</th><th class="px-4 pb-3">Tanggal</th><th class="px-4 pb-3">Status</th><th class="pb-3 pl-4 text-right">Tindakan</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">${rowsHtml}</tbody>
                    </table>
                </div>
                <div class="mod-pagination mt-4">${data.pagination?.links_html || ''}</div>
            </section>
        `;
    }

    function renderPromotions(data) {
        const rowsHtml = (data.rows || []).length
            ? data.rows.map(r => `
                <tr class="transition hover:bg-slate-50/70">
                    <td class="py-3.5 pr-4">
                        <p class="text-xs font-bold text-slate-900">${esc(r.title)}</p>
                        <p class="text-[11px] text-slate-400">${esc(r.caption)}</p>
                    </td>
                    <td class="px-4 py-3.5 text-xs text-slate-600">${esc(r.umkm_name)}</td>
                    <td class="px-4 py-3.5 text-xs text-slate-500">${esc(r.published_at_label)}</td>
                    <td class="px-4 py-3.5"><span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-bold ${esc(r.status.badgeClass)}">${esc(r.status.label)}</span></td>
                    <td class="py-3.5 pl-4 text-right">
                        <button type="button" data-mod-detail-type="social_post" data-mod-detail-id="${r.id}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-[#009e91] hover:text-[#009e91]">Detail & Moderasi</button>
                    </td>
                </tr>
            `).join('')
            : '<tr><td colspan="5" class="py-10 text-center text-xs text-slate-400">Belum ada konten promosi UMKM.</td></tr>';

        tabContent.innerHTML = `
            <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6">
                <div class="flex flex-wrap gap-3">
                    <input data-mod-filter="q" type="search" value="${esc(filterState.q)}" placeholder="Cari promosi atau UMKM..." class="h-10 w-full rounded-xl border border-slate-200 px-3.5 text-xs sm:max-w-xs">
                    <select data-mod-filter="status" class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700">
                        <option value="all" ${filterState.status === 'all' ? 'selected' : ''}>Semua status</option>
                        <option value="disetujui" ${filterState.status === 'disetujui' ? 'selected' : ''}>Published</option>
                        <option value="menunggu" ${filterState.status === 'menunggu' ? 'selected' : ''}>Pending Review</option>
                        <option value="under_review" ${filterState.status === 'under_review' ? 'selected' : ''}>Under Review</option>
                        <option value="tersembunyi" ${filterState.status === 'tersembunyi' ? 'selected' : ''}>Hidden</option>
                    </select>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[700px] text-left">
                        <thead><tr class="border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-400"><th class="pb-3 pr-4">Promosi</th><th class="px-4 pb-3">UMKM</th><th class="px-4 pb-3">Publikasi</th><th class="px-4 pb-3">Status</th><th class="pb-3 pl-4 text-right">Tindakan</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">${rowsHtml}</tbody>
                    </table>
                </div>
                <div class="mod-pagination mt-4">${data.pagination?.links_html || ''}</div>
            </section>
        `;
    }

    function renderQueue(data) {
        const rowsHtml = (data.rows || []).length
            ? data.rows.map(r => `
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-100 p-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-100 text-xs font-bold text-slate-400">
                            ${r.image_url ? `<img src="${esc(r.image_url)}" alt="" class="h-full w-full object-cover">` : esc((r.title || '').slice(0, 2))}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-slate-900">${esc(r.title)}</p>
                            <p class="truncate text-[11px] text-slate-400">${esc(r.type_label)} · ${esc(r.umkm_name)} · ${esc(r.submitted_at_label)}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-bold ${esc(r.status.badgeClass)}">${esc(r.status.label)}</span>
                        <button type="button" data-mod-detail-type="${esc(r.type)}" data-mod-detail-id="${r.id}" class="rounded-lg bg-[#009e91] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#00857a]">Tinjau</button>
                    </div>
                </div>
            `).join('')
            : '<p class="py-10 text-center text-xs text-slate-400">Antrean moderasi kosong.</p>';

        tabContent.innerHTML = `<section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6 space-y-3">${rowsHtml}</section>`;
    }

    function renderHistory(data) {
        const adminOpts = adminsList.map(a => `<option value="${a.user_id}" ${String(filterState.admin_id) === String(a.user_id) ? 'selected' : ''}>${esc(a.nama || a.username_admin)}</option>`).join('');
        const rowsHtml = (data.rows || []).length
            ? data.rows.map(h => `
                <tr class="transition hover:bg-slate-50/70">
                    <td class="py-3.5 pr-4"><p class="text-xs font-bold text-slate-900">${esc(h.content_title)}</p><p class="text-[11px] text-slate-400">${esc(h.content_type)} · ${esc(h.umkm_name)}</p></td>
                    <td class="px-4 py-3.5"><span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-bold ${esc(h.action_badge_class)}">${esc(h.action_label)}</span></td>
                    <td class="px-4 py-3.5 text-xs font-semibold text-slate-700">${esc(h.admin_name)}</td>
                    <td class="px-4 py-3.5 text-xs text-slate-500">${esc(h.decided_at_label)}</td>
                    <td class="py-3.5 pl-4 text-xs text-slate-600">${esc(h.reason || '—')}</td>
                </tr>
            `).join('')
            : '<tr><td colspan="5" class="py-10 text-center text-xs text-slate-400">Belum ada riwayat tindakan moderasi.</td></tr>';

        tabContent.innerHTML = `
            <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6">
                <div class="flex flex-wrap gap-3">
                    <select data-mod-filter="action" class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700">
                        <option value="all">Semua tindakan</option>
                        <option value="approved" ${filterState.action === 'approved' ? 'selected' : ''}>Approved</option>
                        <option value="hidden" ${filterState.action === 'hidden' ? 'selected' : ''}>Hidden</option>
                        <option value="revision_requested" ${filterState.action === 'revision_requested' ? 'selected' : ''}>Perlu Revisi</option>
                        <option value="deleted" ${filterState.action === 'deleted' ? 'selected' : ''}>Deleted</option>
                    </select>
                    <select data-mod-filter="content_type" class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700">
                        <option value="all">Semua jenis</option>
                        <option value="product" ${filterState.content_type === 'product' ? 'selected' : ''}>Product</option>
                        <option value="social_post" ${filterState.content_type === 'social_post' ? 'selected' : ''}>Promotional Post</option>
                    </select>
                    <select data-mod-filter="admin_id" class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700">
                        <option value="">Semua admin</option>${adminOpts}
                    </select>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left">
                        <thead><tr class="border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-400"><th class="pb-3 pr-4">Konten & UMKM</th><th class="px-4 pb-3">Tindakan</th><th class="px-4 pb-3">Admin</th><th class="px-4 pb-3">Waktu</th><th class="pb-3 pl-4">Alasan</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">${rowsHtml}</tbody>
                    </table>
                </div>
                <div class="mod-pagination mt-4">${data.pagination?.links_html || ''}</div>
            </section>
        `;
    }

    function renderNotifications(data) {
        const rowsHtml = (data.rows || []).length
            ? data.rows.map(n => `
                <tr class="transition hover:bg-slate-50/70">
                    <td class="py-3.5 pr-4"><p class="text-xs font-bold text-slate-900">${esc(n.judul)}</p><p class="text-[11px] text-slate-500">${esc(n.isi)}</p></td>
                    <td class="px-4 py-3.5 text-xs font-semibold text-slate-700">${esc(n.umkm_name)}</td>
                    <td class="px-4 py-3.5 text-xs text-slate-500">${esc(n.status_baca)}</td>
                    <td class="py-3.5 pl-4 text-xs text-slate-500">${esc(n.waktu_label)}</td>
                </tr>
            `).join('')
            : '<tr><td colspan="4" class="py-10 text-center text-xs text-slate-400">Belum ada notifikasi moderasi ke UMKM.</td></tr>';

        tabContent.innerHTML = `
            <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left">
                        <thead><tr class="border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-400"><th class="pb-3 pr-4">Notifikasi</th><th class="px-4 pb-3">UMKM</th><th class="px-4 pb-3">Status</th><th class="pb-3 pl-4">Waktu</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">${rowsHtml}</tbody>
                    </table>
                </div>
                <div class="mod-pagination mt-4">${data.pagination?.links_html || ''}</div>
            </section>
        `;
    }

    async function fetchTab(page = currentPage) {
        currentPage = page;
        try {
            const res = await fetch(buildUrl(page), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            if (!res.ok) { throw new Error('Network'); }
            const payload = await res.json();
            updateStats(payload.stats);
            window.admUpdateSidebarBadges?.(payload.sidebar_counts);
            window.admSetConnectionState?.(true, payload.updated_at);
            syncBanner.classList.add('hidden');
            syncBanner.classList.remove('flex');

            if (activeTab === 'overview') { renderOverview(payload.data); }
            else if (activeTab === 'products') { renderProducts(payload.data); }
            else if (activeTab === 'promotions') { renderPromotions(payload.data); }
            else if (activeTab === 'queue') { renderQueue(payload.data); }
            else if (activeTab === 'history') { renderHistory(payload.data); }
            else if (activeTab === 'notifications') { renderNotifications(payload.data); }
        } catch (e) {
            window.admSetConnectionState?.(false);
            syncBanner.classList.remove('hidden');
            syncBanner.classList.add('flex');
        }
    }

    async function openDetail(type, id) {
        drawer.classList.remove('hidden');
        drawer.classList.add('flex');
        drawerBody.innerHTML = '<p class="text-slate-400">Memuat detail konten...</p>';
        drawerFooter.innerHTML = '';

        try {
            const res = await fetch(showUrlTemplate.replace('__TYPE__', type).replace('__ID__', id), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            drawerType.textContent = data.type_label;
            drawerTitle.textContent = data.title;

            const histHtml = (data.history || []).length
                ? data.history.map(h => `
                    <div class="rounded-xl border border-slate-100 p-3">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-800">${esc(h.action_label)}</span>
                            <span class="text-[11px] text-slate-400">${esc(h.decided_at_label)}</span>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-500">Oleh ${esc(h.admin_name)}</p>
                        ${h.reason ? `<p class="mt-1 text-[11px] text-slate-600">Alasan: ${esc(h.reason)}</p>` : ''}
                    </div>
                `).join('')
                : '<p class="text-slate-400">Belum ada riwayat moderasi.</p>';

            drawerBody.innerHTML = `
                ${data.image_url ? `<img src="${esc(data.image_url)}" alt="${esc(data.title)}" class="h-48 w-full rounded-2xl object-cover border border-slate-100">` : ''}
                <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <div>
                        <p class="text-slate-400">Status Moderasi</p>
                        <span class="mt-1 inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold ${esc(data.status.badgeClass)}">${esc(data.status.label)}</span>
                    </div>
                    ${data.price_formatted ? `<div class="text-right"><p class="text-slate-400">Harga</p><p class="mt-1 text-sm font-extrabold text-slate-900">${esc(data.price_formatted)}</p></div>` : ''}
                </div>
                ${data.catatan_moderasi ? `<div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-amber-800"><span class="font-bold">Catatan Moderasi:</span> ${esc(data.catatan_moderasi)}</div>` : ''}
                <div class="rounded-xl border border-slate-100 p-4 space-y-2">
                    <p class="font-bold text-slate-800">Deskripsi</p>
                    <p class="leading-relaxed text-slate-600">${esc(data.description)}</p>
                </div>
                <dl class="grid grid-cols-2 gap-3 rounded-xl border border-slate-100 p-4">
                    <div><dt class="text-slate-400">UMKM</dt><dd class="mt-0.5 font-semibold text-slate-900">${esc(data.umkm_name)}</dd></div>
                    <div><dt class="text-slate-400">Pemilik</dt><dd class="mt-0.5 font-semibold text-slate-900">${esc(data.owner_name)}</dd></div>
                    <div><dt class="text-slate-400">Kategori</dt><dd class="mt-0.5 font-semibold text-slate-900">${esc(data.category)}</dd></div>
                    <div><dt class="text-slate-400">Tanggal Publikasi</dt><dd class="mt-0.5 font-semibold text-slate-900">${esc(data.published_at_label)}</dd></div>
                </dl>
                <div>
                    <p class="mb-2 font-bold text-slate-800">Riwayat Moderasi</p>
                    <div class="space-y-2">${histHtml}</div>
                </div>
            `;

            if (!data.is_deleted) {
                drawerFooter.innerHTML = `
                    <button type="button" data-mod-decide="approve" data-type="${esc(data.type)}" data-id="${data.id}" data-title="${esc(data.title)}" class="rounded-xl bg-[#009e91] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#00857a]">Approve</button>
                    <button type="button" data-mod-decide="revision" data-type="${esc(data.type)}" data-id="${data.id}" data-title="${esc(data.title)}" class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs font-bold text-amber-700 hover:bg-amber-100">Request Revision</button>
                    <button type="button" data-mod-decide="hide" data-type="${esc(data.type)}" data-id="${data.id}" data-title="${esc(data.title)}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100">Hide</button>
                    <button type="button" data-mod-decide="delete" data-type="${esc(data.type)}" data-id="${data.id}" data-title="${esc(data.title)}" class="rounded-xl bg-rose-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-rose-700">Delete</button>
                `;
            }
        } catch (e) {
            drawerBody.innerHTML = '<p class="text-rose-600">Gagal memuat detail konten.</p>';
        }
    }

    function openDecisionModal(decision, type, id, title) {
        pendingDecision = { decision, type, id, title };
        reasonInput.value = '';
        reasonErr.classList.add('hidden');
        deleteCheckbox.checked = false;
        deleteConfirmWrap.classList.toggle('hidden', decision !== 'delete');
        reasonWrap.classList.toggle('hidden', decision === 'approve');

        if (decision === 'approve') {
            modalTitle.textContent = `Setujui "${title}"?`;
            modalDesc.textContent = 'Konten akan dipublikasikan dan UMKM pemilik akan menerima notifikasi persetujuan.';
            modalSubmit.className = 'rounded-xl bg-[#009e91] px-4 py-2 text-xs font-bold text-white hover:bg-[#00857a]';
        } else if (decision === 'hide') {
            modalTitle.textContent = `Sembunyikan "${title}"?`;
            modalDesc.textContent = 'Konten akan disembunyikan dari pengguna umum tanpa menghapus data dari database.';
            modalSubmit.className = 'rounded-xl bg-slate-800 px-4 py-2 text-xs font-bold text-white hover:bg-slate-900';
        } else if (decision === 'revision') {
            modalTitle.textContent = `Minta Revisi "${title}"?`;
            modalDesc.textContent = 'Catatan revisi akan dikirimkan ke UMKM agar konten dapat diperbaiki.';
            modalSubmit.className = 'rounded-xl bg-amber-600 px-4 py-2 text-xs font-bold text-white hover:bg-amber-700';
        } else {
            modalTitle.textContent = `Hapus "${title}"?`;
            modalDesc.textContent = 'Konten akan dihapus (soft delete) dengan arsip audit tetap tersimpan.';
            modalSubmit.className = 'rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700';
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    modalSubmit.addEventListener('click', async function () {
        if (!pendingDecision) { return; }
        const reason = reasonInput.value.trim();

        if (pendingDecision.decision !== 'approve' && reason.length < 5) {
            reasonErr.textContent = 'Alasan moderasi wajib diisi (minimal 5 karakter).';
            reasonErr.classList.remove('hidden');
            return;
        }
        if (pendingDecision.decision === 'delete' && !deleteCheckbox.checked) {
            reasonErr.textContent = 'Centang konfirmasi penghapusan berlapis terlebih dahulu.';
            reasonErr.classList.remove('hidden');
            return;
        }

        modalSubmit.disabled = true;
        try {
            const url = decideUrlTemplate.replace('__TYPE__', pendingDecision.type).replace('__ID__', pendingDecision.id);
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ decision: pendingDecision.decision, reason: reason || null }),
            });
            const data = await res.json();
            if (!res.ok) {
                reasonErr.textContent = data.message || 'Gagal menyimpan tindakan moderasi.';
                reasonErr.classList.remove('hidden');
                return;
            }
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            drawer.classList.add('hidden');
            drawer.classList.remove('flex');
            window.admShowToast?.(data.message);
            await fetchTab(currentPage);
        } catch (e) {
            reasonErr.textContent = 'Terjadi kesalahan jaringan.';
            reasonErr.classList.remove('hidden');
        } finally {
            modalSubmit.disabled = false;
        }
    });

    document.addEventListener('click', function (e) {
        const tabBtn = e.target.closest('[data-mod-tab]');
        if (tabBtn) {
            activeTab = tabBtn.dataset.modTab;
            document.querySelectorAll('[data-mod-tab]').forEach(btn => {
                const isThis = btn.dataset.modTab === activeTab;
                if (btn.closest('.rounded-2xl.p-2')) {
                    btn.className = `${isThis ? 'bg-[#0f172a] text-white' : 'text-slate-600 hover:bg-slate-100'} inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold transition`;
                }
            });
            fetchTab(1);
            return;
        }
        const detailBtn = e.target.closest('[data-mod-detail-id]');
        if (detailBtn) {
            openDetail(detailBtn.dataset.modDetailType, detailBtn.dataset.modDetailId);
            return;
        }
        const decideBtn = e.target.closest('[data-mod-decide]');
        if (decideBtn) {
            openDecisionModal(decideBtn.dataset.modDecide, decideBtn.dataset.type, decideBtn.dataset.id, decideBtn.dataset.title);
            return;
        }
        const pageLink = e.target.closest('.mod-pagination a');
        if (pageLink) {
            e.preventDefault();
            const url = new URL(pageLink.href);
            fetchTab(Number(url.searchParams.get('page') || 1));
        }
    });

    document.addEventListener('input', function (e) {
        const f = e.target.closest('[data-mod-filter]');
        if (f && f.tagName === 'INPUT') {
            filterState[f.dataset.modFilter] = f.value;
            setTimeout(() => fetchTab(1), 300);
        }
    });
    document.addEventListener('change', function (e) {
        const f = e.target.closest('[data-mod-filter]');
        if (f && f.tagName === 'SELECT') {
            filterState[f.dataset.modFilter] = f.value;
            fetchTab(1);
        }
    });

    document.getElementById('mod-drawer-close').addEventListener('click', () => { drawer.classList.add('hidden'); drawer.classList.remove('flex'); });
    document.getElementById('mod-modal-cancel').addEventListener('click', () => { modal.classList.add('hidden'); modal.classList.remove('flex'); });

    setInterval(() => fetchTab(currentPage), 5000);
}());
</script>
@endpush
