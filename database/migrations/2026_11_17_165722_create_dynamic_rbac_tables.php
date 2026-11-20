<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Bảng Vai trò (Roles)
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique(); // VD: admin, student, thu_ky_khoa
            $table->string('name', 100);          // Tên hiển thị: Quản trị viên, Sinh viên...
            $table->string('description')->nullable();
            $table->boolean('is_system')->default(false); // true = role mặc định không được xóa
            $table->timestamps();
        });

        // 2. Bảng Danh sách chức năng (Permissions)
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique(); // VD: admin.users, topic.create, topic.approve
            $table->string('name', 150);          // Tên chức năng hiển thị cho Admin tick
            $table->string('group_name', 80);     // Nhóm chức năng: Quản trị, Đề tài, Tiến độ...
            $table->timestamps();
        });

        // 3. Bảng trung gian gán chức năng cho vai trò
        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};