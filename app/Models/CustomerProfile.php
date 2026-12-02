<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CustomerProfile extends Model
{
    protected $primaryKey = 'customer_profile_id';

    public $timestamps = false;

    protected $fillable = ['user_id', 'alamat', 'kota'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'favorites', 'customer_profile_id', 'product_id')
            ->withPivot('waktu_ditambahkan');
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class, 'customer_profile_id', 'customer_profile_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_profile_id', 'customer_profile_id');
    }
}
