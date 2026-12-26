<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvestmentOfferRequest;
use App\Models\InvestmentOffer;
use App\Models\UmkmProfile;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Investor mengirim tawaran investasi ke UMKM dari halaman Detail UMKM
 * (alur: Lihat Detail UMKM → Kirim Tawaran → Lakukan Investasi).
 */
class InvestorOfferController extends Controller
{
    public function store(StoreInvestmentOfferRequest $request, UmkmProfile $umkm): RedirectResponse
    {
        abort_unless($umkm->isVerified(), 404);

        $detailUrl = route('investor.umkms.show', $umkm).'#tawaran';
        $investor = $request->user();
        $investorProfile = $investor->investorProfile;

        if (! $investorProfile?->isVerified()) {
            return redirect($detailUrl)->with('error', 'Tawaran hanya bisa dikirim setelah verifikasi KYC kamu disetujui.');
        }

        if (! $umkm->terima_investasi) {
            return redirect($detailUrl)->with('error', "{$umkm->nama_usaha} sedang tidak membuka pendanaan.");
        }

        $amount = (int) $request->validated('jumlah_penawaran');
        $equity = (int) $request->validated('persentase_ekuitas');

        $created = DB::transaction(function () use ($investorProfile, $umkm, $investor, $amount, $equity): bool {
            $hasPendingOffer = InvestmentOffer::query()
                ->where('investor_profile_id', $investorProfile->getKey())
                ->where('umkm_profile_id', $umkm->getKey())
                ->where('status_penawaran', 'menunggu')
                ->lockForUpdate()
                ->exists();

            if ($hasPendingOffer) {
                return false;
            }

            InvestmentOffer::query()->create([
                'investor_profile_id' => $investorProfile->getKey(),
                'umkm_profile_id' => $umkm->getKey(),
                'jumlah_penawaran' => $amount,
                'skema_investasi' => "{$equity}% ekuitas",
                'status_penawaran' => 'menunggu',
                'tanggal_pengajuan' => now(),
            ]);

            UserNotification::query()->create([
                'user_id' => $umkm->user_id,
                'jenis' => 'tawaran',
                'judul' => 'Tawaran investasi baru',
                'isi' => "{$investor->nama} mengajukan tawaran Rp ".number_format($amount, 0, ',', '.')." untuk {$equity}% ekuitas {$umkm->nama_usaha}.",
                'status_baca' => false,
                'waktu' => now(),
            ]);

            return true;
        });

        if (! $created) {
            return redirect($detailUrl)->with('error', "Kamu masih punya tawaran yang menunggu tanggapan {$umkm->nama_usaha}. Tunggu hasilnya dulu sebelum mengirim tawaran baru.");
        }

        return redirect()->route('investor.offers')->with('status', "Tawaran ke {$umkm->nama_usaha} terkirim. Kamu akan diberi tahu saat UMKM menanggapinya.");
    }
}
