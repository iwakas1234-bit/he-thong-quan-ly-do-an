@extends('layouts.app')

@section('title', 'Chấm điểm đồ án')
@section('page_title', 'Cấu hình Tỷ lệ & Chấm điểm Nhóm Hướng dẫn')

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

    $quickGrades = [
        ['label' => 'A (4.0)',  'score' => 9.0, 'btn' => 'btn-outline-success'],
        ['label' => 'B+ (3.5)', 'score' => 8.2, 'btn' => 'btn-outline-primary'],
        ['label' => 'B (3.0)',  'score' => 7.5, 'btn' => 'btn-outline-primary'],
        ['label' => 'C+ (2.5)', 'score' => 6.7, 'btn' => 'btn-outline-info'],
        ['label' => 'C (2.0)',  'score' => 6.0, 'btn' => 'btn-outline-info'],
        ['label' => 'D+ (1.5)', 'score' => 5.2, 'btn' => 'btn-outline-warning'],
        ['label' => 'D (1.0)',  'score' => 4.5, 'btn' => 'btn-outline-warning'],
        ['label' => 'F (0.0)',  'score' => 3.0, 'btn' => 'btn-outline-danger'],
    ];
@endphp

@if($errors->any())
    <div class="alert alert-danger small py-2">
        <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $errors->first() }}
    </div>
@endif

