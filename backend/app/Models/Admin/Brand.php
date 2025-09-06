<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Brand extends Model
{
    use HasFactory;

    protected $table = 'brands';

    protected $fillable = [
        'brand_name',
        'brand_logo',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function getBrandLogoUrlAttribute()
    {
        if ($this->brand_logo) {
            return asset('storage/brands/' . $this->brand_logo);
        }
        return null;
    }

    public function scopeWithLogo($query)
    {
        return $query->whereNotNull('brand_logo');
    }

    public function scopeSearch($query, $search)
    {
        if ($search) {
            return $query->where('brand_name', 'LIKE', "%{$search}%");
        }
        return $query;
    }
}