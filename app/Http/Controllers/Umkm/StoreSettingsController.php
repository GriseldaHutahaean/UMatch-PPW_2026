<?php

namespace App\Http\Controllers\Umkm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Umkm\UpdateStoreSettingsRequest;
use App\Models\UmkmDocument;
use App\Services\Admin\AdminNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StoreSettingsController extends Controller
{
    public function show(Request $request): View
    {
        $profile = $request->user()->umkmProfile()->with('user')->firstOrFail();
        $settings = $profile->store_settings ?? [];
        $payments = DB::table('payments')->join('orders', 'orders.order_id', '=', 'payments.order_id')->where('orders.umkm_profile_id', $profile->getKey());
        $paid = (clone $payments)->where('status_bayar', 'berhasil')->whereNotIn('status_pesanan', ['dibatalkan', 'cancelled']);
        $section = $request->query('tab', 'info');
        abort_unless(in_array($section, ['info', 'alamat', 'operasional', 'pembayaran'], true), 404);
        $groups = [
            'info' => [45, [$profile->nama_usaha, $profile->kategori_usaha, $profile->deskripsi, $settings['info']['email'] ?? null, $profile->kontak_usaha]],
            'alamat' => [25, [$profile->alamat_usaha, ...Arr::only(array_replace(array_fill_keys(['provinsi', 'kota', 'kecamatan', 'kelurahan', 'kode_pos'], null), $settings['alamat'] ?? []), ['provinsi', 'kota', 'kecamatan', 'kelurahan', 'kode_pos'])]],
            'operasional' => [20, [$settings['operasional']['status'] ?? null, $settings['operasional']['jam'] ?? null, $settings['operasional']['pemenuhan'] ?? null]],
            'pembayaran' => [10, [! empty($settings['pembayaran']['dipahami']) || filled($profile->bank_details)]],
        ];
        $completion = 0;
        $missing = [];
        foreach ($groups as $key => [$weight,$fields]) {
            $fraction = count(array_filter($fields)) / count($fields);
            $completion += $weight * $fraction;
            if ($fraction < 1) {
                $missing[] = $key;
            }
        }

        return view('umkm.management', [
            'page' => 'store', 'title' => 'Profil Toko', 'subtitle' => 'Kelola identitas, operasional, dan informasi bisnis Anda',
            'profile' => $profile, 'settings' => $settings, 'tab' => $section, 'completion' => (int) round($completion), 'missing' => $missing,
            'categories' => DB::table('product_categories')->pluck('nama_kategori')->merge([$profile->kategori_usaha, 'Makanan & Minuman', 'Fashion', 'Kerajinan', 'Pertanian', 'Peternakan', 'Perikanan', 'Kecantikan', 'Jasa', 'Teknologi', 'Perdagangan', 'Lainnya'])->filter()->unique(),
            'activeProducts' => $profile->products()->published()->count(),
            'sold' => (clone $paid)->join('order_items', 'order_items.order_id', '=', 'orders.order_id')->sum('order_items.jumlah'),
            'revenue' => (clone $paid)->sum('jumlah_bayar'), 'paidCount' => (clone $paid)->count(),
            'pendingCount' => (clone $payments)->where('status_bayar', 'pending')->count(),
            'balance' => $profile->financialTransactions()->selectRaw("COALESCE(SUM(CASE WHEN jenis='pemasukan' THEN nominal ELSE -nominal END),0) as net")->value('net'),
        ]);
    }

    public function funding(Request $request): RedirectResponse
    {
        $data = $request->validate(['terima_investasi' => ['required', 'boolean'], 'target_pendanaan' => ['nullable', 'required_if:terima_investasi,1', 'integer', 'min:1000000', 'max:9999999999999']]);
        DB::transaction(function () use ($data, $request): void {
            $profile = $request->user()->umkmProfile()->lockForUpdate()->firstOrFail();
            if (isset($data['target_pendanaan'])) {
                $committed = $profile->investmentOffers()->where('status_penawaran', 'diterima')->sum('jumlah_penawaran');
                if ($data['target_pendanaan'] < $committed) {
                    throw ValidationException::withMessages(['target_pendanaan' => 'Target tidak boleh kurang dari nominal yang sudah disepakati.']);
                }
                $profile->target_pendanaan = $data['target_pendanaan'];
            }
            $profile->terima_investasi = $request->boolean('terima_investasi');
            $profile->save();
        });

        return back()->with('success', 'Status pendanaan diperbarui.');
    }

    public function update(UpdateStoreSettingsRequest $request, string $section): RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($request, $section, $data): void {
            $profile = $request->user()->umkmProfile()->lockForUpdate()->firstOrFail();
            $settings = $profile->store_settings ?? [];
            if ($section === 'pembayaran') {
                if (! empty($data['nomor'])) {
                    $profile->bank_details = Arr::only($data, ['bank', 'nomor', 'pemilik']);
                }
                if (! empty($data['dipahami'])) {
                    $settings['pembayaran'] = ['dipahami' => true];
                    $profile->store_settings = $settings;
                }
            } else {
                $profile->fill(Arr::only($data, ['nama_usaha', 'kategori_usaha', 'deskripsi', 'kontak_usaha', 'alamat_usaha']));
                $settings[$section] = Arr::except($data, ['nama_usaha', 'kategori_usaha', 'deskripsi', 'kontak_usaha', 'alamat_usaha', 'logo', 'banner', 'hapus_logo', 'hapus_banner']);
                foreach (['logo', 'banner'] as $kind) {
                    if (! $request->hasFile($kind) && ! $request->boolean('hapus_'.$kind)) {
                        continue;
                    }
                    $old = $settings[$kind] ?? null;
                    if ($request->hasFile($kind)) {
                        $path = $request->file($kind)->store('shops/'.$profile->getKey(), config('filesystems.store_media'));
                        abort_unless($path, 503);
                        $settings[$kind] = $path;
                    } else {
                        unset($settings[$kind]);
                    }
                    if ($old) {
                        DB::afterCommit(fn () => Storage::disk(config('filesystems.store_media'))->delete($old));
                    }
                }
                $profile->store_settings = $settings;
            }
            $profile->save();
        });

        return redirect()->route('umkm.store', ['tab' => $section])->with('success', 'Perubahan toko berhasil disimpan.');
    }

    public function resubmitVerification(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_dokumen' => ['required', 'string', 'max:100'],
            'dokumen_usaha' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $user = $request->user();
        $profile = $user->umkmProfile()->firstOrFail();

        abort_unless(in_array(strtolower((string) $profile->status_verifikasi), ['revision_required', 'perlu_perbaikan'], true), 403);

        $path = $validated['dokumen_usaha']->store("documents/umkm/{$user->getKey()}", 'local');
        abort_unless(is_string($path), 503, 'Dokumen usaha gagal disimpan.');

        DB::transaction(function () use ($profile, $validated, $path, $user): void {
            UmkmDocument::query()->create([
                'umkm_profile_id' => $profile->getKey(),
                'jenis_dokumen' => $validated['jenis_dokumen'],
                'file_dokumen' => $path,
                'tanggal_unggah' => now(),
            ]);

            $profile->forceFill([
                'status_verifikasi' => 'pending',
                'submitted_at' => now(),
                'catatan_verifikasi' => null,
            ])->save();

            app(AdminNotificationService::class)->notifyAdmins(
                jenis: 'umkm_kyb',
                judul: 'Pengajuan ulang verifikasi UMKM',
                isi: "{$profile->nama_usaha} ({$user->nama}) mengirimkan perbaikan dokumen verifikasi.",
                senderRole: 'umkm',
                targetUrl: route('admin.umkm-verification'),
                dedupeKey: 'umkm_kyb_resubmit:'.$profile->getKey(),
            );
        });

        return back()->with('success', 'Dokumen perbaikan berhasil dikirim ulang untuk diverifikasi Admin.');
    }
}
