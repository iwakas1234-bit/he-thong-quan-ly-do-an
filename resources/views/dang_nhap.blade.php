<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - Hệ thống Quản lý Đồ án CTUT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            min-height: 100vh;
            background-color: #f1f5f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .auth-wrapper {
            min-height: 100vh;
        }
        .brand-panel {
            background: linear-gradient(145deg, #0f294a 0%, #091c34 55%, #0c3b6e 100%);
            color: #fff;
            position: relative;
            overflow: hidden;
        }
        .brand-panel::before {
            content: "";
            position: absolute;
            width: 380px;
            height: 380px;
            border-radius: 50%;
            background: rgba(56, 189, 248, 0.08);
            top: -100px;
            right: -100px;
        }
        .brand-panel::after {
            content: "";
            position: absolute;
            width: 260px;
            height: 260px;
            border-radius: 50%;
            background: rgba(56, 189, 248, 0.06);
            bottom: -60px;
            left: -60px;
        }
        .logo-badge {
            width: 88px;
            height: 88px;
            border-radius: 50%;
            background: #ffffff;
            padding: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.35);
        }
        .logo-badge img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 50%;
        }
        .feature-item {
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            padding: 12px 16px;
            backdrop-filter: blur(4px);
        }
        .login-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 35px rgba(15, 41, 74, 0.08);
            padding: 36px 34px;
        }
        .form-control:focus {
            border-color: #0f294a;
            box-shadow: 0 0 0 0.2rem rgba(15, 41, 74, 0.15);
        }
        .btn-ctut {
            background-color: #0f294a;
            border-color: #0f294a;
            color: #fff;
            font-weight: 600;
            padding: 10px 16px;
            border-radius: 10px;
            transition: all 0.2s;
        }
        .btn-ctut:hover:not(:disabled) {
            background-color: #163b69;
            border-color: #163b69;
            color: #fff;
            transform: translateY(-1px);
        }
        .btn-ctut:disabled {
            background-color: #64748b;
            border-color: #64748b;
            cursor: not-allowed;
        }
        .btn-google {
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #1e293b;
            font-weight: 600;
            padding: 10px 16px;
            border-radius: 10px;
            transition: all 0.2s;
        }
        .btn-google:hover {
            background-color: #f8fafc;
            border-color: #94a3b8;
        }
        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            color: #94a3b8;
            font-size: 0.8rem;
            margin: 20px 0;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #e2e8f0;
        }
        .divider:not(:empty)::before { margin-right: 12px; }
        .divider:not(:empty)::after { margin-left: 12px; }
    </style>
