<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateStoreSettingsRequest;
use App\Models\UmkmDocument;
use App\Services\AdminVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StoreSettingsController extends Controller
{
    public function show(Request $request): View
    {
        $profile = $request->user()->umkmProfile()->with('user', 'documents')->firstOrFail();
        $settings = $profile->store_settings ?? [];
        $payments = DB::table('payments')->join('orders', 'orders.order_id', '=', 'payments.order_id')->where('orders.umkm_profile_id', $profile->getKey());
        $paid = (clone $payments)->where('status_bayar', 'berhasil')->whereNotIn('status_pesanan', ['dibatalkan', 'cancelled']);
        $section = $request->query('tab', 'info');
        abort_unless(in_array($section, ['info', 'alamat', 'operasional', 'pembayaran', 'kyc'], true), 404);
        $groups = [
            'info' => [35, [$profile->nama_usaha, $profile->kategori_usaha, $profile->deskripsi, $settings['info']['email'] ?? null, $profile->kontak_usaha]],
            'alamat' => [25, [$profile->alamat_usaha, ...Arr::only(array_replace(array_fill_keys(['provinsi', 'kota', 'kecamatan', 'kelurahan', 'kode_pos'], null), $settings['alamat'] ?? []), ['provinsi', 'kota', 'kecamatan', 'kelurahan', 'kode_pos'])]],
            'operasional' => [20, [$settings['operasional']['status'] ?? null, $settings['operasional']['jam'] ?? null, $settings['operasional']['pemenuhan'] ?? null]],
            'pembayaran' => [10, [! empty($settings['pembayaran']['dipahami']) || filled($profile->bank_details)]],
            'kyc' => [10, [$profile->documents->isNotEmpty()]],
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
            } elseif ($section === 'kyc') {
                $path = $request->file('dokumen')->store('kyc/umkm/'.$profile->getKey(), 'local');
                abort_unless($path, 503);
                $profile->documents()->create(['jenis_dokumen' => $data['jenis_dokumen'], 'file_dokumen' => $path, 'tanggal_unggah' => now()]);
                $profile->status_verifikasi = 'pending';
                $profile->submitted_at = now();
                $profile->reviewed_at = null;
                $profile->reviewed_by = null;
            } else {
                $profile->fill(Arr::only($data, ['nama_usaha', 'kategori_usaha', 'deskripsi', 'kontak_usaha', 'alamat_usaha']));
                if ($profile->isDirty('nama_usaha') && ($profile->documents()->exists() || in_array($profile->status_verifikasi, ['verified', 'disetujui'], true))) {
                    $profile->status_verifikasi = 'pending';
                    $profile->submitted_at = now();
                    $profile->reviewed_at = null;
                    $profile->reviewed_by = null;
                }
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

    public function document(Request $request, UmkmDocument $document, AdminVerificationService $service): StreamedResponse
    {
        abort_unless($request->user()->umkmProfile?->getKey() === (int) $document->umkm_profile_id, 404);

        return $service->streamLocalDocument($document->file_dokumen, basename($document->file_dokumen));
    }
}
