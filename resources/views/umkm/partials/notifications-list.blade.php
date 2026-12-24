<section id="umkm-notifications-list" class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">
    <div class="border-b border-slate-100 px-5 py-4">
        <p class="text-sm font-semibold text-slate-700">{{ $unreadCount }} notifikasi belum dibaca</p>
    </div>
    @forelse ($notifications as $notification)
        <article class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 last:border-0 sm:flex-row sm:items-start sm:justify-between {{ $notification->status_baca ? 'bg-white' : 'bg-emerald-50/40' }}">
            <div class="min-w-0">
                <h2 class="text-sm font-bold">{{ $notification->judul }}</h2>
                <p class="mt-1 text-sm leading-6 text-slate-600">{{ $notification->isi }}</p>
                <time class="mt-2 block text-xs text-slate-400">{{ $notification->waktu?->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }}</time>
            </div>
            @unless ($notification->status_baca)
                <form method="POST" action="{{ route('umkm.notifications.read', $notification) }}">
                    @csrf
                    @method('PATCH')
                    <button class="shrink-0 rounded-lg border border-emerald-200 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Tandai dibaca</button>
                </form>
            @endunless
        </article>
    @empty
        <p class="p-8 text-center text-sm text-slate-500">Belum ada notifikasi.</p>
    @endforelse
    @if ($notifications->hasPages())
        <div class="border-t border-slate-100 px-5 py-4">{{ $notifications->links() }}</div>
    @endif
</section>
