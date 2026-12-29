<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class InvestorProfile extends Model
{
    protected $primaryKey = 'investor_profile_id';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'nik',
        'pekerjaan',
        'penghasilan',
        'jenis_investor',
        'tingkat_risiko',
        'tujuan_investasi',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'kewarganegaraan',
        'provinsi',
        'kota',
        'kecamatan',
        'kelurahan',
        'kode_pos',
        'alamat_lengkap',
        'sumber_dana',
        'status_verifikasi',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
        'catatan_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * NIK disimpan terenkripsi. Nilai lama yang masih berupa teks biasa tetap
     * terbaca dan akan terenkripsi saat disimpan ulang. String kosong berarti
     * belum diisi (registrasi mengisinya kosong).
     *
     * @return Attribute<string|null, string|null>
     */
    protected function nik(): Attribute
    {
        return Attribute::make(
            get: function (?string $value): ?string {
                if (blank($value)) {
                    return null;
                }

                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException) {
                    return $value;
                }
            },
            set: fn (?string $value): string => blank($value) ? '' : Crypt::encryptString($value),
        );
    }

    /**
     * NIK untuk tampilan: hanya empat digit pertama yang terlihat.
     */
    public function maskedNik(): ?string
    {
        $nik = $this->nik;

        return blank($nik) ? null : substr($nik, 0, 4).str_repeat('*', max(0, strlen($nik) - 4));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by', 'user_id');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(InvestmentOffer::class, 'investor_profile_id', 'investor_profile_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(InvestorDocument::class, 'investor_profile_id', 'investor_profile_id');
    }

    public function verificationLogs(): HasMany
    {
        return $this->hasMany(VerificationLog::class, 'verifiable_id', 'investor_profile_id')
            ->where('verifiable_type', 'investor')
            ->latest('decided_at')
            ->latest('id');
    }
}
