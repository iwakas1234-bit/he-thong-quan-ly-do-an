<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('progress_reports')) {
            Schema::create('progress_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('topic_registration_id')->constrained('topic_registrations')->cascadeOnDelete();
                $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
                $table->string('milestone_title');
                $table->text('content');
                $table->string('repo_link')->nullable();
                $table->string('file_path')->nullable();
                $table->string('file_name')->nullable();
                $table->unsignedTinyInteger('progress_percent')->default(0);
                $table->enum('status', ['pending', 'approved', 'revision_required'])->default('pending');
                $table->text('lecturer_feedback')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }

        // Thêm cột lưu % tiến độ tổng thể vào bảng topic_registrations
        if (!Schema::hasColumn('topic_registrations', 'current_progress')) {
            Schema::table('topic_registrations', function (Blueprint $table) {
                $table->unsignedTinyInteger('current_progress')->default(0)->after('status');
            });
        }

        // Đảm bảo quyền progress.student và progress.monitor tồn tại & được gán đúng vai trò
        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('permission_role')) {
            $perms = [
                ['slug' => 'progress.student', 'name' => 'Xem nhóm & Nộp báo cáo tiến độ (SV)', 'group' => 'Tiến độ'],
                ['slug' => 'progress.monitor', 'name' => 'Theo dõi & Đánh giá tiến độ SV (GV)', 'group' => 'Tiến độ'],
            ];

            foreach ($perms as $p) {
                $exists = DB::table('permissions')->where('slug', $p['slug'])->first();
                if (!$exists) {
                    $insertData = [
                        'slug' => $p['slug'],
                        'name' => $p['name'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    if (Schema::hasColumn('permissions', 'group')) {
                        $insertData['group'] = $p['group'];
                    } elseif (Schema::hasColumn('permissions', 'group_name')) {
                        $insertData['group_name'] = $p['group'];
                    } elseif (Schema::hasColumn('permissions', 'module')) {
                        $insertData['module'] = $p['group'];
                    }
                    DB::table('permissions')->insert($insertData);
                }
            }

            $studentPermId = DB::table('permissions')->where('slug', 'progress.student')->value('id');
            $monitorPermId = DB::table('permissions')->where('slug', 'progress.monitor')->value('id');

            $studentRoleId = DB::table('roles')->where('slug', 'student')->value('id');
            $lecturerRoleId = DB::table('roles')->where('slug', 'lecturer')->value('id');
            $headRoleId = DB::table('roles')->where('slug', 'department_head')->value('id');
            $adminRoleId = DB::table('roles')->where('slug', 'admin')->value('id');

            $attach = function ($roleId, $permId) {
                if ($roleId && $permId) {
                    DB::table('permission_role')->updateOrInsert([
                        'role_id' => $roleId,
                        'permission_id' => $permId,
                    ]);
                }
            };

            $attach($studentRoleId, $studentPermId);
            $attach($adminRoleId, $studentPermId);

            $attach($lecturerRoleId, $monitorPermId);
            $attach($headRoleId, $monitorPermId);
            $attach($adminRoleId, $monitorPermId);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_reports');

        if (Schema::hasColumn('topic_registrations', 'current_progress')) {
            Schema::table('topic_registrations', function (Blueprint $table) {
                $table->dropColumn('current_progress');
            });
        }
    }
};