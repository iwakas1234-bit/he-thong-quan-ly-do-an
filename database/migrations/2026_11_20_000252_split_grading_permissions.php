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

        // Xác định tên cột nhóm quyền trong bảng permissions
        $groupCol = null;
        foreach (['group', 'group_name', 'module'] as $col) {
            if (Schema::hasColumn('permissions', $col)) {
                $groupCol = $col;
                break;
            }
        }

        $upsertPerm = function (string $slug, string $name) use ($groupCol) {
            $exists = DB::table('permissions')->where('slug', $slug)->first();
            $data = [
                'name' => $name,
                'updated_at' => now(),
            ];
            if ($groupCol) {
                $data[$groupCol] = 'Đánh giá';
            }

            if ($exists) {
                DB::table('permissions')->where('id', $exists->id)->update($data);
                return $exists->id;
            }

            $data['slug'] = $slug;
            $data['created_at'] = now();
            return DB::table('permissions')->insertGetId($data);
        };

        // 1. Tạo / cập nhật 3 quyền riêng biệt
        $scorePermId   = $upsertPerm('grading.score', 'Chấm điểm đồ án (Giảng viên)');
        $approvePermId = $upsertPerm('grading.approve', 'Duyệt & Công bố bảng điểm (Bộ môn)');
        $viewPermId    = $upsertPerm('grading.view', 'Xem điểm đồ án (Sinh viên)');

        // 2. Lấy ID các vai trò mặc định
        $studentRoleId  = DB::table('roles')->where('slug', 'student')->value('id');
        $lecturerRoleId = DB::table('roles')->where('slug', 'lecturer')->value('id');
        $headRoleId     = DB::table('roles')->where('slug', 'department_head')->value('id');
        $adminRoleId    = DB::table('roles')->where('slug', 'admin')->value('id');

        $attach = function ($roleId, $permId) {
            if ($roleId && $permId) {
                DB::table('permission_role')->updateOrInsert([
                    'role_id' => $roleId,
                    'permission_id' => $permId,
                ]);
            }
        };

        // Gỡ quyền chấm điểm cũ khỏi Sinh viên, chỉ gán quyền Xem điểm
        if ($studentRoleId && $scorePermId) {
            DB::table('permission_role')
                ->where('role_id', $studentRoleId)
                ->where('permission_id', $scorePermId)
                ->delete();
        }
        $attach($studentRoleId, $viewPermId);

        // Giảng viên: Chấm điểm đồ án
        $attach($lecturerRoleId, $scorePermId);

        // Quản lý Bộ môn: Chấm điểm (cho nhóm mình HD) + Duyệt bảng điểm toàn bộ môn
        $attach($headRoleId, $scorePermId);
        $attach($headRoleId, $approvePermId);

        // Admin: Có đủ cả 3 quyền để quản trị & kiểm thử
        $attach($adminRoleId, $scorePermId);
        $attach($adminRoleId, $approvePermId);
        $attach($adminRoleId, $viewPermId);
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->whereIn('slug', ['grading.approve', 'grading.view'])->delete();
        }
    }
};