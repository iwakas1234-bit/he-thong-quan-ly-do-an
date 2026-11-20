<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles') || !Schema::hasTable('permission_role')) {
            return;
        }

        $groupCol = null;
        foreach (['group', 'group_name', 'module'] as $col) {
            if (Schema::hasColumn('permissions', $col)) {
                $groupCol = $col;
                break;
            }
        }

        $exists = DB::table('permissions')->where('slug', 'reports.view')->first();
        $data = [
            'name' => 'Xem thống kê & Xuất báo cáo',
            'updated_at' => now(),
        ];
        if ($groupCol) {
            $data[$groupCol] = 'Đánh giá';
        }

        if ($exists) {
            DB::table('permissions')->where('id', $exists->id)->update($data);
            $permId = $exists->id;
        } else {
            $data['slug'] = 'reports.view';
            $data['created_at'] = now();
            $permId = DB::table('permissions')->insertGetId($data);
        }

        // Gán mặc định cho Admin, Quản lý Bộ môn và Giảng viên
        $roleIds = DB::table('roles')
            ->whereIn('slug', ['admin', 'department_head', 'lecturer'])
            ->pluck('id');

        foreach ($roleIds as $roleId) {
            DB::table('permission_role')->updateOrInsert([
                'role_id' => $roleId,
                'permission_id' => $permId,
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->where('slug', 'reports.view')->delete();
        }
    }
};