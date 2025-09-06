<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Models\User;

class PersonalController extends Controller
{
    private function checkUserPermission(Request $request)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Chưa đăng nhập'
            ], 401);
        }
        
        if ($user->isLocked()) {
            return response()->json([
                'status' => false,
                'message' => 'Tài khoản đã bị khóa. Không thể thực hiện thao tác này.'
            ], 403);
        }
        
        return null;
    }

    public function getPersonal($id)
    {
        try {
            $dataPersonal = User::select('id', 'name_user', 'email', 'phone', 'address', 'images_user', 'roles', 'is_locked', 'created_at', 'updated_at')
                                ->where('id', $id)
                                ->first();

            if (!$dataPersonal) {
                return response()->json([
                    'status' => false,
                    'message' => 'Không tìm thấy thông tin người dùng',
                    'Personal' => null,
                    'errors' => 'Không tìm thấy thông tin'
                ], 404);
            }

            if ($dataPersonal->isLocked()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Tài khoản đã bị khóa',
                    'Personal' => null,
                    'errors' => 'Tài khoản đã bị khóa'
                ], 403);
            }

            $personalData = [
                'id' => $dataPersonal->id,
                'name_user' => $dataPersonal->name_user,
                'name' => $dataPersonal->name_user,
                'email' => $dataPersonal->email,
                'phone' => $dataPersonal->phone,
                'address' => $dataPersonal->address,
                'images_user' => $dataPersonal->images_user,
                'role' => (int) $dataPersonal->roles,
                'is_locked' => $dataPersonal->isLocked(),
                'status' => $dataPersonal->status,
                'status_text' => $dataPersonal->status_text,
                'created_at' => $dataPersonal->created_at->format('Y-m-d H:i:s'),
                'updated_at' => $dataPersonal->updated_at->format('Y-m-d H:i:s')
            ];

            return response()->json([
                'status' => true,
                'message' => 'Lấy thông tin cá nhân thành công',
                'Personal' => $personalData,
                'errors' => null
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Có lỗi xảy ra khi lấy thông tin',
                'Personal' => null,
                'errors' => $e->getMessage()
            ], 500);
        }
    }

    public function updatePersonal(Request $request)
    {
        if ($request->user()) {
            $permissionCheck = $this->checkUserPermission($request);
            if ($permissionCheck) return $permissionCheck;
        }

        try {
            $validated = $request->validate(
                [
                    "id" => "required|integer|exists:users,id",
                    "name" => "required|string|max:255",
                    "phone" => ["required", "regex:/^0[0-9]{9}$/"],
                    "address" => "required|string|max:255"
                ],
                [
                    "id.required" => "ID người dùng là bắt buộc",
                    "id.exists" => "Người dùng không tồn tại",
                    "name.required" => "Không thể để trống họ và tên",
                    "phone.required" => "Không thể để trống số điện thoại",
                    "phone.regex" => "Số điện thoại phải bắt đầu từ số 0 và gồm 10 số.",
                    "address.required" => "Không thể để trống địa chỉ",
                ]
            );

            $user = User::find($validated['id']);
            
            if (!$user) {
                return response()->json([
                    'status' => false,
                    'message' => 'Không tìm thấy người dùng',
                ], 404);
            }

            if ($user->isLocked()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Tài khoản đã bị khóa. Không thể cập nhật thông tin.',
                ], 403);
            }

            $currentUser = $request->user();
            if ($currentUser && $currentUser->id !== $user->id && !$currentUser->isAdmin()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Không có quyền chỉnh sửa thông tin này',
                ], 403);
            }

            $user->name_user = $validated['name'];
            $user->phone = $validated['phone'];
            $user->address = $validated['address'];
            $user->save();

            return response()->json([
                'status' => true,
                'success' => true,
                'message' => 'Cập nhật thông tin thành công',
                'data' => [
                    'id' => $user->id,
                    'name_user' => $user->name_user,
                    'name' => $user->name_user,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'address' => $user->address,
                    'role' => (int) $user->roles,
                    'is_locked' => $user->isLocked(),
                    'updated_at' => $user->updated_at->format('Y-m-d H:i:s')
                ]
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Có lỗi xảy ra khi cập nhật thông tin',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function changePassword(Request $request)
    {
        if ($request->user()) {
            $permissionCheck = $this->checkUserPermission($request);
            if ($permissionCheck) return $permissionCheck;
        }

        try {
            $validated = $request->validate([
                'id' => 'required|integer|exists:users,id',
                'currentPassword' => 'required|string|max:255',
                'newPassword' => 'required|string|confirmed|min:6|max:255',
            ], [
                'id.required' => 'ID người dùng là bắt buộc',
                'id.exists' => 'Người dùng không tồn tại',
                'currentPassword.required' => 'Không để trống mật khẩu hiện tại',
                'newPassword.required' => 'Không để trống mật khẩu mới',
                'newPassword.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự',
                'newPassword.confirmed' => 'Mật khẩu xác nhận không trùng khớp'
            ]);

            $user = User::find($validated['id']);
            
            if (!$user) {
                return response()->json([
                    'status' => false,
                    'message' => 'Không tìm thấy người dùng',
                ], 404);
            }

            if ($user->isLocked()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Tài khoản đã bị khóa. Không thể đổi mật khẩu.',
                ], 403);
            }

            $currentUser = $request->user();
            if ($currentUser && $currentUser->id !== $user->id) {
                return response()->json([
                    'status' => false,
                    'message' => 'Không có quyền đổi mật khẩu này',
                ], 403);
            }

            if (!Hash::check($validated['currentPassword'], $user->password)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Mật khẩu hiện tại không đúng'
                ], 400);
            }

            if (Hash::check($validated['newPassword'], $user->password)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Mật khẩu mới phải khác mật khẩu hiện tại'
                ], 400);
            }

            $user->password = Hash::make($validated['newPassword']);
            $user->save();

            if (method_exists($user, 'tokens')) {
                $user->tokens()->delete();
            }

            return response()->json([
                'status' => true,
                'success' => true,
                'message' => 'Đổi mật khẩu thành công. Vui lòng đăng nhập lại.',
                'force_logout' => true
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Có lỗi xảy ra khi đổi mật khẩu',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getCurrentUser(Request $request)
    {
        $permissionCheck = $this->checkUserPermission($request);
        if ($permissionCheck) return $permissionCheck;

        try {
            $user = $request->user();

            return response()->json([
                'status' => true,
                'message' => 'Thông tin người dùng hiện tại',
                'Personal' => [
                    'id' => $user->id,
                    'name_user' => $user->name_user,
                    'name' => $user->name_user,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'address' => $user->address,
                    'images_user' => $user->images_user,
                    'role' => (int) $user->roles,
                    'is_locked' => $user->isLocked(),
                    'status' => $user->status,
                    'status_text' => $user->status_text,
                    'created_at' => $user->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $user->updated_at->format('Y-m-d H:i:s')
                ],
                'errors' => null
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Có lỗi xảy ra khi lấy thông tin',
                'Personal' => null,
                'errors' => $e->getMessage()
            ], 500);
        }
    }
}