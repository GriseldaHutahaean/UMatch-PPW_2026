@php
    $initialUnread = \App\Models\UserNotification::query()
        ->where('user_id', $admin->getKey())
        ->where('status_baca', false)
        ->count();
    $initialBadge = $initialUnread > 99 ? '99+' : ($initialUnread > 0 ? (string) $initialUnread : '');
@endphp

<style>
    #adm-notif-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
    }

    .notification-button {
        cursor: pointer;
        transition: background-color 180ms ease, border-color 180ms ease, color 180ms ease, box-shadow 180ms ease;
    }

    .notification-button:hover {
        background-color: #f0fdfa !important;
        border-color: #99f6e4 !important;
        color: #009e91 !important;
        box-shadow: 0 2px 8px rgba(0, 158, 145, 0.10);
    }

    .notification-button:focus-visible {
        outline: 2px solid #009e91;
        outline-offset: 2px;
    }

    #adm-notif-badge {
        position: absolute;
        top: -3px;
        right: -3px;
        min-width: 18px;
        height: 18px;
        padding: 0 5px;
        border-radius: 9999px;
        background-color: #dc2626;
        color: #ffffff;
        font-size: 10px;
        font-weight: 800;
        line-height: 18px;
        text-align: center;
        border: 2px solid #ffffff;
        box-shadow: 0 2px 6px rgba(220, 38, 38, 0.35);
    }

    #adm-notif-badge.hidden {
        display: none;
    }

    #adm-notif-popover {
        position: absolute;
        right: 0;
        top: calc(100% + 10px);
        z-index: 50;
        width: 380px;
        max-width: calc(100vw - 24px);
        max-height: 480px;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        border-radius: 18px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        box-shadow: 0 20px 44px rgba(15, 23, 42, 0.14), 0 4px 14px rgba(0, 158, 145, 0.08);
    }

    #adm-notif-popover.hidden {
        display: none;
    }

    .adm-nc-header {
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 14px 16px 10px;
        border-bottom: 1px solid #f1f5f9;
    }

    .adm-nc-tabs {
        flex-shrink: 0;
        display: flex;
        gap: 6px;
        padding: 8px 16px;
        border-bottom: 1px solid #f1f5f9;
        background: #f8fafc;
    }

    .adm-nc-tab {
        border: none;
        border-radius: 9999px;
        padding: 5px 12px;
        font-size: 11.5px;
        font-weight: 700;
        color: #64748b;
        background: transparent;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .adm-nc-tab.is-active {
        background: #0b2427;
        color: #ffffff;
    }

    .adm-nc-list {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
    }

    .adm-nc-item {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 12px 16px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        transition: background-color 0.15s ease;
        text-align: left;
        width: 100%;
        border-left: none;
        border-right: none;
        border-top: none;
    }

    .adm-nc-item.is-unread {
        background-color: #f0fdfa;
    }

    .adm-nc-item.is-read {
        background-color: #ffffff;
    }

    .adm-nc-item:hover {
        background-color: #ecfdf5;
    }

    .adm-nc-footer {
        flex-shrink: 0;
        border-top: 1px solid #f1f5f9;
        padding: 10px 16px;
        text-align: center;
        background: #f8fafc;
    }

    #adm-nc-load-more {
        cursor: pointer;
    }
</style>

