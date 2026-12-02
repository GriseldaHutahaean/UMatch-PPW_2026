<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-700">Komunikasi UMatch</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Pesan Baru</h1>
            <p class="mt-1 text-sm text-slate-600">Pilih penerima sesuai hubungan role aktifmu.</p>
        </div>
        <a href="{{ route('chat.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-800"><x-icon name="arrow-left" size="16" /> Kembali</a>
    </div>

    <form action="{{ route('chat.create') }}" method="GET" class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4 shadow-sm sm:p-5">
        <label for="recipient-search" class="sr-only">Cari penerima</label>
        <div class="flex gap-2">
            <input id="recipient-search" name="q" value="{{ request('q') }}" type="search" placeholder="Cari nama atau email penerima..." class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 outline-none placeholder:text-slate-500 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100">
            <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800">Cari</button>
        </div>
    </form>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @forelse ($recipients as $recipient)
            @php($recipientRoles = $recipient->roles->pluck('nama_role')->intersect($activeRole === 'umkm' ? ['customer', 'investor'] : ['umkm']))
            @foreach ($recipientRoles as $recipientRole)
                <a href="{{ route('chat.start', $recipient) }}?role={{ $recipientRole }}" class="flex items-center gap-4 border-b border-slate-100 p-4 transition last:border-b-0 hover:bg-emerald-50/50 sm:p-5">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-base font-extrabold text-emerald-800">{{ mb_strtoupper(mb_substr($recipient->nama, 0, 1)) }}</span>
                    <span class="min-w-0 flex-1"><span class="block truncate text-sm font-bold text-slate-900">{{ $recipient->nama }}</span><span class="mt-1 block text-xs font-semibold uppercase tracking-wide text-emerald-700">{{ config('umatch.roles.'.$recipientRole.'.label', 'Pengguna') }}</span><span class="mt-1 block truncate text-xs text-slate-500">{{ $recipient->email }}</span></span>
                    <span class="inline-flex items-center gap-1 rounded-xl bg-emerald-700 px-3 py-2 text-xs font-bold text-white">Chat <x-icon name="chevron-right" size="14" /></span>
                </a>
            @endforeach
        @empty
            <div class="px-6 py-16 text-center"><span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700"><x-icon name="users" size="25" /></span><h2 class="mt-4 text-base font-extrabold text-slate-900">Penerima tidak ditemukan</h2><p class="mx-auto mt-1 max-w-md text-sm leading-6 text-slate-600">Coba gunakan nama atau email yang berbeda.</p></div>
        @endforelse
    </section>
</div>
