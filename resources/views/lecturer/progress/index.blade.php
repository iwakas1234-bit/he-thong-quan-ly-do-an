@extends('layouts.app')

@section('title', 'Theo dõi tiến độ SV')
@section('page_title', 'Theo dõi & Đánh giá Tiến độ Sinh viên')

@section('content')

@php
    $fileIcon = function ($filename) {
        $ext = strtolower(pathinfo($filename ?? '', PATHINFO_EXTENSION));
        return match ($ext) {
            'php' => 'fa-brands fa-php text-primary',
            'doc', 'docx' => 'fa-solid fa-file-word text-primary',
            'pdf' => 'fa-solid fa-file-pdf text-danger',
            'zip', 'rar', '7z' => 'fa-solid fa-file-zipper text-warning',
            'ppt', 'pptx' => 'fa-solid fa-file-powerpoint text-danger',
            default => 'fa-solid fa-file-lines text-secondary',
        };
    };
    $getUserCode = fn($u) => $u->student_code ?? $u->code ?? $u->user_code ?? '';
@endphp

@if($errors->any())
    <div class="alert alert-danger small py-2">
        <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $errors->first() }}
    </div>
@endif

<!-- THANH CÔNG CỤ TRÊN CÙNG -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <div class="row g-2 align-items-center">
            <div class="col-lg-5">
                <span class="badge bg-primary me-1">Đang hướng dẫn: {{ $groups->count() }} nhóm</span>
                @if($pendingReportsCount > 0)
                    <span class="badge bg-warning text-dark">
                        <i class="fa-solid fa-bell me-1"></i> {{ $pendingReportsCount }} báo cáo chờ duyệt
                    </span>
                @else
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Đã duyệt hết báo cáo mới</span>
                @endif
            </div>
            <div class="col-lg-7">
                <form action="{{ route('lecturer.progress.index') }}" method="GET" class="row g-2 justify-content-lg-end">
                    <div class="col-md-3">
                        <select name="period_id" class="form-select form-select-sm">
                            <option value="">-- Đợt đồ án --</option>
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}" {{ request('period_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control form-control-sm"
                               value="{{ request('search') }}" placeholder="Tìm SV, mã hoặc tên ĐT...">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-outline-primary btn-sm w-100">
                            <i class="fa-solid fa-magnifying-glass"></i> Lọc
                        </button>
                    </div>
                    <div class="col-md-3">
                        <button type="button" class="btn btn-primary btn-sm w-100 fw-semibold" data-bs-toggle="modal" data-bs-target="#createMilestoneModal">
                            <i class="fa-solid fa-calendar-plus me-1"></i> Tạo mốc nộp bài
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- KHỐI QUẢN LÝ CÁC MỐC TIẾN ĐỘ ĐÃ GIAO CHO SINH VIÊN -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
        <span class="fw-bold text-primary small text-uppercase">
            <i class="fa-solid fa-flag-checkered me-1"></i> Lộ trình & Các mốc nộp bài đã giao ({{ $milestones->count() }} mốc)
        </span>
    </div>
    <div class="card-body p-0">
        @if($milestones->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Tên mốc / Giai đoạn</th>
                            <th>Phạm vi áp dụng</th>
                            <th class="text-center">Mốc %</th>
                            <th>Hạn chót (Deadline)</th>
                            <th class="text-end pe-3" style="width: 110px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($milestones as $ms)
                            @php
                                $isOverdue = $ms->deadline && $ms->deadline->isPast();
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark">{{ $ms->title }}</div>
                                    @if($ms->description)
                                        <div class="text-muted text-truncate" style="max-width: 380px;">{{ $ms->description }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($ms->topic_registration_id && $ms->registration)
                                        <span class="badge bg-info-subtle text-dark border">
                                            Riêng nhóm [{{ $ms->registration->topic->code ?? '' }}]
                                        </span>
                                    @else
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                            Tất cả nhóm ({{ $ms->period->name ?? '' }})
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center fw-bold text-success">{{ $ms->target_percent }}%</td>
                                <td>
                                    @if($ms->deadline)
                                        <span class="{{ $isOverdue ? 'text-danger fw-semibold' : 'text-dark' }}">
                                            <i class="fa-regular fa-clock me-1"></i>{{ $ms->deadline->format('H:i d/m/Y') }}
                                        </span>
                                        @if($isOverdue)
                                            <span class="badge bg-danger-subtle text-danger ms-1">Đã qua hạn</span>
                                        @endif
                                    @else
                                        <span class="text-muted">Không giới hạn</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" title="Sửa mốc"
                                            data-bs-toggle="modal" data-bs-target="#editMilestoneModal{{ $ms->id }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form action="{{ route('lecturer.progress.milestones.destroy', $ms) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Xóa mốc tiến độ này? Các báo cáo sinh viên đã nộp vẫn được giữ lại.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Xóa mốc">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-3 text-center text-muted small">
                Bạn chưa tạo mốc nộp bài nào. Bấm <strong>"Tạo mốc nộp bài"</strong> để thiết lập lịch nộp báo cáo & deadline cho sinh viên.
            </div>
        @endif
    </div>
</div>

<!-- DANH SÁCH CÁC NHÓM ĐANG HƯỚNG DẪN -->
@forelse($groups as $group)
    @php
        $pendingInGroup = $group->progressReports->where('status', 'pending')->count();
        // Lọc các mốc áp dụng cho nhóm này
        $groupMilestones = $milestones->filter(function ($ms) use ($group) {
            return $ms->project_period_id == $group->project_period_id
                && ($ms->topic_registration_id === null || $ms->topic_registration_id == $group->id);
        });
    @endphp
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <div class="row g-2 align-items-center">
                <div class="col-lg-7">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-primary">{{ $group->topic->code }}</span>
                        <span class="small text-muted">{{ $group->period->name ?? '' }}</span>
                        @if($pendingInGroup > 0)
                            <span class="badge bg-warning text-dark">{{ $pendingInGroup }} báo cáo chờ duyệt</span>
                        @endif
                    </div>
                    <h6 class="fw-bold text-dark mb-1">{{ $group->topic->title }}</h6>
                    <div class="small text-muted">
                        <strong>Nhóm thực hiện:</strong>
                        @foreach($group->acceptedMembers as $mem)
                            <span class="me-2">
                                <i class="fa-solid {{ $mem->pivot->is_leader ? 'fa-star text-warning' : 'fa-user text-secondary' }}"></i>
                                {{ $mem->name }}@if($getUserCode($mem)) ({{ $getUserCode($mem) }})@endif
                            </span>
                        @endforeach
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="d-flex justify-content-between small fw-bold mb-1">
                        <span>Tiến độ tổng thể đã chốt:</span>
                        <span class="text-success">{{ $group->current_progress }}%</span>
                    </div>
                    <div class="progress" style="height: 12px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ $group->current_progress }}%;"></div>
                    </div>
                </div>
            </div>

            <!-- THANH KIỂM TRA TRẠNG THÁI NỘP TỪNG MỐC CỦA NHÓM -->
            @if($groupMilestones->count() > 0)
                <div class="mt-3 pt-2 border-top d-flex flex-wrap gap-2 align-items-center small">
                    <span class="fw-semibold text-secondary">Tiến độ theo mốc:</span>
                    @foreach($groupMilestones as $ms)
                        @php
                            $repForMs = $group->progressReports->where('progress_milestone_id', $ms->id)->first();
                        @endphp
                        @if($repForMs && $repForMs->status === 'approved')
                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                <i class="fa-solid fa-circle-check me-1"></i> {{ $ms->title }} (Đạt)
                            </span>
                        @elseif($repForMs && $repForMs->status === 'pending')
                            <span class="badge bg-warning-subtle text-dark border border-warning">
                                <i class="fa-solid fa-clock me-1"></i> {{ $ms->title }} (Chờ duyệt)
                            </span>
                        @elseif($repForMs && $repForMs->status === 'revision_required')
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                <i class="fa-solid fa-rotate-left me-1"></i> {{ $ms->title }} (Cần sửa)
                            </span>
                        @else
                            <span class="badge bg-light text-muted border">
                                <i class="fa-regular fa-circle me-1"></i> {{ $ms->title }} (Chưa nộp)
                            </span>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card-body p-0">
            @if($group->progressReports->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-uppercase">
                            <tr>
                                <th class="ps-3">Giai đoạn / Mốc báo cáo</th>
                                <th>Nội dung & Tài liệu nộp</th>
                                <th class="text-center" style="width: 110px;">Tiến độ</th>
                                <th style="width: 130px;">Trạng thái</th>
                                <th class="text-end pe-3" style="width: 140px;">Đánh giá</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($group->progressReports as $rep)
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-dark">{{ $rep->milestone_title }}</div>
                                        <div class="text-muted">Nộp bởi: {{ $rep->submitter->name ?? '' }} • {{ $rep->created_at->format('H:i d/m/Y') }}</div>
                                    </td>
                                    <td>
                                        <div class="text-dark mb-1" style="white-space: pre-line;">{{ $rep->content }}</div>
                                        <div class="d-flex flex-wrap gap-2">
                                            @if($rep->file_path)
                                                <a href="{{ route('progress.download', $rep) }}" class="badge bg-light text-dark border text-decoration-none py-1 px-2">
                                                    <i class="{{ $fileIcon($rep->file_name) }} me-1"></i> {{ $rep->file_name }}
                                                    <i class="fa-solid fa-download ms-1 text-primary"></i>
                                                </a>
                                            @endif
                                            @if($rep->repo_link)
                                                <a href="{{ $rep->repo_link }}" target="_blank" rel="noopener" class="badge bg-dark text-white text-decoration-none py-1 px-2">
                                                    <i class="fa-brands fa-github me-1"></i> Link Source / Drive
                                                </a>
                                            @endif
                                        </div>
                                        @if($rep->lecturer_feedback)
                                            <div class="text-primary mt-1">
                                                <strong>Góp ý của bạn:</strong> {{ $rep->lecturer_feedback }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-center fw-bold text-primary">{{ $rep->progress_percent }}%</td>
                                    <td>
                                        @if($rep->status === 'approved')
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Đã đạt</span>
                                        @elseif($rep->status === 'revision_required')
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Yêu cầu sửa</span>
                                        @else
                                            <span class="badge bg-warning-subtle text-dark border border-warning">Chờ duyệt</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-3">
                                        <button type="button" class="btn btn-primary btn-sm"
                                                data-bs-toggle="modal" data-bs-target="#reviewReportModal{{ $rep->id }}">
                                            <i class="fa-solid fa-pen-to-square me-1"></i> Nhận xét
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-3 text-center text-muted small">
                    Nhóm sinh viên này chưa nộp báo cáo tiến độ nào.
                </div>
            @endif
        </div>
    </div>

    <!-- MODALS NHẬN XÉT BÁO CÁO TIẾN ĐỘ -->
    @foreach($group->progressReports as $rep)
        <div class="modal fade" id="reviewReportModal{{ $rep->id }}" tabindex="-1">
            <div class="modal-dialog">
                <form action="{{ route('lecturer.progress.review', $rep) }}" method="POST" class="modal-content bg-white shadow">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header bg-primary text-white">
                        <h6 class="modal-title fw-bold"><i class="fa-solid fa-clipboard-check me-1"></i> Đánh giá báo cáo tiến độ</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="p-2 bg-light border rounded mb-3 small">
                            <div class="fw-bold text-dark">{{ $rep->milestone_title }}</div>
                            <div class="text-muted">Nhóm đề tài: <strong>[{{ $group->topic->code }}]</strong></div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold">Kết quả đánh giá <span class="text-danger">*</span></label>
                                <select name="status" class="form-select form-select-sm" required>
                                    <option value="approved" {{ $rep->status === 'approved' ? 'selected' : '' }}>Xác nhận Đạt yêu cầu</option>
                                    <option value="revision_required" {{ $rep->status === 'revision_required' ? 'selected' : '' }}>Yêu cầu chỉnh sửa / bổ sung</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Chốt tiến độ (%) <span class="text-danger">*</span></label>
                                <input type="number" name="progress_percent" class="form-control form-control-sm"
                                       min="0" max="100" value="{{ $rep->progress_percent }}" required>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Nhận xét / Góp ý cho sinh viên</label>
                            <textarea name="lecturer_feedback" rows="3" class="form-control form-control-sm"
                                      placeholder="Nhập nhận xét về tiến độ, chất lượng code hoặc nội dung cần bổ sung...">{{ $rep->lecturer_feedback }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-success btn-sm fw-semibold">
                            <i class="fa-solid fa-check me-1"></i> Lưu đánh giá
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@empty
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            Bạn chưa có nhóm sinh viên nào được chấp nhận hướng dẫn để theo dõi tiến độ.
        </div>
    </div>
@endforelse

<!-- MODAL TẠO MỐC TIẾN ĐỘ MỚI -->
<div class="modal fade" id="createMilestoneModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('lecturer.progress.milestones.store') }}" method="POST" class="modal-content bg-white shadow">
            @csrf
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-calendar-plus me-1"></i> Tạo mốc / Lịch nộp bài cho SV</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tên mốc / Giai đoạn nộp bài <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control form-control-sm"
                           placeholder="VD: Giai đoạn 1: Nộp đề cương chi tiết & Thiết kế CSDL" required>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Đợt đồ án <span class="text-danger">*</span></label>
                        <select name="project_period_id" class="form-select form-select-sm" required>
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Đối tượng áp dụng</label>
                        <select name="topic_registration_id" class="form-select form-select-sm">
                            <option value="">Tất cả nhóm tôi hướng dẫn</option>
                            @foreach($groups as $g)
                                <option value="{{ $g->id }}">Riêng nhóm [{{ $g->topic->code }}]</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Mức tiến độ mốc (%) <span class="text-danger">*</span></label>
                        <input type="number" name="target_percent" class="form-control form-control-sm"
                               min="1" max="100" value="25" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Hạn chót nộp bài (Deadline)</label>
                        <input type="datetime-local" name="deadline" class="form-control form-control-sm">
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold">Yêu cầu sản phẩm cần nộp</label>
                    <textarea name="description" rows="3" class="form-control form-control-sm"
                              placeholder="VD: Nộp file Word đề cương chi tiết + sơ đồ ERD, nén thành file .zip hoặc gửi link Google Drive..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                    <i class="fa-solid fa-check me-1"></i> Tạo mốc nộp bài
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODALS SỬA MỐC TIẾN ĐỘ -->
@foreach($milestones as $ms)
    <div class="modal fade" id="editMilestoneModal{{ $ms->id }}" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('lecturer.progress.milestones.update', $ms) }}" method="POST" class="modal-content bg-white shadow">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Chỉnh sửa mốc tiến độ</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tên mốc / Giai đoạn <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control form-control-sm" value="{{ $ms->title }}" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Mức tiến độ (%) <span class="text-danger">*</span></label>
                            <input type="number" name="target_percent" class="form-control form-control-sm"
                                   min="1" max="100" value="{{ $ms->target_percent }}" required>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Hạn chót nộp bài</label>
                            <input type="datetime-local" name="deadline" class="form-control form-control-sm"
                                   value="{{ $ms->deadline ? $ms->deadline->format('Y-m-d\TH:i') : '' }}">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Yêu cầu sản phẩm cần nộp</label>
                        <textarea name="description" rows="3" class="form-control form-control-sm">{{ $ms->description }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection