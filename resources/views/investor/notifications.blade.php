@extends('layouts.investor')

@section('title', 'Notifikasi — UMatch')

@section('content')
<div class="mx-auto max-w-4xl space-y-7">
    <section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900">Notifikasi</h1>
            <p class="mt-0.5 text-sm text-gray-400">{{ $unreadNotificationCount }} belum dibaca</p>
        </div>
        @if ($unreadNotificationCount > 0)
            <form method="POST" action="{{ route('investor.notifications.read-all') }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-[#1E4E8C] transition hover:bg-blue-50">Tandai semua dibaca</button>
            </form>
        @endif
    </section>

    @if ($notifications->isEmpty())
        <section class="rounded-2xl border border-[#F1F5F9] bg-white p-10 text-center shadow-[0_2px_10px_rgba(0,0,0,0.03)]">
            <p class="text-sm font-semibold text-gray-900">Belum ada notifikasi</p>
            <p class="mt-1 text-xs text-gray-400">Kabar tentang verifikasi KYC dan investasimu akan tampil di sini.</p>
        </section>
    @else
        <section class="space-y-3" aria-label="Daftar notifikasi">
            @foreach ($notifications as $notification)
                <article class="flex items-start gap-3 rounded-2xl border p-5 {{ $notification->status_baca ? 'border-[#F1F5F9] bg-white' : 'border-[#BFD3EC] bg-[#EAF1FA]' }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-[#1E4E8C]"><x-icon name="{{ $notification->jenis === 'kyc' ? 'shield' : 'bell' }}" size="18" /></span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm font-bold text-gray-900">{{ $notification->judul }}</h2>
                        <p class="mt-1 break-words text-sm text-gray-600">{{ $notification->isi }}</p>
                        <p class="mt-2 text-xs text-gray-400">{{ $notification->waktu->locale('id')->diffForHumans() }}</p>
                    </div>
                    @unless ($notification->status_baca)
                        <form method="POST" action="{{ route('investor.notifications.read', $notification) }}" class="shrink-0">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="text-xs font-semibold text-[#1E4E8C] hover:underline">Tandai dibaca</button>
                        </form>
                    @endunless
                </article>
            @endforeach
        </section>

        {{ $notifications->links() }}
    @endif
</div>
@endsection
