@extends('layouts.app')

@section('title', 'Quản lý Vai trò & Phân quyền')
@section('page_title', 'Quản lý Vai trò & Phân quyền chức năng (Head Admin)')

@section('content')
<div class="row g-4">
    <!-- CỘT TRÁI: TẠO ROLE MỚI -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-primary text-white fw-semibold">
                <i class="fa-solid fa-plus-circle me-1"></i> Tạo Vai trò (Role) mới
            </div>
            <div class="card-body">
                <form action="{{ route('admin.roles.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên vai trò <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="VD: Thư ký khoa, Trợ giảng..." required>
                        @error('name') <small class="text-danger">{{ $message }}</small> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mô tả ngắn</label>
                        <input type="text" name="description" class="form-control" placeholder="Nhiệm vụ chính của vai trò này">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Chọn các chức năng được phép dùng:</label>
                        <div class="border rounded p-2 bg-light" style="max-height: 360px; overflow-y: auto;">
                            @foreach($groupedPermissions as $groupName => $permissions)
                                <div class="fw-bold text-primary small mt-2 mb-1">{{ $groupName }}</div>
                                @foreach($permissions as $perm)
                                    <div class="form-check ms-2">
                                        <input class="form-check-input" type="checkbox" name="permissions[]"
                                               value="{{ $perm->id }}" id="new_perm_{{ $perm->id }}">
                                        <label class="form-check-label small" for="new_perm_{{ $perm->id }}">
                                            {{ $perm->name }}
                                        </label>
                                    </div>
                                @endforeach
                            @endforeach
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Tạo vai trò & Lưu quyền
                    </button>
                </form>
            </div>
        </div>

        <!-- DANH SÁCH VAI TRÒ ĐÃ XÓA MỀM (THÙNG RÁC) -->
        @if($trashedRoles->count() > 0)
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-secondary text-white fw-semibold small">
                <i class="fa-solid fa-trash-can-arrow-up me-1"></i> Vai trò đã xóa mềm ({{ $trashedRoles->count() }})
            </div>
            <div class="card-body p-2">
                <ul class="list-group list-group-flush">
                    @foreach($trashedRoles as $trashed)
                        <li class="list-group-item d-flex justify-content-between align-items-center px-2 py-2">
                            <div>
                                <div class="fw-semibold small">{{ $trashed->name }}</div>
                                <code class="small text-muted">{{ $trashed->slug }}</code>
                            </div>
                            <form action="{{ route('admin.roles.restore', $trashed->id) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-outline-success btn-sm">
                                    <i class="fa-solid fa-rotate-left"></i> Khôi phục
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
        @endif
    </div>

    <!-- CỘT PHẢI: DANH SÁCH ROLE CŨ & MỚI + SỬA PHÂN QUYỀN -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-shield-halved text-primary me-1"></i> Danh sách Vai trò & Bật/Tắt chức năng</span>
                <span class="badge bg-secondary">Tổng: {{ $roles->count() }} vai trò</span>
            </div>
            <div class="card-body">
                <div class="accordion" id="rolesAccordion">
                    @foreach($roles as $index => $role)
                        @php
                            $assignedIds = $role->permissions->pluck('id')->toArray();
                        @endphp
                        <div class="accordion-item mb-2 border rounded {{ !$role->is_active ? 'border-warning' : '' }}">
                            <h2 class="accordion-header">
                                <button class="accordion-button {{ $index > 0 ? 'collapsed' : '' }} fw-semibold" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#collapseRole{{ $role->id }}">
                                    <div class="d-flex align-items-center justify-content-between w-100 me-3">
                                        <div>
                                            <span>{{ $role->name }}</span>
                                            <code class="ms-2 small text-muted">({{ $role->slug }})</code>
                                            @if($role->is_system)
                                                <span class="badge bg-info-subtle text-info border border-info-subtle ms-1">Mặc định</span>
                                            @else
                                                <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">Tùy chỉnh</span>
                                            @endif

                                            @if(!$role->is_active)
                                                <span class="badge bg-warning text-dark ms-1">Đang vô hiệu hóa</span>
                                            @endif
                                        </div>
                                        <span class="badge bg-primary rounded-pill">
                                            {{ count($assignedIds) }} chức năng | {{ $role->users_count }} tài khoản
                                        </span>
                                    </div>
                                </button>
                            </h2>
                            <div id="collapseRole{{ $role->id }}" class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}"
                                 data-bs-parent="#rolesAccordion">
                                <div class="accordion-body bg-light">
                                    <form action="{{ route('admin.roles.update', $role) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="row g-2 mb-3">
                                            <div class="col-md-5">
                                                <label class="form-label small fw-semibold">Tên hiển thị</label>
                                                <input type="text" name="name" class="form-control form-control-sm" value="{{ $role->name }}" required>
                                            </div>
                                            <div class="col-md-7">
                                                <label class="form-label small fw-semibold">Mô tả</label>
                                                <input type="text" name="description" class="form-control form-control-sm" value="{{ $role->description }}">
                                            </div>
                                        </div>

                                        <div class="row g-3">
                                            @foreach($groupedPermissions as $groupName => $permissions)
                                                <div class="col-md-6">
                                                    <div class="bg-white p-2 rounded border h-100">
                                                        <div class="fw-bold text-primary small border-bottom pb-1 mb-2">{{ $groupName }}</div>
                                                        @foreach($permissions as $perm)
                                                            <div class="form-check form-switch mb-1">
                                                                <input class="form-check-input" type="checkbox" name="permissions[]"
                                                                       value="{{ $perm->id }}"
                                                                       id="role_{{ $role->id }}_perm_{{ $perm->id }}"
                                                                       {{ in_array($perm->id, $assignedIds) ? 'checked' : '' }}
                                                                       {{ ($role->slug === 'admin' && $perm->slug === 'admin.roles') ? 'disabled' : '' }}>
                                                                <label class="form-check-label small" for="role_{{ $role->id }}_perm_{{ $perm->id }}">
                                                                    {{ $perm->name }}
                                                                </label>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                                            <div class="d-flex gap-2">
                                                @if(!$role->is_system)
                                                    <!-- Nút Vô hiệu hóa / Kích hoạt lại -->
                                                    <button type="button"
                                                            class="btn btn-outline-warning text-dark btn-sm"
                                                            onclick="handleRoleAction({{ $role->id }}, '{{ $role->name }}', '{{ $role->slug }}', {{ $role->users_count }}, 'deactivate', {{ $role->is_active ? 'true' : 'false' }})">
                                                        @if($role->is_active)
                                                            <i class="fa-solid fa-ban"></i> Vô hiệu hóa
                                                        @else
                                                            <i class="fa-solid fa-circle-check text-success"></i> Kích hoạt lại
                                                        @endif
                                                    </button>

                                                    <!-- Nút Xóa mềm -->
                                                    <button type="button"
                                                            class="btn btn-outline-danger btn-sm"
                                                            onclick="handleRoleAction({{ $role->id }}, '{{ $role->name }}', '{{ $role->slug }}', {{ $role->users_count }}, 'delete', {{ $role->is_active ? 'true' : 'false' }})">
                                                        <i class="fa-solid fa-trash"></i> Xóa mềm
                                                    </button>
                                                @endif
                                            </div>
                                            <button type="submit" class="btn btn-success btn-sm fw-semibold px-3">
                                                <i class="fa-solid fa-check me-1"></i> Lưu thay đổi phân quyền
                                            </button>
                                        </div>
                                    </form>

                                    @if(!$role->is_system)
                                        <form id="toggle-role-{{ $role->id }}" action="{{ route('admin.roles.toggle-status', $role) }}" method="POST" class="d-none">
                                            @csrf
                                            @method('PATCH')
                                        </form>
                                        <form id="del-role-{{ $role->id }}" action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="d-none">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL CHUYỂN ĐỔI VAI TRÒ NGƯỜI DÙNG TRƯỚC KHI VÔ HIỆU HÓA / XÓA MỀM -->
