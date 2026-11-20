<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Thêm cột status cho từng thành viên trong nhóm (accepted | invited | declined)
        if (!Schema::hasColumn('topic_registration_members', 'status')) {
            Schema::table('topic_registration_members', function (Blueprint $table) {
                $table->string('status', 20)->default('accepted')->after('is_leader');
            });
        }

        // 2. Mở rộng trạng thái của đơn đăng ký thêm 'inviting' (Chờ thành viên xác nhận)
        DB::statement("ALTER TABLE topic_registrations MODIFY COLUMN status ENUM('inviting', 'pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE topic_registrations MODIFY COLUMN status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending'");

        if (Schema::hasColumn('topic_registration_members', 'status')) {
            Schema::table('topic_registration_members', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
};