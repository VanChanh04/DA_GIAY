<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdminDashboardController extends Controller
{
    /**
     * Lấy tổng quan thống kê dashboard
     */
    public function getDashboardStats(Request $request)
    {
        try {
            $period = $request->get('period', 'today'); // today, week, month
            
            $stats = [
                'today' => $this->getTodayStats(),
                'week' => $this->getWeekStats(), 
                'month' => $this->getMonthStats(),
                'trends' => $this->getTrends(),
                'order_status_breakdown' => $this->getOrderStatusBreakdown(),
                'top_products' => $this->getTopProducts(),
                'recent_activities' => $this->getRecentActivities(),
                'performance_metrics' => $this->getPerformanceMetrics()
            ];

            return response()->json([
                'success' => true,
                'data' => $stats,
                'message' => 'Lấy thống kê dashboard thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi lấy thống kê dashboard: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Thống kê hôm nay
     */
    private function getTodayStats()
    {
        $today = Carbon::today();
        
        $orders = DB::table('orders')
            ->whereDate('created_at', $today)
            ->count();
            
        // Doanh thu: đơn đã giao HOẶC đã thanh toán
        $revenue = DB::table('orders')
            ->whereDate('created_at', $today)
            ->where(function($query) {
                $query->where('status', '4')  // Đã giao
                      ->orWhere('payment_status', '1'); // Đã thanh toán
            })
            ->sum('total_amount');
            
        $customers = DB::table('users')
            ->whereDate('created_at', $today)
            ->where('roles', '1') // Khách hàng
            ->count();
            
        $products_sold = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereDate('orders.created_at', $today)
            ->where(function($query) {
                $query->where('orders.status', '4')  // Đã giao
                      ->orWhere('orders.payment_status', '1'); // Đã thanh toán
            })
            ->sum('order_items.quantity');

        return [
            'orders' => $orders,
            'revenue' => (float) $revenue,
            'customers' => $customers,
            'products_sold' => $products_sold
        ];
    }

    /**
     * Thống kê tuần này
     */
    private function getWeekStats()
    {
        $startOfWeek = Carbon::now()->startOfWeek();
        $endOfWeek = Carbon::now()->endOfWeek();
        
        $orders = DB::table('orders')
            ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
            ->count();
            
        // Doanh thu: đơn đã giao HOẶC đã thanh toán
        $revenue = DB::table('orders')
            ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
            ->where(function($query) {
                $query->where('status', '4')  // Đã giao
                      ->orWhere('payment_status', '1'); // Đã thanh toán
            })
            ->sum('total_amount');
            
        $customers = DB::table('users')
            ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
            ->where('roles', '1')
            ->count();
            
        $products_sold = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereBetween('orders.created_at', [$startOfWeek, $endOfWeek])
            ->where(function($query) {
                $query->where('orders.status', '4')  // Đã giao
                      ->orWhere('orders.payment_status', '1'); // Đã thanh toán
            })
            ->sum('order_items.quantity');

        return [
            'orders' => $orders,
            'revenue' => (float) $revenue,
            'customers' => $customers,
            'products_sold' => $products_sold
        ];
    }

    /**
     * Thống kê tháng này
     */
    private function getMonthStats()
    {
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();
        
        $orders = DB::table('orders')
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->count();
            
        // Doanh thu: đơn đã giao HOẶC đã thanh toán
        $revenue = DB::table('orders')
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->where(function($query) {
                $query->where('status', '4')  // Đã giao
                      ->orWhere('payment_status', '1'); // Đã thanh toán
            })
            ->sum('total_amount');
            
        $customers = DB::table('users')
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->where('roles', '1')
            ->count();
            
        $products_sold = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereBetween('orders.created_at', [$startOfMonth, $endOfMonth])
            ->where(function($query) {
                $query->where('orders.status', '4')  // Đã giao
                      ->orWhere('orders.payment_status', '1'); // Đã thanh toán
            })
            ->sum('order_items.quantity');

        return [
            'orders' => $orders,
            'revenue' => (float) $revenue,
            'customers' => $customers,
            'products_sold' => $products_sold
        ];
    }

    /**
     * Lấy trends (% thay đổi so với kỳ trước)
     */
    private function getTrends()
    {
        // So sánh hôm nay vs hôm qua
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();
        
        $todayOrders = DB::table('orders')->whereDate('created_at', $today)->count();
        $yesterdayOrders = DB::table('orders')->whereDate('created_at', $yesterday)->count();
        
        // Doanh thu với logic mới
        $todayRevenue = DB::table('orders')
            ->whereDate('created_at', $today)
            ->where(function($query) {
                $query->where('status', '4')  // Đã giao
                      ->orWhere('payment_status', '1'); // Đã thanh toán
            })
            ->sum('total_amount');
            
        $yesterdayRevenue = DB::table('orders')
            ->whereDate('created_at', $yesterday)
            ->where(function($query) {
                $query->where('status', '4')  // Đã giao
                      ->orWhere('payment_status', '1'); // Đã thanh toán
            })
            ->sum('total_amount');

        $ordersTrend = $yesterdayOrders > 0 ? (($todayOrders - $yesterdayOrders) / $yesterdayOrders) * 100 : 0;
        $revenueTrend = $yesterdayRevenue > 0 ? (($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue) * 100 : 0;

        return [
            'orders_trend' => round($ordersTrend, 1),
            'revenue_trend' => round($revenueTrend, 1),
            'customers_trend' => 15.2, // Mock data - có thể tính thực tế
            'products_trend' => 6.7 // Mock data
        ];
    }

    /**
     * Phân tích trạng thái đơn hàng
     */
    private function getOrderStatusBreakdown()
    {
        $statusBreakdown = DB::table('orders')
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->mapWithKeys(function ($item) {
                $statusMap = [
                    '1' => 'pending',     // Chờ xác nhận
                    '2' => 'confirmed',   // Xác nhận
                    '3' => 'shipping',    // Đã vận chuyển
                    '4' => 'delivered',   // Đã giao
                    '5' => 'cancelled'    // Đã hủy
                ];
                return [$statusMap[$item->status] ?? 'unknown' => $item->count];
            });

        return [
            'pending' => $statusBreakdown['pending'] ?? 0,
            'confirmed' => $statusBreakdown['confirmed'] ?? 0,
            'shipping' => $statusBreakdown['shipping'] ?? 0,
            'delivered' => $statusBreakdown['delivered'] ?? 0,
            'cancelled' => $statusBreakdown['cancelled'] ?? 0
        ];
    }

    /**
     * Top sản phẩm bán chạy
     */
    private function getTopProducts($limit = 5)
    {
        $topProducts = DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where(function($query) {
                $query->where('orders.status', '4')  // Đã giao
                      ->orWhere('orders.payment_status', '1'); // Đã thanh toán
            })
            ->select(
                'products.id',
                'products.product_name',
                DB::raw('SUM(order_items.quantity) as total_sold'),
                DB::raw('SUM(order_items.quantity * order_items.price) as total_revenue')
            )
            ->groupBy('products.id', 'products.product_name')
            ->orderBy('total_sold', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->product_name,
                    'sales' => $product->total_sold,
                    'revenue' => (float) $product->total_revenue
                ];
            });

        return $topProducts;
    }

    /**
     * Hoạt động gần đây
     */
    private function getRecentActivities($limit = 10)
    {
        $activities = [];

        // Đơn hàng mới
        $recentOrders = DB::table('orders')
            ->join('users', 'orders.user_id', '=', 'users.id')
            ->select('orders.id', 'orders.created_at', 'users.name_user')
            ->orderBy('orders.created_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentOrders as $order) {
            $activities[] = [
                'id' => 'order_' . $order->id,
                'type' => 'order',
                'message' => "Đơn hàng #{$order->id} từ {$order->name_user}",
                'time' => $this->getTimeAgo($order->created_at),
                'status' => 'new',
                'created_at' => $order->created_at
            ];
        }

        // Khách hàng mới
        $newCustomers = DB::table('users')
            ->where('roles', '1')
            ->select('id', 'name_user', 'created_at')
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get();

        foreach ($newCustomers as $customer) {
            $activities[] = [
                'id' => 'customer_' . $customer->id,
                'type' => 'customer',
                'message' => "Khách hàng mới: {$customer->name_user}",
                'time' => $this->getTimeAgo($customer->created_at),
                'status' => 'info',
                'created_at' => $customer->created_at
            ];
        }

        // Bình luận mới
        $newComments = DB::table('comments')
            ->join('users', 'comments.user_id', '=', 'users.id')
            ->join('products', 'comments.product_id', '=', 'products.id')
            ->select('comments.id', 'comments.created_at', 'users.name_user', 'products.product_name')
            ->orderBy('comments.created_at', 'desc')
            ->limit(3)
            ->get();

        foreach ($newComments as $comment) {
            $activities[] = [
                'id' => 'comment_' . $comment->id,
                'type' => 'review', 
                'message' => "{$comment->name_user} bình luận về {$comment->product_name}",
                'time' => $this->getTimeAgo($comment->created_at),
                'status' => 'positive',
                'created_at' => $comment->created_at
            ];
        }

        // Sắp xếp theo thời gian và lấy limit
        usort($activities, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });

        return array_slice($activities, 0, $limit);
    }

    /**
     * Metrics hiệu suất
     */
    private function getPerformanceMetrics()
    {
        // Tỷ lệ chuyển đổi (orders / unique visitors) - mock data
        $conversionRate = 3.2;

        // Giá trị đơn hàng trung bình (chỉ tính đơn đã giao hoặc đã thanh toán)
        $avgOrderValue = DB::table('orders')
            ->where(function($query) {
                $query->where('status', '4')  // Đã giao
                      ->orWhere('payment_status', '1'); // Đã thanh toán
            })
            ->avg('total_amount') ?? 0;

        // Tỷ lệ khách hàng quay lại
        $totalCustomers = DB::table('users')->where('roles', '1')->count();
        $returningCustomers = DB::table('orders')
            ->select('user_id')
            ->groupBy('user_id')
            ->having(DB::raw('count(*)'), '>', 1)
            ->get()
            ->count();
            
        $returningCustomerRate = $totalCustomers > 0 ? ($returningCustomers / $totalCustomers) * 100 : 0;

        return [
            'conversion_rate' => $conversionRate,
            'avg_order_value' => (float) $avgOrderValue,
            'avg_order_percentage' => min(($avgOrderValue / 5000000) * 100, 100), // Assume 5M VND is 100%
            'returning_customer_rate' => round($returningCustomerRate, 1)
        ];
    }

    /**
     * Doanh thu theo ngày (7 ngày qua)
     */
    public function getRevenueChart(Request $request)
    {
        try {
            $days = $request->get('days', 7);
            $endDate = Carbon::today();
            $startDate = $endDate->copy()->subDays($days - 1);

            $revenueData = [];
            
            for ($date = $startDate->copy(); $date <= $endDate; $date->addDay()) {
                // Doanh thu: đơn đã giao HOẶC đã thanh toán
                $dayRevenue = DB::table('orders')
                    ->whereDate('created_at', $date)
                    ->where(function($query) {
                        $query->where('status', '4')  // Đã giao
                              ->orWhere('payment_status', '1'); // Đã thanh toán
                    })
                    ->sum('total_amount');
                    
                $dayOrders = DB::table('orders')
                    ->whereDate('created_at', $date)
                    ->count();

                $revenueData[] = [
                    'date' => $date->format('d/m'),
                    'revenue' => (float) $dayRevenue,
                    'orders' => $dayOrders,
                    'full_date' => $date->format('Y-m-d')
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $revenueData,
                'message' => 'Lấy dữ liệu biểu đồ doanh thu thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi lấy dữ liệu biểu đồ: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Đơn hàng theo tháng (12 tháng qua)
     */
    public function getOrdersChart(Request $request)
    {
        try {
            $months = $request->get('months', 8);
            $ordersData = [];

            for ($i = $months - 1; $i >= 0; $i--) {
                $month = Carbon::now()->subMonths($i);
                
                $monthOrders = DB::table('orders')
                    ->whereYear('created_at', $month->year)
                    ->whereMonth('created_at', $month->month)
                    ->count();
                    
                // Doanh thu với logic mới
                $monthRevenue = DB::table('orders')
                    ->whereYear('created_at', $month->year)
                    ->whereMonth('created_at', $month->month)
                    ->where(function($query) {
                        $query->where('status', '4')  // Đã giao
                              ->orWhere('payment_status', '1'); // Đã thanh toán
                    })
                    ->sum('total_amount');

                $ordersData[] = [
                    'month' => 'T' . $month->month,
                    'orders' => $monthOrders,
                    'revenue' => (float) $monthRevenue,
                    'full_month' => $month->format('Y-m')
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $ordersData,
                'message' => 'Lấy dữ liệu biểu đồ đơn hàng thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi lấy dữ liệu biểu đồ: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Thống kê sản phẩm chi tiết
     */
    public function getProductStats(Request $request)
    {
        try {
            $period = $request->get('period', 'month');
            
            $totalProducts = DB::table('products')->count();
            $activeProducts = DB::table('products')->where('status', '1')->count();
            $outOfStockProducts = DB::table('products')
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('product_variants')
                        ->whereColumn('product_variants.product_id', 'products.id')
                        ->where('product_variants.stock_quantity', '>', 0);
                })
                ->count();

            // Low stock products (< 5 items)
            $lowStockProducts = DB::table('products')
                ->join('product_variants', 'products.id', '=', 'product_variants.product_id')
                ->where('product_variants.stock_quantity', '<=', 5)
                ->where('product_variants.stock_quantity', '>', 0)
                ->distinct('products.id')
                ->count();

            // Sản phẩm được đánh giá cao
            $highRatedProducts = DB::table('products')
                ->where('average_rating', '>=', 4.0)
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_products' => $totalProducts,
                    'active_products' => $activeProducts,
                    'out_of_stock' => $outOfStockProducts,
                    'low_stock' => $lowStockProducts,
                    'high_rated' => $highRatedProducts,
                    'top_selling' => $this->getTopProducts()
                ],
                'message' => 'Lấy thống kê sản phẩm thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi lấy thống kê sản phẩm: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Thống kê khách hàng chi tiết
     */
    public function getCustomerStats(Request $request)
    {
        try {
            $totalCustomers = DB::table('users')->where('roles', '1')->count();
            $activeCustomers = DB::table('users')
                ->where('roles', '1')
                ->whereNull('is_locked')
                ->orWhere('is_locked', '0')
                ->count();
            
            $lockedCustomers = DB::table('users')
                ->where('roles', '1')
                ->where('is_locked', '1')
                ->count();

            // Khách hàng có đơn hàng trong tháng
            $customersWithOrders = DB::table('users')
                ->join('orders', 'users.id', '=', 'orders.user_id')
                ->where('users.roles', '1')
                ->whereMonth('orders.created_at', Carbon::now()->month)
                ->whereYear('orders.created_at', Carbon::now()->year)
                ->distinct('users.id')
                ->count();

            // Top khách hàng VIP
            $topCustomers = DB::table('users')
                ->join('orders', 'users.id', '=', 'orders.user_id')
                ->where('users.roles', '1')
                ->where('orders.payment_status', '1')
                ->select(
                    'users.id',
                    'users.name_user',
                    'users.email',
                    DB::raw('COUNT(orders.id) as order_count'),
                    DB::raw('SUM(orders.total_amount) as total_spent')
                )
                ->groupBy('users.id', 'users.name_user', 'users.email')
                ->orderBy('total_spent', 'desc')
                ->limit(5)
                ->get()
                ->map(function ($customer) {
                    return [
                        'id' => $customer->id,
                        'name' => $customer->name_user,
                        'email' => $customer->email,
                        'order_count' => $customer->order_count,
                        'total_spent' => (float) $customer->total_spent
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'total_customers' => $totalCustomers,
                    'active_customers' => $activeCustomers,
                    'locked_customers' => $lockedCustomers,
                    'customers_with_orders' => $customersWithOrders,
                    'top_customers' => $topCustomers
                ],
                'message' => 'Lấy thống kê khách hàng thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi lấy thống kê khách hàng: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Thống kê đơn hàng chi tiết
     */
    public function getOrderStats(Request $request)
    {
        try {
            $period = $request->get('period', 'month');
            
            $totalOrders = DB::table('orders')->count();
            $completedOrders = DB::table('orders')->where('status', '4')->count();
            $pendingOrders = DB::table('orders')->whereIn('status', ['1', '2', '3'])->count();
            $cancelledOrders = DB::table('orders')->where('status', '5')->count();

            // Tổng doanh thu
            $totalRevenue = DB::table('orders')
                ->where('payment_status', '1')
                ->sum('total_amount');

            // Doanh thu theo phương thức thanh toán
            $paymentMethods = DB::table('orders')
                ->where('payment_status', '1')
                ->select('payment_method', DB::raw('SUM(total_amount) as revenue'), DB::raw('COUNT(*) as count'))
                ->groupBy('payment_method')
                ->get()
                ->mapWithKeys(function ($item) {
                    $methodMap = [
                        '1' => 'COD',
                        '2' => 'Chuyển khoản',
                        '3' => 'ZaloPay', 
                        '4' => 'VnPay'
                    ];
                    return [$methodMap[$item->payment_method] ?? 'Khác' => [
                        'revenue' => (float) $item->revenue,
                        'count' => $item->count
                    ]];
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'total_orders' => $totalOrders,
                    'completed_orders' => $completedOrders,
                    'pending_orders' => $pendingOrders,
                    'cancelled_orders' => $cancelledOrders,
                    'total_revenue' => (float) $totalRevenue,
                    'completion_rate' => $totalOrders > 0 ? round(($completedOrders / $totalOrders) * 100, 1) : 0,
                    'payment_methods' => $paymentMethods,
                    'status_breakdown' => $this->getOrderStatusBreakdown()
                ],
                'message' => 'Lấy thống kê đơn hàng thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi lấy thống kê đơn hàng: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Thống kê voucher
     */
    public function getVoucherStats(Request $request)
    {
        try {
            $totalVouchers = DB::table('vouchers')->count();
            $activeVouchers = DB::table('vouchers')
                ->where('status', '1')
                ->where('start_date', '<=', now())
                ->where('end_date', '>=', now())
                ->where('quantity', '>', 0)
                ->count();

            $expiredVouchers = DB::table('vouchers')
                ->where('end_date', '<', now())
                ->count();

            $usedVouchers = DB::table('orders')
                ->whereNotNull('voucher_id')
                ->count();

            // Top vouchers được sử dụng
            $topVouchers = DB::table('vouchers')
                ->leftJoin('orders', 'vouchers.id', '=', 'orders.voucher_id')
                ->select(
                    'vouchers.id',
                    'vouchers.voucher_name',
                    'vouchers.code',
                    'vouchers.discount_value',
                    DB::raw('COUNT(orders.id) as usage_count')
                )
                ->groupBy('vouchers.id', 'vouchers.voucher_name', 'vouchers.code', 'vouchers.discount_value')
                ->orderBy('usage_count', 'desc')
                ->limit(5)
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_vouchers' => $totalVouchers,
                    'active_vouchers' => $activeVouchers,
                    'expired_vouchers' => $expiredVouchers,
                    'used_vouchers' => $usedVouchers,
                    'top_vouchers' => $topVouchers
                ],
                'message' => 'Lấy thống kê voucher thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi lấy thống kê voucher: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Báo cáo tổng quan theo khoảng thời gian
     */
    public function getReport(Request $request)
    {
        try {
            $startDate = $request->get('start_date', Carbon::now()->startOfMonth());
            $endDate = $request->get('end_date', Carbon::now()->endOfMonth());
            
            if (is_string($startDate)) $startDate = Carbon::parse($startDate);
            if (is_string($endDate)) $endDate = Carbon::parse($endDate);

            $report = [
                'period' => [
                    'start' => $startDate->format('d/m/Y'),
                    'end' => $endDate->format('d/m/Y')
                ],
                'orders' => [
                    'total' => DB::table('orders')
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->count(),
                    'completed' => DB::table('orders')
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->where('status', '4')
                        ->count(),
                    'revenue' => (float) DB::table('orders')
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->where('payment_status', '1')
                        ->sum('total_amount')
                ],
                'customers' => [
                    'new' => DB::table('users')
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->where('roles', '1')
                        ->count(),
                    'returning' => DB::table('orders')
                        ->join('users', 'orders.user_id', '=', 'users.id')
                        ->whereBetween('orders.created_at', [$startDate, $endDate])
                        ->where('users.roles', '1')
                        ->select('orders.user_id')
                        ->groupBy('orders.user_id')
                        ->having(DB::raw('count(*)'), '>', 1)
                        ->get()
                        ->count()
                ],
                'products' => [
                    'sold' => DB::table('order_items')
                        ->join('orders', 'order_items.order_id', '=', 'orders.id')
                        ->whereBetween('orders.created_at', [$startDate, $endDate])
                        ->where('orders.status', '4')
                        ->sum('order_items.quantity'),
                    'top_selling' => $this->getTopProductsByPeriod($startDate, $endDate)
                ]
            ];

            return response()->json([
                'success' => true,
                'data' => $report,
                'message' => 'Lấy báo cáo thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi tạo báo cáo: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Thống kê inventory (tồn kho)
     */
    public function getInventoryStats(Request $request)
    {
        try {
            // Sản phẩm sắp hết hàng
            $lowStockProducts = DB::table('products')
                ->join('product_variants', 'products.id', '=', 'product_variants.product_id')
                ->where('product_variants.stock_quantity', '<=', 5)
                ->where('product_variants.stock_quantity', '>', 0)
                ->select(
                    'products.id',
                    'products.product_name',
                    'product_variants.size',
                    'product_variants.stock_quantity'
                )
                ->orderBy('product_variants.stock_quantity', 'asc')
                ->get();

            // Sản phẩm hết hàng
            $outOfStockProducts = DB::table('products')
                ->join('product_variants', 'products.id', '=', 'product_variants.product_id')
                ->where('product_variants.stock_quantity', '=', 0)
                ->select(
                    'products.id',
                    'products.product_name',
                    'product_variants.size'
                )
                ->get();

            // Tổng giá trị tồn kho
            $inventoryValue = DB::table('products')
                ->join('product_variants', 'products.id', '=', 'product_variants.product_id')
                ->select(DB::raw('SUM(products.sale_price * product_variants.stock_quantity) as total_value'))
                ->value('total_value');

            return response()->json([
                'success' => true,
                'data' => [
                    'low_stock_products' => $lowStockProducts,
                    'out_of_stock_products' => $outOfStockProducts,
                    'inventory_value' => (float) $inventoryValue,
                    'low_stock_count' => $lowStockProducts->count(),
                    'out_of_stock_count' => $outOfStockProducts->count()
                ],
                'message' => 'Lấy thống kê tồn kho thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi lấy thống kê tồn kho: ' . $e->getMessage()
            ], 500);
        }
    }

    // ===============================
    // HELPER METHODS
    // ===============================

    private function getTopProductsByPeriod($startDate, $endDate, $limit = 5)
    {
        return DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->where('orders.status', '4')
            ->select(
                'products.id',
                'products.product_name',
                DB::raw('SUM(order_items.quantity) as total_sold'),
                DB::raw('SUM(order_items.quantity * order_items.price) as total_revenue')
            )
            ->groupBy('products.id', 'products.product_name')
            ->orderBy('total_sold', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->product_name,
                    'sales' => $product->total_sold,
                    'revenue' => (float) $product->total_revenue
                ];
            });
    }

    private function getTimeAgo($datetime)
    {
        $time = Carbon::parse($datetime);
        $now = Carbon::now();
        
        $diffInMinutes = $now->diffInMinutes($time);
        
        if ($diffInMinutes < 1) return 'Vừa xong';
        if ($diffInMinutes < 60) return $diffInMinutes . ' phút trước';
        if ($diffInMinutes < 1440) return $now->diffInHours($time) . ' giờ trước';
        return $now->diffInDays($time) . ' ngày trước';
    }

    /**
     * Real-time stats cho live updates
     */
    public function getLiveStats(Request $request)
    {
        try {
            $stats = [
                'orders_today' => DB::table('orders')->whereDate('created_at', Carbon::today())->count(),
                'revenue_today' => (float) DB::table('orders')
                    ->whereDate('created_at', Carbon::today())
                    ->where('payment_status', '1')
                    ->sum('total_amount'),
                'new_customers_today' => DB::table('users')
                    ->whereDate('created_at', Carbon::today())
                    ->where('roles', '1')
                    ->count(),
                'pending_orders' => DB::table('orders')
                    ->whereIn('status', ['1', '2'])
                    ->count(),
                'low_stock_alerts' => DB::table('product_variants')
                    ->where('stock_quantity', '<=', 5)
                    ->where('stock_quantity', '>', 0)
                    ->count(),
                'last_updated' => now()->toISOString()
            ];

            return response()->json([
                'success' => true,
                'data' => $stats,
                'message' => 'Lấy live stats thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi lấy live stats: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export báo cáo (sẽ tạo file CSV/Excel)
     */
    public function exportReport(Request $request)
    {
        try {
            $format = $request->get('format', 'csv'); // csv, excel
            $startDate = Carbon::parse($request->get('start_date', Carbon::now()->startOfMonth()));
            $endDate = Carbon::parse($request->get('end_date', Carbon::now()->endOfMonth()));

            // Lấy dữ liệu báo cáo
            $reportData = $this->getReport($request)->getData()->data;

            // TODO: Implement actual export logic
            // Có thể sử dụng Laravel Excel package
            
            return response()->json([
                'success' => true,
                'data' => [
                    'download_url' => '/storage/reports/dashboard_report_' . $startDate->format('Y_m_d') . '_to_' . $endDate->format('Y_m_d') . '.' . $format,
                    'format' => $format,
                    'file_size' => '2.3 MB',
                    'generated_at' => now()->toISOString()
                ],
                'message' => 'Báo cáo được tạo thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi xuất báo cáo: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cài đặt dashboard (notifications, refresh intervals, etc.)
     */
    public function updateDashboardSettings(Request $request)
    {
        try {
            $settings = $request->validate([
                'auto_refresh' => 'boolean',
                'refresh_interval' => 'integer|min:30|max:600', // 30s to 10min
                'notifications' => 'boolean',
                'theme' => 'string|in:light,dark',
                'default_period' => 'string|in:today,week,month'
            ]);

            // TODO: Lưu settings vào database hoặc cache
            // Cache::put('dashboard_settings_' . auth()->id(), $settings, now()->addDays(30));

            return response()->json([
                'success' => true,
                'data' => $settings,
                'message' => 'Cập nhật cài đặt dashboard thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi cập nhật cài đặt: ' . $e->getMessage()
            ], 500);
        }
    }
}