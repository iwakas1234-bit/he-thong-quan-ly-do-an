<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Bảng Bộ môn (departments)
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // VD: CNTT, HTTT, KTPM
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 2. Bảng Chuyên ngành (majors)
        Schema::create('majors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('code', 20)->unique(); // VD: 7480201
            $table->string('name');
            $table->timestamps();
        });

        // 3. Bảng Lĩnh vực nghiên cứu / hướng đề tài (research_fields)
        Schema::create('research_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('name'); // VD: Web, AI, Mobile, IoT...
            $table->timestamps();
        });

        // 4. Bảng Đợt đồ án / Thực tập (project_periods)
        Schema::create('project_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // VD: Đợt 1 - HK1 Năm học 2026-2027
            $table->enum('type', ['course_project', 'graduation_project', 'internship'])->default('graduation_project');
            $table->string('academic_year', 20); // VD: 2026-2027
            $table->unsignedTinyInteger('semester')->default(1); // 1, 2, 3
            $table->date('start_date');
            $table->date('end_date');
            $table->dateTime('registration_deadline'); // Hạn chót SV đăng ký
            $table->dateTime('submission_deadline');   // Hạn chót nộp báo cáo
            $table->enum('status', ['upcoming', 'active', 'closed'])->default('active');
            $table->timestamps();
        });

        // 5. Nâng cấp bảng users (bổ sung MSSV/MSGV, SĐT, Lớp, Học vị, Bộ môn, Chuyên ngành)
        Schema::table('users', function (Blueprint $table) {
            $table->string('code', 30)->nullable()->unique()->after('id'); // MSSV hoặc MSGV
            $table->string('phone', 20)->nullable()->after('email');
            $table->string('class_name', 50)->nullable()->after('phone'); // Lớp hành chính (SV)
            $table->string('academic_rank', 50)->nullable()->after('class_name'); // Học hàm/Học vị (GV: ThS., TS.)
            $table->foreignId('department_id')->nullable()->after('role')->constrained('departments')->nullOnDelete();
            $table->foreignId('major_id')->nullable()->after('department_id')->constrained('majors')->nullOnDelete();
        });

        // Chuẩn hóa lại các role tiếng Việt cũ (nếu có) sang tiếng Anh thống nhất
        DB::table('users')->where('role', 'sinhvien')->update(['role' => 'student']);
        DB::table('users')->where('role', 'giangvien')->update(['role' => 'lecturer']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropForeign(['major_id']);
            $table->dropColumn(['code', 'phone', 'class_name', 'academic_rank', 'department_id', 'major_id']);
        });

        Schema::dropIfExists('project_periods');
        Schema::dropIfExists('research_fields');
        Schema::dropIfExists('majors');
        Schema::dropIfExists('departments');
    }
};