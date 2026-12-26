<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminTransactionFlag extends Model
{
    protected $table = 'admin_transaction_flags';

    protected $primaryKey = 'flag_id';

    protected $fillable = [
        'transaction_type',
        'transaction_id',
        'reason',
        'flagged_by',
        'flagged_at',
    ];

    protected function casts(): array
    {
        return [
            'flagged_at' => 'datetime',
        ];
    }

    public function flaggedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'flagged_by', 'user_id');
    }
}