<div class="modal fade" id="migrateRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="migrateRoleForm" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="action_type" id="modal_action_type">
            <div class="modal-header bg-warning-subtle">
                <h5 class="modal-title fw-bold text-dark">
                    <i class="fa-solid fa-triangle-exclamation text-warning me-1"></i> Chuyển đổi tài khoản trước khi thực hiện
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">
                    Vai trò <strong id="modal_role_name" class="text-primary"></strong> hiện đang được gán cho
                    <span class="badge bg-danger" id="modal_user_count">0</span> tài khoản.
                </p>
                <p class="small text-muted">
                    Để tránh tình trạng tài khoản bị mất quyền truy cập hệ thống, vui lòng chọn một vai trò thay thế cho các tài khoản này trước khi <span id="modal_action_text" class="fw-semibold"></span>:
                </p>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Chọn vai trò thay thế <span class="text-danger">*</span></label>
                    <select name="target_role_slug" id="modal_target_role" class="form-select" required>
                        <option value="">-- Chọn vai trò thay thế --</option>
                        @foreach($roles->where('is_active', true) as $targetRole)
                            <option value="{{ $targetRole->slug }}">{{ $targetRole->name }} ({{ $targetRole->slug }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy bỏ</button>
                <button type="submit" class="btn btn-danger fw-semibold">
                    <i class="fa-solid fa-right-left me-1"></i> Chuyển đổi & <span id="modal_btn_text">Xác nhận</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function handleRoleAction(roleId, roleName, roleSlug, usersCount, actionType, isActive) {
    // Nếu đang ở trạng thái vô hiệu hóa và bấm "Kích hoạt lại" -> thực hiện ngay
    if (actionType === 'deactivate' && !isActive) {
        if (confirm(`Kích hoạt lại vai trò "${roleName}"?`)) {
            document.getElementById(`toggle-role-${roleId}`).submit();
        }
        return;
    }

    // Nếu không có tài khoản nào đang dùng -> xác nhận và thực hiện trực tiếp
    if (usersCount === 0) {
        const msg = actionType === 'deactivate'
            ? `Xác nhận vô hiệu hóa vai trò "${roleName}"?`
            : `Xác nhận xóa mềm vai trò "${roleName}"?`;
        if (confirm(msg)) {
            const formId = actionType === 'deactivate' ? `toggle-role-${roleId}` : `del-role-${roleId}`;
            document.getElementById(formId).submit();
        }
        return;
    }

    // Nếu đang có tài khoản giữ vai trò -> mở Modal yêu cầu chọn vai trò thay thế
    document.getElementById('modal_role_name').textContent = roleName;
    document.getElementById('modal_user_count').textContent = usersCount;
    document.getElementById('modal_action_type').value = actionType;
    document.getElementById('modal_action_text').textContent = actionType === 'deactivate' ? 'vô hiệu hóa' : 'xóa mềm';
    document.getElementById('modal_btn_text').textContent = actionType === 'deactivate' ? 'Vô hiệu hóa' : 'Xóa mềm';

    // Cập nhật action URL và ẩn chính vai trò hiện tại khỏi danh sách chọn thay thế
    const form = document.getElementById('migrateRoleForm');
    form.action = `/admin/roles/${roleId}/migrate-and-action`;

    const select = document.getElementById('modal_target_role');
    select.value = '';
    Array.from(select.options).forEach(opt => {
        opt.hidden = (opt.value === roleSlug);
    });

    new bootstrap.Modal(document.getElementById('migrateRoleModal')).show();
}
</script>
@endsection