@extends('layouts.admin')

@php($activeMenu = 'promo')

@section('title', 'Promosi & Flash Sale')
@section('page_code', 'ADM-09')
@section('page_title', 'Promosi & Flash Sale')

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb & Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <nav class="mb-1.5 flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
                <a href="{{ route('admin.dashboard') }}" class="font-medium transition hover:text-slate-600">Admin Panel</a>
                <span aria-hidden="true">›</span>
                <span class="font-semibold text-slate-700">Promosi &amp; Flash Sale</span>
            </nav>
            <p class="text-sm text-slate-500">Kelola kampanye Flash Sale, Banner Beranda, dan Voucher yang tersinkronisasi langsung dengan halaman Customer.</p>
        </div>
        <button type="button" id="promo-new-btn" class="inline-flex w-fit items-center gap-2 rounded-xl bg-[#009e91] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#00857a]">
            <span>+</span> Promosi baru
        </button>
    </div>

    {{-- Connection Alert --}}
    <div id="sync-error-banner" class="hidden items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
        <span>Koneksi real-time terputus. Menampilkan data terakhir — mencoba menyambung ulang...</span>
    </div>

    {{-- Campaigns Container --}}
    <section class="adm-card p-5 sm:p-6">
        <div class="mb-5 flex items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Daftar Kampanye Promosi</h2>
                <p class="mt-0.5 text-xs text-slate-500">Atur jadwal aktif dan status kampanye secara terpusat.</p>
            </div>
            <span id="promo-count-label" class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-500">{{ count($promotions) }} kampanye</span>
        </div>

        <div id="promo-grid" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($promotions as $promo)
                <article class="adm-card adm-card-hover flex flex-col justify-between p-5 {{ $promo['card_accent'] }}">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $promo['type_badge'] }}">{{ $promo['type_label'] }}</span>
                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $promo['status_meta']['badgeClass'] }}">{{ $promo['status_meta']['label'] }}</span>
                        </div>
                        <h3 class="mt-3 text-base font-extrabold text-slate-900">{{ $promo['judul'] }}</h3>
                        <p class="mt-1 text-xl font-extrabold text-[#009e91] tabular-nums">Diskon {{ $promo['diskon_formatted'] }}</p>

                        <dl class="mt-4 space-y-1.5 border-t border-slate-100 pt-3 text-xs">
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-400">Periode Mulai</dt>
                                <dd class="font-semibold text-slate-700">{{ $promo['tanggal_mulai_label'] }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-400">Periode Berakhir</dt>
                                <dd class="font-semibold text-slate-700">{{ $promo['tanggal_selesai_label'] }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-400">Target</dt>
                                <dd class="font-semibold text-slate-700">{{ $promo['target_summary'] }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="mt-5 flex items-center gap-2 border-t border-slate-100 pt-3">
                        <button
                            type="button"
                            data-promo-edit='@json($promo)'
                            class="flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-50"
                        >
                            Edit
                        </button>
                        <button
                            type="button"
                            data-promo-toggle="{{ $promo['id'] }}"
                            class="flex-1 rounded-xl px-3 py-2 text-xs font-bold transition {{ $promo['manual_status'] === 'aktif' ? 'border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' : 'bg-[#009e91] text-white hover:bg-[#00857a]' }}"
                        >
                            {{ $promo['manual_status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 px-6 py-12 text-center">
                    <p class="text-sm font-bold text-slate-700">Belum ada kampanye promosi</p>
                    <p class="mt-1 text-xs text-slate-400">Klik tombol <strong>+ Promosi baru</strong> untuk menjadwalkan atau mengaktifkan kampanye pertama.</p>
                </div>
            @endforelse
        </div>
    </section>
</div>

{{-- Create / Edit Promotion Modal --}}
<div id="promo-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="promo-modal-title">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h3 id="promo-modal-title" class="text-base font-extrabold text-slate-900">Promosi Baru</h3>
            <button type="button" id="promo-modal-close" class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="promo-form" class="space-y-4 px-5 py-4 text-xs">
            <input type="hidden" id="promo-id" value="">

            <div>
                <label for="promo-judul" class="mb-1 block font-bold text-slate-700">Nama Kampanye</label>
                <input id="promo-judul" name="judul" type="text" required maxlength="150" placeholder="Contoh: Flash Sale Akhir Pekan" class="h-10 w-full rounded-xl border border-slate-200 px-3 text-xs outline-none focus:border-[#009e91] focus:ring-2 focus:ring-[#009e91]/15">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="promo-jenis" class="mb-1 block font-bold text-slate-700">Jenis Promosi</label>
                    <select id="promo-jenis" name="jenis" class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold outline-none focus:border-[#009e91]">
                        <option value="flash_sale">Flash Sale</option>
                        <option value="banner">Banner Beranda</option>
                        <option value="voucher">Voucher</option>
                    </select>
                </div>
                <div>
                    <label for="promo-diskon" class="mb-1 block font-bold text-slate-700">Diskon (%)</label>
                    <input id="promo-diskon" name="diskon" type="number" min="0" max="100" step="0.5" required value="10" class="h-10 w-full rounded-xl border border-slate-200 px-3 text-xs outline-none focus:border-[#009e91]">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="promo-mulai" class="mb-1 block font-bold text-slate-700">Tanggal Mulai</label>
                    <input id="promo-mulai" name="tanggal_mulai" type="date" required class="h-10 w-full rounded-xl border border-slate-200 px-3 text-xs outline-none focus:border-[#009e91]">
                </div>
                <div>
                    <label for="promo-selesai" class="mb-1 block font-bold text-slate-700">Tanggal Berakhir</label>
                    <input id="promo-selesai" name="tanggal_selesai" type="date" required class="h-10 w-full rounded-xl border border-slate-200 px-3 text-xs outline-none focus:border-[#009e91]">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="promo-target" class="mb-1 block font-bold text-slate-700">Target Pengguna</label>
                    <select id="promo-target" name="target_pengguna" class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold outline-none focus:border-[#009e91]">
                        <option value="customer">Customer</option>
                        <option value="semua">Semua Pengguna</option>
                        <option value="umkm">UMKM</option>
                        <option value="investor">Investor</option>
                    </select>
                </div>
                <div>
                    <label for="promo-status" class="mb-1 block font-bold text-slate-700">Status</label>
                    <select id="promo-status" name="status" class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold outline-none focus:border-[#009e91]">
                        <option value="aktif">Aktif / Terjadwal</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>

            <p id="promo-form-error" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 font-semibold text-rose-700"></p>

            <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                <button type="button" id="promo-cancel-btn" class="rounded-xl border border-slate-200 px-4 py-2 font-bold text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" id="promo-save-btn" class="rounded-xl bg-[#009e91] px-4 py-2 font-bold text-white hover:bg-[#00857a] disabled:opacity-50">Simpan Promosi</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const baseUrl = @json(route('admin.promotions'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const grid = document.getElementById('promo-grid');
    const countLabel = document.getElementById('promo-count-label');
    const errorBanner = document.getElementById('sync-error-banner');

    const modal = document.getElementById('promo-modal');
    const form = document.getElementById('promo-form');
    const modalTitle = document.getElementById('promo-modal-title');
    const idInput = document.getElementById('promo-id');
    const judulInput = document.getElementById('promo-judul');
    const jenisSelect = document.getElementById('promo-jenis');
    const diskonInput = document.getElementById('promo-diskon');
    const mulaiInput = document.getElementById('promo-mulai');
    const selesaiInput = document.getElementById('promo-selesai');
    const targetSelect = document.getElementById('promo-target');
    const statusSelect = document.getElementById('promo-status');
    const formError = document.getElementById('promo-form-error');
    const saveBtn = document.getElementById('promo-save-btn');

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function renderGrid(promotions) {
        countLabel.textContent = (promotions?.length || 0) + ' kampanye';
        if (!promotions || promotions.length === 0) {
            grid.innerHTML = '<div class="col-span-full rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 px-6 py-12 text-center"><p class="text-sm font-bold text-slate-700">Belum ada kampanye promosi</p><p class="mt-1 text-xs text-slate-400">Klik tombol <strong>+ Promosi baru</strong> untuk menjadwalkan atau mengaktifkan kampanye pertama.</p></div>';
            return;
        }

        grid.innerHTML = promotions.map(function (p) {
            const isActive = p.manual_status === 'aktif';
            const toggleClass = isActive
                ? 'border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100'
                : 'bg-[#009e91] text-white hover:bg-[#00857a]';
            const toggleText = isActive ? 'Nonaktifkan' : 'Aktifkan';

            return '<article class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition hover:shadow-md ' + escapeHtml(p.card_accent) + '">' +
                '<div>' +
                    '<div class="flex items-start justify-between gap-2">' +
                        '<span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider ' + escapeHtml(p.type_badge) + '">' + escapeHtml(p.type_label) + '</span>' +
                        '<span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold ' + escapeHtml(p.status_meta.badgeClass) + '">' + escapeHtml(p.status_meta.label) + '</span>' +
                    '</div>' +
                    '<h3 class="mt-3 text-base font-extrabold text-slate-900">' + escapeHtml(p.judul) + '</h3>' +
                    '<p class="mt-1 text-xl font-extrabold text-[#009e91]">Diskon ' + escapeHtml(p.diskon_formatted) + '</p>' +
                    '<dl class="mt-4 space-y-1.5 border-t border-slate-100 pt-3 text-xs">' +
                        '<div class="flex justify-between gap-2"><dt class="text-slate-400">Periode Mulai</dt><dd class="font-semibold text-slate-700">' + escapeHtml(p.tanggal_mulai_label) + '</dd></div>' +
                        '<div class="flex justify-between gap-2"><dt class="text-slate-400">Periode Berakhir</dt><dd class="font-semibold text-slate-700">' + escapeHtml(p.tanggal_selesai_label) + '</dd></div>' +
                        '<div class="flex justify-between gap-2"><dt class="text-slate-400">Target</dt><dd class="font-semibold text-slate-700">' + escapeHtml(p.target_summary) + '</dd></div>' +
                    '</dl>' +
                '</div>' +
                '<div class="mt-5 flex items-center gap-2 border-t border-slate-100 pt-3">' +
                    '<button type="button" data-promo-edit=\'' + escapeHtml(JSON.stringify(p)) + '\' class="flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-50">Edit</button>' +
                    '<button type="button" data-promo-toggle="' + escapeHtml(String(p.id)) + '" class="flex-1 rounded-xl px-3 py-2 text-xs font-bold transition ' + toggleClass + '">' + toggleText + '</button>' +
                '</div>' +
            '</article>';
        }).join('');
    }

    async function refreshPromotions() {
        try {
            const response = await fetch(baseUrl + '?partial=1', {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            if (!response.ok) { throw new Error('Failed'); }
            const data = await response.json();
            renderGrid(data.promotions);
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

    function openModal(promo = null) {
        formError.classList.add('hidden');
        if (promo) {
            modalTitle.textContent = 'Edit Kampanye Promosi';
            idInput.value = promo.id;
            judulInput.value = promo.judul;
            jenisSelect.value = promo.jenis;
            diskonInput.value = promo.diskon;
            mulaiInput.value = promo.tanggal_mulai;
            selesaiInput.value = promo.tanggal_selesai;
            targetSelect.value = promo.target_pengguna;
            statusSelect.value = promo.manual_status;
        } else {
            modalTitle.textContent = 'Promosi Baru';
            form.reset();
            idInput.value = '';
            const today = new Date().toISOString().slice(0, 10);
            mulaiInput.value = today;
            selesaiInput.value = today;
        }
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.getElementById('promo-new-btn')?.addEventListener('click', () => openModal(null));
    document.getElementById('promo-modal-close')?.addEventListener('click', closeModal);
    document.getElementById('promo-cancel-btn')?.addEventListener('click', closeModal);
    modal?.addEventListener('click', function (e) { if (e.target === modal) { closeModal(); } });

    grid.addEventListener('click', async function (e) {
        const editBtn = e.target.closest('[data-promo-edit]');
        if (editBtn) {
            openModal(JSON.parse(editBtn.dataset.promoEdit));
            return;
        }

        const toggleBtn = e.target.closest('[data-promo-toggle]');
        if (toggleBtn) {
            toggleBtn.disabled = true;
            try {
                const response = await fetch(baseUrl + '/' + encodeURIComponent(toggleBtn.dataset.promoToggle) + '/toggle', {
                    method: 'PATCH',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await response.json();
                if (!response.ok) { throw new Error(data.message || 'Gagal mengubah status.'); }
                window.admShowToast?.(data.message);
                await refreshPromotions();
            } catch (err) {
                window.admShowToast?.(err.message || 'Gagal mengubah status.', true);
                toggleBtn.disabled = false;
            }
        }
    });

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        formError.classList.add('hidden');
        saveBtn.disabled = true;

        const isEdit = Boolean(idInput.value);
        const url = isEdit ? (baseUrl + '/' + encodeURIComponent(idInput.value)) : baseUrl;
        const method = isEdit ? 'PUT' : 'POST';

        try {
            const response = await fetch(url, {
                method: method,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    judul: judulInput.value.trim(),
                    jenis: jenisSelect.value,
                    diskon: Number(diskonInput.value),
                    tanggal_mulai: mulaiInput.value,
                    tanggal_selesai: selesaiInput.value,
                    target_pengguna: targetSelect.value,
                    status: statusSelect.value,
                }),
            });

            const data = await response.json();
            if (!response.ok) {
                const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                throw new Error(firstErr || data.message || 'Gagal menyimpan promosi.');
            }

            closeModal();
            window.admShowToast?.(data.message);
            await refreshPromotions();
        } catch (err) {
            formError.textContent = err.message;
            formError.classList.remove('hidden');
        } finally {
            saveBtn.disabled = false;
        }
    });

    setInterval(function () {
        if (!document.hidden) { refreshPromotions(); }
}, 15000);
}());
</script>
@endpush
