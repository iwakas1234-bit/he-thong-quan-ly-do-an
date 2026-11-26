<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Hệ thống Quản lý Đồ án - CTUT')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            background-color: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }
        .sidebar {
            --bs-offcanvas-width: 270px;
            width: 270px;
            min-height: 100vh;
            background: linear-gradient(180deg, #0f294a 0%, #091c34 100%) !important;
            color: #fff;
            flex-shrink: 0;
        }
        .sidebar .brand {
            padding: 16px 18px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
            background: rgba(6, 20, 38, 0.65);
            text-decoration: none;
            color: #fff;
        }
        .sidebar .brand-logo-wrap {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: #ffffff;
            padding: 3px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.3);
            transition: transform 0.25s ease;
        }
        .sidebar .brand:hover .brand-logo-wrap {
            transform: scale(1.06);
        }
        .sidebar .brand-logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 50%;
        }
        .sidebar .brand-title {
            font-weight: 700;
            font-size: 0.96rem;
            letter-spacing: 0.3px;
            line-height: 1.25;
        }
        .sidebar .brand-subtitle {
            font-size: 0.72rem;
            color: #7dd3fc;
            display: block;
            margin-top: 2px;
        }
        .sidebar .nav-scroll {
            overflow-y: auto;
            max-height: calc(100vh - 80px);
        }
        .sidebar .nav-section {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #8fa6c2;
            padding: 14px 20px 4px;
            font-weight: 600;
        }
        .sidebar .nav-link {
            color: #d5e0ed;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.92rem;
            transition: 0.2s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.12);
            color: #fff;
            border-left: 4px solid #38bdf8;
        }
        .sidebar .nav-link i {
            width: 18px;
            text-align: center;
        }

        /* TOPBAR RESPONSIVE */
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 10px 16px;
            box-shadow: 0 2px 8px rgba(15, 41, 74, 0.04);
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        @media (min-width: 768px) {
            .topbar { padding: 12px 24px; }
        }
        .page-title-bar {
            width: 4px;
            height: 26px;
            border-radius: 4px;
            background: linear-gradient(180deg, #0d6efd 0%, #38bdf8 100%);
            flex-shrink: 0;
        }
        .page-heading {
            font-size: 0.98rem;
            font-weight: 700;
            color: #0f294a;
            letter-spacing: -0.2px;
            line-height: 1.25;
        }
        @media (min-width: 768px) {
            .page-heading { font-size: 1.12rem; }
        }
        .page-subtext {
            font-size: 0.75rem;
            color: #64748b;
        }
        .topbar-bell-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #0f294a;
            transition: all 0.2s ease;
        }
        .topbar-bell-btn:hover {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #0d6efd;
        }
        .user-avatar-circle {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0d6efd 0%, #0f294a 100%);
            color: #fff;
            font-weight: 700;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
    </style>
</head>
<body>
<div class="d-flex min-vh-100">
    <!-- SIDEBAR RESPONSIVE: CỐ ĐỊNH TRÊN PC, TRƯỢT NGĂN KÉO TRÊN MOBILE -->
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebarMenu" aria-labelledby="sidebarMenuLabel">
        <div class="brand d-flex align-items-center justify-content-between gap-2">
            <a href="{{ url('/dashboard') }}" class="d-flex align-items-center gap-3 text-decoration-none text-white">
                <div class="brand-logo-wrap">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo CTUT"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block';">
                    <i class="fa-solid fa-graduation-cap text-primary fs-4" style="display: none;"></i>
                </div>
                <div>
                    <div class="brand-title" id="sidebarMenuLabel">QUẢN LÝ ĐỒ ÁN</div>
                    <span class="brand-subtitle">ĐH Kỹ thuật - Công nghệ CT</span>
                </div>
            </a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebarMenu" aria-label="Đóng"></button>
        </div>

        <nav class="nav flex-column mt-2 pb-4 nav-scroll">
            <a class="nav-link {{ request()->is('dashboard') ? 'active' : '' }}" href="{{ url('/dashboard') }}">
                <i class="fa-solid fa-house"></i> Trang tổng quan
            </a>

            @if(Auth::user()->hasPermission('admin.users') || Auth::user()->hasPermission('admin.roles') || Auth::user()->hasPermission('admin.categories'))
                <div class="nav-section">Quản trị hệ thống</div>
                @if(Auth::user()->hasPermission('admin.users'))
                    <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                        <i class="fa-solid fa-users-gear"></i> Quản lý người dùng
                    </a>
                @endif
                @if(Auth::user()->hasPermission('admin.roles'))
                    <a class="nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" href="{{ route('admin.roles.index') }}">
                        <i class="fa-solid fa-shield-halved"></i> Vai trò & Phân quyền
                    </a>
                @endif
                @if(Auth::user()->hasPermission('admin.categories'))
                    <a class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}">
                        <i class="fa-solid fa-folder-tree"></i> Danh mục & Đợt đồ án
                    </a>
                @endif
            @endif

            @if(Auth::user()->hasPermission('topics.manage') || Auth::user()->hasPermission('topic.propose') || Auth::user()->hasPermission('topics.approve') || Auth::user()->hasPermission('topic.approve') || Auth::user()->hasPermission('topic.register'))
                <div class="nav-section">Đề tài & Thực tập</div>

                @if(Auth::user()->hasPermission('topics.manage') || Auth::user()->hasPermission('topic.propose'))
                    <a class="nav-link {{ request()->routeIs('lecturer.topics.*') ? 'active' : '' }}" href="{{ route('lecturer.topics.index') }}">
                        <i class="fa-solid fa-file-circle-plus"></i> Đề xuất đề tài (GV)
                    </a>
                    @php
                        $pendingRegsCount = \App\Models\TopicRegistration::where('status', 'pending')
                            ->whereHas('topic', fn($q) => $q->where('lecturer_id', Auth::id()))
                            ->count();
                    @endphp
                    <a class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('lecturer.registrations.*') ? 'active' : '' }}" href="{{ route('lecturer.registrations.index') }}">
                        <span><i class="fa-solid fa-user-check"></i> Duyệt SV đăng ký</span>
                        @if($pendingRegsCount > 0)
                            <span class="badge bg-info text-dark rounded-pill">{{ $pendingRegsCount }}</span>
                        @endif
                    </a>
                @endif

                @if(Auth::user()->hasPermission('topics.approve') || Auth::user()->hasPermission('topic.approve'))
                    @php
                        $pendingTopicsCount = \App\Models\Topic::where('status', 'pending')
                            ->when(Auth::user()->role !== 'admin', fn($q) => $q->where('department_id', Auth::user()->department_id))
                            ->count();
                    @endphp
                    <a class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('department.topics.*') ? 'active' : '' }}" href="{{ route('department.topics.index') }}">
                        <span><i class="fa-solid fa-check-double"></i> Phê duyệt đề tài</span>
                        @if($pendingTopicsCount > 0)
                            <span class="badge bg-warning text-dark rounded-pill">{{ $pendingTopicsCount }}</span>
                        @endif
                    </a>
                @endif

                @if(Auth::user()->hasPermission('topic.register'))
                    @php
                        $groupInvitesCount = \App\Models\TopicRegistration::where('status', 'inviting')
                            ->whereHas('members', fn($q) => $q->where('users.id', Auth::id())->whereIn('topic_registration_members.status', ['invited', 'pending']))
                            ->count();
                    @endphp
                    <a class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('student.topics.*') ? 'active' : '' }}" href="{{ route('student.topics.index') }}">
                        <span><i class="fa-solid fa-list-check"></i> Đăng ký đề tài</span>
                        @if($groupInvitesCount > 0)
                            <span class="badge bg-warning text-dark rounded-pill">{{ $groupInvitesCount }} lời mời</span>
                        @endif
                    </a>
                @endif
            @endif

            @if(Auth::user()->hasPermission('progress.student') || Auth::user()->hasPermission('progress.monitor'))
                <div class="nav-section">Tiến độ & Hồ sơ</div>

                @if(Auth::user()->hasPermission('progress.student'))
                    <a class="nav-link {{ request()->routeIs('student.progress.*') ? 'active' : '' }}" href="{{ route('student.progress.index') }}">
                        <i class="fa-solid fa-upload"></i> Nhóm & Nộp tiến độ
                    </a>
                @endif

                @if(Auth::user()->hasPermission('progress.monitor'))
                    @php
                        $pendingProgressCount = \App\Models\ProgressReport::where('status', 'pending')
                            ->whereHas('registration.topic', fn($q) => $q->where('lecturer_id', Auth::id()))
                            ->count();
                    @endphp
                    <a class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('lecturer.progress.*') ? 'active' : '' }}" href="{{ route('lecturer.progress.index') }}">
                        <span><i class="fa-solid fa-bars-progress"></i> Theo dõi tiến độ SV</span>
                        @if($pendingProgressCount > 0)
                            <span class="badge bg-warning text-dark rounded-pill">{{ $pendingProgressCount }}</span>
                        @endif
                    </a>
                @endif
            @endif

            @if(Auth::user()->hasPermission('grading.score') || Auth::user()->hasPermission('grading.approve') || Auth::user()->hasPermission('grading.view') || Auth::user()->hasPermission('reports.view') || Auth::user()->hasPermission('stats.view'))
                <div class="nav-section">Đánh giá & Thống kê</div>
                @if(Auth::user()->hasPermission('grading.score'))
                    <a class="nav-link {{ request()->routeIs('grading.lecturer') ? 'active' : '' }}" href="{{ route('grading.lecturer') }}">
                        <i class="fa-solid fa-star-half-stroke"></i> Chấm điểm đồ án
                    </a>
                @endif

                @if(Auth::user()->hasPermission('grading.approve'))
                    @php
                        $pendingGradesCount = \App\Models\TopicRegistration::where('status', 'approved')
                            ->whereHas('grades', fn($q) => $q->where('status', 'submitted'))
                            ->when(Auth::user()->role === 'department_head' && Auth::user()->department_id, fn($q) => $q->whereHas('topic', fn($tq) => $tq->where('department_id', Auth::user()->department_id)))
                            ->count();
                    @endphp
                    <a class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('grading.department') ? 'active' : '' }}" href="{{ route('grading.department') }}">
                        <span><i class="fa-solid fa-stamp"></i> Duyệt bảng điểm</span>
                        @if($pendingGradesCount > 0)
                            <span class="badge bg-warning text-dark rounded-pill">{{ $pendingGradesCount }}</span>
                        @endif
                    </a>
                @endif

                @if(Auth::user()->hasPermission('grading.view'))
                    <a class="nav-link {{ request()->routeIs('grading.student') ? 'active' : '' }}" href="{{ route('grading.student') }}">
                        <i class="fa-solid fa-award"></i> Xem điểm đồ án
                    </a>
                @endif

                @if(Auth::user()->hasPermission('reports.view') || Auth::user()->hasPermission('stats.view'))
                    <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
                        <i class="fa-solid fa-chart-pie"></i> Thống kê & Xuất báo cáo
                    </a>
                @endif
            @endif
        </nav>
    </aside>

    <!-- NỘI DUNG CHÍNH (THÊM min-w-0 ĐỂ KHÔNG VỠ BẢNG TRÊN MOBILE) -->
    <div class="flex-grow-1 d-flex flex-column min-w-0">
        <header class="topbar d-flex justify-content-between align-items-center gap-2">
            <!-- BÊN TRÁI: NÚT MỞ MENU MOBILE + TIÊU ĐỀ TRANG -->
            <div class="d-flex align-items-center gap-2 gap-md-3 min-w-0">
                <button class="btn btn-light border btn-sm d-lg-none flex-shrink-0" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu"
                        title="Mở danh mục chức năng">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <span class="page-title-bar d-none d-sm-inline-block"></span>
                <div class="min-w-0">
                    <h1 class="page-heading mb-0 text-truncate">@yield('page_title', 'Bảng điều khiển')</h1>
                    <div class="page-subtext d-none d-md-block">
                        <i class="fa-solid fa-building-columns me-1 text-primary"></i>
                        Hệ thống Quản lý Đồ án & Thực tập • CTUT
                    </div>
                </div>
            </div>

            <!-- BÊN PHẢI: CHUÔNG THÔNG BÁO + TÀI KHOẢN + NÚT THAO TÁC -->
            <div class="d-flex align-items-center gap-2 gap-md-3 flex-shrink-0">
                @php
                    $notifData = \App\Services\NotificationBellService::getForUser(Auth::user());
                    $notifItems = $notifData['items'];
                    $notifUnread = $notifData['unread_count'];
                    $nameParts = explode(' ', trim(Auth::user()->name));
                    $avatarInitial = mb_strtoupper(mb_substr(end($nameParts), 0, 1));
                @endphp

                <!-- 1. NÚT CHUÔNG THÔNG BÁO -->
                <div class="dropdown">
                    <button class="btn topbar-bell-btn position-relative d-flex align-items-center justify-content-center p-0"
                            type="button" id="notifBellBtn" data-bs-toggle="dropdown" aria-expanded="false"
                            title="Thông báo hệ thống">
                        <i class="fa-solid fa-bell"></i>
                        @if($notifUnread > 0)
                            <span id="notifBadgeCount"
                                  class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                                  style="font-size: 0.65rem;">
                                {{ $notifUnread > 9 ? '9+' : $notifUnread }}
                            </span>
                        @endif
                    </button>

                    <div class="dropdown-menu dropdown-menu-end shadow border-0 p-0 mt-2"
                         style="width: 350px; max-width: 90vw; border-radius: 12px; overflow: hidden;">
                        <div class="px-3 py-2 bg-primary text-white d-flex justify-content-between align-items-center">
                            <span class="fw-bold small">
                                <i class="fa-solid fa-bell me-1"></i> Thông báo
                                @if($notifUnread > 0)
                                    <span class="badge bg-warning text-dark ms-1" id="notifHeaderCount">{{ $notifUnread }} mới</span>
                                @endif
                            </span>
                            @if($notifItems->count() > 0)
                                <button type="button" class="btn btn-link btn-sm text-white text-decoration-none p-0 small"
                                        onclick="markAllNotificationsRead()">
                                    <i class="fa-solid fa-check-double me-1"></i> Đã đọc
                                </button>
                            @endif
                        </div>

                        <div style="max-height: 340px; overflow-y: auto;" id="notifListBody">
                            @forelse($notifItems as $n)
                                <a href="{{ $n['url'] }}"
                                   class="dropdown-item px-3 py-2 border-bottom text-wrap d-flex align-items-start gap-2 {{ $n['is_unread'] ? 'bg-primary-subtle bg-opacity-25' : '' }}">
                                    <div class="bg-{{ $n['color'] }}-subtle text-{{ $n['color'] }} rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-1"
                                         style="width: 32px; height: 32px;">
                                        <i class="fa-solid {{ $n['icon'] }} small"></i>
                                    </div>
                                    <div class="flex-grow-1 small">
                                        <div class="d-flex justify-content-between align-items-start gap-1">
                                            <span class="fw-bold text-dark">{{ $n['title'] }}</span>
                                            @if($n['is_unread'])
                                                <span class="badge bg-primary rounded-pill notif-dot" style="font-size: 0.6rem;">Mới</span>
                                            @endif
                                        </div>
                                        <div class="text-muted" style="font-size: 0.8rem; line-height: 1.35;">{{ $n['message'] }}</div>
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                            <i class="fa-regular fa-clock me-1"></i> {{ $n['time_ago'] }}
                                        </div>
                                    </div>
                                </a>
                            @empty
                                <div class="text-center py-4 text-muted small">
                                    <i class="fa-regular fa-bell-slash fs-4 d-block mb-1"></i>
                                    Hiện chưa có thông báo mới nào.
                                </div>
                            @endforelse
                        </div>

                        <div class="bg-light text-center py-2 border-top">
                            <a href="{{ route('dashboard') }}" class="small fw-semibold text-primary text-decoration-none">
                                Xem tổng quan công việc →
                            </a>
                        </div>
                    </div>
                </div>

                <div class="vr text-muted opacity-25 d-none d-md-block" style="height: 28px;"></div>

            <!-- 2. AVATAR + TÊN & VAI TRÒ -->
                <div class="d-flex align-items-center gap-2">
                    <div class="user-avatar-circle" title="{{ Auth::user()->name }}">{{ $avatarInitial }}</div>
                    <div class="text-end lh-sm d-none d-md-block">
                        <div class="fw-bold text-dark small">{{ Auth::user()->name }}</div>
                        @if(Auth::user()->is_head_admin)
                            <span class="badge bg-warning text-dark border border-warning-subtle mt-1" style="font-size: 0.68rem;">
                                <i class="fa-solid fa-crown text-danger me-1"></i>Quản trị viên chính
                            </span>
                        @else
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle mt-1" style="font-size: 0.68rem;">
                                {{ Auth::user()->roleInfo->name ?? Auth::user()->role }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="vr text-muted opacity-25 d-none d-md-block" style="height: 28px;"></div>

                <!-- 3. CỤM NÚT ĐỔI MẬT KHẨU / MÃ PIN / ĐĂNG XUẤT -->
                <div class="d-flex align-items-center gap-1 gap-md-2">
                    <a href="{{ url('/doi-mat-khau') }}" class="btn btn-light border btn-sm" title="Đổi mật khẩu">
                        <i class="fa-solid fa-key text-secondary"></i>
                    </a>

                    @if(Auth::user()->role === 'admin')
                        <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" title="Đổi mã PIN 6 số Admin"
                                data-bs-toggle="modal" data-bs-target="#changeAdminPinModal">
                            <i class="fa-solid fa-shield-halved"></i><span class="d-none d-sm-inline ms-1">Mã PIN</span>
                        </button>
                    @endif

                    <a href="{{ url('/dang-xuat') }}" class="btn btn-outline-danger btn-sm fw-semibold" title="Đăng xuất">
                        <i class="fa-solid fa-right-from-bracket"></i><span class="d-none d-sm-inline ms-1">Đăng xuất</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="p-3 p-md-4">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function markAllNotificationsRead() {
        fetch('{{ route('notifications.read') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        }).then(() => {
            document.getElementById('notifBadgeCount')?.remove();
            document.getElementById('notifHeaderCount')?.remove();
            document.querySelectorAll('.notif-dot').forEach(el => el.remove());
            document.querySelectorAll('#notifListBody a').forEach(el => el.classList.remove('bg-primary-subtle', 'bg-opacity-25'));
        });
    }
