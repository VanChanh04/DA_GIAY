<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    // LOẠI BỎ constructor middleware để tránh lỗi
    // Thay vào đó sử dụng middleware trong routes

    /**
     * Kiểm tra quyền admin cho từng method
     */
    private function checkAdminPermission(Request $request)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Chưa đăng nhập'
            ], 401);
        }
        
        if ($user->roles !== '2') {
            return response()->json([
                'success' => false,
                'message' => 'Không có quyền truy cập'
            ], 403);
        }
        
        return null; // OK
    }

    public function getCustomers(Request $request): JsonResponse
    {
        // Kiểm tra quyền
        $permissionCheck = $this->checkAdminPermission($request);
        if ($permissionCheck) return $permissionCheck;

        try {
            $perPage = $request->get('per_page', 15);
            $search = $request->get('search');
            $status = $request->get('status');
            
            // Sử dụng 'roles' thay vì 'role' và thêm is_locked vào select
            $query = User::where('roles', '1')
                        ->select('id', 'name_user', 'email', 'phone', 'images_user', 'roles', 'is_locked', 'created_at', 'updated_at');
            
            if ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('name_user', 'LIKE', "%{$search}%")
                      ->orWhere('email', 'LIKE', "%{$search}%")
                      ->orWhere('phone', 'LIKE', "%{$search}%");
                });
            }
            
            // Filter theo status với cột is_locked
            if ($status) {
                switch ($status) {
                    case 'unlocked':
                        $query->where(function($q) {
                            $q->whereNull('is_locked')
                              ->orWhere('is_locked', '0');
                        });
                        break;
                    case 'locked':
                        $query->where('is_locked', '1');
                        break;
                }
            }
            
            $customers = $query->orderBy('created_at', 'desc')->paginate($perPage);
            
            $customers->getCollection()->transform(function ($customer) {
                // Xử lý is_locked: NULL hoặc '0' = false, '1' = true
                $isLocked = ($customer->is_locked === '1');
                
                $customerData = [
                    'id' => $customer->id,
                    'name' => $customer->name_user, // Map name_user -> name cho API
                    'name_user' => $customer->name_user,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                    'images_user' => $customer->images_user,
                    'role' => (int) $customer->roles, // Convert enum to int
                    'roles' => $customer->roles,
                    'is_locked' => $isLocked, // Boolean cho frontend
                    'status' => $isLocked ? 'locked' : 'unlocked',
                    'status_text' => $isLocked ? 'Đã khóa' : 'Hoạt động',
                    'created_at' => $customer->created_at,
                    'updated_at' => $customer->updated_at
                ];

                if ($customer->images_user) {
                    $customerData['avatar_url'] = Storage::url('users/' . $customer->images_user);
                } else {
                    $customerData['avatar_url'] = null;
                }
                
                return $customerData;
            });
            
            return response()->json([
                'success' => true,
                'message' => 'Lấy danh sách khách hàng thành công',
                'data' => $customers
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi lấy danh sách khách hàng',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    public function getCustomer(Request $request, $id): JsonResponse
    {
        // Kiểm tra quyền
        $permissionCheck = $this->checkAdminPermission($request);
        if ($permissionCheck) return $permissionCheck;

        try {
            $customer = User::where('roles', '1')
                           ->where('id', $id)
                           ->select('id', 'name_user', 'email', 'phone', 'address', 'images_user', 'roles', 'is_locked', 'email_verified_at', 'created_at', 'updated_at')
                           ->first();
            
            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy khách hàng'
                ], 404);
            }
            
            // Xử lý is_locked: NULL hoặc '0' = false, '1' = true
            $isLocked = ($customer->is_locked === '1');
            
            $customerData = [
                'id' => $customer->id,
                'name' => $customer->name_user,
                'name_user' => $customer->name_user,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'address' => $customer->address,
                'images_user' => $customer->images_user,
                'role' => (int) $customer->roles,
                'roles' => $customer->roles,
                'is_locked' => $isLocked,
                'status' => $isLocked ? 'locked' : 'unlocked',
                'status_text' => $isLocked ? 'Đã khóa' : 'Hoạt động',
                'email_verified_at' => $customer->email_verified_at?->format('Y-m-d H:i:s'),
                'created_at' => $customer->created_at->format('Y-m-d H:i:s'),
                'updated_at' => $customer->updated_at->format('Y-m-d H:i:s')
            ];

            if ($customer->images_user) {
                $customerData['avatar_url'] = Storage::url('users/' . $customer->images_user);
            } else {
                $customerData['avatar_url'] = null;
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Lấy thông tin khách hàng thành công',
                'data' => $customerData
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi lấy thông tin khách hàng',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    public function getCustomerAvatar(Request $request, $id): JsonResponse
    {
        // Kiểm tra quyền
        $permissionCheck = $this->checkAdminPermission($request);
        if ($permissionCheck) return $permissionCheck;

        try {
            $customer = User::where('roles', '1')
                           ->where('id', $id)
                           ->select('id', 'name_user', 'images_user')
                           ->first();
            
            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy khách hàng'
                ], 404);
            }
            
            if (!$customer->images_user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Khách hàng chưa có avatar'
                ], 404);
            }
            
            $avatarUrl = Storage::url('users/' . $customer->images_user);
            $avatarExists = Storage::exists('public/users/' . $customer->images_user);
            
            return response()->json([
                'success' => true,
                'message' => 'Lấy avatar thành công',
                'data' => [
                    'id' => $customer->id,
                    'name' => $customer->name_user,
                    'avatar_filename' => $customer->images_user,
                    'avatar_url' => $avatarUrl,
                    'avatar_exists' => $avatarExists
                ]
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi lấy avatar',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    public function toggleCustomerLock(Request $request, $id): JsonResponse
    {
        // Kiểm tra quyền
        $permissionCheck = $this->checkAdminPermission($request);
        if ($permissionCheck) return $permissionCheck;

        try {
            $customer = User::where('roles', '1')->find($id);

            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy khách hàng'
                ], 404);
            }

            // Không cho phép khóa chính mình
            $currentUser = $request->user();
            if ($customer->id === $currentUser->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể khóa tài khoản của chính mình'
                ], 400);
            }

            // Toggle trạng thái khóa
            $currentIsLocked = ($customer->is_locked === '1');
            $newLockStatus = $currentIsLocked ? '0' : '1';
            
            $customer->is_locked = $newLockStatus;
            $success = $customer->save();

            if ($success) {
                $action = ($newLockStatus === '1') ? 'khóa' : 'mở khóa';
                $isLocked = ($newLockStatus === '1');
                
                return response()->json([
                    'success' => true,
                    'message' => "Đã {$action} tài khoản khách hàng thành công",
                    'data' => [
                        'id' => $customer->id,
                        'name' => $customer->name_user,
                        'email' => $customer->email,
                        'is_locked' => $isLocked,
                        'status' => $isLocked ? 'locked' : 'unlocked',
                        'status_text' => $isLocked ? 'Đã khóa' : 'Hoạt động'
                    ]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể thay đổi trạng thái tài khoản'
                ], 500);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function bulkUpdateStatus(Request $request): JsonResponse
    {
        // Kiểm tra quyền
        $permissionCheck = $this->checkAdminPermission($request);
        if ($permissionCheck) return $permissionCheck;

        try {
            $validator = Validator::make($request->all(), [
                'customer_ids' => 'required|array|min:1',
                'customer_ids.*' => 'required|integer|exists:users,id',
                'action' => 'required|in:lock,unlock'
            ], [
                'customer_ids.required' => 'Vui lòng chọn ít nhất một khách hàng',
                'customer_ids.array' => 'Danh sách ID không hợp lệ',
                'customer_ids.*.exists' => 'Một hoặc nhiều khách hàng không tồn tại',
                'action.required' => 'Vui lòng chọn hành động',
                'action.in' => 'Hành động không hợp lệ'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => $validator->errors()
                ], 422);
            }

            $customerIds = $request->customer_ids;
            $action = $request->action;
            $currentUser = $request->user();

            // Loại bỏ ID của user hiện tại khỏi danh sách
            $customerIds = array_filter($customerIds, function($id) use ($currentUser) {
                return $id != $currentUser->id;
            });

            if (empty($customerIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể thực hiện thao tác trên tài khoản của chính mình'
                ], 400);
            }

            // Lấy danh sách customers (chỉ role = '1')
            $customers = User::where('roles', '1')
                            ->whereIn('id', $customerIds)
                            ->get();

            if ($customers->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy khách hàng hợp lệ để thực hiện thao tác'
                ], 404);
            }

            $successCount = 0;
            $lockValue = $action === 'lock' ? '1' : '0';

            foreach ($customers as $customer) {
                $customer->is_locked = $lockValue;
                if ($customer->save()) {
                    $successCount++;
                }
            }

            $actionText = $action === 'lock' ? 'khóa' : 'mở khóa';

            return response()->json([
                'success' => true,
                'message' => "Đã {$actionText} {$successCount} khách hàng thành công",
                'data' => [
                    'affected_count' => $successCount,
                    'total_requested' => count($customerIds),
                    'action' => $action,
                    'action_text' => $actionText
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function getCustomerStats(Request $request): JsonResponse
    {
        // Kiểm tra quyền
        $permissionCheck = $this->checkAdminPermission($request);
        if ($permissionCheck) return $permissionCheck;

        try {
            $stats = User::getStats();
            
            return response()->json([
                'success' => true,
                'message' => 'Lấy thống kê khách hàng thành công',
                'data' => $stats
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi lấy thống kê khách hàng',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get dashboard stats (optional - if you have this route)
     */
    public function getDashboardStats(Request $request): JsonResponse
    {
        // Kiểm tra quyền
        $permissionCheck = $this->checkAdminPermission($request);
        if ($permissionCheck) return $permissionCheck;

        try {
            // Tổng số khách hàng
            $totalCustomers = User::where('roles', '1')->count();
            
            // Khách hàng mới trong 30 ngày
            $newCustomers = User::where('roles', '1')
                              ->where('created_at', '>=', now()->subDays(30))
                              ->count();
            
            // Khách hàng bị khóa
            $lockedCustomers = User::where('roles', '1')
                                 ->where('is_locked', '1')
                                 ->count();
            
            // Khách hàng hoạt động
            $activeCustomers = User::where('roles', '1')
                                 ->where(function($q) {
                                     $q->whereNull('is_locked')
                                       ->orWhere('is_locked', '0');
                                 })
                                 ->count();

            $stats = [
                'customers' => [
                    'total' => $totalCustomers,
                    'new_this_month' => $newCustomers,
                    'active' => $activeCustomers,
                    'locked' => $lockedCustomers
                ],
                'overview' => [
                    'total_users' => $totalCustomers,
                    'growth_rate' => $totalCustomers > 0 ? round(($newCustomers / $totalCustomers) * 100, 2) : 0,
                    'lock_rate' => $totalCustomers > 0 ? round(($lockedCustomers / $totalCustomers) * 100, 2) : 0
                ]
            ];
            
            return response()->json([
                'success' => true,
                'message' => 'Dashboard statistics',
                'data' => $stats
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi lấy thống kê dashboard',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}