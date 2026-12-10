<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('objective_questions') && !Schema::hasColumn('objective_questions', 'is_active')) {
            Schema::table('objective_questions', function (Blueprint $table) {
                $table->boolean('is_active')->default(true);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('objective_questions', 'is_active')) {
            Schema::table('objective_questions', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
