<?php

namespace App\Http\Requests\Investor;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Isian form "Kirim Tawaran" di halaman Detail UMKM. Syarat bisnis
 * (pendanaan terbuka, tawaran ganda) diperiksa di InvestorOfferController.
 */
class StoreInvestmentOfferRequest extends FormRequest
{
    public const MIN_AMOUNT = 1_000_000;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $profile = $this->route('umkm') ?? $this->route('offer')?->umkmProfile;
        $offer = $this->route('offer');
        if ($offer) {
            abort_unless((int) $offer->investorProfile->user_id === (int) $this->user()->getKey(), 404);
        }
        $capacity = ! $offer || $offer->status_penawaran === 'menunggu' ? $profile?->fundingCapacity() : null;

        return [
            'jumlah_penawaran' => ['required', 'integer', 'min:'.self::MIN_AMOUNT, 'max:'.($capacity['amount'] ?? 9999999999999)],
            'expected_return' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,999999.99'],
            'persentase_ekuitas' => ['required', 'integer', 'between:1,49'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'jumlah_penawaran' => 'jumlah tawaran',
            'persentase_ekuitas' => 'persentase ekuitas',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jumlah_penawaran.min' => 'Jumlah tawaran minimal Rp '.number_format(self::MIN_AMOUNT, 0, ',', '.').'.',
            'persentase_ekuitas.between' => 'Persentase ekuitas harus antara 1% dan 49%.',
        ];
    }

    /**
     * Kembali ke bagian form agar pesan galat langsung terlihat.
     */
    protected function getRedirectUrl(): string
    {
        return route('investor.umkms.show', $this->route('umkm')).'#tawaran';
    }
}
