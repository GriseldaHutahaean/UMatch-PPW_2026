<?php

namespace App\Models;

use Database\Factories\InvestmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Investment extends Model
{
    /** @use HasFactory<InvestmentFactory> */
    use HasFactory;

    protected $primaryKey = 'investment_id';

    public $timestamps = false;

    protected $fillable = [
        'offer_id',
        'nominal',
        'tanggal_investasi',
        'status_investasi',
        'return_diterima',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'return_diterima' => 'decimal:2',
            'tanggal_investasi' => 'datetime',
        ];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(InvestmentOffer::class, 'offer_id', 'offer_id');
    }
}
