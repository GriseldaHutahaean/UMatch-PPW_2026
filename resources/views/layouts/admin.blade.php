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
        :root {
            --adm-primary: #0d9488;
            --adm-primary-dark: #0f766e;
            --adm-sidebar: #0b2027;
            --adm-bg: #f5f7fa;
            --adm-surface: #ffffff;
            --adm-text: #0f172a;
            --adm-muted: #64748b;
            --adm-border: #e2e8f0;
        }

        body#adm-console-body,
        body#adm-console-body > .min-h-screen {
            background-color: var(--adm-bg) !important;
            background-image: none !important;
            color: var(--adm-text) !important;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        body#adm-console-body aside.adm-sidebar {
            background-color: #0b2427 !important;
            background-image: linear-gradient(180deg, #0b2427 0%, #091d20 100%) !important;
            border-right: 1px solid rgba(255, 255, 255, 0.08) !important;
            border-top: 0 !important;
            top: 0 !important;
            bottom: 0 !important;
            color: #ffffff !important;
            box-shadow: 4px 0 24px rgba(11, 36, 39, 0.12);
        }

        body#adm-console-body .adm-nav-link {
            cursor: pointer;
            transition: background-color 180ms ease, color 180ms ease, box-shadow 180ms ease;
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
            box-shadow: 0 4px 12px rgba(0, 158, 145, 0.28);
        }

        body#adm-console-body .adm-nav-badge {
            background-color: #009e91 !important;
            color: #ffffff !important;
        }

        body#adm-console-body .adm-nav-badge-muted {
            background-color: rgba(255, 255, 255, 0.14) !important;
            color: #cbd5e1 !important;
        }

        /* Unified SaaS Presentation Tokens (Same UMatch Colors) */
        body#adm-console-body button:not(:disabled),
        body#adm-console-body a[href],
        body#adm-console-body select:not(:disabled),
        body#adm-console-body [role="button"]:not([aria-disabled="true"]),
        body#adm-console-body .adm-interactive {
            cursor: pointer;
        }
        body#adm-console-body button:disabled,
        body#adm-console-body select:disabled,
        body#adm-console-body [aria-disabled="true"] {
            cursor: not-allowed;
        }
        body#adm-console-body button:focus-visible,
        body#adm-console-body a:focus-visible,
        body#adm-console-body input:focus-visible,
        body#adm-console-body select:focus-visible,
        body#adm-console-body textarea:focus-visible {
            outline: 2px solid #009e91;
            outline-offset: 2px;
        }

        .adm-card {
            background-color: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 1rem;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            transition: border-color 180ms ease, box-shadow 180ms ease, transform 180ms ease;
        }
        .adm-card-hover:hover {
            border-color: #cbd5e1;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
        }
        .adm-table-wrap {
            background-color: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 1rem;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        .adm-table thead th {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        .adm-table tbody tr {
            transition: background-color 150ms ease;
        }
        .adm-table tbody tr:hover {
            background-color: rgba(248, 250, 252, 0.85);
        }
        .adm-skeleton {
            background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
            background-size: 200% 100%;
            animation: adm-shimmer 1.4s infinite;
        }
        @keyframes adm-shimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        /* Collapsible Desktop Sidebar */
        @media (min-width: 1024px) {
            body#adm-console-body.adm-sidebar-collapsed aside#adm-sidebar {
                width: 76px;
            }
            body#adm-console-body.adm-sidebar-collapsed .adm-main-shell {
                margin-left: 76px;
            }
            body#adm-console-body.adm-sidebar-collapsed .adm-sidebar-hide {
                display: none !important;
            }
            body#adm-console-body.adm-sidebar-collapsed .adm-nav-link {
                justify-content: center;
                padding-left: 0.75rem;
                padding-right: 0.75rem;
            }
            body#adm-console-body.adm-sidebar-collapsed #adm-sidebar-collapse svg {
                transform: rotate(180deg);
            }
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
    <aside id="adm-sidebar" class="adm-sidebar fixed inset-y-0 left-0 z-40 flex w-[220px] -translate-x-full flex-col transition-[transform,width] duration-200 lg:translate-x-0">

        {{-- Logo --}}
        <div class="flex items-center justify-between border-b border-white/10 px-4 py-4">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white shadow-sm">
                    <x-logo size="22" />
                </span>
                <div class="adm-sidebar-hide min-w-0">
                    <span class="block truncate text-sm font-extrabold leading-tight tracking-tight text-white">UMatch</span>
                    <span class="block truncate text-[10px] font-semibold uppercase tracking-widest text-[#7ee8e2]">Admin Console</span>
                </div>
            </a>
            <button type="button" id="adm-sidebar-collapse" class="hidden h-7 w-7 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white/10 hover:text-white lg:inline-flex" title="Ciutkan / Perluas sidebar" aria-label="Toggle sidebar">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="transition-transform duration-200"><path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
            </button>
            <button type="button" id="adm-mobile-close" class="rounded-lg p-1 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-[12.5px] font-semibold">
            <p class="adm-sidebar-hide px-3 pb-1.5 pt-2 text-[9.5px] font-bold uppercase tracking-widest text-slate-400/90">Workspace</p>
            <a href="{{ route('admin.dashboard') }}" title="Dashboard" class="adm-nav-link {{ $activeMenu === 'dashboard' ? 'adm-nav-active text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }} flex items-center gap-3 rounded-xl px-3.5 py-2.5">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" class="shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1" /><rect x="14" y="3" width="7" height="7" rx="1" /><rect x="3" y="14" width="7" height="7" rx="1" /><rect x="14" y="14" width="7" height="7" rx="1" /></svg>
                <span class="adm-sidebar-hide truncate">Dashboard</span>
            </a>


            <p class="adm-sidebar-hide px-3 pb-1.5 pt-5 text-[9.5px] font-bold uppercase tracking-widest text-slate-400/90">Verifikasi</p>
            @foreach ([
                ['key' => 'umkm',       'label' => 'Verifikasi UMKM',    'icon' => 'store', 'route' => route('admin.umkm-verification'), 'badge_key' => 'pending_umkm_kyb', 'count' => $sidebarCounts['pending_umkm_kyb'] ?? 0],
                ['key' => 'users',      'label' => 'Manajemen Pengguna', 'icon' => 'user',  'route' => route('admin.users'),             'badge_key' => null, 'count' => 0],
                ['key' => 'categories', 'label' => 'Manajemen Kategori', 'icon' => 'tag',   'route' => route('admin.categories'),        'badge_key' => null, 'count' => 0],
            ] as $item)
                @php($isActive = $activeMenu === $item['key'])
                @if ($item['route'] !== null)
                    <a href="{{ $item['route'] }}" title="{{ $item['label'] }}" class="adm-nav-link {{ $isActive ? 'adm-nav-active text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }} flex w-full items-center justify-between gap-3 rounded-xl px-3.5 py-2.5">
                @else
                    <button type="button" title="{{ $item['label'] }}" class="adm-nav-link flex w-full items-center justify-between gap-3 rounded-xl px-3.5 py-2.5 text-slate-300 hover:bg-white/10 hover:text-white">
                @endif
                    <span class="flex items-center gap-3 min-w-0">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" class="shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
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
                        <span class="adm-sidebar-hide truncate">{{ $item['label'] }}</span>
                    </span>
                    @if ($item['badge_key'] !== null)
                        <span
                            data-sidebar-badge="{{ $item['badge_key'] }}"
                            class="adm-sidebar-hide {{ $isActive ? 'adm-nav-badge-muted' : 'adm-nav-badge' }} rounded-full px-2 py-0.5 text-[10px] font-bold {{ $item['count'] > 0 ? '' : 'hidden' }}"
                        >{{ number_format($item['count'], 0, ',', '.') }}</span>
                    @endif
                @if ($item['route'] !== null)
                    </a>
                @else
                    </button>
                @endif
            @endforeach

            <p class="adm-sidebar-hide px-3 pb-1.5 pt-5 text-[9.5px] font-bold uppercase tracking-widest text-slate-400/90">Platform</p>
            @foreach ([
                ['key' => 'moderation', 'label' => 'Moderasi Konten',       'icon' => 'shield',    'route' => route('admin.content-moderation'), 'badge_key' => 'pending_content_moderation', 'count' => $sidebarCounts['pending_content_moderation'] ?? 0],
                ['key' => 'tx',         'label' => 'Transaksi & Investasi', 'icon' => 'wallet',    'route' => route('admin.transactions'),       'badge_key' => null, 'count' => 0],
                ['key' => 'promo',      'label' => 'Promosi',               'icon' => 'sparkles',  'route' => route('admin.promotions'),         'badge_key' => null, 'count' => 0],
                ['key' => 'announce',   'label' => 'Pengumuman',            'icon' => 'megaphone', 'route' => route('admin.announcements'),      'badge_key' => null, 'count' => 0],
                ['key' => 'report',     'label' => 'Laporan Platform',      'icon' => 'chart',     'route' => route('admin.reports'),            'badge_key' => null, 'count' => 0],
            ] as $item)
                @php($isActive = $activeMenu === $item['key'])
                <a href="{{ $item['route'] }}" title="{{ $item['label'] }}" class="adm-nav-link {{ $isActive ? 'adm-nav-active text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }} flex w-full items-center justify-between gap-3 rounded-xl px-3.5 py-2.5">
                    <span class="flex items-center gap-3 min-w-0">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" class="shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            @if ($item['icon'] === 'shield')
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            @elseif ($item['icon'] === 'wallet')
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                            @elseif ($item['icon'] === 'sparkles')
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"/>
                            @elseif ($item['icon'] === 'megaphone')
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                            @else
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            @endif
                        </svg>
                        <span class="adm-sidebar-hide truncate">{{ $item['label'] }}</span>
                    </span>
                    @if ($item['badge_key'] !== null)
                        <span
                            data-sidebar-badge="{{ $item['badge_key'] }}"
                            class="adm-sidebar-hide {{ $isActive ? 'adm-nav-badge-muted' : 'adm-nav-badge' }} rounded-full px-2 py-0.5 text-[10px] font-bold {{ $item['count'] > 0 ? '' : 'hidden' }}"
                        >{{ number_format($item['count'], 0, ',', '.') }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        {{-- Admin identity --}}
        <div class="mt-auto border-t border-white/10 p-3">
            <div class="flex items-center gap-3 rounded-xl border border-white/10 bg-white/5 px-3 py-2.5">
                @include('admin.partials.admin-avatar', [
                    'admin' => $admin,
                    'sizeClass' => 'h-9 w-9',
                    'textClass' => 'text-xs',
                    'ringClass' => 'ring-white/15',
                ])
                <div class="adm-sidebar-hide min-w-0 flex-1">
                    <p class="truncate text-sm font-bold leading-tight text-white">{{ $adminName }}</p>
                    <p class="mt-0.5 truncate text-[10px] font-medium leading-tight text-slate-300">Super Administrator</p>
                </div>
            </div>
        </div>
    </aside>

    {{-- ===== Main content ===== --}}
    <div class="adm-main-shell flex min-h-screen flex-1 flex-col transition-[margin] duration-200 lg:ml-[220px]">

        {{-- Top bar --}}
        <header class="adm-topbar sticky top-0 z-20 flex h-16 items-center justify-between border-b px-4 shadow-[0_1px_4px_rgba(15,23,42,0.03)] sm:px-6">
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

                @include('admin.partials.notification-center', ['admin' => $admin])

                @include('admin.partials.admin-account-dropdown', ['admin' => $admin, 'subtitle' => 'Administrator'])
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

    // Desktop collapsible sidebar
    const collapseBtn = document.getElementById('adm-sidebar-collapse');
    if (localStorage.getItem('umatch_adm_sidebar_collapsed') === '1') {
        document.body.classList.add('adm-sidebar-collapsed');
    }
    collapseBtn?.addEventListener('click', function () {
        const collapsed = document.body.classList.toggle('adm-sidebar-collapsed');
        localStorage.setItem('umatch_adm_sidebar_collapsed', collapsed ? '1' : '0');
    });

    // Logout modal
    const modal = document.getElementById('logout-modal');
    const triggerBtn = document.getElementById('logout-trigger');
    const cancelBtn = document.getElementById('logout-cancel');

    function openModal() {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    window.admOpenLogoutModal = openModal;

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
@include('admin.partials.profile-photo-modal', ['admin' => $admin])
@stack('scripts')
</body>
</html>
