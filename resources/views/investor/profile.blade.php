@extends('layouts.investor')

@section('title', 'Profil Saya — UMatch')

@php
    use App\Http\Requests\Investor\UpdateInvestorInvestmentProfileRequest as InvestmentRules;

    $cardClass = 'rounded-2xl border border-emerald-100/70 bg-white/90 p-5 shadow-[0_2px_14px_rgba(6,78,59,0.05)] sm:p-6';
    $labelClass = 'block text-sm font-semibold text-slate-700';
    $inputClass = 'mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 read-only:bg-slate-50 read-only:text-slate-500 disabled:bg-slate-50 disabled:text-slate-400';
    $primaryButton = 'inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-300 disabled:cursor-not-allowed disabled:opacity-60';
    $secondaryButton = 'inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-200';
    $tabs = [
        'data' => ['Data Pribadi', 'user'],
        'investasi' => ['Profil Investasi', 'briefcase'],
        'keamanan' => ['Keamanan Akun', 'lock'],
        'aktivitas' => ['Aktivitas', 'clipboard'],
    ];
    $rupiah = fn (float|int|string|null $amount): string => 'Rp '.number_format((float) $amount, 0, ',', '.');
    $initial = mb_strtoupper(mb_substr($user->nama, 0, 1));
    $offerStatuses = \App\Models\InvestmentOffer::STATUSES;
    $paymentStatuses = [
        'pending' => ['label' => 'Menunggu', 'class' => 'bg-amber-50 text-amber-700'],
        'berhasil' => ['label' => 'Berhasil', 'class' => 'bg-emerald-50 text-emerald-700'],
        'gagal' => ['label' => 'Gagal', 'class' => 'bg-red-50 text-red-600'],
        'kedaluwarsa' => ['label' => 'Kedaluwarsa', 'class' => 'bg-slate-100 text-slate-600'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'bg-slate-100 text-slate-600'],
    ];
    $riskDescriptions = [
        'Konservatif' => 'Mengutamakan keamanan modal dan siap dengan imbal hasil yang lebih kecil.',
        'Moderat' => 'Menyeimbangkan risiko dan imbal hasil.',
        'Agresif' => 'Siap menanggung risiko lebih tinggi demi peluang imbal hasil lebih besar.',
    ];
    $percent = $completion['percent'];
@endphp

