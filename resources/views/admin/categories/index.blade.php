@extends('layouts.app')

@section('title', 'Quản lý Danh mục & Đợt đồ án')
@section('page_title', 'Quản lý Danh mục & Đợt Đồ án / Thực tập')

@section('content')
@php
    $activeTab = session('active_tab', 'periods');
    $typeLabels = [
        'course_project' => 'Đồ án môn học',
        'graduation_project' => 'Đồ án tốt nghiệp',
        'internship' => 'Thực tập tốt nghiệp',
    ];
@endphp

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $errors->first() }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white pt-3 pb-0 border-bottom-0">
        <ul class="nav nav-tabs" id="categoryTabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link fw-semibold {{ $activeTab === 'periods' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-periods" type="button">
                    <i class="fa-solid fa-calendar-days me-1 text-primary"></i> Đợt đồ án & Thực tập ({{ $periods->count() }})
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold {{ $activeTab === 'departments' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-departments" type="button">
                    <i class="fa-solid fa-building-columns me-1 text-success"></i> Bộ môn ({{ $departments->count() }})
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold {{ $activeTab === 'majors' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-majors" type="button">
                    <i class="fa-solid fa-graduation-cap me-1 text-info"></i> Chuyên ngành ({{ $majors->count() }})
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold {{ $activeTab === 'fields' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-fields" type="button">
                    <i class="fa-solid fa-tags me-1 text-warning"></i> Lĩnh vực nghiên cứu ({{ $researchFields->count() }})
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body tab-content">
        <!-- ==================== TAB 1: ĐỢT ĐỒ ÁN / THỰC TẬP ==================== -->
        <div class="tab-pane fade {{ $activeTab === 'periods' ? 'show active' : '' }}" id="tab-periods">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-muted small">Quản lý thời gian mở đăng ký đề tài và hạn nộp báo cáo cho từng học kỳ.</span>
                <button class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#createPeriodModal">
                    <i class="fa-solid fa-plus me-1"></i> Mở đợt mới
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle border">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>Tên đợt</th>
                            <th>Loại hình</th>
                            <th>Năm học / HK</th>
                            <th>Hạn ĐK đề tài</th>
                            <th>Hạn nộp báo cáo</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($periods as $p)
                            <tr>
                                <td class="fw-semibold">{{ $p->name }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $typeLabels[$p->type] ?? $p->type }}</span></td>
                                <td class="small">{{ $p->academic_year }} (HK{{ $p->semester }})</td>
                                <td class="small text-primary fw-semibold">{{ $p->registration_deadline?->format('d/m/Y H:i') }}</td>
                                <td class="small text-danger fw-semibold">{{ $p->submission_deadline?->format('d/m/Y H:i') }}</td>
                                <td>
                                    @if($p->status === 'active')
                                        <span class="badge bg-success">Đang mở</span>
                                    @elseif($p->status === 'upcoming')
                                        <span class="badge bg-warning text-dark">Sắp mở</span>
                                    @else
                                        <span class="badge bg-secondary">Đã đóng</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editPeriodModal{{ $p->id }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form action="{{ route('admin.categories.periods.destroy', $p) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa đợt này?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-4 text-muted">Chưa có đợt đồ án nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== TAB 2: BỘ MÔN ==================== -->
        <div class="tab-pane fade {{ $activeTab === 'departments' ? 'show active' : '' }}" id="tab-departments">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-muted small">Danh sách các Bộ môn quản lý giảng viên và đề tài.</span>
                <button class="btn btn-success btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#createDeptModal">
                    <i class="fa-solid fa-plus me-1"></i> Thêm bộ môn
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle border">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>Mã bộ môn</th>
                            <th>Tên bộ môn</th>
                            <th>Mô tả</th>
                            <th>Quy mô</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($departments as $d)
                            <tr>
                                <td class="fw-bold text-primary">{{ $d->code }}</td>
                                <td class="fw-semibold">{{ $d->name }}</td>
                                <td class="small text-muted">{{ $d->description ?? '---' }}</td>
                                <td class="small">
                                    <span class="badge bg-info-subtle text-dark">{{ $d->majors_count }} chuyên ngành</span>
                                    <span class="badge bg-secondary-subtle text-dark">{{ $d->users_count }} tài khoản</span>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editDeptModal{{ $d->id }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form action="{{ route('admin.categories.departments.destroy', $d) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa bộ môn {{ $d->name }}?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-4 text-muted">Chưa có bộ môn nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== TAB 3: CHUYÊN NGÀNH ==================== -->
        <div class="tab-pane fade {{ $activeTab === 'majors' ? 'show active' : '' }}" id="tab-majors">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-muted small">Danh mục ngành / chuyên ngành đào tạo của sinh viên.</span>
                <button class="btn btn-info text-white btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#createMajorModal">
                    <i class="fa-solid fa-plus me-1"></i> Thêm chuyên ngành
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle border">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>Mã ngành</th>
                            <th>Tên chuyên ngành</th>
                            <th>Thuộc bộ môn</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($majors as $m)
                            <tr>
                                <td class="fw-bold text-primary">{{ $m->code }}</td>
                                <td class="fw-semibold">{{ $m->name }}</td>
                                <td>{{ $m->department->name ?? '---' }}</td>
                                <td class="text-end">
                                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editMajorModal{{ $m->id }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form action="{{ route('admin.categories.majors.destroy', $m) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa chuyên ngành này?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted">Chưa có chuyên ngành nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== TAB 4: LĨNH VỰC NGHIÊN CỨU ==================== -->
        <div class="tab-pane fade {{ $activeTab === 'fields' ? 'show active' : '' }}" id="tab-fields">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-muted small">Các hướng công nghệ / lĩnh vực dùng để phân loại đề tài (Web, AI, Mobile, IoT...).</span>
                <button class="btn btn-warning btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#createFieldModal">
                    <i class="fa-solid fa-plus me-1"></i> Thêm lĩnh vực
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle border">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>#</th>
                            <th>Tên lĩnh vực nghiên cứu</th>
                            <th>Bộ môn phụ trách</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($researchFields as $idx => $f)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td class="fw-semibold">{{ $f->name }}</td>
                                <td>{{ $f->department->name ?? 'Dùng chung toàn khoa' }}</td>
                                <td class="text-end">
                                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editFieldModal{{ $f->id }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form action="{{ route('admin.categories.fields.destroy', $f) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa lĩnh vực này?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted">Chưa có lĩnh vực nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ==================== CÁC MODAL THÊM MỚI ==================== -->
<!-- Modal Thêm Đợt -->
<div class="modal fade" id="createPeriodModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('admin.categories.periods.store') }}" method="POST" class="modal-content bg-white shadow">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Mở Đợt đồ án / Thực tập mới</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tên đợt <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="VD: Đợt 2 - Đồ án tốt nghiệp HK2 (2026-2027)" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Loại hình <span class="text-danger">*</span></label>
                        <select name="type" class="form-select form-select-sm">
                            <option value="graduation_project">Đồ án tốt nghiệp</option>
                            <option value="course_project">Đồ án môn học</option>
                            <option value="internship">Thực tập tốt nghiệp</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Năm học <span class="text-danger">*</span></label>
                        <input type="text" name="academic_year" class="form-control form-control-sm" value="2026-2027" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Học kỳ <span class="text-danger">*</span></label>
                        <select name="semester" class="form-select form-select-sm">
                            <option value="1">Học kỳ 1</option>
                            <option value="2">Học kỳ 2</option>
                            <option value="3">Học kỳ Hè (3)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Trạng thái <span class="text-danger">*</span></label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="active">Đang mở (Active)</option>
                            <option value="upcoming">Sắp mở (Upcoming)</option>
                            <option value="closed">Đã đóng (Closed)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Ngày bắt đầu đợt <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Ngày kết thúc đợt <span class="text-danger">*</span></label>
                        <input type="date" name="end_date" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-primary">Hạn chót SV đăng ký đề tài <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="registration_deadline" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-danger">Hạn chót nộp báo cáo cuối kỳ <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="submission_deadline" class="form-control form-control-sm" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">Lưu đợt mới</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Thêm Bộ môn -->
<div class="modal fade" id="createDeptModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.categories.departments.store') }}" method="POST" class="modal-content bg-white shadow">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Thêm Bộ môn mới</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Mã bộ môn <span class="text-danger">*</span></label>
                    <input type="text" name="code" class="form-control form-control-sm" placeholder="VD: BM_HTTT" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tên bộ môn <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="VD: Bộ môn Hệ thống thông tin" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Mô tả</label>
                    <textarea name="description" class="form-control form-control-sm" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                <button type="submit" class="btn btn-success btn-sm fw-semibold">Thêm bộ môn</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Thêm Chuyên ngành -->
<div class="modal fade" id="createMajorModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.categories.majors.store') }}" method="POST" class="modal-content bg-white shadow">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Thêm Chuyên ngành mới</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Thuộc Bộ môn <span class="text-danger">*</span></label>
                    <select name="department_id" class="form-select form-select-sm" required>
                        @foreach($departments as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Mã chuyên ngành <span class="text-danger">*</span></label>
                    <input type="text" name="code" class="form-control form-control-sm" placeholder="VD: 7480202" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tên chuyên ngành <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="VD: An toàn thông tin" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                <button type="submit" class="btn btn-info text-white btn-sm fw-semibold">Thêm chuyên ngành</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Thêm Lĩnh vực -->
<div class="modal fade" id="createFieldModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.categories.fields.store') }}" method="POST" class="modal-content bg-white shadow">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Thêm Lĩnh vực nghiên cứu</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Bộ môn phụ trách</label>
                    <select name="department_id" class="form-select form-select-sm">
                        <option value="">-- Dùng chung toàn khoa --</option>
                        @foreach($departments as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tên lĩnh vực <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="VD: Khoa học dữ liệu & Big Data" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                <button type="submit" class="btn btn-warning btn-sm fw-semibold">Thêm lĩnh vực</button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== CÁC MODAL CHỈNH SỬA ==================== -->
@foreach($periods as $p)
    <div class="modal fade" id="editPeriodModal{{ $p->id }}" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form action="{{ route('admin.categories.periods.update', $p) }}" method="POST" class="modal-content bg-white shadow">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Sửa Đợt: {{ $p->name }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Tên đợt</label>
                            <input type="text" name="name" class="form-control form-control-sm" value="{{ $p->name }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Loại hình</label>
                            <select name="type" class="form-select form-select-sm">
                                <option value="graduation_project" {{ $p->type === 'graduation_project' ? 'selected' : '' }}>Đồ án tốt nghiệp</option>
                                <option value="course_project" {{ $p->type === 'course_project' ? 'selected' : '' }}>Đồ án môn học</option>
                                <option value="internship" {{ $p->type === 'internship' ? 'selected' : '' }}>Thực tập tốt nghiệp</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Năm học</label>
                            <input type="text" name="academic_year" class="form-control form-control-sm" value="{{ $p->academic_year }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Học kỳ</label>
                            <select name="semester" class="form-select form-select-sm">
                                <option value="1" {{ $p->semester == 1 ? 'selected' : '' }}>Học kỳ 1</option>
                                <option value="2" {{ $p->semester == 2 ? 'selected' : '' }}>Học kỳ 2</option>
                                <option value="3" {{ $p->semester == 3 ? 'selected' : '' }}>Học kỳ Hè (3)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Trạng thái</label>
                            <select name="status" class="form-select form-select-sm">
                                <option value="active" {{ $p->status === 'active' ? 'selected' : '' }}>Đang mở (Active)</option>
                                <option value="upcoming" {{ $p->status === 'upcoming' ? 'selected' : '' }}>Sắp mở (Upcoming)</option>
                                <option value="closed" {{ $p->status === 'closed' ? 'selected' : '' }}>Đã đóng (Closed)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Ngày bắt đầu đợt</label>
                            <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $p->start_date?->format('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Ngày kết thúc đợt</label>
                            <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $p->end_date?->format('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-primary">Hạn chót SV đăng ký đề tài</label>
                            <input type="datetime-local" name="registration_deadline" class="form-control form-control-sm" value="{{ $p->registration_deadline?->format('Y-m-d\TH:i') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-danger">Hạn chót nộp báo cáo cuối kỳ</label>
                            <input type="datetime-local" name="submission_deadline" class="form-control form-control-sm" value="{{ $p->submission_deadline?->format('Y-m-d\TH:i') }}" required>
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
@endforeach

@foreach($departments as $d)
    <div class="modal fade" id="editDeptModal{{ $d->id }}" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('admin.categories.departments.update', $d) }}" method="POST" class="modal-content bg-white shadow">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Sửa Bộ môn: {{ $d->name }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Mã bộ môn</label>
                        <input type="text" name="code" class="form-control form-control-sm" value="{{ $d->code }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tên bộ môn</label>
                        <input type="text" name="name" class="form-control form-control-sm" value="{{ $d->name }}" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Mô tả</label>
                        <textarea name="description" class="form-control form-control-sm" rows="2">{{ $d->description }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

@foreach($majors as $m)
    <div class="modal fade" id="editMajorModal{{ $m->id }}" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('admin.categories.majors.update', $m) }}" method="POST" class="modal-content bg-white shadow">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Sửa Chuyên ngành: {{ $m->name }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Thuộc Bộ môn</label>
                        <select name="department_id" class="form-select form-select-sm" required>
                            @foreach($departments as $d)
                                <option value="{{ $d->id }}" {{ $m->department_id == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Mã chuyên ngành</label>
                        <input type="text" name="code" class="form-control form-control-sm" value="{{ $m->code }}" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Tên chuyên ngành</label>
                        <input type="text" name="name" class="form-control form-control-sm" value="{{ $m->name }}" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

@foreach($researchFields as $f)
    <div class="modal fade" id="editFieldModal{{ $f->id }}" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('admin.categories.fields.update', $f) }}" method="POST" class="modal-content bg-white shadow">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Sửa Lĩnh vực nghiên cứu</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Bộ môn phụ trách</label>
                        <select name="department_id" class="form-select form-select-sm">
                            <option value="">-- Dùng chung toàn khoa --</option>
                            @foreach($departments as $d)
                                <option value="{{ $d->id }}" {{ $f->department_id == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Tên lĩnh vực</label>
                        <input type="text" name="name" class="form-control form-control-sm" value="{{ $f->name }}" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection