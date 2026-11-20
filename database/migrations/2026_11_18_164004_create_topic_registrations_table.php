<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('topic_registrations')) {
            Schema::create('topic_registrations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('topic_id')->constrained('topics')->cascadeOnDelete();
                $table->foreignId('project_period_id')->constrained('project_periods')->cascadeOnDelete();
                $table->foreignId('leader_id')->constrained('users')->cascadeOnDelete();
                $table->text('note')->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->text('reject_reason')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('topic_registration_members')) {
            Schema::create('topic_registration_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('topic_registration_id')->constrained('topic_registrations')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->boolean('is_leader')->default(false);
                $table->timestamps();

                $table->unique(['topic_registration_id', 'user_id']);
            });
        }

        // Đảm bảo quyền topic.register tồn tại và được gán cho vai trò Sinh viên (student) & Admin
        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('permission_role')) {
            $perm = DB::table('permissions')->where('slug', 'topic.register')->first();
            if (!$perm) {
                $insertData = [
                    'slug' => 'topic.register',
                    'name' => 'Đăng ký đề tài đồ án / thực tập',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('permissions', 'group')) {
                    $insertData['group'] = 'Đề tài';
                } elseif (Schema::hasColumn('permissions', 'group_name')) {
                    $insertData['group_name'] = 'Đề tài';
                } elseif (Schema::hasColumn('permissions', 'module')) {
                    $insertData['module'] = 'Đề tài';
                }
                DB::table('permissions')->insert($insertData);
            }

            $permId = DB::table('permissions')->where('slug', 'topic.register')->value('id');
            $studentRoleId = DB::table('roles')->where('slug', 'student')->value('id');
            $adminRoleId = DB::table('roles')->where('slug', 'admin')->value('id');

            foreach ([$studentRoleId, $adminRoleId] as $roleId) {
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
        Schema::dropIfExists('topic_registration_members');
        Schema::dropIfExists('topic_registrations');
    }
};