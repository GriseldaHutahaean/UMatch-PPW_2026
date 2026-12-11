<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductCostItem extends Model
{
    protected $primaryKey = 'product_cost_item_id';

    protected $fillable = [
        'product_id',
        'jenis_biaya',
        'nama_biaya',
        'quantity',
        'unit',
        'unit_price',
        'nominal',
        'cost_basis',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'unit_price' => 'decimal:2',
            'nominal' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }
}
