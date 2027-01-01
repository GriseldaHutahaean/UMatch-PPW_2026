<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard — UMatch Admin Console</title>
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
            --adm-success: #10b981;
            --adm-warning: #f59e0b;
            --adm-danger: #ef4444;
        }

        body#adm-dash-body,
        body#adm-dash-body > .min-h-screen {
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

        body#adm-dash-body aside.adm-sidebar {
            background-color: var(--adm-sidebar) !important;
            background-image: linear-gradient(180deg, #0b2027 0%, #07171c 100%) !important;
            border-right: 1px solid rgba(255, 255, 255, 0.08) !important;
            border-top: 0 !important;
            top: 0 !important;
            bottom: 0 !important;
            color: #ffffff !important;
            box-shadow: 4px 0 24px rgba(11, 32, 39, 0.14);
            transition: width 200ms ease, transform 200ms ease;
        }

        body#adm-dash-body .adm-nav-link {
            cursor: pointer;
            transition: background-color 180ms ease, color 180ms ease, box-shadow 180ms ease;
        }

        body#adm-dash-body .adm-nav-active {
            background-color: var(--adm-primary) !important;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(13, 148, 136, 0.30);
        }

        body#adm-dash-body .adm-nav-badge {
            background-color: var(--adm-primary) !important;
            color: #ffffff !important;
        }

        @media (min-width: 1024px) {
            body#adm-dash-body.adm-sidebar-collapsed aside.adm-sidebar {
                width: 74px !important;
            }
            body#adm-dash-body.adm-sidebar-collapsed .adm-main-shell {
                margin-left: 74px !important;
            }
            body#adm-dash-body.adm-sidebar-collapsed .adm-sidebar-hide {
                display: none !important;
            }
            body#adm-dash-body.adm-sidebar-collapsed .adm-nav-link {
                justify-content: center !important;
                padding-left: 0.75rem !important;
                padding-right: 0.75rem !important;
            }
            body#adm-dash-body.adm-sidebar-collapsed .adm-collapse-icon {
                transform: rotate(180deg);
            }
        }
    </style>
</head>
<body id="adm-dash-body" class="min-h-screen">

