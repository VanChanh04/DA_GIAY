<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Image;
use App\Models\Product_variant;
use App\Models\wishlist;

class ProductController extends Controller
{
    public function getAllOrSearchPro(Request $request) {
        $query = Product::query();

        if ($request->has('keyword') && !empty($request->keyword)) {
            $keyword = $request->keyword;
            $query->where('product_name', 'LIKE', '%' . $keyword . '%');
        }

        $products = $query->with(['images', 'category:id,category_name'])->get();

        return response()->json($products);
    }

    public function getProduct() {
        $dataProducts = Product::with('images', 'category')
        ->orderBy('created_at', 'desc')
        ->get();

    return response()->json($dataProducts);
    }
    public function filteredProduct(Request $request)
    {
        \Log::info('Filter request: ', $request->all());

        $query = Product::with(['category', 'brand', 'images']);

        if ($request->has('categories')) {
            $categories = $request->categories;
            \Log::info('Categories: ', $categories);
            if (is_array($categories)) {
                $query->whereIn('category_id', $categories);
            }
        }

        if ($request->has('brands')) {
            $brands = $request->brands;
            \Log::info('Brands: ', $brands);
            if (is_array($brands)) {
                $query->whereIn('brand_id', $brands);
            }
        }

        $products = $query->get();

        return response()->json($products);
    }

    public function productByNow(Request $request) {
        $dataProduct = Product_variant::join('products', 'products.id', '=', 'product_variants.product_id')
            ->select('products.*', 'product_variants.size')
            ->where('product_variants.id', $request->variant_id)
            ->first();

        return response()->json($dataProduct);
    }

    public function addWishlist(Request $request)
    {
        // Validate dữ liệu
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'product_id' => 'required|exists:products,id',
        ]);

        // Kiểm tra có tồn tại chưa
        $wishlist = Wishlist::where('user_id', $validated['user_id'])
            ->where('product_id', $validated['product_id'])
            ->first();

        if ($wishlist) {
            return response()->json([
                'success' => false,
                'message' => 'Sản phẩm này đã có trong wishlist',
            ], 200);
        }

        // Tạo mới
        $wishlist = Wishlist::create([
            'user_id' => $validated['user_id'],
            'product_id' => $validated['product_id'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đã thêm sản phẩm vào wishlist',
            'wishlist' => $wishlist
        ], 201);
    }

    public function btnWishlist(Request $request) {
        $wishlistByUser = Wishlist::where('user_id', $request->user_id)->get();
        return response()->json($wishlistByUser);
    }

    public function getAllWishlist(Request $request)
    {
        $wishlist = Wishlist::with(['product', 'product.images']) // lấy kèm thông tin sản phẩm
            ->where('user_id', $request->user_id)
            ->get();

        return response()->json([
            'success' => true,
            'wishlist' => $wishlist
        ]);
    }

    public function deleteWishlist(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'product_id' => 'required|exists:products,id',
        ]);

        $wishlist = Wishlist::where('user_id', $validated['user_id'])
            ->where('product_id', $validated['product_id'])
            ->first();

        if (!$wishlist) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sản phẩm trong wishlist'
            ], 404);
        }

        $wishlist->delete();

        return response()->json([
            'success' => true,
            'message' => 'Xóa sản phẩm yêu thích thành công'
        ], 200);
    }

    /**
     * Lấy sản phẩm bán chạy
     */
    public function getBestSellingProducts(Request $request)
    {
        try {
            $limit = $request->get('limit', 8); // Mặc định lấy 8 sản phẩm
            
            $bestSellingProducts = Product::with(['images', 'category', 'brand'])
                ->where('status', 1) // Chỉ lấy sản phẩm đang hoạt động
                ->orderBy('created_at', 'desc') // Sắp xếp theo thời gian tạo mới nhất
                ->limit($limit)
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Lấy sản phẩm bán chạy thành công',
                'data' => $bestSellingProducts
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi lấy sản phẩm bán chạy: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }

}
