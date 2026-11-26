@extends('layouts.app')

@section('title', 'Duyệt Sinh viên đăng ký')
@section('page_title', 'Danh sách Sinh viên đăng ký Đề tài')

@section('content')

@php
    $getUserCode = fn($u) => $u->student_code ?? $u->code ?? $u->user_code ?? '';
@endphp

<!-- TABS TRẠNG THÁI -->
<ul class="nav nav-pills mb-3 gap-2">
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'pending' ? 'active bg-warning text-dark fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('lecturer.registrations.index', array_merge(request()->except('page'), ['status' => 'pending'])) }}">
            <i class="fa-solid fa-clock me-1"></i> Chờ xác nhận
            <span class="badge bg-danger ms-1">{{ $counts['pending'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'approved' ? 'active bg-success fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('lecturer.registrations.index', array_merge(request()->except('page'), ['status' => 'approved'])) }}">
            <i class="fa-solid fa-circle-check me-1"></i> Đã nhận hướng dẫn
            <span class="badge bg-secondary ms-1">{{ $counts['approved'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'leave_requests' ? 'active bg-dark fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('lecturer.registrations.index', array_merge(request()->except('page'), ['status' => 'leave_requests'])) }}">
            <i class="fa-solid fa-person-walking-arrow-right me-1"></i> Yêu cầu rời nhóm / Hủy
            @if($counts['leave_requests'] > 0)
                <span class="badge bg-danger ms-1">{{ $counts['leave_requests'] }}</span>
            @endif
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'rejected' ? 'active bg-danger fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('lecturer.registrations.index', array_merge(request()->except('page'), ['status' => 'rejected'])) }}">
            <i class="fa-solid fa-circle-xmark me-1"></i> Đã từ chối
            <span class="badge bg-secondary ms-1">{{ $counts['rejected'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'cancelled' ? 'active bg-secondary fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('lecturer.registrations.index', array_merge(request()->except('page'), ['status' => 'cancelled'])) }}">
            Đã hủy ({{ $counts['cancelled'] }})
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'all' ? 'active fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('lecturer.registrations.index', array_merge(request()->except('page'), ['status' => 'all'])) }}">
            Tất cả ({{ $counts['all'] }})
        </a>
    </li>
</ul>

@if($statusFilter === 'leave_requests')
    <!-- BẢNG YÊU CẦU RỜI NHÓM / HỦY ĐỒ ÁN -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 fw-bold text-dark">
            <i class="fa-solid fa-person-walking-arrow-right text-danger me-1"></i> Danh sách Sinh viên xin rời nhóm / hủy đồ án
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th class="ps-3">Sinh viên gửi yêu cầu</th>
                            <th>Đề tài đang thực hiện</th>
                            <th>Loại yêu cầu & Lý do</th>
                            <th>Trạng thái</th>
                            <th class="text-end pe-3" style="width: 190px;">Xét duyệt</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($leaveRequests as $lr)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark">{{ $lr->user->name ?? '' }}</div>
                                    <div class="small text-muted">{{ $getUserCode($lr->user) }} • {{ $lr->user->email ?? '' }}</div>
                                    <div class="small text-muted">Gửi lúc: {{ $lr->created_at->format('H:i d/m/Y') }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-primary">{{ $lr->registration->topic->code ?? '' }}</span>
                                    <div class="fw-semibold small mt-1">{{ $lr->registration->topic->title ?? '' }}</div>
                                    <div class="small text-muted">
                                        Thành viên hiện tại: {{ $lr->registration->acceptedMembers->count() }} SV
                                    </div>
                                </td>
                                <td class="small" style="max-width: 300px;">
                                    @if($lr->type === 'cancel_project')
                                        <span class="badge bg-danger mb-1">Xin hủy toàn bộ đồ án</span>
                                    @else
                                        <span class="badge bg-warning text-dark mb-1">Xin rời khỏi nhóm</span>
                                    @endif
                                    <div class="text-dark mt-1" style="white-space: pre-line;">{{ $lr->reason }}</div>
                                    @if($lr->lecturer_note)
                                        <div class="text-primary mt-1"><strong>Phản hồi GV:</strong> {{ $lr->lecturer_note }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($lr->status === 'pending')
                                        <span class="badge bg-warning-subtle text-dark border border-warning">Chờ duyệt</span>
                                    @elseif($lr->status === 'approved')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Đã chấp thuận</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Đã từ chối</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    @if($lr->status === 'pending')
                                        <div class="btn-group btn-group-sm">
                                            <form action="{{ route('lecturer.leave-requests.approve', $lr) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Xác nhận ĐỒNG Ý yêu cầu này của sinh viên {{ $lr->user->name }}?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-success">
                                                    <i class="fa-solid fa-check"></i> Duyệt
                                                </button>
                                            </form>
                                            <button type="button" class="btn btn-outline-danger"
                                                    data-bs-toggle="modal" data-bs-target="#rejectLeaveModal{{ $lr->id }}">
                                                <i class="fa-solid fa-xmark"></i> Từ chối
                                            </button>
                                        </div>
                                    @else
                                        <span class="small text-muted">Đã xử lý</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    Chưa có yêu cầu rời nhóm hoặc hủy đồ án nào từ sinh viên.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @foreach($leaveRequests as $lr)
        @if($lr->status === 'pending')
            <div class="modal fade" id="rejectLeaveModal{{ $lr->id }}" tabindex="-1">
                <div class="modal-dialog">
                    <form action="{{ route('lecturer.leave-requests.reject', $lr) }}" method="POST" class="modal-content bg-white shadow">
                        @csrf
                        @method('PATCH')
                        <div class="modal-header bg-danger text-white">
                            <h6 class="modal-title fw-bold">Từ chối yêu cầu của {{ $lr->user->name }}</h6>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label small fw-semibold">Lý do từ chối <span class="text-danger">*</span></label>
                            <textarea name="lecturer_note" rows="3" class="form-control form-control-sm"
                                      placeholder="VD: Đã qua thời hạn thay đổi nhóm, đề nghị sinh viên tiếp tục hoàn thành đồ án..." required></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                            <button type="submit" class="btn btn-danger btn-sm fw-semibold">Xác nhận từ chối</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach
@else
    <div class="card border-0 shadow-sm">
        <!-- BỘ LỌC -->
        <div class="card-header bg-white py-3">
            <form action="{{ route('lecturer.registrations.index') }}" method="GET" class="row g-2">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <div class="col-md-4">
                    <select name="period_id" class="form-select form-select-sm">
                        <option value="">-- Tất cả đợt đồ án --</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" {{ request('period_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <select name="topic_id" class="form-select form-select-sm">
                        <option value="">-- Lọc theo đề tài của tôi --</option>
                        @foreach($myTopics as $t)
                            <option value="{{ $t->id }}" {{ request('topic_id') == $t->id ? 'selected' : '' }}>
                                [{{ $t->code }}] {{ $t->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="fa-solid fa-filter me-1"></i> Lọc dữ liệu
                    </button>
                </div>
            </form>
        </div>

        <!-- BẢNG DANH SÁCH ĐĂNG KÝ -->
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th class="ps-3">Đề tài đăng ký</th>
                            <th>Nhóm sinh viên thực hiện</th>
                            <th>Lời nhắn / Ghi chú</th>
                            <th>Trạng thái</th>
                            <th class="text-end pe-3" style="width: 165px;">Xác nhận</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($registrations as $reg)
                            <tr>
                                <td class="ps-3">
                                    <span class="badge bg-primary mb-1">{{ $reg->topic->code ?? '' }}</span>
                                    <div class="fw-semibold text-dark">{{ $reg->topic->title ?? '' }}</div>
                                    <div class="small text-muted">
                                        Đợt: {{ $reg->period->name ?? '---' }}
                                        • Quy mô nhóm: <strong>{{ $reg->members->where('pivot.status', 'accepted')->count() }}/{{ $reg->topic->max_students ?? 1 }} SV</strong>
                                    </div>
                                </td>
                                <td>
                                    @foreach($reg->members->where('pivot.status', 'accepted') as $mem)
                                        <div class="small mb-1">
                                            <i class="fa-solid {{ $mem->pivot->is_leader ? 'fa-star text-warning' : 'fa-user text-secondary' }} me-1"></i>
                                            <strong>{{ $mem->name }}</strong>
                                            @if($getUserCode($mem)) <span class="text-primary">({{ $getUserCode($mem) }})</span> @endif
                                            <div class="text-muted ps-3" style="font-size: 0.78rem;">{{ $mem->email }}</div>
                                        </div>
                                    @endforeach
                                </td>
                                <td class="small" style="max-width: 260px;">
                                    <div class="text-dark">{{ $reg->note ?: 'Không có lời nhắn.' }}</div>
                                    <div class="text-muted mt-1" style="font-size: 0.75rem;">
                                        Gửi lúc: {{ $reg->created_at->format('H:i d/m/Y') }}
                                    </div>
                                    @if(in_array($reg->status, ['rejected', 'cancelled']) && $reg->reject_reason)
                                        <div class="text-danger mt-1">
                                            <strong>Lý do:</strong> {{ $reg->reject_reason }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if($reg->status === 'approved')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Đã nhận HD</span>
                                    @elseif($reg->status === 'pending')
                                        <span class="badge bg-warning-subtle text-dark border border-warning">Chờ duyệt</span>
                                    @elseif($reg->status === 'cancelled')
                                        <span class="badge bg-secondary-subtle text-dark border">Đã hủy</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Đã từ chối</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    @if($reg->status !== 'cancelled')
                                        <div class="btn-group btn-group-sm">
                                            @if($reg->status !== 'approved')
                                                <form action="{{ route('lecturer.registrations.approve', $reg) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-success" title="Chấp nhận hướng dẫn">
                                                        <i class="fa-solid fa-check"></i> Nhận
                                                    </button>
                                                </form>
                                            @endif

                                            @if($reg->status !== 'rejected')
                                                <button type="button" class="btn btn-outline-danger" title="Từ chối đăng ký"
                                                        data-bs-toggle="modal" data-bs-target="#rejectRegModal{{ $reg->id }}">
                                                    <i class="fa-solid fa-xmark"></i> Từ chối
                                                </button>
                                            @endif
                                        </div>
                                    @else
                                        <span class="small text-muted">Đã đóng</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    Chưa có sinh viên nào đăng ký đề tài trong mục này.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($registrations->hasPages())
            <div class="card-footer bg-white">{{ $registrations->links() }}</div>
        @endif
    </div>

    <!-- MODAL TỪ CHỐI ĐĂNG KÝ -->
    @foreach($registrations as $reg)
        <div class="modal fade" id="rejectRegModal{{ $reg->id }}" tabindex="-1">
            <div class="modal-dialog">
                <form action="{{ route('lecturer.registrations.reject', $reg) }}" method="POST" class="modal-content bg-white shadow">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header bg-danger text-white">
                        <h6 class="modal-title fw-bold"><i class="fa-solid fa-circle-xmark me-1"></i> Từ chối đăng ký đề tài</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small mb-2">
                            Đề tài: <strong>[{{ $reg->topic->code ?? '' }}] {{ $reg->topic->title ?? '' }}</strong><br>
                            Nhóm trưởng: <strong>{{ $reg->leader->name ?? '' }}</strong>
                        </p>
                        <label class="form-label small fw-semibold">Lý do từ chối <span class="text-danger">*</span></label>
                        <textarea name="reject_reason" rows="3" class="form-control form-control-sm"
                                  placeholder="VD: Đề tài này yêu cầu chuyên sâu về xử lý ảnh, nhóm chưa đáp ứng đủ nền tảng kỹ thuật..." required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-danger btn-sm fw-semibold">Xác nhận từ chối</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endif
@endsection