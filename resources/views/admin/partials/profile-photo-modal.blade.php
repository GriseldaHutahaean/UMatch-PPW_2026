@php
    $avatars = config('umatch.admin_avatars', []);
    $currentPhotoUrl = $admin->getAdminProfilePhotoUrl();
    $currentSource = $admin->getAdminProfilePhotoSource();
    $currentSourceLabel = $admin->getAdminProfilePhotoSourceLabel();
    $googleAvatarUrl = $admin->google_avatar;
    $adminInitials = $admin->getAdminInitials();
    $adminDisplayName = $admin->getAdminDisplayName();
    $currentAvatarPath = $currentSource === 'avatar' ? $admin->foto_profil : null;
@endphp

<style>
    #adm-photo-modal {
        position: fixed;
        inset: 0;
        z-index: 60;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background-color: rgba(15, 23, 42, 0.52) !important;
        -webkit-backdrop-filter: blur(4px);
        backdrop-filter: blur(4px);
    }

    #adm-photo-modal.hidden {
        display: none !important;
    }

    .adm-pm-card {
        width: 100%;
        max-width: 520px;
        max-height: 85vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        border-radius: 20px;
        border: 1px solid rgba(255, 255, 255, 0.85);
        background: rgba(255, 255, 255, 0.98);
        box-shadow: 0 24px 60px rgba(6, 78, 59, 0.22), 0 8px 24px rgba(15, 23, 42, 0.14);
    }

    .adm-pm-header {
        flex-shrink: 0;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
        background: #ffffff;
    }

    .adm-pm-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        padding: 16px 20px;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .adm-pm-footer {
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        padding: 12px 20px;
        border-top: 1px solid #f1f5f9;
        background: #f8fafc;
    }

    .adm-pm-preview-box {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 14px;
        border-radius: 16px;
        border: 1px solid #d1fae5;
        background: linear-gradient(135deg, #ecfdf5 0%, #ffffff 58%, #f0fdfa 100%);
    }

    .adm-pm-preview-circle {
        position: relative;
        width: 72px;
        height: 72px;
        flex-shrink: 0;
        border-radius: 9999px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #009e91 0%, #065f46 100%);
        color: #ffffff;
        font-size: 20px;
        font-weight: 800;
        box-shadow: 0 4px 14px rgba(4, 120, 87, 0.18);
        border: 3px solid #ffffff;
    }

    .adm-pm-crop-wrap {
        position: relative;
        width: 88px;
        height: 88px;
        flex-shrink: 0;
        border-radius: 9999px;
        overflow: hidden;
        border: 3px solid #009e91;
        box-shadow: 0 4px 14px rgba(4, 120, 87, 0.22);
        cursor: grab;
        touch-action: none;
    }

    .adm-pm-crop-wrap:active {
        cursor: grabbing;
    }

    .adm-pm-tabs {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 4px;
        padding: 4px;
        border-radius: 12px;
        background: #f1f5f9;
    }

    .adm-pm-tab-btn {
        border: none;
        border-radius: 9px;
        padding: 8px 10px;
        font-size: 12px;
        font-weight: 700;
        color: #64748b;
        background: transparent;
        cursor: pointer;
        transition: all 0.15s ease;
        text-align: center;
    }

    .adm-pm-tab-btn:hover {
        color: #0f172a;
    }

    .adm-pm-tab-btn.is-active {
        background: #ffffff;
        color: #047857;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
    }

    .adm-pm-dropzone {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 18px 16px;
        border-radius: 14px;
        border: 1.5px dashed #cbd5e1;
        background: #f8fafc;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .adm-pm-dropzone:hover,
    .adm-pm-dropzone.is-dragover {
        border-color: #009e91;
        background: #ecfdf5;
    }

    .adm-pm-avatar-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }

    @media (max-width: 420px) {
        .adm-pm-avatar-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .adm-pm-avatar-item {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        padding: 10px 8px;
        border-radius: 14px;
        border: 1.5px solid #e2e8f0;
        background: #ffffff;
        cursor: pointer;
        transition: transform 0.15s ease, border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }

    .adm-pm-avatar-item:hover {
        transform: translateY(-1px);
        border-color: #009e91;
        background: #f0fdfa;
    }

    .adm-pm-avatar-item.is-selected {
        border-color: #047857;
        background: #ecfdf5;
        box-shadow: 0 0 0 3px rgba(0, 158, 145, 0.16);
    }

    .adm-pm-avatar-check {
        position: absolute;
        top: 6px;
        right: 6px;
        width: 18px;
        height: 18px;
        border-radius: 9999px;
        background: #047857;
        color: #ffffff;
        display: none;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 4px rgba(4, 120, 87, 0.25);
    }

    .adm-pm-avatar-item.is-selected .adm-pm-avatar-check {
        display: flex;
    }

    .adm-pm-btn-cancel {
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        padding: 8px 16px;
        font-size: 12.5px;
        font-weight: 700;
        color: #334155;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .adm-pm-btn-cancel:hover {
        background: #f1f5f9;
    }

    .adm-pm-btn-save {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        border-radius: 10px;
        border: none;
        background: #047857;
        padding: 8px 18px;
        font-size: 12.5px;
        font-weight: 700;
        color: #ffffff;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(4, 120, 87, 0.24);
        transition: background-color 0.15s ease, opacity 0.15s ease;
    }

    .adm-pm-btn-save:hover:not(:disabled) {
        background: #065f46;
    }

    .adm-pm-btn-save:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
</style>

{{-- Fallback toast element when rendered outside layouts.admin (e.g., admin.dashboard) --}}
@if (! View::hasSection('content'))
    <div id="adm-toast" class="fixed bottom-5 right-5 z-[70] hidden max-w-sm rounded-xl bg-slate-900 px-4 py-3 text-xs font-semibold text-white shadow-xl" role="status"></div>
@endif

{{-- ===== Modal: Ubah Foto Profil ===== --}}
<div
    id="adm-photo-modal"
    class="hidden"
>
    <div
        class="adm-pm-card"
        role="dialog"
        aria-modal="true"
        aria-labelledby="adm-photo-modal-title"
    >
        {{-- 1. Header --}}
        <div class="adm-pm-header">
            <div>
                <h2 id="adm-photo-modal-title" class="text-base font-extrabold text-slate-900">Ubah Foto Profil</h2>
                <p class="mt-0.5 text-xs text-slate-500">Pilih foto unggahan, avatar UMatch, atau foto akun Google Anda.</p>
            </div>
            <button
                type="button"
                id="adm-photo-modal-close"
                class="rounded-xl p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                aria-label="Tutup modal"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- 2. Scrollable Content --}}
        <div class="adm-pm-body">

            {{-- Live Preview & Cropper --}}
            <div class="adm-pm-preview-box">
                <div id="adm-preview-circle" class="adm-pm-preview-circle">
                    <img
                        id="adm-preview-img"
                        src="{{ $currentPhotoUrl ?? '' }}"
                        alt="Preview foto profil"
                        class="{{ $currentPhotoUrl ? '' : 'hidden' }} h-full w-full object-cover"
                    >
                    <span id="adm-preview-initials" class="{{ $currentPhotoUrl ? 'hidden' : '' }}">{{ $adminInitials }}</span>
                </div>

                <div id="adm-crop-wrap" class="adm-pm-crop-wrap hidden">
                    <canvas id="adm-crop-canvas" width="256" height="256" class="h-full w-full"></canvas>
                </div>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-extrabold text-slate-900">{{ $adminDisplayName }}</p>
                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-[#047857]">Administrator</span>
                        <span id="adm-preview-source-badge" class="inline-flex items-center rounded-full border border-slate-200 bg-white px-2.5 py-0.5 text-[10px] font-semibold text-slate-600">{{ $currentSourceLabel }}</span>
                    </div>

                    <div id="adm-crop-controls" class="mt-2.5 hidden space-y-1">
                        <div class="flex items-center gap-1.5">
                            <button type="button" id="adm-zoom-out" class="flex h-6 w-6 items-center justify-center rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-600 hover:bg-slate-50" title="Perkecil">−</button>
                            <input id="adm-zoom-slider" type="range" min="1" max="3" step="0.05" value="1" class="h-1.5 flex-1 cursor-pointer accent-[#047857]">
                            <button type="button" id="adm-zoom-in" class="flex h-6 w-6 items-center justify-center rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-600 hover:bg-slate-50" title="Perbesar">+</button>
                            <button type="button" id="adm-crop-reset" class="rounded-lg border border-slate-200 bg-white px-2 py-0.5 text-[10px] font-semibold text-slate-600 hover:bg-slate-50">Reset</button>
                        </div>
                        <p class="text-[10px] text-slate-500">Geser foto untuk mengatur posisi, lalu atur zoom.</p>
                    </div>
                </div>
            </div>

            {{-- Horizontal Segmented Tabs --}}
            <div class="adm-pm-tabs" role="tablist">
                <button type="button" role="tab" data-photo-tab="upload" class="adm-pm-tab-btn is-active">Unggah Foto</button>
                <button type="button" role="tab" data-photo-tab="avatar" class="adm-pm-tab-btn">Pilih Avatar</button>
                <button type="button" role="tab" data-photo-tab="google" class="adm-pm-tab-btn">Foto Google</button>
            </div>

            {{-- Error Alert --}}
            <div id="adm-photo-error" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700"></div>

            {{-- Panel 1: Unggah Foto --}}
            <div id="adm-panel-upload" class="adm-photo-panel">
                <label for="adm-photo-file-input" id="adm-dropzone" class="adm-pm-dropzone">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-[#047857]">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    </span>
                    <span class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-[#047857] px-3 py-1.5 text-xs font-bold text-white shadow-xs">
                        Pilih Foto
                    </span>
                    <span class="mt-1.5 text-[11px] text-slate-500">Atau tarik &amp; lepas gambar ke area ini</span>
                    <span class="mt-0.5 text-[10.5px] font-medium text-slate-400">JPG, JPEG, PNG, WEBP · Maks. 2 MB</span>
                    <input
                        id="adm-photo-file-input"
                        type="file"
                        accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                        class="sr-only"
                    >
                </label>
            </div>

            {{-- Panel 2: Pilih Avatar (Compact Grid) --}}
            <div id="adm-panel-avatar" class="adm-photo-panel hidden">
                <div class="adm-pm-avatar-grid">
                    @foreach ($avatars as $avatar)
                        @php($isSelected = $currentAvatarPath === $avatar['path'])
                        <button
                            type="button"
                            data-avatar-choice="{{ $avatar['id'] }}"
                            data-avatar-url="{{ asset($avatar['path']) }}"
                            data-avatar-path="{{ $avatar['path'] }}"
                            class="adm-pm-avatar-item {{ $isSelected ? 'is-selected' : '' }}"
                            title="{{ $avatar['label'] }}"
                        >
                            <img src="{{ asset($avatar['path']) }}" alt="{{ $avatar['label'] }}" class="h-13 w-13 rounded-full object-cover shadow-xs" style="width: 52px; height: 52px;">
                            <span class="w-full truncate text-center text-[11px] font-semibold text-slate-700">{{ $avatar['label'] }}</span>
                            <span data-avatar-check class="adm-pm-avatar-check">
                                <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Panel 3: Foto Google --}}
            <div id="adm-panel-google" class="adm-photo-panel hidden">
                @if (filled($googleAvatarUrl))
                    <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50/80 p-3.5">
                        <div class="flex min-w-0 items-center gap-3">
                            <img src="{{ $googleAvatarUrl }}" alt="Foto profil Google" class="h-12 w-12 shrink-0 rounded-full object-cover ring-2 ring-white shadow-xs">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold text-slate-900">Akun Google Terhubung</p>
                                <p class="truncate text-[11px] text-slate-500">{{ $admin->email }}</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            id="adm-use-google-btn"
                            class="shrink-0 rounded-xl bg-[#047857] px-3.5 py-2 text-xs font-bold text-white transition hover:bg-[#065f46]"
                        >
                            Pilih Foto
                        </button>
                    </div>
                @else
                    <div class="flex flex-col items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50/80 p-4 text-center sm:flex-row sm:text-left">
                        <div>
                            <p class="text-xs font-bold text-slate-900">Akun Google Belum Terhubung</p>
                            <p class="mt-0.5 text-[11px] text-slate-500">Hubungkan akun Google Anda untuk memakai foto profil Google.</p>
                        </div>
                        <a
                            href="{{ route('admin.profile.google.connect') }}"
                            class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 shadow-xs transition hover:border-slate-300 hover:bg-slate-50"
                        >
                            <svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M21.6 12.23c0-.7-.06-1.37-.18-2.02H12v3.82h5.38a4.6 4.6 0 0 1-1.99 3.02v2.51h3.22c1.88-1.73 2.99-4.28 2.99-7.33Z"/><path fill="#34A853" d="M12 22c2.7 0 4.96-.9 6.61-2.44l-3.22-2.51c-.9.6-2.05.96-3.39.96-2.61 0-4.82-1.76-5.62-4.13H3.05v2.59A9.99 9.99 0 0 0 12 22Z"/><path fill="#FBBC05" d="M6.38 13.88A6 6 0 0 1 6.06 12c0-.65.11-1.28.32-1.88V7.53H3.05A10 10 0 0 0 2 12c0 1.61.39 3.13 1.05 4.47l3.33-2.59Z"/><path fill="#EA4335" d="M12 5.98c1.47 0 2.79.5 3.83 1.5l2.87-2.87C16.95 2.91 14.7 2 12 2a9.99 9.99 0 0 0-8.95 5.53l3.33 2.59C7.18 7.74 9.39 5.98 12 5.98Z"/></svg>
                            Hubungkan Google
                        </a>
                    </div>
                @endif
            </div>

            {{-- Separate Soft-Red Remove Photo Action --}}
            <div class="flex items-center justify-between border-t border-slate-100 pt-2.5">
                <span class="text-[11px] text-slate-400">Ingin menggunakan inisial nama?</span>
                <button
                    type="button"
                    id="adm-remove-photo-btn"
                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 hover:text-rose-700"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    Hapus Foto
                </button>
            </div>
        </div>

        {{-- 3. Sticky Footer --}}
        <div class="adm-pm-footer">
            <button type="button" id="adm-photo-cancel-btn" class="adm-pm-btn-cancel">
                Batalkan
            </button>
            <button type="button" id="adm-photo-save-btn" disabled class="adm-pm-btn-save">
                <svg id="adm-photo-save-spinner" class="hidden h-3.5 w-3.5 animate-spin text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                <span id="adm-photo-save-label">Simpan Perubahan</span>
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    const modal = document.getElementById('adm-photo-modal');
    if (!modal) { return; }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
    const updateUrl = @json(route('admin.profile.photo.update'));

    const state = {
        savedPhotoUrl: @json($currentPhotoUrl),
        savedSource: @json($currentSource),
        savedSourceLabel: @json($currentSourceLabel),
        googleAvatarUrl: @json($googleAvatarUrl),
        initials: @json($adminInitials),
        pendingMode: null,
        pendingAvatarId: null,
        pendingFile: null,
        isSubmitting: false,
        crop: {
            image: null,
            zoom: 1,
            offsetX: 0,
            offsetY: 0,
            dragging: false,
            lastX: 0,
            lastY: 0,
        },
    };

    const previewCircle = document.getElementById('adm-preview-circle');
    const previewImg = document.getElementById('adm-preview-img');
    const previewInitials = document.getElementById('adm-preview-initials');
    const previewBadge = document.getElementById('adm-preview-source-badge');
    const cropWrap = document.getElementById('adm-crop-wrap');
    const cropCanvas = document.getElementById('adm-crop-canvas');
    const cropCtx = cropCanvas.getContext('2d');
    const cropControls = document.getElementById('adm-crop-controls');
    const zoomSlider = document.getElementById('adm-zoom-slider');
    const zoomInBtn = document.getElementById('adm-zoom-in');
    const zoomOutBtn = document.getElementById('adm-zoom-out');
    const cropResetBtn = document.getElementById('adm-crop-reset');

    const dropzone = document.getElementById('adm-dropzone');
    const fileInput = document.getElementById('adm-photo-file-input');
    const errorBox = document.getElementById('adm-photo-error');
    const saveBtn = document.getElementById('adm-photo-save-btn');
    const saveSpinner = document.getElementById('adm-photo-save-spinner');
    const saveLabel = document.getElementById('adm-photo-save-label');
    const cancelBtn = document.getElementById('adm-photo-cancel-btn');
    const closeBtn = document.getElementById('adm-photo-modal-close');

    function showToast(message, isError = false) {
        if (typeof window.admShowToast === 'function') {
            window.admShowToast(message, isError);
            return;
        }
        const toast = document.getElementById('adm-toast');
        if (!toast) { return; }
        toast.textContent = message;
        toast.classList.toggle('bg-red-700', isError);
        toast.classList.toggle('bg-slate-900', !isError);
        toast.classList.remove('hidden');
        setTimeout(() => toast.classList.add('hidden'), 3500);
    }

    function showError(message) {
        errorBox.textContent = message;
        errorBox.classList.remove('hidden');
    }

    function clearError() {
        errorBox.textContent = '';
        errorBox.classList.add('hidden');
    }

    function switchTab(tabKey) {
        document.querySelectorAll('[data-photo-tab]').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.dataset.photoTab === tabKey);
        });

        document.querySelectorAll('.adm-photo-panel').forEach(function (panel) {
            panel.classList.toggle('hidden', panel.id !== 'adm-panel-' + tabKey);
        });
    }

    function setPreviewStandard(url, sourceLabel) {
        cropWrap.classList.add('hidden');
        cropControls.classList.add('hidden');
        previewCircle.classList.remove('hidden');
        previewBadge.textContent = sourceLabel;

        if (url) {
            previewImg.src = url;
            previewImg.classList.remove('hidden');
            previewInitials.classList.add('hidden');
        } else {
            previewImg.removeAttribute('src');
            previewImg.classList.add('hidden');
            previewInitials.classList.remove('hidden');
        }
    }

    function renderCropCanvas() {
        const img = state.crop.image;
        if (!img || !cropCtx) { return; }

        const size = cropCanvas.width;
        cropCtx.clearRect(0, 0, size, size);

        const baseScale = Math.max(size / img.width, size / img.height);
        const scale = baseScale * state.crop.zoom;
        const drawW = img.width * scale;
        const drawH = img.height * scale;

        const maxOffsetX = Math.max(0, (drawW - size) / 2);
        const maxOffsetY = Math.max(0, (drawH - size) / 2);
        state.crop.offsetX = Math.max(-maxOffsetX, Math.min(maxOffsetX, state.crop.offsetX));
        state.crop.offsetY = Math.max(-maxOffsetY, Math.min(maxOffsetY, state.crop.offsetY));

        const x = (size - drawW) / 2 + state.crop.offsetX;
        const y = (size - drawH) / 2 + state.crop.offsetY;

        cropCtx.drawImage(img, x, y, drawW, drawH);
    }

    function activateCropper(file) {
        const reader = new FileReader();
        reader.onload = function (e) {
            const img = new Image();
            img.onload = function () {
                state.crop.image = img;
                state.crop.zoom = 1;
                state.crop.offsetX = 0;
                state.crop.offsetY = 0;
                zoomSlider.value = '1';

                previewCircle.classList.add('hidden');
                cropWrap.classList.remove('hidden');
                cropControls.classList.remove('hidden');
                previewBadge.textContent = 'Foto Kustom (Siap Disimpan)';

                renderCropCanvas();
                saveBtn.disabled = false;
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    }

    function highlightAvatarOption(selectedId) {
        document.querySelectorAll('[data-avatar-choice]').forEach(function (btn) {
            btn.classList.toggle('is-selected', btn.dataset.avatarChoice === selectedId);
        });
    }

    function syncAllAdminAvatars(photoUrl, initials) {
        document.querySelectorAll('[data-admin-avatar-root]').forEach(function (root) {
            const img = root.querySelector('[data-admin-avatar-img]');
            const fallback = root.querySelector('[data-admin-avatar-fallback]');

            if (photoUrl) {
                if (img) {
                    img.src = photoUrl;
                    img.classList.remove('hidden');
                }
                if (fallback) {
                    fallback.classList.add('hidden');
                }
            } else {
                if (img) {
                    img.removeAttribute('src');
                    img.classList.add('hidden');
                }
                if (fallback) {
                    fallback.textContent = initials;
                    fallback.classList.remove('hidden');
                }
            }
        });
    }

    function handleSelectedFile(file) {
        clearError();
        if (!file) { return; }

        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const allowedExt = /\.(jpe?g|png|webp)$/i;
        if (!allowedTypes.includes(file.type) && !allowedExt.test(file.name)) {
            showError('Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau WEBP.');
            if (fileInput) { fileInput.value = ''; }
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            showError('Ukuran file melebihi batas maksimal 2 MB.');
            if (fileInput) { fileInput.value = ''; }
            return;
        }

        state.pendingMode = 'upload';
        state.pendingFile = file;
        highlightAvatarOption(null);
        activateCropper(file);
    }

    function resetPendingState() {
        clearError();
        state.pendingMode = null;
        state.pendingAvatarId = null;
        state.pendingFile = null;
        state.crop.image = null;
        if (fileInput) { fileInput.value = ''; }
        saveBtn.disabled = true;
        setPreviewStandard(state.savedPhotoUrl, state.savedSourceLabel);
        highlightAvatarOption(null);
    }

    function openPhotoModal() {
        resetPendingState();
        switchTab('upload');
        modal.classList.remove('hidden');
    }

    function closePhotoModal() {
        modal.classList.add('hidden');
        resetPendingState();
    }

    document.querySelectorAll('[data-open-photo-modal]').forEach(function (btn) {
        btn.addEventListener('click', openPhotoModal);
    });

    closeBtn?.addEventListener('click', closePhotoModal);
    cancelBtn?.addEventListener('click', closePhotoModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) { closePhotoModal(); }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closePhotoModal();
        }
    });

    document.querySelectorAll('[data-photo-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            clearError();
            switchTab(btn.dataset.photoTab);
        });
    });

    fileInput?.addEventListener('change', function () {
        handleSelectedFile(fileInput.files?.[0]);
    });

    dropzone?.addEventListener('dragover', function (e) {
        e.preventDefault();
        dropzone.classList.add('is-dragover');
    });
    dropzone?.addEventListener('dragleave', function () {
        dropzone.classList.remove('is-dragover');
    });
    dropzone?.addEventListener('drop', function (e) {
        e.preventDefault();
        dropzone.classList.remove('is-dragover');
        const file = e.dataTransfer?.files?.[0];
        handleSelectedFile(file);
    });

    zoomSlider?.addEventListener('input', function () {
        state.crop.zoom = Number(zoomSlider.value);
        renderCropCanvas();
    });
    zoomInBtn?.addEventListener('click', function () {
        state.crop.zoom = Math.min(3, Number((state.crop.zoom + 0.2).toFixed(2)));
        zoomSlider.value = String(state.crop.zoom);
        renderCropCanvas();
    });
    zoomOutBtn?.addEventListener('click', function () {
        state.crop.zoom = Math.max(1, Number((state.crop.zoom - 0.2).toFixed(2)));
        zoomSlider.value = String(state.crop.zoom);
        renderCropCanvas();
    });
    cropResetBtn?.addEventListener('click', function () {
        state.crop.zoom = 1;
        state.crop.offsetX = 0;
        state.crop.offsetY = 0;
        zoomSlider.value = '1';
        renderCropCanvas();
    });

    cropWrap?.addEventListener('pointerdown', function (e) {
        state.crop.dragging = true;
        state.crop.lastX = e.clientX;
        state.crop.lastY = e.clientY;
        cropWrap.setPointerCapture(e.pointerId);
    });
    cropWrap?.addEventListener('pointermove', function (e) {
        if (!state.crop.dragging) { return; }
        const rect = cropWrap.getBoundingClientRect();
        const ratio = cropCanvas.width / (rect.width || 88);
        state.crop.offsetX += (e.clientX - state.crop.lastX) * ratio;
        state.crop.offsetY += (e.clientY - state.crop.lastY) * ratio;
        state.crop.lastX = e.clientX;
        state.crop.lastY = e.clientY;
        renderCropCanvas();
    });
    cropWrap?.addEventListener('pointerup', function (e) {
        state.crop.dragging = false;
        if (cropWrap.hasPointerCapture(e.pointerId)) {
            cropWrap.releasePointerCapture(e.pointerId);
        }
    });

    document.querySelectorAll('[data-avatar-choice]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            clearError();
            state.pendingMode = 'avatar';
            state.pendingAvatarId = btn.dataset.avatarChoice;
            state.pendingFile = null;
            highlightAvatarOption(state.pendingAvatarId);
            setPreviewStandard(btn.dataset.avatarUrl, 'Avatar Bawaan (Preview)');
            saveBtn.disabled = false;
        });
    });

    document.getElementById('adm-use-google-btn')?.addEventListener('click', function () {
        clearError();
        if (!state.googleAvatarUrl) { return; }
        state.pendingMode = 'google';
        state.pendingAvatarId = null;
        state.pendingFile = null;
        highlightAvatarOption(null);
        setPreviewStandard(state.googleAvatarUrl, 'Foto Google (Preview)');
        saveBtn.disabled = false;
    });

    document.getElementById('adm-remove-photo-btn')?.addEventListener('click', function () {
        clearError();
        state.pendingMode = 'remove';
        state.pendingAvatarId = null;
        state.pendingFile = null;
        highlightAvatarOption(null);
        setPreviewStandard(null, 'Default Inisial (Preview)');
        saveBtn.disabled = false;
    });

    saveBtn?.addEventListener('click', async function () {
        if (!state.pendingMode || state.isSubmitting) { return; }
        clearError();
        state.isSubmitting = true;
        saveBtn.disabled = true;
        saveSpinner.classList.remove('hidden');
        saveLabel.textContent = 'Menyimpan...';

        try {
            const formData = new FormData();
            formData.append('mode', state.pendingMode);

            if (state.pendingMode === 'upload') {
                const blob = await new Promise((resolve) => cropCanvas.toBlob(resolve, 'image/png', 0.92));
                if (!blob) {
                    throw new Error('Gagal memproses gambar. Silakan coba lagi.');
                }
                formData.append('photo', blob, 'admin-avatar.png');
            } else if (state.pendingMode === 'avatar') {
                formData.append('avatar_id', state.pendingAvatarId);
            }

            const response = await fetch(updateUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });

            const data = await response.json();

            if (!response.ok) {
                if (response.status >= 500) {
                    throw new Error('Foto profil gagal disimpan. Silakan coba kembali.');
                }
                const firstFieldError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                const rawMsg = firstFieldError || data.message || 'Foto profil gagal disimpan. Silakan coba kembali.';
                const isTechnical = /SQLSTATE|Exception|Stack trace|select |update |insert /i.test(rawMsg);
                throw new Error(isTechnical ? 'Foto profil gagal disimpan. Silakan coba kembali.' : rawMsg);
            }

            state.savedPhotoUrl = data.photo_url || null;
            state.savedSource = data.source || 'default';
            state.savedSourceLabel = data.source_label || 'Default Inisial';
            state.initials = data.initials || state.initials;

            syncAllAdminAvatars(state.savedPhotoUrl, state.initials);
            closePhotoModal();
            showToast(data.message || 'Foto profil berhasil diperbarui.');
        } catch (err) {
            showError(err.message || 'Terjadi kesalahan saat menyimpan foto profil.');
            showToast(err.message || 'Gagal menyimpan foto profil.', true);
            saveBtn.disabled = false;
        } finally {
            state.isSubmitting = false;
            saveSpinner.classList.add('hidden');
            saveLabel.textContent = 'Simpan Perubahan';
        }
    });

    @if (session('admin_toast'))
        showToast(@json(session('admin_toast')));
    @endif
    @if (session('admin_toast_error'))
        showToast(@json(session('admin_toast_error')), true);
    @endif
}());
</script>
