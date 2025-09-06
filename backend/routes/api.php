<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;

// CHỈ IMPORT CÁC CONTROLLERS USER (AN TOÀN)    
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ProductDetailController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PersonalController;
use App\Http\Controllers\CategoriesController;
use App\Http\Controllers\BrandsController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\ContactController;
// ===============================
// USER ROUTES (GIỮ NGUYÊN)
// ===============================

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Register
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'autoResetPassword']);

// comment
Route::post('/sendcomment/{product_code}/{user_code}', [CommentController::class, 'sendComment']);

//get Detail Product By Id
Route::get('/getDetailProduct/{id}', [ProductDetailController::class, 'getProductById']);

//get comment by Id
Route::get('/getRelatedProduct/{category_id}', [ProductDetailController::class, 'getRelatedProduct']);
Route::get('/getCommentByIdProduct/{product_id}', [CommentController::class, 'getCommentByIdProduct']);

Route::get('/getAllOrSearchPro', [ProductController::class, 'getAllOrSearchPro']);
Route::get('/getAllCategories', [CategoryController::class, 'getAllCategories']);
Route::get('/getAllBrands', [BrandController::class, 'getAllBrands']);

Route::get('/getPersonal/{id_user}', [PersonalController::class, 'getPersonal']);

Route::post('/updatePersonal', [PersonalController::class, 'updatePersonal']);

Route::post('/changePassword', [PersonalController::class, 'changePassword']);

Route::post('/sendReply', [CommentController::class, 'sendReply']);

Route::get('/getRepliesByProduct', [CommentController::class, 'getRepliesByProduct']);
Route::get('/getAdminRepliesForComment/{comment_id}', [CommentController::class, 'getAdminRepliesForComment']);

// Lấy categories Bộ sưu tập
Route::get('/getCollection', [CategoriesController::class, 'getCollection']);
// Lấy hãng giày
Route::get('/getBrands', [BrandsController::class, 'getBrands']);

// lấy sp để lọc ở trang chủ 
Route::get('/getProducts', [ProductController::class, 'getProduct']);

Route::get('/filteredProduct', [ProductController::class, 'filteredProduct']);

// thêm sản phẩm vào giỏ hàng
Route::post('/addToCart', [ProductDetailController::class, 'addToCart']);

Route::get('/getCarts', [CartController::class, 'getCarts']);

Route::get('/getVouchers', [CartController::class, 'getVouchers']);

Route::delete('/deleteItemCart/{cart_id}/{variant_id}', [CartController::class, 'deleteItemCart']);

Route::get('/getCartToPay', [OrderController::class, 'getCartToPay']);

Route::put('/updateQuantityInCart', [CartController::class, 'updateQuantityInCart']);

// ===============================
// VOUCHER ROUTES (MỚI THÊM)
// ===============================
Route::post('/validateVoucher', [CartController::class, 'validateVoucher']); // Validate voucher trước khi áp dụng
Route::post('/applyVoucher', [CartController::class, 'applyVoucher']); // Áp dụng voucher vào cart
Route::post('/removeVoucher', [CartController::class, 'removeVoucher']); // Gỡ voucher khỏi cart
Route::get('/getVoucherByCode/{code}', [CartController::class, 'getVoucherByCode']); // Lấy voucher theo code

// ===============================
// ROUTES CŨ (GIỮ NGUYÊN)
// ===============================
Route::post('/addVoucher', [OrderController::class, 'addVoucher']);

Route::get('/getVoucherById', [OrderController::class, 'getVoucherById']);

Route::get('/getUserLogin', [OrderController::class, 'getUserLogin']);

Route::post('/addOder', [OrderController::class, 'addOrder']);

Route::post('/addOder-VnPay', [OrderController::class, 'addOrderVnPay']);

Route::get('/orderSuccess', [OrderController::class, 'orderSuccess']);

Route::post('/vnpay/create-payment', [OrderController::class, 'createPayment']);

Route::get('/getOrderUser', [OrderController::class, 'getOrderUser']);

Route::get('/getDetailOrder/{order_id}', [OrderController::class, 'getDetailOrder']);

Route::put('/cancel-order', [OrderController::class, 'cancelOrder']);

Route::put('/pay-order-vnpay', [OrderController::class, 'payOrderVnpay']);

Route::post('/product-review', [OrderController::class, 'productReview']);

Route::get('/product-by-now', [ProductController::class, 'productByNow']);

Route::get('/best-selling-products', [ProductController::class, 'getBestSellingProducts']);

Route::post('/add-order-by-now', [OrderController::class, 'addOrderByNow']);

Route::post('/addOder-VnPay-bynow', [OrderController::class, 'addOrderVnPayByNow']);
// Route::get('/order-success/{id}', function($id) {
//     $order = Order::with([
//         'orderItems.product', 
//         'orderItems.variant', 
//         'orderItems.product.images',
//         'voucher',
//         'shipping'
//     ])->findOrFail($id);

//     return view('orders.success', compact('order'));
// })->name('order.success');

Route::post('/add-to-wishlist', [WishlistController::class, 'addToWishlist']);
Route::delete('/remove-from-wishlist', [WishlistController::class, 'removeFromWishlist']);
Route::get('/get-all-wishlist', [WishlistController::class, 'getAllWishlist']);
Route::get('/check-wishlist', [WishlistController::class, 'checkWishlist']);
Route::delete('/delete-wishlist', [WishlistController::class, 'deleteWishlist']);

Route::post('/contact/send', [ContactController::class, 'store']);
Route::middleware(['auth:sanctum'])->prefix('admin/contacts')->group(function () {
    // Lấy danh sách tin nhắn
    Route::get('/', [ContactController::class, 'index']);

    // Thống kê tin nhắn
    Route::get('/stats', [ContactController::class, 'stats']);

    // Xem chi tiết tin nhắn
    Route::get('/{contactMessage}', [ContactController::class, 'show']);

    // Cập nhật trạng thái tin nhắn
    Route::patch('/{contactMessage}/status', [ContactController::class, 'updateStatus']);

    // Xóa tin nhắn
    Route::delete('/{contactMessage}', [ContactController::class, 'destroy']);
});


// ===============================
// ADMIN ROUTES (IMPORT BÊN TRONG ĐIỀU KIỆN)
// ===============================

