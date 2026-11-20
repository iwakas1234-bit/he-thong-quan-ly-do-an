<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('topics')) {
            Schema::create('topics', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('title');
                $table->text('description')->nullable();
                $table->text('requirements')->nullable();
                $table->foreignId('project_period_id')->constrained('project_periods')->cascadeOnDelete();
                $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
                $table->foreignId('major_id')->nullable()->constrained('majors')->nullOnDelete();
                $table->foreignId('research_field_id')->nullable()->constrained('research_fields')->nullOnDelete();
                $table->foreignId('lecturer_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedTinyInteger('max_students')->default(2);
                $table->enum('status', ['draft', 'pending', 'approved', 'rejected'])->default('pending');
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->text('reject_reason')->nullable();
                $table->timestamps();
            });
        }

        // Tự động thêm quyền Giai đoạn 2 vào bảng permissions & gán cho các vai trò tương ứng
        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('permission_role')) {
            $perms = [
                ['slug' => 'topics.manage', 'name' => 'Đề xuất & quản lý đề tài (Giảng viên)', 'group' => 'Đề tài'],
                ['slug' => 'topics.approve', 'name' => 'Phê duyệt đề tài cấp Bộ môn', 'group' => 'Đề tài'],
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

            $manageId = DB::table('permissions')->where('slug', 'topics.manage')->value('id');
            $approveId = DB::table('permissions')->where('slug', 'topics.approve')->value('id');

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

            $attach($lecturerRoleId, $manageId);
            $attach($headRoleId, $manageId);
            $attach($headRoleId, $approveId);
            $attach($adminRoleId, $manageId);
            $attach($adminRoleId, $approveId);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('topics');
    }
};