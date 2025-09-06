<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_name',
        'price_original',
        'sale_price', 
        'status',
        'description',
        'average_rating',
        'category_id',
        'brand_id'
    ];

    protected $appends = ['main_image'];

    protected $casts = [
        'price_original' => 'decimal:0',
        'sale_price' => 'decimal:0',
        'average_rating' => 'decimal:1',
        'category_id' => 'integer',
        'brand_id' => 'integer'
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    // Đã đúng - sử dụng namespace user để tương thích
    public function images()
    {
        return $this->morphMany(Image::class, 'image_able')
                    ->where('image_able_type', 'App\\Models\\Product');
    }

    public function getMainImageAttribute()
    {
        if ($this->relationLoaded('images')) {
            $firstImage = $this->images->first();
            return $firstImage ? $firstImage->full_url : null;
        }
        return null;
    }

    public function scopeVisible($query)
    {
        return $query->where('status', '1');
    }

    public function scopeHidden($query)
    {
        return $query->where('status', '2');
    }

    public function getFormattedPriceOriginalAttribute()
    {
        return number_format($this->price_original, 0, ',', '.') . 'đ';
    }

    public function getFormattedSalePriceAttribute()
    {
        return number_format($this->sale_price, 0, ',', '.') . 'đ';
    }

    public function getStatusNameAttribute()
    {
        return $this->status == '2' ? 'Ẩn' : 'Hiện';
    }

    public function getDiscountPercentageAttribute()
    {
        if ($this->price_original > 0) {
            return round((($this->price_original - $this->sale_price) / $this->price_original) * 100);
        }
        return 0;
    }
}