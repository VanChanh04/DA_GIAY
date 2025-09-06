<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'size',
        'stock_quantity'
    ];

    protected $casts = [
        'product_id' => 'integer',
        'stock_quantity' => 'integer'
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeInStock($query)
    {
        return $query->where('stock_quantity', '>', 0);
    }

    public function scopeOutOfStock($query)
    {
        return $query->where('stock_quantity', '<=', 0);
    }

    public function getStockStatusAttribute()
    {
        if ($this->stock_quantity > 10) {
            return 'Còn hàng';
        } elseif ($this->stock_quantity > 0) {
            return 'Sắp hết hàng';
        } else {
            return 'Hết hàng';
        }
    }
}