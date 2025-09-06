<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin\Brand;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminBrands extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 10);
            $search = $request->get('search');
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');

            $query = Brand::query();

            if ($search) {
                $query->search($search);
            }

            $query->orderBy($sortBy, $sortOrder);

            $brands = $query->paginate($perPage);

            $brands->getCollection()->transform(function ($brand) {
                $brand->brand_logo_url = $brand->brand_logo_url;
                return $brand;
            });

            return response()->json([
                'success' => true,
                'message' => 'Lấy danh sách brands thành công',
                'data' => $brands,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function show($id): JsonResponse
    {
        try {
            $brand = Brand::find($id);

            if (!$brand) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy brand',
                ], 404);
            }

            $brand->brand_logo_url = $brand->brand_logo_url;

            return response()->json([
                'success' => true,
                'message' => 'Lấy thông tin brand thành công',
                'data' => $brand,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'brand_name' => 'required|string|max:100|unique:brands,brand_name',
                'brand_logo' => 'nullable|image|mimes:jpeg,jpg,png,gif|max:2048',
            ], [
                'brand_name.required' => 'Tên brand không được để trống',
                'brand_name.unique' => 'Tên brand đã tồn tại',
                'brand_name.max' => 'Tên brand không được quá 100 ký tự',
                'brand_logo.image' => 'File phải là hình ảnh',
                'brand_logo.mimes' => 'Chỉ chấp nhận file jpeg, jpg, png, gif',
                'brand_logo.max' => 'Kích thước file không được quá 2MB',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $brandData = [
                'brand_name' => $request->brand_name,
                'brand_logo' => '',
            ];

            if ($request->hasFile('brand_logo')) {
                $logoFile = $request->file('brand_logo');
                $logoName = time() . '_' . Str::slug($request->brand_name) . '.' . $logoFile->getClientOriginalExtension();
                
                $logoPath = $logoFile->storeAs('brands', $logoName, 'public');
                $brandData['brand_logo'] = $logoName;
            }

            $brand = Brand::create($brandData);
            $brand->brand_logo_url = $brand->brand_logo_url;

            return response()->json([
                'success' => true,
                'message' => 'Tạo brand thành công',
                'data' => $brand,
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        try {
            $brand = Brand::find($id);

            if (!$brand) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy brand',
                ], 404);
            }

            $validator = Validator::make($request->all(), [
                'brand_name' => 'required|string|max:100|unique:brands,brand_name,' . $id,
                'brand_logo' => 'nullable|image|mimes:jpeg,jpg,png,gif|max:2048',
            ], [
                'brand_name.required' => 'Tên brand không được để trống',
                'brand_name.unique' => 'Tên brand đã tồn tại',
                'brand_name.max' => 'Tên brand không được quá 100 ký tự',
                'brand_logo.image' => 'File phải là hình ảnh',
                'brand_logo.mimes' => 'Chỉ chấp nhận file jpeg, jpg, png, gif',
                'brand_logo.max' => 'Kích thước file không được quá 2MB',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $brand->brand_name = $request->brand_name;

            if ($request->hasFile('brand_logo')) {
                if ($brand->brand_logo && Storage::disk('public')->exists('brands/' . $brand->brand_logo)) {
                    Storage::disk('public')->delete('brands/' . $brand->brand_logo);
                }

                $logoFile = $request->file('brand_logo');
                $logoName = time() . '_' . Str::slug($request->brand_name) . '.' . $logoFile->getClientOriginalExtension();
                
                $logoFile->storeAs('brands', $logoName, 'public');
                $brand->brand_logo = $logoName;
            }

            $brand->save();
            $brand->brand_logo_url = $brand->brand_logo_url;

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật brand thành công',
                'data' => $brand,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function destroy($id): JsonResponse
    {
        try {
            $brand = Brand::find($id);

            if (!$brand) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy brand',
                ], 404);
            }

            if ($brand->brand_logo && Storage::disk('public')->exists('brands/' . $brand->brand_logo)) {
                Storage::disk('public')->delete('brands/' . $brand->brand_logo);
            }

            $brand->delete();

            return response()->json([
                'success' => true,
                'message' => 'Xóa brand thành công',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getPublicBrands(Request $request): JsonResponse
    {
        try {
            $brands = Brand::select('id', 'brand_name', 'brand_logo')
                ->orderBy('brand_name')
                ->get();

            $brands->transform(function ($brand) {
                $brand->brand_logo_url = $brand->brand_logo_url;
                return $brand;
            });

            return response()->json([
                'success' => true,
                'message' => 'Lấy danh sách brands thành công',
                'data' => $brands,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function bulkDelete(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'ids' => 'required|array',
                'ids.*' => 'integer|exists:brands,id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $brands = Brand::whereIn('id', $request->ids)->get();

            foreach ($brands as $brand) {
                if ($brand->brand_logo && Storage::disk('public')->exists('brands/' . $brand->brand_logo)) {
                    Storage::disk('public')->delete('brands/' . $brand->brand_logo);
                }
            }

            Brand::whereIn('id', $request->ids)->delete();

            return response()->json([
                'success' => true,
                'message' => 'Xóa brands thành công',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage(),
            ], 500);
        }
    }
}