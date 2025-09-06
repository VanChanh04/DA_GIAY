<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'product_id',
        'parent_id',
        'status',
        'comment_content',
        'has_admin_reply',
        'admin_replied_at'
    ];

    protected $casts = [
        'has_admin_reply' => 'boolean',
        'admin_replied_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function parent()
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    public function replies()
    {
        return $this->hasMany(Comment::class, 'parent_id')->where('status', 'Hiện thị');
    }

    public function allReplies()
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    public function scopeVisible($query)
    {
        return $query->where('status', 'Hiện thị');
    }

    public function scopeMainComments($query)
    {
        return $query->whereNull('parent_id');
    }

    public function scopeReplies($query)
    {
        return $query->whereNotNull('parent_id');
    }

    public function scopeForProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    public function markAsHasAdminReply()
    {
        $this->update([
            'has_admin_reply' => true,
            'admin_replied_at' => now()
        ]);
    }
}