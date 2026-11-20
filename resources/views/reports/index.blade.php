@extends('layouts.app')

@section('title', 'Thống kê & Xuất báo cáo')
@section('page_title', 'Thống kê Tổng hợp & Xuất Báo cáo Đồ án')

@section('content')

@php
    $getUserCode = fn($u) => $u->student_code ?? $u->code ?? $u->user_code ?? '';
    $gradeBadgeColor = fn($letter) => match ($letter) {
        'A' => 'bg-success',
        'B+', 'B' => 'bg-primary',
        'C+', 'C' => 'bg-info text-dark',
        'D+', 'D' => 'bg-warning text-dark',
        'F' => 'bg-danger',
        default => 'bg-secondary',
    };
    $filterQuery = request()->only(['period_id', 'department_id', 'lecturer_id']);
@endphp

<!-- BỘ LỌC DỮ LIỆU & CỤM NÚT XUẤT BÁO CÁO -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form action="{{ route('reports.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-bold mb-1">Đợt đồ án / thực tập</label>
                <select name="period_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- Tất cả các đợt --</option>
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" {{ (string)$selectedPeriodId === (string)$p->id ? 'selected' : '' }}>
                            {{ $p->name }} ({{ $p->academic_year }})
                        </option>
                    @endforeach
                </select>
            </div>

            @if($user->role === 'admin')
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Khoa / Bộ môn</label>
                    <select name="department_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- Tất cả Bộ môn --</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ (string)$selectedDepartmentId === (string)$dept->id ? 'selected' : '' }}>
                                {{ $dept->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if(in_array($user->role, ['admin', 'department_head']))
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Giảng viên hướng dẫn</label>
                    <select name="lecturer_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- Tất cả Giảng viên --</option>
                        @foreach($lecturers as $gv)
                            <option value="{{ $gv->id }}" {{ (string)$selectedLecturerId === (string)$gv->id ? 'selected' : '' }}>
                                {{ ($gv->academic_rank ? $gv->academic_rank . ' ' : '') . $gv->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="col-md-3 d-flex gap-2">
                <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm" title="Đặt lại bộ lọc">
                    <i class="fa-solid fa-rotate-right me-1"></i> Đặt lại
                </a>

                <div class="dropdown flex-grow-1">
                    <button class="btn btn-success btn-sm fw-semibold dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">
                        <i class="fa-solid fa-file-export me-1"></i> Xuất báo cáo
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
                        <li class="dropdown-header fw-bold text-success">XUẤT FILE EXCEL (.XLS)</li>
                        <li>
                            <a class="dropdown-item" href="{{ route('reports.export-excel', array_merge($filterQuery, ['type' => 'grades'])) }}">
                                <i class="fa-solid fa-file-excel text-success me-2"></i> Bảng điểm tổng kết đợt
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('reports.export-excel', array_merge($filterQuery, ['type' => 'topics'])) }}">
                                <i class="fa-solid fa-file-excel text-success me-2"></i> Danh sách Đề tài & Nhóm SV
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('reports.export-excel', array_merge($filterQuery, ['type' => 'progress'])) }}">
                                <i class="fa-solid fa-file-excel text-success me-2"></i> Báo cáo Tiến độ thực hiện
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li class="dropdown-header fw-bold text-danger">IN / XUẤT PDF CHÍNH THỨC (A4)</li>
                        <li>
                            <a class="dropdown-item" target="_blank" href="{{ route('reports.print', array_merge($filterQuery, ['type' => 'grades'])) }}">
                                <i class="fa-solid fa-file-pdf text-danger me-2"></i> In Bảng điểm tổng kết (PDF)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" target="_blank" href="{{ route('reports.print', array_merge($filterQuery, ['type' => 'topics'])) }}">
                                <i class="fa-solid fa-file-pdf text-danger me-2"></i> In Danh sách Đề tài & Nhóm (PDF)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" target="_blank" href="{{ route('reports.print', array_merge($filterQuery, ['type' => 'progress'])) }}">
                                <i class="fa-solid fa-file-pdf text-danger me-2"></i> In Báo cáo Tiến độ (PDF)
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- 4 THẺ CHỈ SỐ KPI TỔNG QUAN -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted fw-semibold text-uppercase">Đề tài đã duyệt</div>
                        <div class="fs-3 fw-bold text-dark mt-1">
                            {{ $kpis['approved_topics'] }} <span class="fs-6 text-muted fw-normal">/ {{ $kpis['total_topics'] }}</span>
                        </div>
                        <div class="small text-muted mt-1">Chờ duyệt: {{ $kpis['pending_topics'] }} đề tài</div>
                    </div>
                    <div class="bg-primary-subtle text-primary rounded-circle p-3">
                        <i class="fa-solid fa-book-open fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted fw-semibold text-uppercase">Nhóm & Sinh viên</div>
                        <div class="fs-3 fw-bold text-dark mt-1">
                            {{ $kpis['total_students'] }} <span class="fs-6 text-muted fw-normal">SV</span>
                        </div>
                        <div class="small text-muted mt-1">Thuộc {{ $kpis['total_groups'] }} nhóm thực hiện</div>
                    </div>
                    <div class="bg-info-subtle text-info rounded-circle p-3">
                        <i class="fa-solid fa-users fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted fw-semibold text-uppercase">Tiến độ trung bình</div>
                        <div class="fs-3 fw-bold text-dark mt-1">{{ $kpis['avg_progress'] }}%</div>
                        <div class="progress mt-2" style="height: 6px;">
                            <div class="progress-bar bg-warning" style="width: {{ $kpis['avg_progress'] }}%"></div>
                        </div>
                    </div>
                    <div class="bg-warning-subtle text-warning rounded-circle p-3">
                        <i class="fa-solid fa-bars-progress fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small text-muted fw-semibold text-uppercase">Tỷ lệ Đạt / Điểm TB</div>
                        <div class="fs-3 fw-bold text-success mt-1">
                            {{ $kpis['pass_rate'] }}% <span class="fs-6 text-primary">({{ number_format($kpis['avg_score'], 2) }})</span>
                        </div>
                        <div class="small text-muted mt-1">Đã chấm: {{ $kpis['graded_students'] }}/{{ $kpis['total_students'] }} SV</div>
                    </div>
                    <div class="bg-success-subtle text-success rounded-circle p-3">
                        <i class="fa-solid fa-award fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 2 BIỂU ĐỒ TRỰC QUAN -->
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 fw-bold small text-uppercase text-primary">
                <i class="fa-solid fa-chart-column me-1"></i> Phổ điểm Sinh viên (Hệ tín chỉ)
            </div>
            <div class="card-body">
                <canvas id="gradeChart" height="125"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 fw-bold small text-uppercase text-primary">
                <i class="fa-solid fa-chart-pie me-1"></i> Phân bố Tiến độ các nhóm
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <div style="max-width: 280px; width: 100%;">
                    <canvas id="progressChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- BẢNG THỐNG KÊ THEO GIẢNG VIÊN HƯỚNG DẪN -->