</head>
<body>
<div class="container-fluid p-0">
    <div class="row g-0 auth-wrapper">
        <!-- CỘT TRÁI: THÔNG TIN TRƯỜNG & HỆ THỐNG -->
        <div class="col-lg-6 d-none d-lg-flex flex-column justify-content-between p-5 brand-panel">
            <div class="position-relative" style="z-index: 2;">
                <div class="d-flex align-items-center gap-3">
                    <div class="logo-badge">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo CTUT"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block';">
                        <i class="fa-solid fa-graduation-cap text-primary fs-1" style="display: none;"></i>
                    </div>
                    <div>
                        <div class="small text-info fw-semibold text-uppercase" style="letter-spacing: 1px;">
                            Trường Đại học Kỹ thuật - Công nghệ Cần Thơ
                        </div>
                        <h4 class="fw-bold mb-0 mt-1">HỆ THỐNG QUẢN LÝ ĐỒ ÁN</h4>
                    </div>
                </div>
            </div>

            <div class="my-auto position-relative" style="z-index: 2; max-width: 500px;">
                <h2 class="fw-bold mb-3" style="line-height: 1.35;">
                    Nền tảng số hóa quy trình Đồ án & Thực tập tốt nghiệp
                </h2>
                <p class="text-light opacity-75 mb-4">
                    Kết nối đồng bộ giữa Khoa, Bộ môn, Giảng viên hướng dẫn và Sinh viên trong suốt quá trình thực hiện đề tài.
                </p>

                <div class="d-flex flex-column gap-3">
                    <div class="feature-item d-flex align-items-center gap-3">
                        <i class="fa-solid fa-file-circle-check text-info fs-4"></i>
                        <div>
                            <div class="fw-semibold small">Đề xuất & Phê duyệt đề tài trực tuyến</div>
                            <div class="small text-light opacity-75">Minh bạch quy trình kiểm duyệt từ Giảng viên đến Bộ môn</div>
                        </div>
                    </div>
                    <div class="feature-item d-flex align-items-center gap-3">
                        <i class="fa-solid fa-bars-progress text-info fs-4"></i>
                        <div>
                            <div class="fw-semibold small">Theo dõi tiến độ & Nộp báo cáo theo mốc</div>
                            <div class="small text-light opacity-75">Quản lý nhóm sinh viên, nhận xét và lưu trữ hồ sơ tập trung</div>
                        </div>
                    </div>
                    <div class="feature-item d-flex align-items-center gap-3">
                        <i class="fa-solid fa-chart-line text-info fs-4"></i>
                        <div>
                            <div class="fw-semibold small">Chấm điểm & Xuất thống kê nhanh chóng</div>
                            <div class="small text-light opacity-75">Tổng hợp kết quả hướng dẫn, phản biện và xuất báo cáo Excel</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="small text-light opacity-50 position-relative" style="z-index: 2;">
                © {{ date('Y') }} Khoa Công nghệ Thông tin - CTUT. All rights reserved.
            </div>
        </div>

        <!-- CỘT PHẢI: FORM ĐĂNG NHẬP -->
        <div class="col-lg-6 d-flex align-items-center justify-content-center p-4">
            <div class="login-card">
                <!-- Logo hiển thị trên màn hình nhỏ -->
                <div class="text-center d-lg-none mb-3">
                    <div class="logo-badge mb-2" style="width: 68px; height: 68px;">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo CTUT">
                    </div>
                    <div class="fw-bold text-primary">QUẢN LÝ ĐỒ ÁN - CTUT</div>
                </div>

                <div class="mb-4">
                    <h4 class="fw-bold text-dark mb-1">Đăng nhập hệ thống</h4>
                    <p class="text-muted small mb-0">Vui lòng đăng nhập bằng tài khoản được cấp để tiếp tục</p>
                </div>

                @if(session('success'))
                    <div class="alert alert-success small py-2">
                        <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger small py-2">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session('error') }}
                    </div>
                @endif

                @if(session('lockout_seconds'))
                    <div class="alert alert-warning small py-2" id="lockoutAlert">
                        <i class="fa-solid fa-clock me-1"></i> Bạn đã nhập sai quá 10 lần. Vui lòng thử lại sau
                        <strong id="countdownTimer">{{ session('lockout_seconds') }}</strong> giây.
                    </div>
                @elseif($errors->has('auth'))
                    <div class="alert alert-danger small py-2">
                        <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $errors->first('auth') }}
                    </div>
                @endif

                {{-- novalidate giúp tắt bong bóng ! mặc định của trình duyệt và hiện lỗi trực tiếp dưới ô nhập --}}
                <form action="{{ url('/dang-nhap') }}" method="POST" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Địa chỉ Email</label>
                        <div class="input-group has-validation">
                            <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-envelope"></i></span>
                            <input type="text" name="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email') }}"
                                   placeholder="vd: mssv@student.ctuet.edu.vn" autofocus>
                            @error('email')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <label class="form-label small fw-semibold text-secondary mb-1">Mật khẩu</label>
                            <a href="{{ route('password.forgot') }}" class="small text-decoration-none fw-semibold text-primary">
                                Quên mật khẩu?
                            </a>
                        </div>
                        <div class="input-group has-validation">
                            <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" name="password" id="passwordInput"
                                   class="form-control @error('password') is-invalid @enderror"
                                   placeholder="Nhập mật khẩu của bạn">
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword" title="Hiện/ẩn mật khẩu">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                            @error('password')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>

                    <button type="submit" id="submitBtn" class="btn btn-ctut w-100"
                            {{ session('lockout_seconds') ? 'disabled' : '' }}>
                        <i class="fa-solid fa-right-to-bracket me-1"></i>
                        <span id="submitBtnText">
                            {{ session('lockout_seconds') ? 'Tạm khóa (' . session('lockout_seconds') . 's)' : 'Đăng nhập' }}
                        </span>
                    </button>
                </form>

                <div class="divider">Hoặc tiếp tục với</div>

                <a href="{{ Route::has('google.login') ? route('google.login') : url('/auth/google') }}"
                   class="btn btn-google w-100 d-flex align-items-center justify-content-center gap-2">
                    <svg width="18" height="18" viewBox="0 0 48 48">
                        <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                        <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                        <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                        <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                    </svg>
                    <span>Đăng nhập bằng Google (Email trường)</span>
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    // Ẩn / hiện mật khẩu
    document.getElementById('togglePassword').addEventListener('click', function () {
        const input = document.getElementById('passwordInput');
        const icon = this.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    });

    // Bộ đếm ngược mở khóa tự động sau 10 giây
    @if(session('lockout_seconds'))
    (function () {
        let seconds = {{ (int) session('lockout_seconds') }};
        const timerEl = document.getElementById('countdownTimer');
        const alertEl = document.getElementById('lockoutAlert');
        const submitBtn = document.getElementById('submitBtn');
        const submitBtnText = document.getElementById('submitBtnText');

        const interval = setInterval(function () {
            seconds--;
            if (seconds > 0) {
                if (timerEl) timerEl.textContent = seconds;
                if (submitBtnText) submitBtnText.textContent = 'Tạm khóa (' + seconds + 's)';
            } else {
                clearInterval(interval);
                if (submitBtn) submitBtn.disabled = false;
                if (submitBtnText) submitBtnText.textContent = 'Đăng nhập';
                if (alertEl) {
                    alertEl.classList.replace('alert-warning', 'alert-info');
                    alertEl.innerHTML = '<i class="fa-solid fa-unlock me-1"></i> Hết thời gian tạm khóa. Bạn có thể đăng nhập lại ngay bây giờ.';
                }
            }
        }, 1000);
    })();
    @endif
</script>
</body>
</html>