@extends('layouts.app')

@section('title', 'Đăng ký Đề tài')
@section('page_title', 'Danh sách Đề tài & Đăng ký thực hiện')

@section('content')

@php
    $fileIcon = function ($filename) {
        $ext = strtolower(pathinfo($filename ?? '', PATHINFO_EXTENSION));
        return match ($ext) {
            'php' => 'fa-brands fa-php text-primary',
            'doc', 'docx' => 'fa-solid fa-file-word text-primary',
            'pdf' => 'fa-solid fa-file-pdf text-danger',
            'zip', 'rar', '7z' => 'fa-solid fa-file-zipper text-warning',
            'xls', 'xlsx' => 'fa-solid fa-file-excel text-success',
            default => 'fa-solid fa-file-lines text-secondary',
        };
    };

    $getUserCode = fn($u) => $u->student_code ?? $u->code ?? $u->user_code ?? '';
@endphp

<!-- 1. HỘP LỜI MỜI THAM GIA NHÓM (HIỆN KHI CÓ BẠN MỜI VÀO NHÓM) -->
@if($pendingInvitations->count() > 0)
    <div class="card border-0 shadow-sm mb-4 border-start border-4 border-info">
        <div class="card-header bg-info-subtle py-2">
            <span class="fw-bold text-dark small text-uppercase">
                <i class="fa-solid fa-envelope-open-text text-primary me-1"></i> Bạn có lời mời tham gia nhóm thực hiện đề tài
            </span>
        </div>
        <div class="card-body">
            @foreach($pendingInvitations as $inv)
                <div class="p-3 rounded border bg-white {{ $loop->last ? '' : 'mb-3' }}">
                    <div class="row g-3 align-items-center">
                        <div class="col-lg-8">
                            <div class="small text-muted mb-1">
                                Nhóm trưởng <strong class="text-primary">{{ $inv->leader->name ?? '' }}</strong>
                                ({{ $inv->leader->email ?? '' }}) mời bạn cùng thực hiện đề tài:
                            </div>
                            <h6 class="fw-bold text-dark mb-1">
                                <span class="badge bg-primary me-1">{{ $inv->topic->code ?? '' }}</span>
                                {{ $inv->topic->title ?? '' }}
                            </h6>
                            <div class="small text-muted mb-2">
                                <strong>GVHD:</strong> {{ ($inv->topic->lecturer->academic_rank ?? '') . ' ' . ($inv->topic->lecturer->name ?? '') }}
                                • <strong>Đợt:</strong> {{ $inv->period->name ?? '' }}
                            </div>
                            <div class="small">
                                <strong>Danh sách thành viên dự kiến:</strong>
                                <div class="d-flex flex-wrap gap-2 mt-1">
                                    @foreach($inv->members as $mem)
                                        <span class="badge bg-light text-dark border py-1 px-2">
                                            {{ $mem->name }}
                                            @if($mem->pivot->is_leader)
                                                <span class="text-primary">(Nhóm trưởng)</span>
                                            @elseif($mem->pivot->status === 'accepted')
                                                <span class="text-success">(Đã đồng ý)</span>
                                            @elseif($mem->pivot->status === 'declined')
                                                <span class="text-danger">(Đã từ chối)</span>
                                            @else
                                                <span class="text-warning">(Chờ xác nhận)</span>
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4 text-lg-end">
                            <form action="{{ route('student.registrations.respond', $inv) }}" method="POST" class="d-inline">
                                @csrf
                                <input type="hidden" name="decision" value="accept">
                                <button type="submit" class="btn btn-success btn-sm fw-semibold mb-1">
                                    <i class="fa-solid fa-check me-1"></i> Đồng ý vào nhóm
                                </button>
                            </form>

                            <form action="{{ route('student.registrations.respond', $inv) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Bạn chắc chắn muốn từ chối lời mời vào nhóm này?')">
                                @csrf
                                <input type="hidden" name="decision" value="decline">
                                <button type="submit" class="btn btn-outline-danger btn-sm mb-1">
                                    <i class="fa-solid fa-xmark me-1"></i> Từ chối
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

