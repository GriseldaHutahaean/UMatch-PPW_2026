<?php

namespace App\Http\Controllers\Investor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Investor\StoreInvestmentOfferRequest;
use App\Http\Requests\Investor\UpdateInvestmentOfferRequest;
use App\Models\InvestmentOffer;
use App\Models\UmkmProfile;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Investor mengirim tawaran investasi ke UMKM dari halaman Detail UMKM
 * (alur: Lihat Detail UMKM → Kirim Tawaran → Lakukan Investasi), serta
 * mengubah atau membatalkannya selama UMKM belum menanggapi.
 */
class InvestorOfferController extends Controller
{
    public function store(StoreInvestmentOfferRequest $request, UmkmProfile $umkm): RedirectResponse
    {

        $detailUrl = route('investor.umkms.show', $umkm).'#tawaran';
        $investor = $request->user();
        $investorProfile = $investor->investorProfile;

        if (! $investorProfile) {
            return redirect($detailUrl)->with('error', 'Profil investor belum tersedia.');
        }

        if (! $umkm->terima_investasi) {
            return redirect($detailUrl)->with('error', "{$umkm->nama_usaha} sedang tidak membuka pendanaan.");
        }

        $amount = (int) $request->validated('jumlah_penawaran');
        $equity = (int) $request->validated('persentase_ekuitas');

        $created = DB::transaction(function () use ($investorProfile, $umkm, $investor, $amount, $equity, $request): bool {
            $umkm = UmkmProfile::query()->lockForUpdate()->findOrFail($umkm->getKey());
            abort_unless($umkm->terima_investasi, 404);
            $hasPendingOffer = InvestmentOffer::query()
                ->where('investor_profile_id', $investorProfile->getKey())
                ->where('umkm_profile_id', $umkm->getKey())
                ->whereIn('status_penawaran', ['menunggu', 'negosiasi'])
                ->lockForUpdate()
                ->exists();

            if ($hasPendingOffer) {
                return false;
            }

            $umkm->validateTerms($amount, $equity);
            $offer = InvestmentOffer::query()->create([
                'expected_return' => $request->validated('expected_return'),
                'proposed_by' => 'investor',
                'investor_profile_id' => $investorProfile->getKey(),
                'umkm_profile_id' => $umkm->getKey(),
                'jumlah_penawaran' => $amount,
                'skema_investasi' => "{$equity}% ekuitas",
                'status_penawaran' => 'menunggu',
                'tanggal_pengajuan' => now(),
            ]);

            $offer->recordHistory($investor->getKey());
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

    /**
     * Mengubah jumlah atau ekuitas tawaran yang masih menunggu tanggapan UMKM.
     */
    public function update(UpdateInvestmentOfferRequest $request, InvestmentOffer $offer): RedirectResponse
    {
        $offer->loadMissing('investorProfile', 'umkmProfile');

        abort_unless((int) $offer->investorProfile->user_id === (int) $request->user()->getKey(), 404);

        $amount = (int) $request->validated('jumlah_penawaran');
        $scheme = (int) $request->validated('persentase_ekuitas').'% ekuitas';

        $result = DB::transaction(function () use ($offer, $request, $amount, $scheme): string {
            $profile = UmkmProfile::query()->lockForUpdate()->findOrFail($offer->umkm_profile_id);
            $locked = InvestmentOffer::query()->whereKey($offer->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status_penawaran !== 'menunggu') {
                return 'answered';
            }

            $profile->validateTerms($amount, (int) $scheme);
            $return = $request->validated('expected_return', $locked->expected_return);
            if (($return === null) === ($locked->expected_return === null) && (float) $return === (float) $locked->expected_return && (int) $locked->jumlah_penawaran === $amount && $locked->skema_investasi === $scheme) {
                return 'unchanged';
            }

            $locked->update(['jumlah_penawaran' => $amount, 'skema_investasi' => $scheme, 'expected_return' => $return, 'revision' => $locked->revision + 1]);
            $locked->recordHistory($request->user()->getKey());

            $this->notifyUmkm($offer, 'Tawaran investasi diperbarui', "{$request->user()->nama} memperbarui tawarannya ke {$offer->umkmProfile->nama_usaha} menjadi Rp ".number_format($amount, 0, ',', '.')." untuk {$scheme}.");

            return 'updated';
        });

        return match ($result) {
            'answered' => redirect()->route('investor.offers')->with('error', 'Tawaran ini sudah ditanggapi UMKM sehingga tidak bisa diubah lagi.'),
            'unchanged' => redirect()->route('investor.offers')->with('status', 'Tidak ada perubahan pada tawaran.'),
            default => redirect()->route('investor.offers')->with('status', "Tawaran ke {$offer->umkmProfile->nama_usaha} berhasil diperbarui."),
        };
    }

    /**
     * Membatalkan tawaran yang masih menunggu tanggapan UMKM. Tawaran tetap
     * tercatat dengan status dibatalkan.
     */
    public function cancel(Request $request, InvestmentOffer $offer): RedirectResponse
    {
        $offer->loadMissing('investorProfile', 'umkmProfile');

        abort_unless((int) $offer->investorProfile->user_id === (int) $request->user()->getKey(), 404);

        $cancelled = DB::transaction(function () use ($offer, $request): bool {
            $locked = InvestmentOffer::query()->whereKey($offer->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status_penawaran, ['menunggu', 'negosiasi'], true)) {
                return false;
            }

            $locked->update(['status_penawaran' => 'dibatalkan']);
            $locked->recordHistory($request->user()->getKey());

            $this->notifyUmkm($offer, 'Tawaran investasi dibatalkan', "{$request->user()->nama} membatalkan tawarannya sebesar Rp ".number_format((float) $locked->jumlah_penawaran, 0, ',', '.')." ({$locked->skema_investasi}) ke {$offer->umkmProfile->nama_usaha}.");

            return true;
        });

        if (! $cancelled) {
            return redirect()->route('investor.offers')->with('error', 'Tawaran ini sudah ditanggapi UMKM sehingga tidak bisa dibatalkan lagi.');
        }

        return redirect()->route('investor.offers')->with('status', "Tawaran ke {$offer->umkmProfile->nama_usaha} dibatalkan.");
    }

    private function notifyUmkm(InvestmentOffer $offer, string $title, string $body): void
    {
        UserNotification::query()->create([
            'user_id' => $offer->umkmProfile->user_id,
            'jenis' => 'tawaran',
            'judul' => $title,
            'isi' => $body,
            'status_baca' => false,
            'waktu' => now(),
        ]);
    }
}
