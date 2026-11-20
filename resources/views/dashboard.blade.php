@extends('layouts.app')

@section('title', 'Trang tổng quan')
@section('page_title', 'Trang tổng quan Hệ thống')

@section('content')

@php
    $hour = (int) date('H');
    $greeting = $hour < 12 ? 'Chào buổi sáng' : ($hour < 18 ? 'Chào buổi chiều' : 'Chào buổi tối');

    $roleBadge = match ($role) {
        'admin'           => ['label' => 'Quản trị viên Hệ thống', 'bg' => 'bg-danger'],
        'department_head' => ['label' => 'Đại diện Quản lý Bộ môn', 'bg' => 'bg-warning text-dark'],
        'lecturer'        => ['label' => 'Giảng viên Hướng dẫn', 'bg' => 'bg-info text-dark'],
        default           => ['label' => 'Sinh viên Thực hiện Đồ án', 'bg' => 'bg-success'],
    };

    $daysOfWeek = ['Chủ nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
    $todayText = $daysOfWeek[(int) date('w')] . ', ngày ' . date('d/m/Y');
@endphp

<style>
    .dash-hero {
        background: linear-gradient(135deg, #0d2c54 0%, #1d4ed8 60%, #2563eb 100%);
        border-radius: 16px;
        position: relative;
        overflow: hidden;
    }
    .dash-hero::after {
        content: "";
        position: absolute;
        right: -40px;
        top: -40px;
        width: 220px;
        height: 220px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.08);
        pointer-events: none;
    }
    .kpi-card {
        border-radius: 14px;
        transition: all 0.2s ease;
    }
    .kpi-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 0.5rem 1.25rem rgba(13, 44, 84, 0.12) !important;
    }
    .quick-tile {
        border-radius: 12px;
        transition: all 0.18s ease;
    }
    .quick-tile:hover {
        background-color: #f0f5ff !important;
        border-color: #0d6efd !important;
        transform: translateY(-2px);
    }
</style>