<!-- 2. KHỐI TRẠNG THÁI ĐỀ TÀI CỦA TÔI (NẾU ĐÃ ĐĂNG KÝ / ĐÃ NHẬN LỜI MỜI) -->
@if($myRegistrations->count() > 0)
    @php
        $borderColor = match ($activeRegistration?->status) {
            'approved' => 'border-success',
            'pending' => 'border-warning',
            'inviting' => 'border-primary',
            default => 'border-danger',
        };
    @endphp
    <div class="card border-0 shadow-sm mb-4 border-start border-4 {{ $borderColor }}">
        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
            <span class="fw-bold text-primary small text-uppercase">
                <i class="fa-solid fa-bookmark me-1"></i> Trạng thái đăng ký đề tài của bạn
            </span>
        </div>
        <div class="card-body">
            @foreach($myRegistrations as $reg)
                <div class="p-3 rounded border {{ $loop->last ? '' : 'mb-3' }} bg-light">
                    <div class="row g-3 align-items-center">
                        <div class="col-lg-8">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="badge bg-primary">{{ $reg->topic->code ?? '' }}</span>
                                @if($reg->status === 'approved')
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> Giảng viên đã nhận hướng dẫn</span>
                                @elseif($reg->status === 'pending')
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i> Đang chờ GVHD xác nhận</span>
                                @elseif($reg->status === 'inviting')
                                    <span class="badge bg-info text-dark"><i class="fa-solid fa-users-gear me-1"></i> Đang chờ thành viên trong nhóm xác nhận</span>
                                @else
                                    <span class="badge bg-danger"><i class="fa-solid fa-circle-xmark me-1"></i> Bị từ chối</span>
                                @endif
                            </div>

                            <h6 class="fw-bold text-dark mb-1">{{ $reg->topic->title ?? '' }}</h6>
                            <div class="small text-muted mb-2">
                                <strong>GVHD:</strong> {{ ($reg->topic->lecturer->academic_rank ?? '') . ' ' . ($reg->topic->lecturer->name ?? '') }}
                                ({{ $reg->topic->lecturer->email ?? '' }})
                                • <strong>Đợt:</strong> {{ $reg->period->name ?? '' }}
                            </div>

                            <div class="small">
                                <strong>Thành viên nhóm (Tối đa {{ $reg->topic->max_students ?? 1 }} SV):</strong>
                                <div class="d-flex flex-wrap gap-2 mt-1">
                                    @foreach($reg->members as $mem)
                                        <span class="badge bg-white text-dark border py-1 px-2">
                                            <i class="fa-solid {{ $mem->pivot->is_leader ? 'fa-star text-warning' : 'fa-user text-secondary' }} me-1"></i>
                                            {{ $mem->name }}
                                            @if($getUserCode($mem)) ({{ $getUserCode($mem) }}) @endif

                                            @if($mem->pivot->is_leader)
                                                <span class="text-primary fw-semibold">- Nhóm trưởng</span>
                                            @elseif($mem->pivot->status === 'accepted')
                                                <span class="text-success fw-semibold">• Đã xác nhận</span>
                                            @elseif($mem->pivot->status === 'declined')
                                                <span class="text-danger fw-semibold">• Đã từ chối</span>
                                            @else
                                                <span class="text-warning fw-semibold">• Chờ đồng ý</span>
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            </div>

                            @if($reg->status === 'inviting')
                                <div class="small text-primary mt-2">
                                    <i class="fa-solid fa-circle-info me-1"></i>
                                    Đơn đăng ký chỉ được gửi lên Giảng viên sau khi tất cả thành viên được mời bấm <strong>"Đồng ý vào nhóm"</strong>.
                                </div>
                            @endif

                            @if($reg->status === 'rejected' && $reg->reject_reason)
                                <div class="alert alert-danger py-1 px-2 mt-2 mb-0 small">
                                    <strong>Lý do từ chối:</strong> {{ $reg->reject_reason }}
                                </div>
                            @endif
                        </div>

                        <div class="col-lg-4 text-lg-end">
                            @if($reg->topic && $reg->topic->attachment_path)
                                <a href="{{ route('topics.download', $reg->topic) }}" class="btn btn-outline-primary btn-sm mb-1">
                                    <i class="fa-solid fa-download me-1"></i> Tải tài liệu
                                </a>
                            @endif

                            @if($reg->status === 'inviting' && $reg->leader_id === Auth::id())
                                <form action="{{ route('student.registrations.submit-now', $reg) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Chốt nhóm với các thành viên đã xác nhận và gửi thẳng lên Giảng viên ngay bây giờ?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-success btn-sm fw-semibold mb-1">
                                        <i class="fa-solid fa-paper-plane me-1"></i> Gửi GV ngay
                                    </button>
                                </form>
                            @endif

                            @if(in_array($reg->status, ['inviting', 'pending']) && $reg->leader_id === Auth::id())
                                <form action="{{ route('student.registrations.cancel', $reg) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Bạn chắc chắn muốn hủy đăng ký đề tài này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm mb-1">
                                        <i class="fa-solid fa-ban me-1"></i> Hủy đăng ký
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

