@extends('layouts.app')

@section('title', 'Duyệt bảng điểm')
@section('page_title', 'Phê duyệt & Công bố Bảng điểm Bộ môn')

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
@endphp

<!-- TABS TRẠNG THÁI DUYỆT -->
<ul class="nav nav-pills mb-3 gap-2">
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'all' ? 'active fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('grading.department', array_merge(request()->except('page'), ['status' => 'all'])) }}">
            Tất cả ({{ $deptStats['all'] }})
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'pending' ? 'active bg-warning text-dark fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('grading.department', array_merge(request()->except('page'), ['status' => 'pending'])) }}">
            <i class="fa-solid fa-clock me-1"></i> Chờ duyệt
            <span class="badge bg-danger ms-1">{{ $deptStats['pending_approval'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'approved' ? 'active bg-success fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('grading.department', array_merge(request()->except('page'), ['status' => 'approved'])) }}">
            <i class="fa-solid fa-circle-check me-1"></i> Đã công bố
            <span class="badge bg-secondary ms-1">{{ $deptStats['approved'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'ungraded' ? 'active bg-secondary fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('grading.department', array_merge(request()->except('page'), ['status' => 'ungraded'])) }}">
            GV chưa chấm ({{ $deptStats['ungraded'] }})
        </a>
    </li>
</ul>

<div class="card border-0 shadow-sm">
   <div class="card-header bg-white py-3">
        <form action="{{ route('grading.department') }}" method="GET" class="row g-2 align-items-center">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <div class="col-md-3">
                <select name="period_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" {{ $selectedPeriodId == $p->id ? 'selected' : '' }}>
                            {{ $p->name }} ({{ $p->academic_year }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="lecturer_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- Tất cả Giảng viên HD --</option>
                    @foreach($lecturers as $gv)
                        <option value="{{ $gv->id }}" {{ request('lecturer_id') == $gv->id ? 'selected' : '' }}>
                            {{ ($gv->academic_rank ? $gv->academic_rank . ' ' : '') . $gv->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <input type="text" name="search" class="form-control form-control-sm"
                       value="{{ request('search') }}" placeholder="Tìm mã ĐT, tên ĐT, tên SV hoặc GVHD...">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> Lọc
                </button>
                <a href="{{ route('grading.department', ['period_id' => $selectedPeriodId, 'status' => $statusFilter]) }}"
                   class="btn btn-outline-secondary btn-sm" title="Đặt lại bộ lọc">
                    <i class="fa-solid fa-rotate-right"></i>
                </a>
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light text-uppercase">
                    <tr>
                        <th class="ps-3">Đề tài, GVHD & Tỷ lệ %</th>
                        <th>Bảng điểm Sinh viên</th>
                        <th class="text-center" style="width: 145px;">Trạng thái</th>
                        <th class="text-end pe-3" style="width: 185px;">Phê duyệt</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($departmentGroups as $group)
                        @php
                            $firstG = $group->grades->first();
                            $gWAdv = $group->advisor_weight ?? 30;
                            $gWRev = $group->reviewer_weight ?? 30;
                            $gWCou = $group->council_weight ?? 40;
                        @endphp
                        <tr>
                            <td class="ps-3" style="max-width: 300px;">
                                <span class="badge bg-primary mb-1">{{ $group->topic->code }}</span>
                                <div class="fw-bold text-dark">{{ $group->topic->title }}</div>
                                <div class="text-muted">GVHD: <strong>{{ $group->topic->lecturer->name ?? '' }}</strong></div>
                                <div class="mt-1">
                                    <span class="badge bg-light text-dark border">
                                        Tỷ lệ: GVHD {{ $gWAdv }}% • PB {{ $gWRev }}% • HĐ {{ $gWCou }}%
                                    </span>
                                </div>
                            </td>
                            <td>
                                @foreach($group->acceptedMembers as $mem)
                                    @php
                                        $g = $group->grades->firstWhere('user_id', $mem->id);
                                        $gpa4 = $g ? \App\Models\ProjectGrade::toGpa4((float) $g->total_score) : null;
                                    @endphp
                                    <div class="py-1 {{ $loop->last ? '' : 'border-bottom' }}">
                                        <strong>{{ $mem->name }}</strong>
                                        @if($getUserCode($mem)) <span class="text-muted">({{ $getUserCode($mem) }})</span> @endif
                                        @if($g)
                                            <div class="mt-1">
                                                @if($gWAdv > 0) <span class="badge bg-light text-dark border">GVHD: {{ number_format($g->advisor_score, 2) }}</span> @endif
                                                @if($gWRev > 0) <span class="badge bg-light text-dark border">PB: {{ number_format($g->reviewer_score, 2) }}</span> @endif
                                                @if($gWCou > 0) <span class="badge bg-light text-dark border">HĐ: {{ number_format($g->council_score, 2) }}</span> @endif
                                                <span class="badge {{ $gradeBadgeColor($g->letter_grade) }} ms-1">
                                                    TK: {{ number_format($g->total_score, 2) }} • {{ $g->letter_grade }} ({{ number_format($gpa4, 1) }})
                                                </span>
                                            </div>
                                        @else
                                            <span class="text-muted fst-italic ms-2">— Chưa có điểm</span>
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                            <td class="text-center">
                                @if(!$firstG)
                                    <span class="badge bg-secondary-subtle text-secondary border">Chưa chấm</span>
                                @elseif($firstG->status === 'approved')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Đã công bố</span>
                                @elseif($firstG->status === 'rejected')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Đã trả lại</span>
                                @else
                                    <span class="badge bg-warning-subtle text-dark border border-warning">Chờ duyệt</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                @if($firstG)
                                    <div class="btn-group btn-group-sm">
                                        @if($firstG->status !== 'approved')
                                            <form action="{{ route('grading.approve', $group) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Phê duyệt và công bố bảng điểm này cho sinh viên?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-success fw-semibold">
                                                    <i class="fa-solid fa-check"></i> Duyệt
                                                </button>
                                            </form>
                                        @endif

                                        <button type="button" class="btn btn-outline-danger"
                                                data-bs-toggle="modal" data-bs-target="#rejectGradeModal{{ $group->id }}">
                                            <i class="fa-solid fa-rotate-left"></i> Trả lại
                                        </button>
                                    </div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                Không có nhóm đồ án nào trong mục này.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODALS TRẢ LẠI BẢNG ĐIỂM -->
@foreach($departmentGroups as $group)
    <div class="modal fade" id="rejectGradeModal{{ $group->id }}" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('grading.reject', $group) }}" method="POST" class="modal-content bg-white shadow">
                @csrf
                @method('PATCH')
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title fw-bold"><i class="fa-solid fa-rotate-left me-1"></i> Trả lại bảng điểm</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small mb-2">
                        Đề tài: <strong>[{{ $group->topic->code }}] {{ $group->topic->title }}</strong>
                    </p>
                    <label class="form-label small fw-semibold">Lý do yêu cầu GVHD điều chỉnh <span class="text-danger">*</span></label>
                    <textarea name="reject_reason" rows="3" class="form-control form-control-sm"
                              placeholder="VD: Nhập nhầm điểm của sinh viên, nhờ thầy/cô kiểm tra lại..." required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-danger btn-sm fw-semibold">Xác nhận trả lại</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection