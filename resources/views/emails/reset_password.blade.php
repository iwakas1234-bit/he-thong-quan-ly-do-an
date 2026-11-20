<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cấp lại mật khẩu mới</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f4f6f9; padding: 20px; color: #1e293b;">
    <div style="max-width: 520px; margin: 0 auto; background: #ffffff; border-radius: 10px; overflow: hidden; border: 1px solid #e2e8f0;">
        <div style="background-color: #0f294a; color: #ffffff; padding: 18px 24px;">
            <h3 style="margin: 0; font-size: 16px;">HỆ THỐNG QUẢN LÝ ĐỒ ÁN - CTUT</h3>
            <p style="margin: 4px 0 0; font-size: 12px; color: #7dd3fc;">Trường Đại học Kỹ thuật - Công nghệ Cần Thơ</p>
        </div>
        <div style="padding: 24px;">
            <p>Xin chào <strong>{{ $user->name }}</strong>,</p>
            <p>Hệ thống đã nhận được yêu cầu cấp lại mật khẩu cho tài khoản <strong>{{ $user->email }}</strong>.</p>
            <p>Mật khẩu đăng nhập tạm thời mới của bạn là:</p>

            <div style="background-color: #f1f5f9; border: 1px dashed #0f294a; border-radius: 8px; padding: 14px; text-align: center; margin: 18px 0;">
                <span style="font-size: 22px; font-weight: bold; letter-spacing: 3px; color: #0f294a;">{{ $newPassword }}</span>
            </div>

            <p style="font-size: 13px; color: #b91c1c;">
                <strong>Lưu ý bảo mật:</strong> Sau khi đăng nhập bằng mật khẩu tạm thời trên, hệ thống sẽ yêu cầu bạn đặt lại mật khẩu cá nhân mới trước khi sử dụng các chức năng.
            </p>
            <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;">
            <p style="font-size: 12px; color: #64748b; margin: 0;">Email này được gửi tự động từ Hệ thống Quản lý Đồ án CTUT.</p>
        </div>
    </div>
</body>
</html>