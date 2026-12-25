@extends('layouts.admin')

@php($activeMenu = 'investor')

@section('title', 'Verifikasi KYC Investor')
@section('page_code', 'ADM-04')
@section('page_title', 'Verifikasi KYC Investor')

@section('content')
<div class="space-y-6">

    {{-- Breadcrumb & Subtitle --}}
    <div>
        <nav class="mb-2 flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-600">Admin Panel</a>
            <span aria-hidden="true">›</span>
            <span class="font-semibold text-slate-700">Verifikasi KYC Investor</span>
        </nav>
        <p class="text-sm text-slate-500">Validasi identitas dan hasil verifikasi wajah investor.</p>
    </div>

    {{-- Real-time disconnect alert --}}
    <div id="sync-error-banner" class="hidden items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
        <span>Koneksi real-time terputus. Menampilkan data terakhir yang berhasil dimuat — mencoba menyambung ulang...</span>
    </div>

    {{-- 3 Stat Cards --}}
    @include('admin.partials.verification-stats', ['stats' => $stats])

    {{-- Main Table Card --}}
    <section class="rounded-2xl border border-slate-100 bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-sm font-extrabold text-slate-900">Pengajuan identitas terbaru</h2>
            <span class="text-[11px] font-medium text-slate-400">Riwayat keputusan tersimpan otomatis</span>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('admin.investor-kyc') }}" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative flex-1 sm:max-w-xs">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/></svg>
                <input
                    id="filter-search"
                    name="q"
                    type="search"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari Investor, email, atau ID..."
                    class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 text-xs text-slate-900 outline-none transition focus:border-[#009e91] focus:ring-2 focus:ring-[#009e91]/15"
                >
            </div>

            <select id="filter-status" name="status" class="h-10 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 outline-none focus:border-[#009e91]">
                <option value="all" @selected($filters['status'] === 'all')>Semua status</option>
                <option value="pending" @selected($filters['status'] === 'pending')>Pending</option>
                <option value="verified" @selected($filters['status'] === 'verified')>Verified</option>
                <option value="rejected" @selected($filters['status'] === 'rejected')>Rejected</option>
                <option value="revision_required" @selected($filters['status'] === 'revision_required')>Perlu Perbaikan</option>
            </select>

            <select id="filter-sort" name="sort" class="h-10 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 outline-none focus:border-[#009e91]">
                <option value="latest" @selected($filters['sort'] === 'latest')>Terbaru</option>
                <option value="oldest" @selected($filters['sort'] === 'oldest')>Terlama</option>
            </select>

            <span id="table-loading-indicator" class="hidden text-xs font-semibold text-[#009e91]">Memuat...</span>
        </form>

        {{-- Table --}}
        <div class="mt-5 overflow-x-auto">
            <table class="w-full min-w-[780px] text-left">
                <thead>
                    <tr class="border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                        <th class="pb-3 pr-4">ID / Investor</th>
                        <th class="px-4 pb-3">Email & Profil</th>
                        <th class="px-4 pb-3">Verifikasi Wajah</th>
                        <th class="px-4 pb-3">Diajukan</th>
                        <th class="px-4 pb-3">Status</th>
                        <th class="pb-3 pl-4 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody id="verification-table-body" class="divide-y divide-slate-100">
                    @forelse ($formattedRows as $row)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="py-4 pr-4">
                                <p class="text-sm font-bold text-slate-900">{{ $row['nama'] }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $row['code'] }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <p class="text-xs font-semibold text-slate-800">{{ $row['email'] }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400">Profil risiko: {{ $row['tingkat_risiko'] }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <span class="text-xs font-bold {{ $row['face_verification']['toneClass'] }}">
                                    {{ $row['face_verification']['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-xs text-slate-500">{{ $row['submitted_at_label'] }}</td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $row['status']['badgeClass'] }}">
                                    {{ $row['status']['label'] }}
                                </span>
                            </td>
                            <td class="py-4 pl-4 text-right">
                                <button
                                    type="button"
                                    data-detail-url="{{ $row['detail_url'] }}"
                                    data-decide-url="{{ $row['decide_url'] }}"
                                    class="rounded-lg border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-[#009e91] hover:text-[#009e91]"
                                >
                                    Tinjau detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-xs font-medium text-slate-400">
                                {{ ($filters['q'] !== '' || $filters['status'] !== 'all') ? 'Tidak ditemukan pengajuan yang cocok dengan pencarian atau filter status.' : 'Belum ada pengajuan KYC investor.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div id="verification-pagination" class="mt-4">
            {{ $submissions->links() }}
        </div>
    </section>

    {{-- Verification History Panel --}}
    @include('admin.partials.verification-history', ['history' => $history])
</div>

@include('admin.partials.verification-drawer')
@endsection

@push('scripts')
@include('admin.partials.verification-scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    window.initAdminVerificationPage({
        endpoint: @json(route('admin.investor-kyc')),
        loginUrl: @json(route('admin.login')),
        initialPage: @json($submissions->currentPage()),
        emptyText: 'Belum ada pengajuan KYC investor.',
        renderRow: function (row, esc) {
            return `
                <tr class="transition hover:bg-slate-50/70">
                    <td class="py-4 pr-4">
                        <p class="text-sm font-bold text-slate-900">${esc(row.nama)}</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">${esc(row.code)}</p>
                    </td>
                    <td class="px-4 py-4">
                        <p class="text-xs font-semibold text-slate-800">${esc(row.email)}</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">Profil risiko: ${esc(row.tingkat_risiko)}</p>
                    </td>
                    <td class="px-4 py-4">
                        <span class="text-xs font-bold ${esc(row.face_verification.toneClass)}">
                            ${esc(row.face_verification.label)}
                        </span>
                    </td>
                    <td class="px-4 py-4 text-xs text-slate-500">${esc(row.submitted_at_label)}</td>
                    <td class="px-4 py-4">
                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold ${esc(row.status.badgeClass)}">
                            ${esc(row.status.label)}
                        </span>
                    </td>
                    <td class="py-4 pl-4 text-right">
                        <button
                            type="button"
                            data-detail-url="${esc(row.detail_url)}"
                            data-decide-url="${esc(row.decide_url)}"
                            class="rounded-lg border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-[#009e91] hover:text-[#009e91]"
                        >
                            Tinjau detail
                        </button>
                    </td>
                </tr>
            `;
        },
        renderDetail: function (data, esc) {
            const noteBanner = data.catatan_verifikasi
                ? `<div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900"><p class="font-bold">Catatan / Alasan Terakhir:</p><p class="mt-1">${esc(data.catatan_verifikasi)}</p></div>`
                : '';

            const reviewerLine = data.reviewed_by_name
                ? `<div><dt class="text-[11px] text-slate-400">Peninjau Terakhir</dt><dd class="mt-0.5 font-semibold text-slate-800">${esc(data.reviewed_by_name)} (${esc(data.reviewed_at_label)})</dd></div>`
                : '';

            return `
                ${noteBanner}
                <section>
                    <h3 class="mb-3 text-xs font-extrabold uppercase tracking-wider text-slate-400">Identitas Investor</h3>
                    <dl class="grid grid-cols-1 gap-3.5 rounded-2xl border border-slate-100 bg-slate-50/70 p-4 text-xs sm:grid-cols-2">
                        <div><dt class="text-[11px] text-slate-400">Nama Lengkap</dt><dd class="mt-0.5 font-bold text-slate-900">${esc(data.nama)}</dd></div>
                        <div><dt class="text-[11px] text-slate-400">NIK</dt><dd class="mt-0.5 font-mono font-bold text-slate-900">${esc(data.nik)}</dd></div>
                        <div><dt class="text-[11px] text-slate-400">Email</dt><dd class="mt-0.5 font-semibold text-slate-800">${esc(data.email)}</dd></div>
                        <div><dt class="text-[11px] text-slate-400">Nomor Telepon</dt><dd class="mt-0.5 font-semibold text-slate-800">${esc(data.no_hp)}</dd></div>
                        <div><dt class="text-[11px] text-slate-400">Pekerjaan</dt><dd class="mt-0.5 font-semibold text-slate-800">${esc(data.pekerjaan)}</dd></div>
                        <div><dt class="text-[11px] text-slate-400">Penghasilan per Bulan</dt><dd class="mt-0.5 font-semibold text-slate-800">${esc(data.penghasilan_label)}</dd></div>
                        <div><dt class="text-[11px] text-slate-400">Jenis Investor</dt><dd class="mt-0.5 font-semibold text-slate-800">${esc(data.jenis_investor)}</dd></div>
                        <div><dt class="text-[11px] text-slate-400">Profil Risiko</dt><dd class="mt-0.5 font-semibold text-slate-800">${esc(data.tingkat_risiko)}</dd></div>
                        <div><dt class="text-[11px] text-slate-400">Tanggal Pengajuan</dt><dd class="mt-0.5 font-semibold text-slate-800">${esc(data.submitted_at_label)}</dd></div>
                        <div><dt class="text-[11px] text-slate-400">Verifikasi Wajah</dt><dd class="mt-0.5 font-bold ${esc(data.face_verification.toneClass)}">${esc(data.face_verification.label)} <span class="font-normal text-slate-400">(pemeriksaan manual)</span></dd></div>
                        <div class="sm:col-span-2"><dt class="text-[11px] text-slate-400">Tujuan Investasi</dt><dd class="mt-0.5 leading-relaxed text-slate-700">${esc(data.tujuan_investasi)}</dd></div>
                        ${reviewerLine}
                    </dl>
                </section>

                <section>
                    <h3 class="mb-3 text-xs font-extrabold uppercase tracking-wider text-slate-400">Dokumen Identitas & Selfie (${data.documents.length})</h3>
                    <div class="space-y-3">
                        ${window.admVerificationRenderers.documents(data.documents)}
                    </div>
                </section>

                <section>
                    <h3 class="mb-3 text-xs font-extrabold uppercase tracking-wider text-slate-400">Riwayat Verifikasi</h3>
                    <div class="space-y-2.5">
                        ${window.admVerificationRenderers.history(data.history)}
                    </div>
                </section>
            `;
        },
    });
});
</script>
@endpush
