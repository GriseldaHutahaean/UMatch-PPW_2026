<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCategory extends Model
{
    protected $primaryKey = 'category_id';

    protected $fillable = [
        'nama_kategori',
        'jenis',
        'deskripsi',
        'ikon',
        'status',
    ];

    public function scopeProduk(Builder $query): Builder
    {
        return $query->where('jenis', 'produk');
    }

    public function scopeBisnis(Builder $query): Builder
    {
        return $query->where('jenis', 'bisnis');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id', 'category_id');
    }
}
