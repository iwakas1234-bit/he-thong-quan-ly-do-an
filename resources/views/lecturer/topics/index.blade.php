@extends('layouts.app')

@section('title', 'Đề xuất Đề tài')
@section('page_title', 'Quản lý & Đề xuất Đề tài của Giảng viên')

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
@endphp

<!-- 4 THẺ THỐNG KÊ NHANH -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm border-start border-4 border-primary">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">Tổng đề tài đã tạo</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ $stats['total'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm border-start border-4 border-warning">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">Chờ Bộ môn duyệt</div>
                <div class="fs-4 fw-bold text-warning mt-1">{{ $stats['pending'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm border-start border-4 border-success">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">Đã được phê duyệt</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ $stats['approved'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm border-start border-4 border-danger">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">Cần sửa / Đã hủy</div>
                <div class="fs-4 fw-bold text-danger mt-1">{{ $stats['rejected'] + ($stats['cancelled'] ?? 0) }}</div>
            </div>
        </div>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger small py-2">
        <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $errors->first() }}
    </div>
@endif

<div class="card border-0 shadow-sm">
    <!-- THANH LỌC & NÚT ĐỀ XUẤT MỚI -->
    <div class="card-header bg-white py-3">
        <div class="row g-2 align-items-center justify-content-between">
            <div class="col-lg-8">
                <form action="{{ route('lecturer.topics.index') }}" method="GET" class="row g-2">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control form-control-sm"
                               value="{{ request('search') }}" placeholder="Tìm mã hoặc tên đề tài...">
                    </div>
                    <div class="col-md-4">
                        <select name="period_id" class="form-select form-select-sm">
                            <option value="">-- Tất cả đợt đồ án --</option>
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}" {{ request('period_id') == $p->id ? 'selected' : '' }}>
                                    {{ $p->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">-- Trạng thái --</option>
                            <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Bản nháp</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Chờ duyệt</option>
                            <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Đã duyệt</option>
                            <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Từ chối / Sửa lại</option>
                            <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Đã hủy</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </div>
                </form>
            </div>

            <div class="col-lg-4 text-lg-end">
                <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#createTopicModal">
                    <i class="fa-solid fa-plus me-1"></i> Đề xuất đề tài mới
                </button>
            </div>
        </div>
    </div>

    <!-- DANH SÁCH ĐỀ TÀI CỦA GIẢNG VIÊN -->
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase">
                    <tr>
                        <th class="ps-3" style="width: 115px;">Mã ĐT</th>
                        <th>Tên đề tài & Tài liệu đính kèm</th>
                        <th>Đợt đồ án</th>
                        <th class="text-center">SL SV</th>
                        <th>Trạng thái</th>
                        <th class="text-end pe-3">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topics as $t)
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

                                @if($t->status === 'rejected' && $t->reject_reason)
                                    <div class="alert alert-danger py-1 px-2 mt-1 mb-0 small">
                                        <strong><i class="fa-solid fa-comment-dots me-1"></i>Góp ý từ Bộ môn:</strong> {{ $t->reject_reason }}
                                    </div>
                                @endif

                                @if($t->status === 'cancelled' && $t->cancel_reason)
                                    <div class="alert alert-secondary py-1 px-2 mt-1 mb-0 small">
                                        <strong><i class="fa-solid fa-ban me-1"></i>Lý do hủy đề tài:</strong> {{ $t->cancel_reason }}
                                    </div>
                                @endif
                            </td>
                            <td class="small">{{ $t->period->name ?? '---' }}</td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border">{{ $t->max_students }} SV</span>
                            </td>
                            <td>
                                @if($t->status === 'approved')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="fa-solid fa-circle-check me-1"></i> Đã phê duyệt
                                    </span>
                                @elseif($t->status === 'pending')
                                    <span class="badge bg-warning-subtle text-dark border border-warning">
                                        <i class="fa-solid fa-clock me-1"></i> Chờ Bộ môn duyệt
                                    </span>
                                @elseif($t->status === 'rejected')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                        <i class="fa-solid fa-rotate-left me-1"></i> Cần chỉnh sửa
                                    </span>
                                @elseif($t->status === 'cancelled')
                                    <span class="badge bg-dark-subtle text-dark border">
                                        <i class="fa-solid fa-ban me-1"></i> Đã hủy
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border">Bản nháp</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-info" title="Xem chi tiết"
                                            data-bs-toggle="modal" data-bs-target="#viewTopicModal{{ $t->id }}">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>

                                    @if($t->status === 'approved')
                                        <button type="button" class="btn btn-outline-danger" title="Hủy đề tài này"
                                                data-bs-toggle="modal" data-bs-target="#cancelTopicModal{{ $t->id }}">
                                            <i class="fa-solid fa-ban"></i>
                                        </button>
                                    @elseif($t->status !== 'cancelled')
                                        @if($t->status === 'draft')
                                            <form action="{{ route('lecturer.topics.submit', $t) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-outline-success" title="Gửi lên Bộ môn duyệt">
                                                    <i class="fa-solid fa-paper-plane"></i>
                                                </button>
                                            </form>
                                        @endif

                                        <button type="button" class="btn btn-outline-primary" title="Chỉnh sửa đề tài"
                                                data-bs-toggle="modal" data-bs-target="#editTopicModal{{ $t->id }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>

                                        <form action="{{ route('lecturer.topics.destroy', $t) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Xóa đề tài {{ $t->code }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger" title="Xóa đề tài">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                Bạn chưa đề xuất đề tài nào. Hãy bấm <strong>"Đề xuất đề tài mới"</strong> để bắt đầu.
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

<!-- MODAL XEM CHI TIẾT, HỦY & SỬA ĐỀ TÀI -->
@foreach($topics as $t)
    <!-- Modal Xem chi tiết -->
    <div class="modal fade" id="viewTopicModal{{ $t->id }}" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content bg-white shadow">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold text-primary">[{{ $t->code }}] {{ $t->title }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 small mb-3 bg-light p-3 rounded border">
                        <div class="col-md-6"><strong>Đợt đồ án:</strong> {{ $t->period->name ?? '---' }}</div>
                        <div class="col-md-6"><strong>Bộ môn tiếp nhận:</strong> {{ $t->department->name ?? '---' }}</div>
                        <div class="col-md-6"><strong>Chuyên ngành:</strong> {{ $t->major->name ?? 'Tất cả chuyên ngành' }}</div>
                        <div class="col-md-6"><strong>Lĩnh vực:</strong> {{ $t->researchField->name ?? '---' }} • <strong>Tối đa:</strong> {{ $t->max_students }} SV</div>
                    </div>

                    @if($t->attachment_path)
                        <div class="mb-3 p-3 border rounded bg-primary-subtle d-flex justify-content-between align-items-center">
                            <div>
                                <div class="small fw-bold text-primary text-uppercase">Tài liệu / Mã nguồn đính kèm</div>
                                <div class="fw-semibold text-dark mt-1">
                                    <i class="{{ $fileIcon($t->attachment_name) }} me-1"></i> {{ $t->attachment_name }}
                                </div>
                            </div>
                            <a href="{{ route('topics.download', $t) }}" class="btn btn-primary btn-sm fw-semibold">
                                <i class="fa-solid fa-download me-1"></i> Tải file về xem
                            </a>
                        </div>
                    @endif

                    <div class="mb-3">
                        <h6 class="fw-bold small text-uppercase text-secondary">Mô tả & Mục tiêu đề tài</h6>
                        <div class="p-3 border rounded bg-white" style="white-space: pre-line;">{{ $t->description ?: 'Chưa nhập mô tả chi tiết.' }}</div>
                    </div>
                    <div>
                        <h6 class="fw-bold small text-uppercase text-secondary">Yêu cầu kiến thức / Công nghệ</h6>
                        <div class="p-3 border rounded bg-white" style="white-space: pre-line;">{{ $t->requirements ?: 'Không có yêu cầu đặc biệt.' }}</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Hủy đề tài đã duyệt -->
    @if($t->status === 'approved')
        <div class="modal fade" id="cancelTopicModal{{ $t->id }}" tabindex="-1">
            <div class="modal-dialog">
                <form action="{{ route('lecturer.topics.cancel', $t) }}" method="POST" class="modal-content bg-white shadow">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header bg-danger text-white">
                        <h6 class="modal-title fw-bold">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i> Hủy đề tài [{{ $t->code }}]
                        </h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning small">
                            <strong>Lưu ý quan trọng:</strong> Nếu đề tài này đã có sinh viên đăng ký hoặc đang thực hiện, hệ thống sẽ tự động hủy lượt đăng ký của nhóm sinh viên đó để các em có thể đăng ký đề tài khác.
                        </div>
                        <p class="small fw-semibold text-dark mb-2">Đề tài: {{ $t->title }}</p>
                        <label class="form-label small fw-semibold">Lý do hủy đề tài <span class="text-danger">*</span></label>
                        <textarea name="cancel_reason" rows="3" class="form-control form-control-sm"
                                  placeholder="VD: Thay đổi định hướng nghiên cứu / Sinh viên xin chuyển sang đề tài khác..." required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-danger btn-sm fw-semibold">Xác nhận hủy đề tài</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal Chỉnh sửa đề tài -->
    @if(!in_array($t->status, ['approved', 'cancelled']))
        <div class="modal fade" id="editTopicModal{{ $t->id }}" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <form action="{{ route('lecturer.topics.update', $t) }}" method="POST" enctype="multipart/form-data" class="modal-content bg-white shadow">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold">Chỉnh sửa đề tài [{{ $t->code }}]</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Tên đề tài <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control form-control-sm" value="{{ $t->title }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Đợt đồ án / thực tập <span class="text-danger">*</span></label>
                                <select name="project_period_id" class="form-select form-select-sm" required>
                                    @foreach($periods as $p)
                                        <option value="{{ $p->id }}" {{ $t->project_period_id == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Bộ môn phê duyệt <span class="text-danger">*</span></label>
                                <select name="department_id" class="form-select form-select-sm" required>
                                    @foreach($departments as $d)
                                        <option value="{{ $d->id }}" {{ $t->department_id == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Chuyên ngành phù hợp</label>
                                <select name="major_id" class="form-select form-select-sm">
                                    <option value="">-- Chung cho các ngành --</option>
                                    @foreach($majors as $m)
                                        <option value="{{ $m->id }}" {{ $t->major_id == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Lĩnh vực nghiên cứu</label>
                                <select name="research_field_id" class="form-select form-select-sm">
                                    <option value="">-- Chọn lĩnh vực --</option>
                                    @foreach($researchFields as $rf)
                                        <option value="{{ $rf->id }}" {{ $t->research_field_id == $rf->id ? 'selected' : '' }}>{{ $rf->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">SL SV tối đa</label>
                                <input type="number" name="max_students" class="form-control form-control-sm" min="1" max="5" value="{{ $t->max_students }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Mô tả tóm tắt & Mục tiêu đề tài</label>
                                <textarea name="description" rows="3" class="form-control form-control-sm">{{ $t->description }}</textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Yêu cầu kiến thức / Công nghệ</label>
                                <textarea name="requirements" rows="2" class="form-control form-control-sm">{{ $t->requirements }}</textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">
                                    File đính kèm (Đề cương Word, PDF, file code <code>.php</code>, file nén <code>.zip/.rar</code> - tối đa 20MB)
                                </label>
                                @if($t->attachment_path)
                                    <div class="d-flex align-items-center justify-content-between bg-light p-2 rounded border mb-2 small">
                                        <span>
                                            Hiện tại: <i class="{{ $fileIcon($t->attachment_name) }} me-1"></i>
                                            <a href="{{ route('topics.download', $t) }}" class="fw-semibold">{{ $t->attachment_name }}</a>
                                        </span>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" name="remove_attachment" value="1" id="rmAtt{{ $t->id }}">
                                            <label class="form-check-label text-danger" for="rmAtt{{ $t->id }}">Xóa file này</label>
                                        </div>
                                    </div>
                                @endif
                                <input type="file" name="attachment" class="form-control form-control-sm"
                                       accept=".php,.doc,.docx,.pdf,.zip,.rar,.7z,.txt,.xls,.xlsx,.ppt,.pptx">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" name="action_type" value="draft" class="btn btn-outline-secondary btn-sm">Lưu nháp</button>
                        <button type="submit" name="action_type" value="submit" class="btn btn-primary btn-sm fw-semibold">
                            <i class="fa-solid fa-paper-plane me-1"></i> Cập nhật & Gửi duyệt
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach

<!-- MODAL ĐỀ XUẤT ĐỀ TÀI MỚI -->
<div class="modal fade" id="createTopicModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('lecturer.topics.store') }}" method="POST" enctype="multipart/form-data" class="modal-content bg-white shadow">
            @csrf
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-lightbulb me-1"></i> Đề xuất đề tài mới</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Tên đề tài <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control form-control-sm"
                               placeholder="VD: Xây dựng hệ thống quản lý đồ án và thực tập tốt nghiệp khoa CNTT" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Đợt đồ án / thực tập <span class="text-danger">*</span></label>
                        <select name="project_period_id" class="form-select form-select-sm" required>
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->academic_year }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Bộ môn tiếp nhận phê duyệt <span class="text-danger">*</span></label>
                        <select name="department_id" class="form-select form-select-sm" required>
                            @foreach($departments as $d)
                                <option value="{{ $d->id }}" {{ Auth::user()->department_id == $d->id ? 'selected' : '' }}>
                                    {{ $d->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Chuyên ngành phù hợp</label>
                        <select name="major_id" class="form-select form-select-sm">
                            <option value="">-- Chung cho các ngành --</option>
                            @foreach($majors as $m)
                                <option value="{{ $m->id }}">{{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Lĩnh vực nghiên cứu</label>
                        <select name="research_field_id" class="form-select form-select-sm">
                            <option value="">-- Chọn lĩnh vực --</option>
                            @foreach($researchFields as $rf)
                                <option value="{{ $rf->id }}">{{ $rf->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">SL SV tối đa</label>
                        <input type="number" name="max_students" class="form-control form-control-sm" min="1" max="5" value="2" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Mô tả tóm tắt & Mục tiêu đề tài</label>
                        <textarea name="description" rows="3" class="form-control form-control-sm"
                                  placeholder="Mô tả bài toán cần giải quyết, các chức năng chính dự kiến..."></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Yêu cầu kiến thức / Công nghệ</label>
                        <textarea name="requirements" rows="2" class="form-control form-control-sm"
                                  placeholder="VD: Nắm vững PHP/Laravel hoặc ReactJS, cơ sở dữ liệu MySQL..."></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">
                            Đính kèm tài liệu / Code mẫu (Word <code>.doc/.docx</code>, <code>.php</code>, <code>.pdf</code>, file nén <code>.zip/.rar</code> - tối đa 20MB)
                        </label>
                        <input type="file" name="attachment" class="form-control form-control-sm"
                               accept=".php,.doc,.docx,.pdf,.zip,.rar,.7z,.txt,.xls,.xlsx,.ppt,.pptx">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                <button type="submit" name="action_type" value="draft" class="btn btn-outline-secondary btn-sm">Lưu nháp</button>
                <button type="submit" name="action_type" value="submit" class="btn btn-primary btn-sm fw-semibold">
                    <i class="fa-solid fa-paper-plane me-1"></i> Gửi Bộ môn phê duyệt
                </button>
            </div>
        </form>
    </div>
</div>
@endsection