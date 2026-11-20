<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('topic_registrations')) {
            Schema::table('topic_registrations', function (Blueprint $table) {
                if (!Schema::hasColumn('topic_registrations', 'advisor_weight')) {
                    $table->unsignedTinyInteger('advisor_weight')->default(30)->after('current_progress');
                }
                if (!Schema::hasColumn('topic_registrations', 'reviewer_weight')) {
                    $table->unsignedTinyInteger('reviewer_weight')->default(30)->after('advisor_weight');
                }
                if (!Schema::hasColumn('topic_registrations', 'council_weight')) {
                    $table->unsignedTinyInteger('council_weight')->default(40)->after('reviewer_weight');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('topic_registrations')) {
            Schema::table('topic_registrations', function (Blueprint $table) {
                foreach (['advisor_weight', 'reviewer_weight', 'council_weight'] as $col) {
                    if (Schema::hasColumn('topic_registrations', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};