@section('content')
<div class="mx-auto max-w-6xl space-y-6" data-profile-page>
    <section class="flex flex-col gap-1">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Profil Saya</h1>
        <p class="text-sm text-slate-500">Kelola data pribadi dan preferensi investasi Anda</p>
    </section>

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="font-bold">Perubahan belum tersimpan. Periksa isian berikut:</p>
            <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Ringkasan profil --}}
    <section class="{{ $cardClass }}" aria-label="Ringkasan profil">
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] lg:items-center">
            <div class="flex items-center gap-4 sm:gap-5">
                <span class="relative grid size-20 shrink-0 place-items-center overflow-hidden rounded-full bg-emerald-700 text-3xl font-extrabold text-white ring-4 ring-emerald-100 sm:size-24">
                    {{ $initial }}
                    @if ($photoUrl)
                        <img src="{{ $photoUrl }}" alt="Foto profil {{ $user->nama }}" class="absolute inset-0 size-full object-cover" referrerpolicy="no-referrer" onerror="this.hidden=true">
                    @endif
                </span>
                <div class="min-w-0">
                    <h2 class="truncate text-xl font-extrabold text-slate-900">{{ $user->nama }}</h2>
                    <p class="truncate text-sm text-slate-600">{{ $user->email }}</p>
                    <p class="mt-0.5 text-sm text-slate-500">{{ $maskedPhone ?? 'Nomor HP belum diisi' }}</p>
                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-xs font-bold">
                        @if ($profile?->jenis_investor)<span class="rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-800">{{ $profile->jenis_investor }}</span>@endif
                        @if ($profile?->tingkat_risiko)<span class="rounded-full bg-amber-50 px-2.5 py-1 text-amber-800">Risiko {{ $profile->tingkat_risiko }}</span>@endif
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-600">Bergabung {{ $user->created_at?->locale('id')->translatedFormat('d M Y') ?? '-' }}</span>
                    </div>
                    <a href="{{ route('investor.profile', ['tab' => 'data']) }}" data-tab="data" class="{{ $secondaryButton }} mt-3 !px-3.5 !py-2 text-xs"><x-icon name="user" size="14" />Edit Profil</a>
                </div>
            </div>

            <div class="rounded-2xl bg-emerald-50/70 p-4">
                <div class="flex items-end justify-between gap-3">
                    <p class="text-sm font-bold text-emerald-900">Kelengkapan Profil {{ $percent }}%</p>
                    <p class="text-xs text-emerald-800">{{ $percent >= 100 ? 'Lengkap' : 'Belum lengkap' }}</p>
                </div>
                <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-white" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="Kelengkapan profil"><div class="h-full rounded-full bg-emerald-600 transition-all" style="width: {{ $percent }}%"></div></div>
                @if ($completion['tips'] !== [])
                    <p class="mt-3 text-xs leading-5 text-emerald-900">{{ $completion['tips'][0]['message'] }}</p>
                    <a href="{{ route('investor.profile', ['tab' => $completion['tips'][0]['tab']]) }}" data-tab="{{ $completion['tips'][0]['tab'] }}" class="mt-2.5 inline-flex items-center gap-1.5 text-xs font-bold text-emerald-800 hover:underline">Lengkapi Sekarang <x-icon name="arrow-right" size="14" /></a>
                @else
                    <p class="mt-3 text-xs leading-5 text-emerald-900">Seluruh data profil sudah terisi.</p>
                @endif
            </div>
        </div>

        <dl class="mt-5 grid grid-cols-2 gap-3 border-t border-emerald-100 pt-5 lg:grid-cols-4">
            <div class="rounded-xl bg-slate-50 px-4 py-3"><dt class="text-xs text-slate-500">Total tawaran</dt><dd class="mt-1 text-lg font-extrabold text-slate-900">{{ number_format($stats['offers'], 0, ',', '.') }}</dd></div>
            <div class="rounded-xl bg-slate-50 px-4 py-3"><dt class="text-xs text-slate-500">Tawaran diterima</dt><dd class="mt-1 text-lg font-extrabold text-slate-900">{{ number_format($stats['accepted'], 0, ',', '.') }}</dd></div>
            <div class="rounded-xl bg-slate-50 px-4 py-3"><dt class="text-xs text-slate-500">Dana terinvestasi</dt><dd class="mt-1 break-words text-base font-extrabold text-slate-900 sm:text-lg">{{ $rupiah($stats['invested']) }}</dd></div>
            <div class="rounded-xl bg-slate-50 px-4 py-3"><dt class="text-xs text-slate-500">Investasi aktif</dt><dd class="mt-1 text-lg font-extrabold text-slate-900">{{ number_format($stats['active'], 0, ',', '.') }}</dd></div>
        </dl>
    </section>

    {{-- Navigasi tab --}}
    <nav class="grid grid-cols-2 gap-2 rounded-2xl border border-emerald-100/70 bg-white/80 p-1.5 sm:grid-cols-4" role="tablist" aria-label="Bagian profil">
        @foreach ($tabs as $key => [$label, $icon])
            <a href="{{ route('investor.profile', ['tab' => $key]) }}" data-tab="{{ $key }}" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
               class="flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-sm font-bold transition duration-200 focus:outline-none focus:ring-2 focus:ring-emerald-300 {{ $tab === $key ? 'bg-emerald-700 text-white shadow-sm' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-800' }}"
               data-active-class="bg-emerald-700 text-white shadow-sm" data-idle-class="text-slate-600 hover:bg-emerald-50 hover:text-emerald-800">
                <x-icon name="{{ $icon }}" size="17" /><span class="truncate">{{ $label }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Tab: Data Pribadi --}}
    <section id="panel-data" data-tab-panel="data" role="tabpanel" aria-labelledby="tab-data" class="grid gap-6 lg:grid-cols-[320px_minmax(0,1fr)]" @if ($tab !== 'data') hidden @endif>
        <div class="{{ $cardClass }} h-fit space-y-4">
            <h2 class="text-base font-extrabold text-slate-900">Foto Profil</h2>
            <form method="POST" action="{{ route('investor.profile.photo.update') }}" enctype="multipart/form-data" data-loading-form data-photo-form class="space-y-3">
                @csrf
                <label data-dropzone for="foto" class="flex cursor-pointer flex-col items-center gap-3 rounded-2xl border-2 border-dashed border-emerald-200 bg-emerald-50/40 px-4 py-6 text-center transition hover:border-emerald-400 hover:bg-emerald-50">
                    <span class="relative grid size-28 place-items-center overflow-hidden rounded-full bg-emerald-700 text-4xl font-extrabold text-white ring-4 ring-white">
                        {{ $initial }}
                        @if ($photoUrl)<img src="{{ $photoUrl }}" alt="Foto profil saat ini" data-photo-preview class="absolute inset-0 size-full object-cover" referrerpolicy="no-referrer" onerror="this.hidden=true">@else<img alt="Pratinjau foto baru" data-photo-preview hidden class="absolute inset-0 size-full object-cover">@endif
                    </span>
                    <span class="text-sm font-bold text-emerald-900"><x-icon name="upload" size="16" class="mr-1 inline" />Pilih atau tarik foto ke sini</span>
                    <span class="text-xs text-slate-500">JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</span>
                    <input id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="sr-only" data-photo-input>
                </label>
                @error('foto')<p role="alert" class="text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                <p class="text-xs font-semibold text-emerald-800" data-photo-filename hidden></p>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="{{ $primaryButton }}" hidden data-photo-save data-loading-text="Mengunggah..."><x-icon name="check" size="16" />Simpan Foto</button>
                    <button type="button" class="{{ $secondaryButton }}" hidden data-photo-cancel>Batalkan</button>
                </div>
            </form>
            @if ($photoUrl)
                <form method="POST" action="{{ route('investor.profile.photo.destroy') }}" data-confirm="Foto profil akan dihapus dan diganti dengan {{ $hasUploadedPhoto && filled($user->google_avatar) ? 'foto akun Google' : 'inisial nama' }}." data-confirm-title="Hapus foto profil?" data-confirm-label="Hapus Foto" data-loading-form>
                    @csrf @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-2 text-xs font-bold text-red-700 hover:underline" data-loading-text="Menghapus..."><x-icon name="trash" size="14" />Hapus foto</button>
                </form>
            @endif
            <p class="text-xs leading-5 text-slate-500">Foto ini adalah foto akun pribadi dan terpisah dari logo toko UMKM.</p>
        </div>

        <form method="POST" action="{{ route('investor.profile.update') }}" class="{{ $cardClass }} space-y-6" data-loading-form data-email-form data-original-email="{{ $user->email }}">
            @csrf @method('PUT')
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Data Pribadi</h2>
                <p class="mt-0.5 text-sm text-slate-500">Data ini hanya dapat dilihat oleh kamu.</p>
            </div>

            <fieldset class="grid gap-4 sm:grid-cols-2">
                <legend class="sr-only">Akun</legend>
                <label class="{{ $labelClass }} sm:col-span-2">Nama lengkap
                    <input name="nama" value="{{ old('nama', $user->nama) }}" maxlength="255" required autocomplete="name" class="{{ $inputClass }} @error('nama') border-red-400 @enderror">
                    @error('nama')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="{{ $labelClass }}">Email
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" required autocomplete="email" @readonly($usesGoogle) data-email-input class="{{ $inputClass }} @error('email') border-red-400 @enderror">
                    @if ($usesGoogle)<span class="mt-1 block text-xs font-normal text-slate-500">Email mengikuti akun Google.</span>@endif
                    @error('email')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="{{ $labelClass }}">Nomor HP
                    <input type="tel" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" maxlength="20" required autocomplete="tel" inputmode="tel" class="{{ $inputClass }} @error('no_hp') border-red-400 @enderror">
                    @error('no_hp')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                </label>
                @if (! $usesGoogle)
                    <label class="{{ $labelClass }} sm:col-span-2" data-password-field @unless ($errors->has('current_password')) hidden @endunless>Password saat ini
                        <input type="password" name="current_password" autocomplete="current-password" class="{{ $inputClass }} @error('current_password') border-red-400 @enderror">
                        <span class="mt-1 block text-xs font-normal text-slate-500">Diperlukan untuk mengonfirmasi perubahan email.</span>
                        @error('current_password')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                @endif
            </fieldset>

            @if ($profile)
                <fieldset class="grid gap-4 border-t border-slate-100 pt-6 sm:grid-cols-2">
                    <legend class="sr-only">Identitas</legend>
                    <label class="{{ $labelClass }} sm:col-span-2">NIK
                        <input name="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="16" pattern="[0-9]{16}" autocomplete="off" placeholder="{{ $profile->maskedNik() ?? '16 digit NIK' }}" class="{{ $inputClass }} @error('nik') border-red-400 @enderror">
                        <span class="mt-1 block text-xs font-normal text-slate-500">{{ $profile->maskedNik() ? 'NIK tersimpan terenkripsi. Kosongkan jika tidak ingin mengubahnya.' : 'NIK disimpan terenkripsi dan tidak pernah ditampilkan utuh.' }}</span>
                        @error('nik')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="{{ $labelClass }}">Tempat lahir
                        <input name="tempat_lahir" value="{{ old('tempat_lahir', $profile->tempat_lahir) }}" maxlength="100" class="{{ $inputClass }} @error('tempat_lahir') border-red-400 @enderror">
                        @error('tempat_lahir')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="{{ $labelClass }}">Tanggal lahir
                        <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $profile->tanggal_lahir?->format('Y-m-d')) }}" min="1900-01-02" max="{{ now()->subYears(\App\Http\Requests\Investor\UpdateInvestorPersonalRequest::MINIMUM_AGE)->toDateString() }}" class="{{ $inputClass }} @error('tanggal_lahir') border-red-400 @enderror">
                        @error('tanggal_lahir')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="{{ $labelClass }}">Jenis kelamin
                        <select name="jenis_kelamin" class="{{ $inputClass }}">
                            <option value="">Pilih jenis kelamin</option>
                            @foreach (['Laki-laki', 'Perempuan'] as $option)<option value="{{ $option }}" @selected(old('jenis_kelamin', $profile->jenis_kelamin) === $option)>{{ $option }}</option>@endforeach
                        </select>
                        @error('jenis_kelamin')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="{{ $labelClass }}">Kewarganegaraan
                        <select name="kewarganegaraan" class="{{ $inputClass }}">
                            <option value="">Pilih kewarganegaraan</option>
                            @foreach (['WNI' => 'Warga Negara Indonesia (WNI)', 'WNA' => 'Warga Negara Asing (WNA)'] as $value => $text)<option value="{{ $value }}" @selected(old('kewarganegaraan', $profile->kewarganegaraan) === $value)>{{ $text }}</option>@endforeach
                        </select>
                        @error('kewarganegaraan')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                </fieldset>

                <fieldset class="grid gap-4 border-t border-slate-100 pt-6 sm:grid-cols-2">
                    <legend class="sr-only">Alamat domisili</legend>
                    <p class="text-sm font-bold text-slate-800 sm:col-span-2">Alamat domisili</p>
                    @foreach ([['provinsi', 'Provinsi'], ['kota', 'Kota/kabupaten'], ['kecamatan', 'Kecamatan'], ['kelurahan', 'Kelurahan/desa']] as [$field, $text])
                        <label class="{{ $labelClass }}">{{ $text }}
                            <input name="{{ $field }}" value="{{ old($field, $profile->{$field}) }}" maxlength="100" class="{{ $inputClass }} @error($field) border-red-400 @enderror">
                            @error($field)<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </label>
                    @endforeach
                    <label class="{{ $labelClass }}">Kode pos
                        <input name="kode_pos" value="{{ old('kode_pos', $profile->kode_pos) }}" inputmode="numeric" maxlength="5" pattern="[0-9]{5}" class="{{ $inputClass }} @error('kode_pos') border-red-400 @enderror">
                        @error('kode_pos')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="{{ $labelClass }} sm:col-span-2">Alamat lengkap
                        <textarea name="alamat_lengkap" rows="3" maxlength="500" data-counter="alamat-counter" class="{{ $inputClass }} @error('alamat_lengkap') border-red-400 @enderror">{{ old('alamat_lengkap', $profile->alamat_lengkap) }}</textarea>
                        <span class="mt-1 flex justify-between text-xs font-normal text-slate-500"><span>Alamat tidak ditampilkan kepada UMKM atau Customer.</span><span id="alamat-counter" aria-live="polite">0/500</span></span>
                        @error('alamat_lengkap')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                </fieldset>
            @else
                <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Profil investor akun ini belum tersedia, sehingga data identitas dan alamat belum dapat diisi. Hubungi tim UMatch melalui Bantuan.</p>
            @endif

            <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-5">
                <a href="{{ route('investor.profile') }}" class="{{ $secondaryButton }}">Batalkan</a>
                <button type="submit" class="{{ $primaryButton }}" data-loading-text="Menyimpan...">Simpan Perubahan</button>
            </div>
        </form>
    </section>

    {{-- Tab: Profil Investasi --}}
    <section id="panel-investasi" data-tab-panel="investasi" role="tabpanel" aria-labelledby="tab-investasi" @if ($tab !== 'investasi') hidden @endif>
        @if ($profile)
            <form method="POST" action="{{ route('investor.profile.investment') }}" class="{{ $cardClass }} space-y-6" data-loading-form>
                @csrf @method('PATCH')
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Profil Investasi</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Penghasilan dan tujuan investasi bersifat pribadi dan tidak dibagikan kepada UMKM.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="{{ $labelClass }}">Jenis investor
                        <select name="jenis_investor" required class="{{ $inputClass }}">
                            @foreach (InvestmentRules::INVESTOR_TYPES as $option)<option value="{{ $option }}" @selected(old('jenis_investor', $profile->jenis_investor) === $option)>{{ $option }}</option>@endforeach
                        </select>
                        @error('jenis_investor')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="{{ $labelClass }}">Pekerjaan
                        <input name="pekerjaan" value="{{ old('pekerjaan', $profile->pekerjaan) }}" maxlength="255" required class="{{ $inputClass }} @error('pekerjaan') border-red-400 @enderror">
                        @error('pekerjaan')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="{{ $labelClass }}">Penghasilan per bulan (Rp)
                        <input type="number" name="penghasilan" min="0" step="0.01" inputmode="decimal" value="{{ old('penghasilan', $profile->penghasilan !== null ? (float) $profile->penghasilan : '') }}" required class="{{ $inputClass }} @error('penghasilan') border-red-400 @enderror">
                        @error('penghasilan')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="{{ $labelClass }}">Sumber dana
                        <select name="sumber_dana" class="{{ $inputClass }}">
                            <option value="">Pilih sumber dana</option>
                            @foreach (InvestmentRules::FUND_SOURCES as $option)<option value="{{ $option }}" @selected(old('sumber_dana', $profile->sumber_dana) === $option)>{{ $option }}</option>@endforeach
                        </select>
                        @error('sumber_dana')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                </div>

                <fieldset>
                    <legend class="{{ $labelClass }}">Profil risiko</legend>
                    <div class="mt-2 grid gap-3 md:grid-cols-3">
                        @foreach (InvestmentRules::RISK_LEVELS as $level)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white p-4 transition hover:border-emerald-300 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-emerald-300">
                                <input type="radio" name="tingkat_risiko" value="{{ $level }}" required @checked(old('tingkat_risiko', $profile->tingkat_risiko) === $level) class="mt-1 accent-emerald-700">
                                <span><span class="block text-sm font-bold text-slate-900">{{ $level }}</span><span class="mt-1 block text-xs leading-5 text-slate-600">{{ $riskDescriptions[$level] }}</span></span>
                            </label>
                        @endforeach
                    </div>
                    @error('tingkat_risiko')<p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                </fieldset>

                <label class="{{ $labelClass }}">Tujuan investasi
                    <textarea name="tujuan_investasi" rows="4" maxlength="5000" required data-counter="tujuan-counter" class="{{ $inputClass }} @error('tujuan_investasi') border-red-400 @enderror">{{ old('tujuan_investasi', $profile->tujuan_investasi) }}</textarea>
                    <span class="mt-1 block text-right text-xs font-normal text-slate-500" id="tujuan-counter" aria-live="polite">0/5000</span>
                    @error('tujuan_investasi')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                </label>
                <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-5">
                    <a href="{{ route('investor.profile', ['tab' => 'investasi']) }}" class="{{ $secondaryButton }}">Batalkan</a>
                    <button type="submit" class="{{ $primaryButton }}" data-loading-text="Menyimpan...">Simpan Perubahan</button>
                </div>
            </form>
        @else
            <div class="{{ $cardClass }}"><p class="text-sm text-slate-600">Profil investor akun ini belum tersedia. Hubungi tim UMatch melalui <a href="{{ route('investor.help') }}" class="font-bold text-emerald-800 hover:underline">Bantuan</a>.</p></div>
        @endif
    </section>

    {{-- Tab: Keamanan Akun --}}
    <section id="panel-keamanan" data-tab-panel="keamanan" role="tabpanel" aria-labelledby="tab-keamanan" class="grid gap-6 lg:grid-cols-2" @if ($tab !== 'keamanan') hidden @endif>
        <div class="{{ $cardClass }} space-y-5">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Ubah Password</h2>
                <p class="mt-0.5 text-sm text-slate-500">Gunakan minimal 6 karakter dan jangan bagikan password kepada siapa pun.</p>
            </div>
            @if ($usesGoogle)
                <p class="rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">Akun ini masuk dengan Google, jadi password dikelola melalui akun Google kamu.</p>
            @else
                <form method="POST" action="{{ route('investor.profile.password') }}" class="space-y-4" data-loading-form>
                    @csrf @method('PUT')
                    <label class="{{ $labelClass }}">Password saat ini
                        <input type="password" name="current_password" required autocomplete="current-password" class="{{ $inputClass }} @error('current_password') border-red-400 @enderror">
                        @error('current_password')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="{{ $labelClass }}">Password baru
                        <input type="password" name="password" required minlength="6" autocomplete="new-password" class="{{ $inputClass }} @error('password') border-red-400 @enderror">
                        @error('password')<span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                    <label class="{{ $labelClass }}">Konfirmasi password baru
                        <input type="password" name="password_confirmation" required minlength="6" autocomplete="new-password" class="{{ $inputClass }}">
                    </label>
                    <button type="submit" class="{{ $primaryButton }}" data-loading-text="Menyimpan...">Ubah Password</button>
                </form>
            @endif
        </div>
        <div class="{{ $cardClass }} h-fit space-y-4">
            <h2 class="text-base font-extrabold text-slate-900">Informasi Akun</h2>
            <dl class="grid gap-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Metode masuk</dt><dd class="font-bold text-slate-900">{{ $usesGoogle ? 'Google' : 'Email dan password' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Email akun</dt><dd class="truncate font-bold text-slate-900">{{ $user->email }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Status akun</dt><dd class="font-bold capitalize text-slate-900">{{ $user->status_akun }}</dd></div>
            </dl>
            <p class="border-t border-slate-100 pt-4 text-xs leading-5 text-slate-500">Data investasi dan transaksi harus tetap tersimpan, sehingga penonaktifan akun tidak dilakukan mandiri. Hubungi tim UMatch lewat <a href="{{ route('investor.help') }}" class="font-bold text-emerald-800 hover:underline">Bantuan</a> bila perlu.</p>
        </div>
    </section>

    {{-- Tab: Aktivitas --}}
    <section id="panel-aktivitas" data-tab-panel="aktivitas" role="tabpanel" aria-labelledby="tab-aktivitas" class="grid gap-6 lg:grid-cols-2" @if ($tab !== 'aktivitas') hidden @endif>
        <div class="{{ $cardClass }}">
            <div class="flex items-center justify-between gap-3"><h2 class="text-base font-extrabold text-slate-900">Tawaran Terbaru</h2><a href="{{ route('investor.offers') }}" class="text-xs font-bold text-emerald-800 hover:underline">Lihat semua</a></div>
            @forelse ($activity['offers'] as $offer)
                @php($badge = $offerStatuses[$offer->status_penawaran] ?? ['label' => ucfirst($offer->status_penawaran), 'class' => 'bg-gray-100 text-gray-600'])
                <div class="flex items-center justify-between gap-3 border-t border-slate-100 py-3 first:mt-3">
                    <div class="min-w-0"><p class="truncate text-sm font-bold text-slate-900">{{ $offer->umkmProfile?->nama_usaha ?? 'UMKM' }}</p><p class="text-xs text-slate-500">{{ $rupiah($offer->jumlah_penawaran) }} · {{ $offer->skema_investasi }}</p></div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                </div>
            @empty
                <p class="mt-4 rounded-xl bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">Belum ada tawaran. <a href="{{ route('investor.explore') }}" class="font-bold text-emerald-800 hover:underline">Jelajahi UMKM</a> untuk memulai.</p>
            @endforelse
        </div>
        <div class="{{ $cardClass }}">
            <div class="flex items-center justify-between gap-3"><h2 class="text-base font-extrabold text-slate-900">Pembayaran Investasi</h2><a href="{{ route('investor.portfolio') }}" class="text-xs font-bold text-emerald-800 hover:underline">Buka portofolio</a></div>
            @forelse ($activity['payments'] as $payment)
                @php($paymentBadge = $paymentStatuses[$payment->status_bayar] ?? ['label' => ucfirst($payment->status_bayar), 'class' => 'bg-slate-100 text-slate-600'])
                <div class="flex items-center justify-between gap-3 border-t border-slate-100 py-3 first:mt-3">
                    <div class="min-w-0"><p class="truncate text-sm font-bold text-slate-900">{{ $payment->offer?->umkmProfile?->nama_usaha ?? 'UMKM' }}</p><p class="text-xs text-slate-500">{{ $rupiah($payment->jumlah_bayar) }} · {{ $payment->dibuat_pada?->locale('id')->translatedFormat('d M Y') }}</p></div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $paymentBadge['class'] }}">{{ $paymentBadge['label'] }}</span>
                </div>
            @empty
                <p class="mt-4 rounded-xl bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">Belum ada pembayaran investasi.</p>
            @endforelse
        </div>
    </section>
