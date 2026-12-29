<?php

namespace App\Services\Investor;

use App\Models\Investment;
use App\Models\InvestmentOffer;
use App\Models\InvestmentPayment;
use App\Models\InvestorProfile;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Data turunan untuk halaman Profil Investor: kelengkapan profil, ringkasan
 * statistik, dan aktivitas terbaru. Semuanya dihitung dari database.
 */
class InvestorProfileService
{
    /** Bobot kelengkapan per bagian (total 100). Keamanan akun tidak punya isian yang bisa dilengkapi. */
    public const WEIGHTS = ['data' => 45, 'investasi' => 45, 'foto' => 10];

    /**
     * @return array{percent: int, sections: array<string, array{label: string, weight: int, filled: int, total: int, missing: list<string>, tab: string}>, tips: list<array{message: string, tab: string}>}
     */
    public function completion(User $user, ?InvestorProfile $profile): array
    {
        $personal = [
            'Nama lengkap' => filled($user->nama),
            'Email' => filled($user->email),
            'Nomor HP' => filled($user->no_hp),
            'NIK' => filled($profile?->nik),
            'Tempat lahir' => filled($profile?->tempat_lahir),
            'Tanggal lahir' => filled($profile?->tanggal_lahir),
            'Jenis kelamin' => filled($profile?->jenis_kelamin),
            'Provinsi' => filled($profile?->provinsi),
            'Kota/kabupaten' => filled($profile?->kota),
            'Alamat lengkap' => filled($profile?->alamat_lengkap),
        ];
        $investment = [
            'Pekerjaan' => filled($profile?->pekerjaan),
            'Penghasilan' => $profile?->penghasilan !== null,
            'Jenis investor' => filled($profile?->jenis_investor),
            'Profil risiko' => filled($profile?->tingkat_risiko),
            'Tujuan investasi' => filled($profile?->tujuan_investasi),
            'Sumber dana' => filled($profile?->sumber_dana),
        ];
        $photo = ['Foto profil' => filled($user->investorPhotoUrl())];

        $sections = [
            'data' => $this->section('Data pribadi', self::WEIGHTS['data'], $personal, 'data'),
            'investasi' => $this->section('Profil investasi', self::WEIGHTS['investasi'], $investment, 'investasi'),
            'foto' => $this->section('Foto profil', self::WEIGHTS['foto'], $photo, 'data'),
        ];

        $percent = (int) round(collect($sections)->sum(
            fn (array $section): float => $section['total'] > 0 ? $section['weight'] * $section['filled'] / $section['total'] : 0,
        ));

        $tips = collect($sections)
            ->filter(fn (array $section): bool => $section['missing'] !== [])
            ->map(fn (array $section): array => [
                'message' => 'Lengkapi '.mb_strtolower(implode(', ', array_slice($section['missing'], 0, 3))).(count($section['missing']) > 3 ? ' dan '.(count($section['missing']) - 3).' data lain' : '').' pada '.mb_strtolower($section['label']).'.',
                'tab' => $section['tab'],
            ])
            ->values()
            ->all();

        return ['percent' => $percent, 'sections' => $sections, 'tips' => $tips];
    }

    /**
     * @return array{offers: int, accepted: int, invested: float, active: int}
     */
    public function stats(User $user): array
    {
        $offers = InvestmentOffer::query()
            ->whereRelation('investorProfile', 'user_id', $user->getKey())
            ->get(['offer_id', 'status_penawaran']);

        $investments = Investment::query()
            ->whereHas('offer.investorProfile', fn ($query) => $query->where('user_id', $user->getKey()))
            ->get(['investment_id', 'nominal', 'status_investasi']);

        return [
            'offers' => $offers->count(),
            'accepted' => $offers->where('status_penawaran', 'diterima')->count(),
            'invested' => (float) $investments->sum('nominal'),
            'active' => $investments->where('status_investasi', 'aktif')->count(),
        ];
    }

    /**
     * @return array{offers: Collection<int, InvestmentOffer>, payments: Collection<int, InvestmentPayment>}
     */
    public function activity(User $user): array
    {
        return [
            'offers' => InvestmentOffer::query()
                ->with('umkmProfile')
                ->whereRelation('investorProfile', 'user_id', $user->getKey())
                ->latest('tanggal_pengajuan')
                ->latest('offer_id')
                ->limit(5)
                ->get(),
            'payments' => InvestmentPayment::query()
                ->with('offer.umkmProfile')
                ->whereHas('offer.investorProfile', fn ($query) => $query->where('user_id', $user->getKey()))
                ->latest('dibuat_pada')
                ->latest('investment_payment_id')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * Nomor HP untuk tampilan ringkas: hanya awal dan akhir yang terlihat.
     */
    public function maskPhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === null || strlen($digits) < 8) {
            return filled($phone) ? $phone : null;
        }

        return substr($digits, 0, 4).str_repeat('*', strlen($digits) - 7).substr($digits, -3);
    }

    /**
     * @param  array<string, bool>  $fields
     * @return array{label: string, weight: int, filled: int, total: int, missing: list<string>, tab: string}
     */
    private function section(string $label, int $weight, array $fields, string $tab): array
    {
        return [
            'label' => $label,
            'weight' => $weight,
            'filled' => count(array_filter($fields)),
            'total' => count($fields),
            'missing' => array_keys(array_filter($fields, fn (bool $filled): bool => ! $filled)),
            'tab' => $tab,
        ];
    }
}
