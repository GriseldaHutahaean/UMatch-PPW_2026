<?php

namespace App\Models;

use Database\Factories\InvestmentOfferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class InvestmentOffer extends Model
{
    /** @use HasFactory<InvestmentOfferFactory> */
    use HasFactory;

    protected $primaryKey = 'offer_id';

    public $timestamps = false;

    protected $fillable = [
        'investor_profile_id',
        'umkm_profile_id',
        'jumlah_penawaran',
        'skema_investasi',
        'expected_return',
        'proposed_by',
        'revision',
        'status_penawaran',
        'tanggal_pengajuan',
    ];

    public const STATUSES = [
        'menunggu' => ['label' => 'Menunggu', 'class' => 'bg-yellow-100 text-yellow-800'],
        'negosiasi' => ['label' => 'Negosiasi', 'class' => 'bg-blue-100 text-blue-800'],
        'diterima' => ['label' => 'Disetujui', 'class' => 'bg-green-100 text-green-800'],
        'ditolak' => ['label' => 'Ditolak', 'class' => 'bg-red-100 text-red-800'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'bg-gray-100 text-gray-700'],
    ];

    public function recordHistory(?int $userId): void
    {
        DB::table('investment_offer_history')->insert([
            ...$this->only(['offer_id', 'jumlah_penawaran', 'skema_investasi', 'expected_return', 'status_penawaran']),
            'user_id' => $userId,
            'created_at' => now(),
        ]);
    }

    protected function casts(): array
    {
        return [
            'jumlah_penawaran' => 'decimal:2',
            'tanggal_pengajuan' => 'datetime',
        ];
    }

    public function investorProfile(): BelongsTo
    {
        return $this->belongsTo(InvestorProfile::class, 'investor_profile_id', 'investor_profile_id');
    }

    public function umkmProfile(): BelongsTo
    {
        return $this->belongsTo(UmkmProfile::class, 'umkm_profile_id', 'umkm_profile_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvestmentPayment::class, 'offer_id', 'offer_id');
    }

    public function investment(): HasOne
    {
        return $this->hasOne(Investment::class, 'offer_id', 'offer_id');
    }
}