// Kiểm tra file tồn tại trước khi import
$adminAuthPath = app_path('Http/Controllers/Api/AdminAuth.php');
if (file_exists($adminAuthPath)) {

    // Import admin controllers
    $adminControllerPath = app_path('Http/Controllers/Api/AdminController.php');
    $adminCategoriesPath = app_path('Http/Controllers/Api/AdminCategories.php');
    $adminBrandsPath = app_path('Http/Controllers/Api/AdminBrands.php');
    $adminProductsPath = app_path('Http/Controllers/Api/AdminProducts.php');
    $adminVouchersPath = app_path('Http/Controllers/Api/AdminVouchers.php');
    $adminCommentsPath = app_path('Http/Controllers/Api/AdminComments.php');
    $adminOrdersPath = app_path('Http/Controllers/Api/AdminOrders.php');
    $adminDashboardPath = app_path('Http/Controllers/Api/AdminDashboardController.php');

    if (file_exists($adminControllerPath)) {
        require_once $adminControllerPath;
    }
    if (file_exists($adminCategoriesPath)) {
        require_once $adminCategoriesPath;
    }
    if (file_exists($adminBrandsPath)) {
        require_once $adminBrandsPath;
    }
    if (file_exists($adminProductsPath)) {
        require_once $adminProductsPath;
    }
    if (file_exists($adminVouchersPath)) {
        require_once $adminVouchersPath;
    }
    if (file_exists($adminCommentsPath)) {
        require_once $adminCommentsPath;
    }
    if (file_exists($adminOrdersPath)) {
        require_once $adminOrdersPath;
    }
    if (file_exists($adminDashboardPath)) {
        require_once $adminDashboardPath;
    }

    // Admin Authentication Routes (PUBLIC)
    Route::post('/admin-login', [\App\Http\Controllers\Api\AdminAuth::class, 'login']);
    Route::post('/admin-register', [\App\Http\Controllers\Api\AdminAuth::class, 'registerAdmin']);

    // Admin Protected Routes
    Route::middleware(['auth:sanctum'])->prefix('admin')->group(function () {

        // Admin Auth Routes
        Route::post('/logout', [\App\Http\Controllers\Api\AdminAuth::class, 'logout']);
        Route::get('/me', [\App\Http\Controllers\Api\AdminAuth::class, 'me']);

        // Admin Dashboard
        if (class_exists('App\Http\Controllers\Api\AdminController')) {
            Route::get('/dashboard-stats', [\App\Http\Controllers\Api\AdminController::class, 'getDashboardStats']);
            Route::get('/customers', [\App\Http\Controllers\Api\AdminController::class, 'getCustomers']);
            Route::get('/customers/stats', [\App\Http\Controllers\Api\AdminController::class, 'getCustomerStats']);
            Route::get('/customers/{id}', [\App\Http\Controllers\Api\AdminController::class, 'getCustomer']);
            Route::patch('/customers/bulk-update', [\App\Http\Controllers\Api\AdminController::class, 'bulkUpdateStatus']);
            Route::patch('/customers/{id}/toggle-lock', [\App\Http\Controllers\Api\AdminController::class, 'toggleCustomerLock']);
            Route::get('/customers/{id}/avatar', [\App\Http\Controllers\Api\AdminController::class, 'getCustomerAvatar']);
        }

        // Admin Dashboard Analytics
        if (class_exists('App\Http\Controllers\Api\AdminDashboardController')) {
            Route::get('/dashboard/stats', [\App\Http\Controllers\Api\AdminDashboardController::class, 'getDashboardStats']);
            Route::get('/dashboard/revenue-chart', [\App\Http\Controllers\Api\AdminDashboardController::class, 'getRevenueChart']);
            Route::get('/dashboard/orders-chart', [\App\Http\Controllers\Api\AdminDashboardController::class, 'getOrdersChart']);
            Route::get('/dashboard/products-stats', [\App\Http\Controllers\Api\AdminDashboardController::class, 'getProductStats']);
            Route::get('/dashboard/customers-stats', [\App\Http\Controllers\Api\AdminDashboardController::class, 'getCustomerStats']);
            Route::get('/dashboard/orders-stats', [\App\Http\Controllers\Api\AdminDashboardController::class, 'getOrderStats']);
            Route::get('/dashboard/vouchers-stats', [\App\Http\Controllers\Api\AdminDashboardController::class, 'getVoucherStats']);
            Route::get('/dashboard/report', [\App\Http\Controllers\Api\AdminDashboardController::class, 'getReport']);
            Route::get('/dashboard/inventory-stats', [\App\Http\Controllers\Api\AdminDashboardController::class, 'getInventoryStats']);
            Route::get('/dashboard/live-stats', [\App\Http\Controllers\Api\AdminDashboardController::class, 'getLiveStats']);
            Route::post('/dashboard/export', [\App\Http\Controllers\Api\AdminDashboardController::class, 'exportReport']);
            Route::post('/dashboard/settings', [\App\Http\Controllers\Api\AdminDashboardController::class, 'updateDashboardSettings']);
        }

        // Admin Categories
        if (class_exists('App\Http\Controllers\Api\AdminCategories')) {
            Route::get('/categories', [\App\Http\Controllers\Api\AdminCategories::class, 'index']);
            Route::get('/categories/active', [\App\Http\Controllers\Api\AdminCategories::class, 'getActiveCategories']);
            Route::get('/categories/{id}', [\App\Http\Controllers\Api\AdminCategories::class, 'show']);
            Route::post('/categories', [\App\Http\Controllers\Api\AdminCategories::class, 'store']);
            Route::put('/categories/{id}', [\App\Http\Controllers\Api\AdminCategories::class, 'update']);
            Route::patch('/categories/{id}/toggle-status', [\App\Http\Controllers\Api\AdminCategories::class, 'toggleStatus']);
            Route::patch('/categories/{id}/hide', [\App\Http\Controllers\Api\AdminCategories::class, 'hide']);
            Route::patch('/categories/{id}/show', [\App\Http\Controllers\Api\AdminCategories::class, 'show_category']);
            Route::delete('/categories/{id}', [\App\Http\Controllers\Api\AdminCategories::class, 'destroy']);
        }

        // Admin Brands
        if (class_exists('App\Http\Controllers\Api\AdminBrands')) {
            Route::prefix('brands')->group(function () {
                Route::get('/', [\App\Http\Controllers\Api\AdminBrands::class, 'index']);
                Route::get('/{id}', [\App\Http\Controllers\Api\AdminBrands::class, 'show']);
                Route::post('/', [\App\Http\Controllers\Api\AdminBrands::class, 'store']);
                Route::put('/{id}', [\App\Http\Controllers\Api\AdminBrands::class, 'update']);
                Route::delete('/{id}', [\App\Http\Controllers\Api\AdminBrands::class, 'destroy']);
                Route::delete('/bulk/delete', [\App\Http\Controllers\Api\AdminBrands::class, 'bulkDelete']);
            });
        }

        // Admin Products
        if (class_exists('App\Http\Controllers\Api\AdminProducts')) {
            Route::prefix('products')->group(function () {
                Route::get('/', [\App\Http\Controllers\Api\AdminProducts::class, 'index']);
                Route::get('/stats', [\App\Http\Controllers\Api\AdminProducts::class, 'getStats']);
                Route::get('/{id}', [\App\Http\Controllers\Api\AdminProducts::class, 'show']);
                Route::post('/', [\App\Http\Controllers\Api\AdminProducts::class, 'store']);
                Route::post('/upload-image', [\App\Http\Controllers\Api\AdminProducts::class, 'uploadImage']);
                Route::put('/{id}', [\App\Http\Controllers\Api\AdminProducts::class, 'update']);
                Route::patch('/{id}/toggle-status', [\App\Http\Controllers\Api\AdminProducts::class, 'toggleStatus']);
                Route::patch('/{id}/hide', [\App\Http\Controllers\Api\AdminProducts::class, 'hide']);
                Route::patch('/{id}/show', [\App\Http\Controllers\Api\AdminProducts::class, 'show_product']);
                Route::patch('/bulk/update-status', [\App\Http\Controllers\Api\AdminProducts::class, 'bulkUpdateStatus']);
                Route::delete('/{id}', [\App\Http\Controllers\Api\AdminProducts::class, 'destroy']);
            });
        }

        // Admin Vouchers
        if (class_exists('App\Http\Controllers\Api\AdminVouchers')) {
            Route::prefix('vouchers')->group(function () {
                Route::get('/', [\App\Http\Controllers\Api\AdminVouchers::class, 'index']);
                Route::get('/stats', [\App\Http\Controllers\Api\AdminVouchers::class, 'getStats']);
                Route::get('/generate-code', [\App\Http\Controllers\Api\AdminVouchers::class, 'generateCode']);
                Route::get('/{id}', [\App\Http\Controllers\Api\AdminVouchers::class, 'show']);
                Route::post('/', [\App\Http\Controllers\Api\AdminVouchers::class, 'store']);
                Route::put('/{id}', [\App\Http\Controllers\Api\AdminVouchers::class, 'update']);
                Route::patch('/{id}/toggle-status', [\App\Http\Controllers\Api\AdminVouchers::class, 'toggleStatus']);
                Route::patch('/{id}/hide', [\App\Http\Controllers\Api\AdminVouchers::class, 'hide']);
                Route::patch('/{id}/show', [\App\Http\Controllers\Api\AdminVouchers::class, 'showVoucher']);
                Route::patch('/bulk/update-status', [\App\Http\Controllers\Api\AdminVouchers::class, 'bulkUpdateStatus']);
                Route::delete('/{id}', [\App\Http\Controllers\Api\AdminVouchers::class, 'destroy']);
            });
        }

        // Admin Comments
        if (class_exists('App\Http\Controllers\Api\AdminComments')) {
            Route::prefix('comments')->group(function () {
                Route::get('/stats/overview', [\App\Http\Controllers\Api\AdminComments::class, 'getStats']);
                Route::patch('/bulk/status', [\App\Http\Controllers\Api\AdminComments::class, 'bulkUpdateStatus']);
                Route::get('/', [\App\Http\Controllers\Api\AdminComments::class, 'index']);
                Route::post('/', [\App\Http\Controllers\Api\AdminComments::class, 'store']);
                Route::get('/{id}', [\App\Http\Controllers\Api\AdminComments::class, 'show']);
                Route::patch('/{id}', [\App\Http\Controllers\Api\AdminComments::class, 'update']);
                Route::delete('/{id}', [\App\Http\Controllers\Api\AdminComments::class, 'destroy']);
                Route::patch('/{id}/hide', [\App\Http\Controllers\Api\AdminComments::class, 'hide']);
                Route::patch('/{id}/show', [\App\Http\Controllers\Api\AdminComments::class, 'showComment']);
                Route::patch('/{id}/approve', [\App\Http\Controllers\Api\AdminComments::class, 'approve']);
                Route::post('/{commentId}/replies', [\App\Http\Controllers\Api\AdminComments::class, 'replyToComment']);
                Route::get('/{commentId}/replies', [\App\Http\Controllers\Api\AdminComments::class, 'getCommentReplies']);
            });

            Route::prefix('replies')->group(function () {
                Route::patch('/{replyId}', [\App\Http\Controllers\Api\AdminComments::class, 'updateReply']);
                Route::delete('/{replyId}', [\App\Http\Controllers\Api\AdminComments::class, 'deleteReply']);
            });
        }

        // Admin Orders
        if (class_exists('App\Http\Controllers\Api\AdminOrders')) {
            Route::prefix('orders')->group(function () {
                Route::get('/', [\App\Http\Controllers\Api\AdminOrders::class, 'index']);
                Route::get('/stats', [\App\Http\Controllers\Api\AdminOrders::class, 'getStats']);
                Route::get('/{id}', [\App\Http\Controllers\Api\AdminOrders::class, 'show']);
                Route::patch('/{id}/status', [\App\Http\Controllers\Api\AdminOrders::class, 'updateStatus']);
                Route::patch('/{id}/payment-status', [\App\Http\Controllers\Api\AdminOrders::class, 'updatePaymentStatus']);
                Route::patch('/bulk/update-status', [\App\Http\Controllers\Api\AdminOrders::class, 'bulkUpdateStatus']);
            });
        }
        
    });
}

// Fallback: Nếu không có admin, vẫn có thể thêm later
// Route::get('/admin-status', function () {
//     return response()->json([
//         'admin_available' => class_exists('App\Http\Controllers\Api\AdminAuth'),
//         'message' => 'Admin system ' . (class_exists('App\Http\Controllers\Api\AdminAuth') ? 'available' : 'not installed')
//     ]);
// });