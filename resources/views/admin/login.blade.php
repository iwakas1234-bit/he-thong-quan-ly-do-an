<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cổng Quản Trị Hệ Thống - CTUT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            min-height: 100vh;
            background: radial-gradient(circle at top right, #123663 0%, #071526 55%, #040b14 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #e2e8f0;
        }
        .admin-portal-card {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            color: #1e293b;
            border-radius: 20px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.55);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.15);
        }
        .portal-header {
            background: linear-gradient(135deg, #0b223e 0%, #0f294a 100%);
            padding: 28px 28px 24px;
            text-align: center;
            color: #fff;
            position: relative;
        }
        .admin-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(245, 158, 11, 0.16);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.4);
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            padding: 4px 12px;
            border-radius: 20px;
            margin-bottom: 12px;
        }
        .logo-ring {
            width: 74px;
            height: 74px;
            border-radius: 50%;
            background: #ffffff;
            padding: 5px;
            margin: 0 auto 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.35);
        }
        .logo-ring img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 50%;
        }
        .portal-body {
            padding: 30px 30px 26px;
        }
        .btn-admin {
            background: linear-gradient(135deg, #0f294a 0%, #173f73 100%);
            border: none;
            color: #fff;
            font-weight: 600;
            padding: 11px 16px;
            border-radius: 10px;
            transition: all 0.2s;
        }
        .btn-admin:hover {
            background: linear-gradient(135deg, #163b69 0%, #1e5091 100%);
            color: #fff;
            transform: translateY(-1px);
        }

        /* 6 Ô NHẬP MÃ PIN KIỂU NGÂN HÀNG */
        .pin-boxes {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin: 18px 0;
        }
        .pin-box {
            width: 48px;
            height: 56px;
            border: 2px solid #cbd5e1;
            border-radius: 12px;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 700;
            color: #0f294a;
            background-color: #f8fafc;
            transition: all 0.15s;
            caret-color: #0f294a;
        }
        .pin-box:focus {
            outline: none;
            border-color: #0f294a;
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(15, 41, 74, 0.14);
            transform: translateY(-2px);
        }
        .pin-box.filled {
            border-color: #0284c7;
            background-color: #f0f9ff;
        }

        /* BÀN PHÍM SỐ ẢO KIỂU NGÂN HÀNG */
        .keypad-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            max-width: 280px;
            margin: 14px auto 0;
        }
        .keypad-btn {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px;
            font-size: 1.1rem;
            font-weight: 700;
            color: #0f294a;
            cursor: pointer;
            transition: all 0.12s;
            user-select: none;
        }
        .keypad-btn:hover {
            background: #e2e8f0;
        }
        .keypad-btn:active {
            transform: scale(0.95);
            background: #cbd5e1;
        }
        .keypad-btn.action-btn {
            font-size: 0.85rem;
            font-weight: 600;
            color: #475569;
        }
    </style>
</head>
<body>
<div class="admin-portal-card">
    <div class="portal-header">
        <div class="admin-badge">
            <i class="fa-solid fa-shield-halved"></i> Khu vực Quản trị Hệ thống
        </div>
        <div class="logo-ring">
            <img src="{{ asset('images/logo.png') }}" alt="Logo CTUT">
        </div>
        <h5 class="fw-bold mb-1">QUẢN TRỊ VIÊN - CTUT</h5>
        <div class="small text-info opacity-75">Hệ thống Quản lý Đồ án & Thực tập</div>
    </div>

    <div class="portal-body">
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

        @if($errors->any())
            <div class="alert alert-danger small py-2">
                <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $errors->first() }}
            </div>
        @endif

        @if(!$pendingUser)
            <!-- ==================== BƯỚC 1: EMAIL & MẬT KHẨU ADMIN ==================== -->
            <form action="{{ route('admin.login.submit') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Email Quản trị viên</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-user-shield"></i></span>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}"
                               placeholder="admin@ctuet.edu.vn" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Mật khẩu đăng nhập</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" name="password" id="adminPassInput" class="form-control"
                               placeholder="Nhập mật khẩu..." required>
                        <button class="btn btn-outline-secondary" type="button" id="toggleAdminPass">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="adminRemember">
                        <label class="form-check-label small text-muted" for="adminRemember">Ghi nhớ đăng nhập</label>
                    </div>
                    <a href="{{ route('password.forgot') }}" class="small text-decoration-none fw-semibold text-primary">
                        Quên mật khẩu?
                    </a>
                </div>

                <button type="submit" class="btn btn-admin w-100">
                    Tiếp tục xác thực PIN <i class="fa-solid fa-arrow-right ms-1"></i>
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top">
                <a href="{{ url('/dang-nhap') }}" class="small text-decoration-none text-muted">
                    <i class="fa-solid fa-arrow-left me-1"></i> Về trang đăng nhập Sinh viên / Giảng viên
                </a>
            </div>

        @elseif(empty($pendingUser->admin_pin))
            <!-- ==================== BƯỚC 2B: THIẾT LẬP MÃ PIN 6 SỐ LẦN ĐẦU ==================== -->
            <div class="text-center mb-3">
                <span class="badge bg-warning-subtle text-dark border border-warning mb-2">
                    <i class="fa-solid fa-key me-1"></i> Kích hoạt bảo mật lần đầu
                </span>
                <h6 class="fw-bold mb-1">Thiết lập mã PIN 6 số</h6>
                <p class="small text-muted mb-0">
                    Xin chào <strong>{{ $pendingUser->name }}</strong>, vui lòng tạo mã PIN gồm 6 chữ số để dùng cho các lần đăng nhập tiếp theo.
                </p>
            </div>

            <form action="{{ route('admin.pin.setup') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nhập mã PIN mới (6 chữ số) <span class="text-danger">*</span></label>
                    <input type="password" name="pin" class="form-control form-control-lg text-center fw-bold"
                           maxlength="6" inputmode="numeric" pattern="\d{6}" placeholder="••••••"
                           style="letter-spacing: 8px;" required autofocus>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold">Xác nhận lại mã PIN (6 chữ số) <span class="text-danger">*</span></label>
                    <input type="password" name="pin_confirmation" class="form-control form-control-lg text-center fw-bold"
                           maxlength="6" inputmode="numeric" pattern="\d{6}" placeholder="••••••"
                           style="letter-spacing: 8px;" required>
                </div>

                <button type="submit" class="btn btn-admin w-100 mb-2">
                    <i class="fa-solid fa-shield-check me-1"></i> Lưu mã PIN & Vào hệ thống
                </button>
            </form>

            <form action="{{ route('admin.pin.cancel') }}" method="POST" class="text-center mt-2">
                @csrf
                <button type="submit" class="btn btn-link btn-sm text-decoration-none text-muted">
                    <i class="fa-solid fa-arrow-left me-1"></i> Quay lại đổi tài khoản
                </button>
            </form>

        @else
            <!-- ==================== BƯỚC 2A: NHẬP MÃ PIN 6 SỐ KIỂU NGÂN HÀNG ==================== -->
            <div class="text-center">
                <div class="small text-muted">Tài khoản: <strong class="text-dark">{{ $pendingUser->email }}</strong></div>
                <h6 class="fw-bold mt-1 mb-1">Nhập mã PIN bảo mật (6 số)</h6>
                <p class="small text-muted mb-2">Nhập bằng bàn phím hoặc chạm phím số bên dưới</p>
            </div>

            <form action="{{ route('admin.pin.verify') }}" method="POST" id="pinVerifyForm">
                @csrf
                <input type="hidden" name="pin" id="hiddenPinValue">

                <div class="pin-boxes" id="pinBoxContainer">
                    @for($i = 0; $i < 6; $i++)
                        <input type="password" class="pin-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="off" {{ $i === 0 ? 'autofocus' : '' }}>
                    @endfor
                </div>

                <div class="text-center mb-2">
                    <button type="button" class="btn btn-link btn-sm text-decoration-none text-secondary p-0" id="togglePinMaskBtn">
                        <i class="fa-solid fa-eye me-1"></i> Hiện số PIN
                    </button>
                </div>

                <!-- Bàn phím số kiểu ngân hàng -->
                <div class="keypad-grid">
                    @foreach([1,2,3,4,5,6,7,8,9] as $num)
                        <button type="button" class="keypad-btn num-key" data-val="{{ $num }}">{{ $num }}</button>
                    @endforeach
                    <button type="button" class="keypad-btn action-btn" id="clearAllPinBtn">Xóa hết</button>
                    <button type="button" class="keypad-btn num-key" data-val="0">0</button>
                    <button type="button" class="keypad-btn action-btn" id="backspacePinBtn"><i class="fa-solid fa-delete-left"></i></button>
                </div>

                <button type="submit" class="btn btn-admin w-100 mt-3" id="verifyPinSubmitBtn">
                    <i class="fa-solid fa-lock-open me-1"></i> Xác nhận mã PIN
                </button>
            </form>

            <form action="{{ route('admin.pin.cancel') }}" method="POST" class="text-center mt-3 pt-2 border-top">
                @csrf
                <button type="submit" class="btn btn-link btn-sm text-decoration-none text-muted">
                    <i class="fa-solid fa-arrow-left me-1"></i> Quay lại bước nhập mật khẩu
                </button>
            </form>
        @endif
    </div>