<div id="adm-notif-wrap">
    <button
        type="button"
        id="adm-notif-trigger"
        class="notification-button relative flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500"
        aria-label="Notifikasi"
        aria-haspopup="true"
        aria-expanded="false"
        aria-controls="adm-notif-popover"
    >
        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        <span id="adm-notif-badge" class="{{ $initialUnread > 0 ? '' : 'hidden' }}">{{ $initialBadge }}</span>
    </button>

    <div id="adm-notif-popover" class="hidden" role="region" aria-label="Notification Center">
        {{-- Header --}}
        <div class="adm-nc-header">
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-extrabold text-slate-900">Notifikasi</h3>
                <span id="adm-nc-unread-pill" class="rounded-full bg-teal-50 px-2 py-0.5 text-[10px] font-bold text-[#009e91] {{ $initialUnread > 0 ? '' : 'hidden' }}">
                    {{ $initialUnread }} belum dibaca
                </span>
            </div>
            <button
                type="button"
                id="adm-nc-mark-all"
                @disabled($initialUnread === 0)
                class="cursor-pointer text-[11px] font-bold text-[#009e91] transition hover:text-[#065f46] disabled:cursor-not-allowed disabled:text-slate-300"
            >
                Tandai semua dibaca
            </button>
        </div>

        {{-- Filter Tabs --}}
        <div class="adm-nc-tabs" role="tablist">
            <button type="button" role="tab" data-nc-filter="all" class="adm-nc-tab is-active">Semua</button>
            <button type="button" role="tab" data-nc-filter="unread" class="adm-nc-tab">Belum dibaca</button>
        </div>

        {{-- List Area --}}
        <div id="adm-nc-list" class="adm-nc-list"></div>

        {{-- Footer --}}
        <div id="adm-nc-footer" class="adm-nc-footer hidden">
            <button type="button" id="adm-nc-load-more" class="text-xs font-bold text-[#009e91] hover:underline">
                Muat lebih banyak
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    const wrap = document.getElementById('adm-notif-wrap');
    const trigger = document.getElementById('adm-notif-trigger');
    const popover = document.getElementById('adm-notif-popover');
    const badge = document.getElementById('adm-notif-badge');
    const unreadPill = document.getElementById('adm-nc-unread-pill');
    const markAllBtn = document.getElementById('adm-nc-mark-all');
    const listEl = document.getElementById('adm-nc-list');
    const footerEl = document.getElementById('adm-nc-footer');
    const loadMoreBtn = document.getElementById('adm-nc-load-more');

    if (!wrap || !trigger || !popover) { return; }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
    const indexUrl = @json(route('admin.notifications.index'));
    const readAllUrl = @json(route('admin.notifications.read-all'));

    let currentFilter = 'all';
    let currentLimit = 10;
    let isLoadedOnce = false;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function updateBadge(unreadCount, unreadBadge) {
        if (unreadCount > 0) {
            badge.textContent = unreadBadge || String(unreadCount);
            badge.classList.remove('hidden');
            unreadPill.textContent = unreadCount + ' belum dibaca';
            unreadPill.classList.remove('hidden');
            markAllBtn.disabled = false;
        } else {
            badge.textContent = '';
            badge.classList.add('hidden');
            unreadPill.classList.add('hidden');
            markAllBtn.disabled = true;
        }
    }

    function renderSkeleton() {
        listEl.innerHTML = [1, 2, 3].map(function () {
            return '<div class="flex gap-3 border-b border-slate-100 px-4 py-3 animate-pulse">' +
                '<div class="h-9 w-9 shrink-0 rounded-xl bg-slate-200"></div>' +
                '<div class="flex-1 space-y-2">' +
                    '<div class="h-3 w-2/3 rounded bg-slate-200"></div>' +
                    '<div class="h-2.5 w-full rounded bg-slate-100"></div>' +
                '</div>' +
            '</div>';
        }).join('');
        footerEl.classList.add('hidden');
    }

    function renderError() {
        listEl.innerHTML =
            '<div class="flex flex-col items-center justify-center px-6 py-10 text-center">' +
                '<p class="text-xs font-extrabold text-slate-900">Notifikasi belum dapat dimuat</p>' +
                '<p class="mt-1 text-[11px] text-slate-500">Terjadi kendala saat mengambil notifikasi. Silakan coba kembali.</p>' +
                '<button type="button" id="adm-nc-retry" class="mt-3 rounded-xl bg-[#009e91] px-3.5 py-1.5 text-xs font-bold text-white hover:bg-[#00857a]">Coba lagi</button>' +
            '</div>';
        footerEl.classList.add('hidden');
        document.getElementById('adm-nc-retry')?.addEventListener('click', () => loadNotifications(true));
    }

    function renderEmpty() {
        if (currentFilter === 'unread') {
            listEl.innerHTML =
                '<div class="flex flex-col items-center justify-center px-6 py-10 text-center">' +
                    '<span class="flex h-12 w-12 items-center justify-center rounded-full bg-teal-50 text-[#009e91]">' +
                        '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>' +
                    '</span>' +
                    '<p class="mt-3 text-xs font-extrabold text-slate-900">Semua notifikasi sudah dibaca</p>' +
                    '<p class="mt-1 text-[11px] leading-relaxed text-slate-500">Anda sudah mengetahui seluruh informasi terbaru. Notifikasi baru akan muncul di sini.</p>' +
                '</div>';
            return;
        }

        listEl.innerHTML =
            '<div class="flex flex-col items-center justify-center px-6 py-10 text-center">' +
                '<span class="flex h-12 w-12 items-center justify-center rounded-full bg-teal-50 text-[#009e91]">' +
                    '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.73 21a2 2 0 01-3.46 0M18.63 13A17.89 17.89 0 0118 8M6.26 6.26A5.86 5.86 0 006 8c0 7-3 9-3 9h14M18 8a6 6 0 00-9.33-5M1 1l22 22"/></svg>' +
                '</span>' +
                '<p class="mt-3 text-xs font-extrabold text-slate-900">Belum ada notifikasi</p>' +
                '<p class="mt-1 text-[11px] leading-relaxed text-slate-500">Anda belum memiliki notifikasi baru. Informasi dan aktivitas penting dari Customer, UMKM, Investor, serta sistem UMatch akan muncul di sini.</p>' +
            '</div>';
    }

    function iconForRole(role) {
        if (role === 'umkm') {
            return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>';
        }
        if (role === 'investor') {
            return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>';
        }
        if (role === 'customer') {
            return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>';
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>';
    }

    function renderList(data) {
        updateBadge(data.unread_count, data.unread_badge);
        footerEl.classList.toggle('hidden', !data.has_more);

        if (!data.notifications || data.notifications.length === 0) {
            renderEmpty();
            return;
        }

        listEl.innerHTML = data.notifications.map(function (n) {
            const stateClass = n.is_read ? 'is-read' : 'is-unread';
            const dotHtml = n.is_read ? '' : '<span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-[#009e91]" aria-label="Belum dibaca"></span>';

            return '<button type="button" data-nc-id="' + escapeHtml(String(n.id)) + '" data-nc-url="' + escapeHtml(n.target_url || '') + '" class="adm-nc-item ' + stateClass + '">' +
                '<span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-[#009e91]">' + iconForRole(n.sender_role) + '</span>' +
                '<span class="min-w-0 flex-1">' +
                    '<span class="flex items-center justify-between gap-2">' +
                        '<span class="truncate text-xs font-bold text-slate-900">' + escapeHtml(n.judul) + '</span>' +
                        dotHtml +
                    '</span>' +
                    '<span class="mt-0.5 block text-[11px] leading-snug text-slate-600">' + escapeHtml(n.isi) + '</span>' +
                    '<span class="mt-1.5 flex items-center gap-2 text-[10px] font-semibold text-slate-400">' +
                        '<span class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-600">' + escapeHtml(n.source_label) + '</span>' +
                        '<span title="' + escapeHtml(n.time_exact) + '">' + escapeHtml(n.time_relative) + '</span>' +
                    '</span>' +
                '</span>' +
            '</button>';
        }).join('');
    }

    async function loadNotifications(showSkeleton = false) {
        if (showSkeleton) { renderSkeleton(); }
        const params = new URLSearchParams({
            filter: currentFilter,
            limit: String(currentLimit),
        });

        try {
            const response = await fetch(indexUrl + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            if (!response.ok) { throw new Error('Failed'); }
            const data = await response.json();
            isLoadedOnce = true;
            renderList(data);
        } catch (err) {
            if (!popover.classList.contains('hidden')) {
                renderError();
            }
        }
    }

    function setOpen(open) {
        popover.classList.toggle('hidden', !open);
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            loadNotifications(!isLoadedOnce);
        }
    }

    trigger.addEventListener('click', function (e) {
        e.stopPropagation();
        setOpen(popover.classList.contains('hidden'));
    });

    document.querySelectorAll('[data-nc-filter]').forEach(function (tab) {
        tab.addEventListener('click', function () {
            currentFilter = tab.dataset.ncFilter;
            currentLimit = 10;
            document.querySelectorAll('[data-nc-filter]').forEach((t) => t.classList.toggle('is-active', t === tab));
            loadNotifications(true);
        });
    });

    loadMoreBtn?.addEventListener('click', function () {
        currentLimit += 10;
        loadNotifications(false);
    });

    markAllBtn?.addEventListener('click', async function () {
        markAllBtn.disabled = true;
        try {
            const response = await fetch(readAllUrl, {
                method: 'PATCH',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) { throw new Error('Failed'); }
            const data = await response.json();
            updateBadge(data.unread_count, data.unread_badge);
            window.admShowToast?.(data.message);
            await loadNotifications(false);
        } catch (err) {
            window.admShowToast?.('Gagal menandai semua notifikasi.', true);
            markAllBtn.disabled = false;
        }
    });

    listEl?.addEventListener('click', async function (e) {
        const item = e.target.closest('[data-nc-id]');
        if (!item) { return; }

        const id = item.dataset.ncId;
        const targetUrl = item.dataset.ncUrl;

        try {
            const response = await fetch(indexUrl + '/' + encodeURIComponent(id) + '/read', {
                method: 'PATCH',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (response.ok) {
                const data = await response.json();
                updateBadge(data.unread_count, data.unread_badge);
            }
        } catch (err) {
            // Continue navigation even if mark-read fails transiently
        }

        if (targetUrl) {
            setOpen(false);
            window.location.href = targetUrl;
        } else {
            loadNotifications(false);
        }
    });

    document.addEventListener('click', function (e) {
        if (!wrap.contains(e.target)) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            setOpen(false);
        }
    });

    // Real-time background polling for unread badge & list
    setInterval(function () {
        if (!document.hidden) {
            loadNotifications(false);
        }
}, 15000);
}());
</script>
