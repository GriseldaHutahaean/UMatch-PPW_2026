<?php

namespace App\Models;

use Database\Factories\UserNotificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * UMatch notifications, separate from Laravel's notification channel records.
 */
class UserNotification extends Model
{
    /** @use HasFactory<UserNotificationFactory> */
    use HasFactory;

    protected $table = 'notifications';

    protected $primaryKey = 'notification_id';

    public $timestamps = false;

    protected $fillable = [
        'user_id', 'jenis', 'sender_role', 'judul', 'isi', 'target_url',
        'status_baca', 'read_at', 'waktu', 'dedupe_key',
    ];

    protected function casts(): array
    {
        return [
            'status_baca' => 'boolean',
            'read_at' => 'datetime',
            'waktu' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
