<div class="mx-auto max-w-5xl space-y-6">
    <header>
        <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Komunikasi UMatch</p>
        <div class="mt-1 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Pesan</h1>
                <p class="mt-1 text-sm text-slate-600">Kirim dan terima pesan sesuai hubunganmu di UMatch.</p>
            </div>
            <div class="flex items-center gap-2"><span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800">{{ $conversations->total() }} percakapan</span><a href="{{ route('chat.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-3.5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-800"><x-icon name="plus" size="15" /> Pesan Baru</a></div>
        </div>
    </header>

    @if (auth()->user()->hasRole('umkm'))
        <nav class="flex flex-wrap gap-2" aria-label="Filter jenis chat">
            <a href="{{ route('chat.index') }}" @class(['rounded-xl px-4 py-2.5 text-sm font-bold transition', 'bg-emerald-700 text-white shadow-sm' => $chatType === null, 'border border-slate-200 bg-white text-slate-700 hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-800' => $chatType !== null])>Semua chat</a>
            <a href="{{ route('chat.index', ['type' => 'customer']) }}" @class(['rounded-xl px-4 py-2.5 text-sm font-bold transition', 'bg-emerald-700 text-white shadow-sm' => $chatType === 'customer', 'border border-slate-200 bg-white text-slate-700 hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-800' => $chatType !== 'customer'])>Dengan Customer</a>
            <a href="{{ route('chat.index', ['type' => 'investor']) }}" @class(['rounded-xl px-4 py-2.5 text-sm font-bold transition', 'bg-emerald-700 text-white shadow-sm' => $chatType === 'investor', 'border border-slate-200 bg-white text-slate-700 hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-800' => $chatType !== 'investor'])>Dengan Investor</a>
        </nav>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @forelse ($conversations as $conversation)
            @php($other = $conversation->otherParticipant(auth()->user()))
            @php($otherRole = $conversation->otherParticipantRole(auth()->user()))
            <a href="{{ route('chat.show', $conversation) }}" class="flex items-center gap-4 border-b border-slate-100 p-4 transition last:border-b-0 hover:bg-emerald-50/50 sm:p-5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-base font-extrabold text-emerald-800">{{ mb_strtoupper(mb_substr($other->nama, 0, 1)) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center justify-between gap-2">
                        <span class="truncate text-sm font-bold text-slate-900">{{ $other->nama }}</span>
                        <span class="text-[11px] text-slate-500">{{ $conversation->last_message_at?->format('d M Y, H:i') ?? 'Baru' }}</span>
                    </span>
                    <span class="mt-1 block text-[11px] font-semibold uppercase tracking-wide text-emerald-700">{{ config('umatch.roles.'.$otherRole.'.label', 'Pengguna') }}</span>
                    <span class="mt-1 block truncate text-sm text-slate-600">{{ $conversation->latestMessage?->message ?? 'Mulai percakapan dengan pengguna ini.' }}</span>
                </span>
                @if ($conversation->unread_messages_count > 0)<span class="flex h-6 min-w-6 shrink-0 items-center justify-center rounded-full bg-emerald-700 px-1.5 text-[10px] font-extrabold text-white">{{ $conversation->unread_messages_count > 99 ? '99+' : $conversation->unread_messages_count }}</span>@endif
                <x-icon name="chevron-right" size="18" class="shrink-0 text-slate-400" />
            </a>
        @empty
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700"><x-icon name="message-circle" size="25" /></span>
                <h2 class="mt-4 text-base font-extrabold text-slate-900">Belum ada percakapan</h2>
                <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-slate-600">Mulai chat dari profil UMKM atau pengguna yang ingin kamu hubungi.</p>
            </div>
        @endforelse
    </section>

    @if ($conversations->hasPages())
        {{ $conversations->links() }}
    @endif
</div>
