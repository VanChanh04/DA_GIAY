<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (!$request->user()) {
            return response()->json([
                'success' => false,
                'message' => 'Chưa đăng nhập'
            ], 401);
        }

        $user = $request->user();

        // Kiểm tra role dựa trên cột 'roles' trong database (string '1' hoặc '2')
        $requiredRole = match($role) {
            'admin' => '2',      // Admin có roles = '2'
            'customer' => '1',   // Customer có roles = '1'
            default => '1'
        };

        // So sánh với cột 'roles' (string) thay vì 'role' (integer)
        if ($user->roles != $requiredRole) {
            return response()->json([
                'success' => false,
                'message' => 'Không có quyền truy cập'
            ], 403);
        }

        return $next($request);
    }
}