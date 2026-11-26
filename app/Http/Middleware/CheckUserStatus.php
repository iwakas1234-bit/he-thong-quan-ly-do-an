<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckUserStatus
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            // 1. Chặn tài khoản bị khóa
            if ($user->status === 'blocked') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect('/dang-nhap')->with('error', 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ Quản trị viên.');
            }

            // 2. Chặn tài khoản Admin nếu đăng nhập từ trang thường hoặc Google mà chưa qua cổng PIN
            if ($user->role === 'admin' && !session('admin_pin_verified')) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('admin.login')->with('error', 'Tài khoản Quản trị viên không được đăng nhập ở trang thường. Vui lòng xác thực mã PIN 6 số tại đây!');
            }
            // Thêm đoạn kiểm tra số 3 này vào ngay dưới đoạn kiểm tra số 2 trong CheckUserStatus.php:
if (!$user->is_head_admin) {
    $activeRoleExists = \App\Models\Role::where('slug', $user->role)
        ->where('is_active', true)
        ->exists();

    if (!$activeRoleExists) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/dang-nhap')->with('error', 'Vai trò của tài khoản này hiện đang bị vô hiệu hóa. Vui lòng liên hệ Head Admin.');
    }
}
        }

        return $next($request);
    }
}