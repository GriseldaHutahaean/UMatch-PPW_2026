@props([
    'role' => auth()->user()?->getPrimaryRole() ?? 'customer',
    'profileRoute' => null,
    'activeRoles' => null,
])

@php
    $profileUser = auth()->user();
    $roleConfig = config('umatch.roles.'.$role, ['label' => ucfirst($role)]);
    $availableRoles = $activeRoles ?? $profileUser?->roles->whereIn('nama_role', array_keys(config('umatch.roles', []))) ?? collect();
@endphp

<details class="relative">
    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-full border border-slate-200 bg-white py-1 pl-1 pr-2 transition hover:border-emerald-200 hover:bg-emerald-50/60 sm:pr-3">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-emerald-700 text-sm font-extrabold text-white">
            @if ($role === 'umkm' && $profileUser?->umkmProfile)
                <x-store-logo :store="$profileUser->umkmProfile" class="size-full"/>
            @elseif ($role === 'investor')
                <span class="relative grid size-full place-items-center">{{ mb_strtoupper(mb_substr($profileUser?->nama ?? 'U', 0, 1)) }}@if ($investorPhoto = $profileUser?->investorPhotoUrl())<img src="{{ $investorPhoto }}" alt="Foto profil {{ $profileUser->nama }}" class="absolute inset-0 size-full object-cover" referrerpolicy="no-referrer" onerror="this.hidden=true">@endif</span>
            @elseif ($profileUser?->foto_profil)
                <img src="{{ asset('storage/'.$profileUser->foto_profil) }}" alt="Foto profil {{ $profileUser->nama }}" class="h-full w-full object-cover">
            @else
                {{ mb_strtoupper(mb_substr($profileUser?->nama ?? 'U', 0, 1)) }}
            @endif
        </span>
        <span class="hidden max-w-28 truncate text-xs font-bold text-slate-800 sm:block">{{ $roleConfig['label'] }}</span>
        <x-icon name="chevron-down" size="14" class="text-slate-500" />
    </summary>
    <div class="absolute right-0 top-12 z-50 w-72 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
        <div class="flex items-center gap-3 rounded-xl bg-emerald-50 px-3 py-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-700 text-sm font-extrabold text-white">{{ mb_strtoupper(mb_substr($profileUser?->nama ?? 'U', 0, 1)) }}</span>
            <div class="min-w-0"><p class="truncate text-sm font-extrabold text-slate-900">{{ $profileUser?->nama }}</p><p class="truncate text-xs text-slate-600">{{ $profileUser?->email }}</p><p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-emerald-800">{{ $roleConfig['label'] }}</p></div>
        </div>
        @if ($profileRoute)
            <a href="{{ route($profileRoute) }}" class="mt-1 block rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-800">Profil saya</a>
        @endif
        <a href="{{ route('chat.index') }}" class="block rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-800">Pesan</a>
        <p class="px-3 pb-1 pt-2 text-[10px] font-bold uppercase tracking-wider text-slate-500">Ganti role</p>
        @foreach ($availableRoles as $availableRole)
            @if ($availableRole->nama_role !== $role)
                <form action="{{ route('roles.select') }}" method="POST">@csrf<input type="hidden" name="role" value="{{ $availableRole->nama_role }}"><button type="submit" class="w-full rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-emerald-800">{{ config('umatch.roles.'.$availableRole->nama_role.'.label') }}</button></form>
            @endif
        @endforeach
        <form action="{{ route('logout') }}" method="POST" class="mt-1 border-t border-slate-200 pt-1">@csrf<button type="submit" class="w-full rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-red-600 transition hover:bg-red-50">Keluar</button></form>
    </div>
</details>
