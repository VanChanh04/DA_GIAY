<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin\Product;
use App\Models\Admin\ProductVariant;
use App\Models\Admin\Image;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AdminProducts extends Controller
{
    // Trong AdminProducts Controller, sửa lại method index()

public function index(Request $request)
{
    try {
        $perPage = $request->get('per_page', 10);
        $search = $request->get('search');
        $status = $request->get('status');
        $category_id = $request->get('category_id');
        $brand_id = $request->get('brand_id');

        $query = Product::with(['category', 'brand', 'variants', 'images']);

        if ($search) {
            $query->where('product_name', 'like', '%' . $search . '%');
        }

        if ($status && in_array($status, ['1', '2'])) {
            $query->where('status', $status);
        }

        if ($category_id) {
            $query->where('category_id', $category_id);
        }

        if ($brand_id) {
            $query->where('brand_id', $brand_id);
        }

        $query->orderBy('id', 'desc');

        $products = $query->paginate($perPage);

        // Đảm bảo mỗi product có main_image và images với full_url
        $products->getCollection()->transform(function($product) {
            // Load images nếu chưa có
            if (!$product->relationLoaded('images')) {
                $product->load('images');
            }

            // Set main_image từ ảnh đầu tiên
            if ($product->images && $product->images->isNotEmpty()) {
                $firstImage = $product->images->first();
                $product->main_image = $firstImage->full_url;
            } else {
                $product->main_image = null;
            }

            return $product;
        });

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách sản phẩm thành công',
            'data' => $products
        ]);

    } catch (\Exception $e) {
        Log::error('Error fetching products: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Lỗi khi lấy danh sách sản phẩm: ' . $e->getMessage()
        ], 500);
    }
}

    public function show($id)
    {
        try {
            $product = Product::with(['category', 'brand', 'variants', 'images'])->findOrFail($id);

            if ($product->images && $product->images->isNotEmpty()) {
                $product->main_image = $product->images->first()->full_url;
            }

            return response()->json([
                'success' => true,
                'message' => 'Lấy chi tiết sản phẩm thành công',
                'data' => $product
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sản phẩm'
            ], 404);
        }
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_name' => 'required|string|max:100',
            'price_original' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'status' => 'required|in:1,2',
            'description' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'variants' => 'required|array|min:1',
            'variants.*.size' => 'required|string|max:10',
            'variants.*.stock_quantity' => 'required|integer|min:0',
            'image_names' => 'sometimes|array',
            'image_names.*' => 'sometimes|string'
        ], [
            'product_name.required' => 'Tên sản phẩm là bắt buộc',
            'product_name.max' => 'Tên sản phẩm không được vượt quá 100 ký tự',
            'price_original.required' => 'Giá gốc là bắt buộc',
            'price_original.numeric' => 'Giá gốc phải là số',
            'price_original.min' => 'Giá gốc phải lớn hơn hoặc bằng 0',
            'sale_price.required' => 'Giá bán là bắt buộc',
            'sale_price.numeric' => 'Giá bán phải là số',
            'sale_price.min' => 'Giá bán phải lớn hơn hoặc bằng 0',
            'status.required' => 'Trạng thái là bắt buộc',
            'status.in' => 'Trạng thái phải là 1 (hiện) hoặc 2 (ẩn)',
            'description.required' => 'Mô tả sản phẩm là bắt buộc',
            'category_id.required' => 'Danh mục là bắt buộc',
            'category_id.exists' => 'Danh mục không tồn tại',
            'brand_id.required' => 'Thương hiệu là bắt buộc',
            'brand_id.exists' => 'Thương hiệu không tồn tại',
            'variants.required' => 'Phải có ít nhất một biến thể sản phẩm',
            'variants.array' => 'Biến thể phải là một mảng',
            'variants.min' => 'Phải có ít nhất một biến thể sản phẩm',
            'variants.*.size.required' => 'Size là bắt buộc',
            'variants.*.size.max' => 'Size không được vượt quá 10 ký tự',
            'variants.*.stock_quantity.required' => 'Số lượng tồn kho là bắt buộc',
            'variants.*.stock_quantity.integer' => 'Số lượng tồn kho phải là số nguyên',
            'variants.*.stock_quantity.min' => 'Số lượng tồn kho phải lớn hơn hoặc bằng 0',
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
            $product = Product::create([
                'product_name' => $request->product_name,
                'price_original' => $request->price_original,
                'sale_price' => $request->sale_price,
                'status' => $request->status,
                'description' => $request->description,
                'category_id' => $request->category_id,
                'brand_id' => $request->brand_id,
                'average_rating' => 0.0
            ]);

            foreach ($request->variants as $variant) {
                ProductVariant::create([
                    'product_id' => $product->id,
                    'size' => $variant['size'],
                    'stock_quantity' => $variant['stock_quantity']
                ]);
            }

            if ($request->has('image_names') && is_array($request->image_names)) {
                foreach ($request->image_names as $imageName) {
                    Image::create([
                        'url' => $imageName,
                        'image_able_id' => $product->id,
                        'image_able_type' => 'App\\Models\\Product'
                    ]);
                }
            }

            DB::commit();

            $product->load(['category', 'brand', 'variants', 'images']);

            return response()->json([
                'success' => true,
                'message' => 'Thêm sản phẩm thành công',
                'data' => $product
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Error creating product: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi thêm sản phẩm: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'product_name' => 'sometimes|string|max:100',
            'price_original' => 'sometimes|numeric|min:0',
            'sale_price' => 'sometimes|numeric|min:0',
            'status' => 'sometimes|in:1,2',
            'description' => 'sometimes|string',
            'category_id' => 'sometimes|exists:categories,id',
            'brand_id' => 'sometimes|exists:brands,id',
            'variants' => 'sometimes|array|min:1',
            'variants.*.id' => 'sometimes|exists:product_variants,id',
            'variants.*.size' => 'required_with:variants|string|max:10',
            'variants.*.stock_quantity' => 'required_with:variants|integer|min:0',
            'image_names' => 'sometimes|array',
            'image_names.*' => 'sometimes|string',
            'delete_images' => 'sometimes|array',
            'delete_images.*' => 'sometimes|exists:images,id'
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
            $product = Product::findOrFail($id);

            $product->update($request->only([
                'product_name',
                'price_original',
                'sale_price',
                'status',
                'description',
                'category_id',
                'brand_id'
            ]));

            if ($request->has('variants')) {
                $currentVariants = ProductVariant::where('product_id', $product->id)->get()->keyBy('id');
                $submittedVariantIds = [];

                foreach ($request->variants as $variantData) {
                    if (isset($variantData['id']) && $variantData['id'] && $currentVariants->has($variantData['id'])) {
                        $variant = $currentVariants->get($variantData['id']);
                        $variant->update([
                            'size' => $variantData['size'],
                            'stock_quantity' => $variantData['stock_quantity']
                        ]);
                        $submittedVariantIds[] = $variant->id;
                    } else {
                        $newVariant = ProductVariant::create([
                            'product_id' => $product->id,
                            'size' => $variantData['size'],
                            'stock_quantity' => $variantData['stock_quantity']
                        ]);
                        $submittedVariantIds[] = $newVariant->id;
                    }
                }

                $variantsToDelete = $currentVariants->keys()->diff($submittedVariantIds);
                
                if ($variantsToDelete->isNotEmpty()) {
                    $deletionCheck = $this->checkVariantDeletability($variantsToDelete->toArray());
                    
                    if (!empty($deletionCheck['can_delete'])) {
                        ProductVariant::whereIn('id', $deletionCheck['can_delete'])->delete();
                    }

                    if (!empty($deletionCheck['in_cart'])) {
                        Log::warning('Some product variants cannot be deleted because they are in customer carts', [
                            'product_id' => $product->id,
                            'variant_ids' => $deletionCheck['in_cart']
                        ]);
                    }
                }
            }

            if ($request->has('delete_images')) {
                Image::whereIn('id', $request->delete_images)
                    ->where('image_able_id', $product->id)
                    ->where('image_able_type', 'App\\Models\\Product')
                    ->delete();
            }

            if ($request->has('image_names') && is_array($request->image_names)) {
                foreach ($request->image_names as $imageName) {
                    Image::create([
                        'url' => $imageName,
                        'image_able_id' => $product->id,
                        'image_able_type' => 'App\\Models\\Product'
                    ]);
                }
            }

            DB::commit();

            $product->load(['category', 'brand', 'variants', 'images']);

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật sản phẩm thành công',
                'data' => $product
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Error updating product: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi cập nhật sản phẩm: ' . $e->getMessage()
            ], 500);
        }
    }

    public function toggleStatus($id)
    {
        try {
            $product = Product::findOrFail($id);
            
            $newStatus = $product->status == '1' ? '2' : '1';
            $product->update(['status' => $newStatus]);

            $statusText = $newStatus == '2' ? 'ẩn' : 'hiện';

            return response()->json([
                'success' => true,
                'message' => "Đã $statusText sản phẩm thành công",
                'data' => [
                    'id' => $product->id,
                    'status' => $newStatus,
                    'status_name' => $newStatus == '2' ? 'Ẩn' : 'Hiện'
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sản phẩm'
            ], 404);
        }
    }

    public function hide($id)
    {
        try {
            $product = Product::findOrFail($id);
            $product->update(['status' => '2']);

            return response()->json([
                'success' => true,
                'message' => 'Đã ẩn sản phẩm thành công',
                'data' => [
                    'id' => $product->id,
                    'status' => '2',
                    'status_name' => 'Ẩn'
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sản phẩm'
            ], 404);
        }
    }

    public function show_product($id)
    {
        try {
            $product = Product::findOrFail($id);
            $product->update(['status' => '1']);

            return response()->json([
                'success' => true,
                'message' => 'Đã hiện sản phẩm thành công',
                'data' => [
                    'id' => $product->id,
                    'status' => '1',
                    'status_name' => 'Hiện'
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sản phẩm'
            ], 404);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $product = Product::findOrFail($id);

            $variantIds = ProductVariant::where('product_id', $product->id)->pluck('id')->toArray();
            $deletionCheck = $this->checkVariantDeletability($variantIds);
            
            if (!empty($deletionCheck['in_cart'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể xóa sản phẩm này vì có biến thể đang trong giỏ hàng của khách hàng'
                ], 400);
            }

            ProductVariant::where('product_id', $product->id)->delete();

            Image::where('image_able_id', $product->id)
                ->where('image_able_type', 'App\\Models\\Product')
                ->delete();

            $product->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Xóa sản phẩm thành công'
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Error deleting product: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi xóa sản phẩm: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getStats()
    {
        try {
            $totalProducts = Product::count();
            $visibleProducts = Product::where('status', '1')->count();
            $hiddenProducts = Product::where('status', '2')->count();
            
            $outOfStockProducts = DB::table('products')
                ->whereNotExists(function($query) {
                    $query->select(DB::raw(1))
                          ->from('product_variants')
                          ->whereRaw('product_variants.product_id = products.id')
                          ->where('stock_quantity', '>', 0);
                })
                ->count();

            $stats = [
                'total_products' => $totalProducts,
                'visible_products' => $visibleProducts,
                'hidden_products' => $hiddenProducts,
                'out_of_stock_products' => $outOfStockProducts
            ];

            return response()->json([
                'success' => true,
                'message' => 'Lấy thống kê sản phẩm thành công',
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Stats error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi lấy thống kê: ' . $e->getMessage(),
                'data' => [
                    'total_products' => 0,
                    'visible_products' => 0,
                    'hidden_products' => 0,
                    'out_of_stock_products' => 0
                ]
            ], 500);
        }
    }

    public function bulkUpdateStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'exists:products,id',
            'status' => 'required|in:1,2'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $updatedCount = Product::whereIn('id', $request->product_ids)
                ->update(['status' => $request->status]);

            $statusText = $request->status == '2' ? 'ẩn' : 'hiện';

            return response()->json([
                'success' => true,
                'message' => "Đã $statusText $updatedCount sản phẩm thành công",
                'data' => [
                    'updated_count' => $updatedCount,
                    'status' => $request->status
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error bulk updating product status: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi cập nhật trạng thái: ' . $e->getMessage()
            ], 500);
        }
    }

    public function uploadImage(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048'
            ], [
                'image.required' => 'Vui lòng chọn hình ảnh',
                'image.image' => 'File phải là hình ảnh',
                'image.mimes' => 'Chỉ chấp nhận file: jpeg, png, jpg, gif',
                'image.max' => 'Kích thước file không được vượt quá 2MB'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => $validator->errors()
                ], 422);
            }

            $file = $request->file('image');
            $fileName = time() . '_' . $file->getClientOriginalName();
            
            // Lưu file vào thư mục public/images/products
            $path = $file->storeAs('public/images/products', $fileName);
            
            return response()->json([
                'success' => true,
                'message' => 'Upload hình ảnh thành công',
                'data' => [
                    'filename' => $fileName,
                    'url' => Storage::url($path)
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error uploading image: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi upload hình ảnh: ' . $e->getMessage()
            ], 500);
        }
    }

    private function checkVariantDeletability($variantIds)
    {
        if (empty($variantIds)) {
            return ['can_delete' => [], 'in_cart' => []];
        }

        try {
            $variantsInCart = DB::table('carts')
                ->whereIn('variant_id', $variantIds)
                ->pluck('variant_id')
                ->toArray();

            $canDelete = array_diff($variantIds, $variantsInCart);

            return [
                'can_delete' => $canDelete,
                'in_cart' => $variantsInCart
            ];
        } catch (\Exception $e) {
            Log::error('Error checking variant deletability: ' . $e->getMessage());
            
            return [
                'can_delete' => [],
                'in_cart' => $variantIds
            ];
        }
    }
}