</script>
</body>

@if(Auth::check() && Auth::user()->role === 'admin')
<!-- MODAL ĐỔI MÃ PIN 6 SỐ CỦA ADMIN -->
<div class="modal fade" id="changeAdminPinModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.pin.update') }}" method="POST" class="modal-content bg-white shadow">
            @csrf
            <div class="modal-header bg-dark text-white">
                <h6 class="modal-title fw-bold">
                    <i class="fa-solid fa-shield-halved text-warning me-1"></i> Cài đặt / Đổi mã PIN 6 số Admin
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Xác minh danh tính bằng:</label>
                    <div class="d-flex gap-3">
                        @if(!empty(Auth::user()->admin_pin))
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="verify_method" id="verifyByPin" value="old_pin" checked onchange="toggleVerifyMethod()">
                                <label class="form-check-label small" for="verifyByPin">Mã PIN 6 số hiện tại</label>
                            </div>
                        @endif
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="verify_method" id="verifyByPass" value="password" {{ empty(Auth::user()->admin_pin) ? 'checked' : '' }} onchange="toggleVerifyMethod()">
                            <label class="form-check-label small" for="verifyByPass">Mật khẩu đăng nhập</label>
                        </div>
                    </div>
                </div>

                @if(!empty(Auth::user()->admin_pin))
                    <div class="mb-3" id="oldPinGroup">
                        <label class="form-label small fw-semibold">Mã PIN 6 số hiện tại <span class="text-danger">*</span></label>
                        <input type="password" name="current_pin" class="form-control text-center fw-bold"
                               maxlength="6" inputmode="numeric" pattern="\d{6}" placeholder="••••••" style="letter-spacing: 6px;">
                    </div>
                @endif

                <div class="mb-3 {{ !empty(Auth::user()->admin_pin) ? 'd-none' : '' }}" id="currentPassGroup">
                    <label class="form-label small fw-semibold">Mật khẩu đăng nhập hiện tại <span class="text-danger">*</span></label>
                    <input type="password" name="current_password" class="form-control" placeholder="Nhập mật khẩu tài khoản Admin...">
                </div>

                <hr>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-primary">Mã PIN mới (đúng 6 chữ số) <span class="text-danger">*</span></label>
                    <input type="password" name="new_pin" class="form-control text-center fw-bold border-primary"
                           maxlength="6" inputmode="numeric" pattern="\d{6}" placeholder="••••••" style="letter-spacing: 6px;" required>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold text-primary">Nhập lại mã PIN mới (6 chữ số) <span class="text-danger">*</span></label>
                    <input type="password" name="new_pin_confirmation" class="form-control text-center fw-bold border-primary"
                           maxlength="6" inputmode="numeric" pattern="\d{6}" placeholder="••••••" style="letter-spacing: 6px;" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">Lưu mã PIN mới</button>
            </div>
        </form>
    </div>
</div>
<script>
    function toggleVerifyMethod() {
        const byPass = document.getElementById('verifyByPass')?.checked;
        const oldPinGroup = document.getElementById('oldPinGroup');
        const passGroup = document.getElementById('currentPassGroup');
        if (oldPinGroup) oldPinGroup.classList.toggle('d-none', byPass);
        if (passGroup) passGroup.classList.toggle('d-none', !byPass);
    }
</script>
@endif
</html>