<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')->withCount('users')->get();
        $groupedPermissions = Permission::all()->groupBy('group_name');

        return view('admin.roles.index', compact('roles', 'groupedPermissions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ], [
            'name.required' => 'Vui lòng nhập tên vai trò mới.',
        ]);

        // Tự động tạo mã slug không dấu từ tên vai trò (VD: "Thư ký khoa" -> "thu_ky_khoa")
        $baseSlug = Str::slug($request->name, '_');
        if (empty($baseSlug)) {
            $baseSlug = 'role_' . time();
        }
        $slug = $baseSlug;
        $counter = 1;
        while (Role::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '_' . $counter++;
        }

        $role = Role::create([
            'slug' => $slug,
            'name' => $request->name,
            'description' => $request->description,
            'is_system' => false,
        ]);

        $role->permissions()->sync($request->input('permissions', []));

        return back()->with('success', "Đã tạo vai trò mới \"{$role->name}\" (mã: {$role->slug}) và gán quyền thành công!");
    }

    public function update(Request $request, Role $role)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role->update([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        // Đồng bộ lại các chức năng được bật/tắt cho vai trò này
        $role->permissions()->sync($request->input('permissions', []));

        return back()->with('success', "Đã cập nhật phân quyền cho vai trò \"{$role->name}\"!");
    }

    public function destroy(Role $role)
    {
        if ($role->is_system) {
            return back()->with('error', 'Không thể xóa vai trò mặc định của hệ thống!');
        }

        if (User::where('role', $role->slug)->exists()) {
            return back()->with('error', 'Đang có tài khoản sử dụng vai trò này, vui lòng chuyển họ sang vai trò khác trước khi xóa!');
        }

        $role->delete();
        return back()->with('success', 'Đã xóa vai trò thành công!');
    }
}