<!-- 3. BỘ LỌC & DANH SÁCH ĐỀ TÀI ĐÃ ĐƯỢC DUYỆT -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <form action="{{ route('student.topics.index') }}" method="GET" class="row g-2 align-items-center">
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
                <input type="text" name="search" class="form-control form-control-sm"
                       value="{{ request('search') }}" placeholder="Tìm mã hoặc tên đề tài...">
            </div>
            <div class="col-md-2">
                <select name="department_id" class="form-select form-select-sm">
                    <option value="">-- Bộ môn --</option>
                    @foreach($departments as $d)
                        <option value="{{ $d->id }}" {{ request('department_id') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="lecturer_id" class="form-select form-select-sm">
                    <option value="">-- Giảng viên HD --</option>
                    @foreach($lecturers as $gv)
                        <option value="{{ $gv->id }}" {{ request('lecturer_id') == $gv->id ? 'selected' : '' }}>
                            {{ $gv->academic_rank ? $gv->academic_rank . ' ' : '' }}{{ $gv->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> Lọc
                </button>
                <a href="{{ route('student.topics.index') }}" class="btn btn-outline-secondary btn-sm" title="Đặt lại bộ lọc">
                    <i class="fa-solid fa-rotate-right"></i>
                </a>
            </div>
            <div class="col-12 mt-2">
                <div class="form-check form-check-inline small">
                    <input class="form-check-input" type="checkbox" name="only_available" value="1" id="onlyAvailCheck"
                           {{ request('only_available') ? 'checked' : '' }} onchange="this.form.submit()">
                    <label class="form-check-label text-secondary fw-semibold" for="onlyAvailCheck">
                        Chỉ hiển thị đề tài còn chỗ nhận sinh viên
                    </label>
                </div>
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase">
                    <tr>
                        <th class="ps-3" style="width: 115px;">Mã ĐT</th>
                        <th>Tên đề tài & Tài liệu đính kèm</th>
                        <th>Giảng viên hướng dẫn</th>
                        <th class="text-center" style="width: 130px;">Số lượng SV</th>
                        <th class="text-end pe-3" style="width: 190px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topics as $t)
                        @php
                            $isTaken = $t->isTaken();
                        @endphp
                        <tr>
                            <td class="ps-3 fw-bold text-primary">{{ $t->code }}</td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $t->title }}</div>
                                <div class="small text-muted">
                                    {{ $t->department->name ?? '' }}
                                    @if($t->major) • Ngành: {{ $t->major->name }} @endif
                                    @if($t->researchField) • Lĩnh vực: {{ $t->researchField->name }} @endif
                                </div>
                                @if($t->attachment_path)
                                    <div class="mt-1">
                                        <a href="{{ route('topics.download', $t) }}"
                                           class="badge bg-light text-dark border text-decoration-none py-1 px-2">
                                            <i class="{{ $fileIcon($t->attachment_name) }} me-1"></i>
                                            {{ $t->attachment_name }}
                                            <i class="fa-solid fa-download ms-1 text-primary"></i>
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td class="small">
                                <div class="fw-semibold">
                                    {{ ($t->lecturer->academic_rank ?? '') ? $t->lecturer->academic_rank . ' ' : '' }}{{ $t->lecturer->name ?? '---' }}
                                </div>
                                <div class="text-muted">{{ $t->lecturer->email ?? '' }}</div>
                            </td>
                            <td class="text-center">
                                <div class="small fw-semibold text-dark">Tối đa {{ $t->max_students }} SV</div>
                                @if(!$isTaken)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle mt-1">
                                        Còn trống
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border mt-1">
                                        Đã có nhóm ĐK
                                    </span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <button type="button" class="btn btn-outline-info btn-sm" title="Xem chi tiết đề tài"
                                        data-bs-toggle="modal" data-bs-target="#studentViewTopicModal{{ $t->id }}">
                                    <i class="fa-solid fa-eye"></i>
                                </button>

                                @if($isLockedFromRegistering)
                                    <button type="button" class="btn btn-secondary btn-sm" disabled title="Bạn đang có đề tài hoặc lời mời nhóm chờ phản hồi">
                                        Đã có ĐT
                                    </button>
                                @elseif($isTaken)
                                    <button type="button" class="btn btn-outline-secondary btn-sm" disabled>
                                        Đã có nhóm ĐK
                                    </button>
                                @else
                                    <button type="button" class="btn btn-primary btn-sm fw-semibold"
                                            data-bs-toggle="modal" data-bs-target="#registerTopicModal{{ $t->id }}">
                                        <i class="fa-solid fa-pen-to-square me-1"></i> Đăng ký
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                Chưa có đề tài nào được phê duyệt trong đợt này.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($topics->hasPages())
        <div class="card-footer bg-white">{{ $topics->links() }}</div>
    @endif
</div>

<!-- MODALS CHI TIẾT & ĐĂNG KÝ ĐỀ TÀI -->
@foreach($topics as $t)
    @php $remSlots = $t->remainingSlots(); @endphp

    <!-- Modal Xem chi tiết -->
    <div class="modal fade" id="studentViewTopicModal{{ $t->id }}" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content bg-white shadow">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold text-primary">[{{ $t->code }}] {{ $t->title }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 small mb-3 bg-light p-3 rounded border">
                        <div class="col-md-6"><strong>Giảng viên hướng dẫn:</strong> {{ ($t->lecturer->academic_rank ?? '') . ' ' . ($t->lecturer->name ?? '') }}</div>
                        <div class="col-md-6"><strong>Email GVHD:</strong> {{ $t->lecturer->email ?? '---' }}</div>
                        <div class="col-md-6"><strong>Bộ môn:</strong> {{ $t->department->name ?? '---' }}</div>
                        <div class="col-md-6"><strong>Chuyên ngành:</strong> {{ $t->major->name ?? 'Chung' }} • <strong>Số SV tối đa:</strong> {{ $t->max_students }} SV</div>
                    </div>

                    @if($t->attachment_path)
                        <div class="mb-3 p-3 border rounded bg-primary-subtle d-flex justify-content-between align-items-center">
                            <div>
                                <div class="small fw-bold text-primary text-uppercase">Tài liệu / Đề cương đính kèm</div>
                                <div class="fw-semibold text-dark mt-1">
                                    <i class="{{ $fileIcon($t->attachment_name) }} me-1"></i> {{ $t->attachment_name }}
                                </div>
                            </div>
                            <a href="{{ route('topics.download', $t) }}" class="btn btn-primary btn-sm fw-semibold">
                                <i class="fa-solid fa-download me-1"></i> Tải về xem
                            </a>
                        </div>
                    @endif

                    <div class="mb-3">
                        <h6 class="fw-bold small text-uppercase text-secondary">Mô tả & Mục tiêu đề tài</h6>
                        <div class="p-3 border rounded bg-white" style="white-space: pre-line;">{{ $t->description ?: 'Không có mô tả chi tiết.' }}</div>
                    </div>
                    <div>
                        <h6 class="fw-bold small text-uppercase text-secondary">Yêu cầu kiến thức / Công nghệ</h6>
                        <div class="p-3 border rounded bg-white" style="white-space: pre-line;">{{ $t->requirements ?: 'Không có yêu cầu đặc biệt.' }}</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                    @if(!$isLockedFromRegistering && $remSlots > 0)
                        <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-dismiss="modal"
                                data-bs-toggle="modal" data-bs-target="#registerTopicModal{{ $t->id }}">
                            <i class="fa-solid fa-pen-to-square me-1"></i> Đăng ký đề tài này
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Đăng ký đề tài -->
    @if(!$isLockedFromRegistering && $remSlots > 0)
        <div class="modal fade" id="registerTopicModal{{ $t->id }}" tabindex="-1">
            <div class="modal-dialog">
                <form action="{{ route('student.topics.register', $t) }}" method="POST" class="modal-content bg-white shadow">
                    @csrf
                    <div class="modal-header bg-primary text-white">
                        <h6 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-1"></i> Đăng ký đề tài [{{ $t->code }}]</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="p-2 bg-light border rounded mb-3 small">
                            <div class="fw-bold text-dark">{{ $t->title }}</div>
                            <div class="text-muted mt-1">
                                GVHD: <strong>{{ ($t->lecturer->academic_rank ?? '') . ' ' . ($t->lecturer->name ?? '') }}</strong>
                                • Chỗ trống còn lại: <strong class="text-success">{{ $remSlots }}/{{ $t->max_students }} SV</strong>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Thành viên 1 (Nhóm trưởng - Bạn)</label>
                            <input type="text" class="form-control form-control-sm bg-light"
                                   value="{{ Auth::user()->name }} ({{ Auth::user()->email }})" readonly>
                        </div>

                        @if($remSlots > 1)
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">
                                    Mời bạn cùng nhóm (Tùy chọn - tối đa thêm {{ $remSlots - 1 }} SV)
                                </label>
                                @for($i = 2; $i <= $remSlots; $i++)
                                    <input type="text" name="teammates[]" class="form-control form-control-sm mb-2"
                                           placeholder="Thành viên {{ $i }}: Nhập MSSV hoặc Email trường (bỏ trống nếu làm 1 mình)">
                                @endfor
                                <div class="form-text small">
                                    Sau khi gửi, bạn cùng nhóm cần đăng nhập bấm <strong>"Đồng ý vào nhóm"</strong> thì đơn mới chính thức chuyển lên Giảng viên duyệt.
                                </div>
                            </div>
                        @endif

                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Lời nhắn / Giới thiệu kỹ năng gửi Giảng viên</label>
                            <textarea name="note" rows="3" class="form-control form-control-sm"
                                      placeholder="VD: Em/Nhóm em đã nắm vững Laravel và MySQL, xin phép thầy/cô cho nhóm em nhận đề tài này..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                            <i class="fa-solid fa-paper-plane me-1"></i> Xác nhận đăng ký
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach
@endsection