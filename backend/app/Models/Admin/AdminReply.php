<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminReply extends Model
{
    protected $table = 'admin_replies';
    
    protected $fillable = [
        'comment_id',
        'admin_id',
        'reply_content',
        'status'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Quan hệ với Comment
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'comment_id');
    }

    /**
     * Quan hệ với Admin (User)
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Scope để lọc replies đang hiển thị
     */
    public function scopeVisible($query)
    {
        return $query->where('status', 'Hiện thị');
    }

    /**
     * Scope để lọc replies đã ẩn
     */
    public function scopeHidden($query)
    {
        return $query->where('status', 'Ẩn');
    }
}