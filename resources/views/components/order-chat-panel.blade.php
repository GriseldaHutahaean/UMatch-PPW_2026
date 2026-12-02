@props(['order', 'messages', 'storeRoute', 'backUrl', 'counterpart'])

<section class="mx-auto max-w-4xl space-y-4">
    <a href="{{ $backUrl }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-[#087d83]"><x-icon name="arrow-left" size="16"/>Kembali</a>

    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">
        <header class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <p class="text-xs font-bold uppercase tracking-[.16em] text-[#087d83]">Chat terkait pesanan #{{ $order->order_id }}</p>
            <h1 class="mt-1 text-lg font-extrabold text-slate-900">{{ $counterpart }}</h1>
            <p class="mt-1 text-xs text-slate-500">Pesan hanya dapat dilihat oleh Customer dan UMKM pada pesanan ini.</p>
        </header>

        <div class="max-h-[55vh] min-h-64 space-y-3 overflow-y-auto bg-slate-50/70 px-4 py-5 sm:px-6">
            @forelse ($messages as $message)
                @php($isOwnMessage = $message->sender_id === auth()->id())
                <div @class(['flex', 'justify-end' => $isOwnMessage, 'justify-start' => ! $isOwnMessage])>
                    <article @class(['max-w-[85%] rounded-2xl px-4 py-3 shadow-sm sm:max-w-[75%]', 'rounded-br-md bg-[#087d83] text-white' => $isOwnMessage, 'rounded-bl-md border border-slate-100 bg-white text-slate-800' => ! $isOwnMessage])>
                        <p @class(['mb-1 text-[10px] font-bold', 'text-white/75' => $isOwnMessage, 'text-[#087d83]' => ! $isOwnMessage])>{{ $message->sender?->nama ?? 'Pengguna' }}</p>
                        <p class="whitespace-pre-wrap break-words text-sm leading-6">{{ $message->message }}</p>
                        <time class="mt-2 block text-right text-[10px] {{ $isOwnMessage ? 'text-white/70' : 'text-slate-400' }}">{{ $message->sent_at->format('d M Y, H:i') }}</time>
                    </article>
                </div>
            @empty
                <div class="flex min-h-56 flex-col items-center justify-center text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-[#087d83]"><x-icon name="mail" size="22"/></span>
                    <h2 class="mt-3 font-bold text-slate-800">Belum ada pesan</h2>
                    <p class="mt-1 max-w-sm text-sm text-slate-500">Mulai percakapan untuk bertanya atau memberi informasi tentang pesanan ini.</p>
                </div>
            @endforelse
        </div>

        <form action="{{ route($storeRoute, $order) }}" method="POST" class="border-t border-slate-100 bg-white p-4 sm:p-5">
            @csrf
            @if ($errors->has('message'))
                <p class="mb-2 text-sm font-medium text-rose-600">{{ $errors->first('message') }}</p>
            @endif
            <label for="order-message" class="sr-only">Tulis pesan</label>
            <div class="flex items-end gap-2">
                <textarea id="order-message" name="message" rows="2" maxlength="2000" required placeholder="Tulis pesan tentang pesanan ini..." class="min-h-12 flex-1 resize-y rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none transition focus:border-[#0aa995] focus:ring-4 focus:ring-teal-50">{{ old('message') }}</textarea>
                <button type="submit" class="inline-flex h-11 shrink-0 items-center gap-2 rounded-xl bg-[#087d83] px-4 text-sm font-bold text-white transition hover:bg-[#06696f]"><x-icon name="arrow-right" size="16"/><span class="hidden sm:inline">Kirim</span></button>
            </div>
            <p class="mt-2 text-[11px] text-slate-400">Maksimal 2.000 karakter.</p>
        </form>
    </div>
</section>
