<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    public function showForm()
    {
        return view('auth.quen_mat_khau');
    }

    public function sendNewPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email của bạn.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
        ]);

        $email = trim($request->email);
        $user = User::where('email', $email)->first();

        if (!$user) {
            return back()->withInput()->with('error', 'Email này không tồn tại trong hệ thống!');
        }

        if ($user->status === 'blocked') {
            return back()->withInput()->with('error', 'Tài khoản của bạn đang bị khóa. Vui lòng liên hệ Quản trị viên!');
        }

        // Sinh mật khẩu ngẫu nhiên 8 ký tự
        $newPassword = Str::upper(Str::random(8));

        try {
            // Gửi Gmail trước, gửi thành công mới lưu mật khẩu mới vào DB
            Mail::send('emails.reset_password', [
                'user' => $user,
                'newPassword' => $newPassword,
            ], function ($message) use ($user) {
                $message->to($user->email, $user->name)
                        ->subject('[CTUT] Cấp lại mật khẩu tạm thời - Hệ thống Quản lý Đồ án');
            });

            $user->update([
                'password' => Hash::make($newPassword),
                'require_password_change' => true,
            ]);

            return redirect('/dang-nhap')->with('success', "Đã gửi mật khẩu mới tới {$user->email}. Vui lòng kiểm tra hộp thư (kể cả mục Spam) và đổi mật khẩu khi đăng nhập!");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Không thể gửi email lúc này. Vui lòng kiểm tra lại cấu hình Gmail SMTP trong file .env! (' . $e->getMessage() . ')');
        }
    }
}