@if(in_array($user->role, ['admin', 'department_head']))
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 fw-bold small text-uppercase text-dark">
            <i class="fa-solid fa-chalkboard-user text-primary me-1"></i> Thống kê khối lượng & kết quả theo Giảng viên hướng dẫn
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small text-center">
                    <thead class="table-light text-uppercase">
                        <tr>
                            <th class="text-start ps-3">Giảng viên hướng dẫn</th>
                            <th>Đề tài duyệt / Tạo</th>
                            <th>Số nhóm nhận</th>
                            <th>Tổng SV</th>
                            <th>Tiến độ TB</th>
                            <th>SV đã chấm</th>
                            <th>Điểm TB (Hệ 10)</th>
                            <th>Tỷ lệ Đạt</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lecturerStats as $st)
                            @php
                                $gv = $st['lecturer'];
                                $gvAvgProg = $st['groups_count'] > 0 ? round($st['progress_sum'] / $st['groups_count'], 1) : 0;
                                $gvAvgScore = $st['graded_count'] > 0 ? round($st['score_sum'] / $st['graded_count'], 2) : 0;
                                $gvPassRate = $st['graded_count'] > 0 ? round(($st['passed_count'] / $st['graded_count']) * 100, 1) : 0;
                            @endphp
                            <tr>
                                <td class="text-start ps-3 fw-semibold">
                                    {{ ($gv->academic_rank ?? '') ? $gv->academic_rank . ' ' : '' }}{{ $gv->name ?? 'Chưa xác định' }}
                                </td>
                                <td><span class="badge bg-primary-subtle text-primary">{{ $st['approved_topics'] }}</span> / {{ $st['topics_count'] }}</td>
                                <td class="fw-bold">{{ $st['groups_count'] }}</td>
                                <td>{{ $st['students_count'] }}</td>
                                <td>
                                    <span class="fw-semibold">{{ $gvAvgProg }}%</span>
                                </td>
                                <td>{{ $st['graded_count'] }} / {{ $st['students_count'] }}</td>
                                <td class="fw-bold text-primary">{{ $st['graded_count'] > 0 ? number_format($gvAvgScore, 2) : '---' }}</td>
                                <td>
                                    @if($st['graded_count'] > 0)
                                        <span class="badge {{ $gvPassRate >= 80 ? 'bg-success' : 'bg-warning text-dark' }}">{{ $gvPassRate }}%</span>
                                    @else
                                        <span class="text-muted">---</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-3 text-muted">Chưa có dữ liệu thống kê trong đợt này.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif

<!-- 3 TABS XEM TRƯỚC DỮ LIỆU BÁO CÁO CHI TIẾT -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white pt-3 pb-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <ul class="nav nav-tabs border-bottom-0 fw-semibold small" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#rep-grades" type="button">
                    <i class="fa-solid fa-award me-1"></i> Bảng điểm tổng kết ({{ $gradedRows->count() }} SV)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#rep-topics" type="button">
                    <i class="fa-solid fa-folder-tree me-1"></i> Đề tài & Nhóm SV ({{ $registrations->count() }} nhóm)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#rep-progress" type="button">
                    <i class="fa-solid fa-list-check me-1"></i> Tổng hợp tiến độ ({{ $registrations->count() }} nhóm)
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body p-0 tab-content">
        <!-- TAB 1: BẢNG ĐIỂM TỔNG KẾT -->
        <div class="tab-pane fade show active" id="rep-grades">
            <div class="p-2 px-3 bg-light border-bottom d-flex justify-content-end gap-2">
                <a href="{{ route('reports.export-excel', array_merge($filterQuery, ['type' => 'grades'])) }}" class="btn btn-success btn-sm">
                    <i class="fa-solid fa-file-excel me-1"></i> Xuất Excel Bảng điểm
                </a>
                <a href="{{ route('reports.print', array_merge($filterQuery, ['type' => 'grades'])) }}" target="_blank" class="btn btn-outline-danger btn-sm">
                    <i class="fa-solid fa-print me-1"></i> In / PDF Bảng điểm
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small text-center">
                    <thead class="table-light text-uppercase">
                        <tr>
                            <th class="ps-3">STT</th>
                            <th class="text-start">Sinh viên</th>
                            <th class="text-start">Đề tài & GVHD</th>
                            <th>GVHD</th>
                            <th>Phản biện</th>
                            <th>Hội đồng</th>
                            <th class="bg-primary-subtle">Hệ 10</th>
                            <th class="bg-primary-subtle">Hệ 4.0</th>
                            <th class="bg-primary-subtle">Chữ</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($gradedRows as $idx => $row)
                            @php
                                $reg = $row['registration'];
                                $st = $row['student'];
                                $g = $row['grade'];
                                $gpa4 = $g ? \App\Models\ProjectGrade::toGpa4((float)$g->total_score) : null;
                            @endphp
                            <tr>
                                <td class="ps-3">{{ $idx + 1 }}</td>
                                <td class="text-start">
                                    <div class="fw-bold text-dark">{{ $st->name }}</div>
                                    <div class="text-muted">{{ $getUserCode($st) ?: $st->email }}</div>
                                </td>
                                <td class="text-start" style="max-width: 280px;">
                                    <span class="badge bg-primary">{{ $reg->topic->code }}</span>
                                    <span class="fw-semibold text-dark">{{ $reg->topic->title }}</span>
                                    <div class="text-muted">GVHD: {{ $reg->topic->lecturer->name ?? '' }}</div>
                                </td>
                                <td>{{ $g && $g->advisor_score !== null ? number_format($g->advisor_score, 2) : '-' }}</td>
                                <td>{{ $g && $g->reviewer_score !== null ? number_format($g->reviewer_score, 2) : '-' }}</td>
                                <td>{{ $g && $g->council_score !== null ? number_format($g->council_score, 2) : '-' }}</td>
                                <td class="fw-bold text-primary bg-primary-subtle">{{ $g ? number_format($g->total_score, 2) : '---' }}</td>
                                <td class="fw-bold bg-primary-subtle">{{ $g ? number_format($gpa4, 1) : '---' }}</td>
                                <td class="bg-primary-subtle">
                                    @if($g)
                                        <span class="badge {{ $gradeBadgeColor($g->letter_grade) }}">{{ $g->letter_grade }}</span>
                                    @else
                                        ---
                                    @endif
                                </td>
                                <td>
                                    @if(!$g)
                                        <span class="badge bg-secondary-subtle text-secondary">Chưa chấm</span>
                                    @elseif($g->status === 'approved')
                                        <span class="badge bg-success-subtle text-success">Đã công bố</span>
                                    @else
                                        <span class="badge bg-warning-subtle text-dark">Chờ duyệt</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="py-4 text-muted">Chưa có sinh viên nào trong danh sách.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: DANH SÁCH ĐỀ TÀI & NHÓM SV -->
        <div class="tab-pane fade" id="rep-topics">
            <div class="p-2 px-3 bg-light border-bottom d-flex justify-content-end gap-2">
                <a href="{{ route('reports.export-excel', array_merge($filterQuery, ['type' => 'topics'])) }}" class="btn btn-success btn-sm">
                    <i class="fa-solid fa-file-excel me-1"></i> Xuất Excel Danh sách Đề tài
                </a>
                <a href="{{ route('reports.print', array_merge($filterQuery, ['type' => 'topics'])) }}" target="_blank" class="btn btn-outline-danger btn-sm">
                    <i class="fa-solid fa-print me-1"></i> In / PDF Danh sách Đề tài
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-uppercase">
                        <tr>
                            <th class="ps-3">STT</th>
                            <th>Mã ĐT</th>
                            <th>Tên đề tài</th>
                            <th>Giảng viên hướng dẫn</th>
                            <th>Sinh viên thực hiện</th>
                            <th class="text-center">SL SV</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($registrations as $idx => $reg)
                            <tr>
                                <td class="ps-3">{{ $idx + 1 }}</td>
                                <td class="fw-bold text-primary">{{ $reg->topic->code }}</td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $reg->topic->title }}</div>
                                    <div class="text-muted">{{ $reg->topic->department->name ?? '' }}</div>
                                </td>
                                <td>{{ ($reg->topic->lecturer->academic_rank ?? '') . ' ' . ($reg->topic->lecturer->name ?? '') }}</td>
                                <td>
                                    @foreach($reg->acceptedMembers as $m)
                                        <div>
                                            • <strong>{{ $m->name }}</strong>
                                            @if($getUserCode($m)) <span class="text-muted">({{ $getUserCode($m) }})</span> @endif
                                            @if($m->id === $reg->leader_id) <span class="badge bg-primary-subtle text-primary">Nhóm trưởng</span> @endif
                                        </div>
                                    @endforeach
                                </td>
                                <td class="text-center">{{ $reg->acceptedMembers->count() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-4 text-muted">Chưa có nhóm thực hiện nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 3: TỔNG HỢP TIẾN ĐỘ -->
        <div class="tab-pane fade" id="rep-progress">
            <div class="p-2 px-3 bg-light border-bottom d-flex justify-content-end gap-2">
                <a href="{{ route('reports.export-excel', array_merge($filterQuery, ['type' => 'progress'])) }}" class="btn btn-success btn-sm">
                    <i class="fa-solid fa-file-excel me-1"></i> Xuất Excel Tiến độ
                </a>
                <a href="{{ route('reports.print', array_merge($filterQuery, ['type' => 'progress'])) }}" target="_blank" class="btn btn-outline-danger btn-sm">
                    <i class="fa-solid fa-print me-1"></i> In / PDF Tiến độ
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-uppercase">
                        <tr>
                            <th class="ps-3">STT</th>
                            <th>Đề tài</th>
                            <th>GVHD</th>
                            <th>Thành viên nhóm</th>
                            <th style="width: 220px;">Tiến độ hoàn thành</th>
                            <th class="text-center">Đánh giá</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($registrations as $idx => $reg)
                            @php $prog = (int) ($reg->current_progress ?? 0); @endphp
                            <tr>
                                <td class="ps-3">{{ $idx + 1 }}</td>
                                <td>
                                    <span class="badge bg-primary">{{ $reg->topic->code }}</span>
                                    <span class="fw-semibold">{{ $reg->topic->title }}</span>
                                </td>
                                <td>{{ $reg->topic->lecturer->name ?? '' }}</td>
                                <td>{{ $reg->acceptedMembers->pluck('name')->join(', ') }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 8px;">
                                            <div class="progress-bar {{ $prog >= 80 ? 'bg-success' : ($prog >= 50 ? 'bg-primary' : 'bg-warning') }}"
                                                 style="width: {{ $prog }}%"></div>
                                        </div>
                                        <span class="fw-bold">{{ $prog }}%</span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    @if($prog >= 80)
                                        <span class="badge bg-success-subtle text-success">Đạt tiến độ</span>
                                    @elseif($prog >= 40)
                                        <span class="badge bg-primary-subtle text-primary">Đang triển khai</span>
                                    @else
                                        <span class="badge bg-warning-subtle text-dark">Cần đôn đốc</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-4 text-muted">Chưa có dữ liệu tiến độ.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const gradeLabels = @json(array_keys($gradeDistribution));
    const gradeValues = @json(array_values($gradeDistribution));

    new Chart(document.getElementById('gradeChart'), {
        type: 'bar',
        data: {
            labels: gradeLabels,
            datasets: [{
                label: 'Số lượng sinh viên',
                data: gradeValues,
                backgroundColor: [
                    '#198754', '#0d6efd', '#3b82f6', '#0dcaf0',
                    '#38bdf8', '#ffc107', '#fd7e14', '#dc3545'
                ],
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } }
            }
        }
    });

    const progData = [
        {{ $progressBuckets['not_started'] }},
        {{ $progressBuckets['in_progress'] }},
        {{ $progressBuckets['good'] }},
        {{ $progressBuckets['completed'] }}
    ];

    new Chart(document.getElementById('progressChart'), {
        type: 'doughnut',
        data: {
            labels: ['Chưa nộp (0%)', 'Dưới 50%', 'Khá (50% - 79%)', 'Hoàn thành (80% - 100%)'],
            datasets: [{
                data: progData,
                backgroundColor: ['#adb5bd', '#ffc107', '#0d6efd', '#198754']
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
            }
        }
    });
</script>
@endsection