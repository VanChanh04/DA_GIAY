<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin\Order;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class AdminOrders extends Controller
{
    /**
     * Lấy danh sách đơn hàng với filter và phân trang
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => 'nullable|in:1,2,3,4,5',
            'payment_status' => 'nullable|in:1,2',
            'payment_method' => 'nullable|in:1,2,3,4',
            'user_id' => 'nullable|integer|exists:users,id',
            'per_page' => 'nullable|integer|min:1|max:100',
            'search' => 'nullable|string|max:255',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        $query = Order::with(['user', 'shippingAddress', 'orderItems.product', 'orderItems.variant', 'voucher']);

        // Filter theo trạng thái đơn hàng
        if ($request->filled('status')) {
            $query->byStatus($request->status);
        }

        // Filter theo trạng thái thanh toán
        if ($request->filled('payment_status')) {
            $query->byPaymentStatus($request->payment_status);
        }

        // Filter theo phương thức thanh toán
        if ($request->filled('payment_method')) {
            $query->byPaymentMethod($request->payment_method);
        }

        // Filter theo user
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Tìm kiếm theo note hoặc thông tin người nhận
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('note', 'like', "%{$search}%")
                  ->orWhereHas('shippingAddress', function ($sq) use ($search) {
                      $sq->where('consignee', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        // Filter theo ngày tạo
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Sắp xếp theo ngày tạo mới nhất
        $query->orderBy('created_at', 'desc');

        $perPage = $request->get('per_page', 15);
        $orders = $query->paginate($perPage);

        // Format dữ liệu trả về
        $formattedOrders = $orders->map(function ($order) {
            return $this->formatOrderData($order);
        });

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách đơn hàng thành công',
            'data' => $formattedOrders,
            'meta' => [
                'current_page' => $orders->currentPage(),
                'from' => $orders->firstItem(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'to' => $orders->lastItem(),
                'total' => $orders->total(),
            ]
        ]);
    }

    /**
     * Lấy chi tiết đơn hàng
     */
    public function show($id): JsonResponse
    {
        $order = Order::with(['user', 'shippingAddress', 'orderItems.product.category', 'orderItems.product.brand', 'orderItems.variant', 'voucher'])
                     ->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy đơn hàng'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Lấy thông tin đơn hàng thành công',
            'data' => $this->formatOrderData($order)
        ]);
    }

    /**
     * Cập nhật trạng thái đơn hàng
     */
    public function updateStatus(Request $request, $id): JsonResponse
    {
        $request->validate([
            'status' => [
                'required',
                Rule::in(['1', '2', '3', '4', '5'])
            ],
            'note' => 'nullable|string|max:255'
        ]);

        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy đơn hàng'
            ], 404);
        }

        // Kiểm tra logic chuyển trạng thái cho admin
        $currentStatus = $order->status;
        $newStatus = $request->status;

        if (!$this->canAdminUpdateStatus($currentStatus, $newStatus)) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể chuyển trạng thái từ ' . $order->status_text . ' sang ' . $this->getStatusText($newStatus)
            ], 400);
        }

        $order->update([
            'status' => $newStatus,
            'note' => $request->note ?? $order->note
        ]);

        $order->load(['user', 'shippingAddress', 'orderItems.product.category', 'orderItems.product.brand', 'orderItems.variant', 'voucher']);

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật trạng thái đơn hàng thành công',
            'data' => $this->formatOrderData($order)
        ]);
    }

    /**
     * Cập nhật trạng thái thanh toán
     */
    public function updatePaymentStatus(Request $request, $id): JsonResponse
    {
        $request->validate([
            'payment_status' => [
                'required',
                Rule::in(['1', '2'])
            ]
        ]);

        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy đơn hàng'
            ], 404);
        }

        $order->update([
            'payment_status' => $request->payment_status
        ]);

        $order->load(['user', 'shippingAddress', 'orderItems.product.category', 'orderItems.product.brand', 'orderItems.variant', 'voucher']);

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật trạng thái thanh toán thành công',
            'data' => $this->formatOrderData($order)
        ]);
    }

    /**
     * Cập nhật hàng loạt trạng thái đơn hàng
     */
    public function bulkUpdateStatus(Request $request): JsonResponse
    {
        $request->validate([
            'order_ids' => 'required|array',
            'order_ids.*' => 'integer|exists:orders,id',
            'status' => [
                'required',
                Rule::in(['1', '2', '3', '4', '5'])
            ]
        ]);

        $orders = Order::whereIn('id', $request->order_ids)->get();
        $updated = 0;
        $errors = [];

        foreach ($orders as $order) {
            if ($this->canAdminUpdateStatus($order->status, $request->status)) {
                $order->update(['status' => $request->status]);
                $updated++;
            } else {
                $errors[] = "Đơn hàng #{$order->id}: Không thể chuyển từ {$order->status_text} sang " . $this->getStatusText($request->status);
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Đã cập nhật {$updated} đơn hàng thành công",
            'data' => [
                'updated_count' => $updated,
                'errors' => $errors
            ]
        ]);
    }

    /**
     * Lấy thống kê đơn hàng
     */
    public function getStats(): JsonResponse
    {
        $stats = [
            'total_orders' => Order::count(),
            'pending_orders' => Order::byStatus(Order::STATUS_PENDING)->count(),
            'confirmed_orders' => Order::byStatus(Order::STATUS_CONFIRMED)->count(),
            'shipped_orders' => Order::byStatus(Order::STATUS_SHIPPED)->count(),
            'delivered_orders' => Order::byStatus(Order::STATUS_DELIVERED)->count(),
            'cancelled_orders' => Order::byStatus(Order::STATUS_CANCELLED)->count(), // Sửa từ returned thành cancelled
            'paid_orders' => Order::byPaymentStatus(Order::PAYMENT_STATUS_PAID)->count(),
            'unpaid_orders' => Order::byPaymentStatus(Order::PAYMENT_STATUS_UNPAID)->count(),
            'total_revenue' => Order::byStatus(Order::STATUS_DELIVERED)
                                   ->byPaymentStatus(Order::PAYMENT_STATUS_PAID)
                                   ->sum('total_amount'),
            'revenue_by_payment_method' => [
                'cod' => Order::byPaymentMethod(Order::PAYMENT_METHOD_COD)
                              ->byStatus(Order::STATUS_DELIVERED)
                              ->byPaymentStatus(Order::PAYMENT_STATUS_PAID)
                              ->sum('total_amount'),
                'vnpay' => Order::byPaymentMethod(Order::PAYMENT_METHOD_VNPAY)
                                ->byStatus(Order::STATUS_DELIVERED)
                                ->byPaymentStatus(Order::PAYMENT_STATUS_PAID)
                                ->sum('total_amount'),
                'transfer' => Order::byPaymentMethod(Order::PAYMENT_METHOD_TRANSFER)
                                   ->byStatus(Order::STATUS_DELIVERED)
                                   ->byPaymentStatus(Order::PAYMENT_STATUS_PAID)
                                   ->sum('total_amount'),
                'qr' => Order::byPaymentMethod(Order::PAYMENT_METHOD_QR)
                             ->byStatus(Order::STATUS_DELIVERED)
                             ->byPaymentStatus(Order::PAYMENT_STATUS_PAID)
                             ->sum('total_amount'),
            ]
        ];

        return response()->json([
            'success' => true,
            'message' => 'Lấy thống kê đơn hàng thành công',
            'data' => $stats
        ]);
    }

    /**
     * Format dữ liệu đơn hàng để trả về
     */
    private function formatOrderData($order): array
    {
        return [
            'id' => $order->id,
            'user_id' => $order->user_id,
            'status' => [
                'code' => $order->status,
                'text' => $order->status_text
            ],
            'total_amount' => $order->total_amount,
            'payment_status' => [
                'code' => $order->payment_status,
                'text' => $order->payment_status_text
            ],
            'payment_method' => [
                'code' => $order->payment_method,
                'text' => $order->payment_method_text
            ],
            'note' => $order->note,
            'voucher_id' => $order->voucher_id,
            'user' => $order->user ? [
                'id' => $order->user->id,
                'name' => $order->user->name,
                'email' => $order->user->email,
            ] : null,
            'shipping_address' => $order->shippingAddress ? [
                'id' => $order->shippingAddress->id,
                'consignee' => $order->shippingAddress->consignee,
                'phone' => $order->shippingAddress->phone,
                'address' => $order->shippingAddress->address,
                'date_deveiced' => $order->shippingAddress->date_deveiced?->format('Y-m-d'),
            ] : null,
            'order_items' => $order->orderItems->map(function ($item) {
                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'quantity' => $item->quantity,
                    'price' => $item->price,
                    'total_price' => $item->total_price,
                    'product' => $item->product ? [
                        'id' => $item->product->id,
                        'product_name' => $item->product->product_name,
                        'price_original' => $item->product->price_original,
                        'sale_price' => $item->product->sale_price,
                        'formatted_price_original' => $item->product->formatted_price_original,
                        'formatted_sale_price' => $item->product->formatted_sale_price,
                        'discount_percentage' => $item->product->discount_percentage,
                        'main_image' => $item->product->main_image,
                        'status' => $item->product->status,
                        'status_name' => $item->product->status_name,
                        'average_rating' => $item->product->average_rating,
                        'category' => $item->product->category ? [
                            'id' => $item->product->category->id,
                            'name' => $item->product->category->name ?? null
                        ] : null,
                        'brand' => $item->product->brand ? [
                            'id' => $item->product->brand->id,
                            'name' => $item->product->brand->name ?? null
                        ] : null
                    ] : null,
                    'variant' => $item->variant ? [
                        'id' => $item->variant->id,
                        'size' => $item->variant->size,
                        'stock_quantity' => $item->variant->stock_quantity,
                        'stock_status' => $item->variant->stock_status,
                    ] : null,
                ];
            }),
            'voucher' => $order->voucher ? [
                'id' => $order->voucher->id,
                'code' => $order->voucher->code,
                'discount' => $order->voucher->discount ?? 0,
                'discount_type' => $order->voucher->discount_type ?? 'fixed',
            ] : null,
            'created_at' => $order->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $order->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Kiểm tra admin có thể chuyển trạng thái hay không
     * Admin có quyền cao hơn user, có thể hủy ở trạng thái 1 và 2
     */
    private function canAdminUpdateStatus($currentStatus, $newStatus): bool
    {
        // Logic chuyển trạng thái cho admin:
        // 1 (Chờ xác nhận) -> 2 (Xác nhận) hoặc 5 (Hủy)
        // 2 (Xác nhận) -> 3 (Đã vận chuyển) hoặc 5 (Hủy) 
        // 3 (Đã vận chuyển) -> 4 (Đã giao)
        // 4 (Đã giao) -> không thể chuyển (đã hoàn thành)
        // 5 (Đã hủy) -> không thể chuyển (đã kết thúc)

        $allowedTransitions = [
            '1' => ['2', '5'], // Chờ xác nhận -> Xác nhận hoặc Hủy
            '2' => ['3', '5'], // Xác nhận -> Vận chuyển hoặc Hủy
            '3' => ['4'],      // Đã vận chuyển -> Đã giao (không cho phép hủy khi đang vận chuyển)
            '4' => [],         // Đã giao -> không thể chuyển
            '5' => []          // Đã hủy -> không thể chuyển
        ];

        return in_array($newStatus, $allowedTransitions[$currentStatus] ?? []);
    }

    /**
     * Kiểm tra user có thể chuyển trạng thái hay không
     * User chỉ có thể hủy ở trạng thái chờ xác nhận
     */
    private function canUserUpdateStatus($currentStatus, $newStatus): bool
    {
        // Logic chuyển trạng thái cho user:
        // 1 (Chờ xác nhận) -> 5 (Hủy) - chỉ cho phép hủy
        // Các trạng thái khác -> không thể thay đổi

        $allowedTransitions = [
            '1' => ['5'], // Chờ xác nhận -> chỉ cho phép Hủy
            '2' => [],    // Xác nhận -> không thể thay đổi
            '3' => [],    // Đã vận chuyển -> không thể thay đổi
            '4' => [],    // Đã giao -> không thể thay đổi
            '5' => []     // Đã hủy -> không thể thay đổi
        ];

        return in_array($newStatus, $allowedTransitions[$currentStatus] ?? []);
    }

    /**
     * Lấy text của trạng thái
     */
    private function getStatusText($status): string
    {
        $statuses = [
            '1' => 'Chờ xác nhận',
            '2' => 'Xác nhận',
            '3' => 'Đã vận chuyển',
            '4' => 'Đã giao',
            '5' => 'Đã hủy' // Sửa từ 'Hủy' thành 'Đã hủy'
        ];

        return $statuses[$status] ?? 'Không xác định';
    }
}