</div>

<script>
    // Ẩn/hiện mật khẩu bước 1
    const togglePass = document.getElementById('toggleAdminPass');
    if (togglePass) {
        togglePass.addEventListener('click', function () {
            const inp = document.getElementById('adminPassInput');
            const icon = this.querySelector('i');
            if (inp.type === 'password') {
                inp.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                inp.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    }

    // Xử lý 6 ô nhập PIN kiểu ngân hàng
    const pinBoxes = Array.from(document.querySelectorAll('.pin-box'));
    const hiddenPin = document.getElementById('hiddenPinValue');
    const pinForm = document.getElementById('pinVerifyForm');

    if (pinBoxes.length === 6) {
        function syncAndCheckSubmit() {
            const code = pinBoxes.map(b => b.value).join('');
            hiddenPin.value = code;
            pinBoxes.forEach(b => b.classList.toggle('filled', b.value !== ''));
            if (code.length === 6) {
                document.getElementById('verifyPinSubmitBtn').innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Đang xác thực...';
                pinForm.submit();
            }
        }

        pinBoxes.forEach((box, idx) => {
            box.addEventListener('input', (e) => {
                const digit = e.target.value.replace(/\D/g, '');
                box.value = digit ? digit[0] : '';
                if (box.value && idx < 5) {
                    pinBoxes[idx + 1].focus();
                }
                syncAndCheckSubmit();
            });

            box.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !box.value && idx > 0) {
                    pinBoxes[idx - 1].value = '';
                    pinBoxes[idx - 1].focus();
                    syncAndCheckSubmit();
                }
            });

            box.addEventListener('paste', (e) => {
                e.preventDefault();
                const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
                pasted.split('').forEach((ch, i) => {
                    if (pinBoxes[i]) pinBoxes[i].value = ch;
                });
                const nextFocus = Math.min(pasted.length, 5);
                pinBoxes[nextFocus].focus();
                syncAndCheckSubmit();
            });
        });

        // Bàn phím số ảo trên màn hình
        document.querySelectorAll('.num-key').forEach(btn => {
            btn.addEventListener('click', () => {
                const emptyBox = pinBoxes.find(b => !b.value);
                if (emptyBox) {
                    emptyBox.value = btn.dataset.val;
                    const nextIdx = pinBoxes.indexOf(emptyBox) + 1;
                    if (nextIdx < 6) pinBoxes[nextIdx].focus();
                    syncAndCheckSubmit();
                }
            });
        });

        document.getElementById('backspacePinBtn')?.addEventListener('click', () => {
            for (let i = 5; i >= 0; i--) {
                if (pinBoxes[i].value) {
                    pinBoxes[i].value = '';
                    pinBoxes[i].focus();
                    break;
                }
            }
            syncAndCheckSubmit();
        });

        document.getElementById('clearAllPinBtn')?.addEventListener('click', () => {
            pinBoxes.forEach(b => b.value = '');
            pinBoxes[0].focus();
            syncAndCheckSubmit();
        });

        // Ẩn/hiện 6 số PIN
        let pinVisible = false;
        document.getElementById('togglePinMaskBtn')?.addEventListener('click', function () {
            pinVisible = !pinVisible;
            pinBoxes.forEach(b => b.type = pinVisible ? 'text' : 'password');
            this.innerHTML = pinVisible
                ? '<i class="fa-solid fa-eye-slash me-1"></i> Ẩn số PIN'
                : '<i class="fa-solid fa-eye me-1"></i> Hiện số PIN';
        });
    }
</script>
</body>
</html>