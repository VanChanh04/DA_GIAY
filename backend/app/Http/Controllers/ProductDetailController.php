<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Image;
use App\Models\Product_variant;
use App\Models\Cart;

class ProductDetailController extends Controller
{


    public function getProductById($product_id)
    {
        $dataProductById = Product::with(['variants', 'images', 'category'])->find($product_id);
        return response()->json($dataProductById);
    }
    public function getRelatedProduct($category_id)
    {
        $dataRelatedProduct = Product::with(['images', 'category:id,category_name'])
            ->where('category_id', $category_id)
            ->inRandomOrder()
            ->take(4)
            ->get();

        return response()->json($dataRelatedProduct);
    }

    public function addToCart(Request $request)
    {
        \Log::info('Request data:', $request->all());

        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'product_id' => 'required|integer|exists:products,id',
            'variant_id' => 'required|integer|exists:product_variants,id',
            'quantity' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
        ], [
            'user_id.required' => 'Bạn chưa đăng nhập.',
            'product_id.required' => 'Thiếu sản phẩm.',
            'variant_id.required' => 'Bạn chưa chọn kích thước sản phẩm.',
            'quantity.required' => 'Vui lòng nhập số lượng.',
            'quantity.min' => 'Số lượng phải lớn hơn 0.',
            'price.required' => 'Thiếu giá sản phẩm.',
        ]);

        $variantUpdate = Product_variant::find($validated['variant_id']);

        // Kiểm tra tồn kho trước
        if ($validated['quantity'] > $variantUpdate->stock_quantity) {
            return response()->json([
                'message' => 'Số lượng đặt vượt quá tồn kho. Hiện chỉ còn ' . $variantUpdate->stock_quantity . ' sản phẩm.'
            ], 400);
        }

        // Nếu đã có sẵn trong giỏ
        $existingItem = Cart::where('user_id', $validated['user_id'])
            ->where('product_id', $validated['product_id'])
            ->where('variant_id', $validated['variant_id'])
            ->first();

        if ($existingItem) {
            $existingItem->quantity += $validated['quantity'];
            $existingItem->price = $validated['price'];
            $existingItem->save();

            $variantUpdate->stock_quantity -= $validated['quantity'];
            $variantUpdate->save();

            return response()->json([
                'message' => 'Cập nhật giỏ hàng thành công.',
                'data' => $existingItem
            ]);
        }

        // Nếu chưa có trong giỏ
        $newItem = Cart::create($validated);

        $variantUpdate->stock_quantity -= $validated['quantity'];
        $variantUpdate->save();

        return response()->json([
            'message' => 'Thêm sản phẩm vào giỏ hàng thành công.',
            'data' => $newItem
        ]);
    }

}
