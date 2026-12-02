<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\InvestorProfile;
use App\Models\UmkmProfile;
use Illuminate\Database\Seeder;

class ConversationSeeder extends Seeder
{
    /**
     * Percakapan contoh untuk pengembangan lokal: setiap investor mendapat
     * percakapan dengan maksimal tiga UMKM terverifikasi, lengkap dengan balasan
     * UMKM yang belum dibaca. Percakapan yang sudah berisi pesan tidak diubah.
     */
    public function run(): void
    {
        $investors = InvestorProfile::query()->get();
        $umkms = UmkmProfile::query()->where('status_verifikasi', 'verified')->limit(3)->get();

        if ($investors->isEmpty() || $umkms->isEmpty()) {
            $this->command?->warn('Butuh minimal satu profil investor dan satu UMKM berstatus verified.');

            return;
        }

        foreach ($investors as $investor) {
            foreach ($umkms as $umkm) {
                $conversation = Conversation::query()->firstOrCreate([
                    'investor_profile_id' => $investor->getKey(),
                    'umkm_profile_id' => $umkm->getKey(),
                ]);

                if ($conversation->messages()->exists()) {
                    continue;
                }

                $conversation->messages()->createMany([
                    ['sender_user_id' => $investor->user_id, 'isi' => "Halo, saya tertarik dengan {$umkm->nama_usaha}. Boleh tahu rencana pengembangan usahanya?", 'waktu' => now()->subHour(), 'dibaca_pada' => now()->subMinutes(50)],
                    ['sender_user_id' => $umkm->user_id, 'isi' => 'Halo, terima kasih sudah tertarik! Dana akan kami pakai untuk menambah kapasitas produksi dan pemasaran.', 'waktu' => now()->subMinutes(40), 'dibaca_pada' => null],
                ]);
            }
        }
    }
}
