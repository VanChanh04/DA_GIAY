<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Image extends Model
{
    use HasFactory;

    protected $appends = ['full_url'];

    protected $fillable = [
        'url',
        'image_able_id',
        'image_able_type'
    ];

    public function imageable()
    {
        return $this->morphTo();
    }

    public function getFullUrlAttribute()
    {
        return asset('src/assets/images/' . $this->url);
    }

    public function scopeForProducts($query)
    {
        return $query->where('image_able_type', 'App\\Models\\Product');
    }
}