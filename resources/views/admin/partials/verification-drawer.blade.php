{{-- Detail & Decision Drawer --}}
<div id="verification-drawer" class="fixed inset-0 z-50 hidden justify-end bg-slate-900/40 backdrop-blur-[1px]">
    <div class="flex h-full w-full max-w-2xl flex-col bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="drawer-title">

        {{-- Drawer header --}}
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
            <div>
                <p id="drawer-code" class="text-[11px] font-bold uppercase tracking-widest text-[#009e91]">—</p>
                <h2 id="drawer-title" class="mt-0.5 text-lg font-extrabold text-slate-900">Detail Pengajuan</h2>
            </div>
            <div class="flex items-center gap-2.5">
                <span id="drawer-status-badge" class="rounded-full border px-3 py-1 text-[11px] font-bold">—</span>
                <button type="button" id="drawer-close" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup panel">
                    <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- Drawer scrollable content --}}
        <div id="drawer-body" class="flex-1 overflow-y-auto px-6 py-5">
            <div id="drawer-loading" class="flex flex-col items-center justify-center py-16 text-slate-400">
                <svg class="h-7 w-7 animate-spin text-[#009e91]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                <p class="mt-3 text-xs font-semibold">Memuat detail pengajuan...</p>
            </div>

            <div id="drawer-error" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-4 text-xs font-medium text-rose-700"></div>

            <div id="drawer-content" class="hidden space-y-6"></div>
        </div>

        {{-- Drawer action footer --}}
        <div id="drawer-footer" class="hidden border-t border-slate-100 bg-slate-50/70 px-6 py-4">
            <div id="decision-reason-box" class="mb-3 hidden">
                <label for="decision-reason" class="mb-1.5 block text-xs font-bold text-slate-700">
                    Alasan / Catatan untuk Pemohon <span class="text-rose-600">*</span>
                </label>
                <textarea
                    id="decision-reason"
                    rows="3"
                    maxlength="2000"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-slate-900 outline-none focus:border-[#009e91] focus:ring-2 focus:ring-[#009e91]/20"
                    placeholder="Jelaskan alasan penolakan atau bagian dokumen yang perlu diperbaiki..."
                ></textarea>
                <p id="decision-reason-error" class="mt-1 hidden text-[11px] font-semibold text-rose-600"></p>
            </div>

            <div id="decision-confirm-box" class="mb-3 hidden rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                <p id="decision-confirm-text" class="font-semibold"></p>
                <div class="mt-3 flex items-center gap-2">
                    <button type="button" id="decision-confirm-submit" class="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-slate-800 disabled:opacity-60">
                        Konfirmasi & Simpan
                    </button>
                    <button type="button" id="decision-confirm-cancel" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        Batal
                    </button>
                </div>
            </div>

            <p id="decision-api-error" class="mb-3 hidden rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-700"></p>

            <div id="decision-buttons" class="flex flex-wrap items-center justify-end gap-2.5">
                <button type="button" data-decision-btn="reject" class="rounded-xl border border-rose-200 bg-white px-4 py-2.5 text-xs font-bold text-rose-600 transition hover:bg-rose-50">
                    Tolak
                </button>
                <button type="button" data-decision-btn="revision" class="rounded-xl border border-orange-200 bg-white px-4 py-2.5 text-xs font-bold text-orange-600 transition hover:bg-orange-50">
                    Minta Perbaikan
                </button>
                <button type="button" data-decision-btn="approve" class="rounded-xl bg-[#009e91] px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#00877c]">
                    Setujui
                </button>
            </div>
        </div>
    </div>
</div>
