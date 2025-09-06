<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Category extends Model
{
    use HasFactory;

    protected $table = 'categories';

    protected $fillable = [
        'category_name',
        'description',
        'status'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    protected $appends = [
        'status_text',
        'created_at_formatted',
        'updated_at_formatted'
    ];

    public function scopeActive($query)
    {
        return $query->where('status', '1');
    }

    public function scopeHidden($query)
    {
        return $query->where('status', '2');
    }

    public function scopeOrderByName($query, $direction = 'asc')
    {
        return $query->orderBy('category_name', $direction);
    }

    public function scopeOrderByCreated($query, $direction = 'desc')
    {
        return $query->orderBy('created_at', $direction);
    }

    public function getStatusTextAttribute()
    {
        return $this->status === '1' ? 'Hiển thị' : 'Ẩn';
    }

    public function getCreatedAtFormattedAttribute()
    {
        return $this->created_at ? $this->created_at->format('d/m/Y H:i:s') : null;
    }

    public function getUpdatedAtFormattedAttribute()
    {
        return $this->updated_at ? $this->updated_at->format('d/m/Y H:i:s') : null;
    }

    public function isActive()
    {
        return $this->status === '1';
    }

    public function isHidden()
    {
        return $this->status === '2';
    }

    public function getAllCategories($orderBy = 'created_at', $direction = 'desc')
    {
        return $this->orderBy($orderBy, $direction)->get();
    }

    public function getActiveCategories($orderBy = 'category_name', $direction = 'asc')
    {
        return $this->active()->orderBy($orderBy, $direction)->get();
    }

    public function getHiddenCategories($orderBy = 'category_name', $direction = 'asc')
    {
        return $this->hidden()->orderBy($orderBy, $direction)->get();
    }

    public function searchByName($name)
    {
        return $this->where('category_name', 'LIKE', "%{$name}%")->get();
    }

    public function countByStatus($status = null)
    {
        if ($status) {
            return $this->where('status', $status)->count();
        }
        
        return [
            'total' => $this->count(),
            'active' => $this->active()->count(),
            'hidden' => $this->hidden()->count()
        ];
    }

    public function toggleStatus()
    {
        $this->status = $this->status === '1' ? '2' : '1';
        return $this->save();
    }

    public function hide()
    {
        $this->status = '2';
        return $this->save();
    }

    public function showCategory()
    {
        $this->status = '1';
        return $this->save();
    }

    public function getRecentCategories($limit = 5)
    {
        return $this->orderByCreated('desc')->limit($limit)->get();
    }

    public static function createRules()
    {
        return [
            'category_name' => 'required|string|max:100|unique:categories,category_name',
            'description' => 'required|string',
            'status' => 'required|in:1,2'
        ];
    }

    public static function updateRules($id)
    {
        return [
            'category_name' => 'required|string|max:100|unique:categories,category_name,' . $id,
            'description' => 'required|string',
            'status' => 'required|in:1,2'
        ];
    }

    public static function validationMessages()
    {
        return [
            'category_name.required' => 'Tên danh mục là bắt buộc',
            'category_name.max' => 'Tên danh mục không được vượt quá 100 ký tự',
            'category_name.unique' => 'Tên danh mục đã tồn tại',
            'description.required' => 'Mô tả là bắt buộc',
            'status.required' => 'Trạng thái là bắt buộc',
            'status.in' => 'Trạng thái không hợp lệ (chỉ nhận 1 hoặc 2)'
        ];
    }
}