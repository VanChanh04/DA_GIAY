<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cart;
use App\Models\Voucher;
use App\Models\User;
use App\Models\ShippingAddress;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Mail;
use App\Mail\OrderSuccessMail;
use App\Models\ProductReview;
use App\Models\Comment;
use App\Models\Product;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Lấy dữ liệu giỏ hàng để thanh toán
     */
    public function getCartToPay(Request $request): JsonResponse 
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

            $dataCart = Cart::join('products', 'products.id', '=', 'carts.product_id')
                ->join('product_variants', 'product_variants.id', '=', 'carts.variant_id')
                ->leftJoin('vouchers', 'vouchers.id', '=', 'carts.voucher_id')
                ->where('carts.user_id', $request->user_id)
                ->select(
                    'carts.*', 
                    'products.product_name as name', 
                    'product_variants.size',
                    'vouchers.id as voucher_id',
                    'vouchers.code as voucher_code',
                    'vouchers.voucher_name',
                    'vouchers.discount_type',
                    'vouchers.discount_value',
                    'vouchers.max_discount_amount',
                    'vouchers.min_order_amount'
                )
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Lấy data cart thành công',
                'data' => $dataCart
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getCartToPay: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Áp dụng voucher vào giỏ hàng (method cũ để tương thích)
     */
    public function addVoucher(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:users,id',
            'couponCode' => 'required|string|max:20'
        ], [
            'user_id.required' => 'Bạn chưa đăng nhập',
            'couponCode.required' => 'Chưa nhập mã giảm giá'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $itemVoucher = Voucher::where('code', strtoupper($request->couponCode))->first();

            if (!$itemVoucher) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy Voucher'
                ], 404);
            }

            // Kiểm tra voucher có thể sử dụng
            if (!$itemVoucher->is_usable) {
                $message = 'Voucher không thể sử dụng';
                if ($itemVoucher->status != Voucher::STATUS_ACTIVE) {
                    $message = 'Voucher đã bị vô hiệu hóa';
                } elseif ($itemVoucher->quantity <= 0) {
                    $message = 'Voucher đã hết lượt sử dụng';
                } elseif ($itemVoucher->is_expired) {
                    $message = 'Voucher đã hết hạn';
                } elseif ($itemVoucher->start_date > now()) {
                    $message = 'Voucher chưa có hiệu lực';
                }

                return response()->json([
                    'success' => false,
                    'message' => $message
                ], 400);
            }

            $dataCart = Cart::where('user_id', $request->user_id)->get();

            if ($dataCart->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy đơn hàng'
                ], 400);
            }

            // Tính tổng tiền để kiểm tra điều kiện
            $totalAmount = $dataCart->sum(function ($item) {
                return $item->price * $item->quantity;
            });

            // Kiểm tra điều kiện tối thiểu
            if ($totalAmount < $itemVoucher->min_order_amount) {
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng chưa đủ điều kiện áp dụng voucher. Tối thiểu: ' . 
                                number_format($itemVoucher->min_order_amount, 0, ',', '.') . ' VND'
                ], 400);
            }

            // Áp dụng voucher cho tất cả items trong cart
            foreach ($dataCart as $cartItem) {
                $cartItem->voucher_id = $itemVoucher->id;
                $cartItem->save();
            }

            // Tính discount amount
            $discountAmount = $itemVoucher->calculateDiscount($totalAmount);

            return response()->json([
                'success' => true,
                'message' => 'Đã sử dụng mã giảm giá',
                'data' => [
                    'voucher' => $itemVoucher,
                    'discount_amount' => $discountAmount,
                    'final_amount' => $totalAmount - $discountAmount
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error in addVoucher: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lấy thông tin voucher đã áp dụng trong cart
     */
    public function getVoucherById(Request $request): JsonResponse 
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

            $itemCart = Cart::where('user_id', $request->user_id)->first();
            
            if (!$itemCart || !$itemCart->voucher_id) {
                return response()->json([
                    'success' => true,
                    'message' => 'Không có voucher nào được áp dụng',
                    'data' => null
                ]);
            }

            $itemVoucher = Voucher::find($itemCart->voucher_id);

            if (!$itemVoucher) {
                return response()->json([
                    'success' => true,
                    'message' => 'Voucher không tồn tại',
                    'data' => null
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Lấy voucher thành công',
                'data' => [
                    'id' => $itemVoucher->id,
                    'voucher_name' => $itemVoucher->voucher_name,
                    'code' => $itemVoucher->code,
                    'discount_type' => $itemVoucher->discount_type,
                    'discount_type_text' => $itemVoucher->discount_type_text,
                    'discount_value' => $itemVoucher->discount_value,
                    'formatted_discount' => $itemVoucher->formatted_discount,
                    'max_discount_amount' => $itemVoucher->max_discount_amount,
                    'min_order_amount' => $itemVoucher->min_order_amount,
                    'start_date' => $itemVoucher->start_date ? $itemVoucher->start_date->format('Y-m-d H:i:s') : null,
                    'end_date' => $itemVoucher->end_date ? $itemVoucher->end_date->format('Y-m-d H:i:s') : null,
                    'quantity' => $itemVoucher->quantity,
                    'description' => $itemVoucher->description,
                    'is_expired' => $itemVoucher->is_expired,
                    'is_usable' => $itemVoucher->is_usable
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getVoucherById: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lấy thông tin user đăng nhập
     */
    public function getUserLogin(Request $request): JsonResponse 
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

            $itemUser = User::find($request->user_id);

            return response()->json([
                'success' => true,
                'message' => 'Lấy thông tin user thành công',
                'data' => $itemUser
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getUserLogin: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Tạo đơn hàng từ giỏ hàng (COD)
     */
    public function addOrder(Request $request): JsonResponse 
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id', 
            'total_amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:1,2,3,4',
            'note' => 'nullable|string|max:255', 
            'consignee' => 'required|string|max:100',
            'phone' => 'required|digits:10',
            'email' => 'required|string|max:50',
            'address' => 'required|string|max:255',
            'date_deveiced' => 'nullable|date'
        ], [
            'user_id.required' => 'Bạn chưa đăng nhập',
            'consignee.required' => 'Không để trống tên người nhận',
            'phone.required' => 'Không để trống số điện thoại',
            'phone.digits' => 'Số điện thoại phải 10 số',
            'address.required' => 'Không để trống địa chỉ'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Tạo hoặc lấy shipping address
            $shipping = ShippingAddress::firstOrCreate([
                'user_id' => $request->user_id,
                'consignee' => $request->consignee,
                'phone' => $request->phone,
                'address' => $request->address,
            ], [
                'date_deveiced' => $request->date_deveiced ?? null
            ]);

            // Lấy cart items
            $dataItemCart = Cart::where('user_id', $request->user_id)->get();
            if ($dataItemCart->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không có sản phẩm trong giỏ hàng'
                ], 400);
            }

            // Lấy voucher nếu có
            $voucherId = $dataItemCart->first()->voucher_id;
            $voucher = null;
            if ($voucherId) {
                $voucher = Voucher::find($voucherId);
            }

            // Tạo order
            $order = Order::create([
                'user_id' => $request->user_id,
                'status' => 1,
                'total_amount' => $request->total_amount,
                'payment_status' => 2, // Đã thanh toán (COD)
                'payment_method' => $request->payment_method,
                'note' => $request->note ?? '',
                'shipping_id' => $shipping->id,
                'voucher_id' => $voucherId
            ]);

            // Tạo order items
            foreach ($dataItemCart as $item) {
                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'quantity'   => $item->quantity,
                    'price'      => $item->price
                ]);
            }

            // Giảm quantity voucher nếu có (COD - xác nhận ngay)
            if ($voucher && $voucher->quantity > 0) {
                $voucher->decrement('quantity');
                Log::info('Voucher quantity decreased for COD order', [
                    'voucher_id' => $voucher->id,
                    'order_id' => $order->id,
                    'remaining_quantity' => $voucher->fresh()->quantity
                ]);
            }

            // Xóa cart
            Cart::where('user_id', $request->user_id)->delete();

            DB::commit();

            // Gửi email
            $orderSuccess = Order::with(['orderItems.product', 'orderItems.variant', 'voucher'])->find($order->id);
            try {
                Mail::to($request->email)->send(new OrderSuccessMail($orderSuccess));
            } catch (\Exception $e) {
                Log::error('Failed to send order confirmation email: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Đặt hàng thành công',
                'data' => [
                    'order' => $order,
                    'order_success' => $orderSuccess
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in addOrder: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi đặt hàng: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Tạo đơn hàng mua ngay (COD)
     */
    public function addOrderByNow(Request $request): JsonResponse 
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id', 
            'total_amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:1,2,3,4',
            'note' => 'nullable|string|max:255', 
            'voucher_id' => 'nullable|exists:vouchers,id',
            'consignee' => 'required|string|max:100',
            'phone' => 'required|digits:10',
            'email' => 'required|string|max:50',
            'address' => 'required|string|max:255',
            'date_deveiced' => 'nullable|date',
            'product_id' => 'required|exists:products,id',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:1',
            'variant_id' => 'required|exists:product_variants,id'
        ], [
            'user_id.required' => 'Bạn chưa đăng nhập',
            'consignee.required' => 'Không để trống tên người nhận',
            'phone.required' => 'Không để trống số điện thoại',
            'phone.digits' => 'Số điện thoại phải 10 số',
            'address.required' => 'Không để trống địa chỉ'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Tạo hoặc lấy shipping address
            $shipping = ShippingAddress::firstOrCreate([
                'user_id' => $request->user_id,
                'consignee' => $request->consignee,
                'phone' => $request->phone,
                'address' => $request->address,
            ], [
                'date_deveiced' => $request->date_deveiced ?? null
            ]);

            // Giảm quantity voucher nếu có (COD - xác nhận ngay)
            $voucher = null;
            if ($request->voucher_id) {
                $voucher = Voucher::find($request->voucher_id);
                if ($voucher && $voucher->quantity > 0) {
                    $voucher->decrement('quantity');
                    Log::info('Voucher quantity decreased for buy now COD order', [
                        'voucher_id' => $voucher->id,
                        'remaining_quantity' => $voucher->fresh()->quantity
                    ]);
                }
            }

            // Tạo order
            $order = Order::create([
                'user_id' => $request->user_id,
                'status' => 1,
                'total_amount' => $request->total_amount,
                'payment_status' => 2, // Đã thanh toán
                'payment_method' => $request->payment_method,
                'note' => $request->note ?? '',
                'shipping_id' => $shipping->id,
                'voucher_id' => $request->voucher_id ?? null
            ]);

            // Tạo order item
            OrderItem::create([
                'order_id'   => $order->id,
                'product_id' => $request->product_id,
                'variant_id' => $request->variant_id,
                'quantity'   => $request->quantity,
                'price'      => $request->price
            ]);

            DB::commit();

            // Gửi email
            $orderSuccess = Order::with(['orderItems.product', 'orderItems.variant', 'voucher'])->find($order->id);
            try {
                Mail::to($request->email)->send(new OrderSuccessMail($orderSuccess));
            } catch (\Exception $e) {
                Log::error('Failed to send order confirmation email: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Đặt hàng thành công',
                'data' => [
                    'order' => $order,
                    'order_success' => $orderSuccess
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in addOrderByNow: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi đặt hàng: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Tạo đơn hàng với VNPay từ giỏ hàng
     */
    public function addOrderVnPay(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id', 
            'total_amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:1,2,3,4',
            'note' => 'nullable|string|max:255', 
            'consignee' => 'required|string|max:100',
            'phone' => 'required|digits:10',
            'email' => 'required|string|max:50',
            'address' => 'required|string|max:255',
            'date_deveiced' => 'nullable|date'
        ], [
            'user_id.required' => 'Bạn chưa đăng nhập',
            'consignee.required' => 'Không để trống tên người nhận',
            'phone.required' => 'Không để trống số điện thoại',
            'phone.digits' => 'Số điện thoại phải 10 số',
            'address.required' => 'Không để trống địa chỉ'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $shipping = ShippingAddress::firstOrCreate([
                'user_id' => $request->user_id,
                'consignee' => $request->consignee,
                'phone' => $request->phone,
                'address' => $request->address,
            ], [
                'date_deveiced' => $request->date_deveiced ?? null
            ]);

            $dataItemCart = Cart::where('user_id', $request->user_id)->get();
            if ($dataItemCart->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không có sản phẩm trong giỏ hàng'
                ], 400);
            }

            // Lấy voucher từ cart (không giảm quantity ngay)
            $voucherId = $dataItemCart->first()->voucher_id;

            $order = Order::create([
                'user_id' => $request->user_id,
                'status' => 1,
                'total_amount' => $request->total_amount,
                'payment_status' => 1, // Chờ thanh toán VNPay
                'payment_method' => $request->payment_method,
                'note' => $request->note ?? '',
                'shipping_id' => $shipping->id,
                'voucher_id' => $voucherId
            ]);

            foreach($dataItemCart as $item) {
                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'quantity'   => $item->quantity,
                    'price'      => $item->price
                ]);
            } 

            // Xóa cart sau khi tạo order thành công
            Cart::where('user_id', $request->user_id)->delete();

            DB::commit();

            // Tạo VNPay URL
            $vnpayUrl = $this->createVnpayUrl($order);

            $orderSuccess = Order::with(['orderItems.product', 'orderItems.variant', 'voucher'])->find($order->id);
            
            // Gửi email
            try {
                Mail::to($request->email)->send(new OrderSuccessMail($orderSuccess));
            } catch (\Exception $e) {
                Log::error('Failed to send order confirmation email: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Đặt hàng thành công',
                'data' => [
                    'order' => $order,
                    'item' => $dataItemCart,
                    'ordersuccess' => $orderSuccess,
                    'vnPayUrl' => $vnpayUrl
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in addOrderVnPay: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Tạo đơn hàng mua ngay với VNPay
     */
    public function addOrderVnPayByNow(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id', 
            'total_amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:1,2,3,4',
            'note' => 'nullable|string|max:255', 
            'voucher_id' => 'nullable|exists:vouchers,id',
            'consignee' => 'required|string|max:100',
            'phone' => 'required|digits:10',
            'email' => 'required|string|max:50',
            'address' => 'required|string|max:255',
            'date_deveiced' => 'nullable|date',
            'product_id' => 'required|exists:products,id',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:1',
            'variant_id' => 'required|exists:product_variants,id'
        ], [
            'user_id.required' => 'Bạn chưa đăng nhập',
            'consignee.required' => 'Không để trống tên người nhận',
            'phone.required' => 'Không để trống số điện thoại',
            'phone.digits' => 'Số điện thoại phải 10 số',
            'address.required' => 'Không để trống địa chỉ'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $shipping = ShippingAddress::firstOrCreate([
                'user_id' => $request->user_id,
                'consignee' => $request->consignee,
                'phone' => $request->phone,
                'address' => $request->address,
            ], [
                'date_deveiced' => $request->date_deveiced ?? null
            ]);

            // Tạo order (không giảm voucher quantity ngay)
            $order = Order::create([
                'user_id' => $request->user_id,
                'status' => 1,
                'total_amount' => $request->total_amount,
                'payment_status' => 1, // Chờ thanh toán VNPay
                'payment_method' => $request->payment_method,
                'note' => $request->note ?? '',
                'shipping_id' => $shipping->id,
                'voucher_id' => $request->voucher_id ?? null
            ]);

            OrderItem::create([
                'order_id'   => $order->id,
                'product_id' => $request->product_id,
                'variant_id' => $request->variant_id,
                'quantity'   => $request->quantity,
                'price'      => $request->price
            ]);

            DB::commit();

            // Tạo VNPay URL
            $vnpayUrl = $this->createVnpayUrl($order);

            $orderSuccess = Order::with(['orderItems.product', 'orderItems.variant', 'voucher'])->find($order->id);
            
            // Gửi email
            try {
                Mail::to($request->email)->send(new OrderSuccessMail($orderSuccess));
            } catch (\Exception $e) {
                Log::error('Failed to send order confirmation email: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Đặt hàng thành công',
                'data' => [
                    'order' => $order,
                    'ordersuccess' => $orderSuccess,
                    'vnPayUrl' => $vnpayUrl
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in addOrderVnPayByNow: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Tạo VNPay URL
     */
    private function createVnpayUrl($order): string
    {
        $vnp_Url = "https://sandbox.vnpayment.vn/paymentv2/vpcpay.html";
        $vnp_Returnurl = "http://localhost:8000/vnpay-return";
        $vnp_TmnCode = "ACMRGAXA";
        $vnp_HashSecret = "UE19ET7T626ZBDHDRJBVPHE5GE6OHO4I";
        
        $vnp_TxnRef = $order->id;
        $vnp_OrderInfo = 'Thanh toán hóa đơn #' . $order->id;
        $vnp_OrderType = 'billpayment';
        $vnp_Amount = $order->total_amount * 100;
        $vnp_Locale = 'vn';
        $vnp_BankCode = 'NCB';
        $vnp_IpAddr = $_SERVER['REMOTE_ADDR'];
        
        $inputData = array(
            "vnp_Version" => "2.1.0",
            "vnp_TmnCode" => $vnp_TmnCode,
            "vnp_Amount" => $vnp_Amount,
            "vnp_Command" => "pay",
            "vnp_CreateDate" => date('YmdHis'),
            "vnp_CurrCode" => "VND",
            "vnp_IpAddr" => $vnp_IpAddr,
            "vnp_Locale" => $vnp_Locale,
            "vnp_OrderInfo" => $vnp_OrderInfo,
            "vnp_OrderType" => $vnp_OrderType,
            "vnp_ReturnUrl" => $vnp_Returnurl,
            "vnp_TxnRef" => $vnp_TxnRef,
        );
        
        if (isset($vnp_BankCode) && $vnp_BankCode != "") {
            $inputData['vnp_BankCode'] = $vnp_BankCode;
        }
        
        ksort($inputData);
        $query = "";
        $i = 0;
        $hashdata = "";
        foreach ($inputData as $key => $value) {
            if ($i == 1) {
                $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
            } else {
                $hashdata .= urlencode($key) . "=" . urlencode($value);
                $i = 1;
            }
            $query .= urlencode($key) . "=" . urlencode($value) . '&';
        }
        
        $vnp_Url = $vnp_Url . "?" . $query;
        if (isset($vnp_HashSecret)) {
            $vnpSecureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret);
            $vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;
        }
        
        return $vnp_Url;
    }

    /**
     * Xử lý VNPay callback
     */
    public function vnpayReturn(Request $request)
    {
        $vnp_HashSecret = "UE19ET7T626ZBDHDRJBVPHE5GE6OHO4I";

        $inputData = $request->all();
        $vnp_SecureHash = $inputData['vnp_SecureHash'] ?? '';

        unset($inputData['vnp_SecureHash']);
        unset($inputData['vnp_SecureHashType']);
        ksort($inputData);

        $hashData = http_build_query($inputData, '', '&');
        $secureHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);

        if ($secureHash === $vnp_SecureHash) {
            $orderId = $inputData['vnp_TxnRef'] ?? null;
            $order = Order::with('voucher')->find($orderId);

            if ($order && $inputData['vnp_ResponseCode'] == '00') {
                // Thanh toán thành công
                DB::beginTransaction();
                try {
                    $order->payment_status = 2;
                    $order->save();

                    // Giảm quantity voucher nếu có (chỉ khi payment thành công)
                    if ($order->voucher_id && $order->voucher && $order->voucher->quantity > 0) {
                        $order->voucher->decrement('quantity');
                        Log::info('Voucher quantity decreased after successful VNPay payment', [
                            'voucher_id' => $order->voucher_id,
                            'order_id' => $order->id,
                            'remaining_quantity' => $order->voucher->fresh()->quantity
                        ]);
                    }

                    DB::commit();
                    return redirect("http://localhost:5173/order-succes/{$order->id}");
                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::error('Error processing VNPay success: ' . $e->getMessage());
                    return redirect("http://localhost:5173/order-failed/{$order->id}");
                }
            } else {
                // Thanh toán thất bại - không giảm voucher quantity
                Log::info('VNPay payment failed', [
                    'order_id' => $orderId,
                    'response_code' => $inputData['vnp_ResponseCode'] ?? 'unknown'
                ]);
                return redirect("http://localhost:5173/order-failed/{$orderId}");
            }
        } else {
            Log::error('VNPay hash verification failed');
            return redirect("http://localhost:5173/order-failed");
        }
    }

    /**
     * Thanh toán đơn hàng bằng VNPay (cho đơn hàng đã tạo)
     */
    public function payOrderVnpay(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|integer|exists:orders,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $order = Order::find($request->order_id);
            
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng không tồn tại'
                ], 404);
            }

            $vnpayUrl = $this->createVnpayUrl($order);

            return response()->json([
                'success' => true,
                'data' => $vnpayUrl
            ]);

        } catch (\Exception $e) {
            Log::error('Error in payOrderVnpay: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lấy thông tin đơn hàng thành công
     */
    public function orderSuccess(Request $request): JsonResponse 
    {
        try {
            $validator = Validator::make($request->all(), [
                'orderId' => 'required|integer',
                'user_id' => 'required|integer|exists:users,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => $validator->errors()
                ], 422);
            }

            $orderSuccess = Order::with([
                'orderItems.product', 
                'orderItems.variant', 
                'user', 
                'shipping', 
                'voucher'
            ])
            ->where('id', $request->orderId)
            ->where('user_id', $request->user_id)
            ->first();

            if (!$orderSuccess) {
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng không tồn tại hoặc không có quyền truy cập'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $orderSuccess
            ]);

        } catch (\Exception $e) {
            Log::error('Error in orderSuccess: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lấy danh sách đơn hàng của user
     */
    public function getOrderUser(Request $request): JsonResponse 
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

            $dataOrder = Order::with(['voucher', 'shipping'])
                ->where('user_id', $request->user_id)
                ->orderBy('id', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $dataOrder
            ]);

        } catch (\Exception $e) {
            Log::error('Error in getOrderUser: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lấy chi tiết đơn hàng
     */
    public function getDetailOrder($order_id): JsonResponse 
{
    try {
        $validator = Validator::make(['order_id' => $order_id], [
            'order_id' => 'required|integer|exists:orders,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        $dataDetailOrder = Order::with([
            'orderItems.product', 
            'orderItems.variant', 
            'orderItems.product.images',
            'voucher',
            'shipping',
            'user'
        ])->find($order_id);

        return response()->json([
            'success' => true,
            'data' => $dataDetailOrder
        ]);

    } catch (\Exception $e) {
        Log::error('Error in getDetailOrder: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
        ], 500);
    }
}

    /**
     * Hủy đơn hàng
     */
    public function cancelOrder(Request $request): JsonResponse 
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|integer|exists:orders,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $order = Order::with('voucher')->find($request->order_id);

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Đơn hàng không tồn tại'
                ], 404);
            }

            // Kiểm tra trạng thái có thể hủy
            if ($order->status >= 3) { // Đã giao hoặc hoàn thành
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể hủy đơn hàng này'
                ], 400);
            }

            // Hoàn lại voucher quantity nếu có và đã giảm trước đó
            if ($order->voucher_id && $order->voucher) {
                $order->voucher->increment('quantity');
                Log::info('Voucher quantity restored due to order cancellation', [
                    'voucher_id' => $order->voucher_id,
                    'order_id' => $order->id,
                    'restored_quantity' => $order->voucher->fresh()->quantity
                ]);
            }

            $order->status = 5; // Status hủy
            $order->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Hủy đơn hàng thành công'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in cancelOrder: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Đánh giá sản phẩm
     */
    public function productReview(Request $request): JsonResponse 
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'product_id' => 'required|exists:products,id',
            'rating' => 'required|integer|min:1|max:5',
            'reviewText' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Tạo review
            ProductReview::create([
                'user_id' => $request->user_id,
                'product_id' => $request->product_id,
                'rating' => $request->rating
            ]);

            // Tạo comment nếu có
            if (!empty($request->reviewText)) {
                Comment::create([
                    'user_id' => $request->user_id,
                    'product_id' => $request->product_id,
                    'comment_content' => $request->reviewText
                ]);
            }

            // Cập nhật average rating
            $averageRating = ProductReview::where('product_id', $request->product_id)->avg('rating');
            $averageRating = round($averageRating, 1);
            
            $product = Product::find($request->product_id);
            $product->average_rating = $averageRating;
            $product->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Cảm ơn bạn đã đánh giá sản phẩm'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error in productReview: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Tạo payment link (legacy method)
     */
    public function createPayment(Request $request)
    {
        $vnp_Url = "https://sandbox.vnpayment.vn/paymentv2/vpcpay.html";
        $vnp_Returnurl = "https://localhost/vnpay_php/vnpay_return.php";
        $vnp_TmnCode = "ACMRGAXA";
        $vnp_HashSecret = "UE19ET7T626ZBDHDRJBVPHE5GE6OHO4I";
        
        $vnp_TxnRef = '1111011';
        $vnp_OrderInfo = 'Thanh toán hóa đơn';
        $vnp_OrderType = 'billpayment';
        $vnp_Amount = 200000 * 100;
        $vnp_Locale = 'vn';
        $vnp_BankCode = 'NCB';
        $vnp_IpAddr = $_SERVER['REMOTE_ADDR'];
        
        $inputData = array(
            "vnp_Version" => "2.1.0",
            "vnp_TmnCode" => $vnp_TmnCode,
            "vnp_Amount" => $vnp_Amount,
            "vnp_Command" => "pay",
            "vnp_CreateDate" => date('YmdHis'),
            "vnp_CurrCode" => "VND",
            "vnp_IpAddr" => $vnp_IpAddr,
            "vnp_Locale" => $vnp_Locale,
            "vnp_OrderInfo" => $vnp_OrderInfo,
            "vnp_OrderType" => $vnp_OrderType,
            "vnp_ReturnUrl" => $vnp_Returnurl,
            "vnp_TxnRef" => $vnp_TxnRef,
        );
        
        if (isset($vnp_BankCode) && $vnp_BankCode != "") {
            $inputData['vnp_BankCode'] = $vnp_BankCode;
        }
        
        ksort($inputData);
        $query = "";
        $i = 0;
        $hashdata = "";
        foreach ($inputData as $key => $value) {
            if ($i == 1) {
                $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
            } else {
                $hashdata .= urlencode($key) . "=" . urlencode($value);
                $i = 1;
            }
            $query .= urlencode($key) . "=" . urlencode($value) . '&';
        }
        
        $vnp_Url = $vnp_Url . "?" . $query;
        if (isset($vnp_HashSecret)) {
            $vnpSecureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret);
            $vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;
        }
        
        $returnData = array(
            'code' => '00',
            'message' => 'success',
            'data' => $vnp_Url
        );
        
        if (isset($_POST['redirect'])) {
            header('Location: ' . $vnp_Url);
            die();
        } else {
            echo json_encode($returnData);
        }
    }
}