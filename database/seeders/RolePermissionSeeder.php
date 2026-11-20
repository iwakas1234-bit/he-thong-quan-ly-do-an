<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Khai báo toàn bộ chức năng của hệ thống
        $permissionsList = [
            // Nhóm Quản trị hệ thống
            ['slug' => 'admin.users',      'name' => 'Quản lý tài khoản người dùng',       'group_name' => '1. Quản trị hệ thống'],
            ['slug' => 'admin.roles',      'name' => 'Tạo vai trò & Phân quyền chức năng', 'group_name' => '1. Quản trị hệ thống'],
            ['slug' => 'admin.categories', 'name' => 'Quản lý Bộ môn, Chuyên ngành & Đợt', 'group_name' => '1. Quản trị hệ thống'],

            // Nhóm Quản lý Đề tài & Thực tập
            ['slug' => 'topic.propose',    'name' => 'Đề xuất & Chỉnh sửa đề tài (GV)',    'group_name' => '2. Quản lý Đề tài'],
            ['slug' => 'topic.approve',    'name' => 'Duyệt & Yêu cầu chỉnh sửa đề tài',   'group_name' => '2. Quản lý Đề tài'],
            ['slug' => 'topic.register',   'name' => 'Xem danh sách & Đăng ký đề tài',     'group_name' => '2. Quản lý Đề tài'],

            // Nhóm Nhóm sinh viên & Tiến độ
            ['slug' => 'progress.student', 'name' => 'Quản lý nhóm & Nộp báo cáo tiến độ', 'group_name' => '3. Tiến độ & Hồ sơ'],
            ['slug' => 'progress.monitor', 'name' => 'Theo dõi tiến độ & Duyệt báo cáo',   'group_name' => '3. Tiến độ & Hồ sơ'],

            // Nhóm Chấm điểm & Thống kê
            ['slug' => 'grading.score',    'name' => 'Chấm điểm hướng dẫn / Phản biện',    'group_name' => '4. Chấm điểm & Thống kê'],
            ['slug' => 'stats.view',       'name' => 'Xem báo cáo thống kê & Xuất Excel',  'group_name' => '4. Chấm điểm & Thống kê'],
        ];

        $permIds = [];
        foreach ($permissionsList as $item) {
            $perm = Permission::updateOrCreate(
                ['slug' => $item['slug']],
                ['name' => $item['name'], 'group_name' => $item['group_name']]
            );
            $permIds[$item['slug']] = $perm->id;
        }

        // 2. Tạo 4 vai trò mặc định của hệ thống (is_system = true)
        $adminRole = Role::updateOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Quản trị viên (Admin)', 'description' => 'Quản lý toàn bộ người dùng, danh mục và phân quyền hệ thống', 'is_system' => true]
        );

        $deptHeadRole = Role::updateOrCreate(
            ['slug' => 'department_head'],
            ['name' => 'Đại diện Bộ môn', 'description' => 'Phê duyệt đề tài, phân công phản biện và xem thống kê bộ môn', 'is_system' => true]
        );

        $lecturerRole = Role::updateOrCreate(
            ['slug' => 'lecturer'],
            ['name' => 'Giảng viên', 'description' => 'Đề xuất đề tài, hướng dẫn tiến độ và chấm điểm sinh viên', 'is_system' => true]
        );

        $studentRole = Role::updateOrCreate(
            ['slug' => 'student'],
            ['name' => 'Sinh viên', 'description' => 'Đăng ký đề tài, lập nhóm và nộp báo cáo tiến độ', 'is_system' => true]
        );

        // 3. Gán quyền mặc định ban đầu (Admin có thể vào web bật/tắt lại thoải mái)
        $adminRole->permissions()->sync(array_values($permIds)); // Admin có full quyền

        $deptHeadRole->permissions()->sync([
            $permIds['topic.propose'],
            $permIds['topic.approve'],
            $permIds['progress.monitor'],
            $permIds['grading.score'],
            $permIds['stats.view'],
        ]);

        $lecturerRole->permissions()->sync([
            $permIds['topic.propose'],
            $permIds['progress.monitor'],
            $permIds['grading.score'],
        ]);

        $studentRole->permissions()->sync([
            $permIds['topic.register'],
            $permIds['progress.student'],
        ]);
    }
}