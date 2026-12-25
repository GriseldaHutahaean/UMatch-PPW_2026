<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationLog extends Model
{
    protected $fillable = [
        'verifiable_type',
        'verifiable_id',
        'admin_id',
        'admin_name',
        'action',
        'previous_status',
        'new_status',
        'reason',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id', 'user_id');
    }

    public function umkmProfile(): BelongsTo
    {
        return $this->belongsTo(UmkmProfile::class, 'verifiable_id', 'umkm_profile_id');
    }

    public function investorProfile(): BelongsTo
    {
        return $this->belongsTo(InvestorProfile::class, 'verifiable_id', 'investor_profile_id');
    }
}
