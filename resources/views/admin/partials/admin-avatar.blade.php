@props([
    'admin',
    'sizeClass' => 'h-9 w-9',
    'textClass' => 'text-sm',
    'ringClass' => 'ring-white/15',
])

@php
    $photoUrl = $admin->getAdminProfilePhotoUrl();
    $initials = $admin->getAdminInitials();
    $displayName = $admin->getAdminDisplayName();
@endphp

<span
    data-admin-avatar-root
    class="relative inline-flex {{ $sizeClass }} shrink-0 items-center justify-center overflow-hidden rounded-full {{ $textClass }} font-bold uppercase text-white ring-1 {{ $ringClass }}"
>
    <img
        src="{{ $photoUrl ?? '' }}"
        alt="Foto profil {{ $displayName }}"
        data-admin-avatar-img
        class="{{ $photoUrl ? '' : 'hidden' }} h-full w-full rounded-full object-cover"
        onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden');"
    >
    <span
        data-admin-avatar-fallback
        class="{{ $photoUrl ? 'hidden' : '' }} flex h-full w-full items-center justify-center rounded-full bg-gradient-to-br from-[#009e91] to-[#065f46] text-white"
    >{{ $initials }}</span>
</span>
