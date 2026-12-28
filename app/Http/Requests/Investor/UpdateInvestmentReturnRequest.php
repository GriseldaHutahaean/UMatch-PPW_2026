<?php

namespace App\Http\Requests\Investor;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Isian "Catat return" di kartu Portofolio. Kepemilikan dan status investasi
 * diperiksa di InvestorPortfolioController.
 */
class UpdateInvestmentReturnRequest extends FormRequest
{
    public const MAX_RETURN = 1_000_000_000_000;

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
            'return_diterima' => ['required', 'integer', 'min:0', 'max:'.self::MAX_RETURN],
            'tandai_selesai' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['return_diterima' => 'total return'];
    }

    /**
     * Kembali ke halaman Portofolio agar pesan galat langsung terlihat.
     */
    protected function getRedirectUrl(): string
    {
        return route('investor.portfolio');
    }
}
