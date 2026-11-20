<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (!Auth::check()) {
            return redirect('/dang-nhap');
        }

        if (!Auth::user()->hasPermission($permission)) {
            abort(403, 'Vai trò của bạn chưa được cấp quyền sử dụng chức năng này.');
        }

        return $next($request);
    }
}