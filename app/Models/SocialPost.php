<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SocialPost extends Model
{
    use SoftDeletes;

    protected $primaryKey = 'post_id';

    protected $fillable = [
        'umkm_profile_id',
        'judul',
        'caption',
        'media',
        'tanggal_publish',
        'status_moderasi',
        'moderated_at',
        'moderated_by',
        'catatan_moderasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_publish' => 'datetime',
            'moderated_at' => 'datetime',
        ];
    }

    public function umkmProfile(): BelongsTo
    {
        return $this->belongsTo(UmkmProfile::class, 'umkm_profile_id', 'umkm_profile_id');
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by', 'user_id');
    }

    public function moderationLogs(): HasMany
    {
        return $this->hasMany(VerificationLog::class, 'verifiable_id', 'post_id')
            ->where('verifiable_type', 'social_post')
            ->latest('decided_at')
            ->latest('id');
    }
}
