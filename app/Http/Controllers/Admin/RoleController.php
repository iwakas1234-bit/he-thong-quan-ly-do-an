<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')->withCount('users')->get();
        $trashedRoles = Role::onlyTrashed()->get();
        $groupedPermissions = Permission::all()->groupBy('group_name');

        return view('admin.roles.index', compact('roles', 'trashedRoles', 'groupedPermissions'));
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

        $baseSlug = Str::slug($request->name, '_');
        if (empty($baseSlug)) {
            $baseSlug = 'role_' . time();
        }
        $slug = $baseSlug;
        $counter = 1;
        while (Role::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '_' . $counter++;
        }

        $role = Role::create([
            'slug' => $slug,
            'name' => $request->name,
            'description' => $request->description,
            'is_system' => false,
            'is_active' => true,
        ]);

        $role->permissions()->sync($request->input('permissions', []));

        return back()->with('success', "Đã tạo vai trò mới \"{$role->name}\" (mã: {$role->slug}) thành công!");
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

        // Không cho phép gỡ quyền admin.roles khỏi vai trò admin gốc
        $permissions = $request->input('permissions', []);
        if ($role->slug === 'admin') {
            $adminRolePerm = Permission::where('slug', 'admin.roles')->first();
            if ($adminRolePerm && !in_array($adminRolePerm->id, $permissions)) {
                $permissions[] = $adminRolePerm->id;
            }
        }

        $role->permissions()->sync($permissions);

        return back()->with('success', "Đã cập nhật phân quyền cho vai trò \"{$role->name}\"!");
    }

    // Vô hiệu hóa / Kích hoạt lại vai trò (khi không còn user nào giữ vai trò)
    public function toggleStatus(Role $role)
    {
        if ($role->is_system) {
            return back()->with('error', 'Không thể vô hiệu hóa vai trò mặc định của hệ thống!');
        }

        if ($role->is_active && User::where('role', $role->slug)->exists()) {
            return back()->with('error', 'Đang có tài khoản giữ vai trò này. Vui lòng chuyển đổi vai trò cho họ trước khi vô hiệu hóa!');
        }

        $role->update(['is_active' => !$role->is_active]);
        $msg = $role->is_active ? "Đã kích hoạt lại vai trò \"{$role->name}\"!" : "Đã vô hiệu hóa vai trò \"{$role->name}\"!";

        return back()->with('success', $msg);
    }

    // Xóa mềm vai trò (khi không còn user nào giữ vai trò)
    public function destroy(Role $role)
    {
        if ($role->is_system) {
            return back()->with('error', 'Không thể xóa vai trò mặc định của hệ thống!');
        }

        if (User::where('role', $role->slug)->exists()) {
            return back()->with('error', 'Đang có tài khoản sử dụng vai trò này, vui lòng chuyển họ sang vai trò khác trước khi xóa!');
        }

        $role->delete(); // Soft delete
        return back()->with('success', "Đã xóa mềm vai trò \"{$role->name}\" thành công!");
    }

    // Chuyển toàn bộ người dùng sang vai trò thay thế rồi thực hiện Vô hiệu hóa hoặc Xóa mềm
    public function migrateAndAction(Request $request, Role $role)
    {
        if ($role->is_system) {
            return back()->with('error', 'Không thể thao tác xóa/vô hiệu hóa trên vai trò hệ thống!');
        }

        $request->validate([
            'target_role_slug' => 'required|exists:roles,slug|different:current_slug',
            'action_type' => 'required|in:deactivate,delete',
        ], [
            'target_role_slug.required' => 'Vui lòng chọn vai trò thay thế cho các tài khoản hiện có.',
        ]);

        if ($request->target_role_slug === $role->slug) {
            return back()->with('error', 'Vai trò thay thế phải khác với vai trò hiện tại!');
        }

        $targetRole = Role::where('slug', $request->target_role_slug)->where('is_active', true)->first();
        if (!$targetRole) {
            return back()->with('error', 'Vai trò thay thế không tồn tại hoặc đang bị vô hiệu hóa!');
        }

        DB::transaction(function () use ($request, $role, $targetRole) {
            // 1. Chuyển toàn bộ user sang vai trò thay thế (bảo vệ không đụng vào Head Admin)
            User::where('role', $role->slug)
                ->where('is_head_admin', false)
                ->update(['role' => $targetRole->slug]);

            // 2. Thực hiện vô hiệu hóa hoặc xóa mềm vai trò cũ
            if ($request->action_type === 'deactivate') {
                $role->update(['is_active' => false]);
            } else {
                $role->delete();
            }
        });

        $actionLabel = $request->action_type === 'deactivate' ? 'vô hiệu hóa' : 'xóa mềm';
        return back()->with('success', "Đã chuyển toàn bộ tài khoản sang vai trò \"{$targetRole->name}\" và {$actionLabel} vai trò \"{$role->name}\"!");
    }

    // Khôi phục vai trò đã xóa mềm
    public function restore($id)
    {
        $role = Role::onlyTrashed()->findOrFail($id);
        $role->restore();
        $role->update(['is_active' => true]);

        return back()->with('success', "Đã khôi phục vai trò \"{$role->name}\" thành công!");
    }
}