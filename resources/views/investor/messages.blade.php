@extends('layouts.investor')

@section('title', 'Pesan — UMatch')

@php
    $cardClass = 'rounded-2xl border border-[#F1F5F9] bg-white shadow-[0_2px_10px_rgba(0,0,0,0.03)]';
@endphp

@section('content')
<div class="mx-auto max-w-7xl space-y-5">
    <section>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900">Pesan</h1>
        <p class="mt-0.5 text-sm text-gray-400">Berkomunikasi langsung dengan UMKM</p>
    </section>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[320px_minmax(0,1fr)]">
        <aside class="{{ $cardClass }} {{ $active ? 'hidden lg:block' : '' }} max-h-[calc(100vh-14rem)] min-h-[420px] overflow-y-auto" data-conversation-list aria-label="Daftar percakapan">
            @forelse ($conversations as $conversation)
                @php($isActive = $active?->getKey() === $conversation->getKey())
                <a href="{{ route('investor.messages.show', $conversation) }}" @if ($isActive) aria-current="page" @endif class="flex items-center gap-3 border-b border-gray-100 px-4 py-3.5 transition last:border-b-0 {{ $isActive ? 'bg-[#EAF1FA]' : 'hover:bg-gray-50' }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#EAF1FA] text-sm font-bold text-[#1E4E8C]">{{ mb_strtoupper(mb_substr($conversation->umkmProfile->nama_usaha, 0, 1)) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center justify-between gap-2"><span class="truncate text-sm font-semibold text-gray-900">{{ $conversation->umkmProfile->nama_usaha }}</span>@if ($conversation->latestMessage)<span class="shrink-0 text-[10px] text-gray-400">{{ $conversation->latestMessage->waktu->isToday() ? $conversation->latestMessage->waktu->format('H:i') : $conversation->latestMessage->waktu->locale('id')->translatedFormat('d M') }}</span>@endif</span>
                        <span class="mt-0.5 flex items-center justify-between gap-2"><span class="truncate text-xs text-gray-400">{{ $conversation->latestMessage?->isi ?? 'Belum ada pesan' }}</span>@if ($conversation->unread_count > 0)<span class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-[#1E4E8C] px-1.5 text-[10px] font-bold text-white" aria-label="{{ $conversation->unread_count }} pesan belum dibaca">{{ $conversation->unread_count }}</span>@endif</span>
                    </span>
                </a>
            @empty
                <div class="p-8 text-center">
                    <p class="text-sm font-semibold text-gray-900">Belum ada percakapan</p>
                    <p class="mt-1 text-xs text-gray-400">Mulai dari halaman Jelajahi dengan tombol Kirim Pesan pada UMKM.</p>
                    <a href="{{ route('investor.explore') }}" class="mt-4 inline-flex rounded-xl bg-[#1E4E8C] px-4 py-2 text-xs font-medium text-white transition hover:bg-[#173F73]">Jelajahi UMKM</a>
                </div>
            @endforelse
        </aside>

        <section class="{{ $cardClass }} {{ $active ? 'flex' : 'hidden lg:flex' }} h-[calc(100vh-14rem)] min-h-[420px] flex-col overflow-hidden" aria-label="Percakapan">
            @if ($active)
                <header class="flex items-center gap-3 border-b border-gray-100 px-5 py-3.5">
                    <a href="{{ route('investor.messages') }}" class="rounded-lg p-1.5 text-gray-500 hover:bg-gray-50 lg:hidden" aria-label="Kembali ke daftar percakapan"><x-icon name="arrow-left" size="18" /></a>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#EAF1FA] text-sm font-bold text-[#1E4E8C]">{{ mb_strtoupper(mb_substr($active->umkmProfile->nama_usaha, 0, 1)) }}</span>
                    <div class="min-w-0"><h2 class="truncate text-sm font-bold text-gray-900">{{ $active->umkmProfile->nama_usaha }}</h2><p class="text-xs text-gray-400">{{ $active->umkmProfile->kategori_usaha }}</p></div>
                </header>

                <div class="flex-1 space-y-3 overflow-y-auto bg-[#FAFAFB] px-5 py-4" data-thread>
                    @forelse ($messages as $message)
                        @php($mine = $message->sender_user_id === auth()->id())
                        <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-[80%] rounded-2xl px-4 py-2.5 {{ $mine ? 'rounded-br-md bg-[#1E4E8C] text-white' : 'rounded-bl-md border border-gray-100 bg-white text-gray-900' }}">
                                <p class="whitespace-pre-line break-words text-sm">{{ $message->isi }}</p>
                                <p class="mt-1 text-right text-[10px] {{ $mine ? 'text-blue-100' : 'text-gray-400' }}">{{ $message->waktu->locale('id')->translatedFormat('d M, H:i') }}@if ($mine && $message->dibaca_pada) <span aria-label="Sudah dibaca"> • Dibaca</span>@endif</p>
                            </div>
                        </div>
                    @empty
                        <p class="py-10 text-center text-sm text-gray-400">Belum ada pesan. Tulis pesan pertamamu di bawah.</p>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('investor.messages.store', $active) }}" class="border-t border-gray-100 p-4">
                    @csrf
                    @error('isi')<p role="alert" class="mb-2 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    <div class="flex items-end gap-3">
                        <textarea name="isi" rows="2" maxlength="2000" required placeholder="Tulis pesan... (Ctrl+Enter untuk kirim)" aria-label="Isi pesan" data-message-input class="min-h-12 flex-1 resize-none rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none focus:border-[#1E4E8C] focus:ring-2 focus:ring-blue-100">{{ old('isi') }}</textarea>
                        <button type="submit" class="flex h-12 items-center gap-2 rounded-xl bg-[#1E4E8C] px-5 text-sm font-medium text-white shadow-sm transition hover:bg-[#173F73]"><x-icon name="send" size="16" />Kirim</button>
                    </div>
                </form>
            @else
                <div class="flex flex-1 flex-col items-center justify-center p-8 text-center">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#EAF1FA] text-[#1E4E8C]"><x-icon name="message-circle" size="26" /></span>
                    <p class="mt-4 text-sm font-semibold text-gray-900">Pilih percakapan</p>
                    <p class="mt-1 text-xs text-gray-400">Pilih UMKM di sebelah kiri untuk membaca dan membalas pesan.</p>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection

@if ($active)
    @push('scripts')
    <script>
    (function () {
        const thread = document.querySelector('[data-thread]');
        const input = document.querySelector('[data-message-input]');
        thread.scrollTop = thread.scrollHeight;

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                event.preventDefault();
                input.form.requestSubmit();
            }
        });

        // Memuat pesan baru dari UMKM tanpa memuat ulang halaman.
        setInterval(async () => {
            if (document.hidden) { return; }
            try {
                const response = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!response.ok) { return; }
                const fresh = new DOMParser().parseFromString(await response.text(), 'text/html');
                const freshThread = fresh.querySelector('[data-thread]');
                if (freshThread && freshThread.innerHTML !== thread.innerHTML) {
                    const nearBottom = thread.scrollHeight - thread.scrollTop - thread.clientHeight < 80;
                    thread.innerHTML = freshThread.innerHTML;
                    if (nearBottom) { thread.scrollTop = thread.scrollHeight; }
                }
                const list = document.querySelector('[data-conversation-list]');
                const freshList = fresh.querySelector('[data-conversation-list]');
                if (list && freshList && freshList.innerHTML !== list.innerHTML) { list.innerHTML = freshList.innerHTML; }
            } catch (error) { /* koneksi terputus, coba lagi pada putaran berikutnya */ }
        }, 5000);
    })();
    </script>
    @endpush
@endif
