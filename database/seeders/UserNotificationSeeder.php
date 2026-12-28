<?php

namespace Database\Seeders;

use App\Models\InvestorProfile;
use App\Models\UserNotification;
use Illuminate\Database\Seeder;

class UserNotificationSeeder extends Seeder
{
    /**
     * Notifikasi sambutan contoh untuk pengembangan lokal, satu per investor.
     * Aman dijalankan berulang.
     */
    public function run(): void
    {
        $investors = InvestorProfile::query()->get();

        if ($investors->isEmpty()) {
            $this->command?->warn('Belum ada profil investor.');

            return;
        }

        foreach ($investors as $investor) {
            UserNotification::query()->firstOrCreate(
                ['user_id' => $investor->user_id, 'judul' => 'Selamat datang di UMatch'],
                ['jenis' => 'info', 'isi' => 'Jelajahi UMKM yang membuka pendanaan dan kirim tawaran investasi pertamamu.', 'status_baca' => false, 'waktu' => now()],
            );
        }
    }
}
