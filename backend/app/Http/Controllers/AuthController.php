<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name_user' => 'required|string|max:255',
            'email'     => 'required|email|unique:users,email',
            'password'  => 'required|string|min:6|confirmed',
        ], [
            'name_user.required' => 'Vui lòng nhập tên.',
            'email.required'     => 'Vui lòng nhập email.',
            'email.email'        => 'Email không đúng định dạng.',
            'email.unique'       => 'Email đã tồn tại. Vui lòng dùng email khác.',
            'password.required'  => 'Vui lòng nhập mật khẩu.',
            'password.min'       => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Đăng ký thất bại',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user = User::create([
            'name_user' => $request->name_user,
            'email'     => $request->email,
            'password'  => Hash::make($request->password),
            'roles'     => '1',
            'is_locked' => null,
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'status'  => true,
            'message' => 'Đăng ký thành công',
            'user'    => [
                'id' => $user->id,
                'name' => $user->name_user,
                'email' => $user->email,
                'role' => (int) $user->roles,
                'is_locked' => $user->isLocked(),
                'created_at' => $user->created_at->format('Y-m-d H:i:s')
            ],
            'token' => $token,
            'token_type' => 'Bearer'
        ], 201);
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|string|min:6',
        ], [
            'email.required'    => 'Vui lòng nhập email.',
            'email.email'       => 'Email không đúng định dạng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min'      => 'Mật khẩu phải có ít nhất 6 ký tự.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Email hoặc mật khẩu không đúng.'
            ], 401);
        }

        if ($user->isLocked()) {
            return response()->json([
                'status' => false,
                'message' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.'
            ], 403);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Đăng nhập thành công!',
            'user' => [
                'id' => $user->id,
                'name' => $user->name_user,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
                'role' => (int) $user->roles,
                'is_locked' => $user->isLocked(),
                'status' => $user->status,
                'status_text' => $user->status_text
            ],
            'token' => $token,
            'token_type' => 'Bearer'
        ]);
    }

    public function autoResetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Email không tồn tại trong hệ thống'
            ], 404);
        }

        if ($user->isLocked()) {
            return response()->json([
                'status' => false,
                'message' => 'Tài khoản đã bị khóa. Không thể reset mật khẩu.'
            ], 403);
        }

        $newPassword = Str::random(8);

        $user->password = Hash::make($newPassword);
        $user->save();

        try {
            Mail::raw("Mật khẩu mới của bạn là: {$newPassword}\n\nVui lòng đăng nhập và đổi mật khẩu ngay lập tức.", function ($message) use ($user) {
                $message->to($user->email);
                $message->subject('Mật khẩu mới - ' . config('app.name'));
            });

            return response()->json([
                'status' => true,
                'message' => 'Mật khẩu mới đã được gửi về email của bạn'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Có lỗi xảy ra khi gửi email. Vui lòng thử lại sau.'
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        try {
            $request->user()->currentAccessToken()->delete();

            return response()->json([
                'status' => true,
                'message' => 'Đăng xuất thành công'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Có lỗi xảy ra khi đăng xuất'
            ], 500);
        }
    }

    public function me(Request $request)
    {
        try {
            $user = $request->user();

            return response()->json([
                'status' => true,
                'message' => 'Thông tin người dùng',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name_user,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'address' => $user->address,
                    'role' => (int) $user->roles,
                    'is_locked' => $user->isLocked(),
                    'status' => $user->status,
                    'status_text' => $user->status_text,
                    'images_user' => $user->images_user,
                    'email_verified_at' => $user->email_verified_at?->format('Y-m-d H:i:s'),
                    'created_at' => $user->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $user->updated_at->format('Y-m-d H:i:s')
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Có lỗi xảy ra khi lấy thông tin người dùng'
            ], 500);
        }
    }
}