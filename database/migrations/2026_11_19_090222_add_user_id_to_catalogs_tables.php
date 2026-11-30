<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up(): void
{
    // 1. Para article_types
    if (Schema::hasTable('article_types') && !Schema::hasColumn('article_types', 'user_id')) {
        Schema::table('article_types', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
        });
    }

    // 2. Para knowledge_areas
    if (Schema::hasTable('knowledge_areas') && !Schema::hasColumn('knowledge_areas', 'user_id')) {
        Schema::table('knowledge_areas', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
        });
    }

    // 3. Para knowledge_sub_areas (solo si la tabla ya fue creada)
    if (Schema::hasTable('knowledge_sub_areas') && !Schema::hasColumn('knowledge_sub_areas', 'user_id')) {
        Schema::table('knowledge_sub_areas', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
        });
    }
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('catalogs_tables', function (Blueprint $table) {
            //
        });
    }
};
