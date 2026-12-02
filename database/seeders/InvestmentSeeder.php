<?php

namespace Database\Seeders;

use App\Models\Investment;
use App\Models\InvestmentOffer;
use Illuminate\Database\Seeder;

class InvestmentSeeder extends Seeder
{
    /**
     * Data contoh untuk pengembangan lokal: setiap tawaran yang diterima dicatat
     * sebagai investasi aktif dengan return contoh 14,2%. Aman dijalankan berulang.
     */
    public function run(): void
    {
        $offers = InvestmentOffer::query()->where('status_penawaran', 'diterima')->get();

        if ($offers->isEmpty()) {
            $this->command?->warn('Belum ada tawaran berstatus diterima. Jalankan InvestmentOfferSeeder terlebih dahulu.');

            return;
        }

        foreach ($offers as $offer) {
            Investment::query()->firstOrCreate(
                ['offer_id' => $offer->getKey()],
                [
                    'nominal' => $offer->jumlah_penawaran,
                    'tanggal_investasi' => now(),
                    'status_investasi' => 'aktif',
                    'return_diterima' => round((float) $offer->jumlah_penawaran * 0.142, 2),
                ],
            );
        }
    }
}
