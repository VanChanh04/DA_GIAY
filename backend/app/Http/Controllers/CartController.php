<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cart;
use App\Models\Voucher;
use Carbon\Carbon;
use App\Models\Product_variant;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\JsonResponse;

class CartController extends Controller
{
    /**
     * Lấy danh sách giỏ hàng của user
     */
    public function getCarts(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'user_id' => 'required|integer|exists:users,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => $validator->errors()
                ], 422);
            }

            $dataCarts = Cart::with([
                'product.images'
            ])
            ->join('product_variants', 'product_variants.id', '=', 'carts.variant_id')
            ->where('user_id', $request->user_id)
            ->select('carts.*', 'product_variants.id as variant_id', 'product_variants.stock_quantity', 'product_variants.size')
            ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Lấy dữ liệu giỏ hàng thành công',
                'data' => $dataCarts
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getCarts: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lấy danh sách voucher có thể sử dụng
     */
    public function getVouchers(Request $request): JsonResponse
    {
        try {
            $dateNow = Carbon::now();
            
            $query = Voucher::where('start_date', '<=', $dateNow)
                ->where('end_date', '>=', $dateNow)
                ->where('status', 1)
                ->where('quantity', '>', 0);

            // Thêm search nếu có
            if ($request->has('search') && $request->search !== '') {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('voucher_name', 'LIKE', "%{$search}%")
                      ->orWhere('code', 'LIKE', "%{$search}%");
                });
            }

            // Thêm filter theo discount_type nếu có
            if ($request->has('discount_type') && $request->discount_type !== '') {
                $query->where('discount_type', $request->discount_type);
            }

            $vouchers = $query->orderBy('created_at', 'desc')->get();

            // Transform data để tương thích với format cũ
            $transformedVouchers = $vouchers->map(function ($voucher) {
                return [
                    'id' => $voucher->id,
                    'voucher_name' => $voucher->voucher_name,
                    'code' => $voucher->code,
                    'discount_type' => $voucher->discount_type,
                    'discount_type_text' => $voucher->discount_type_text ?? $this->getDiscountTypeText($voucher->discount_type),
                    'discount_value' => $voucher->discount_value,
                    'formatted_discount' => $voucher->formatted_discount ?? $this->getFormattedDiscount($voucher),
                    'max_discount_amount' => $voucher->max_discount_amount,
                    'min_order_amount' => $voucher->min_order_amount,
                    'start_date' => $voucher->start_date ? $voucher->start_date->format('Y-m-d H:i:s') : null,
                    'end_date' => $voucher->end_date ? $voucher->end_date->format('Y-m-d H:i:s') : null,
                    'quantity' => $voucher->quantity,
                    'description' => $voucher->description,
                    'status' => $voucher->status,
                    'is_expired' => $voucher->is_expired ?? ($voucher->end_date < now()),
                    'is_usable' => $voucher->is_usable ?? $this->checkIsUsable($voucher),
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Lấy voucher thành công',
                'data' => $transformedVouchers,
                'datavouchers' => $transformedVouchers // Để tương thích với code cũ
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getVouchers: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi lấy voucher: ' . $e->getMessage(),
                'datavouchers' => []
            ], 500);
        }
    }

    /**
     * Helper method để get discount type text
     */
    private function getDiscountTypeText($discountType)
    {
        switch ($discountType) {
            case 1:
                return 'Giảm giá cố định';
            case 2:
                return 'Giảm giá theo %';
            case 3:
                return 'Miễn phí ship';
            default:
                return 'Không xác định';
        }
    }

    /**
     * Helper method để format discount
     */
    private function getFormattedDiscount($voucher)
    {
        switch ($voucher->discount_type) {
            case 1:
                return number_format($voucher->discount_value, 0, ',', '.') . ' VND';
            case 2:
                return $voucher->discount_value . '%';
            case 3:
                return 'Miễn phí ship';
            default:
                return $voucher->discount_value;
        }
    }

    /**
     * Helper method để check voucher có thể sử dụng
     */
    private function checkIsUsable($voucher)
    {
        return $voucher->status == 1 
            && $voucher->quantity > 0 
            && $voucher->start_date <= now() 
            && $voucher->end_date >= now();
    }

    /**
     * Validate voucher trước khi áp dụng
     */
    public function validateVoucher(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:15',
            'order_amount' => 'required|numeric|min:0'
        ], [
            'code.required' => 'Mã voucher là bắt buộc',
            'order_amount.required' => 'Số tiền đơn hàng là bắt buộc',
            'order_amount.min' => 'Số tiền đơn hàng phải lớn hơn 0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $voucher = Voucher::where('code', strtoupper($request->code))->first();

            if (!$voucher) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mã voucher không tồn tại'
                ], 404);
            }

            // Kiểm tra voucher có thể sử dụng
            $isUsable = $this->checkIsUsable($voucher);
            if (!$isUsable) {
                $message = 'Voucher không thể sử dụng';
                if ($voucher->status != 1) {
                    $message = 'Voucher đã bị vô hiệu hóa';
                } elseif ($voucher->quantity <= 0) {
                    $message = 'Voucher đã hết lượt sử dụng';
                } elseif ($voucher->end_date < now()) {
                    $message = 'Voucher đã hết hạn';
                } elseif ($voucher->start_date > now()) {
                    $message = 'Voucher chưa có hiệu lực';
                }

                return response()->json([
                    'success' => false,
                    'message' => $message
                ], 400);
            }

            // Kiểm tra đơn hàng đủ điều kiện
            if ($request->order_amount < $voucher->min_order_amount) {
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng chưa đủ điều kiện áp dụng voucher. Tối thiểu: ' . number_format($voucher->min_order_amount, 0, ',', '.') . ' VND'
                ], 400);
            }

            // Tính toán giảm giá
            $discountAmount = $this->calculateDiscount($voucher, $request->order_amount);

            return response()->json([
                'success' => true,
                'message' => 'Voucher hợp lệ',
                'data' => [
                    'voucher' => [
                        'id' => $voucher->id,
                        'voucher_name' => $voucher->voucher_name,
                        'code' => $voucher->code,
                        'discount_type' => $voucher->discount_type,
                        'discount_type_text' => $this->getDiscountTypeText($voucher->discount_type),
                        'formatted_discount' => $this->getFormattedDiscount($voucher),
                        'min_order_amount' => $voucher->min_order_amount,
                        'max_discount_amount' => $voucher->max_discount_amount,
                        'description' => $voucher->description,
                    ],
                    'discount_amount' => $discountAmount,
                    'final_amount' => $request->order_amount - $discountAmount
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error in validateVoucher: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi xác thực voucher: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Áp dụng voucher vào giỏ hàng
     */
    public function applyVoucher(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:users,id',
            'code' => 'required|string|max:15',
            'order_amount' => 'required|numeric|min:0'
        ], [
            'user_id.required' => 'User ID là bắt buộc',
            'user_id.exists' => 'User không tồn tại',
            'code.required' => 'Mã voucher là bắt buộc',
            'order_amount.required' => 'Số tiền đơn hàng là bắt buộc'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $voucher = Voucher::where('code', strtoupper($request->code))->first();

            if (!$voucher || !$this->checkIsUsable($voucher) || $request->order_amount < $voucher->min_order_amount) {
                return response()->json([
                    'success' => false,
                    'message' => 'Voucher không hợp lệ hoặc không thể áp dụng'
                ], 400);
            }

            // Lưu voucher_id vào tất cả cart items của user
            $cartItems = Cart::where('user_id', $request->user_id)->get();
            
            if ($cartItems->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không có sản phẩm trong giỏ hàng'
                ], 400);
            }

            foreach ($cartItems as $cartItem) {
                $cartItem->voucher_id = $voucher->id;
                $cartItem->save();
            }

            $discountAmount = $this->calculateDiscount($voucher, $request->order_amount);

            Log::info('Voucher applied to cart', [
                'user_id' => $request->user_id,
                'voucher_id' => $voucher->id,
                'voucher_code' => $voucher->code,
                'order_amount' => $request->order_amount,
                'discount_amount' => $discountAmount
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Áp dụng voucher thành công',
                'data' => [
                    'voucher_id' => $voucher->id,
                    'voucher_code' => $voucher->code,
                    'discount_amount' => $discountAmount,
                    'final_amount' => $request->order_amount - $discountAmount
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error in applyVoucher: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi áp dụng voucher: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Gỡ voucher khỏi giỏ hàng
     */
    public function removeVoucher(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Xóa voucher_id khỏi tất cả cart items của user
            Cart::where('user_id', $request->user_id)->update(['voucher_id' => null]);

            return response()->json([
                'success' => true,
                'message' => 'Đã gỡ voucher khỏi giỏ hàng'
            ]);

        } catch (\Exception $e) {
            Log::error('Error in removeVoucher: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lấy thông tin voucher theo code
     */
    public function getVoucherByCode($code): JsonResponse
    {
        try {
            $voucher = Voucher::where('code', strtoupper($code))->first();

            if (!$voucher) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy voucher'
                ], 404);
            }

            $data = [
                'id' => $voucher->id,
                'voucher_name' => $voucher->voucher_name,
                'code' => $voucher->code,
                'discount_type' => $voucher->discount_type,
                'discount_type_text' => $this->getDiscountTypeText($voucher->discount_type),
                'discount_value' => $voucher->discount_value,
                'formatted_discount' => $this->getFormattedDiscount($voucher),
                'max_discount_amount' => $voucher->max_discount_amount,
                'min_order_amount' => $voucher->min_order_amount,
                'start_date' => $voucher->start_date ? $voucher->start_date->format('Y-m-d H:i:s') : null,
                'end_date' => $voucher->end_date ? $voucher->end_date->format('Y-m-d H:i:s') : null,
                'quantity' => $voucher->quantity,
                'description' => $voucher->description,
                'is_expired' => $voucher->end_date < now(),
                'is_usable' => $this->checkIsUsable($voucher),
            ];

            return response()->json([
                'success' => true,
                'data' => $data,
                'message' => 'Lấy thông tin voucher thành công'
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getVoucherByCode: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Tính toán giảm giá
     */
    private function calculateDiscount($voucher, $orderAmount)
    {
        if ($orderAmount < $voucher->min_order_amount) {
            return 0;
        }

        switch ($voucher->discount_type) {
            case 1: // Giảm giá cố định
                return min($voucher->discount_value, $voucher->max_discount_amount);
                
            case 2: // Giảm giá theo %
                $discount = ($orderAmount * $voucher->discount_value) / 100;
                return min($discount, $voucher->max_discount_amount);
                
            case 3: // Miễn phí ship
                return min($voucher->discount_value, $voucher->max_discount_amount);
                
            default:
                return 0;
        }
    }

    /**
     * Xóa item khỏi giỏ hàng
     */
    public function deleteItemCart($cart_id, $variant_id): JsonResponse
    {
        try {
            $itemVariant = Product_variant::find($variant_id);
            if (!$itemVariant) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kích thước không tồn tại'
                ], 404);
            }

            $itemCart = Cart::where('id', $cart_id)
                ->where('variant_id', $variant_id)
                ->first();
            
            if (!$itemCart) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sản phẩm không có trong giỏ hàng'
                ], 404);
            }

            // Hoàn lại stock
            $itemVariant->stock_quantity += $itemCart->quantity;
            $itemVariant->save();

            $itemCart->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Sản phẩm đã được xóa'
            ]);

        } catch (\Exception $e) {
            Log::error('Error in deleteItemCart: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cập nhật số lượng sản phẩm trong giỏ hàng
     */
    public function updateQuantityInCart(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:users,id',
            'cart_id' => 'required|integer',
            'variant_id' => 'required|integer|exists:product_variants,id',
            'quantity' => 'required|integer|min:1',
        ], [
            'user_id.required' => 'Bạn chưa đăng nhập.',
            'cart_id.required' => 'Thiếu sản phẩm.',
            'variant_id.required' => 'Bạn chưa chọn kích thước sản phẩm.',
            'quantity.required' => 'Vui lòng nhập số lượng.',
            'quantity.min' => 'Số lượng phải lớn hơn 0.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $existingItem = Cart::where('user_id', $request->user_id)
                ->where('id', $request->cart_id)
                ->where('variant_id', $request->variant_id)
                ->first();

            if (!$existingItem) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy sản phẩm'
                ], 404);
            }

            $quantityVariant = Product_variant::find($request->variant_id);
            if (!$quantityVariant) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy biến thể'
                ], 404);
            }

            // Kiểm tra stock có đủ không
            $quantityDiff = $request->quantity - $existingItem->quantity;
            if ($quantityDiff > $quantityVariant->stock_quantity) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không đủ hàng trong kho. Còn lại: ' . $quantityVariant->stock_quantity
                ], 400);
            }

            // Cập nhật stock
            $quantityVariant->stock_quantity -= $quantityDiff;
            $quantityVariant->save();

            // Cập nhật quantity trong cart
            $existingItem->quantity = $request->quantity;
            $existingItem->save();

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật số lượng thành công'
            ]);

        } catch (\Exception $e) {
            Log::error('Error in updateQuantityInCart: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }
}