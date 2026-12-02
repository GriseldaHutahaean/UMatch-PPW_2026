<nav class="space-y-1.5 p-4" aria-label="Navigasi utama">
    @php($items = [
        ['Dashboard', 'layout-grid', 'investor.dashboard'],
        ['Jelajahi', 'search', 'investor.explore'],
        ['Tawaran', 'file-text', 'investor.offers'],
        ['Pesan', 'message-circle', 'chat.index'],
        ['Notifikasi', 'bell', 'investor.notifications'],
        ['Profil', 'user', 'investor.profile'],
        ['KYC', 'shield', 'investor.kyc'],
        ['Bantuan', 'help-circle', 'investor.help'],
    ])
    @foreach ($items as [$label, $icon, $route])
        @if ($route)
            <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs($route) ? 'bg-emerald-700 text-white shadow-sm' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}"><x-icon name="{{ $icon }}" size="18" />{{ $label }}</a>
        @else
            <button type="button" data-toast="{{ $label }} akan segera tersedia" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-slate-600 transition hover:bg-slate-50"><x-icon name="{{ $icon }}" size="18" />{{ $label }}</button>
        @endif
    @endforeach
</nav>
