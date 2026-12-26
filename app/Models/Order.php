<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $primaryKey = 'order_id';

    public $timestamps = false;

    public const STATUSES = [
        'baru' => 'Baru',
        'diproses' => 'Diproses',
        'dikirim' => 'Dikirim',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    public function canTransitionTo(string $status): bool
    {
        $transitions = [
            'baru' => ['diproses', 'dibatalkan'],
            'diproses' => ['dikirim', 'selesai', 'dibatalkan'],
            'dikirim' => ['selesai'],
            'selesai' => [],
            'dibatalkan' => [],
        ];

        return in_array($status, $transitions[$this->status_pesanan] ?? [], true);
    }

    public function customerProfile(): BelongsTo
    {
        return $this->belongsTo(CustomerProfile::class, 'customer_profile_id', 'customer_profile_id');
    }

    public function umkmProfile(): BelongsTo
    {
        return $this->belongsTo(UmkmProfile::class, 'umkm_profile_id', 'umkm_profile_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'order_id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'order_id', 'order_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(OrderMessage::class, 'order_id', 'order_id')->orderBy('sent_at');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(OrderMessage::class, 'order_id', 'order_id')->latestOfMany('message_id');
    }
}
