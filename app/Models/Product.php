<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $primaryKey = 'product_id';

    protected $fillable = [
        'category_id', 'umkm_profile_id', 'nama_produk', 'deskripsi', 'harga',
        'biaya_produksi_per_unit', 'target_margin', 'foto', 'status_produk',
        'jumlah_stok', 'batas_minimum', 'satuan', 'berat_bersih', 'satuan_berat',
        'metode_harga', 'strategi_harga', 'basis_target_margin', 'target_markup',
        'target_harga_jual', 'harga_pasar_referensi', 'jumlah_produksi',
        'total_biaya_produksi', 'harga_impas', 'harga_rekomendasi', 'markup_persen',
        'profit_margin_persen', 'estimasi_omzet', 'estimasi_laba', 'status_moderasi',
        'moderated_at', 'moderated_by', 'catatan_moderasi',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'biaya_produksi_per_unit' => 'decimal:2',
            'target_margin' => 'decimal:2',
            'target_markup' => 'decimal:2',
            'berat_bersih' => 'decimal:4',
            'target_harga_jual' => 'decimal:2',
            'harga_pasar_referensi' => 'decimal:2',
            'total_biaya_produksi' => 'decimal:2',
            'harga_impas' => 'decimal:2',
            'harga_rekomendasi' => 'decimal:2',
            'markup_persen' => 'decimal:2',
            'profit_margin_persen' => 'decimal:2',
            'estimasi_omzet' => 'decimal:2',
            'estimasi_laba' => 'decimal:2',
            'jumlah_stok' => 'integer',
            'jumlah_produksi' => 'integer',
            'moderated_at' => 'datetime',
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

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by', 'user_id');
    }

    public function promotions(): BelongsToMany
    {
        return $this->belongsToMany(Promotion::class, 'product_promotions', 'product_id', 'promotion_id');
    }

    public function moderationLogs(): HasMany
    {
        return $this->hasMany(VerificationLog::class, 'verifiable_id', 'product_id')
            ->where('verifiable_type', 'product')
            ->latest('decided_at')
            ->latest('id');
    }

    /**
     * Status stok seperti Monitor Stok UMKM: habis, menipis, atau aman.
     *
     * @return 'habis'|'menipis'|'aman'
     */
    public function stockStatus(): string
    {
        if ($this->jumlah_stok === 0) {
            return 'habis';
        }

        return $this->jumlah_stok <= $this->batas_minimum ? 'menipis' : 'aman';
    }
}
