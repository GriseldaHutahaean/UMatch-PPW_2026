<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'status_verifikasi',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
        'catatan_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * KYC sudah diverifikasi admin, syarat untuk mengirim tawaran investasi.
     */
    public function isVerified(): bool
    {
        return mb_strtolower((string) $this->status_verifikasi) === 'verified';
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