<!-- 1. BANNER CHÀO MỪNG & THÔNG TIN ĐỢT HIỆN TẠI -->
<div class="dash-hero text-white p-4 mb-4 shadow-sm">
    <div class="row align-items-center g-3">
        <div class="col-lg-7">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge {{ $roleBadge['bg'] }} px-3 py-1 fw-semibold">{{ $roleBadge['label'] }}</span>
                <span class="small text-white-50"><i class="fa-regular fa-calendar me-1"></i> {{ $todayText }}</span>
            </div>
            <h3 class="fw-bold mb-1">{{ $greeting }}, {{ $user->name }}!</h3>
            <p class="mb-0 text-white-50 small">
                Hệ thống Quản lý Đồ án & Thực tập Tốt nghiệp — Trường Đại học Kỹ thuật - Công nghệ Cần Thơ (CTUT).
            </p>
        </div>

        <div class="col-lg-5 text-lg-end">
            @php
                $periodsList = $activePeriods ?? (isset($currentPeriod) && $currentPeriod ? collect([$currentPeriod]) : collect());
            @endphp
            <div class="d-inline-block text-start bg-white bg-opacity-10 border border-white border-opacity-25 rounded-3 px-3 py-2" style="max-width: 100%;">
                <div class="d-flex align-items-center justify-content-between gap-3 mb-1">
                    <span class="small text-white-50">Đợt đang triển khai</span>
                    @if($periodsList->count() > 0)
                        <span class="badge bg-warning text-dark rounded-pill" style="font-size: 0.7rem;">
                            {{ $periodsList->count() }} đợt
                        </span>
                    @endif
                </div>

                @forelse($periodsList as $p)
                    @php
                        $showYear = !empty($p->academic_year) && !str_contains($p->name, (string) $p->academic_year);
                    @endphp
                    <div class="fw-semibold text-white small {{ $loop->last ? '' : 'mb-1' }}">
                        <i class="fa-solid fa-circle-dot me-1 text-warning" style="font-size: 0.7rem;"></i>
                        {{ $p->name }}{{ $showYear ? ' (' . $p->academic_year . ')' : '' }}
                    </div>
                @empty
                    <div class="fw-semibold text-white-50 small">
                        Hiện chưa có đợt đồ án nào đang mở
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- 2. 4 THẺ CHỈ SỐ KPI ĐỘNG THEO VAI TRÒ -->
<div class="row g-3 mb-4">
    @foreach($kpis as $kpi)
        <div class="col-6 col-xl-3">
            <a href="{{ $kpi['url'] }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 kpi-card border-start border-4 border-{{ $kpi['color'] }}">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="small text-muted fw-semibold text-uppercase">{{ $kpi['label'] }}</div>
                                <div class="fs-3 fw-bold text-dark my-1">{{ $kpi['value'] }}</div>
                                <div class="small text-muted">{{ $kpi['sub'] }}</div>
                            </div>
                            <div class="bg-{{ $kpi['color'] }}-subtle text-{{ $kpi['color'] }} rounded-3 p-3 flex-shrink-0">
                                <i class="fa-solid {{ $kpi['icon'] }} fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="row g-4">
    <!-- CỘT TRÁI (8 CỘT): VIỆC CẦN XỬ LÝ & KHÔNG GIAN LÀM VIỆC THEO VAI TRÒ -->
    <div class="col-lg-8">
        <!-- KHỐI VIỆC CẦN XỬ LÝ NGAY -->
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-bolt text-warning me-2"></i> Việc cần xử lý & Nhắc nhở hôm nay
                </h6>
                <span class="badge bg-primary-subtle text-primary">{{ count($actionItems) }} mục</span>
            </div>
            <div class="card-body p-0">
                @forelse($actionItems as $item)
                    <a href="{{ $item['url'] }}" class="d-flex justify-content-between align-items-center gap-3 p-3 text-decoration-none border-bottom hover-bg">
                        <div class="d-flex align-items-start gap-3">
                            <span class="badge bg-{{ $item['color'] }} mt-1 px-2 py-1">{{ $item['badge'] }}</span>
                            <div>
                                <div class="fw-bold text-dark small">{{ $item['title'] }}</div>
                                <div class="text-muted small">{{ $item['desc'] }}</div>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-muted small"></i>
                    </a>
                @empty
                    <div class="text-center py-4 text-muted small">
                        <i class="fa-solid fa-circle-check text-success fs-4 d-block mb-1"></i>
                        Tuyệt vời! Bạn không có đầu việc tồn đọng nào cần xử lý gấp.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- KHỐI CHI TIẾT ĐẶC THÙ TỪNG VAI TRÒ -->
        @if($role === 'student')
            <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-primary">
                        <i class="fa-solid fa-graduation-cap me-2"></i> Đề tài Đồ án của tôi
                    </h6>
                    @if($activeReg)
                        <span class="badge bg-success">Đang thực hiện</span>
                    @endif
                </div>
                <div class="card-body">
                    @if($activeReg)
                        <div class="p-3 bg-light rounded-3 border mb-3">
                            <span class="badge bg-primary mb-1">{{ $activeReg->topic->code }}</span>
                            <h6 class="fw-bold text-dark mb-1">{{ $activeReg->topic->title }}</h6>
                            <div class="small text-muted">
                                GVHD: <strong>{{ ($activeReg->topic->lecturer->academic_rank ?? '') . ' ' . ($activeReg->topic->lecturer->name ?? '') }}</strong>
                                • Bộ môn: <strong>{{ $activeReg->topic->department->name ?? '' }}</strong>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between small fw-semibold mb-1">
                                <span>Tiến độ thực hiện hiện tại</span>
                                <span class="text-primary">{{ $progress }}%</span>
                            </div>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-primary" style="width: {{ $progress }}%"></div>
                            </div>
                        </div>

                        <div class="small">
                            <strong>Thành viên nhóm:</strong>
                            {{ $activeReg->acceptedMembers->pluck('name')->join(', ') }}
                        </div>
                    @elseif($pendingReg)
                        <div class="alert alert-warning small mb-0">
                            <strong>Đơn đăng ký của bạn đang chờ xử lý:</strong> Đề tài [{{ $pendingReg->topic->code }}] {{ $pendingReg->topic->title }}.
                            Hãy kiểm tra trạng thái xác nhận của thành viên nhóm hoặc chờ Giảng viên phê duyệt.
                        </div>
                    @else
                        <div class="text-center py-3">
                            <p class="text-muted small mb-2">Bạn chưa có đề tài đồ án chính thức nào trong đợt này.</p>
                            <a href="{{ route('student.topics.index') }}" class="btn btn-primary btn-sm fw-semibold">
                                <i class="fa-solid fa-magnifying-glass me-1"></i> Xem danh sách đề tài & Đăng ký
                            </a>
                        </div>
                    @endif
                </div>
            </div>

        @elseif($role === 'lecturer')
            <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-primary">
                        <i class="fa-solid fa-people-arrows me-2"></i> Tiến độ các nhóm tôi đang hướng dẫn
                    </h6>
                    <a href="{{ route('lecturer.progress.index') }}" class="small text-decoration-none fw-semibold">Xem chi tiết →</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Đề tài</th>
                                    <th>Sinh viên</th>
                                    <th style="width: 170px;">Tiến độ</th>
                                    <th class="text-center">Điểm</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($advisingGroups->take(5) as $g)
                                    @php
                                        $prog = (int) ($g->current_progress ?? 0);
                                        $firstGrade = $g->grades->first();
                                    @endphp
                                    <tr>
                                        <td class="ps-3">
                                            <span class="badge bg-primary">{{ $g->topic->code }}</span>
                                            <div class="fw-semibold text-dark">{{ \Illuminate\Support\Str::limit($g->topic->title, 45) }}</div>
                                        </td>
                                        <td>{{ $g->acceptedMembers->pluck('name')->join(', ') }}</td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress flex-grow-1" style="height: 6px;">
                                                    <div class="progress-bar bg-primary" style="width: {{ $prog }}%"></div>
                                                </div>
                                                <span class="fw-bold">{{ $prog }}%</span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            @if(!$firstGrade)
                                                <span class="badge bg-secondary-subtle text-secondary">Chưa chấm</span>
                                            @elseif($firstGrade->status === 'approved')
                                                <span class="badge bg-success">Đã công bố</span>
                                            @else
                                                <span class="badge bg-warning text-dark">Chờ duyệt</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center py-4 text-muted">Chưa có nhóm sinh viên nào được nhận hướng dẫn.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        @elseif($role === 'department_head')
            <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-primary">
                        <i class="fa-solid fa-clipboard-list me-2"></i> Đề tài mới chờ Bộ môn phê duyệt
                    </h6>
                    <a href="{{ route('department.topics.index') }}" class="small text-decoration-none fw-semibold">Duyệt tất cả →</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Mã ĐT</th>
                                    <th>Tên đề tài</th>
                                    <th>Giảng viên đề xuất</th>
                                    <th class="text-end pe-3">Xử lý</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pendingTopicsList as $t)
                                    <tr>
                                        <td class="ps-3 fw-bold text-primary">{{ $t->code }}</td>
                                        <td class="fw-semibold text-dark">{{ \Illuminate\Support\Str::limit($t->title, 50) }}</td>
                                        <td>{{ $t->lecturer->name ?? '' }}</td>
                                        <td class="text-end pe-3">
                                            <a href="{{ route('department.topics.index', ['status' => 'pending']) }}" class="btn btn-outline-primary btn-sm py-0 px-2">
                                                Xem & Duyệt
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center py-4 text-muted">Không có đề tài nào đang chờ phê duyệt.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        @else
            <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0 text-primary">
                        <i class="fa-solid fa-shield-halved me-2"></i> Phân bổ Tài khoản theo Vai trò Hệ thống
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row g-3 text-center">
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="fs-4 fw-bold text-success">{{ $userRoleStats['student'] }}</div>
                                <div class="small text-muted fw-semibold">Sinh viên</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="fs-4 fw-bold text-primary">{{ $userRoleStats['lecturer'] }}</div>
                                <div class="small text-muted fw-semibold">Giảng viên</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="fs-4 fw-bold text-warning">{{ $userRoleStats['department_head'] }}</div>
                                <div class="small text-muted fw-semibold">Quản lý Bộ môn</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="fs-4 fw-bold text-danger">{{ $userRoleStats['admin'] }}</div>
                                <div class="small text-muted fw-semibold">Quản trị viên</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- CỘT PHẢI (4 CỘT): LỐI TẮT CHỨC NĂNG & NHẬT KÝ HOẠT ĐỘNG THẬT -->
    <div class="col-lg-4">
        <!-- LỐI TẮT TRUY CẬP NHANH -->
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-grid-2 text-primary me-2"></i> Truy cập nhanh
                </h6>
            </div>
            <div class="card-body">
                <div class="row g-2 small fw-semibold text-center">
                    @if($user->hasPermission('topics.manage'))
                        <div class="col-6">
                            <a href="{{ route('lecturer.topics.index') }}" class="d-block p-3 border bg-white text-dark text-decoration-none quick-tile">
                                <i class="fa-solid fa-lightbulb text-primary fs-5 d-block mb-1"></i> Đề xuất đề tài
                            </a>
                        </div>
                    @endif
                    @if($user->hasPermission('topics.approve'))
                        <div class="col-6">
                            <a href="{{ route('department.topics.index') }}" class="d-block p-3 border bg-white text-dark text-decoration-none quick-tile">
                                <i class="fa-solid fa-check-double text-success fs-5 d-block mb-1"></i> Duyệt đề tài
                            </a>
                        </div>
                    @endif
                    @if($user->hasPermission('topic.register'))
                        <div class="col-6">
                            <a href="{{ route('student.topics.index') }}" class="d-block p-3 border bg-white text-dark text-decoration-none quick-tile">
                                <i class="fa-solid fa-list-check text-primary fs-5 d-block mb-1"></i> Đăng ký đề tài
                            </a>
                        </div>
                    @endif
                    @if($user->hasPermission('progress.student'))
                        <div class="col-6">
                            <a href="{{ route('student.progress.index') }}" class="d-block p-3 border bg-white text-dark text-decoration-none quick-tile">
                                <i class="fa-solid fa-cloud-arrow-up text-info fs-5 d-block mb-1"></i> Nộp tiến độ
                            </a>
                        </div>
                    @endif
                    @if($user->hasPermission('progress.monitor'))
                        <div class="col-6">
                            <a href="{{ route('lecturer.progress.index') }}" class="d-block p-3 border bg-white text-dark text-decoration-none quick-tile">
                                <i class="fa-solid fa-bars-progress text-info fs-5 d-block mb-1"></i> Theo dõi tiến độ
                            </a>
                        </div>
                    @endif
                    @if($user->hasPermission('grading.score'))
                        <div class="col-6">
                            <a href="{{ route('grading.lecturer') }}" class="d-block p-3 border bg-white text-dark text-decoration-none quick-tile">
                                <i class="fa-solid fa-star-half-stroke text-warning fs-5 d-block mb-1"></i> Chấm điểm
                            </a>
                        </div>
                    @endif
                    @if($user->hasPermission('grading.approve'))
                        <div class="col-6">
                            <a href="{{ route('grading.department') }}" class="d-block p-3 border bg-white text-dark text-decoration-none quick-tile">
                                <i class="fa-solid fa-stamp text-danger fs-5 d-block mb-1"></i> Duyệt bảng điểm
                            </a>
                        </div>
                    @endif
                    @if($user->hasPermission('grading.view'))
                        <div class="col-6">
                            <a href="{{ route('grading.student') }}" class="d-block p-3 border bg-white text-dark text-decoration-none quick-tile">
                                <i class="fa-solid fa-award text-success fs-5 d-block mb-1"></i> Xem điểm đồ án
                            </a>
                        </div>
                    @endif
                    @if($user->hasPermission('reports.view'))
                        <div class="col-6">
                            <a href="{{ route('reports.index') }}" class="d-block p-3 border bg-white text-dark text-decoration-none quick-tile">
                                <i class="fa-solid fa-chart-pie text-primary fs-5 d-block mb-1"></i> Xuất báo cáo
                            </a>
                        </div>
                    @endif
                    @if($user->hasPermission('admin.users'))
                        <div class="col-6">
                            <a href="{{ route('admin.users.index') }}" class="d-block p-3 border bg-white text-dark text-decoration-none quick-tile">
                                <i class="fa-solid fa-users-gear text-secondary fs-5 d-block mb-1"></i> Người dùng
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- NHẬT KÝ HOẠT ĐỘNG GẦN ĐÂY (DỮ LIỆU THẬT) -->
        <div class="card border-0 shadow-sm" style="border-radius: 14px;">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i> Hoạt động gần đây
                </h6>
            </div>
            <div class="card-body">
                @forelse($activities as $act)
                    <div class="d-flex align-items-start gap-3 {{ $loop->last ? '' : 'pb-3 mb-3 border-bottom' }}">
                        <div class="bg-{{ $act['color'] }}-subtle text-{{ $act['color'] }} rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 36px; height: 36px;">
                            <i class="fa-solid {{ $act['icon'] }} small"></i>
                        </div>
                        <div class="small">
                            <a href="{{ $act['url'] }}" class="fw-bold text-dark text-decoration-none d-block">
                                {{ $act['title'] }}
                            </a>
                            <div class="text-muted">{{ \Illuminate\Support\Str::limit($act['desc'], 65) }}</div>
                            <span class="text-muted" style="font-size: 0.75rem;">
                                <i class="fa-regular fa-clock me-1"></i> {{ \Carbon\Carbon::parse($act['time'])->locale('vi')->diffForHumans() }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-3 text-muted small">
                        Chưa có hoạt động nào được ghi nhận gần đây.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection