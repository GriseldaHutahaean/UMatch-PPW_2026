<?php

namespace App\Http\Requests\Investor;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tab Profil Investasi: nilai pilihan sama dengan form registrasi.
 */
class UpdateInvestorInvestmentProfileRequest extends FormRequest
{
    public const INVESTOR_TYPES = ['Individu', 'Institusi'];

    public const RISK_LEVELS = ['Konservatif', 'Moderat', 'Agresif'];

    public const FUND_SOURCES = ['Gaji', 'Usaha', 'Tabungan', 'Warisan', 'Hasil investasi', 'Lainnya'];

    public function authorize(): bool
    {
        return $this->user()?->investorProfile !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'jenis_investor' => ['required', Rule::in(self::INVESTOR_TYPES)],
            'tingkat_risiko' => ['required', Rule::in(self::RISK_LEVELS)],
            'pekerjaan' => ['required', 'string', 'max:255'],
            'penghasilan' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'sumber_dana' => ['nullable', Rule::in(self::FUND_SOURCES)],
            'tujuan_investasi' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'jenis_investor' => 'jenis investor',
            'tingkat_risiko' => 'profil risiko',
            'sumber_dana' => 'sumber dana',
            'tujuan_investasi' => 'tujuan investasi',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('investor.profile', ['tab' => 'investasi']);
    }
}
