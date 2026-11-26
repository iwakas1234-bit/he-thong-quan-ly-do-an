<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mở rộng enum status của bảng topics thêm trạng thái 'cancelled'
        DB::statement("ALTER TABLE topics MODIFY COLUMN status ENUM('draft', 'pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending'");

        Schema::table('topics', function (Blueprint $table) {
            $table->text('cancel_reason')->nullable()->after('reject_reason');
            $table->timestamp('cancelled_at')->nullable()->after('cancel_reason');
        });

        // Mở rộng enum status của bảng topic_registrations thêm 'inviting' và 'cancelled'
        DB::statement("ALTER TABLE topic_registrations MODIFY COLUMN status ENUM('inviting', 'pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending'");

        // Bảng lưu yêu cầu rời nhóm / hủy đồ án của sinh viên chờ Giảng viên duyệt
        Schema::create('topic_leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_registration_id')->constrained('topic_registrations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('type', ['leave_group', 'cancel_project']);
            $table->text('reason');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('lecturer_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topic_leave_requests');

        Schema::table('topics', function (Blueprint $table) {
            $table->dropColumn(['cancel_reason', 'cancelled_at']);
        });
    }
};