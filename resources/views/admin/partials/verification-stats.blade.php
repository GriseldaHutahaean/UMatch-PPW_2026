<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
    <article class="rounded-2xl border border-slate-100 bg-white px-6 py-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)]">
        <p class="text-xs font-medium text-slate-500">Menunggu ditinjau</p>
        <p class="mt-3 text-3xl font-extrabold tracking-tight text-amber-500" data-stat="pending_count">
            {{ number_format($stats['pending_count'], 0, ',', '.') }}
        </p>
    </article>

    <article class="rounded-2xl border border-slate-100 bg-white px-6 py-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)]">
        <p class="text-xs font-medium text-slate-500">Disetujui bulan ini</p>
        <p class="mt-3 text-3xl font-extrabold tracking-tight text-[#009e91]" data-stat="approved_this_month">
            {{ number_format($stats['approved_this_month'], 0, ',', '.') }}
        </p>
    </article>

    <article class="rounded-2xl border border-slate-100 bg-white px-6 py-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)]">
        <p class="text-xs font-medium text-slate-500">Rata-rata waktu proses</p>
        <p class="mt-3 text-3xl font-extrabold tracking-tight text-blue-700" data-stat="avg_process_label">
            {{ $stats['avg_process_label'] }}
        </p>
    </article>
</div>
