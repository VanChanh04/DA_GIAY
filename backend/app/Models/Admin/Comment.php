<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Comment extends Model
{
    protected $table = 'comments';
    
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
        'updated_at' => 'datetime',
    ];

    /**
     * Quan hệ với User
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Quan hệ với Product
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Quan hệ với comment cha
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    /**
     * Quan hệ với các comment con
     */
    public function children(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    /**
     * Quan hệ với admin replies
     */
    public function adminReplies(): HasMany
    {
        return $this->hasMany(AdminReply::class, 'comment_id');
    }

    /**
     * Quan hệ với admin reply đầu tiên (hiển thị)
     */
    public function firstAdminReply(): HasOne
    {
        return $this->hasOne(AdminReply::class, 'comment_id')->where('status', 'Hiện thị')->oldest();
    }

    /**
     * Scope để lấy comments gốc (không có parent)
     */
    public function scopeRootComments($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Scope để lọc comments đang hiển thị
     */
    public function scopeVisible($query)
    {
        return $query->where('status', 'Hiện thị');
    }

    /**
     * Scope để lọc comments đã ẩn
     */
    public function scopeHidden($query)
    {
        return $query->where('status', 'Ẩn');
    }
}