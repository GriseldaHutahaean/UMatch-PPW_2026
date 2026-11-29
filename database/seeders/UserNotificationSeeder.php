<?php

namespace Database\Seeders;

use App\Models\InvestorProfile;
use App\Models\UserNotification;
use Illuminate\Database\Seeder;

class UserNotificationSeeder extends Seeder
{
    /**
     * Notifikasi contoh untuk pengembangan lokal, disesuaikan dengan status KYC
     * tiap investor. Aman dijalankan berulang.
     */
    public function run(): void
    {
        $investors = InvestorProfile::query()->get();

        if ($investors->isEmpty()) {
            $this->command?->warn('Belum ada profil investor.');

            return;
        }

        foreach ($investors as $investor) {
            [$title, $body] = match ($investor->status_verifikasi) {
                'verified' => ['KYC terverifikasi', 'Identitasmu sudah diverifikasi Admin.'],
                'rejected' => ['KYC ditolak', 'Periksa kembali data dan dokumenmu, lalu kirim ulang.'],
                default => ['Pengajuan KYC diterima', 'Data KYC kamu sedang menunggu pemeriksaan Admin.'],
            };

            UserNotification::query()->firstOrCreate(
                ['user_id' => $investor->user_id, 'judul' => $title],
                ['jenis' => 'kyc', 'isi' => $body, 'status_baca' => false, 'waktu' => now()],
            );
        }
    }
}
