@extends('layouts.app')

@section('title', 'Quản lý Người dùng')
@section('page_title', 'Quản lý Tài khoản Người dùng')

@section('content')

@if(session()->has('imported_accounts') && count(session('imported_accounts')) > 0)
    <div class="alert alert-info border-info d-flex flex-wrap justify-content-between align-items-center gap-2 shadow-sm">
        <div>
            <i class="fa-solid fa-file-shield me-1"></i>
            Có <strong>{{ count(session('imported_accounts')) }} tài khoản</strong> vừa được tạo từ file Excel kèm mật khẩu khởi tạo.
        </div>
        <a href="{{ route('admin.users.export-imported') }}" class="btn btn-primary btn-sm fw-semibold">
            <i class="fa-solid fa-download me-1"></i> Tải file Excel Tài khoản & Mật khẩu gửi SV/GV
        </a>
    </div>
@endif

<div class="card border-0 shadow-sm">
    <!-- THANH CÔNG CỤ: BỘ LỌC ĐA TIÊU CHÍ + XUẤT / NHẬP EXCEL -->
    <div class="card-header bg-white py-3">
        <form action="{{ route('admin.users.index') }}" method="GET">
            <!-- Hàng 1: Tìm kiếm + Vai trò + Bộ môn + Chuyên ngành + Lớp -->
            <div class="row g-2 mb-2">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control form-control-sm"
                           value="{{ request('search') }}" placeholder="Tìm tên, email, MSSV, lớp...">
                </div>
                <div class="col-md-2">
                    <select name="role" class="form-select form-select-sm">
                        <option value="">-- Tất cả vai trò --</option>
                        @foreach($roles as $r)
                            <option value="{{ $r->slug }}" {{ request('role') == $r->slug ? 'selected' : '' }}>
                                {{ $r->name }}{{ !$r->is_active ? ' (Đã khóa)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="department_id" class="form-select form-select-sm">
                        <option value="">-- Tất cả bộ môn --</option>
                        @foreach($departments as $d)
                            <option value="{{ $d->id }}" {{ request('department_id') == $d->id ? 'selected' : '' }}>
                                {{ $d->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="major_id" class="form-select form-select-sm">
                        <option value="">-- Tất cả chuyên ngành --</option>
                        @foreach($majors as $m)
                            <option value="{{ $m->id }}" {{ request('major_id') == $m->id ? 'selected' : '' }}>
                                {{ $m->code }} - {{ $m->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="class_name" class="form-select form-select-sm border-primary-subtle">
                        <option value="">-- Tất cả lớp SV --</option>
                        @foreach($classes as $cls)
                            <option value="{{ $cls }}" {{ request('class_name') == $cls ? 'selected' : '' }}>
                                Lớp {{ $cls }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Hàng 2: Trạng thái + Nút Lọc / Xóa lọc + Các nút Xuất/Nhập Excel & Thêm mới -->
            <div class="row g-2 align-items-center justify-content-between">
                <div class="col-lg-5 d-flex flex-wrap gap-2 align-items-center">
                    <select name="status" class="form-select form-select-sm" style="width: 195px;">
                        <option value="">-- Trạng thái --</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Hoạt động</option>
                        <option value="blocked" {{ request('status') == 'blocked' ? 'selected' : '' }}>Đã khóa</option>
                        <option value="deleted" {{ request('status') == 'deleted' ? 'selected' : '' }}>Đã xóa mềm ({{ $deletedCount ?? 0 }})</option>
                    </select>

                    <button type="submit" class="btn btn-primary btn-sm fw-semibold px-3">
                        <i class="fa-solid fa-filter me-1"></i> Lọc dữ liệu
                    </button>

                    @if(request()->hasAny(['search', 'role', 'department_id', 'major_id', 'class_name', 'status']) && array_filter(request()->only(['search', 'role', 'department_id', 'major_id', 'class_name', 'status'])))
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa-solid fa-rotate-left me-1"></i> Xóa lọc
                        </a>
                    @endif
                </div>

                <div class="col-lg-7 text-lg-end d-flex flex-wrap gap-2 justify-content-lg-end">
                    <a href="{{ route('admin.users.export', request()->query()) }}" class="btn btn-outline-success btn-sm fw-semibold">
                        <i class="fa-solid fa-file-export me-1"></i> Xuất Excel ({{ $users->total() }} dòng)
                    </a>
                    <button type="button" class="btn btn-success btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#importExcelModal">
                        <i class="fa-solid fa-file-excel me-1"></i> Nhập Excel / CSV
                    </button>
                    <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#createUserModal">
                        <i class="fa-solid fa-user-plus me-1"></i> Thêm tài khoản
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- THANH THAO TÁC HÀNG LOẠT (TỰ ĐỘNG HIỆN KHI TICK CHỌN NGƯỜI DÙNG) -->
    <div id="bulkActionBar" class="bg-primary-subtle border-bottom border-primary-subtle px-3 py-2 d-none">
        <form id="bulkActionForm" action="{{ route('admin.users.bulk-action') }}" method="POST"
              class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            @csrf
            <input type="hidden" name="action" id="bulkActionInput">
            <div id="bulkSelectedIdsContainer"></div>

            <div class="small fw-semibold text-primary">
                <i class="fa-solid fa-check-double me-1"></i>
                Đã chọn <span id="selectedCountBadge" class="badge bg-primary fs-6 mx-1">0</span> tài khoản
                <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 ms-2" id="clearSelectionBtn">
                    Bỏ chọn
                </button>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if(request('status') === 'deleted')
                    <button type="button" class="btn btn-success btn-sm fw-semibold"
                            onclick="submitBulkAction('restore', 'Khôi phục tất cả các tài khoản đã chọn?')">
                        <i class="fa-solid fa-trash-arrow-up me-1"></i> Khôi phục đã chọn
                    </button>
                @else
                    <button type="button" class="btn btn-success btn-sm fw-semibold"
                            onclick="submitBulkAction('activate', 'Mở khóa hoạt động cho các tài khoản đã chọn?')">
                        <i class="fa-solid fa-lock-open me-1"></i> Mở khóa đã chọn
                    </button>
                    <button type="button" class="btn btn-warning btn-sm fw-semibold text-dark"
                            onclick="submitBulkAction('block', 'Vô hiệu hóa (khóa) toàn bộ các tài khoản đã chọn?')">
                        <i class="fa-solid fa-lock me-1"></i> Vô hiệu hóa đã chọn
                    </button>
                    <button type="button" class="btn btn-danger btn-sm fw-semibold"
                            onclick="submitBulkAction('soft_delete', 'Xóa mềm toàn bộ các tài khoản đã chọn? Dữ liệu đồ án lịch sử vẫn được giữ lại.')">
                        <i class="fa-solid fa-trash me-1"></i> Xóa mềm đã chọn
                    </button>
                @endif
            </div>
        </form>
    </div>

    <!-- BẢNG DANH SÁCH NGƯỜI DÙNG -->
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase">
                    <tr>
                        <th class="ps-3" style="width: 38px;">
                            <input type="checkbox" class="form-check-input" id="selectAllUsers" title="Chọn tất cả trong trang này">
                        </th>
                        <th>Mã số</th>
                        <th>Họ tên & Email</th>
                        <th>Vai trò</th>
                        <th>Đơn vị / Chuyên ngành / Lớp</th>
                        <th>Trạng thái</th>
                        <th class="text-end pe-3">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        @php
                            $canBulkSelect = !$u->is_head_admin && $u->id !== Auth::id();
                        @endphp
                        <tr class="{{ $u->trashed() ? 'table-secondary bg-opacity-25 text-muted' : ($u->is_head_admin ? 'table-warning bg-opacity-10' : '') }}">
                            <td class="ps-3">
                                @if($canBulkSelect)
                                    <input type="checkbox" class="form-check-input user-checkbox" value="{{ $u->id }}">
                                @else
                                    <input type="checkbox" class="form-check-input" disabled title="Tài khoản được bảo vệ">
                                @endif
                            </td>
                            <td class="fw-semibold text-primary">{{ $u->code ?? '---' }}</td>
                            <td>
                                <div class="fw-semibold d-flex align-items-center flex-wrap gap-1">
                                    <span>{{ ($u->academic_rank && !str_starts_with($u->name, $u->academic_rank)) ? $u->academic_rank . ' ' : '' }}{{ $u->name }}</span>
                                    @if($u->is_head_admin)
                                        <span class="badge bg-warning text-dark border border-warning-subtle shadow-sm">
                                            <i class="fa-solid fa-crown text-danger me-1"></i>Quản trị viên chính
                                        </span>
                                    @endif
                                </div>
                                <div class="small text-muted">{{ $u->email }} {{ $u->phone ? '• ' . $u->phone : '' }}</div>
                            </td>
                            <td>
                                @if($u->is_head_admin)
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-semibold">
                                        <i class="fa-solid fa-shield-halved me-1"></i>Quản trị viên chính (Head Admin)
                                    </span>
                                @else
                                    <span class="badge bg-info-subtle text-dark border border-info-subtle">
                                        {{ $u->roleInfo->name ?? $u->role }}
                                    </span>
                                    @if($u->roleInfo && !$u->roleInfo->is_active)
                                        <span class="badge bg-warning text-dark ms-1" title="Vai trò này đang bị vô hiệu hóa">Vai trò bị khóa</span>
                                    @endif
                                @endif
                            </td>
                            <td class="small">
                                <div>{{ $u->department->name ?? 'Chưa gán bộ môn' }}</div>
                                <div class="text-muted">
                                    {{ $u->major->name ?? '' }}
                                    @if($u->class_name)
                                        <span class="badge bg-light text-dark border ms-1">{{ $u->class_name }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if($u->trashed())
                                    <span class="badge bg-secondary-subtle text-dark border">
                                        <i class="fa-solid fa-trash-can me-1"></i>Đã xóa mềm
                                    </span>
                                @elseif($u->status === 'active')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Hoạt động</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Đã khóa</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                @if($u->trashed())
                                    <form action="{{ route('admin.users.restore', $u->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Khôi phục tài khoản {{ $u->name }}?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-outline-success btn-sm fw-semibold" title="Khôi phục tài khoản">
                                            <i class="fa-solid fa-trash-arrow-up me-1"></i> Khôi phục
                                        </button>
                                    </form>
                                @elseif($u->is_head_admin && !Auth::user()->is_head_admin)
                                    <span class="badge bg-light text-muted border">
                                        <i class="fa-solid fa-lock me-1"></i>Tài khoản được bảo vệ
                                    </span>
                                @else
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary" title="Sửa & Gán vai trò"
                                                data-bs-toggle="modal" data-bs-target="#editUserModal{{ $u->id }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>

                                        @if(!$u->is_head_admin && $u->id !== Auth::id())
                                            <form action="{{ route('admin.users.toggle-status', $u) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-outline-{{ $u->status === 'active' ? 'warning' : 'success' }}"
                                                        title="{{ $u->status === 'active' ? 'Khóa tài khoản' : 'Mở khóa' }}">
                                                    <i class="fa-solid fa-{{ $u->status === 'active' ? 'lock' : 'lock-open' }}"></i>
                                                </button>
                                            </form>
                                        @endif

                                        <form action="{{ route('admin.users.reset-password', $u) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Đặt lại mật khẩu của {{ $u->name }} về 12345678?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-secondary" title="Reset mật khẩu về 12345678">
                                                <i class="fa-solid fa-key"></i>
                                            </button>
                                        </form>

                                        @if(!$u->is_head_admin && $u->id !== Auth::id())
                                            <form action="{{ route('admin.users.destroy', $u) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Xóa mềm tài khoản {{ $u->name }}? Dữ liệu đồ án lịch sử vẫn được giữ lại.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger" title="Xóa mềm tài khoản">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Không tìm thấy tài khoản nào phù hợp với điều kiện lọc.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($users->hasPages())
        <div class="card-footer bg-white">
            {{ $users->links() }}
        </div>
    @endif
</div>

<!-- CÁC MODAL SỬA NGƯỜI DÙNG -->
@foreach($users as $u)
    @if(!$u->trashed() && (!$u->is_head_admin || Auth::user()->is_head_admin))
        <div class="modal fade" id="editUserModal{{ $u->id }}" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <form action="{{ route('admin.users.update', $u) }}" method="POST" class="modal-content bg-white shadow">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold">
                            Cập nhật & Phân vai trò: {{ $u->name }}
                            @if($u->is_head_admin)
                                <span class="badge bg-warning text-dark ms-1">
                                    <i class="fa-solid fa-crown text-danger me-1"></i>Quản trị viên chính
                                </span>
                            @endif
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Mã SV / GV</label>
                                <input type="text" name="code" class="form-control form-control-sm" value="{{ $u->code }}">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control form-control-sm" value="{{ $u->name }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control form-control-sm" value="{{ $u->email }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Số điện thoại</label>
                                <input type="text" name="phone" class="form-control form-control-sm" value="{{ $u->phone }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-primary">Vai trò (Role) <span class="text-danger">*</span></label>
                                @if($u->is_head_admin)
                                    <input type="hidden" name="role" value="admin">
                                    <input type="text" class="form-control form-control-sm bg-light fw-semibold text-danger" value="Quản trị viên chính (Cố định)" readonly>
                                @else
                                    <select name="role" class="form-select form-select-sm border-primary" required>
                                        @foreach($activeRoles as $r)
                                            <option value="{{ $r->slug }}" {{ $u->role === $r->slug ? 'selected' : '' }}>
                                                {{ $r->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Trạng thái</label>
                                @if($u->is_head_admin)
                                    <input type="hidden" name="status" value="active">
                                    <input type="text" class="form-control form-control-sm bg-light text-success fw-semibold" value="Hoạt động (Không thể khóa)" readonly>
                                @else
                                    <select name="status" class="form-select form-select-sm">
                                        <option value="active" {{ $u->status === 'active' ? 'selected' : '' }}>Hoạt động</option>
                                        <option value="blocked" {{ $u->status === 'blocked' ? 'selected' : '' }}>Khóa tài khoản</option>
                                    </select>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Bộ môn</label>
                                <select name="department_id" class="form-select form-select-sm">
                                    <option value="">-- Không chọn --</option>
                                    @foreach($departments as $d)
                                        <option value="{{ $d->id }}" {{ $u->department_id == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Chuyên ngành</label>
                                <select name="major_id" class="form-select form-select-sm">
                                    <option value="">-- Không chọn --</option>
                                    @foreach($majors as $m)
                                        <option value="{{ $m->id }}" {{ $u->major_id == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Lớp hành chính (nếu là SV)</label>
                                <input type="text" name="class_name" class="form-control form-control-sm" value="{{ $u->class_name }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Học hàm / Học vị (nếu là GV)</label>
                                <input type="text" name="academic_rank" class="form-control form-control-sm" value="{{ $u->academic_rank }}" placeholder="VD: ThS., TS.">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold">Lưu thay đổi</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach

<!-- MODAL THÊM TÀI KHOẢN THỦ CÔNG -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('admin.users.store') }}" method="POST" class="modal-content bg-white shadow">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-user-plus text-primary me-1"></i> Thêm tài khoản mới</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Mã SV / GV</label>
                        <input type="text" name="code" class="form-control form-control-sm" placeholder="VD: 2200123 hoặc GV010">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Số điện thoại</label>
                        <input type="text" name="phone" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Vai trò <span class="text-danger">*</span></label>
                        <select name="role" class="form-select form-select-sm" required>
                            @foreach($activeRoles as $r)
                                <option value="{{ $r->slug }}">{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Mật khẩu khởi tạo</label>
                        <input type="text" name="password" class="form-control form-control-sm" placeholder="Để trống mặc định là 12345678">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Bộ môn</label>
                        <select name="department_id" class="form-select form-select-sm">
                            <option value="">-- Chọn bộ môn --</option>
                            @foreach($departments as $d)
                                <option value="{{ $d->id }}">{{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Chuyên ngành</label>
                        <select name="major_id" class="form-select form-select-sm">
                            <option value="">-- Chọn chuyên ngành --</option>
                            @foreach($majors as $m)
                                <option value="{{ $m->id }}">{{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Lớp hành chính (SV)</label>
                        <input type="text" name="class_name" class="form-control form-control-sm" placeholder="VD: CNTT2211">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Học hàm / Học vị (GV)</label>
                        <input type="text" name="academic_rank" class="form-control form-control-sm" placeholder="VD: ThS., TS.">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">Tạo tài khoản</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL NHẬP FILE EXCEL / CSV -->
<div class="modal fade" id="importExcelModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.users.import') }}" method="POST" enctype="multipart/form-data" class="modal-content bg-white shadow">
            @csrf
            <div class="modal-header bg-success text-white">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-file-excel me-1"></i> Nhập danh sách tài khoản từ Excel / CSV</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small mb-3">
                    <div class="fw-semibold mb-1">Cấu trúc 8 cột chuẩn trong file Excel:</div>
                    <code>ma_so | ho_ten | email | so_dien_thoai | vai_tro | ma_bo_mon | ma_chuyen_nganh | lop_hoac_hoc_vi</code>
                    <div class="mt-2">
                        <a href="{{ route('admin.users.template') }}" class="btn btn-outline-success btn-sm">
                            <i class="fa-solid fa-download me-1"></i> Tải file mẫu chuẩn (.csv mở bằng Excel)
                        </a>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Chọn file Excel (<code>.xlsx</code>) hoặc CSV (<code>.csv</code>) <span class="text-danger">*</span></label>
                    <input type="file" name="file" class="form-control" accept=".xlsx,.csv" required>
                </div>

                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="random_password" value="1" id="randomPasswordCheck" checked>
                    <label class="form-check-label small fw-semibold" for="randomPasswordCheck">
                        Tự sinh mật khẩu ngẫu nhiên 8 ký tự cho từng tài khoản (bảo mật hơn)
                    </label>
                </div>
                <small class="text-muted d-block">
                    Nếu tắt tùy chọn trên, mật khẩu mặc định sẽ là <strong>12345678</strong>. Sau khi nhập xong, bạn có thể tải ngay file Excel kèm danh sách mật khẩu để gửi cho sinh viên.
                </small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                <button type="submit" class="btn btn-success btn-sm fw-semibold">Bắt đầu nhập dữ liệu</button>
            </div>
        </form>
    </div>
</div>

<script>
    const selectAllCheckbox = document.getElementById('selectAllUsers');
    const rowCheckboxes = Array.from(document.querySelectorAll('.user-checkbox'));
    const bulkActionBar = document.getElementById('bulkActionBar');
    const selectedCountBadge = document.getElementById('selectedCountBadge');
    const clearSelectionBtn = document.getElementById('clearSelectionBtn');

    function updateBulkBar() {
        const checked = rowCheckboxes.filter(cb => cb.checked);
        selectedCountBadge.textContent = checked.length;

        if (checked.length > 0) {
            bulkActionBar.classList.remove('d-none');
        } else {
            bulkActionBar.classList.add('d-none');
        }

        if (selectAllCheckbox && rowCheckboxes.length > 0) {
            selectAllCheckbox.checked = (checked.length === rowCheckboxes.length);
            selectAllCheckbox.indeterminate = (checked.length > 0 && checked.length < rowCheckboxes.length);
        }
    }

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function () {
            rowCheckboxes.forEach(cb => cb.checked = this.checked);
            updateBulkBar();
        });
    }

    rowCheckboxes.forEach(cb => {
        cb.addEventListener('change', updateBulkBar);
    });

    if (clearSelectionBtn) {
        clearSelectionBtn.addEventListener('click', function () {
            rowCheckboxes.forEach(cb => cb.checked = false);
            updateBulkBar();
        });
    }

    function submitBulkAction(action, confirmMsg) {
        const checked = rowCheckboxes.filter(cb => cb.checked);
        if (checked.length === 0) return;

        if (!confirm(confirmMsg + ` (${checked.length} tài khoản)`)) {
            return;
        }

        document.getElementById('bulkActionInput').value = action;
        const container = document.getElementById('bulkSelectedIdsContainer');
        container.innerHTML = '';

        checked.forEach(cb => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'user_ids[]';
            input.value = cb.value;
            container.appendChild(input);
        });

        document.getElementById('bulkActionForm').submit();
    }
</script>
@endsection