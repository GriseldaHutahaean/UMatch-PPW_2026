@extends('layouts.auth')

@section('title', trim($__env->yieldContent('page-title', 'Customer | UMatch')))

@section('content')
<div class="min-h-screen bg-[#f6f9fb] text-slate-800">
    <header class="sticky top-0 z-30 border-b border-slate-100 bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-[70px] max-w-[1600px] items-center gap-3 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('customer.dashboard') }}" class="flex shrink-0 items-center gap-2.5"><x-logo size="32"/><span class="text-lg font-extrabold tracking-tight text-slate-900">UMatch</span><span class="hidden rounded-full bg-teal-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-[#087d83] sm:inline-flex">Customer</span></a>
            <form action="{{ route('customer.products.index') }}" method="GET" class="relative ml-2 hidden max-w-xl flex-1 md:block">
                <x-icon name="search" size="17" class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"/><input name="q" type="search" value="{{ request('q') }}" placeholder="Cari produk UMKM..." class="h-11 w-full rounded-full border border-slate-200 bg-[#f8fafc] pl-11 pr-4 text-sm outline-none transition focus:border-[#0aa995] focus:ring-4 focus:ring-teal-100">
            </form>
            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <a href="{{ route('customer.notifications.index') }}" class="relative flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50" aria-label="Notifikasi"><x-icon name="bell" size="18"/>@if ($unreadNotifications > 0)<span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-[#f9b21b]"></span>@endif</a>
                <a href="{{ route('customer.cart.index') }}" class="relative flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50" aria-label="Keranjang"><x-icon name="shopping-bag" size="18"/>@if (isset($cartCount) && $cartCount > 0)<span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-[#f9b21b] px-1 text-[10px] font-bold text-slate-900">{{ $cartCount }}</span>@endif</a>
                <x-profile-menu :active-roles="$activeRoles ?? null" role="customer" profile-route="customer.profile.edit" />
                {{--
                <details class="relative">
                    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-full border border-slate-200 py-1 pl-1 pr-3 transition hover:bg-slate-50">
                        <span class="flex h-8 w-8 items-center justify-center overflow-hidden rounded-full bg-teal-100 text-sm font-bold text-[#087d83]">@if ($user->foto_profil)<img src="{{ asset('storage/'.$user->foto_profil) }}" alt="Foto profil {{ $user->nama }}" class="h-full w-full object-cover">@else{{ mb_substr($user->nama, 0, 1) }}@endif</span>
                        <span class="hidden max-w-32 truncate text-xs font-bold sm:block">{{ $user->nama }}</span><x-icon name="chevron-down" size="14" class="text-slate-500"/>
                    </summary>
                    <div class="absolute right-0 top-12 z-40 w-64 rounded-2xl border border-slate-100 bg-white p-2 shadow-xl">
                        <div class="rounded-xl bg-slate-50 px-3 py-3"><p class="truncate text-sm font-bold">{{ $user->nama }}</p><p class="truncate text-xs text-slate-500">{{ $user->email }}</p></div>
                        <a href="{{ route('customer.profile.edit') }}" class="mt-1 block rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-teal-50 hover:text-[#087d83]">Profil saya</a>
                        <p class="px-3 pb-1 pt-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Ganti role</p>
                        @foreach ($activeRoles as $activeRole)
                            @if ($activeRole->nama_role !== 'customer' && isset(config('umatch.roles')[$activeRole->nama_role]))
                                <form action="{{ route('roles.select') }}" method="POST">@csrf<input type="hidden" name="role" value="{{ $activeRole->nama_role }}"><button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-sm text-slate-600 hover:bg-slate-50">{{ config('umatch.roles.'.$activeRole->nama_role.'.label') }}</button></form>
                            @endif
                        @endforeach
                        <form action="{{ route('logout') }}" method="POST" class="mt-1 border-t border-slate-100 pt-1">@csrf<button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-sm text-slate-500 hover:bg-slate-50">Keluar</button></form>
                    </div>
                </details>--}}
            </div>
        </div>
        <div class="mx-auto max-w-[1600px] px-4 pb-2 md:hidden">
            <form action="{{ route('customer.products.index') }}" method="GET" class="relative">
                <x-icon name="search" size="16" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"/><input name="q" type="search" value="{{ request('q') }}" placeholder="Cari produk UMKM..." class="h-10 w-full rounded-full border border-slate-200 bg-[#f8fafc] pl-10 pr-4 text-sm outline-none focus:border-[#0aa995]">
            </form>
        </div>
    </header>

    <div class="mx-auto flex max-w-[1600px]">
        <aside class="sticky top-[70px] hidden h-[calc(100vh-70px)] w-60 shrink-0 flex-col border-r border-slate-100 bg-white px-4 py-6 lg:flex">
            <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[.18em] text-slate-400">Menu customer</p>
            <nav class="flex flex-col gap-1 text-sm">
                @foreach ([['Beranda','layout-grid','customer.dashboard'],['Jelajahi','search','customer.products.index'],['Favorit','heart','customer.favorites.index'],['Keranjang','shopping-bag','customer.cart.index'],['Pesanan','clipboard','customer.orders.index'],['Pesan','message-circle','chat.index'],['Profil','user','customer.profile.edit']] as [$label,$icon,$routeName])
                    <a href="{{ route($routeName) }}" @class(['flex items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition', 'bg-emerald-700 text-white shadow-sm' => request()->routeIs($routeName), 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' => !request()->routeIs($routeName)])><x-icon :name="$icon" size="18"/><span>{{ $label }}</span>@if ($label === 'Keranjang' && isset($cartCount) && $cartCount > 0)<span class="ml-auto rounded-full bg-[#f9b21b] px-2 py-0.5 text-[10px] font-bold text-slate-900">{{ $cartCount }}</span>@endif</a>
                @endforeach
            </nav>
            <div class="mt-auto rounded-2xl bg-gradient-to-br from-[#0d4d96] to-[#0aa995] p-4 text-white"><p class="text-xs font-bold">Belanja lokal,</p><p class="mt-1 text-xs leading-5 text-white/80">dukung UMKM bertumbuh bersama.</p></div>
        </aside>

        <main class="min-w-0 flex-1 px-4 py-6 pb-24 sm:px-6 lg:px-9 lg:py-8">
            @if (session('status'))<div class="mb-5 rounded-xl border border-teal-100 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800">{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="mb-5 rounded-xl border border-rose-100 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>@endif
            @yield('customer-content')
        </main>
    </div>
    <nav class="fixed inset-x-0 bottom-0 z-30 flex justify-around border-t border-slate-100 bg-white px-2 py-2 lg:hidden">
        @foreach ([['Home','layout-grid','customer.dashboard'],['Jelajahi','search','customer.products.index'],['Favorit','heart','customer.favorites.index'],['Keranjang','shopping-bag','customer.cart.index'],['Pesanan','clipboard','customer.orders.index']] as [$label,$icon,$routeName])
            <a href="{{ route($routeName) }}" class="flex min-w-14 flex-col items-center gap-1 px-1 py-1 text-[10px] font-semibold {{ request()->routeIs($routeName) ? 'text-[#087d83]' : 'text-slate-400' }}"><x-icon :name="$icon" size="18"/><span>{{ $label }}</span></a>
        @endforeach
    </nav>
</div>
@endsection
