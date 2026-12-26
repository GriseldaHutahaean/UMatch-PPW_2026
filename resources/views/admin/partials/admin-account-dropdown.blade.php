@props([
    'admin',
    'subtitle' => 'Administrator',
])

@php
    $adminName = $admin->getAdminDisplayName();
    $adminEmail = $admin->email;
@endphp

<style>
    #adm-account-menu-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
    }

    #adm-account-trigger {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border-radius: 9999px;
        border: 1px solid #e2e8f0;
        background-color: #f8fafc;
        padding: 4px 10px 4px 5px;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
    }

    #adm-account-trigger:hover,
    #adm-account-trigger[aria-expanded="true"] {
        background-color: #ecfdf5;
        border-color: #a7f3d0;
        box-shadow: 0 2px 8px rgba(4, 120, 87, 0.08);
    }

    #adm-account-chevron {
        color: #64748b;
        transition: transform 0.18s ease;
        flex-shrink: 0;
    }

    #adm-account-trigger[aria-expanded="true"] #adm-account-chevron {
        transform: rotate(180deg);
        color: #047857;
    }

    #adm-account-dropdown {
        position: absolute;
        right: 0;
        top: calc(100% + 8px);
        z-index: 50;
        width: 256px;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(10px);
        box-shadow: 0 16px 36px rgba(15, 23, 42, 0.12), 0 4px 12px rgba(4, 120, 87, 0.06);
        padding: 8px;
    }

    #adm-account-dropdown.hidden {
        display: none;
    }

    .adm-dd-header {
        display: flex;
        align-items: center;
        gap: 10px;
        border-radius: 12px;
        background: linear-gradient(135deg, #ecfdf5 0%, #f0fdfa 100%);
        border: 1px solid #d1fae5;
        padding: 10px 12px;
    }

    .adm-dd-item {
        display: flex;
        width: 100%;
        align-items: center;
        gap: 10px;
        border-radius: 10px;
        padding: 8px 10px;
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
        text-decoration: none;
        background: transparent;
        border: none;
        cursor: pointer;
        text-align: left;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .adm-dd-item:hover {
        background-color: #ecfdf5;
        color: #047857;
    }

    .adm-dd-divider {
        height: 1px;
        background-color: #e2e8f0;
        margin: 6px 4px;
    }

    .adm-dd-logout {
        color: #dc2626;
    }

    .adm-dd-logout:hover {
        background-color: #fef2f2;
        color: #b91c1c;
    }
</style>

<div id="adm-account-menu-wrap">
    <button
        type="button"
        id="adm-account-trigger"
        aria-haspopup="menu"
        aria-expanded="false"
        aria-controls="adm-account-dropdown"
    >
        @include('admin.partials.admin-avatar', [
            'admin' => $admin,
            'sizeClass' => 'h-7 w-7',
            'textClass' => 'text-[11px]',
            'ringClass' => 'ring-emerald-500/20',
        ])
        <div class="hidden text-left sm:block">
            <p class="text-xs font-bold leading-tight text-slate-900">{{ $adminName }}</p>
            <p class="text-[10px] leading-tight text-slate-400">{{ $subtitle }}</p>
        </div>
        <svg id="adm-account-chevron" xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
        </svg>
    </button>

    <div id="adm-account-dropdown" class="hidden" role="menu" aria-labelledby="adm-account-trigger">
        <div class="adm-dd-header">
            @include('admin.partials.admin-avatar', [
                'admin' => $admin,
                'sizeClass' => 'h-10 w-10',
                'textClass' => 'text-xs',
                'ringClass' => 'ring-white',
            ])
            <div class="min-w-0 flex-1">
                <p class="truncate text-xs font-extrabold text-slate-900">{{ $adminName }}</p>
                <p class="truncate text-[11px] text-slate-500">{{ $adminEmail }}</p>
                <span class="mt-1 inline-block rounded-full bg-[#047857]/10 px-2 py-0.5 text-[9.5px] font-bold uppercase tracking-wider text-[#047857]">Administrator</span>
            </div>
        </div>

        <div class="adm-dd-divider" role="separator"></div>

        <a href="{{ route('admin.dashboard') }}" class="adm-dd-item" role="menuitem">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
            </svg>
            <span>Dashboard</span>
        </a>

        <button type="button" class="adm-dd-item" data-open-photo-modal role="menuitem">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>
            </svg>
            <span>Ubah Foto Profil</span>
        </button>

        <div class="adm-dd-divider" role="separator"></div>

        <button type="button" id="adm-dd-logout-btn" class="adm-dd-item adm-dd-logout" role="menuitem">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            </svg>
            <span>Keluar dari Admin</span>
        </button>
    </div>
</div>

<script>
(function () {
    'use strict';
    const wrap = document.getElementById('adm-account-menu-wrap');
    const trigger = document.getElementById('adm-account-trigger');
    const dropdown = document.getElementById('adm-account-dropdown');
    const logoutBtn = document.getElementById('adm-dd-logout-btn');

    if (!wrap || !trigger || !dropdown) { return; }

    function setOpen(open) {
        dropdown.classList.toggle('hidden', !open);
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    trigger.addEventListener('click', function (e) {
        e.stopPropagation();
        setOpen(dropdown.classList.contains('hidden'));
    });

    dropdown.querySelectorAll('[role="menuitem"]').forEach(function (item) {
        item.addEventListener('click', function () {
            setOpen(false);
        });
    });

    logoutBtn?.addEventListener('click', function () {
        if (typeof window.admOpenLogoutModal === 'function') {
            window.admOpenLogoutModal();
            return;
        }
        const logoutModal = document.getElementById('logout-modal');
        if (logoutModal) {
            logoutModal.classList.remove('hidden');
            logoutModal.classList.add('flex');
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
}());
</script>
