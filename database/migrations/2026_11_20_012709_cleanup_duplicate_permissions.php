<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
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

        // Hàm gộp quyền cũ sang quyền chuẩn đang chạy trong routes/web.php rồi xóa bản trùng
        $mergeAndDelete = function (string $oldSlug, string $newSlug) {
            $oldPerm = DB::table('permissions')->where('slug', $oldSlug)->first();
            $newPerm = DB::table('permissions')->where('slug', $newSlug)->first();

            if ($oldPerm && $newPerm) {
                $roleIds = DB::table('permission_role')
                    ->where('permission_id', $oldPerm->id)
                    ->pluck('role_id');

                foreach ($roleIds as $roleId) {
                    DB::table('permission_role')->updateOrInsert([
                        'role_id' => $roleId,
                        'permission_id' => $newPerm->id,
                    ]);
                }

                DB::table('permission_role')->where('permission_id', $oldPerm->id)->delete();
                DB::table('permissions')->where('id', $oldPerm->id)->delete();
            } elseif ($oldPerm && !$newPerm) {
                DB::table('permissions')->where('id', $oldPerm->id)->update([
                    'slug' => $newSlug,
                    'updated_at' => now(),
                ]);
            }
        };

        // 1. Gộp 3 quyền cũ bị trùng sang đúng slug đang dùng thực tế
        $mergeAndDelete('topic.propose', 'topics.manage');
        $mergeAndDelete('topic.approve', 'topics.approve');
        $mergeAndDelete('stats.view', 'reports.view');

        // 2. Gom toàn bộ 12 quyền chính thức vào đúng 4 nhóm chuẩn (1 -> 4)
        $canonicalPermissions = [
            // Nhóm 1: Quản trị hệ thống
            'admin.users'      => ['group' => '1. Quản trị hệ thống',   'name' => 'Quản lý tài khoản người dùng'],
            'admin.roles'      => ['group' => '1. Quản trị hệ thống',   'name' => 'Tạo vai trò & Phân quyền chức năng'],
            'admin.categories' => ['group' => '1. Quản trị hệ thống',   'name' => 'Quản lý Bộ môn, Chuyên ngành & Đợt'],

            // Nhóm 2: Quản lý Đề tài
            'topics.manage'    => ['group' => '2. Quản lý Đề tài',      'name' => 'Đề xuất & Quản lý đề tài (GV)'],
            'topics.approve'   => ['group' => '2. Quản lý Đề tài',      'name' => 'Phê duyệt & Yêu cầu sửa đề tài (Bộ môn)'],
            'topic.register'   => ['group' => '2. Quản lý Đề tài',      'name' => 'Xem danh sách & Đăng ký đề tài (SV)'],

            // Nhóm 3: Tiến độ & Hồ sơ
            'progress.student' => ['group' => '3. Tiến độ & Hồ sơ',     'name' => 'Quản lý nhóm & Nộp báo cáo tiến độ (SV)'],
            'progress.monitor' => ['group' => '3. Tiến độ & Hồ sơ',     'name' => 'Theo dõi tiến độ & Duyệt báo cáo (GV)'],

            // Nhóm 4: Chấm điểm & Thống kê
            'grading.score'    => ['group' => '4. Chấm điểm & Thống kê', 'name' => 'Chấm điểm đồ án (Giảng viên)'],
            'grading.approve'  => ['group' => '4. Chấm điểm & Thống kê', 'name' => 'Duyệt & Công bố bảng điểm (Bộ môn)'],
            'grading.view'     => ['group' => '4. Chấm điểm & Thống kê', 'name' => 'Xem điểm đồ án (Sinh viên)'],
            'reports.view'     => ['group' => '4. Chấm điểm & Thống kê', 'name' => 'Xem thống kê & Xuất báo cáo (Excel/PDF)'],
        ];

        foreach ($canonicalPermissions as $slug => $meta) {
            $updateData = [
                'name' => $meta['name'],
                'updated_at' => now(),
            ];
            if ($groupCol) {
                $updateData[$groupCol] = $meta['group'];
            }

            $exists = DB::table('permissions')->where('slug', $slug)->exists();
            if ($exists) {
                DB::table('permissions')->where('slug', $slug)->update($updateData);
            } else {
                $updateData['slug'] = $slug;
                $updateData['created_at'] = now();
                DB::table('permissions')->insert($updateData);
            }
        }
    }

    public function down(): void
    {
        //
    }
};