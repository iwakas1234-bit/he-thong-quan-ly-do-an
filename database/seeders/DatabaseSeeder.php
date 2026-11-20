<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Major;
use App\Models\ProjectPeriod;
use App\Models\ResearchField;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Tạo Bộ môn
        $bmCntt = Department::updateOrCreate(
            ['code' => 'BM_CNTT'],
            ['name' => 'Bộ môn Công nghệ thông tin', 'description' => 'Khoa Công nghệ thông tin - CTUT']
        );

        $bmKTPM = Department::updateOrCreate(
            ['code' => 'BM_KTPM'],
            ['name' => 'Bộ môn Kỹ thuật phần mềm', 'description' => 'Khoa Công nghệ thông tin - CTUT']
        );

        // 2. Tạo Chuyên ngành
        $cnCntt = Major::updateOrCreate(
            ['code' => '7480201'],
            ['department_id' => $bmCntt->id, 'name' => 'Công nghệ thông tin']
        );

        $cnKTPM = Major::updateOrCreate(
            ['code' => '7480103'],
            ['department_id' => $bmKTPM->id, 'name' => 'Kỹ thuật phần mềm']
        );

        $cnHTTT = Major::updateOrCreate(
            ['code' => '7480104'],
            ['department_id' => $bmCntt->id, 'name' => 'Hệ thống thông tin']
        );

        // 3. Tạo Lĩnh vực nghiên cứu
        $fields = [
            'Phát triển ứng dụng Web',
            'Phát triển ứng dụng Di động (Mobile)',
            'Trí tuệ nhân tạo (AI) & Học máy',
            'Hệ thống thông tin quản lý (ERP/CRM)',
            'IoT & Hệ thống nhúng',
            'An toàn thông tin & Mạng máy tính',
        ];
        foreach ($fields as $fieldName) {
            ResearchField::firstOrCreate([
                'department_id' => $bmCntt->id,
                'name' => $fieldName,
            ]);
        }

        // 4. Tạo Đợt đồ án đang hoạt động
        ProjectPeriod::updateOrCreate(
            ['name' => 'Đợt 1 - Đồ án tốt nghiệp HK1 (2026-2027)'],
            [
                'type' => 'graduation_project',
                'academic_year' => '2026-2027',
                'semester' => 1,
                'start_date' => '2026-09-01',
                'end_date' => '2026-12-30',
                'registration_deadline' => '2026-11-30 23:59:59',
                'submission_deadline' => '2026-12-20 23:59:59',
                'status' => 'active',
            ]
        );

        ProjectPeriod::updateOrCreate(
            ['name' => 'Đợt 1 - Thực tập tốt nghiệp HK1 (2026-2027)'],
            [
                'type' => 'internship',
                'academic_year' => '2026-2027',
                'semester' => 1,
                'start_date' => '2026-09-01',
                'end_date' => '2026-12-30',
                'registration_deadline' => '2026-11-30 23:59:59',
                'submission_deadline' => '2026-12-20 23:59:59',
                'status' => 'active',
            ]
        );

        // 5. Tạo bộ 4 tài khoản mẫu chuẩn cho 4 vai trò (Mật khẩu chung: 12345678)
        User::updateOrCreate(
            ['email' => 'admin@ctuet.edu.vn'],
            [
                'code' => 'ADMIN01',
                'name' => 'Quản Trị Viên Hệ Thống',
                'phone' => '02923898167',
                'password' => Hash::make('12345678'),
                'role' => 'admin',
                'status' => 'active',
                'require_password_change' => false,
            ]
        );

        User::updateOrCreate(
            ['email' => 'bomon@ctuet.edu.vn'],
            [
                'code' => 'GV001',
                'name' => 'ThS. Nguyễn Văn Trưởng Bộ Môn',
                'phone' => '0901000001',
                'academic_rank' => 'ThS.',
                'password' => Hash::make('12345678'),
                'role' => 'department_head',
                'department_id' => $bmCntt->id,
                'status' => 'active',
                'require_password_change' => false,
            ]
        );

        User::updateOrCreate(
            ['email' => 'giangvien@ctuet.edu.vn'],
            [
                'code' => 'GV002',
                'name' => 'ThS. Nguyễn Phan Tú',
                'phone' => '0901000002',
                'academic_rank' => 'ThS.',
                'password' => Hash::make('12345678'),
                'role' => 'lecturer',
                'department_id' => $bmCntt->id,
                'status' => 'active',
                'require_password_change' => false,
            ]
        );

        User::updateOrCreate(
            ['email' => 'sinhvien@ctuet.edu.vn'],
            [
                'code' => '2200123',
                'name' => 'Trần Quốc Khang',
                'phone' => '0901000003',
                'class_name' => 'CNTT2211',
                'password' => Hash::make('12345678'),
                'role' => 'student',
                'department_id' => $bmCntt->id,
                'major_id' => $cnCntt->id,
                'status' => 'active',
                'require_password_change' => false,
            ]
        );
    }
}