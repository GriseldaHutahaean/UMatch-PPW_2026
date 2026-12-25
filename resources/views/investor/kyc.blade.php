@extends('layouts.investor')

@section('title', 'Verifikasi KYC — UMatch')

@php
    $statusInfo = match ($profile?->status_verifikasi) {
        'verified' => ['label' => 'Terverifikasi', 'message' => 'Identitasmu sudah diverifikasi Admin.', 'class' => 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]'],
        'pending' => ['label' => 'Menunggu Verifikasi', 'message' => 'Data kamu sedang diperiksa secara manual oleh Admin.', 'class' => 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]'],
        'rejected' => ['label' => 'Ditolak', 'message' => 'Periksa alasan penolakan di Notifikasi, perbaiki data, lalu kirim ulang.', 'class' => 'border-[#FECACA] bg-[#FEF2F2] text-[#B91C1C]'],
        'revision_required' => ['label' => 'Perlu Perbaikan', 'message' => 'Admin meminta perbaikan dokumen atau data KYC kamu sebelum disetujui.', 'class' => 'border-[#FDBA74] bg-[#FFF7ED] text-[#C2410C]'],
        default => ['label' => 'Belum Diajukan', 'message' => 'Lengkapi data berikut untuk mengajukan verifikasi.', 'class' => 'border-gray-200 bg-white text-gray-600'],
    };
    $cardClass = 'rounded-2xl border border-[#F1F5F9] bg-white p-5 shadow-[0_2px_10px_rgba(0,0,0,0.03)] sm:p-6';
    $inputClass = 'mt-1.5 w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none focus:border-[#1E4E8C] focus:ring-2 focus:ring-blue-100';
@endphp

@section('content')
<div class="mx-auto max-w-4xl space-y-7">
    <section>
        <h1 class="text-2xl font-bold tracking-tight text-gray-900">Verifikasi KYC</h1>
        <p class="mt-0.5 text-sm text-gray-400">Identitas diri dan profil risiko investor</p>
    </section>

    <section class="rounded-2xl border p-5 {{ $statusInfo['class'] }}">
        <p class="text-sm font-bold">Status: {{ $statusInfo['label'] }}</p>
        <p class="mt-1 text-sm">{{ $statusInfo['message'] }}</p>
        @if (filled($profile?->catatan_verifikasi) && in_array($profile?->status_verifikasi, ['rejected', 'revision_required'], true))
            <p class="mt-2 rounded-xl bg-white/70 px-3 py-2 text-xs font-semibold">Catatan Admin: {{ $profile->catatan_verifikasi }}</p>
        @endif
    </section>

    @if ($canSubmit)
        <form method="POST" action="{{ route('investor.kyc.store') }}" enctype="multipart/form-data" class="{{ $cardClass }} space-y-5">
            @csrf
            @if ($errors->any())
                <div role="alert" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc pl-4">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <label class="block text-xs font-semibold text-gray-600">NIK
                    <input name="nik" value="{{ old('nik', $profile?->nik) }}" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" required class="{{ $inputClass }}">
                </label>
                <label class="block text-xs font-semibold text-gray-600">Pekerjaan
                    <input name="pekerjaan" value="{{ old('pekerjaan', $profile?->pekerjaan) }}" maxlength="255" required class="{{ $inputClass }}">
                </label>
                <label class="block text-xs font-semibold text-gray-600">Penghasilan per Bulan (Rp)
                    <input type="number" name="penghasilan" min="0" step="0.01" value="{{ old('penghasilan', $profile?->penghasilan) }}" required class="{{ $inputClass }}">
                </label>
                <label class="block text-xs font-semibold text-gray-600">Jenis Investor
                    <select name="jenis_investor" required class="{{ $inputClass }}">
                        <option value="">Pilih jenis investor</option>
                        @foreach (['Individu', 'Institusi'] as $option)
                            <option value="{{ $option }}" @selected(old('jenis_investor', $profile?->jenis_investor) === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-xs font-semibold text-gray-600">Profil Risiko
                    <select name="tingkat_risiko" required class="{{ $inputClass }}">
                        <option value="">Pilih profil risiko</option>
                        @foreach (['Konservatif', 'Moderat', 'Agresif'] as $option)
                            <option value="{{ $option }}" @selected(old('tingkat_risiko', $profile?->tingkat_risiko) === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <label class="block text-xs font-semibold text-gray-600">Tujuan Investasi
                <textarea name="tujuan_investasi" rows="3" maxlength="5000" required class="{{ $inputClass }}">{{ old('tujuan_investasi', $profile?->tujuan_investasi) }}</textarea>
            </label>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <label class="block text-xs font-semibold text-gray-600">Unggah KTP
                    <input type="file" name="ktp" accept=".pdf,.jpg,.jpeg,.png" required class="{{ $inputClass }}">
                    <span class="mt-1 block font-normal text-gray-400">PDF/JPG/PNG, maksimal 5 MB</span>
                </label>
                <label class="block text-xs font-semibold text-gray-600">Selfie untuk Verifikasi Wajah
                    <input type="file" name="selfie" accept=".jpg,.jpeg,.png,.webp" required class="{{ $inputClass }}">
                    <span class="mt-1 block font-normal text-gray-400">JPG/PNG/WEBP, maksimal 5 MB. Diperiksa manual oleh Admin.</span>
                </label>
            </div>

            <button type="submit" class="rounded-xl bg-[#1E4E8C] px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#173F73]">Kirim Data KYC</button>
        </form>
    @else
        <section class="{{ $cardClass }}">
            <h2 class="text-base font-bold text-gray-900">Data yang Dikirim</h2>
            <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                @foreach ([
                    'NIK' => str_repeat('•', 12).substr($profile->nik, -4),
                    'Pekerjaan' => $profile->pekerjaan,
                    'Penghasilan per Bulan' => 'Rp '.number_format((float) $profile->penghasilan, 0, ',', '.'),
                    'Jenis Investor' => $profile->jenis_investor,
                    'Profil Risiko' => $profile->tingkat_risiko,
                    'Tujuan Investasi' => $profile->tujuan_investasi,
                ] as $label => $value)
                    <div><dt class="text-xs text-gray-400">{{ $label }}</dt><dd class="mt-1 break-words text-sm font-semibold text-gray-900">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </section>

        <section class="{{ $cardClass }}">
            <h2 class="text-base font-bold text-gray-900">Dokumen</h2>
            <ul class="mt-3 divide-y divide-gray-100">
                @forelse ($profile->documents as $document)
                    <li class="flex items-center justify-between gap-3 py-3 text-sm"><span class="font-semibold text-gray-900">{{ $document->jenis_dokumen }}</span><span class="text-xs text-gray-400">Diunggah {{ \Illuminate\Support\Carbon::parse($document->tanggal_unggah)->locale('id')->translatedFormat('d M Y') }}</span></li>
                @empty
                    <li class="py-3 text-sm text-gray-400">Belum ada dokumen.</li>
                @endforelse
            </ul>
        </section>
    @endif
</div>
@endsection
