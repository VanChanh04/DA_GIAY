<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Variant extends Model
{
    protected $table = 'product_variants';
    protected $fillable = ['order_id', 'product_id', 'variant_id', 'quantity', 'price'];
}