<div class="flex min-h-screen">

    {{-- Mobile sidebar backdrop --}}
    <div id="adm-mobile-backdrop" class="fixed inset-0 z-30 hidden bg-slate-900/40 lg:hidden"></div>

    {{-- ===== Sidebar ===== --}}
    <aside id="adm-sidebar" class="adm-sidebar fixed inset-y-0 left-0 z-40 flex w-[220px] -translate-x-full flex-col transition-transform duration-200 lg:translate-x-0">

        {{-- Logo --}}
        <div class="flex items-center justify-between border-b border-white/10 px-4 py-4">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 overflow-hidden" title="UMatch Admin Console">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white shadow-xs">
                    <x-logo size="22" />
                </span>
                <div class="adm-sidebar-hide min-w-0">
                    <span class="block text-sm font-extrabold leading-tight tracking-tight text-white">UMatch</span>
                    <span class="block text-[10px] font-semibold uppercase tracking-widest text-teal-300">Admin Console</span>
                </div>
            </a>
            <button type="button" id="adm-sidebar-collapse" class="hidden cursor-pointer rounded-lg p-1.5 text-slate-400 transition hover:bg-white/10 hover:text-white lg:inline-flex" title="Ciutkan / Perluas Sidebar" aria-label="Toggle sidebar">
                <svg class="adm-collapse-icon transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </button>
            <button type="button" id="adm-mobile-close" class="cursor-pointer rounded-lg p-1 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5 text-[12.5px] font-semibold">
            <p class="adm-sidebar-hide px-3 pb-1.5 pt-1 text-[9.5px] font-bold uppercase tracking-widest text-slate-400/90">Workspace</p>
            <a href="{{ route('admin.dashboard') }}" title="Dashboard" class="adm-nav-link adm-nav-active flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-white">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" class="shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1" /><rect x="14" y="3" width="7" height="7" rx="1" /><rect x="3" y="14" width="7" height="7" rx="1" /><rect x="14" y="14" width="7" height="7" rx="1" /></svg>
                <span class="adm-sidebar-hide truncate">Dashboard</span>
            </a>


            <p class="adm-sidebar-hide px-3 pb-1.5 pt-5 text-[9.5px] font-bold uppercase tracking-widest text-slate-400/90">Verifikasi</p>
            @foreach ([
                ['label' => 'Verifikasi UMKM',   'icon' => 'store', 'route' => route('admin.umkm-verification'), 'metric' => 'pending_umkm_kyb_formatted', 'count' => $metrics['pending_umkm_kyb'], 'formatted' => $metrics['pending_umkm_kyb_formatted']],
                ['label' => 'Manajemen Pengguna','icon' => 'user',  'route' => route('admin.users'),             'metric' => null, 'count' => null, 'formatted' => null],
                ['label' => 'Manajemen Kategori','icon' => 'tag',   'route' => route('admin.categories'),        'metric' => null, 'count' => null, 'formatted' => null],
            ] as $item)
                <a href="{{ $item['route'] }}" title="{{ $item['label'] }}" class="adm-nav-link flex w-full items-center justify-between gap-3 rounded-xl px-3.5 py-2.5 text-slate-300 hover:bg-white/10 hover:text-white">
                    <span class="flex items-center gap-3 min-w-0">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" class="shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            @if ($item['icon'] === 'store')
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                            @elseif ($item['icon'] === 'tag')
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"/>
                            @else
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            @endif
                        </svg>
                        <span class="adm-sidebar-hide truncate">{{ $item['label'] }}</span>
                    </span>
                    @if ($item['metric'] !== null)
                        <span
                            data-metric="{{ $item['metric'] }}"
                            data-badge-hide-zero="1"
                            class="adm-sidebar-hide adm-nav-badge rounded-full px-2 py-0.5 text-[10px] font-bold text-white {{ $item['count'] > 0 ? '' : 'hidden' }}"
                        >{{ $item['formatted'] }}</span>
                    @endif
                </a>
            @endforeach

            <p class="adm-sidebar-hide px-3 pb-1.5 pt-5 text-[9.5px] font-bold uppercase tracking-widest text-slate-400/90">Platform</p>
            @foreach ([
                ['label' => 'Moderasi Konten',       'icon' => 'shield',   'route' => route('admin.content-moderation'), 'metric' => 'pending_content_moderation_formatted', 'count' => $metrics['pending_content_moderation'], 'formatted' => $metrics['pending_content_moderation_formatted']],
                ['label' => 'Transaksi & Investasi', 'icon' => 'wallet',   'route' => route('admin.transactions'),       'metric' => null, 'count' => null, 'formatted' => null],
                ['label' => 'Promosi',               'icon' => 'sparkles', 'route' => route('admin.promotions'),         'metric' => null, 'count' => null, 'formatted' => null],
                ['label' => 'Pengumuman',            'icon' => 'megaphone','route' => route('admin.announcements'),      'metric' => null, 'count' => null, 'formatted' => null],
                ['label' => 'Laporan Platform',      'icon' => 'chart',    'route' => route('admin.reports'),            'metric' => null, 'count' => null, 'formatted' => null],
            ] as $item)
                <a href="{{ $item['route'] }}" title="{{ $item['label'] }}" class="adm-nav-link flex w-full items-center justify-between gap-3 rounded-xl px-3.5 py-2.5 text-slate-300 hover:bg-white/10 hover:text-white">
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
                    @if ($item['metric'] !== null)
                        <span
                            data-metric="{{ $item['metric'] }}"
                            data-badge-hide-zero="1"
                            class="adm-sidebar-hide adm-nav-badge rounded-full px-2 py-0.5 text-[10px] font-bold text-white {{ $item['count'] > 0 ? '' : 'hidden' }}"
                        >{{ $item['formatted'] }}</span>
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
                    <p class="truncate text-sm font-bold leading-tight text-white">{{ $admin->getAdminDisplayName() }}</p>
                    <p class="mt-0.5 truncate text-[10px] font-medium leading-tight text-slate-300">Super Administrator</p>
                </div>
            </div>
        </div>
    </aside>

    {{-- ===== Main content ===== --}}
    <div class="adm-main-shell flex min-h-screen flex-1 flex-col transition-[margin] duration-200 lg:ml-[220px]">

        {{-- Top bar --}}
        <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200/80 bg-white/95 px-4 shadow-[0_1px_4px_rgba(15,23,42,0.03)] backdrop-blur-xs sm:px-6">
            <div class="flex items-center gap-3">
                <button type="button" id="adm-mobile-open" class="cursor-pointer rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 lg:hidden" aria-label="Buka navigasi">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div>
                    <span class="block text-[10px] font-bold uppercase tracking-widest text-[#0d9488]">ADM-02 · PUSAT KENDALI</span>
                    <h1 class="text-lg font-extrabold tracking-tight text-slate-900 sm:text-xl">Dashboard</h1>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <div id="adm-live-pill" class="hidden items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700 sm:flex">
                    <span id="adm-live-dot" class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    <span id="adm-live-label">Live</span>
                    <span id="adm-live-time" class="text-emerald-600/80 tabular-nums">{{ $metrics['updated_at'] }}</span>
                </div>

                @include('admin.partials.notification-center', ['admin' => $admin])

                @include('admin.partials.admin-account-dropdown', ['admin' => $admin, 'subtitle' => 'Admin Internal'])
            </div>
        </header>

        {{-- Page body --}}
        <main class="flex-1 p-6 md:p-8">

            {{-- Breadcrumb --}}
            <nav class="mb-4 flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
                <span>Admin Panel</span>
                <span aria-hidden="true">›</span>
                <span class="font-semibold text-slate-700">Dashboard</span>
            </nav>

            <p class="mb-6 text-sm text-slate-500">Ringkasan aktivitas dan kesehatan ekosistem UMatch secara real-time.</p>

            {{-- Welcome Section --}}
            <section class="relative mb-6 overflow-hidden rounded-2xl border border-slate-200/80 bg-white px-6 py-5 shadow-[0_1px_3px_rgba(15,23,42,0.04)]">
                <div class="pointer-events-none absolute inset-y-0 right-0 w-64 opacity-40" style="background: radial-gradient(circle at 85% 30%, rgba(13, 148, 136, 0.16), transparent 68%);"></div>
                <div class="relative flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        @include('admin.partials.admin-avatar', [
                            'admin' => $admin,
                            'sizeClass' => 'h-12 w-12',
                            'textClass' => 'text-sm',
                            'ringClass' => 'ring-2 ring-teal-500/20',
                        ])
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-extrabold tracking-tight text-slate-900">Welcome back, {{ $admin->getAdminDisplayName() }}.</h2>
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10.5px] font-bold text-emerald-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    Sistem Aktif
                                </span>
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Role: <span class="font-bold text-[#0d9488]">Administrator</span>
                                <span class="mx-1.5 text-slate-300">•</span>
                                <span class="font-medium text-slate-500">{{ '@' . $admin->username_admin }}</span>
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('admin.reports') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-bold text-slate-700 transition duration-150 hover:border-teal-300 hover:bg-teal-50 hover:text-[#0f766e]">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        Laporan Platform
                    </a>
                </div>
            </section>

            {{-- KPI Overview (Bento Row) --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {{-- Primary KPI: Total Pengguna --}}
                <div class="rounded-2xl border border-teal-200/80 bg-white p-5 shadow-[0_2px_10px_rgba(13,148,136,0.06)] transition duration-150 hover:border-teal-300 hover:shadow-[0_8px_22px_rgba(13,148,136,0.10)]">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#0f766e]">Total Pengguna</p>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-[#0d9488]">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 tabular-nums" data-metric="total_users_formatted">{{ $metrics['total_users_formatted'] }}</p>
                    <p class="mt-2 inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700" data-metric="users_growth_text">{{ $metrics['users_growth_text'] }}</p>
                </div>

                @foreach ([
                    ['label' => 'Customer', 'value_key' => 'total_customers_formatted', 'value' => $metrics['total_customers_formatted'], 'sub_key' => 'customer_share_text', 'sub' => $metrics['customer_share_text'], 'color' => 'text-emerald-700', 'bg' => 'bg-emerald-50', 'icon' => 'user'],
                    ['label' => 'UMKM',     'value_key' => 'total_umkm_formatted',      'value' => $metrics['total_umkm_formatted'],      'sub_key' => null,                  'sub' => 'Pemilik usaha terdaftar',      'color' => 'text-[#0d9488]',   'bg' => 'bg-teal-50',    'icon' => 'store'],
                    ['label' => 'Investor', 'value_key' => 'total_investor_formatted',  'value' => $metrics['total_investor_formatted'],  'sub_key' => null,                  'sub' => 'Mitra pendanaan terdaftar',    'color' => 'text-blue-600',    'bg' => 'bg-blue-50',    'icon' => 'trend'],
                ] as $kpi)
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(15,23,42,0.04)] transition duration-150 hover:border-slate-300 hover:shadow-[0_6px_18px_rgba(15,23,42,0.05)]">
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $kpi['label'] }}</p>
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $kpi['bg'] }}">
                                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="{{ $kpi['color'] }}" aria-hidden="true">
                                    @if ($kpi['icon'] === 'store')
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                                    @elseif ($kpi['icon'] === 'trend')
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                                    @else
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    @endif
                                </svg>
                            </span>
                        </div>
                        <p class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 tabular-nums" data-metric="{{ $kpi['value_key'] }}">{{ $kpi['value'] }}</p>
                        @if($kpi['sub_key'])
                            <p class="mt-2 text-xs font-semibold {{ $kpi['color'] }}" data-metric="{{ $kpi['sub_key'] }}">{{ $kpi['sub'] }}</p>
                        @else
                            <p class="mt-2 text-xs font-medium text-slate-400">{{ $kpi['sub'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Stats row: Transaksi & Investasi --}}
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <a href="{{ route('admin.transactions') }}" class="group flex items-center justify-between rounded-2xl border border-slate-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(15,23,42,0.04)] transition duration-150 hover:border-teal-300 hover:shadow-[0_6px_18px_rgba(15,23,42,0.05)]">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Pesanan</p>
                        <p class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 tabular-nums" data-metric="total_orders_formatted">{{ $metrics['total_orders_formatted'] }}</p>
                        <p class="mt-1 text-xs font-medium text-slate-400 group-hover:text-[#0d9488]">Lihat seluruh riwayat pesanan →</p>
                    </div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-50 text-[#0d9488]">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    </span>
                </a>
                <a href="{{ route('admin.transactions', ['type' => 'investment']) }}" class="group flex items-center justify-between rounded-2xl border border-slate-200/80 bg-white p-5 shadow-[0_1px_3px_rgba(15,23,42,0.04)] transition duration-150 hover:border-blue-300 hover:shadow-[0_6px_18px_rgba(15,23,42,0.05)]">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Investasi</p>
                        <p class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 tabular-nums" data-metric="total_investment_formatted">{{ $metrics['total_investment_formatted'] }}</p>
                        <p class="mt-1 text-xs font-medium text-slate-400 group-hover:text-blue-600">Pantau aktivitas investasi →</p>
                    </div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </a>
            </div>

            {{-- Bento Analytics & Action Center --}}
            <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-12">
                {{-- Left: Distribusi Peran Pengguna (Multi-Role) --}}
                <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-[0_1px_3px_rgba(15,23,42,0.04)] lg:col-span-7">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900">Distribusi Peran Pengguna</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Proporsi kepemilikan peran aktif terhadap total pengguna terdaftar (multi-role).</p>
                        </div>
                        <a href="{{ route('admin.users') }}" class="text-xs font-bold text-[#0d9488] hover:underline">Kelola pengguna →</a>
                    </div>

                    @php
                        $totalUsersBase = max(1, (int) $metrics['total_users']);
                        $roleBars = [
                            ['key' => 'total_customers', 'label' => 'Customer', 'count' => (int) $metrics['total_customers'], 'formatted' => $metrics['total_customers_formatted'], 'color' => 'bg-emerald-500'],
                            ['key' => 'total_umkm',      'label' => 'UMKM',     'count' => (int) $metrics['total_umkm'],      'formatted' => $metrics['total_umkm_formatted'],      'color' => 'bg-[#0d9488]'],
                            ['key' => 'total_investor',  'label' => 'Investor', 'count' => (int) $metrics['total_investor'],  'formatted' => $metrics['total_investor_formatted'],  'color' => 'bg-blue-600'],
                        ];
                    @endphp

                    @if ((int) $metrics['total_users'] === 0)
                        <div id="adm-role-empty" class="mt-6 rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-8 text-center">
                            <p class="text-xs font-bold text-slate-600">Belum ada pengguna terdaftar</p>
                            <p class="mt-1 text-[11px] text-slate-400">Distribusi peran akan tampil otomatis setelah pengguna mendaftar.</p>
                        </div>
                        <div id="adm-role-bars" class="mt-5 hidden space-y-4"></div>
                    @else
                        <div id="adm-role-empty" class="mt-6 hidden rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-8 text-center">
                            <p class="text-xs font-bold text-slate-600">Belum ada pengguna terdaftar</p>
                            <p class="mt-1 text-[11px] text-slate-400">Distribusi peran akan tampil otomatis setelah pengguna mendaftar.</p>
                        </div>
                        <div id="adm-role-bars" class="mt-5 space-y-4">
                            @foreach ($roleBars as $bar)
                                @php $pct = min(100, round(($bar['count'] / $totalUsersBase) * 100, 1)); @endphp
                                <div>
                                    <div class="mb-1.5 flex items-center justify-between text-xs">
                                        <span class="font-bold text-slate-700">{{ $bar['label'] }}</span>
                                        <span class="font-semibold text-slate-600 tabular-nums">
                                            <strong class="text-slate-900" data-role-count="{{ $bar['key'] }}">{{ $bar['formatted'] }}</strong>
                                            <span class="text-slate-400" data-role-pct="{{ $bar['key'] }}">({{ number_format($pct, 1, ',', '.') }}%)</span>
                                        </span>
                                    </div>
                                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                                        <div data-role-bar="{{ $bar['key'] }}" class="h-full rounded-full transition-all duration-300 {{ $bar['color'] }}" style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- Right: Action Center --}}
                <section class="flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-6 shadow-[0_1px_3px_rgba(15,23,42,0.04)] lg:col-span-5">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Action Center</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Antrean tugas yang memerlukan tinjauan administrator.</p>

                        <div class="mt-4 space-y-3">
                            @php
                                $umkmQueue = (int) $metrics['pending_umkm_kyb'];
                                $modQueue = (int) $metrics['pending_content_moderation'];
                            @endphp

                            <a href="{{ route('admin.umkm-verification') }}" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-slate-50/70 px-4 py-3 transition duration-150 hover:border-teal-300 hover:bg-teal-50/50">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-900">Verifikasi Bisnis UMKM</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500">Pengajuan profil &amp; dokumen legalitas</p>
                                </div>
                                <span
                                    data-action-badge="pending_umkm_kyb"
                                    class="shrink-0 rounded-full border px-2.5 py-1 text-xs font-extrabold tabular-nums {{ $umkmQueue > 0 ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700' }}"
                                >
                                    {{ $umkmQueue > 0 ? $metrics['pending_umkm_kyb_formatted'].' menunggu' : '0 · Bersih' }}
                                </span>
                            </a>

                            <a href="{{ route('admin.content-moderation') }}" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-slate-50/70 px-4 py-3 transition duration-150 hover:border-teal-300 hover:bg-teal-50/50">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-900">Konten Perlu Review</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500">Moderasi produk &amp; publikasi UMKM</p>
                                </div>
                                <span
                                    data-action-badge="pending_content_moderation"
                                    class="shrink-0 rounded-full border px-2.5 py-1 text-xs font-extrabold tabular-nums {{ $modQueue > 0 ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700' }}"
                                >
                                    {{ $modQueue > 0 ? $metrics['pending_content_moderation_formatted'].' menunggu' : '0 · Bersih' }}
                                </span>
                            </a>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-[11px] text-slate-400">
                        <span>Diperbarui otomatis setiap 15 detik</span>
                        <a href="{{ route('admin.transactions') }}" class="font-bold text-[#0d9488] hover:underline">Pantau transaksi →</a>
                    </div>
                </section>
            </div>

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

