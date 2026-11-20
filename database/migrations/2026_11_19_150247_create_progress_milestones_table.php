<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('progress_milestones')) {
            Schema::create('progress_milestones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lecturer_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('project_period_id')->constrained('project_periods')->cascadeOnDelete();
                // Nếu null => áp dụng chung cho tất cả nhóm của GV trong đợt; nếu có ID => giao riêng cho 1 nhóm
                $table->foreignId('topic_registration_id')->nullable()->constrained('topic_registrations')->cascadeOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->unsignedTinyInteger('target_percent')->default(20);
                $table->dateTime('deadline')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasColumn('progress_reports', 'progress_milestone_id')) {
            Schema::table('progress_reports', function (Blueprint $table) {
                $table->foreignId('progress_milestone_id')
                    ->nullable()
                    ->after('topic_registration_id')
                    ->constrained('progress_milestones')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('progress_reports', 'progress_milestone_id')) {
            Schema::table('progress_reports', function (Blueprint $table) {
                $table->dropConstrainedForeignId('progress_milestone_id');
            });
        }

        Schema::dropIfExists('progress_milestones');
    }
};