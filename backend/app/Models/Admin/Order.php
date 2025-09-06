<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Admin\User;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'status',
        'total_amount',
        'payment_status',
        'payment_method',
        'note',
        'shipping_id',
        'voucher_id'
    ];

    protected $casts = [
        'total_amount' => 'decimal:0',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    // Constants cho trạng thái đơn hàng - ĐÃ CẬP NHẬT
    const STATUS_PENDING = '1';           // Chờ xác nhận
    const STATUS_CONFIRMED = '2';         // Xác nhận
    const STATUS_SHIPPED = '3';           // Đã vận chuyển
    const STATUS_DELIVERED = '4';         // Đã giao
    const STATUS_CANCELLED = '5';         // Đã hủy (đã sửa từ RETURNED)

    // Constants cho phương thức thanh toán
    const PAYMENT_METHOD_COD = '1';       // Thanh toán khi nhận hàng
    const PAYMENT_METHOD_VNPAY = '2';     // VNPay
    const PAYMENT_METHOD_TRANSFER = '3';  // Chuyển khoản
    const PAYMENT_METHOD_QR = '4';        // Thanh toán QR

    // Constants cho trạng thái thanh toán
    const PAYMENT_STATUS_UNPAID = '1';    // Chưa thanh toán
    const PAYMENT_STATUS_PAID = '2';      // Đã thanh toán

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function shippingAddress()
    {
        return $this->belongsTo(ShippingAddress::class, 'shipping_id');
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    // Accessor methods - ĐÃ CẬP NHẬT
    public function getStatusTextAttribute()
    {
        $statuses = [
            self::STATUS_PENDING => 'Chờ xác nhận',
            self::STATUS_CONFIRMED => 'Xác nhận',
            self::STATUS_SHIPPED => 'Đã vận chuyển',
            self::STATUS_DELIVERED => 'Đã giao',
            self::STATUS_CANCELLED => 'Đã hủy'  // Đã sửa từ 'Hủy' thành 'Đã hủy'
        ];

        return $statuses[$this->status] ?? 'Không xác định';
    }

    public function getPaymentMethodTextAttribute()
    {
        $methods = [
            self::PAYMENT_METHOD_COD => 'Thanh toán khi nhận hàng',
            self::PAYMENT_METHOD_VNPAY => 'VNPay',
            self::PAYMENT_METHOD_TRANSFER => 'Chuyển khoản',
            self::PAYMENT_METHOD_QR => 'Thanh toán QR'
        ];

        return $methods[$this->payment_method] ?? 'Không xác định';
    }

    public function getPaymentStatusTextAttribute()
    {
        $statuses = [
            self::PAYMENT_STATUS_UNPAID => 'Chưa thanh toán',
            self::PAYMENT_STATUS_PAID => 'Đã thanh toán'
        ];

        return $statuses[$this->payment_status] ?? 'Không xác định';
    }

    // Scopes
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByPaymentStatus($query, $paymentStatus)
    {
        return $query->where('payment_status', $paymentStatus);
    }

    public function scopeByPaymentMethod($query, $paymentMethod)
    {
        return $query->where('payment_method', $paymentMethod);
    }

    // Thêm các phương thức hỗ trợ logic nghiệp vụ
    
    /**
     * Kiểm tra đơn hàng có thể hủy không (cho Admin)
     */
    public function canBeCancelledByAdmin(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING,    // Chờ xác nhận
            self::STATUS_CONFIRMED   // Xác nhận
        ]);
    }

    /**
     * Kiểm tra đơn hàng có thể hủy không (cho User)
     */
    public function canBeCancelledByUser(): bool
    {
        return $this->status === self::STATUS_PENDING; // Chỉ cho phép hủy ở trạng thái chờ xác nhận
    }

    /**
     * Kiểm tra đơn hàng đã hoàn thành chưa
     */
    public function isCompleted(): bool
    {
        return in_array($this->status, [
            self::STATUS_DELIVERED,  // Đã giao
            self::STATUS_CANCELLED   // Đã hủy
        ]);
    }

    /**
     * Kiểm tra đơn hàng có thể cập nhật trạng thái thanh toán không
     */
    public function canUpdatePaymentStatus(): bool
    {
        return !in_array($this->status, [
            self::STATUS_CANCELLED   // Không cho phép cập nhật thanh toán cho đơn đã hủy
        ]);
    }

    /**
     * Lấy danh sách trạng thái có thể chuyển đến (cho Admin)
     */
    public function getAvailableStatusTransitionsForAdmin(): array
    {
        $transitions = [
            self::STATUS_PENDING => [self::STATUS_CONFIRMED, self::STATUS_CANCELLED],
            self::STATUS_CONFIRMED => [self::STATUS_SHIPPED, self::STATUS_CANCELLED],
            self::STATUS_SHIPPED => [self::STATUS_DELIVERED],
            self::STATUS_DELIVERED => [],
            self::STATUS_CANCELLED => []
        ];

        return $transitions[$this->status] ?? [];
    }

    /**
     * Lấy danh sách trạng thái có thể chuyển đến (cho User)
     */
    public function getAvailableStatusTransitionsForUser(): array
    {
        $transitions = [
            self::STATUS_PENDING => [self::STATUS_CANCELLED],  // Chỉ cho phép hủy
            self::STATUS_CONFIRMED => [],
            self::STATUS_SHIPPED => [],
            self::STATUS_DELIVERED => [],
            self::STATUS_CANCELLED => []
        ];

        return $transitions[$this->status] ?? [];
    }

    /**
     * Kiểm tra có thể chuyển sang trạng thái mới không (cho Admin)
     */
    public function canTransitionToStatusByAdmin(string $newStatus): bool
    {
        return in_array($newStatus, $this->getAvailableStatusTransitionsForAdmin());
    }

    /**
     * Kiểm tra có thể chuyển sang trạng thái mới không (cho User)
     */
    public function canTransitionToStatusByUser(string $newStatus): bool
    {
        return in_array($newStatus, $this->getAvailableStatusTransitionsForUser());
    }

    /**
     * Lấy màu sắc CSS class cho trạng thái
     */
    public function getStatusCssClassAttribute(): string
    {
        $classes = [
            self::STATUS_PENDING => 'status-pending',
            self::STATUS_CONFIRMED => 'status-confirmed',
            self::STATUS_SHIPPED => 'status-shipping',
            self::STATUS_DELIVERED => 'status-delivered',
            self::STATUS_CANCELLED => 'status-cancelled'
        ];

        return $classes[$this->status] ?? 'status-pending';
    }

    /**
     * Lấy icon cho trạng thái
     */
    public function getStatusIconAttribute(): string
    {
        $icons = [
            self::STATUS_PENDING => 'bi-clock',
            self::STATUS_CONFIRMED => 'bi-check-circle',
            self::STATUS_SHIPPED => 'bi-truck',
            self::STATUS_DELIVERED => 'bi-check-circle-fill',
            self::STATUS_CANCELLED => 'bi-x-circle'
        ];

        return $icons[$this->status] ?? 'bi-question-circle';
    }

    /**
     * Scope để lấy đơn hàng theo khoảng thời gian
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Scope để lấy đơn hàng đã hoàn thành
     */
    public function scopeCompleted($query)
    {
        return $query->whereIn('status', [self::STATUS_DELIVERED, self::STATUS_CANCELLED]);
    }

    /**
     * Scope để lấy đơn hàng đang xử lý
     */
    public function scopeInProgress($query)
    {
        return $query->whereIn('status', [
            self::STATUS_PENDING, 
            self::STATUS_CONFIRMED, 
            self::STATUS_SHIPPED
        ]);
    }

    /**
     * Scope để lấy đơn hàng có thể hủy (cho Admin)
     */
    public function scopeCancellableByAdmin($query)
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_CONFIRMED]);
    }

    /**
     * Scope để lấy đơn hàng có thể hủy (cho User)
     */
    public function scopeCancellableByUser($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }
}