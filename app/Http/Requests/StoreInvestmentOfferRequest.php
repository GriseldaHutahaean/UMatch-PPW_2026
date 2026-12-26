<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Isian form "Kirim Tawaran" di halaman Detail UMKM. Syarat bisnis (KYC,
 * pendanaan terbuka, tawaran ganda) diperiksa di InvestorOfferController.
 */
class StoreInvestmentOfferRequest extends FormRequest
{
    public const MIN_AMOUNT = 1_000_000;

    public const MAX_AMOUNT = 10_000_000_000;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'jumlah_penawaran' => ['required', 'integer', 'min:'.self::MIN_AMOUNT, 'max:'.self::MAX_AMOUNT],
            'persentase_ekuitas' => ['required', 'integer', 'between:1,99'],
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
            'jumlah_penawaran.max' => 'Jumlah tawaran maksimal Rp '.number_format(self::MAX_AMOUNT, 0, ',', '.').'.',
            'persentase_ekuitas.between' => 'Persentase ekuitas harus antara 1% dan 99%.',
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
