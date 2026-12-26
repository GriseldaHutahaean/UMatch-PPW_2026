@php($currentUser = auth()->user())
@php($other = $conversation->otherParticipant($currentUser))
@php($otherRole = $conversation->otherParticipantRole($currentUser))
<div class="mx-auto max-w-6xl space-y-5">
    @if($otherRole==='umkm' && $other?->umkmProfile)<div class="flex items-center gap-2"><x-store-logo :store="$other->umkmProfile" class="size-9"/>{{ $other->umkmProfile->nama_usaha }}</div>@endif
    <a href="{{ route('chat.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 transition hover:text-emerald-800"><x-icon name="arrow-left" size="16" /> Kembali ke pesan</a>

    <section class="grid min-h-[min(720px,calc(100vh-150px))] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:grid-cols-[minmax(260px,0.36fr)_minmax(0,1fr)]">
        <aside class="hidden border-r border-slate-200 bg-slate-50/60 lg:block">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-4"><h2 class="text-sm font-extrabold text-slate-900">Percakapan</h2><a href="{{ route('chat.create') }}" class="rounded-lg bg-emerald-700 p-2 text-white transition hover:bg-emerald-800" aria-label="Pesan baru"><x-icon name="plus" size="15" /></a></div>
            <div class="max-h-[650px] overflow-y-auto">
                @forelse ($conversations as $item)
                    @php($itemOther = $item->otherParticipant($currentUser))
                    @php($itemOtherRole = $item->otherParticipantRole($currentUser))
                    <a href="{{ route('chat.show', $item) }}" class="flex items-center gap-3 border-b border-slate-200/80 p-3 transition {{ $item->is($conversation) ? 'bg-emerald-100/70' : 'hover:bg-white' }}">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-sm font-extrabold text-emerald-800">{{ mb_strtoupper(mb_substr($itemOther->nama, 0, 1)) }}</span>
                        <span class="min-w-0 flex-1"><span class="flex items-center justify-between gap-2"><span class="truncate text-xs font-bold text-slate-900">{{ $itemOther->nama }}</span>@if ($item->unread_messages_count > 0)<span class="rounded-full bg-emerald-700 px-1.5 py-0.5 text-[10px] font-extrabold text-white">{{ $item->unread_messages_count }}</span>@endif</span><span class="mt-0.5 block text-[10px] font-semibold uppercase tracking-wide text-emerald-700">{{ config('umatch.roles.'.$itemOtherRole.'.label', 'Pengguna') }}</span><span class="mt-1 block truncate text-[11px] text-slate-500">{{ $item->latestMessage?->message ?? 'Belum ada pesan' }}</span></span>
                    </a>
                @empty
                    <p class="p-5 text-center text-xs text-slate-500">Belum ada percakapan.</p>
                @endforelse
            </div>
        </aside>

        <div class="flex min-h-[min(720px,calc(100vh-150px))] min-w-0 flex-col">
            <header class="flex items-center gap-3 border-b border-slate-200 bg-white px-4 py-4 sm:px-6"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-sm font-extrabold text-emerald-800">{{ mb_strtoupper(mb_substr($other->nama, 0, 1)) }}</span><div class="min-w-0"><h1 class="truncate text-base font-extrabold text-slate-900">{{ $other->nama }}</h1><p class="mt-0.5 text-xs font-semibold text-emerald-700">{{ config('umatch.roles.'.$otherRole.'.label', 'Pengguna') }}</p></div></header>

            <div data-chat-messages class="flex-1 space-y-3 overflow-y-auto bg-slate-50/70 p-4 sm:p-6">
                @forelse ($conversation->messages as $message)
                    <div class="flex {{ $message->sender_id === $currentUser->getKey() ? 'justify-end' : 'justify-start' }}"><div class="max-w-[85%] rounded-2xl px-4 py-3 text-sm leading-6 shadow-sm sm:max-w-[70%] {{ $message->sender_id === $currentUser->getKey() ? 'rounded-br-md bg-emerald-700 text-white' : 'rounded-bl-md border border-slate-200 bg-white text-slate-800' }}"><p class="whitespace-pre-line break-words">{{ $message->message }}</p><time class="mt-1 block text-[10px] {{ $message->sender_id === $currentUser->getKey() ? 'text-emerald-100' : 'text-slate-500' }}">{{ $message->sent_at?->format('d M Y, H:i') }}</time></div></div>
                @empty
                    <div class="flex h-full min-h-64 items-center justify-center text-center"><p class="max-w-sm text-sm leading-6 text-slate-600">Belum ada pesan. Sapa {{ $other->nama }} untuk memulai percakapan.</p></div>
                @endforelse
            </div>

            <form action="{{ route('chat.store', $conversation) }}" method="POST" class="border-t border-slate-200 bg-white p-4 sm:p-5">@csrf<label class="sr-only" for="chat-message">Tulis pesan</label><div class="flex items-end gap-2"><textarea id="chat-message" name="message" rows="2" required maxlength="2000" placeholder="Tulis pesan..." class="min-h-12 flex-1 resize-none rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none placeholder:text-slate-500 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"></textarea><button type="submit" class="flex h-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800"><x-icon name="send" size="17" /><span class="hidden sm:inline">Kirim</span></button></div>@error('message')<p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>@enderror</form>
        </div>
    </section>
</div>

<script>
(() => {
    const messagesElement = document.querySelector('[data-chat-messages]');
    const endpoint = @json(route('chat.messages', $conversation));
    if (!messagesElement) return;

    let lastSignature = '';
    const renderMessages = (messages) => {
        const signature = messages.map((message) => `${message.id}:${message.sent_at}`).join('|');
        if (signature === lastSignature) return;
        lastSignature = signature;
        messagesElement.replaceChildren();
        messages.forEach((message) => {
            const row = document.createElement('div');
            row.className = `flex ${message.is_mine ? 'justify-end' : 'justify-start'}`;
            const bubble = document.createElement('div');
            bubble.className = `max-w-[85%] rounded-2xl px-4 py-3 text-sm leading-6 shadow-sm sm:max-w-[70%] ${message.is_mine ? 'rounded-br-md bg-emerald-700 text-white' : 'rounded-bl-md border border-slate-200 bg-white text-slate-800'}`;
            const body = document.createElement('p');
            body.className = 'whitespace-pre-line break-words';
            body.textContent = message.message;
            const time = document.createElement('time');
            time.className = `mt-1 block text-[10px] ${message.is_mine ? 'text-emerald-100' : 'text-slate-500'}`;
            time.textContent = message.sent_at ?? '';
            bubble.append(body, time);
            row.appendChild(bubble);
            messagesElement.appendChild(row);
        });
        messagesElement.scrollTop = messagesElement.scrollHeight;
    };

    const pollMessages = async () => {
        try {
            const response = await fetch(endpoint, { headers: { Accept: 'application/json' } });
            if (response.ok) renderMessages((await response.json()).messages);
        } catch (error) {
            // Polling is best effort; the composer remains available when it fails.
        }
    };

    pollMessages();
    window.setInterval(pollMessages, 5000);
})();
</script>
