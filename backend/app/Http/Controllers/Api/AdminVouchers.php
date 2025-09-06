<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin\Voucher;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AdminVouchers extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Voucher::query();

            if ($request->has('status') && $request->status !== '') {
                $query->where('status', $request->status);
            }

            if ($request->has('discount_type') && $request->discount_type !== '') {
                $query->where('discount_type', $request->discount_type);
            }

            if ($request->has('search') && $request->search !== '') {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('voucher_name', 'LIKE', "%{$search}%")
                      ->orWhere('code', 'LIKE', "%{$search}%");
                });
            }

            if ($request->has('start_date') && $request->start_date !== '') {
                $query->where('start_date', '>=', $request->start_date);
            }
            
            if ($request->has('end_date') && $request->end_date !== '') {
                $query->where('end_date', '<=', $request->end_date);
            }

            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            $perPage = $request->get('per_page', 15);
            $vouchers = $query->paginate($perPage);

            $vouchers->getCollection()->transform(function ($voucher) {
                return [
                    'id' => $voucher->id,
                    'voucher_name' => $voucher->voucher_name,
                    'code' => $voucher->code,
                    'discount_type' => $voucher->discount_type,
                    'discount_type_text' => $voucher->discount_type_text,
                    'discount_value' => $voucher->discount_value,
                    'formatted_discount' => $voucher->formatted_discount,
                    'max_discount_amount' => $voucher->max_discount_amount,
                    'min_order_amount' => $voucher->min_order_amount,
                    'start_date' => $voucher->start_date ? $voucher->start_date->format('Y-m-d H:i:s') : null,
                    'end_date' => $voucher->end_date ? $voucher->end_date->format('Y-m-d H:i:s') : null,
                    'quantity' => $voucher->quantity,
                    'status' => $voucher->status,
                    'status_text' => $voucher->status_text,
                    'description' => $voucher->description,
                    'is_expired' => $voucher->is_expired,
                    'is_usable' => $voucher->is_usable,
                    'created_at' => $voucher->created_at ? $voucher->created_at->format('Y-m-d H:i:s') : null,
                    'updated_at' => $voucher->updated_at ? $voucher->updated_at->format('Y-m-d H:i:s') : null
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $vouchers,
                'message' => 'Danh sách voucher được tải thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tải danh sách voucher: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getStats(): JsonResponse
    {
        try {
            $totalVouchers = Voucher::count();
            $activeVouchers = Voucher::where('status', Voucher::STATUS_ACTIVE)->count();
            $hiddenVouchers = Voucher::where('status', Voucher::STATUS_HIDDEN)->count();
            $expiredVouchers = Voucher::where('end_date', '<', now())->count();
            $usableVouchers = Voucher::visible()->where('quantity', '>', 0)->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_vouchers' => $totalVouchers,
                    'active_vouchers' => $activeVouchers,
                    'hidden_vouchers' => $hiddenVouchers,
                    'expired_vouchers' => $expiredVouchers,
                    'usable_vouchers' => $usableVouchers
                ],
                'message' => 'Thống kê voucher được tải thành công'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tải thống kê: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id): JsonResponse
    {
        try {
            $voucher = Voucher::findOrFail($id);

            $data = [
                'id' => $voucher->id,
                'voucher_name' => $voucher->voucher_name,
                'code' => $voucher->code,
                'discount_type' => $voucher->discount_type,
                'discount_type_text' => $voucher->discount_type_text,
                'discount_value' => $voucher->discount_value,
                'formatted_discount' => $voucher->formatted_discount,
                'max_discount_amount' => $voucher->max_discount_amount,
                'min_order_amount' => $voucher->min_order_amount,
                'start_date' => $voucher->start_date ? $voucher->start_date->format('Y-m-d H:i:s') : null,
                'end_date' => $voucher->end_date ? $voucher->end_date->format('Y-m-d H:i:s') : null,
                'quantity' => $voucher->quantity,
                'status' => $voucher->status,
                'status_text' => $voucher->status_text,
                'description' => $voucher->description,
                'is_expired' => $voucher->is_expired,
                'is_usable' => $voucher->is_usable,
                'created_at' => $voucher->created_at ? $voucher->created_at->format('Y-m-d H:i:s') : null,
                'updated_at' => $voucher->updated_at ? $voucher->updated_at->format('Y-m-d H:i:s') : null
            ];

            return response()->json([
                'success' => true,
                'data' => $data,
                'message' => 'Chi tiết voucher được tải thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy voucher hoặc có lỗi xảy ra: ' . $e->getMessage()
            ], 404);
        }
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'voucher_name' => 'required|string|max:100',
            'code' => 'required|string|max:15|unique:vouchers,code',
            'discount_type' => 'required|in:1,2,3',
            'discount_value' => 'required|numeric|min:0',
            'max_discount_amount' => 'required|numeric|min:0',
            'min_order_amount' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'quantity' => 'required|numeric|min:1',
            'status' => 'sometimes|in:1,2',
            'description' => 'required|string'
        ], [
            'voucher_name.required' => 'Tên voucher là bắt buộc',
            'code.required' => 'Mã voucher là bắt buộc',
            'code.unique' => 'Mã voucher đã tồn tại',
            'discount_type.required' => 'Loại giảm giá là bắt buộc',
            'discount_type.in' => 'Loại giảm giá không hợp lệ',
            'discount_value.required' => 'Giá trị giảm giá là bắt buộc',
            'start_date.required' => 'Ngày bắt đầu là bắt buộc',
            'end_date.required' => 'Ngày kết thúc là bắt buộc',
            'end_date.after' => 'Ngày kết thúc phải sau ngày bắt đầu',
            'quantity.required' => 'Số lượng là bắt buộc',
            'description.required' => 'Mô tả là bắt buộc'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $data = $request->all();
            $data['code'] = strtoupper($data['code']);
            $data['status'] = $data['status'] ?? Voucher::STATUS_ACTIVE;

            $voucher = Voucher::create($data);

            return response()->json([
                'success' => true,
                'data' => $voucher,
                'message' => 'Voucher đã được tạo thành công'
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tạo voucher: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        try {
            $voucher = Voucher::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'voucher_name' => 'sometimes|required|string|max:100',
                'code' => 'sometimes|required|string|max:15|unique:vouchers,code,' . $id,
                'discount_type' => 'sometimes|required|in:1,2,3',
                'discount_value' => 'sometimes|required|numeric|min:0',
                'max_discount_amount' => 'sometimes|required|numeric|min:0',
                'min_order_amount' => 'sometimes|required|numeric|min:0',
                'start_date' => 'sometimes|required|date',
                'end_date' => 'sometimes|required|date|after:start_date',
                'quantity' => 'sometimes|required|numeric|min:0',
                'status' => 'sometimes|in:1,2',
                'description' => 'sometimes|required|string'
            ], [
                'code.unique' => 'Mã voucher đã tồn tại',
                'end_date.after' => 'Ngày kết thúc phải sau ngày bắt đầu'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => $validator->errors()
                ], 422);
            }

            $data = $request->all();
            if (isset($data['code'])) {
                $data['code'] = strtoupper($data['code']);
            }

            $voucher->update($data);

            return response()->json([
                'success' => true,
                'data' => $voucher->fresh(),
                'message' => 'Voucher đã được cập nhật thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy voucher hoặc có lỗi xảy ra: ' . $e->getMessage()
            ], 404);
        }
    }

    public function toggleStatus($id): JsonResponse
    {
        try {
            $voucher = Voucher::findOrFail($id);
            
            $newStatus = $voucher->status === Voucher::STATUS_ACTIVE ? 
                        Voucher::STATUS_HIDDEN : Voucher::STATUS_ACTIVE;
            
            $voucher->update(['status' => $newStatus]);

            return response()->json([
                'success' => true,
                'data' => $voucher->fresh(),
                'message' => 'Trạng thái voucher đã được thay đổi thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy voucher hoặc có lỗi xảy ra: ' . $e->getMessage()
            ], 404);
        }
    }

    public function hide($id): JsonResponse
    {
        try {
            $voucher = Voucher::findOrFail($id);
            $voucher->update(['status' => Voucher::STATUS_HIDDEN]);

            return response()->json([
                'success' => true,
                'data' => $voucher->fresh(),
                'message' => 'Voucher đã được ẩn thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy voucher hoặc có lỗi xảy ra: ' . $e->getMessage()
            ], 404);
        }
    }

    public function showVoucher($id): JsonResponse
    {
        try {
            $voucher = Voucher::findOrFail($id);
            $voucher->update(['status' => Voucher::STATUS_ACTIVE]);

            return response()->json([
                'success' => true,
                'data' => $voucher->fresh(),
                'message' => 'Voucher đã được hiển thị thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy voucher hoặc có lỗi xảy ra: ' . $e->getMessage()
            ], 404);
        }
    }

    public function bulkUpdateStatus(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:vouchers,id',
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
            $updatedCount = Voucher::whereIn('id', $request->ids)
                                  ->update(['status' => $request->status]);

            return response()->json([
                'success' => true,
                'message' => "Đã cập nhật trạng thái cho {$updatedCount} voucher thành công"
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi cập nhật: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id): JsonResponse
    {
        try {
            $voucher = Voucher::findOrFail($id);
            $voucher->delete();

            return response()->json([
                'success' => true,
                'message' => 'Voucher đã được xóa thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy voucher hoặc có lỗi xảy ra: ' . $e->getMessage()
            ], 404);
        }
    }

    public function generateCode(): JsonResponse
    {
        try {
            do {
                $code = 'VC' . strtoupper(Str::random(8));
            } while (Voucher::where('code', $code)->exists());

            return response()->json([
                'success' => true,
                'data' => ['code' => $code],
                'message' => 'Mã voucher đã được tạo thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tạo mã voucher: ' . $e->getMessage()
            ], 500);
        }
    }
}