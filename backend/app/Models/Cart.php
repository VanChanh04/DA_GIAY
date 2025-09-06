<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    protected $fillable = ['product_id', 'variant_id', 'user_id', 'quantity', 'price', 'voucher_id', 'created_at'];
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
