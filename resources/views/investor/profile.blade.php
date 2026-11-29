@extends('layouts.investor')

@section('title', 'Profil Saya — UMatch')

@php
    $cardClass = 'rounded-2xl border border-[#F1F5F9] bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6';
    $inputClass = 'mt-1.5 w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none focus:border-[#1E4E8C] focus:ring-2 focus:ring-blue-100 read-only:bg-gray-50 read-only:text-gray-500';
    $kycLabel = ['verified' => 'Terverifikasi', 'pending' => 'Menunggu Verifikasi', 'rejected' => 'Ditolak'][$profile?->status_verifikasi] ?? 'Belum Diajukan';
@endphp

@section('content')
<div class="mx-auto max-w-4xl space-y-7">
    <section>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900">Profil Saya</h1>
        <p class="mt-0.5 text-sm text-gray-400">Kelola data akun UMatch kamu</p>
    </section>

    <form method="POST" action="{{ route('investor.profile.update') }}" class="{{ $cardClass }} space-y-5">
        @csrf
        @method('PUT')
        <h2 class="text-base font-bold text-gray-900">Data Akun</h2>
        @if ($errors->any())
            <div role="alert" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc pl-4">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <label class="block text-xs font-semibold text-gray-600">Nama Lengkap
            <input name="nama" value="{{ old('nama', $user->nama) }}" maxlength="255" required class="{{ $inputClass }}">
        </label>
        <label class="block text-xs font-semibold text-gray-600">Email
            <input type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" required @readonly(filled($user->google_id)) class="{{ $inputClass }}">
            @if (filled($user->google_id))
                <span class="mt-1 block font-normal text-gray-400">Email mengikuti akun Google.</span>
            @endif
        </label>
        <label class="block text-xs font-semibold text-gray-600">Nomor HP
            <input type="tel" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" maxlength="20" required class="{{ $inputClass }}">
        </label>
        @if (blank($user->google_id))
            <label class="block text-xs font-semibold text-gray-600">Password Saat Ini
                <input type="password" name="current_password" autocomplete="current-password" class="{{ $inputClass }}">
                <span class="mt-1 block font-normal text-gray-400">Hanya diperlukan jika kamu mengubah email.</span>
            </label>
        @endif
        <button type="submit" class="rounded-xl bg-[#1E4E8C] px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#173F73]">Simpan Perubahan</button>
    </form>

    <section class="{{ $cardClass }}">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-base font-bold text-gray-900">Profil Investor</h2>
            <a href="{{ route('investor.kyc') }}" class="text-xs font-semibold text-[#1E4E8C] hover:underline">Lihat KYC</a>
        </div>
        <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div><dt class="text-xs text-gray-400">Status KYC</dt><dd class="mt-1 text-sm font-semibold text-gray-900">{{ $kycLabel }}</dd></div>
            <div><dt class="text-xs text-gray-400">Jenis Investor</dt><dd class="mt-1 text-sm font-semibold text-gray-900">{{ $profile?->jenis_investor ?? '-' }}</dd></div>
            <div><dt class="text-xs text-gray-400">Profil Risiko</dt><dd class="mt-1 text-sm font-semibold text-gray-900">{{ $profile?->tingkat_risiko ?? '-' }}</dd></div>
        </dl>
    </section>
</div>
@endsection
