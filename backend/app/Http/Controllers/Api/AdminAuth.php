<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AdminAuth extends Controller
{
    public function login(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'password' => 'required|string|min:6',
            ]);

            $user = User::where('email', $request->email)->first();

            if (!$user || !Hash::check($request->password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email hoặc mật khẩu không chính xác'
                ], 401);
            }

            // Kiểm tra tài khoản có bị khóa không
            if ($user->isLocked()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.'
                ], 403);
            }

            $token = $user->createToken('api-token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Đăng nhập thành công',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name_user, // Sử dụng name_user từ database
                        'email' => $user->email,
                        'role' => (int) $user->roles, // Convert roles ('1'/'2') thành role (1/2)
                        'is_locked' => $user->is_locked // Trả về trạng thái khóa
                    ],
                    'token' => $token,
                    'token_type' => 'Bearer'
                ]
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi đăng nhập',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function logout(Request $request): JsonResponse
    {
        try {
            $request->user()->currentAccessToken()->delete();

            return response()->json([
                'success' => true,
                'message' => 'Đăng xuất thành công'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi đăng xuất'
            ], 500);
        }
    }

    public function me(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            $userData = [
                'id' => $user->id,
                'name' => $user->name_user, // Sử dụng name_user từ database
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => (int) $user->roles, // Convert roles thành role
                'is_locked' => $user->is_locked, // Trả về trạng thái khóa thực tế
                'images_user' => $user->images_user,
                'email_verified_at' => $user->email_verified_at,
                'created_at' => $user->created_at->format('Y-m-d H:i:s'),
                'updated_at' => $user->updated_at->format('Y-m-d H:i:s')
            ];

            // Thêm avatar URL nếu có
            if ($user->images_user) {
                $userData['avatar_url'] = Storage::url('users/' . $user->images_user);
            } else {
                $userData['avatar_url'] = null;
            }

            return response()->json([
                'success' => true,
                'message' => 'Thông tin người dùng được tải thành công',
                'data' => $userData
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi lấy thông tin người dùng: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Register new admin account
     * Chỉ dành cho việc tạo tài khoản admin đầu tiên hoặc trong môi trường development
     */
    public function registerAdmin(Request $request): JsonResponse
    {
        try {
            // Kiểm tra xem có admin nào tồn tại chưa - SỬA: dùng 'roles' thay vì 'role'
            $existingAdmins = User::where('roles', '2')->count();
            
            // Uncomment dòng dưới nếu muốn chỉ cho phép tạo admin đầu tiên
            // if ($existingAdmins > 0 && !app()->environment('local')) {
            //     return response()->json([
            //         'success' => false,
            //         'message' => 'Không thể tạo thêm tài khoản admin'
            //     ], 403);
            // }

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|min:2|max:100',
                'email' => 'required|string|email|max:255|unique:users,email',
                'phone' => 'nullable|string|max:15|unique:users,phone',
                'password' => 'required|string|min:6|confirmed',
                'admin_secret_key' => 'required|string' // Key bảo mật để tạo admin
            ], [
                'name.required' => 'Tên là bắt buộc',
                'name.min' => 'Tên phải có ít nhất 2 ký tự',
                'email.required' => 'Email là bắt buộc',
                'email.email' => 'Email không đúng định dạng',
                'email.unique' => 'Email đã được sử dụng',
                'phone.unique' => 'Số điện thoại đã được sử dụng',
                'password.required' => 'Mật khẩu là bắt buộc',
                'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự',
                'password.confirmed' => 'Xác nhận mật khẩu không khớp',
                'admin_secret_key.required' => 'Mã bí mật admin là bắt buộc'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Kiểm tra mã bí mật admin (thay đổi theo ý bạn)
            $adminSecretKey = config('app.admin_secret_key', 'ADMIN_CREATE_SECRET_2024');
            if ($request->admin_secret_key !== $adminSecretKey) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mã bí mật admin không đúng'
                ], 403);
            }

            // Tạo tài khoản admin - SỬA: dùng name_user và roles thay vì name và role
            $admin = User::create([
                'name_user' => $request->name,      // Lưu vào name_user
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'roles' => '2',                     // Lưu vào roles với giá trị '2' (string)
                'is_locked' => null,                // Mặc định chưa set trạng thái khóa
                'email_verified_at' => now()       // Tự động verify email cho admin
            ]);

            // Tạo token
            $token = $admin->createToken('admin-token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Tài khoản admin đã được tạo thành công',
                'data' => [
                    'user' => [
                        'id' => $admin->id,
                        'name' => $admin->name_user,         // Trả về name_user
                        'email' => $admin->email,
                        'phone' => $admin->phone,
                        'role' => (int) $admin->roles,       // Convert '2' thành 2
                        'is_locked' => $admin->is_locked,    // Trả về trạng thái khóa
                        'created_at' => $admin->created_at->format('Y-m-d H:i:s')
                    ],
                    'token' => $token,
                    'token_type' => 'Bearer'
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tạo tài khoản admin: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle lock/unlock user account
     */
    public function toggleLockUser(Request $request, $userId): JsonResponse
    {
        try {
            // Kiểm tra quyền admin
            $currentUser = $request->user();
            if (!$currentUser->isAdmin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không có quyền thực hiện thao tác này'
                ], 403);
            }

            $user = User::find($userId);
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy người dùng'
                ], 404);
            }

            // Không cho phép khóa chính mình
            if ($user->id === $currentUser->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể khóa tài khoản của chính mình'
                ], 400);
            }

            // Không cho phép khóa admin khác (trừ khi là super admin)
            if ($user->isAdmin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể khóa tài khoản admin'
                ], 400);
            }

            // Toggle trạng thái khóa
            $success = $user->toggleLock();

            if ($success) {
                $action = $user->isLocked() ? 'khóa' : 'mở khóa';
                
                return response()->json([
                    'success' => true,
                    'message' => "Đã {$action} tài khoản thành công",
                    'data' => [
                        'id' => $user->id,
                        'name' => $user->name_user,
                        'email' => $user->email,
                        'is_locked' => $user->is_locked,
                        'status' => $user->status_text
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

    /**
     * Bulk update user status (lock/unlock multiple users)
     */
    public function bulkUpdateUserStatus(Request $request): JsonResponse
    {
        try {
            // Kiểm tra quyền admin
            $currentUser = $request->user();
            if (!$currentUser->isAdmin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không có quyền thực hiện thao tác này'
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'user_ids' => 'required|array|min:1',
                'user_ids.*' => 'required|integer|exists:users,id',
                'action' => 'required|in:lock,unlock'
            ], [
                'user_ids.required' => 'Vui lòng chọn ít nhất một người dùng',
                'user_ids.array' => 'Danh sách ID không hợp lệ',
                'user_ids.*.exists' => 'Một hoặc nhiều người dùng không tồn tại',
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

            $userIds = $request->user_ids;
            $action = $request->action;

            // Loại bỏ ID của user hiện tại khỏi danh sách
            $userIds = array_filter($userIds, function($id) use ($currentUser) {
                return $id != $currentUser->id;
            });

            if (empty($userIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể thực hiện thao tác trên tài khoản của chính mình'
                ], 400);
            }

            // Lấy danh sách users, loại bỏ admin
            $users = User::whereIn('id', $userIds)
                        ->where('roles', '1') // Chỉ customer
                        ->get();

            if ($users->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy người dùng hợp lệ để thực hiện thao tác'
                ], 404);
            }

            $successCount = 0;
            $lockValue = $action === 'lock' ? '1' : '0';

            foreach ($users as $user) {
                $user->is_locked = $lockValue;
                if ($user->save()) {
                    $successCount++;
                }
            }

            $actionText = $action === 'lock' ? 'khóa' : 'mở khóa';

            return response()->json([
                'success' => true,
                'message' => "Đã {$actionText} {$successCount} tài khoản thành công",
                'data' => [
                    'affected_count' => $successCount,
                    'total_requested' => count($userIds),
                    'action' => $action
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get customer statistics
     */
    public function getCustomerStats(Request $request): JsonResponse
    {
        try {
            // Kiểm tra quyền admin
            $currentUser = $request->user();
            if (!$currentUser->isAdmin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không có quyền thực hiện thao tác này'
                ], 403);
            }

            $stats = User::getStats();

            return response()->json([
                'success' => true,
                'message' => 'Thống kê khách hàng',
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi lấy thống kê: ' . $e->getMessage()
            ], 500);
        }
    }
}