<script>
(function () {
    'use strict';

    // Mobile sidebar drawer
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

    if (triggerBtn) { triggerBtn.addEventListener('click', openModal); }
    if (cancelBtn)  { cancelBtn.addEventListener('click', closeModal); }

    modal.addEventListener('click', function (event) {
        if (event.target === modal) { closeModal(); }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { closeModal(); }
    });

    // Real-time dashboard metrics polling
    const metricsEndpoint = @json(route('admin.dashboard.metrics'));
    const loginUrl = @json(route('admin.login'));

    async function refreshMetrics() {
        if (document.hidden) {
            return;
        }

        try {
            const response = await fetch(metricsEndpoint, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                cache: 'no-store',
            });

            if (response.status === 401) {
                window.location.href = loginUrl;
                return;
            }

            if (!response.ok) {
                return;
            }

            const data = await response.json();
            const liveTime = document.getElementById('adm-live-time');
            if (liveTime && data.updated_at) {
                liveTime.textContent = data.updated_at;
            }

            const totalBase = Math.max(1, Number(data.total_users ?? 0));
            const roleEmpty = document.getElementById('adm-role-empty');
            const roleBars = document.getElementById('adm-role-bars');
            if (roleEmpty && roleBars) {
                const hasUsers = Number(data.total_users ?? 0) > 0;
                roleEmpty.classList.toggle('hidden', hasUsers);
                roleBars.classList.toggle('hidden', !hasUsers);
                ['total_customers', 'total_umkm', 'total_investor'].forEach(function (rk) {
                    const countVal = Number(data[rk] ?? 0);
                    const pct = Math.min(100, Math.round((countVal / totalBase) * 1000) / 10);
                    const cEl = document.querySelector('[data-role-count="' + rk + '"]');
                    const pEl = document.querySelector('[data-role-pct="' + rk + '"]');
                    const bEl = document.querySelector('[data-role-bar="' + rk + '"]');
                    if (cEl) { cEl.textContent = data[rk + '_formatted'] ?? String(countVal); }
                    if (pEl) { pEl.textContent = '(' + pct.toFixed(1).replace('.', ',') + '%)'; }
                    if (bEl) { bEl.style.width = pct + '%'; }
                });
            }

            document.querySelectorAll('[data-metric]').forEach(function (el) {
                const key = el.dataset.metric;
                if (!(key in data)) {
                    return;
                }

                el.textContent = data[key];

                if (el.dataset.badgeHideZero === '1') {
                    const numericKey = key.replace('_formatted', '');
                    const count = Number(data[numericKey] ?? 0);
                    el.classList.toggle('hidden', count <= 0);
                }
            });

            document.querySelectorAll('[data-action-badge]').forEach(function (el) {
                const key = el.dataset.actionBadge;
                const count = Number(data[key] ?? 0);
                const formatted = data[key + '_formatted'] ?? String(count);
                el.textContent = count > 0 ? (formatted + ' menunggu') : '0 · Bersih';
                el.className = count > 0
                    ? (key === 'pending_content_moderation'
                        ? 'shrink-0 rounded-full border px-2.5 py-1 text-xs font-extrabold tabular-nums border-rose-200 bg-rose-50 text-rose-700'
                        : 'shrink-0 rounded-full border px-2.5 py-1 text-xs font-extrabold tabular-nums border-amber-200 bg-amber-50 text-amber-700')
                    : 'shrink-0 rounded-full border px-2.5 py-1 text-xs font-extrabold tabular-nums border-emerald-200 bg-emerald-50 text-emerald-700';
            });
        } catch (error) {
            // Silently retry on next interval
        }
    }

setInterval(refreshMetrics, 15000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            refreshMetrics();
        }
    });
}());
</script>

@include('admin.partials.profile-photo-modal', ['admin' => $admin])

</body>
</html>
