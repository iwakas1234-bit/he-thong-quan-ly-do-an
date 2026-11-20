<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quên mật khẩu - Hệ thống Quản lý Đồ án CTUT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f294a 0%, #091c34 60%, #0c3b6e 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .reset-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.35);
            padding: 36px 32px;
        }
        .logo-badge {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: #ffffff;
            padding: 5px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 18px rgba(15, 41, 74, 0.15);
            border: 1px solid #e2e8f0;
        }
        .logo-badge img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 50%;
        }
        .btn-ctut {
            background-color: #0f294a;
            border-color: #0f294a;
            color: #fff;
            font-weight: 600;
            padding: 10px 16px;
            border-radius: 10px;
        }
        .btn-ctut:hover {
            background-color: #163b69;
            color: #fff;
        }
    </style>
</head>
<body>
<div class="reset-card">
    <div class="text-center mb-4">
        <div class="logo-badge mb-3">
            <img src="{{ asset('images/logo.png') }}" alt="Logo CTUT">
        </div>
        <h5 class="fw-bold text-dark mb-1">Khôi phục mật khẩu</h5>
        <p class="text-muted small mb-0">
            Nhập email tài khoản của bạn. Hệ thống sẽ cấp mật khẩu ngẫu nhiên mới qua Gmail.
        </p>
    </div>

    @if(session('error'))
        <div class="alert alert-danger small py-2">
            <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger small py-2">
            <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('password.email') }}" method="POST" id="forgotForm">
        @csrf
        <div class="mb-4">
            <label class="form-label small fw-semibold text-secondary">Email đã đăng ký trong hệ thống <span class="text-danger">*</span></label>
            <div class="input-group">
                <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-envelope"></i></span>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}"
                       placeholder="Nhập email tài khoản..." required autofocus>
            </div>
        </div>

        <button type="submit" class="btn btn-ctut w-100 mb-3" id="submitBtn">
            <i class="fa-solid fa-paper-plane me-1"></i> Gửi mật khẩu mới qua Gmail
        </button>

        <div class="text-center">
            <a href="{{ url('/dang-nhap') }}" class="small text-decoration-none fw-semibold text-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Quay lại trang đăng nhập
            </a>
        </div>
    </form>
</div>

<script>
    document.getElementById('forgotForm').addEventListener('submit', function () {
        const btn = document.getElementById('submitBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Đang gửi email...';
    });
</script>
</body>
</html>