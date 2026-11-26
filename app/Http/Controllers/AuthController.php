<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class AuthController extends Controller
{
    // Hàm hiển thị form đăng nhập
    public function showLoginForm(Request $request)
    {
        $lockKey = $this->lockKey($request);
        if (RateLimiter::tooManyAttempts($lockKey, 1)) {
            $seconds = max(1, RateLimiter::availableIn($lockKey));
            session()->flash('lockout_seconds', $seconds);
        }

        return view('dang_nhap');
    }

    // Hàm xử lý khi bấm nút Đăng nhập thường
    public function login(Request $request)
    {
        $attemptKey = $this->attemptKey($request);
        $lockKey = $this->lockKey($request);

        // 1. Nếu đang trong thời gian bị khóa 10 giây -> Chặn ngay
        if (RateLimiter::tooManyAttempts($lockKey, 1)) {
            $seconds = max(1, RateLimiter::availableIn($lockKey));
            return back()
                ->withInput($request->only('email'))
                ->with('lockout_seconds', $seconds);
        }

        // 2. Kiểm tra dữ liệu đầu vào bằng tiếng Việt
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        if ($validator->fails()) {
            // Tính cả lỗi nhập sai định dạng/bỏ trống vào số lần thử thất bại
            if ($lockSeconds = $this->recordFailedAttempt($attemptKey, $lockKey)) {
                return back()
                    ->withInput($request->only('email'))
                    ->with('lockout_seconds', $lockSeconds);
            }

            return back()
                ->withErrors($validator)
                ->withInput($request->only('email'));
        }

        $credentials = $validator->validated();

        // 3. Kiểm tra email/mật khẩu (đã bỏ ghi nhớ đăng nhập)
        if (Auth::attempt($credentials, false)) {

            // Chặn tài khoản Admin đăng nhập ở trang thường
            if (Auth::user()->role === 'admin') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('admin.login')->with('error', 'Tài khoản Admin không được phép đăng nhập tại trang này. Vui lòng xác thực mã PIN 6 số tại cổng Quản trị viên!');
            }

            // Kiểm tra xem tài khoản có bị khóa không (BR16)
            if (Auth::user()->status === 'blocked') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors(['auth' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ Quản trị viên.']);
            }

            // Đăng nhập đúng -> Xóa sạch bộ đếm lần sai
            RateLimiter::clear($attemptKey);
            RateLimiter::clear($lockKey);
            $request->session()->regenerate();

            // Kiểm tra xem có phải lần đầu đăng nhập không (BR20)
            if (Auth::user()->require_password_change) {
                return redirect('/doi-mat-khau')->with('warning', 'Bạn phải đổi mật khẩu trong lần đăng nhập đầu tiên!');
            }

            return redirect('/dashboard');
        }

        // 4. Sai email hoặc mật khẩu -> Cộng dồn lần sai
        if ($lockSeconds = $this->recordFailedAttempt($attemptKey, $lockKey)) {
            return back()
                ->withInput($request->only('email'))
                ->with('lockout_seconds', $lockSeconds);
        }

        $remaining = RateLimiter::remaining($attemptKey, 10);

        return back()->withErrors([
            'auth' => "Email hoặc mật khẩu không chính xác. Bạn còn {$remaining} lần thử trước khi bị tạm khóa 10 giây.",
        ])->onlyInput('email');
    }

    // Ghi nhận 1 lần thất bại; nếu chạm mốc 10 lần thì kích hoạt khóa đúng 10 giây
    protected function recordFailedAttempt(string $attemptKey, string $lockKey): ?int
    {
        // Lưu bộ đếm số lần sai trong 300 giây (5 phút) để người dùng bấm tay không bị reset giữa chừng
        RateLimiter::hit($attemptKey, 300);

        if (RateLimiter::attempts($attemptKey) >= 10) {
            RateLimiter::clear($attemptKey); // Reset bộ đếm để sau 10s khóa có thể thử lại
            RateLimiter::hit($lockKey, 10);   // Khóa cứng đúng 10 giây
            return max(1, RateLimiter::availableIn($lockKey));
        }

        return null;
    }

    protected function attemptKey(Request $request): string
    {
        return 'login-fail-count:' . Str::lower($request->ip());
    }

    protected function lockKey(Request $request): string
    {
        return 'login-lockout:' . Str::lower($request->ip());
    }

    // Bước 1 Google OAuth: Chuyển hướng sang trang chọn tài khoản Google
    public function redirectToGoogle()
    {
        return Socialite::driver('google')
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    // Bước 2 Google OAuth: Xử lý kết quả trả về từ Google
    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            return redirect()->route('login')
                ->with('error', 'Đăng nhập bằng Google đã bị hủy hoặc phiên xác thực hết hạn. Vui lòng thử lại!');
        }

        $email = strtolower(trim((string) $googleUser->getEmail()));
        if ($email === '') {
            return redirect()->route('login')
                ->with('error', 'Không lấy được địa chỉ email từ tài khoản Google.');
        }

        // 1. Chỉ cho phép tài khoản đã được cấp sẵn trong CSDL
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (!$user) {
            return redirect()->route('login')
                ->with('error', "Email ({$email}) chưa có trong hệ thống. Vui lòng sử dụng email trường được cấp hoặc liên hệ Quản trị viên!");
        }

        // 2. Kiểm tra trạng thái khóa tài khoản (BR16)
        if ($user->status === 'blocked') {
            return redirect()->route('login')
                ->with('error', 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ Quản trị viên để được hỗ trợ.');
        }

        // 3. Liên kết google_id (không ghi đè họ tên hay mật khẩu đã cấp)
        if ($user->google_id !== $googleUser->getId()) {
            $user->google_id = $googleUser->getId();
            $user->save();
        }

        // 4. Nếu là Admin -> chuyển sang bước nhập mã PIN 6 số (xác thực 2 lớp)
        if ($user->role === 'admin') {
            if ($user->status !== 'active') {
                return redirect()->route('login')
                    ->with('error', 'Tài khoản quản trị của bạn hiện không hoạt động!');
            }

            session([
                'admin_pending_user_id' => $user->id,
                'admin_pending_remember' => false,
                'admin_pin_attempts' => 0,
            ]);

            return redirect()->route('admin.login')
                ->with('success', 'Đã xác thực Google Admin. Vui lòng nhập mã PIN 6 số để hoàn tất đăng nhập!');
        }

        // 5. Đăng nhập chính thức cho Sinh viên / Giảng viên / Quản lý Bộ môn
        Auth::login($user);
        $request->session()->regenerate();

        if ($user->require_password_change) {
            return redirect('/doi-mat-khau')->with('warning', 'Bạn phải đổi mật khẩu trong lần đăng nhập đầu tiên!');
        }

        return redirect('/dashboard')->with('success', "Đăng nhập Google thành công. Chào mừng {$user->name}!");
    }

    // Hàm xử lý Đăng xuất (phân luồng Admin về /admin/login, SV/GV về /dang-nhap)
    public function logout(Request $request)
    {
        $isAdmin = Auth::check() && Auth::user()->role === 'admin';

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($isAdmin) {
            return redirect()->route('admin.login')->with('success', 'Đã đăng xuất khỏi cổng Quản trị viên.');
        }

        return redirect('/dang-nhap')->with('success', 'Đã đăng xuất thành công.');
    }
}