<section class="mt-6 rounded-2xl border border-slate-100 bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6">
    <div class="mb-4 flex items-center justify-between">
        <h2 class="text-sm font-extrabold text-slate-900">Riwayat verifikasi</h2>
        <span class="text-[11px] font-medium text-slate-400">Tercatat otomatis di audit log</span>
    </div>

    <div id="verification-history-list" class="space-y-3">
        @forelse ($history as $item)
            @php
                $isApproved = $item['action'] === 'approved';
                $isRejected = $item['action'] === 'rejected';
            @endphp
            <article class="flex items-start gap-3.5 rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3.5">
                @if ($isApproved)
                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </span>
                @elseif ($isRejected)
                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </span>
                @else
                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-orange-100 text-orange-600">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/></svg>
                    </span>
                @endif

                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold text-slate-900">
                        {{ $item['target_name'] }} · {{ $item['decision_label'] }}
                    </p>
                    <p class="mt-0.5 text-[11px] text-slate-500">
                        @if (filled($item['reason']))
                            {{ $item['reason'] }} ·
                        @endif
                        oleh {{ $item['admin_name'] }} · {{ $item['decided_at_label'] }}
                    </p>
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-4 py-6 text-center text-xs text-slate-400">
                Belum ada riwayat keputusan verifikasi.
            </div>
        @endforelse
    </div>
</section>
