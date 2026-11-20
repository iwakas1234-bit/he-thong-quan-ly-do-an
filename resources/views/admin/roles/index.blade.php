@extends('layouts.app')

@section('title', 'Quản lý Vai trò & Phân quyền')
@section('page_title', 'Quản lý Vai trò & Phân quyền chức năng')

@section('content')
<div class="row g-4">
    <!-- CỘT TRÁI: TẠO ROLE MỚI -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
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
                        <div class="accordion-item mb-2 border rounded">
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
                                                <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">Tạo mới</span>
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
                                                                       {{ in_array($perm->id, $assignedIds) ? 'checked' : '' }}>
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
                                            <div>
                                                @if(!$role->is_system)
                                                    <button type="button" class="btn btn-outline-danger btn-sm"
                                                            onclick="if(confirm('Xóa vai trò này?')) document.getElementById('del-role-{{ $role->id }}').submit();">
                                                        <i class="fa-solid fa-trash"></i> Xóa vai trò
                                                    </button>
                                                @endif
                                            </div>
                                            <button type="submit" class="btn btn-success btn-sm fw-semibold px-3">
                                                <i class="fa-solid fa-check me-1"></i> Lưu thay đổi phân quyền
                                            </button>
                                        </div>
                                    </form>

                                    @if(!$role->is_system)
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
@endsection