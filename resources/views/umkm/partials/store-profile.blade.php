@php
    $tabs=['info'=>'Informasi Toko','alamat'=>'Alamat & Lokasi','operasional'=>'Operasional','pembayaran'=>'Pembayaran'];
    $sectionData=$settings[$tab]??[];
@endphp
<style>
.store-fields label{display:block;font-size:.875rem;font-weight:600;color:#334155}.store-fields input:not([type=checkbox]):not([type=hidden]),.store-fields textarea,.store-fields select{width:100%;margin-top:.35rem;padding:.65rem;border:1px solid #cbd5e1;border-radius:.65rem;background:white;color:#0f172a}.store-fields :is(input,textarea,select):focus-visible{outline:2px solid #059669}.store-fields output{display:block;text-align:right;color:#64748b;font-size:.75rem}
</style>
<section class="overflow-hidden rounded-3xl border border-emerald-100 bg-white/95 shadow-sm">
    <div class="relative aspect-[4/1] w-full bg-gradient-to-r from-emerald-900 via-emerald-700 to-teal-400">
        @if ($settings['banner']??null)<img src="{{ Storage::disk(config('filesystems.store_media'))->url($settings['banner']) }}" class="absolute inset-0 h-full w-full object-cover object-center" alt="" onerror="this.hidden=true">@endif
    </div>
    <div class="grid gap-5 p-5 md:grid-cols-[1fr_auto]">
        <div class="flex min-w-0 gap-4"><x-store-logo :store="$profile" class="size-16 text-2xl"/><div class="min-w-0">
            <h2 class="break-words text-xl font-bold">{{ $profile->nama_usaha }}</h2><p>{{ $profile->user->nama }} · {{ $profile->kategori_usaha }}</p>
            <p class="text-sm text-slate-600">{{ $settings['alamat']['kota']??'Lokasi belum diisi' }} · {{ $settings['operasional']['status']??'Buka' }}</p>
            @if($profile->user->created_at)<small>Bergabung {{ $profile->user->created_at->format('d/m/Y') }}</small>@endif
        </div></div>
        <div class="flex flex-wrap items-center gap-4 text-sm font-bold text-emerald-800"><a href="{{ route('umkm.store',['tab'=>'info']) }}#store-form">Edit profil</a><a href="{{ route('umkm.store.preview') }}">Lihat toko →</a></div>
        <div><strong>Kelengkapan profil {{ $completion }}%</strong><progress class="block w-full accent-emerald-600" value="{{ $completion }}" max="100"></progress>
        @if ($missing)<a class="text-sm text-emerald-800" href="{{ route('umkm.store',['tab'=>$missing[0]]) }}#store-form">Lengkapi sekarang: {{ $tabs[$missing[0]] }}</a>@endif</div>
        <p class="text-sm">{{ $activeProducts }} produk aktif · {{ $sold }} terjual<br>Rating: belum ada · 0 ulasan</p>
    </div>
</section>
@php
    $verifStatus = strtolower((string) $profile->status_verifikasi);
    $verifMeta = match ($verifStatus) {
        'verified', 'terverifikasi', 'approved', 'disetujui' => ['Approved (Terverifikasi)', 'border-emerald-200 bg-emerald-50 text-emerald-800'],
        'rejected', 'ditolak' => ['Rejected (Ditolak)', 'border-rose-200 bg-rose-50 text-rose-800'],
        'revision_required', 'perlu_perbaikan' => ['Revision Required (Perlu Perbaikan)', 'border-amber-200 bg-amber-50 text-amber-800'],
        'under_review', 'sedang_ditinjau' => ['Under Review (Sedang Ditinjau)', 'border-blue-200 bg-blue-50 text-blue-800'],
        default => ['Pending (Menunggu Verifikasi)', 'border-slate-200 bg-slate-50 text-slate-700'],
    };
@endphp
<section class="rounded-2xl border p-4 {{ $verifMeta[1] }}">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm font-bold">Status Verifikasi Bisnis: {{ $verifMeta[0] }}</p>
    </div>
    @if (filled($profile->catatan_verifikasi))
        <p class="mt-1.5 text-sm">Catatan Admin: {{ $profile->catatan_verifikasi }}</p>
    @endif
    @if (in_array($verifStatus, ['revision_required', 'perlu_perbaikan'], true))
        <form method="POST" action="{{ route('umkm.store.verification.resubmit') }}" enctype="multipart/form-data" class="mt-3 flex flex-col gap-3 border-t border-amber-200/70 pt-3 sm:flex-row sm:items-end">
            @csrf
            <label class="flex-1 text-xs font-semibold">Jenis Dokumen<input type="text" name="jenis_dokumen" required value="NIB / Dokumen Legalitas" class="mt-1 w-full rounded-xl border border-amber-200 bg-white px-3 py-2 text-sm text-slate-900"></label>
            <label class="flex-1 text-xs font-semibold">Unggah Dokumen Perbaikan (PDF/JPG/PNG)<input type="file" name="dokumen_usaha" accept=".pdf,.jpg,.jpeg,.png" required class="mt-1 w-full rounded-xl border border-amber-200 bg-white px-3 py-1.5 text-xs text-slate-900"></label>
            <button type="submit" class="rounded-xl bg-amber-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-amber-700">Kirim Ulang Verifikasi</button>
        </form>
    @endif
</section>
<nav class="flex flex-wrap gap-2" aria-label="Pengaturan toko">@foreach ($tabs as $key=>$label)
<a href="{{ route('umkm.store',['tab'=>$key]) }}" @if($key===$tab) aria-current="page" @endif class="rounded-xl px-4 py-2 text-sm font-bold {{ $key===$tab?'bg-emerald-700 text-white':'bg-white text-slate-700' }}">{{ $label }}</a>@endforeach</nav>
<form id="store-form" method="POST" action="{{ route('umkm.store.settings',$tab) }}" enctype="multipart/form-data" class="store-fields rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm" onsubmit="if(this.dataset.confirm && !confirm(this.dataset.confirm))return false;const btn=this.querySelector('button[type=submit]');btn.disabled=true;btn.textContent='Menyimpan…'" @if($tab==='pembayaran') data-confirm="Simpan perubahan {{ $tabs[$tab] }}?" @endif>
@csrf @method('PUT')
<h2 class="mb-4 text-lg font-bold">{{ $tabs[$tab] }}</h2>
@if ($errors->any())<div role="alert" class="mb-4 rounded-xl bg-red-50 p-3 text-red-800">{{ $errors->first() }}</div>@endif
<div class="grid gap-4 md:grid-cols-2">
@if ($tab==='info')
@foreach (['logo' => 10, 'banner' => 2] as $key => $limit)
<label>{{ ucfirst($key) }} ({{ $limit }} MB)
    @if ($key === 'banner')
        <span class="block text-sm text-slate-600">Rekomendasi: 1600 × 400 px (4:1). JPG, PNG, atau WebP, maksimal 2 MB.</span>
    @endif
    <input type="file" name="{{ $key }}" data-image-limit="{{ $limit }}" accept="image/jpeg,image/png,image/webp">
    <small aria-live="polite" class="text-red-700"></small>
    <img hidden alt="Pratinjau {{ $key }}" class="mt-2 rounded {{ $key === 'banner' ? 'aspect-[4/1] w-full bg-emerald-50 object-contain' : 'h-16 object-cover' }}">
    @if($settings[$key]??null)<input type="checkbox" name="hapus_{{ $key }}" value="1"> Hapus gambar @endif
</label>
@endforeach
<fieldset id="banner-crop" hidden class="min-w-0 rounded-xl border border-emerald-100 bg-emerald-50/50 p-4 md:col-span-2">
    <legend class="px-2 font-bold text-emerald-900">Atur potongan banner</legend>
    <canvas width="1600" height="400" class="block aspect-[4/1] w-full rounded-lg" aria-label="Pratinjau potongan banner"></canvas>
    <div class="mt-3 grid gap-3 sm:grid-cols-3">
        <label>Perbesar<input type="range" data-axis="zoom" min="1" max="3" step="0.01" value="1"></label>
        <label>Posisi horizontal<input type="range" data-axis="x" min="0" max="100" value="50"></label>
        <label>Posisi vertikal<input type="range" data-axis="y" min="0" max="100" value="50"></label>
    </div>
</fieldset>
<script>
document.querySelectorAll('[data-image-limit]').forEach(input => {
    input.addEventListener('change', () => {
        const file = input.files[0];
        const limit = Number(input.dataset.imageLimit);
        const message = file && file.size > limit * 1024 * 1024
            ? 'Ukuran ' + input.name + ' melebihi ' + limit + ' MB. Pilih gambar yang lebih kecil.'
            : '';
        input.setCustomValidity(message);
        input.nextElementSibling.textContent = message;
        const preview = input.parentElement.querySelector('img');
        if (preview.hasAttribute('src')) URL.revokeObjectURL(preview.src);
        preview.removeAttribute('src');
        preview.hidden = !file || Boolean(message);
        if (input.name !== 'banner') {
            if (!preview.hidden) preview.src = URL.createObjectURL(file);
            return;
        }
        preview.hidden = true;
        const editor = document.querySelector('#banner-crop');
        editor.hidden = true;
        if (!file || message) return;
        input.setCustomValidity('Tunggu hingga pratinjau banner siap.');
        preview.onload = () => {
            if (file !== input.files[0]) return;
            editor.querySelectorAll('input').forEach(control => control.value = control.defaultValue);
            editor.hidden = false;
            input.setCustomValidity('');
            editor.dispatchEvent(new Event('input'));
        };
        preview.onerror = () => {
            input.setCustomValidity('Gambar banner tidak dapat dibaca.');
            input.nextElementSibling.textContent = input.validationMessage;
        };
        preview.src = URL.createObjectURL(file);
    });
});
{
    const editor = document.querySelector('#banner-crop');
    const canvas = editor.querySelector('canvas');
    const source = document.querySelector('[name="banner"]').parentElement.querySelector('img');
    const zoom = editor.querySelector('[data-axis="zoom"]');
    const horizontal = editor.querySelector('[data-axis="x"]');
    const vertical = editor.querySelector('[data-axis="y"]');
    editor.addEventListener('input', () => {
        const scale = Math.max(canvas.width / source.naturalWidth, canvas.height / source.naturalHeight) * zoom.valueAsNumber;
        const width = canvas.width / scale;
        const height = canvas.height / scale;
        const left = (source.naturalWidth - width) * horizontal.valueAsNumber / 100;
        const top = (source.naturalHeight - height) * vertical.valueAsNumber / 100;
        const context = canvas.getContext('2d');
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(source, left, top, width, height, 0, 0, canvas.width, canvas.height);
    });
    editor.form.addEventListener('formdata', event => {
        if (editor.hidden) return;
        const encoded = canvas.toDataURL('image/jpeg', 0.9).split(',')[1];
        const bytes = Uint8Array.from(atob(encoded), character => character.charCodeAt(0));
        event.formData.set('banner', new Blob([bytes], {type: 'image/jpeg'}), 'banner.jpg');
    });
}
</script>
<label>Nama toko<input type="text" name="nama_usaha" value="{{ old('nama_usaha', $sectionData['nama_usaha'] ?? $profile->nama_usaha) }}">@error('nama_usaha')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Kategori usaha<select name="kategori_usaha">@foreach ($categories as $option)<option @selected(old('kategori_usaha', $sectionData['kategori_usaha'] ?? $profile->kategori_usaha) == $option)>{{ $option }}</option>@endforeach</select>@error('kategori_usaha')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Deskripsi<textarea name="deskripsi" maxlength="5000" oninput="this.nextElementSibling.value=this.value.length+' / 5000'">{{ old('deskripsi', $sectionData['deskripsi'] ?? $profile->deskripsi) }}</textarea><output>{{ mb_strlen(old('deskripsi',$profile->deskripsi ?? '')) }} / 5000</output>@error('deskripsi')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Tahun berdiri<input type="number" name="tahun" value="{{ old('tahun', $sectionData['tahun'] ?? $profile->tahun) }}">@error('tahun')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Skala usaha<select name="skala">@foreach (['','Mikro','Kecil','Menengah'] as $option)<option @selected(old('skala', $sectionData['skala'] ?? $profile->skala) == $option)>{{ $option }}</option>@endforeach</select>@error('skala')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>WhatsApp bisnis<input type="tel" name="kontak_usaha" value="{{ old('kontak_usaha', $sectionData['kontak_usaha'] ?? $profile->kontak_usaha) }}">@error('kontak_usaha')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Email bisnis<input type="email" name="email" value="{{ old('email', $sectionData['email'] ?? $profile->email) }}">@error('email')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Instagram<input type="text" name="instagram" value="{{ old('instagram', $sectionData['instagram'] ?? $profile->instagram) }}">@error('instagram')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Website<input type="url" name="website" value="{{ old('website', $sectionData['website'] ?? $profile->website) }}">@error('website')<small class="text-red-700">{{ $message }}</small>@enderror</label>
@elseif ($tab==='alamat')
<label>Provinsi<input type="text" name="provinsi" value="{{ old('provinsi', $sectionData['provinsi'] ?? $profile->provinsi) }}">@error('provinsi')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Kabupaten/kota<input type="text" name="kota" value="{{ old('kota', $sectionData['kota'] ?? $profile->kota) }}">@error('kota')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Kecamatan<input type="text" name="kecamatan" value="{{ old('kecamatan', $sectionData['kecamatan'] ?? $profile->kecamatan) }}">@error('kecamatan')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Desa/kelurahan<input type="text" name="kelurahan" value="{{ old('kelurahan', $sectionData['kelurahan'] ?? $profile->kelurahan) }}">@error('kelurahan')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Kode pos<input type="text" name="kode_pos" value="{{ old('kode_pos', $sectionData['kode_pos'] ?? $profile->kode_pos) }}">@error('kode_pos')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Alamat lengkap<textarea name="alamat_usaha" >{{ old('alamat_usaha', $sectionData['alamat_usaha'] ?? $profile->alamat_usaha) }}</textarea>@error('alamat_usaha')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Patokan lokasi<input type="text" name="patokan" value="{{ old('patokan', $sectionData['patokan'] ?? $profile->patokan) }}">@error('patokan')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Latitude<input type="text" name="lat" value="{{ old('lat', $sectionData['lat'] ?? $profile->lat) }}">@error('lat')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Longitude<input type="text" name="lng" value="{{ old('lng', $sectionData['lng'] ?? $profile->lng) }}">@error('lng')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Tautan Google Maps<input type="url" name="maps" value="{{ old('maps', $sectionData['maps'] ?? $profile->maps) }}">@error('maps')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Alamat pengambilan<input type="text" name="pickup" value="{{ old('pickup', $sectionData['pickup'] ?? $profile->pickup) }}">@error('pickup')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label><input type="hidden" name="pickup_sama" value="0"><input type="checkbox" value="1" name="pickup_sama" @checked(old('pickup_sama', $sectionData['pickup_sama'] ?? true))> Gunakan alamat toko sebagai alamat pengambilan produk</label>
<label><input type="hidden" name="lokasi_publik" value="0"><input type="checkbox" value="1" name="lokasi_publik" @checked(old('lokasi_publik', $sectionData['lokasi_publik'] ?? false))> Tampilkan kota dan provinsi kepada publik</label>
@elseif ($tab==='operasional')
<label>Status toko<select name="status">@foreach (['Buka','Tutup','Libur'] as $option)<option @selected(old('status', $sectionData['status'] ?? $profile->status) == $option)>{{ $option }}</option>@endforeach</select>@error('status')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Zona waktu<select name="zona">@foreach (['Asia/Jakarta','Asia/Makassar','Asia/Jayapura'] as $option)<option @selected(old('zona', $sectionData['zona'] ?? $profile->zona) == $option)>{{ $option }}</option>@endforeach</select>@error('zona')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Pemenuhan pesanan<select name="pemenuhan">@foreach (['delivery','pickup','keduanya'] as $option)<option @selected(old('pemenuhan', $sectionData['pemenuhan'] ?? $profile->pemenuhan) == $option)>{{ $option }}</option>@endforeach</select>@error('pemenuhan')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Estimasi pemrosesan<input type="text" name="estimasi" value="{{ old('estimasi', $sectionData['estimasi'] ?? $profile->estimasi) }}">@error('estimasi')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Jangkauan pengiriman<input type="text" name="jangkauan" value="{{ old('jangkauan', $sectionData['jangkauan'] ?? $profile->jangkauan) }}">@error('jangkauan')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Minimum pembelian (Rp)<input type="number" name="minimum" value="{{ old('minimum', $sectionData['minimum'] ?? $profile->minimum ?? 0) }}">@error('minimum')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Ongkir internal (Rp)<input type="number" name="ongkir" value="{{ old('ongkir', $sectionData['ongkir'] ?? $profile->ongkir ?? 0) }}">@error('ongkir')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Kebijakan pembatalan<textarea name="pembatalan" >{{ old('pembatalan', $sectionData['pembatalan'] ?? $profile->pembatalan) }}</textarea>@error('pembatalan')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Kebijakan pengembalian<textarea name="pengembalian" >{{ old('pengembalian', $sectionData['pengembalian'] ?? $profile->pengembalian) }}</textarea>@error('pengembalian')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<fieldset class="md:col-span-2"><legend class="font-bold">Jam operasional</legend>
@foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $day)
<div class="grid grid-cols-3 items-center gap-2" data-day><label><input type="hidden" name="jam[{{ $day }}][aktif]" value="0"><input type="checkbox" name="jam[{{ $day }}][aktif]" value="1" @checked(old("jam.$day.aktif",$sectionData['jam'][$day]['aktif']??false))> {{ $day }}</label>
@foreach(['buka','tutup'] as $time)<input aria-label="{{ $day }} {{ $time }}" type="time" name="jam[{{ $day }}][{{ $time }}]" value="{{ old('jam.'.$day.'.'.$time,$sectionData['jam'][$day][$time]??'') }}">@endforeach</div>@endforeach
<button type="button" class="mt-3 text-sm font-bold text-emerald-800" onclick="const rows=this.parentElement.querySelectorAll('[data-day]');for(const row of Array.from(rows).slice(1)){row.querySelector('[type=checkbox]').checked=rows[0].querySelector('[type=checkbox]').checked;row.querySelectorAll('[type=time]').forEach((el,i)=>el.value=rows[0].querySelectorAll('[type=time]')[i].value)}">Terapkan jam Senin ke semua hari</button></fieldset>
@elseif ($tab==='pembayaran')
<div class="md:col-span-2 rounded-xl bg-emerald-50 p-4"><strong>Midtrans Snap · Sandbox</strong><p>{{ config('services.midtrans.server_key') && !config('services.midtrans.production')?'Kunci dikonfigurasi; kanal tersedia ditampilkan oleh Snap.':'Gateway belum siap.' }}</p><p>Penjualan Rp {{ number_format($revenue,0,',','.') }} · Saldo internal Rp {{ number_format($balance,0,',','.') }} · {{ $paidCount }} berhasil · {{ $pendingCount }} pending</p><a href="{{ route('umkm.finance') }}" class="font-bold text-emerald-800">Riwayat keuangan →</a></div>
<p class="md:col-span-2">Rekening opsional. Tidak ada pencairan dana. @if($bank=$profile->bank_details){{ $bank['bank'] }} · ********{{ substr($bank['nomor'],-4) }} · Belum diverifikasi @endif</p>
<label class="md:col-span-2"><input type="checkbox" name="dipahami" value="1" @checked($sectionData['dipahami']??false)> Saya memahami bahwa saldo Sandbox adalah simulasi, bukan dana yang dicairkan.</label>
<label>Nama bank<input type="text" name="bank" value="{{ old('bank', $sectionData['bank'] ?? $profile->bank) }}">@error('bank')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Nomor rekening<input type="text" name="nomor" autocomplete="off" inputmode="numeric">@error('nomor')<small class="text-red-700">{{ $message }}</small>@enderror</label>
<label>Nama pemilik rekening<input type="text" name="pemilik" value="{{ old('pemilik', $sectionData['pemilik'] ?? $profile->pemilik) }}">@error('pemilik')<small class="text-red-700">{{ $message }}</small>@enderror</label>
@endif
</div><div class="mt-6 flex flex-wrap justify-end gap-3"><a href="{{ route('umkm.store',['tab'=>$tab]) }}" class="rounded-xl border px-4 py-2">Batalkan</a><button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2 font-bold text-white disabled:opacity-50">Simpan perubahan</button></div></form>
@if(session('success') || $errors->any())
<script>document.addEventListener('DOMContentLoaded',()=>showToast(@js(session('success') ?: $errors->first())))</script>
@endif

<form method="POST" action="{{ route('umkm.store.funding') }}" class="store-fields space-y-3 rounded-2xl border border-emerald-100 bg-white/95 p-5">
    @csrf @method('PATCH')
    <h2 class="font-bold">Status Pendanaan</h2>
    <input type="hidden" name="terima_investasi" value="0">
    <label><input type="checkbox" name="terima_investasi" value="1" @checked($profile->terima_investasi)> Terima tawaran baru</label>
    <label>Target pendanaan total (Rp)<input type="number" name="target_pendanaan" min="1000000" value="{{ old('target_pendanaan', $profile->target_pendanaan) }}"></label>
    @error('target_pendanaan')<p class="text-red-700">{{ $message }}</p>@enderror
    <button class="rounded-xl bg-emerald-700 px-4 py-2 text-white">Simpan pendanaan</button>
</form>