</div>

<dialog data-confirm-dialog class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-emerald-100 bg-white p-0 shadow-2xl backdrop:bg-slate-900/40">
    <div class="space-y-3 p-6">
        <h2 class="text-lg font-extrabold text-slate-900" data-confirm-title>Konfirmasi perubahan</h2>
        <p class="text-sm leading-6 text-slate-600" data-confirm-message></p>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" class="{{ $secondaryButton }}" data-confirm-cancel>Batal</button>
            <button type="button" class="{{ $primaryButton }}" data-confirm-ok>Lanjutkan</button>
        </div>
    </div>
</dialog>
@endsection

@push('scripts')
<script>
(() => {
    const page = document.querySelector('[data-profile-page]');
    if (!page) return;

    // Tab
    const tabLinks = page.querySelectorAll('[data-tab]');
    const panels = page.querySelectorAll('[data-tab-panel]');
    const tabButtons = page.querySelectorAll('[role="tab"]');
    function showTab(name, pushState) {
        panels.forEach((panel) => { panel.hidden = panel.dataset.tabPanel !== name; });
        tabButtons.forEach((button) => {
            const active = button.dataset.tab === name;
            button.setAttribute('aria-selected', String(active));
            button.dataset.activeClass.split(' ').forEach((cls) => button.classList.toggle(cls, active));
            button.dataset.idleClass.split(' ').forEach((cls) => button.classList.toggle(cls, !active));
        });
        if (pushState) {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', name);
            history.replaceState(null, '', url);
        }
    }
    tabLinks.forEach((link) => link.addEventListener('click', (event) => {
        event.preventDefault();
        showTab(link.dataset.tab, true);
        page.querySelector('[role="tablist"]').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }));

    // Penghitung karakter
    page.querySelectorAll('textarea[data-counter]').forEach((textarea) => {
        const output = document.getElementById(textarea.dataset.counter);
        const update = () => { output.textContent = textarea.value.length + '/' + textarea.maxLength; };
        textarea.addEventListener('input', update);
        update();
    });

    // Konfirmasi dan status memuat pada form
    const dialog = document.querySelector('[data-confirm-dialog]');
    let pendingForm = null;
    function confirmMessage(form) {
        if (form.dataset.confirm) {
            return { title: form.dataset.confirmTitle, message: form.dataset.confirm, label: form.dataset.confirmLabel || 'Lanjutkan' };
        }
        const email = form.querySelector('[data-email-input]');
        if (email && !email.readOnly && email.value.trim() !== form.dataset.originalEmail) {
            return { title: 'Ubah email akun?', message: 'Email baru akan dipakai untuk masuk ke UMatch. Pastikan alamatnya benar dan password saat ini sudah diisi.', label: 'Ubah Email' };
        }
        return null;
    }
    page.querySelectorAll('[data-loading-form]').forEach((form) => form.addEventListener('submit', (event) => {
        const ask = form.dataset.confirmed ? null : confirmMessage(form);
        if (ask) {
            event.preventDefault();
            pendingForm = form;
            dialog.querySelector('[data-confirm-title]').textContent = ask.title;
            dialog.querySelector('[data-confirm-message]').textContent = ask.message;
            dialog.querySelector('[data-confirm-ok]').textContent = ask.label;
            dialog.showModal();
            return;
        }
        form.querySelectorAll('button[type="submit"]').forEach((button) => {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            if (button.dataset.loadingText) button.textContent = button.dataset.loadingText;
        });
    }));
    dialog.querySelector('[data-confirm-cancel]').addEventListener('click', () => { dialog.close(); pendingForm = null; });
    dialog.querySelector('[data-confirm-ok]').addEventListener('click', () => {
        dialog.close();
        if (pendingForm) { pendingForm.dataset.confirmed = '1'; pendingForm.requestSubmit(); }
    });

    // Kolom password muncul saat email diubah
    const emailForm = page.querySelector('[data-email-form]');
    const emailInput = emailForm?.querySelector('[data-email-input]');
    const passwordField = emailForm?.querySelector('[data-password-field]');
    emailInput?.addEventListener('input', () => {
        if (passwordField) passwordField.hidden = emailInput.value.trim() === emailForm.dataset.originalEmail;
    });

    // Unggah foto: pratinjau, validasi sisi klien, tarik dan lepas
    const photoForm = page.querySelector('[data-photo-form]');
    const photoInput = photoForm.querySelector('[data-photo-input]');
    const preview = photoForm.querySelector('[data-photo-preview]');
    const filename = photoForm.querySelector('[data-photo-filename]');
    const saveButton = photoForm.querySelector('[data-photo-save]');
    const cancelButton = photoForm.querySelector('[data-photo-cancel]');
    const dropzone = photoForm.querySelector('[data-dropzone]');
    const originalSrc = preview.getAttribute('src');
    const allowed = ['image/jpeg', 'image/png', 'image/webp'];
    function resetPhoto() {
        photoInput.value = '';
        filename.hidden = true;
        saveButton.hidden = true;
        cancelButton.hidden = true;
        if (originalSrc) { preview.src = originalSrc; preview.hidden = false; } else { preview.removeAttribute('src'); preview.hidden = true; }
    }
    function chooseFile(file) {
        if (!file) return;
        if (!allowed.includes(file.type)) { showToast('Format foto harus JPG, JPEG, PNG, atau WEBP.'); resetPhoto(); return; }
        if (file.size > 2 * 1024 * 1024) { showToast('Ukuran foto maksimal 2 MB.'); resetPhoto(); return; }
        preview.src = URL.createObjectURL(file);
        preview.hidden = false;
        filename.textContent = file.name;
        filename.hidden = false;
        saveButton.hidden = false;
        cancelButton.hidden = false;
    }
    photoInput.addEventListener('change', () => chooseFile(photoInput.files[0]));
    cancelButton.addEventListener('click', resetPhoto);
    ['dragenter', 'dragover'].forEach((type) => dropzone.addEventListener(type, (event) => { event.preventDefault(); dropzone.classList.add('border-emerald-500', 'bg-emerald-50'); }));
    ['dragleave', 'drop'].forEach((type) => dropzone.addEventListener(type, (event) => { event.preventDefault(); dropzone.classList.remove('border-emerald-500', 'bg-emerald-50'); }));
    dropzone.addEventListener('drop', (event) => {
        const file = event.dataTransfer.files[0];
        if (!file) return;
        const transfer = new DataTransfer();
        transfer.items.add(file);
        photoInput.files = transfer.files;
        chooseFile(file);
    });
})();
</script>
@endpush
