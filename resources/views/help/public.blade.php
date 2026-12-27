@extends('layouts.auth')

@section('title', 'Pusat Bantuan — UMatch')
@section('body-class', 'bg-[#FAFAFB] font-[Plus_Jakarta_Sans,ui-sans-serif,sans-serif] text-gray-900')

@section('content')
<div class="mx-auto max-w-3xl space-y-7 px-4 py-10 sm:px-6">
    <header class="flex items-center justify-between gap-3">
        <a href="{{ route('landing') }}" class="flex items-center gap-2"><x-logo size="28" /><span class="text-base font-extrabold tracking-tight text-gray-900">UMatch</span></a>
        <a href="{{ route('login') }}" class="text-sm font-semibold text-[#1E4E8C] hover:underline">Masuk</a>
    </header>

    <section>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900">Pusat Bantuan</h1>
        <p class="mt-0.5 text-sm text-gray-400">Bisa dibuka tanpa login. Pertanyaan umum dan kontak resmi UMatch</p>
    </section>

    <section id="akun-terkunci" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 sm:p-6" aria-labelledby="akun-terkunci-judul">
        <h2 id="akun-terkunci-judul" class="text-base font-bold text-amber-900">Akunmu tidak bisa masuk?</h2>
        <dl class="mt-3 space-y-3 text-sm text-amber-900">
            <div><dt class="font-semibold">Akun diblokir</dt><dd class="mt-0.5 text-amber-800">Administrator memblokir akunmu. Hubungi tim dukungan UMatch untuk informasi lebih lanjut.</dd></div>
            <div><dt class="font-semibold">Akun dinonaktifkan</dt><dd class="mt-0.5 text-amber-800">Akunmu sedang tidak aktif. Hubungi administrator untuk mengaktifkannya kembali.</dd></div>
        </dl>
        <p class="mt-3 text-xs text-amber-800">Sertakan nama dan email akunmu saat menghubungi kami, agar identitasmu bisa diperiksa.</p>
    </section>

    @include('investor.partials.help-content')
</div>
@endsection
