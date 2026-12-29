<?php

namespace App\Http\Requests\Investor;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tab Data Pribadi di halaman Profil Investor. Kolom data pribadi bersifat
 * opsional agar form akun yang lama (nama, email, nomor HP) tetap berlaku.
 */
class UpdateInvestorPersonalRequest extends FormRequest
{
    /** Usia minimal investor, dalam tahun. */
    public const MINIMUM_AGE = 17;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $usesGoogle = filled($user->google_id);
        $changesEmail = ! $usesGoogle && $this->input('email') !== $user->email;

        return [
            'nama' => ['required', 'string', 'max:255'],
            'email' => $usesGoogle
                ? ['exclude']
                : ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey(), 'user_id')],
            'no_hp' => [
                'required',
                'string',
                'max:20',
                'regex:/^\\+?(?=(?:[^0-9]*[0-9]){8,15}[^0-9]*$)[0-9][0-9\\s().-]*[0-9]$/',
            ],
            'current_password' => $changesEmail ? ['required', 'current_password'] : ['exclude'],
            'nik' => ['nullable', 'digits:16'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'after:1900-01-01', 'before_or_equal:'.now()->subYears(self::MINIMUM_AGE)->toDateString()],
            'jenis_kelamin' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
            'kewarganegaraan' => ['nullable', Rule::in(['WNI', 'WNA'])],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kota' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'digits:5'],
            'alamat_lengkap' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'no_hp' => 'nomor HP',
            'nik' => 'NIK',
            'tempat_lahir' => 'tempat lahir',
            'tanggal_lahir' => 'tanggal lahir',
            'jenis_kelamin' => 'jenis kelamin',
            'kode_pos' => 'kode pos',
            'alamat_lengkap' => 'alamat lengkap',
            'current_password' => 'password saat ini',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'kode_pos.digits' => 'Kode pos harus terdiri dari 5 digit angka.',
            'no_hp.regex' => 'Nomor HP tidak valid. Gunakan 8 sampai 15 digit.',
            'tanggal_lahir.before_or_equal' => 'Usia minimal investor adalah '.self::MINIMUM_AGE.' tahun.',
            'tanggal_lahir.after' => 'Tanggal lahir tidak valid.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('investor.profile');
    }
}
