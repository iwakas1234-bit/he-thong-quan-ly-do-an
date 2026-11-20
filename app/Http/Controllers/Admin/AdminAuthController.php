<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect('/dashboard');
        }

        $pendingUser = null;
        if (session()->has('admin_pending_user_id')) {
            $pendingUser = User::find(session('admin_pending_user_id'));
            if (!$pendingUser || $pendingUser->role !== 'admin' || $pendingUser->status !== 'active') {
                session()->forget(['admin_pending_user_id', 'admin_pin_attempts']);
                $pendingUser = null;
            }
        }

        return view('admin.login', compact('pendingUser'));
    }

    // Bước 1: Kiểm tra Email & Mật khẩu Admin
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ], [
            'email.required' => 'Vui lòng nhập email quản trị viên.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $user = User::where('email', trim($credentials['email']))->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()->withInput($request->only('email'))->with('error', 'Email hoặc mật khẩu quản trị không chính xác!');
        }

        if ($user->role !== 'admin') {
            return back()->withInput($request->only('email'))->with('error', 'Tài khoản này không có quyền truy cập cổng Quản trị viên!');
        }

        if ($user->status === 'blocked') {
            return back()->withInput($request->only('email'))->with('error', 'Tài khoản quản trị của bạn đang bị khóa!');
        }

        // Lưu trạng thái chờ xác thực mã PIN 6 số
        session([
            'admin_pending_user_id' => $user->id,
            'admin_pending_remember' => $request->boolean('remember'),
            'admin_pin_attempts' => 0,
        ]);

        return redirect()->route('admin.login');
    }

    // Bước 2A: Xác thực mã PIN 6 số (khi đã có PIN)
    public function verifyPin(Request $request)
    {
        $request->validate([
            'pin' => ['required', 'digits:6'],
        ], [
            'pin.required' => 'Vui lòng nhập đủ 6 chữ số mã PIN.',
            'pin.digits' => 'Mã PIN phải gồm đúng 6 chữ số.',
        ]);

        $userId = session('admin_pending_user_id');
        $user = $userId ? User::find($userId) : null;

        if (!$user || $user->role !== 'admin' || $user->status !== 'active') {
            session()->forget(['admin_pending_user_id', 'admin_pending_remember', 'admin_pin_attempts']);
            return redirect()->route('admin.login')->with('error', 'Phiên xác thực đã hết hạn, vui lòng đăng nhập lại.');
        }

        if (!$user->admin_pin || !Hash::check($request->pin, $user->admin_pin)) {
            $attempts = session('admin_pin_attempts', 0) + 1;
            if ($attempts >= 5) {
                session()->forget(['admin_pending_user_id', 'admin_pending_remember', 'admin_pin_attempts']);
                return redirect()->route('admin.login')->with('error', 'Bạn đã nhập sai mã PIN quá 5 lần. Vui lòng đăng nhập lại từ đầu!');
            }

            session(['admin_pin_attempts' => $attempts]);
            $left = 5 - $attempts;
            return back()->with('error', "Mã PIN 6 số không chính xác! Bạn còn {$left} lần thử.");
        }

        $remember = session('admin_pending_remember', false);
        session()->forget(['admin_pending_user_id', 'admin_pending_remember', 'admin_pin_attempts']);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        session(['admin_pin_verified' => true]);

        return redirect('/dashboard')->with('success', 'Xác thực bảo mật 2 lớp thành công. Chào mừng Quản trị viên!');
    }

    // Bước 2B: Thiết lập mã PIN 6 số lần đầu (nếu Admin chưa từng đặt PIN)
    public function setupPin(Request $request)
    {
        $request->validate([
            'pin' => ['required', 'digits:6', 'confirmed'],
        ], [
            'pin.required' => 'Vui lòng nhập mã PIN 6 chữ số.',
            'pin.digits' => 'Mã PIN bắt buộc phải gồm đúng 6 chữ số.',
            'pin.confirmed' => 'Mã PIN xác nhận không trùng khớp.',
        ]);

        $userId = session('admin_pending_user_id');
        $user = $userId ? User::find($userId) : null;

        if (!$user || $user->role !== 'admin' || !empty($user->admin_pin)) {
            session()->forget(['admin_pending_user_id', 'admin_pending_remember', 'admin_pin_attempts']);
            return redirect()->route('admin.login')->with('error', 'Yêu cầu không hợp lệ, vui lòng đăng nhập lại.');
        }

        $user->update([
            'admin_pin' => Hash::make($request->pin),
        ]);

        $remember = session('admin_pending_remember', false);
        session()->forget(['admin_pending_user_id', 'admin_pending_remember', 'admin_pin_attempts']);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect('/dashboard')->with('success', 'Đã thiết lập mã PIN 6 số và đăng nhập thành công!');
    }

    // Hủy bước nhập PIN để quay lại nhập tài khoản khác
    public function cancelPin()
    {
        session()->forget(['admin_pending_user_id', 'admin_pending_remember', 'admin_pin_attempts']);
        return redirect()->route('admin.login');
    }

    // Đổi / Cập nhật mã PIN 6 số khi Admin đã đăng nhập bên trong hệ thống
    public function updatePin(Request $request)
    {
        $user = Auth::user();
        if (!$user || $user->role !== 'admin') {
            abort(403);
        }

        $request->validate([
            'verify_method' => 'required|in:old_pin,password',
            'current_pin' => 'nullable|digits:6',
            'current_password' => 'nullable|string',
            'new_pin' => ['required', 'digits:6', 'confirmed'],
        ], [
            'new_pin.required' => 'Vui lòng nhập mã PIN mới gồm 6 chữ số.',
            'new_pin.digits' => 'Mã PIN mới phải gồm đúng 6 chữ số (0-9).',
            'new_pin.confirmed' => 'Xác nhận mã PIN mới không khớp.',
            'current_pin.digits' => 'Mã PIN hiện tại phải gồm 6 chữ số.',
        ]);

        if ($request->verify_method === 'old_pin' && !empty($user->admin_pin)) {
            if (!$request->filled('current_pin') || !Hash::check($request->current_pin, $user->admin_pin)) {
                return back()->with('error', 'Mã PIN 6 số hiện tại không chính xác!');
            }
        } else {
            if (!$request->filled('current_password') || !Hash::check($request->current_password, $user->password)) {
                return back()->with('error', 'Mật khẩu đăng nhập hiện tại không chính xác!');
            }
        }

        $user->update([
            'admin_pin' => Hash::make($request->new_pin),
        ]);

        return back()->with('success', 'Đã cập nhật mã PIN bảo mật 6 số thành công!');
    }
}