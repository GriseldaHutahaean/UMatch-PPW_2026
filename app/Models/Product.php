<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $primaryKey = 'product_id';

    public $timestamps = false;

    protected $fillable = [
        'category_id', 'umkm_profile_id', 'nama_produk', 'deskripsi', 'harga',
        'biaya_produksi_per_unit', 'target_margin', 'foto', 'status_produk',
        'jumlah_stok', 'batas_minimum', 'satuan', 'metode_harga', 'jumlah_produksi', 'status_moderasi',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'biaya_produksi_per_unit' => 'decimal:2',
            'target_margin' => 'decimal:2',
            'jumlah_stok' => 'integer',
            'jumlah_produksi' => 'integer',
        ];
    }

    public function scopeAvailableForCustomers(Builder $query): Builder
    {
        return $query->whereRaw('LOWER(status_produk) IN (?, ?)', ['aktif', 'active'])
            ->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['disetujui', 'approved'])
            ->where('jumlah_stok', '>', 0);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereRaw('LOWER(status_produk) IN (?, ?)', ['aktif', 'active'])
            ->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['disetujui', 'approved']);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id', 'category_id');
    }

    public function umkmProfile(): BelongsTo
    {
        return $this->belongsTo(UmkmProfile::class, 'umkm_profile_id', 'umkm_profile_id');
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(CustomerProfile::class, 'favorites', 'product_id', 'customer_profile_id')
            ->withPivot('waktu_ditambahkan');
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class, 'product_id', 'product_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'product_id', 'product_id');
    }

    public function costItems(): HasMany
    {
        return $this->hasMany(ProductCostItem::class, 'product_id', 'product_id');
    }
}
