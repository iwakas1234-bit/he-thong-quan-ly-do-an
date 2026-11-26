@extends('layouts.app')

@section('title', 'Nhóm & Nộp tiến độ')
@section('page_title', 'Không gian Nhóm & Báo cáo Tiến độ Đồ án')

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

@if(!$registration)
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
            <i class="fa-solid fa-folder-open text-muted fs-1 mb-3"></i>
            <h5 class="fw-bold text-dark">Bạn chưa có đề tài chính thức trong đợt này</h5>
            <p class="text-muted small mb-3">
                Chức năng nộp báo cáo tiến độ chỉ mở sau khi đề tài của bạn được <strong>Giảng viên hướng dẫn chấp nhận</strong>.
            </p>
            <a href="{{ route('student.topics.index') }}" class="btn btn-primary btn-sm fw-semibold">
                <i class="fa-solid fa-list-check me-1"></i> Đến trang Đăng ký đề tài
            </a>
        </div>
    </div>
@else
    @if($errors->any())
        <div class="alert alert-danger small py-2">
            <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $errors->first() }}
        </div>
    @endif

    <!-- HIỂN THỊ TRẠNG THÁI YÊU CẦU RỜI NHÓM / HỦY ĐỒ ÁN CỦA SINH VIÊN (NẾU CÓ) -->
    @if($registration->leaveRequests->count() > 0)
        <div class="mb-3">
            @foreach($registration->leaveRequests as $lr)
                @if($lr->status === 'pending')
                    <div class="alert alert-warning border-warning small py-2 mb-2 d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fa-solid fa-hourglass-half me-1"></i>
                            <strong>{{ $lr->user->name }}</strong> đã gửi yêu cầu
                            <strong>{{ $lr->type === 'cancel_project' ? 'HỦY ĐỀ TÀI' : 'RỜI NHÓM' }}</strong>
                            ({{ $lr->created_at->format('H:i d/m/Y') }}) — Đang chờ Giảng viên hướng dẫn xét duyệt.
                        </div>
                        <span class="badge bg-warning text-dark">Chờ duyệt</span>
                    </div>
                @elseif($lr->status === 'rejected' && $lr->user_id === Auth::id())
                    <div class="alert alert-danger small py-2 mb-2">
                        <i class="fa-solid fa-circle-xmark me-1"></i>
                        Yêu cầu {{ $lr->type === 'cancel_project' ? 'hủy đề tài' : 'rời nhóm' }} của bạn đã bị Giảng viên từ chối.
                        @if($lr->lecturer_note) <strong>Phản hồi:</strong> {{ $lr->lecturer_note }} @endif
                    </div>
                @endif
            @endforeach
        </div>
    @endif

    <!-- 1. THÔNG TIN NHÓM & ĐỀ TÀI CHÍNH THỨC -->
    <div class="card border-0 shadow-sm mb-4 border-start border-4 border-primary">
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-primary">{{ $registration->topic->code }}</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                            <i class="fa-solid fa-circle-check me-1"></i> Đang thực hiện
                        </span>
                        <span class="small text-muted">• {{ $registration->period->name ?? '' }}</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">{{ $registration->topic->title }}</h5>
                    <div class="small text-muted mb-2">
                        <strong>Giảng viên hướng dẫn:</strong>
                        {{ ($registration->topic->lecturer->academic_rank ?? '') . ' ' . ($registration->topic->lecturer->name ?? '') }}
                        ({{ $registration->topic->lecturer->email ?? '' }})
                    </div>

                    <div class="small">
                        <strong>Thành viên nhóm thực hiện:</strong>
                        <div class="d-flex flex-wrap gap-2 mt-1">
                            @foreach($registration->acceptedMembers as $mem)
                                <span class="badge bg-light text-dark border py-1 px-2">
                                    <i class="fa-solid {{ $mem->pivot->is_leader ? 'fa-star text-warning' : 'fa-user text-secondary' }} me-1"></i>
                                    {{ $mem->name }}
                                    @if($getUserCode($mem)) ({{ $getUserCode($mem) }}) @endif
                                    {{ $mem->pivot->is_leader ? '- Nhóm trưởng' : '' }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="p-3 bg-light rounded border">
                        <div class="d-flex justify-content-between small fw-bold mb-1">
                            <span>Tiến độ hoàn thành được GV công nhận</span>
                            <span class="text-primary">{{ $registration->current_progress }}%</span>
                        </div>
                        <div class="progress mb-3" style="height: 12px;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-success"
                                 role="progressbar" style="width: {{ $registration->current_progress }}%;">
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm fw-semibold"
                                    onclick="openSubmitModal('', '', {{ min(100, $registration->current_progress + 20) }})">
                                <i class="fa-solid fa-cloud-arrow-up me-1"></i> Nộp báo cáo bổ sung (ngoài mốc)
                            </button>
                            @if($registration->topic->attachment_path)
                                <a href="{{ route('topics.download', $registration->topic) }}" class="btn btn-outline-secondary btn-sm">
                                    <i class="fa-solid fa-download me-1"></i> Tải tài liệu gốc của GVHD
                                </a>
                            @endif
                            <button type="button" class="btn btn-outline-danger btn-sm"
                                    data-bs-toggle="modal" data-bs-target="#leaveOrCancelModal">
                                <i class="fa-solid fa-person-walking-arrow-right me-1"></i> Xin rời nhóm / Hủy đồ án
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. CÁC MỐC NỘP BÀI DO GIẢNG VIÊN GIAO -->
    @if($milestones->count() > 0)
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-primary">
                    <i class="fa-solid fa-flag-checkered me-1"></i> Lộ trình & Các mốc nộp bài do Giảng viên giao ({{ $milestones->count() }} mốc)
                </h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-uppercase">
                            <tr>
                                <th class="ps-3">Mốc / Giai đoạn yêu cầu</th>
                                <th class="text-center" style="width: 100px;">Mốc %</th>
                                <th style="width: 185px;">Hạn chót (Deadline)</th>
                                <th style="width: 145px;">Trạng thái</th>
                                <th class="text-end pe-3" style="width: 160px;">Nộp bài</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($milestones as $ms)
                                @php
                                    $latestReport = $registration->progressReports->where('progress_milestone_id', $ms->id)->first();
                                    $isOverdue = $ms->deadline && $ms->deadline->isPast() && (!$latestReport || $latestReport->status !== 'approved');
                                @endphp
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-dark">{{ $ms->title }}</div>
                                        @if($ms->description)
                                            <div class="text-muted mt-1" style="white-space: pre-line;">{{ $ms->description }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center fw-bold text-primary">{{ $ms->target_percent }}%</td>
                                    <td>
                                        @if($ms->deadline)
                                            <div class="{{ $isOverdue ? 'text-danger fw-bold' : 'text-dark' }}">
                                                <i class="fa-regular fa-clock me-1"></i>{{ $ms->deadline->format('H:i d/m/Y') }}
                                            </div>
                                            @if($isOverdue)
                                                <span class="badge bg-danger-subtle text-danger">Đã qua hạn</span>
                                            @endif
                                        @else
                                            <span class="text-muted">Không giới hạn</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($latestReport && $latestReport->status === 'approved')
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                <i class="fa-solid fa-circle-check me-1"></i> Đã đạt
                                            </span>
                                        @elseif($latestReport && $latestReport->status === 'pending')
                                            <span class="badge bg-warning-subtle text-dark border border-warning">
                                                <i class="fa-solid fa-clock me-1"></i> Chờ GV duyệt
                                            </span>
                                        @elseif($latestReport && $latestReport->status === 'revision_required')
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                                <i class="fa-solid fa-rotate-left me-1"></i> Cần nộp lại
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary border">Chưa nộp</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-3">
                                        @if($latestReport && $latestReport->status === 'approved')
                                            <span class="text-success fw-semibold"><i class="fa-solid fa-check"></i> Hoàn tất</span>
                                        @else
                                            <button type="button" class="btn btn-primary btn-sm fw-semibold"
                                                    onclick='openSubmitModal(@json($ms->id), @json($ms->title), {{ $ms->target_percent }})'>
                                                <i class="fa-solid fa-upload me-1"></i> {{ $latestReport ? 'Nộp lại' : 'Nộp bài' }}
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- 3. LỊCH SỬ CÁC LẦN NỘP BÁO CÁO TIẾN ĐỘ -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold text-dark">
                <i class="fa-solid fa-clock-rotate-left text-primary me-1"></i> Lịch sử các lần đã nộp ({{ $registration->progressReports->count() }} lần)
            </h6>
        </div>

        <div class="card-body">
            @forelse($registration->progressReports as $rep)
                <div class="p-3 border rounded mb-3 {{ $rep->status === 'approved' ? 'bg-white border-success-subtle' : ($rep->status === 'revision_required' ? 'bg-danger-subtle border-danger-subtle' : 'bg-light') }}">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <span class="fw-bold text-dark fs-6">{{ $rep->milestone_title }}</span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-2">
                                Mức hoàn thành: {{ $rep->progress_percent }}%
                            </span>
                            <div class="small text-muted mt-1">
                                Người nộp: <strong>{{ $rep->submitter->name ?? '' }}</strong> • Lúc: {{ $rep->created_at->format('H:i d/m/Y') }}
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            @if($rep->status === 'approved')
                                <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> GV đã xác nhận đạt</span>
                            @elseif($rep->status === 'revision_required')
                                <span class="badge bg-danger"><i class="fa-solid fa-rotate-left me-1"></i> Yêu cầu chỉnh sửa</span>
                            @else
                                <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i> Chờ GV nhận xét</span>
                            @endif

                            @if($rep->status !== 'approved')
                                <form action="{{ route('student.progress.destroy', $rep) }}" method="POST"
                                      onsubmit="return confirm('Xóa bản báo cáo tiến độ này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Xóa báo cáo">
                                        <i class="fa-solid fa-trash small"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="p-2 bg-white border rounded small mb-2" style="white-space: pre-line;">{{ $rep->content }}</div>

                    <div class="d-flex flex-wrap gap-2 align-items-center small">
                        @if($rep->file_path)
                            <a href="{{ route('progress.download', $rep) }}" class="btn btn-outline-primary btn-sm py-1">
                                <i class="{{ $fileIcon($rep->file_name) }} me-1"></i> {{ $rep->file_name }}
                                <i class="fa-solid fa-download ms-1"></i>
                            </a>
                        @endif

                        @if($rep->repo_link)
                            <a href="{{ $rep->repo_link }}" target="_blank" rel="noopener" class="btn btn-outline-dark btn-sm py-1">
                                <i class="fa-brands fa-github me-1"></i> Mở liên kết Source / Drive
                            </a>
                        @endif
                    </div>

                    @if($rep->lecturer_feedback)
                        <div class="alert {{ $rep->status === 'approved' ? 'alert-success' : 'alert-warning' }} py-2 px-3 mt-2 mb-0 small">
                            <strong><i class="fa-solid fa-comment-dots me-1"></i> Nhận xét của Giảng viên hướng dẫn:</strong><br>
                            <span style="white-space: pre-line;">{{ $rep->lecturer_feedback }}</span>
                        </div>
                    @endif
                </div>
            @empty
                <div class="text-center py-4 text-muted small">
                    Nhóm chưa nộp báo cáo tiến độ nào. Hãy bấm nút <strong>"Nộp bài"</strong> ở bảng mốc phía trên để gửi bài cho Giảng viên.
                </div>
            @endforelse
        </div>
    </div>

    <!-- MODAL NỘP BÁO CÁO TIẾN ĐỘ -->
    <div class="modal fade" id="submitProgressModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form action="{{ route('student.progress.store') }}" method="POST" enctype="multipart/form-data" class="modal-content bg-white shadow">
                @csrf
                <input type="hidden" name="progress_milestone_id" id="modalMilestoneId" value="">
                <div class="modal-header bg-primary text-white">
                    <h6 class="modal-title fw-bold"><i class="fa-solid fa-cloud-arrow-up me-1"></i> Nộp báo cáo tiến độ đồ án</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Giai đoạn / Mốc báo cáo <span class="text-danger">*</span></label>
                            <input type="text" name="milestone_title" id="modalMilestoneTitle" class="form-control form-control-sm"
                                   placeholder="VD: Giai đoạn 1: Khảo sát yêu cầu & Thiết kế CSDL" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tiến độ ước đạt (%) <span class="text-danger">*</span></label>
                            <input type="number" name="progress_percent" id="modalProgressPercent" class="form-control form-control-sm"
                                   min="0" max="100" value="{{ min(100, $registration->current_progress + 20) }}" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Nội dung công việc đã thực hiện & Kết quả đạt được <span class="text-danger">*</span></label>
                            <textarea name="content" rows="4" class="form-control form-control-sm"
                                      placeholder="- Liệt kê các chức năng / chương mục đã hoàn thành&#10;- Khó khăn, vướng mắc cần thầy/cô giải đáp..." required></textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Link GitHub / Google Drive / Video Demo</label>
                            <input type="url" name="repo_link" class="form-control form-control-sm"
                                   placeholder="https://github.com/username/project">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">File báo cáo / Code nén (tối đa 30MB)</label>
                            <input type="file" name="report_file" class="form-control form-control-sm"
                                   accept=".pdf,.doc,.docx,.zip,.rar,.7z,.php,.ppt,.pptx,.xls,.xlsx,.txt">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                        <i class="fa-solid fa-paper-plane me-1"></i> Gửi báo cáo cho GVHD
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL XIN RỜI NHÓM / HỦY ĐỒ ÁN -->
    <div class="modal fade" id="leaveOrCancelModal" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('student.progress.leave-request') }}" method="POST" class="modal-content bg-white shadow">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title fw-bold">
                        <i class="fa-solid fa-person-walking-arrow-right me-1"></i> Gửi yêu cầu rời nhóm / hủy đồ án
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning small">
                        Yêu cầu của bạn sẽ được gửi đến <strong>Giảng viên hướng dẫn</strong> xét duyệt. Trong thời gian chờ duyệt, bạn vẫn thuộc nhóm hiện tại.
                    </div>

                    @php
                        $memberCount = $registration->acceptedMembers->count();
                        $isLeader = ($registration->leader_id === Auth::id());
                    @endphp

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Hình thức yêu cầu <span class="text-danger">*</span></label>
                        @if($memberCount <= 1)
                            <input type="hidden" name="type" value="cancel_project">
                            <input type="text" class="form-control form-control-sm bg-light fw-semibold text-danger"
                                   value="Xin hủy thực hiện đề tài (Làm cá nhân)" readonly>
                        @else
                            <select name="type" class="form-select form-select-sm" required>
                                <option value="leave_group">Chỉ riêng tôi xin rời khỏi nhóm (Các bạn còn lại vẫn tiếp tục)</option>
                                @if($isLeader)
                                    <option value="cancel_project">Nhóm trưởng xin hủy toàn bộ đề tài của cả nhóm</option>
                                @endif
                            </select>
                        @endif
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Lý do chi tiết <span class="text-danger">*</span></label>
                        <textarea name="reason" rows="3" class="form-control form-control-sm"
                                  placeholder="Nêu rõ lý do xin rời nhóm hoặc hủy đồ án để giảng viên xem xét..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-danger btn-sm fw-semibold">
                        <i class="fa-solid fa-paper-plane me-1"></i> Gửi yêu cầu cho GVHD
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openSubmitModal(milestoneId, title, targetPercent) {
            document.getElementById('modalMilestoneId').value = milestoneId || '';
            const titleInput = document.getElementById('modalMilestoneTitle');
            titleInput.value = title || '';
            titleInput.readOnly = Boolean(milestoneId);
            titleInput.classList.toggle('bg-light', Boolean(milestoneId));

            document.getElementById('modalProgressPercent').value = targetPercent || 20;

            const modal = new bootstrap.Modal(document.getElementById('submitProgressModal'));
            modal.show();
        }
    </script>
@endif
@endsection