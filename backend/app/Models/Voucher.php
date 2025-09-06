<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Voucher extends Model
{
    const STATUS_ACTIVE = 1;
    const STATUS_HIDDEN = 2;

    const DISCOUNT_TYPE_FIXED = 1;
    const DISCOUNT_TYPE_PERCENT = 2;
    const DISCOUNT_TYPE_SHIPPING = 3;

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
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'discount_value' => 'decimal:2',
        'max_discount_amount' => 'decimal:2',
        'min_order_amount' => 'decimal:2',
    ];

    public function scopeVisible($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeUsable($query)
    {
        return $query->visible()
                    ->where('quantity', '>', 0)
                    ->where('start_date', '<=', now())
                    ->where('end_date', '>=', now());
    }

    public function getDiscountTypeTextAttribute()
    {
        switch ($this->discount_type) {
            case self::DISCOUNT_TYPE_FIXED:
                return 'Giảm giá cố định';
            case self::DISCOUNT_TYPE_PERCENT:
                return 'Giảm giá theo %';
            case self::DISCOUNT_TYPE_SHIPPING:
                return 'Miễn phí ship';
            default:
                return 'Không xác định';
        }
    }

    public function getStatusTextAttribute()
    {
        switch ($this->status) {
            case self::STATUS_ACTIVE:
                return 'Kích hoạt';
            case self::STATUS_HIDDEN:
                return 'Ẩn';
            default:
                return 'Không xác định';
        }
    }

    public function getFormattedDiscountAttribute()
    {
        switch ($this->discount_type) {
            case self::DISCOUNT_TYPE_FIXED:
                return number_format($this->discount_value, 0, ',', '.') . ' VND';
            case self::DISCOUNT_TYPE_PERCENT:
                return $this->discount_value . '%';
            case self::DISCOUNT_TYPE_SHIPPING:
                return 'Miễn phí ship';
            default:
                return $this->discount_value;
        }
    }

    public function getIsExpiredAttribute()
    {
        return $this->end_date < now();
    }

    public function getIsUsableAttribute()
    {
        return $this->status == self::STATUS_ACTIVE 
            && $this->quantity > 0 
            && $this->start_date <= now() 
            && $this->end_date >= now();
    }

    public function calculateDiscount($orderAmount)
    {
        if (!$this->is_usable) {
            return 0;
        }

        if ($orderAmount < $this->min_order_amount) {
            return 0;
        }

        switch ($this->discount_type) {
            case self::DISCOUNT_TYPE_FIXED:
                return min($this->discount_value, $this->max_discount_amount);
                
            case self::DISCOUNT_TYPE_PERCENT:
                $discount = ($orderAmount * $this->discount_value) / 100;
                return min($discount, $this->max_discount_amount);
                
            case self::DISCOUNT_TYPE_SHIPPING:
                return $this->discount_value;
                
            default:
                return 0;
        }
    }

    public function canApplyTo($orderAmount)
    {
        return $this->is_usable && $orderAmount >= $this->min_order_amount;
    }
}