@extends('layouts.app')

@section('title', 'Phê duyệt Đề tài')
@section('page_title', 'Phê duyệt Đề tài cấp Bộ môn')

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

<!-- TABS TRẠNG THÁI DUYỆT -->
<ul class="nav nav-pills mb-3 gap-2">
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'pending' ? 'active bg-warning text-dark fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('department.topics.index', array_merge(request()->except('page'), ['status' => 'pending'])) }}">
            <i class="fa-solid fa-clock me-1"></i> Chờ phê duyệt
            <span class="badge bg-danger ms-1">{{ $counts['pending'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'approved' ? 'active bg-success fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('department.topics.index', array_merge(request()->except('page'), ['status' => 'approved'])) }}">
            <i class="fa-solid fa-circle-check me-1"></i> Đã phê duyệt
            <span class="badge bg-secondary ms-1">{{ $counts['approved'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'rejected' ? 'active bg-danger fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('department.topics.index', array_merge(request()->except('page'), ['status' => 'rejected'])) }}">
            <i class="fa-solid fa-rotate-left me-1"></i> Đã từ chối / Yêu cầu sửa
            <span class="badge bg-secondary ms-1">{{ $counts['rejected'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $statusFilter === 'all' ? 'active fw-bold' : 'bg-white text-dark border' }}"
           href="{{ route('department.topics.index', array_merge(request()->except('page'), ['status' => 'all'])) }}">
            Tất cả ({{ $counts['all'] }})
        </a>
    </li>
</ul>

<div class="card border-0 shadow-sm">
    <!-- BỘ LỌC & NÚT DUYỆT HÀNG LOẠT -->
    <div class="card-header bg-white py-3">
        <div class="row g-2 align-items-center justify-content-between">
            <div class="col-lg-9">
                <form action="{{ route('department.topics.index') }}" method="GET" class="row g-2">
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control form-control-sm"
                               value="{{ request('search') }}" placeholder="Tìm mã đề tài, tên đề tài...">
                    </div>
                    <div class="col-md-4">
                        <select name="period_id" class="form-select form-select-sm">
                            <option value="">-- Tất cả đợt đồ án --</option>
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}" {{ request('period_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="lecturer_id" class="form-select form-select-sm">
                            <option value="">-- Giảng viên đề xuất --</option>
                            @foreach($lecturers as $gv)
                                <option value="{{ $gv->id }}" {{ request('lecturer_id') == $gv->id ? 'selected' : '' }}>
                                    {{ $gv->academic_rank ? $gv->academic_rank . ' ' : '' }}{{ $gv->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1">
                        <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fa-solid fa-filter"></i></button>
                    </div>
                </form>
            </div>

            @if($statusFilter === 'pending' && $topics->count() > 0)
                <div class="col-lg-3 text-lg-end">
                    <form action="{{ route('department.topics.bulk-approve') }}" method="POST" id="bulkApproveForm"
                          onsubmit="return confirm('Phê duyệt tất cả đề tài đã tick chọn?')">
                        @csrf
                        <div id="bulkHiddenInputs"></div>
                        <button type="submit" class="btn btn-success btn-sm fw-semibold">
                            <i class="fa-solid fa-check-double me-1"></i> Duyệt các mục đã chọn
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <!-- BẢNG ĐỀ TÀI CẦN PHÊ DUYỆT -->
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase">
                    <tr>
                        @if($statusFilter === 'pending')
                            <th class="ps-3" style="width: 36px;">
                                <input type="checkbox" class="form-check-input" id="checkAllTopics">
                            </th>
                        @endif
                        <th class="{{ $statusFilter !== 'pending' ? 'ps-3' : '' }}" style="width: 115px;">Mã ĐT</th>
                        <th>Tên đề tài & Tài liệu đính kèm</th>
                        <th>Giảng viên đề xuất</th>
                        <th>Đợt đồ án</th>
                        <th class="text-center">SL SV</th>
                        <th>Trạng thái</th>
                        <th class="text-end pe-3">Phê duyệt</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topics as $t)
                        <tr>
                            @if($statusFilter === 'pending')
                                <td class="ps-3">
                                    <input type="checkbox" class="form-check-input topic-checkbox" value="{{ $t->id }}">
                                </td>
                            @endif
                            <td class="{{ $statusFilter !== 'pending' ? 'ps-3' : '' }} fw-bold text-primary">{{ $t->code }}</td>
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
                                    <div class="small text-danger mt-1">
                                        <i class="fa-solid fa-circle-info me-1"></i>Lý do từ chối: {{ $t->reject_reason }}
                                    </div>
                                @endif
                            </td>
                            <td class="small">
                                <div class="fw-semibold">
                                    {{ ($t->lecturer->academic_rank ?? '') ? $t->lecturer->academic_rank . ' ' : '' }}{{ $t->lecturer->name ?? '---' }}
                                </div>
                                <div class="text-muted">{{ $t->lecturer->email ?? '' }}</div>
                            </td>
                            <td class="small">{{ $t->period->name ?? '---' }}</td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border">{{ $t->max_students }} SV</span>
                            </td>
                            <td>
                                @if($t->status === 'approved')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Đã duyệt</span>
                                @elseif($t->status === 'pending')
                                    <span class="badge bg-warning-subtle text-dark border border-warning">Chờ duyệt</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Đã từ chối</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-info" title="Xem chi tiết đề tài"
                                            data-bs-toggle="modal" data-bs-target="#detailTopicModal{{ $t->id }}">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>

                                    @if($t->status !== 'approved')
                                        <form action="{{ route('department.topics.approve', $t) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-success" title="Phê duyệt đề tài">
                                                <i class="fa-solid fa-check"></i> Duyệt
                                            </button>
                                        </form>
                                    @endif

                                    @if($t->status !== 'rejected')
                                        <button type="button" class="btn btn-outline-danger" title="Từ chối / Yêu cầu chỉnh sửa"
                                                data-bs-toggle="modal" data-bs-target="#rejectTopicModal{{ $t->id }}">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">Không có đề tài nào trong danh sách này.</td>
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

<!-- CÁC MODAL XEM CHI TIẾT & NHẬP LÝ DO TỪ CHỐI -->
@foreach($topics as $t)
    <!-- Modal Chi tiết đề tài -->
    <div class="modal fade" id="detailTopicModal{{ $t->id }}" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content bg-white shadow">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold text-primary">[{{ $t->code }}] {{ $t->title }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 small mb-3 bg-light p-3 rounded border">
                        <div class="col-md-6"><strong>Giảng viên đề xuất:</strong> {{ ($t->lecturer->academic_rank ?? '') . ' ' . ($t->lecturer->name ?? '') }}</div>
                        <div class="col-md-6"><strong>Đợt đồ án:</strong> {{ $t->period->name ?? '---' }}</div>
                        <div class="col-md-6"><strong>Chuyên ngành:</strong> {{ $t->major->name ?? 'Chung' }}</div>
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
                    @else
                        <div class="mb-3 p-2 px-3 border rounded bg-light small text-muted fst-italic">
                            <i class="fa-solid fa-paperclip me-1"></i> Giảng viên không đính kèm tệp cho đề tài này.
                        </div>
                    @endif

                    <div class="mb-3">
                        <h6 class="fw-bold small text-uppercase text-secondary">Mô tả tóm tắt & Mục tiêu</h6>
                        <div class="p-3 border rounded bg-white" style="white-space: pre-line;">{{ $t->description ?: 'Không có mô tả.' }}</div>
                    </div>
                    <div>
                        <h6 class="fw-bold small text-uppercase text-secondary">Yêu cầu kiến thức / Công nghệ</h6>
                        <div class="p-3 border rounded bg-white" style="white-space: pre-line;">{{ $t->requirements ?: 'Không có yêu cầu đặc biệt.' }}</div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                    <div class="d-flex gap-2">
                        @if($t->status !== 'rejected')
                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-dismiss="modal"
                                    data-bs-toggle="modal" data-bs-target="#rejectTopicModal{{ $t->id }}">
                                <i class="fa-solid fa-xmark me-1"></i> Từ chối / Yêu cầu sửa
                            </button>
                        @endif
                        @if($t->status !== 'approved')
                            <form action="{{ route('department.topics.approve', $t) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-success btn-sm fw-semibold">
                                    <i class="fa-solid fa-check me-1"></i> Phê duyệt đề tài này
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Nhập lý do từ chối -->
    <div class="modal fade" id="rejectTopicModal{{ $t->id }}" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('department.topics.reject', $t) }}" method="POST" class="modal-content bg-white shadow">
                @csrf
                @method('PATCH')
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title fw-bold"><i class="fa-solid fa-rotate-left me-1"></i> Từ chối / Yêu cầu chỉnh sửa đề tài</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small mb-2">Đề tài: <strong>[{{ $t->code }}] {{ $t->title }}</strong></p>
                    <label class="form-label small fw-semibold">Nội dung góp ý / Lý do từ chối <span class="text-danger">*</span></label>
                    <textarea name="reject_reason" rows="3" class="form-control form-control-sm"
                              placeholder="VD: Tên đề tài còn rộng, đề nghị thu hẹp phạm vi ứng dụng và bổ sung yêu cầu công nghệ..." required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-danger btn-sm fw-semibold">Xác nhận trả về giảng viên</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

<script>
    const checkAll = document.getElementById('checkAllTopics');
    const boxes = document.querySelectorAll('.topic-checkbox');
    const bulkForm = document.getElementById('bulkApproveForm');

    if (checkAll) {
        checkAll.addEventListener('change', function () {
            boxes.forEach(cb => cb.checked = this.checked);
        });
    }

    if (bulkForm) {
        bulkForm.addEventListener('submit', function (e) {
            const container = document.getElementById('bulkHiddenInputs');
            container.innerHTML = '';
            const selected = Array.from(boxes).filter(cb => cb.checked);
            if (selected.length === 0) {
                e.preventDefault();
                alert('Vui lòng tick chọn ít nhất 1 đề tài để duyệt hàng loạt!');
                return;
            }
            selected.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'topic_ids[]';
                input.value = cb.value;
                container.appendChild(input);
            });
        });
    }
</script>
@endsection