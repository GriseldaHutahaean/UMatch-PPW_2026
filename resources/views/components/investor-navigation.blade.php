@props(['unreadMessages' => 0])
<nav class="space-y-1.5 p-4" aria-label="Navigasi utama">
    @php($items = [
        ['Dashboard', 'layout-grid', 'investor.dashboard'],
        ['Jelajahi', 'search', 'investor.explore'],
        ['Portofolio', 'briefcase', 'investor.portfolio'],
        ['Tawaran', 'file-text', 'investor.offers'],
<<<<<<< Updated upstream
        ['Pesan', 'message-circle', 'chat.index'],
=======
        ['Pesan', 'message-circle', 'investor.messages'],
>>>>>>> Stashed changes
        ['Notifikasi', 'bell', 'investor.notifications'],
        ['Profil', 'user', 'investor.profile'],
        ['KYC', 'shield', 'investor.kyc'],
        ['Bantuan', 'help-circle', 'investor.help'],
    ])
    @foreach ($items as [$label, $icon, $route])
        @if ($route)
<<<<<<< Updated upstream
            <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs($route) ? 'bg-emerald-700 text-white shadow-sm' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}"><x-icon name="{{ $icon }}" size="18" />{{ $label }}</a>
=======
            <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs($route) ? 'bg-[#1E4E8C] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50' }}"><x-icon name="{{ $icon }}" size="18" />{{ $label }}@if ($route === 'investor.messages' && $unreadMessages > 0)<span class="ml-auto flex h-5 min-w-5 items-center justify-center rounded-full bg-[#FF7043] px-1.5 text-[10px] font-bold text-white" aria-label="{{ $unreadMessages }} pesan belum dibaca">{{ $unreadMessages }}</span>@endif</a>
>>>>>>> Stashed changes
        @else
            <button type="button" data-toast="{{ $label }} akan segera tersedia" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-slate-600 transition hover:bg-slate-50"><x-icon name="{{ $icon }}" size="18" />{{ $label }}</button>
        @endif
    @endforeach
</nav>
