<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Console') — UMatch Admin Console</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body#adm-console-body {
            background-color: #f4f7f9 !important;
            background-image: none !important;
            color: #0f172a !important;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
        }

        body#adm-console-body aside.adm-sidebar {
            background-color: #0b2427 !important;
            background-image: none !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
            color: #ffffff !important;
        }

        body#adm-console-body header.adm-topbar {
            background-color: #ffffff !important;
            border-color: #e2e8f0 !important;
            -webkit-backdrop-filter: none !important;
            backdrop-filter: none !important;
        }

        body#adm-console-body .adm-nav-active {
            background-color: #009e91 !important;
            color: #ffffff !important;
        }

        body#adm-console-body .adm-nav-badge {
            background-color: #009e91 !important;
            color: #ffffff !important;
        }

        body#adm-console-body .adm-nav-badge-muted {
            background-color: rgba(255, 255, 255, 0.14) !important;
            color: #cbd5e1 !important;
        }
    </style>
    @stack('head')
</head>
<body id="adm-console-body" class="min-h-screen">

@php
    $adminName = $admin->getAdminDisplayName();
    $adminInitials = $admin->getAdminInitials();
    $activeMenu = $activeMenu ?? '';
@endphp

<div class="flex min-h-screen">

    {{-- Mobile sidebar backdrop --}}
    <div id="adm-mobile-backdrop" class="fixed inset-0 z-30 hidden bg-slate-900/40 lg:hidden"></div>

    {{-- ===== Sidebar ===== --}}
    <aside id="adm-sidebar" class="adm-sidebar fixed inset-y-0 left-0 z-40 flex w-[220px] -translate-x-full flex-col transition-transform duration-200 lg:translate-x-0">

        {{-- Logo --}}
        <div class="flex items-center justify-between border-b border-white/10 px-5 py-5">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                <span class="flex h-8 w-8 items-center justify-center rounded-md bg-white">
                    <x-logo size="22" />
                </span>
                <div>
                    <span class="block text-sm font-extrabold leading-tight tracking-tight text-white">UMatch</span>
                    <span class="block text-[10px] font-semibold uppercase tracking-widest text-[#7ee8e2]">Admin Console</span>
                </div>
            </a>
            <button type="button" id="adm-mobile-close" class="rounded-lg p-1 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5 text-xs font-semibold">
            <p class="px-3 pb-1 pt-3 text-[9px] font-bold uppercase tracking-widest text-slate-400">Workspace</p>
            <a href="{{ route('admin.dashboard') }}" class="{{ $activeMenu === 'dashboard' ? 'adm-nav-active text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }} flex items-center gap-3 rounded-lg px-3 py-2.5 transition">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1" /><rect x="14" y="3" width="7" height="7" rx="1" /><rect x="3" y="14" width="7" height="7" rx="1" /><rect x="14" y="14" width="7" height="7" rx="1" /></svg>
                Dashboard
            </a>

            <p class="px-3 pb-1 pt-4 text-[9px] font-bold uppercase tracking-widest text-slate-400">Verifikasi</p>

            @foreach ([
                ['key' => 'umkm',       'label' => 'Verifikasi UMKM',    'icon' => 'store', 'route' => route('admin.umkm-verification'), 'badge_key' => 'pending_umkm_kyb',     'count' => $sidebarCounts['pending_umkm_kyb'] ?? 0],
                ['key' => 'investor',   'label' => 'KYC Investor',       'icon' => 'users', 'route' => route('admin.investor-kyc'),      'badge_key' => 'pending_investor_kyc', 'count' => $sidebarCounts['pending_investor_kyc'] ?? 0],
                ['key' => 'users',      'label' => 'Manajemen Pengguna', 'icon' => 'user',  'route' => route('admin.users'),             'badge_key' => null, 'count' => 0],
                ['key' => 'categories', 'label' => 'Manajemen Kategori', 'icon' => 'tag',   'route' => route('admin.categories'),        'badge_key' => null, 'count' => 0],
            ] as $item)
                @php($isActive = $activeMenu === $item['key'])
                @if ($item['route'] !== null)
                    <a href="{{ $item['route'] }}" class="{{ $isActive ? 'adm-nav-active text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }} flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2.5 transition">
                @else
                    <button type="button" class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-slate-300 transition hover:bg-white/10 hover:text-white">
                @endif
                    <span class="flex items-center gap-3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            @if ($item['icon'] === 'store')
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                            @elseif ($item['icon'] === 'users')
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            @elseif ($item['icon'] === 'tag')
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"/>
                            @else
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            @endif
                        </svg>
                        {{ $item['label'] }}
                    </span>
                    @if ($item['badge_key'] !== null)
                        <span
                            data-sidebar-badge="{{ $item['badge_key'] }}"
                            class="{{ $isActive ? 'adm-nav-badge-muted' : 'adm-nav-badge' }} rounded-full px-2 py-0.5 text-[10px] font-bold {{ $item['count'] > 0 ? '' : 'hidden' }}"
                        >{{ number_format($item['count'], 0, ',', '.') }}</span>
                    @endif
                @if ($item['route'] !== null)
                    </a>
                @else
                    </button>
                @endif
            @endforeach

            <p class="px-3 pb-1 pt-4 text-[9px] font-bold uppercase tracking-widest text-slate-400">Platform</p>
            @foreach ([
                ['key' => 'moderation', 'label' => 'Moderasi Konten',       'route' => route('admin.content-moderation'), 'badge_key' => 'pending_content_moderation', 'count' => $sidebarCounts['pending_content_moderation'] ?? 0],
                ['key' => 'tx',         'label' => 'Transaksi & Investasi', 'route' => null, 'badge_key' => null, 'count' => 0],
                ['key' => 'promo',      'label' => 'Promosi',               'route' => null, 'badge_key' => null, 'count' => 0],
                ['key' => 'announce',   'label' => 'Pengumuman',            'route' => null, 'badge_key' => null, 'count' => 0],
                ['key' => 'report',     'label' => 'Laporan Platform',      'route' => null, 'badge_key' => null, 'count' => 0],
            ] as $item)
                @php($isActive = $activeMenu === $item['key'])
                @if ($item['route'] !== null)
                    <a href="{{ $item['route'] }}" class="{{ $isActive ? 'adm-nav-active text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }} flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2.5 transition">
                @else
                    <button type="button" class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-slate-300 transition hover:bg-white/10 hover:text-white">
                @endif
                    <span>{{ $item['label'] }}</span>
                    @if ($item['badge_key'] !== null)
                        <span
                            data-sidebar-badge="{{ $item['badge_key'] }}"
                            class="{{ $isActive ? 'adm-nav-badge-muted' : 'adm-nav-badge' }} rounded-full px-2 py-0.5 text-[10px] font-bold {{ $item['count'] > 0 ? '' : 'hidden' }}"
                        >{{ number_format($item['count'], 0, ',', '.') }}</span>
                    @endif
                @if ($item['route'] !== null)
                    </a>
                @else
                    </button>
                @endif
            @endforeach
        </nav>

        {{-- Admin identity --}}
        <div class="border-t border-white/10 p-4">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#009e91] text-sm font-bold uppercase text-white">
                    {{ $adminInitials }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold text-white">{{ $adminName }}</p>
                    <p class="text-[10px] font-medium text-slate-400">Super Administrator</p>
                </div>
            </div>
            <button
                type="button"
                id="logout-trigger"
                class="mt-3 flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-300 transition hover:bg-white/10 hover:text-white"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                Keluar dari Admin
            </button>
        </div>
    </aside>

    {{-- ===== Main content ===== --}}
    <div class="flex min-h-screen flex-1 flex-col lg:ml-[220px]">

        {{-- Top bar --}}
        <header class="adm-topbar sticky top-0 z-20 flex h-16 items-center justify-between border-b px-4 shadow-sm sm:px-6">
            <div class="flex items-center gap-3">
                <button type="button" id="adm-mobile-open" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Buka navigasi">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div>
                    <span class="block text-[10px] font-bold uppercase tracking-widest text-[#009e91]">@yield('page_code')</span>
                    <h1 class="text-lg font-extrabold text-slate-900 sm:text-xl">@yield('page_title')</h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div id="adm-live-pill" class="hidden items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700 sm:flex">
                    <span id="adm-live-dot" class="h-2 w-2 animate-pulse rounded-full bg-emerald-500"></span>
                    <span id="adm-live-label">Live</span>
                    <span id="adm-live-time" class="text-emerald-600/80">{{ now('Asia/Jakarta')->format('H:i:s') }}</span>
                </div>

                <button type="button" class="relative flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 text-slate-500 transition hover:bg-slate-50" aria-label="Notifikasi">
                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    <span class="absolute right-2 top-2 h-1.5 w-1.5 rounded-full bg-red-500"></span>
                </button>

                <div class="flex items-center gap-2.5 rounded-full border border-slate-200 bg-slate-50 py-1 pl-1.5 pr-3">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#009e91] text-[11px] font-bold uppercase text-white">
                        {{ $adminInitials }}
                    </span>
                    <div class="hidden sm:block">
                        <p class="text-xs font-bold leading-tight text-slate-900">{{ $adminName }}</p>
                        <p class="text-[10px] leading-tight text-slate-400">Administrator</p>
                    </div>
                </div>
            </div>
        </header>

        {{-- Page body --}}
        <main class="flex-1 p-5 sm:p-6 md:p-8">
            @yield('content')
        </main>
    </div>
</div>

{{-- ===== Logout confirmation modal ===== --}}
<div id="logout-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 px-4">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="logout-modal-title">
        <h2 id="logout-modal-title" class="text-lg font-bold text-slate-900">Keluar dari Admin?</h2>
        <p class="mt-2 text-sm text-slate-500">Sesi Anda akan diakhiri. Anda harus masuk kembali untuk mengakses panel admin.</p>
        <div class="mt-6 flex gap-3">
            <button type="button" id="logout-cancel" class="flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Batal
            </button>
            <form action="{{ route('admin.logout') }}" method="POST" class="flex-1">
                @csrf
                <button type="submit" class="w-full rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">
                    Ya, Keluar
                </button>
            </form>
        </div>
    </div>
</div>

{{-- Toast notification --}}
<div id="adm-toast" class="fixed bottom-5 right-5 z-[60] hidden max-w-sm rounded-xl bg-slate-900 px-4 py-3 text-xs font-semibold text-white shadow-xl" role="status"></div>

<script>
(function () {
    'use strict';

    // Mobile sidebar
    const sidebar = document.getElementById('adm-sidebar');
    const backdrop = document.getElementById('adm-mobile-backdrop');
    const openSidebarBtn = document.getElementById('adm-mobile-open');
    const closeSidebarBtn = document.getElementById('adm-mobile-close');

    function setSidebarOpen(open) {
        if (!sidebar || !backdrop) { return; }
        sidebar.classList.toggle('-translate-x-full', !open);
        backdrop.classList.toggle('hidden', !open);
    }

    openSidebarBtn?.addEventListener('click', () => setSidebarOpen(true));
    closeSidebarBtn?.addEventListener('click', () => setSidebarOpen(false));
    backdrop?.addEventListener('click', () => setSidebarOpen(false));

    // Logout modal
    const modal = document.getElementById('logout-modal');
    const triggerBtn = document.getElementById('logout-trigger');
    const cancelBtn = document.getElementById('logout-cancel');

    function openModal() {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    triggerBtn?.addEventListener('click', openModal);
    cancelBtn?.addEventListener('click', closeModal);
    modal?.addEventListener('click', function (event) {
        if (event.target === modal) { closeModal(); }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { closeModal(); }
    });

    // Global toast helper
    let toastTimer = null;
    window.admShowToast = function (message, isError = false) {
        const toast = document.getElementById('adm-toast');
        if (!toast) { return; }
        toast.textContent = message;
        toast.classList.toggle('bg-red-700', isError);
        toast.classList.toggle('bg-slate-900', !isError);
        toast.classList.remove('hidden');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.add('hidden'), 3500);
    };

    // Global live badge updater
    window.admUpdateSidebarBadges = function (counts) {
        if (!counts) { return; }
        document.querySelectorAll('[data-sidebar-badge]').forEach(function (el) {
            const key = el.dataset.sidebarBadge;
            if (!(key in counts)) { return; }
            const count = Number(counts[key] ?? 0);
            el.textContent = count.toLocaleString('id-ID');
            el.classList.toggle('hidden', count <= 0);
        });
    };

    // Global live status helper
    window.admSetConnectionState = function (connected, timestamp) {
        const pill = document.getElementById('adm-live-pill');
        const dot = document.getElementById('adm-live-dot');
        const label = document.getElementById('adm-live-label');
        const timeEl = document.getElementById('adm-live-time');

        if (!pill || !dot || !label) { return; }

        if (connected) {
            pill.className = 'hidden items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700 sm:flex';
            dot.className = 'h-2 w-2 animate-pulse rounded-full bg-emerald-500';
            label.textContent = 'Live';
            if (timeEl && timestamp) { timeEl.textContent = timestamp; }
        } else {
            pill.className = 'hidden items-center gap-2 rounded-full border border-rose-200 bg-rose-50 px-3 py-1 text-[11px] font-semibold text-rose-700 sm:flex';
            dot.className = 'h-2 w-2 rounded-full bg-rose-500';
            label.textContent = 'Koneksi terputus';
        }
    };
}());
</script>
@stack('scripts')
</body>
</html>
