<?php

namespace App\Models;

use Database\Factories\InvestmentPaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestmentPayment extends Model
{
    /** @use HasFactory<InvestmentPaymentFactory> */
    use HasFactory;

    protected $primaryKey = 'investment_payment_id';

    public $timestamps = false;

    protected $fillable = [
        'offer_id',
        'gateway_order_id',
        'jumlah_bayar',
        'status_bayar',
        'snap_token',
        'redirect_url',
        'metode',
        'gateway_transaction_id',
        'dibuat_pada',
        'tanggal_bayar',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_bayar' => 'decimal:2',
            'dibuat_pada' => 'datetime',
            'tanggal_bayar' => 'datetime',
        ];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(InvestmentOffer::class, 'offer_id', 'offer_id');
    }

    public function isPending(): bool
    {
        return $this->status_bayar === 'pending';
    }
}