<!-- TABS LỌC TRẠNG THÁI CHẤM ĐIỂM -->
<ul class="nav nav-pills mb-3 gap-2">
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'all' ? 'active fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('grading.lecturer', array_merge(request()->except('page'), ['status' => 'all'])) }}">
            Tất cả ({{ $lecturerStats['all'] }})
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'ungraded' ? 'active bg-secondary fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('grading.lecturer', array_merge(request()->except('page'), ['status' => 'ungraded'])) }}">
            <i class="fa-regular fa-pen-to-square me-1"></i> Chưa chấm
            <span class="badge bg-danger ms-1">{{ $lecturerStats['ungraded'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'pending' ? 'active bg-warning text-dark fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('grading.lecturer', array_merge(request()->except('page'), ['status' => 'pending'])) }}">
            <i class="fa-solid fa-clock me-1"></i> Chờ Bộ môn duyệt
            <span class="badge bg-secondary ms-1">{{ $lecturerStats['pending'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'rejected' ? 'active bg-danger fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('grading.lecturer', array_merge(request()->except('page'), ['status' => 'rejected'])) }}">
            <i class="fa-solid fa-rotate-left me-1"></i> Cần sửa lại
            <span class="badge bg-secondary ms-1">{{ $lecturerStats['rejected'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'approved' ? 'active bg-success fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('grading.lecturer', array_merge(request()->except('page'), ['status' => 'approved'])) }}">
            <i class="fa-solid fa-circle-check me-1"></i> Đã công bố
            <span class="badge bg-secondary ms-1">{{ $lecturerStats['approved'] }}</span>
        </a>
    </li>
</ul>

<!-- DANH SÁCH NHÓM GIẢNG VIÊN HƯỚNG DẪN -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <form action="{{ route('grading.lecturer') }}" method="GET" class="row g-2 align-items-center">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <div class="col-md-4">
                <select name="period_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" {{ $selectedPeriodId == $p->id ? 'selected' : '' }}>
                            {{ $p->name }} ({{ $p->academic_year }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <input type="text" name="search" class="form-control form-control-sm"
                       value="{{ request('search') }}" placeholder="Tìm mã đề tài, tên đề tài hoặc tên sinh viên...">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> Lọc
                </button>
                <a href="{{ route('grading.lecturer', ['period_id' => $selectedPeriodId, 'status' => $statusFilter]) }}"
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
                        <th class="ps-3">Đề tài & Tỷ lệ %</th>
                        <th>Sinh viên & Điểm chi tiết</th>
                        <th class="text-center" style="width: 150px;">Trạng thái</th>
                        <th class="text-end pe-3" style="width: 185px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($advisingGroups as $group)
                        @php
                            $firstG = $group->grades->first();
                            $isLocked = $firstG && $firstG->status === 'approved' && $user->role !== 'admin';
                            $gWAdv = $group->advisor_weight ?? 30;
                            $gWRev = $group->reviewer_weight ?? 30;
                            $gWCou = $group->council_weight ?? 40;
                        @endphp
                        <tr>
                            <td class="ps-3" style="max-width: 320px;">
                                <span class="badge bg-primary mb-1">{{ $group->topic->code }}</span>
                                <div class="fw-bold text-dark">{{ $group->topic->title }}</div>
                                <div class="mt-1">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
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
                                            <span class="text-muted fst-italic ms-2">— Chưa nhập điểm</span>
                                        @endif
                                    </div>
                                @endforeach

                                @if($firstG && $firstG->status === 'rejected' && $firstG->reject_reason)
                                    <div class="text-danger mt-1">
                                        <strong>Bộ môn trả lại:</strong> {{ $firstG->reject_reason }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-center">
                                @if(!$firstG)
                                    <span class="badge bg-secondary-subtle text-secondary border">Chưa chấm</span>
                                @elseif($firstG->status === 'approved')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Đã công bố</span>
                                @elseif($firstG->status === 'rejected')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Cần sửa lại</span>
                                @else
                                    <span class="badge bg-warning-subtle text-dark border border-warning">Chờ Bộ môn duyệt</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                @if($isLocked)
                                    <button type="button" class="btn btn-outline-secondary btn-sm" disabled>
                                        <i class="fa-solid fa-lock me-1"></i> Đã khóa
                                    </button>
                                @else
                                    <button type="button" class="btn btn-primary btn-sm fw-semibold"
                                            data-bs-toggle="modal" data-bs-target="#gradeGroupModal{{ $group->id }}">
                                        <i class="fa-solid fa-sliders me-1"></i> {{ $firstG ? 'Cấu hình & Sửa điểm' : 'Cấu hình & Chấm điểm' }}
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                Không có nhóm sinh viên nào trong mục này.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODALS CẤU HÌNH % & NHẬP ĐIỂM -->
@foreach($advisingGroups as $group)
    @php
        $gWAdv = $group->advisor_weight ?? 30;
        $gWRev = $group->reviewer_weight ?? 30;
        $gWCou = $group->council_weight ?? 40;
    @endphp
    <div class="modal fade" id="gradeGroupModal{{ $group->id }}" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <form action="{{ route('grading.scores.store', $group) }}" method="POST" class="modal-content bg-white shadow">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h6 class="modal-title fw-bold">
                        <i class="fa-solid fa-star-half-stroke me-1"></i> Cấu hình % & Chấm điểm nhóm [{{ $group->topic->code }}] - {{ $group->topic->title }}
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <!-- KHỐI 1: CẤU HÌNH TỶ LỆ % -->
                    <div class="p-3 bg-light rounded border mb-3 small">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <span class="fw-bold text-primary text-uppercase">
                                <i class="fa-solid fa-sliders me-1"></i> 1. Cấu hình tỷ lệ % điểm (Có thể đặt 0% nếu không có Phản biện / Hội đồng)
                            </span>
                            <div class="d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2"
                                        onclick="applyGroupPreset({{ $group->id }}, 100, 0, 0)">
                                    Đồ án học phần (100% - 0% - 0%)
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2"
                                        onclick="applyGroupPreset({{ $group->id }}, 50, 50, 0)">
                                    GVHD + PB (50% - 50% - 0%)
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2"
                                        onclick="applyGroupPreset({{ $group->id }}, 30, 30, 40)">
                                    Đồ án tốt nghiệp (30% - 30% - 40%)
                                </button>
                            </div>
                        </div>

                        <div class="row g-2 align-items-center">
                            <div class="col-md-2 col-4">
                                <label class="form-label mb-1 fw-semibold">% GVHD</label>
                                <input type="number" name="advisor_weight" id="wAdv_{{ $group->id }}"
                                       class="form-control form-control-sm text-center fw-bold"
                                       min="0" max="100" value="{{ $gWAdv }}"
                                       oninput="updateGroupWeights({{ $group->id }})" required>
                            </div>
                            <div class="col-md-2 col-4">
                                <label class="form-label mb-1 fw-semibold">% Phản biện</label>
                                <input type="number" name="reviewer_weight" id="wRev_{{ $group->id }}"
                                       class="form-control form-control-sm text-center fw-bold"
                                       min="0" max="100" value="{{ $gWRev }}"
                                       oninput="updateGroupWeights({{ $group->id }})" required>
                            </div>
                            <div class="col-md-2 col-4">
                                <label class="form-label mb-1 fw-semibold">% Hội đồng</label>
                                <input type="number" name="council_weight" id="wCou_{{ $group->id }}"
                                       class="form-control form-control-sm text-center fw-bold"
                                       min="0" max="100" value="{{ $gWCou }}"
                                       oninput="updateGroupWeights({{ $group->id }})" required>
                            </div>
                            <div class="col-md-6">
                                <div id="weightAlert_{{ $group->id }}" class="alert alert-success py-1 px-2 mb-0 mt-md-3">
                                    Tổng tỷ lệ: <strong><span id="weightSum_{{ $group->id }}">{{ $gWAdv + $gWRev + $gWCou }}</span>%</strong> (Hợp lệ = 100%)
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- KHỐI 2: BẢNG NHẬP ĐIỂM SINH VIÊN + CHẤM NHANH -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small">
                        <div>
                            <span class="fw-bold text-dark text-uppercase">
                                <i class="fa-solid fa-table-list me-1"></i> 2. Nhập điểm từng sinh viên (Giới hạn 0.0 – 10.0)
                            </span>
                            <span class="text-muted ms-1">• Bấm nút điểm chữ / hệ 4 bên dưới mỗi SV để điền nhanh</span>
                        </div>
                        @if($group->acceptedMembers->count() > 1)
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2"
                                    onclick="copyFirstRowScores({{ $group->id }})">
                                <i class="fa-solid fa-copy me-1"></i> Áp dụng điểm SV 1 cho cả nhóm
                            </button>
                        @endif
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered align-middle small mb-0" id="gradeTable{{ $group->id }}">
                            <thead class="table-light text-center">
                                <tr>
                                    <th class="text-start" style="width: 280px;">Sinh viên & Chấm nhanh (Chữ / Hệ 4)</th>
                                    <th style="width: 110px;">Điểm GVHD<br><span class="text-primary" id="hdrAdv_{{ $group->id }}">({{ $gWAdv }}%)</span></th>
                                    <th style="width: 110px;">Điểm Phản biện<br><span class="{{ $gWRev > 0 ? 'text-primary' : 'text-muted' }}" id="hdrRev_{{ $group->id }}">({{ $gWRev }}%)</span></th>
                                    <th style="width: 110px;">Điểm Hội đồng<br><span class="{{ $gWCou > 0 ? 'text-primary' : 'text-muted' }}" id="hdrCou_{{ $group->id }}">({{ $gWCou }}%)</span></th>
                                    <th style="width: 135px;" class="bg-primary-subtle">Tổng kết<br>(Hệ 10 • Chữ • 4.0)</th>
                                    <th>Nhận xét cho sinh viên</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($group->acceptedMembers as $mem)
                                    @php
                                        $g = $group->grades->firstWhere('user_id', $mem->id);
                                        $gpa4 = $g ? \App\Models\ProjectGrade::toGpa4((float) $g->total_score) : null;
                                    @endphp
                                    <tr class="grade-row">
                                        <td>
                                            <div class="fw-bold text-dark">{{ $mem->name }}</div>
                                            <div class="text-muted mb-1">{{ $getUserCode($mem) ?: $mem->email }}</div>
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                @foreach($quickGrades as $qg)
                                                    <button type="button"
                                                            class="btn {{ $qg['btn'] }} py-0 px-1 fw-semibold"
                                                            style="font-size: 0.72rem;"
                                                            title="Điền nhanh mức {{ $qg['label'] }} ({{ $qg['score'] }} điểm)"
                                                            onclick="quickGradeRow(this, {{ $qg['score'] }}, {{ $group->id }})">
                                                        {{ $qg['label'] }}
                                                    </button>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" max="10"
                                                   name="grades[{{ $mem->id }}][advisor_score]"
                                                   class="form-control form-control-sm text-center fw-semibold score-input score-adv"
                                                   value="{{ $gWAdv > 0 ? ($g->advisor_score ?? '') : '' }}"
                                                   onfocus="setFocusedScoreInput(this)"
                                                   onkeydown="return !['e','E','+','-'].includes(event.key)"
                                                   oninput="handleScoreInput(this, {{ $group->id }})"
                                                   {{ $gWAdv == 0 ? 'disabled placeholder=0%' : 'required' }}>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" max="10"
                                                   name="grades[{{ $mem->id }}][reviewer_score]"
                                                   class="form-control form-control-sm text-center fw-semibold score-input score-rev"
                                                   value="{{ $gWRev > 0 ? ($g->reviewer_score ?? '') : '' }}"
                                                   onfocus="setFocusedScoreInput(this)"
                                                   onkeydown="return !['e','E','+','-'].includes(event.key)"
                                                   oninput="handleScoreInput(this, {{ $group->id }})"
                                                   {{ $gWRev == 0 ? 'disabled placeholder=0%' : 'required' }}>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" max="10"
                                                   name="grades[{{ $mem->id }}][council_score]"
                                                   class="form-control form-control-sm text-center fw-semibold score-input score-cou"
                                                   value="{{ $gWCou > 0 ? ($g->council_score ?? '') : '' }}"
                                                   onfocus="setFocusedScoreInput(this)"
                                                   onkeydown="return !['e','E','+','-'].includes(event.key)"
                                                   oninput="handleScoreInput(this, {{ $group->id }})"
                                                   {{ $gWCou == 0 ? 'disabled placeholder=0%' : 'required' }}>
                                        </td>
                                        <td class="text-center bg-primary-subtle row-total">
                                            @if($g)
                                                <div class="fw-bold fs-6 text-primary">{{ number_format($g->total_score, 2) }}</div>
                                                <span class="badge {{ $gradeBadgeColor($g->letter_grade) }}">
                                                    {{ $g->letter_grade }} • {{ number_format($gpa4, 1) }}
                                                </span>
                                            @else
                                                <span class="text-muted fw-bold">---</span>
                                            @endif
                                        </td>
                                        <td>
                                            <input type="text" name="grades[{{ $mem->id }}][comment]"
                                                   class="form-control form-control-sm score-comment"
                                                   value="{{ $g->comment ?? '' }}"
                                                   placeholder="Nhận xét về thái độ, sản phẩm đồ án...">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" id="saveGradeBtn_{{ $group->id }}" class="btn btn-success btn-sm fw-semibold">
                        <i class="fa-solid fa-paper-plane me-1"></i> Lưu điểm & Gửi Bộ môn duyệt
                    </button>
                </div>
            </form>
        </div>
    </div>
@endforeach

<script>
    let lastFocusedScoreInput = null;

    function setFocusedScoreInput(input) {
        lastFocusedScoreInput = input;
    }

    function toGradeInfo(score) {
        if (score >= 8.5) return { letter: 'A',  gpa: '4.0', badge: 'bg-success' };
        if (score >= 8.0) return { letter: 'B+', gpa: '3.5', badge: 'bg-primary' };
        if (score >= 7.0) return { letter: 'B',  gpa: '3.0', badge: 'bg-primary' };
        if (score >= 6.5) return { letter: 'C+', gpa: '2.5', badge: 'bg-info text-dark' };
        if (score >= 5.5) return { letter: 'C',  gpa: '2.0', badge: 'bg-info text-dark' };
        if (score >= 5.0) return { letter: 'D+', gpa: '1.5', badge: 'bg-warning text-dark' };
        if (score >= 4.0) return { letter: 'D',  gpa: '1.0', badge: 'bg-warning text-dark' };
        return { letter: 'F', gpa: '0.0', badge: 'bg-danger' };
    }

    function handleScoreInput(input, groupId) {
        if (input.value !== '') {
            let val = parseFloat(input.value);
            if (isNaN(val) || val < 0) {
                input.value = 0;
                flashInvalidBorder(input);
            } else if (val > 10) {
                input.value = 10;
                flashInvalidBorder(input);
            }
        }
        recalcGroupTable(groupId);
    }

    function flashInvalidBorder(input) {
        input.classList.add('border-danger', 'bg-danger-subtle');
        setTimeout(() => {
            input.classList.remove('border-danger', 'bg-danger-subtle');
        }, 600);
    }

    function quickGradeRow(btn, score, groupId) {
        const tr = btn.closest('tr');
        if (lastFocusedScoreInput && tr.contains(lastFocusedScoreInput) && !lastFocusedScoreInput.disabled) {
            lastFocusedScoreInput.value = score.toFixed(1);
            lastFocusedScoreInput = null;
        } else {
            tr.querySelectorAll('.score-input').forEach(inp => {
                if (!inp.disabled) {
                    inp.value = score.toFixed(1);
                }
            });
        }
        recalcGroupTable(groupId);
    }

    function applyGroupPreset(groupId, a, r, c) {
        document.getElementById(`wAdv_${groupId}`).value = a;
        document.getElementById(`wRev_${groupId}`).value = r;
        document.getElementById(`wCou_${groupId}`).value = c;
        updateGroupWeights(groupId);
    }

    function updateGroupWeights(groupId) {
        const wAdv = parseInt(document.getElementById(`wAdv_${groupId}`)?.value) || 0;
        const wRev = parseInt(document.getElementById(`wRev_${groupId}`)?.value) || 0;
        const wCou = parseInt(document.getElementById(`wCou_${groupId}`)?.value) || 0;
        const sum = wAdv + wRev + wCou;

        document.getElementById(`weightSum_${groupId}`).textContent = sum;
        const alertEl = document.getElementById(`weightAlert_${groupId}`);
        const btnEl = document.getElementById(`saveGradeBtn_${groupId}`);

        if (sum === 100) {
            alertEl.className = 'alert alert-success py-1 px-2 mb-0 mt-md-3';
            btnEl.disabled = false;
        } else {
            alertEl.className = 'alert alert-danger py-1 px-2 mb-0 mt-md-3';
            btnEl.disabled = true;
        }

        const hdrAdv = document.getElementById(`hdrAdv_${groupId}`);
        const hdrRev = document.getElementById(`hdrRev_${groupId}`);
        const hdrCou = document.getElementById(`hdrCou_${groupId}`);

        hdrAdv.textContent = `(${wAdv}%)`;
        hdrAdv.className = wAdv > 0 ? 'text-primary' : 'text-muted';

        hdrRev.textContent = `(${wRev}%)`;
        hdrRev.className = wRev > 0 ? 'text-primary' : 'text-muted';

        hdrCou.textContent = `(${wCou}%)`;
        hdrCou.className = wCou > 0 ? 'text-primary' : 'text-muted';

        const rows = document.querySelectorAll(`#gradeTable${groupId} tbody tr`);
        rows.forEach(tr => {
            toggleScoreInput(tr.querySelector('.score-adv'), wAdv);
            toggleScoreInput(tr.querySelector('.score-rev'), wRev);
            toggleScoreInput(tr.querySelector('.score-cou'), wCou);
        });

        recalcGroupTable(groupId);
    }

    function toggleScoreInput(input, weight) {
        if (!input) return;
        if (weight === 0) {
            input.disabled = true;
            input.required = false;
            input.value = '';
            input.placeholder = '0%';
        } else {
            input.disabled = false;
            input.required = true;
            input.placeholder = '';
        }
    }

    function recalcGroupTable(groupId) {
        const wAdv = parseInt(document.getElementById(`wAdv_${groupId}`)?.value) || 0;
        const wRev = parseInt(document.getElementById(`wRev_${groupId}`)?.value) || 0;
        const wCou = parseInt(document.getElementById(`wCou_${groupId}`)?.value) || 0;

        const rows = document.querySelectorAll(`#gradeTable${groupId} tbody tr`);
        rows.forEach(tr => {
            const adv = parseFloat(tr.querySelector('.score-adv')?.value) || 0;
            const rev = parseFloat(tr.querySelector('.score-rev')?.value) || 0;
            const cou = parseFloat(tr.querySelector('.score-cou')?.value) || 0;

            const totalNum = (adv * wAdv + rev * wRev + cou * wCou) / 100;
            const info = toGradeInfo(totalNum);

            tr.querySelector('.row-total').innerHTML = `
                <div class="fw-bold fs-6 text-primary">${totalNum.toFixed(2)}</div>
                <span class="badge ${info.badge}">${info.letter} • ${info.gpa}</span>
            `;
        });
    }

    function copyFirstRowScores(groupId) {
        const rows = document.querySelectorAll(`#gradeTable${groupId} tbody tr`);
        if (rows.length < 2) return;

        const adv0 = rows[0].querySelector('.score-adv')?.value ?? '';
        const rev0 = rows[0].querySelector('.score-rev')?.value ?? '';
        const cou0 = rows[0].querySelector('.score-cou')?.value ?? '';
        const cmt0 = rows[0].querySelector('.score-comment')?.value ?? '';

        rows.forEach((tr, idx) => {
            if (idx === 0) return;
            const advEl = tr.querySelector('.score-adv');
            const revEl = tr.querySelector('.score-rev');
            const couEl = tr.querySelector('.score-cou');
            const cmtEl = tr.querySelector('.score-comment');

            if (advEl && !advEl.disabled) advEl.value = adv0;
            if (revEl && !revEl.disabled) revEl.value = rev0;
            if (couEl && !couEl.disabled) couEl.value = cou0;
            if (cmtEl) cmtEl.value = cmt0;
        });

        recalcGroupTable(groupId);
    }
</script>
@endsection