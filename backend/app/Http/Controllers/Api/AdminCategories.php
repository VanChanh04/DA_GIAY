<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin\Category;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class AdminCategories extends Controller
{
    protected $category;

    public function __construct(Category $category)
    {
        $this->category = $category;
    }

    public function index(): JsonResponse
    {
        try {
            $categories = $this->category->getAllCategories();
            
            return response()->json([
                'success' => true,
                'message' => 'Lấy danh sách danh mục thành công',
                'data' => $categories
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi lấy danh sách danh mục',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getActiveCategories(): JsonResponse
    {
        try {
            $categories = $this->category->getActiveCategories();
            
            return response()->json([
                'success' => true,
                'message' => 'Lấy danh sách danh mục đang hiển thị thành công',
                'data' => $categories
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi lấy danh sách danh mục',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show($id): JsonResponse
    {
        try {
            $category = $this->category->find($id);
            
            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy danh mục'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Lấy thông tin danh mục thành công',
                'data' => $category
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi lấy thông tin danh mục',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'category_name' => 'required|string|max:100|unique:categories,category_name',
                'description' => 'required|string',
                'status' => ['required', Rule::in(['1', '2'])]
            ], [
                'category_name.required' => 'Tên danh mục là bắt buộc',
                'category_name.max' => 'Tên danh mục không được vượt quá 100 ký tự',
                'category_name.unique' => 'Tên danh mục đã tồn tại',
                'description.required' => 'Mô tả là bắt buộc',
                'status.required' => 'Trạng thái là bắt buộc',
                'status.in' => 'Trạng thái không hợp lệ'
            ]);

            $category = $this->category->create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Thêm danh mục thành công',
                'data' => $category
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi thêm danh mục',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        try {
            $category = $this->category->find($id);
            
            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy danh mục'
                ], 404);
            }

            $validated = $request->validate([
                'category_name' => 'required|string|max:100|unique:categories,category_name,' . $id,
                'description' => 'required|string',
                'status' => ['required', Rule::in(['1', '2'])]
            ], [
                'category_name.required' => 'Tên danh mục là bắt buộc',
                'category_name.max' => 'Tên danh mục không được vượt quá 100 ký tự',
                'category_name.unique' => 'Tên danh mục đã tồn tại',
                'description.required' => 'Mô tả là bắt buộc',
                'status.required' => 'Trạng thái là bắt buộc',
                'status.in' => 'Trạng thái không hợp lệ'
            ]);

            $category->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật danh mục thành công',
                'data' => $category->fresh()
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi cập nhật danh mục',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function toggleStatus($id): JsonResponse
    {
        try {
            $category = $this->category->find($id);
            
            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy danh mục'
                ], 404);
            }

            $newStatus = $category->status === '1' ? '2' : '1';
            $category->update(['status' => $newStatus]);

            $statusText = $newStatus === '1' ? 'hiển thị' : 'ẩn';

            return response()->json([
                'success' => true,
                'message' => "Đã chuyển danh mục sang trạng thái {$statusText}",
                'data' => $category->fresh()
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi thay đổi trạng thái',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function hide($id): JsonResponse
    {
        try {
            $category = $this->category->find($id);
            
            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy danh mục'
                ], 404);
            }

            $category->update(['status' => '2']);

            return response()->json([
                'success' => true,
                'message' => 'Đã ẩn danh mục thành công',
                'data' => $category->fresh()
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi ẩn danh mục',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show_category($id): JsonResponse
    {
        try {
            $category = $this->category->find($id);
            
            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy danh mục'
                ], 404);
            }

            $category->update(['status' => '1']);

            return response()->json([
                'success' => true,
                'message' => 'Đã hiện danh mục thành công',
                'data' => $category->fresh()
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi hiện danh mục',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id): JsonResponse
    {
        try {
            $category = $this->category->find($id);
            
            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy danh mục'
                ], 404);
            }

            $category->delete();

            return response()->json([
                'success' => true,
                'message' => 'Xóa danh mục thành công'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi xóa danh mục',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}