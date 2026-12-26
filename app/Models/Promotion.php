<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Promotion extends Model
{
    protected $primaryKey = 'promotion_id';

    protected $fillable = [
        'judul',
        'jenis',
        'diskon',
        'target_pengguna',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'diskon' => 'decimal:2',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_promotions', 'promotion_id', 'product_id');
    }

    /**
     * Compute the effective status based on manual toggle and actual date range.
     */
    public function effectiveStatus(): string
    {
        if (strtolower((string) ($this->status ?? 'aktif')) === 'nonaktif') {
            return 'nonaktif';
        }

        $today = now('Asia/Jakarta')->startOfDay();

        if ($this->tanggal_mulai && $this->tanggal_mulai->startOfDay()->gt($today)) {
            return 'terjadwal';
        }

        if ($this->tanggal_selesai && $this->tanggal_selesai->endOfDay()->lt($today)) {
            return 'berakhir';
        }

        return 'aktif';
    }

    public function scopeActiveForCustomers(Builder $query): Builder
    {
        $today = now('Asia/Jakarta')->toDateString();

        return $query
            ->where(function (Builder $q): void {
                $q->whereNull('status')->orWhere('status', 'aktif');
            })
            ->where(function (Builder $q): void {
                $q->whereNull('target_pengguna')->orWhereIn('target_pengguna', ['semua', 'customer']);
            })
            ->whereDate('tanggal_mulai', '<=', $today)
            ->whereDate('tanggal_selesai', '>=', $today)
            ->orderByDesc('promotion_id');
    }
}
