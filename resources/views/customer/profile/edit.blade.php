@extends('layouts.customer')

@section('page-title', 'Profil Saya | UMatch')

@section('customer-content')
<div><p class="text-xs font-bold uppercase tracking-[.16em] text-[#087d83]">Akun customer</p><h1 class="mt-1 text-2xl font-extrabold tracking-tight">Profil saya</h1><p class="mt-2 text-sm text-slate-500">Perbarui informasi akun dan alamat pengiriman.</p></div>
<div class="mt-5 grid items-start gap-5 xl:grid-cols-[280px_minmax(0,1fr)]">
    <aside class="rounded-2xl border border-slate-100 bg-white p-5 text-center shadow-sm"><span class="mx-auto flex h-20 w-20 items-center justify-center overflow-hidden rounded-full bg-teal-100 text-2xl font-extrabold text-[#087d83]">@if ($user->foto_profil)<img src="{{ asset('storage/'.$user->foto_profil) }}" alt="Foto profil {{ $user->nama }}" class="h-full w-full object-cover">@else{{ mb_substr($user->nama, 0, 1) }}@endif</span><h2 class="mt-3 truncate font-extrabold">{{ $user->nama }}</h2><p class="mt-1 truncate text-sm text-slate-500">{{ $user->email }}</p><p class="mt-3 text-xs text-slate-400">Foto profil akun UMatch</p></aside>
    <form action="{{ route('customer.profile.update') }}" method="POST" class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6">@csrf @method('PUT')
        <h2 class="text-lg font-extrabold">Informasi pribadi</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block"><span class="text-xs font-semibold text-slate-600">Nama lengkap</span><input type="text" name="nama" value="{{ old('nama', $user->nama) }}" required maxlength="255" class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none focus:border-[#0aa995] focus:ring-4 focus:ring-teal-50"></label>
            <label class="block"><span class="text-xs font-semibold text-slate-600">Email</span><input type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none focus:border-[#0aa995] focus:ring-4 focus:ring-teal-50"></label>
            <label class="block"><span class="text-xs font-semibold text-slate-600">Nomor telepon</span><input type="tel" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" maxlength="20" class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none focus:border-[#0aa995] focus:ring-4 focus:ring-teal-50"></label>
            <label class="block"><span class="text-xs font-semibold text-slate-600">Kota</span><input type="text" name="kota" value="{{ old('kota', $profile?->kota) }}" maxlength="255" class="mt-1.5 h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none focus:border-[#0aa995] focus:ring-4 focus:ring-teal-50"></label>
            <label class="block sm:col-span-2"><span class="text-xs font-semibold text-slate-600">Alamat</span><textarea name="alamat" rows="4" maxlength="2000" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#0aa995] focus:ring-4 focus:ring-teal-50">{{ old('alamat', $profile?->alamat) }}</textarea></label>
        </div>
        <div class="mt-5 flex justify-end"><button type="submit" class="rounded-xl bg-[#087d83] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#06696f]">Simpan perubahan</button></div>
    </form>
</div>
@endsection
