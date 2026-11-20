<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Thêm cấu hình tỷ lệ % điểm cho từng đợt đồ án (cho phép set 0% cho GVPB / Hội đồng)
        if (Schema::hasTable('project_periods')) {
            Schema::table('project_periods', function (Blueprint $table) {
                if (!Schema::hasColumn('project_periods', 'advisor_weight')) {
                    $table->unsignedTinyInteger('advisor_weight')->default(30)->after('status');
                }
                if (!Schema::hasColumn('project_periods', 'reviewer_weight')) {
                    $table->unsignedTinyInteger('reviewer_weight')->default(30)->after('advisor_weight');
                }
                if (!Schema::hasColumn('project_periods', 'council_weight')) {
                    $table->unsignedTinyInteger('council_weight')->default(40)->after('reviewer_weight');
                }
            });
        }

        // 2. Tạo bảng lưu điểm chi tiết của từng sinh viên
        if (!Schema::hasTable('project_grades')) {
            Schema::create('project_grades', function (Blueprint $table) {
                $table->id();
                $table->foreignId('topic_registration_id')->constrained('topic_registrations')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->decimal('advisor_score', 4, 2)->nullable();
                $table->decimal('reviewer_score', 4, 2)->nullable();
                $table->decimal('council_score', 4, 2)->nullable();
                $table->decimal('total_score', 4, 2)->nullable();
                $table->string('letter_grade', 5)->nullable();
                $table->text('comment')->nullable();
                $table->enum('status', ['submitted', 'approved', 'rejected'])->default('submitted');
                $table->text('reject_reason')->nullable();
                $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('submitted_at')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();

                $table->unique(['topic_registration_id', 'user_id']);
            });
        }

        // 3. Cấp quyền grading.score cho các vai trò liên quan
        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('permission_role')) {
            $perm = DB::table('permissions')->where('slug', 'grading.score')->first();
            if (!$perm) {
                $insertData = [
                    'slug' => 'grading.score',
                    'name' => 'Chấm điểm, duyệt điểm & xem kết quả đồ án',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('permissions', 'group')) {
                    $insertData['group'] = 'Đánh giá';
                } elseif (Schema::hasColumn('permissions', 'group_name')) {
                    $insertData['group_name'] = 'Đánh giá';
                } elseif (Schema::hasColumn('permissions', 'module')) {
                    $insertData['module'] = 'Đánh giá';
                }
                DB::table('permissions')->insert($insertData);
            }

            $permId = DB::table('permissions')->where('slug', 'grading.score')->value('id');
            $roleSlugs = ['student', 'lecturer', 'department_head', 'admin'];
            foreach ($roleSlugs as $slug) {
                $roleId = DB::table('roles')->where('slug', $slug)->value('id');
                if ($roleId && $permId) {
                    DB::table('permission_role')->updateOrInsert([
                        'role_id' => $roleId,
                        'permission_id' => $permId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_grades');

        if (Schema::hasTable('project_periods')) {
            Schema::table('project_periods', function (Blueprint $table) {
                foreach (['advisor_weight', 'reviewer_weight', 'council_weight'] as $col) {
                    if (Schema::hasColumn('project_periods', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};