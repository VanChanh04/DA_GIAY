<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Voucher extends Model
{
    use HasFactory;

    protected $table = 'vouchers';

    protected $fillable = [
        'voucher_name',
        'code',
        'discount_type',
        'discount_value',
        'max_discount_amount',
        'min_order_amount',
        'start_date',
        'end_date',
        'quantity',
        'status',
        'description'
    ];

    protected $casts = [
        'discount_value' => 'decimal:0',
        'max_discount_amount' => 'decimal:0',
        'min_order_amount' => 'decimal:0',
        'quantity' => 'decimal:0',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    const DISCOUNT_TYPE_PERCENT = '1';
    const DISCOUNT_TYPE_FIXED = '2';
    const DISCOUNT_TYPE_FREE_SHIPPING = '3';

    const STATUS_ACTIVE = '1';
    const STATUS_HIDDEN = '2';

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeVisible($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
                    ->where('start_date', '<=', now())
                    ->where('end_date', '>=', now())
                    ->whereNotNull('start_date')
                    ->whereNotNull('end_date');
    }

    public function getDiscountTypeTextAttribute()
    {
        return match($this->discount_type) {
            self::DISCOUNT_TYPE_PERCENT => 'Phần trăm',
            self::DISCOUNT_TYPE_FIXED => 'Số tiền cố định',
            self::DISCOUNT_TYPE_FREE_SHIPPING => 'Miễn phí vận chuyển',
            default => 'Không xác định'
        };
    }

    public function getStatusTextAttribute()
    {
        return match($this->status) {
            self::STATUS_ACTIVE => 'Hiển thị',
            self::STATUS_HIDDEN => 'Ẩn',
            default => 'Không xác định'
        };
    }

    public function getIsExpiredAttribute()
    {
        if (!$this->end_date) {
            return false;
        }
        return $this->end_date < now();
    }

    public function getIsUsableAttribute()
    {
        return $this->status === self::STATUS_ACTIVE &&
               $this->start_date && $this->start_date <= now() &&
               $this->end_date && $this->end_date >= now() &&
               $this->quantity > 0;
    }

    public function getFormattedDiscountAttribute()
    {
        return match($this->discount_type) {
            self::DISCOUNT_TYPE_PERCENT => $this->discount_value . '%',
            self::DISCOUNT_TYPE_FIXED => number_format($this->discount_value, 0, ',', '.') . ' VND',
            self::DISCOUNT_TYPE_FREE_SHIPPING => 'Miễn phí vận chuyển',
            default => $this->discount_value
        };
    }
}