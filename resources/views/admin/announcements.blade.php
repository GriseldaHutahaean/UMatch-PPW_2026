@extends('layouts.admin')

@php($activeMenu = 'announce')

@section('title', 'Pengumuman')
@section('page_code', 'ADM-10')
@section('page_title', 'Pengumuman')

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb & Subtitle --}}
    <div>
        <nav class="mb-2 flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-600">Admin Panel</a>
            <span aria-hidden="true">›</span>
            <span class="font-semibold text-slate-700">Pengumuman</span>
        </nav>
        <p class="text-sm text-slate-500">Kirim pengumuman resmi platform langsung ke kotak notifikasi pengguna sesuai peran target.</p>
    </div>

    <div id="sync-error-banner" class="hidden items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
        <span>Koneksi real-time terputus. Menampilkan riwayat terakhir — mencoba menyambung ulang...</span>
    </div>

    {{-- Two-Column Layout --}}
    <div class="grid gap-6 lg:grid-cols-2">

        {{-- Left Column: Form Buat Pengumuman --}}
        <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6">
            <h2 class="text-sm font-extrabold text-slate-900">Buat Pengumuman Baru</h2>
            <p class="mt-1 text-xs text-slate-500">Notifikasi akan langsung masuk ke akun pengguna aktif pada target yang dipilih.</p>

            <form id="ann-form" class="mt-5 space-y-4">
                <div>
                    <label for="ann-judul" class="mb-1.5 block text-xs font-bold text-slate-700">Judul Pengumuman</label>
                    <input
                        id="ann-judul"
                        name="judul"
                        type="text"
                        required
                        maxlength="150"
                        placeholder="Contoh: Pemeliharaan Sistem Terjadwal"
                        class="h-10 w-full rounded-xl border border-slate-200 px-3.5 text-xs text-slate-900 outline-none transition focus:border-[#009e91] focus:ring-2 focus:ring-[#009e91]/15"
                    >
                </div>

                <div>
                    <label for="ann-isi" class="mb-1.5 block text-xs font-bold text-slate-700">Deskripsi / Isi Pengumuman</label>
                    <textarea
                        id="ann-isi"
                        name="isi"
                        rows="5"
                        required
                        maxlength="2000"
                        placeholder="Tulis informasi lengkap yang ingin disampaikan kepada pengguna..."
                        class="w-full rounded-xl border border-slate-200 p-3.5 text-xs leading-relaxed text-slate-900 outline-none transition focus:border-[#009e91] focus:ring-2 focus:ring-[#009e91]/15"
                    ></textarea>
                </div>

                <div>
                    <label for="ann-target" class="mb-1.5 block text-xs font-bold text-slate-700">Target Penerima</label>
                    <select id="ann-target" name="target_role" class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 outline-none focus:border-[#009e91]">
                        <option value="all">Semua pengguna</option>
                        <option value="customer">Customer</option>
                        <option value="umkm">UMKM</option>
                        <option value="investor">Investor</option>
                    </select>
                </div>

                <p id="ann-form-error" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-700"></p>

                <div class="pt-1">
                    <button
                        type="submit"
                        id="ann-submit-btn"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#009e91] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#00857a] disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                        <span id="ann-submit-label">Kirim pengumuman</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- Right Column: Live Preview + History --}}
        <div class="space-y-6">

            {{-- Dark Notification Preview Card --}}
            <section class="rounded-2xl border border-slate-800 bg-[#0b2427] p-5 text-white shadow-lg sm:p-6">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-widest text-[#7ee8e2]">Pratinjau Notifikasi</span>
                    <span id="ann-preview-target" class="rounded-full bg-[#009e91]/20 px-2.5 py-0.5 text-[10px] font-bold text-[#7ee8e2]">Semua pengguna</span>
                </div>

                <div class="mt-4 rounded-xl border border-white/10 bg-white/5 p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#009e91] text-white">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p id="ann-preview-title" class="text-sm font-bold text-white">Judul pengumuman akan tampil di sini</p>
                            <p id="ann-preview-body" class="mt-1 whitespace-pre-line text-xs leading-relaxed text-slate-300">Isi deskripsi pengumuman akan terlihat secara langsung saat Anda mengetik.</p>
                            <p class="mt-2 text-[10px] text-slate-400">UMatch Official · Baru saja</p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Riwayat Pengiriman Pengumuman --}}
            <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-extrabold text-slate-900">Riwayat Pengiriman</h2>
                    <span class="text-[11px] font-medium text-slate-400">Tersimpan di database</span>
                </div>

                <div id="ann-history-list" class="mt-4 divide-y divide-slate-100">
                    @forelse ($history as $item)
                        <div class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold text-slate-900">{{ $item['judul'] }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">
                                    Target: <span class="font-semibold text-slate-700">{{ $item['target_label'] }}</span> ({{ $item['recipient_count'] }} akun)
                                    · {{ $item['date_label'] }} {{ $item['time_label'] }}
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700">
                                {{ $item['status_label'] }}
                            </span>
                        </div>
                    @empty
                        <p class="py-8 text-center text-xs font-semibold text-slate-400">
                            Belum ada riwayat pengumuman yang dikirim.
                        </p>
                    @endforelse
                </div>
            </section>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const endpoint = @json(route('admin.announcements'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const form = document.getElementById('ann-form');
    const judulInput = document.getElementById('ann-judul');
    const isiInput = document.getElementById('ann-isi');
    const targetSelect = document.getElementById('ann-target');
    const submitBtn = document.getElementById('ann-submit-btn');
    const submitLabel = document.getElementById('ann-submit-label');
    const formError = document.getElementById('ann-form-error');

    const previewTitle = document.getElementById('ann-preview-title');
    const previewBody = document.getElementById('ann-preview-body');
    const previewTarget = document.getElementById('ann-preview-target');
    const historyList = document.getElementById('ann-history-list');
    const errorBanner = document.getElementById('sync-error-banner');

    let isSubmitting = false;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function updatePreview() {
        previewTitle.textContent = judulInput.value.trim() || 'Judul pengumuman akan tampil di sini';
        previewBody.textContent = isiInput.value.trim() || 'Isi deskripsi pengumuman akan terlihat secara langsung saat Anda mengetik.';
        previewTarget.textContent = targetSelect.options[targetSelect.selectedIndex]?.text || 'Semua pengguna';
    }

    function renderHistory(items) {
        if (!items || items.length === 0) {
            historyList.innerHTML = '<p class="py-8 text-center text-xs font-semibold text-slate-400">Belum ada riwayat pengumuman yang dikirim.</p>';
            return;
        }

        historyList.innerHTML = items.map(function (item) {
            return '<div class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">' +
                '<div class="min-w-0">' +
                    '<p class="truncate text-xs font-bold text-slate-900">' + escapeHtml(item.judul) + '</p>' +
                    '<p class="mt-0.5 text-[11px] text-slate-500">Target: <span class="font-semibold text-slate-700">' + escapeHtml(item.target_label) + '</span> (' + escapeHtml(String(item.recipient_count)) + ' akun) · ' + escapeHtml(item.date_label) + ' ' + escapeHtml(item.time_label) + '</p>' +
                '</div>' +
                '<span class="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700">' + escapeHtml(item.status_label) + '</span>' +
            '</div>';
        }).join('');
    }

    async function refreshHistory() {
        try {
            const response = await fetch(endpoint + '?partial=1', {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            if (!response.ok) { throw new Error('Failed'); }
            const data = await response.json();
            renderHistory(data.history);
            window.admUpdateSidebarBadges?.(data.sidebar_counts);
            window.admSetConnectionState?.(true, data.updated_at);
            errorBanner.classList.add('hidden');
            errorBanner.classList.remove('flex');
        } catch (err) {
            window.admSetConnectionState?.(false);
            errorBanner.classList.remove('hidden');
            errorBanner.classList.add('flex');
        }
    }

    judulInput.addEventListener('input', updatePreview);
    isiInput.addEventListener('input', updatePreview);
    targetSelect.addEventListener('change', updatePreview);

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (isSubmitting) { return; }

        formError.classList.add('hidden');
        isSubmitting = true;
        submitBtn.disabled = true;
        submitLabel.textContent = 'Mengirim...';

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    judul: judulInput.value.trim(),
                    isi: isiInput.value.trim(),
                    target_role: targetSelect.value,
                }),
            });

            const data = await response.json();
            if (!response.ok) {
                const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                throw new Error(firstErr || data.message || 'Gagal mengirim pengumuman.');
            }

            form.reset();
            updatePreview();
            window.admShowToast?.(data.message);
            await refreshHistory();
        } catch (err) {
            formError.textContent = err.message;
            formError.classList.remove('hidden');
            window.admShowToast?.(err.message, true);
        } finally {
            isSubmitting = false;
            submitBtn.disabled = false;
            submitLabel.textContent = 'Kirim pengumuman';
        }
    });

    setInterval(function () {
        if (!document.hidden) { refreshHistory(); }
    }, 5000);
}());
</script>
@endpush
