<?php

namespace App\Models;

use Database\Factories\UserNotificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Notifikasi UMatch sesuai ERD. Dinamai UserNotification agar tidak berbenturan
 * dengan notifikasi bawaan Laravel yang dipakai trait Notifiable.
 */
class UserNotification extends Model
{
    /** @use HasFactory<UserNotificationFactory> */
    use HasFactory;

    protected $table = 'notifications';

    protected $primaryKey = 'notification_id';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'jenis',
        'judul',
        'isi',
        'status_baca',
        'waktu',
    ];

    protected function casts(): array
    {
        return [
            'status_baca' => 'boolean',
            'waktu' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
