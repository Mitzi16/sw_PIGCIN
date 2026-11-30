<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Agregamos la columna solo a knowledge_areas (que maneja áreas y subáreas)
        Schema::table('knowledge_areas', function (Blueprint $table) {
            // Verificamos si la columna no existe para evitar errores si se ejecuta dos veces
            if (!Schema::hasColumn('knowledge_areas', 'institution_id')) {
                $table->foreignId('institution_id')->nullable()->constrained()->nullOnDelete();
            }
        });

        // Agregamos la columna a article_types
        Schema::table('article_types', function (Blueprint $table) {
            if (!Schema::hasColumn('article_types', 'institution_id')) {
                $table->foreignId('institution_id')->nullable()->constrained()->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('knowledge_areas', function (Blueprint $table) {
            if (Schema::hasColumn('knowledge_areas', 'institution_id')) {
                $table->dropForeign(['institution_id']);
                $table->dropColumn('institution_id');
            }
        });

        Schema::table('article_types', function (Blueprint $table) {
            if (Schema::hasColumn('article_types', 'institution_id')) {
                $table->dropForeign(['institution_id']);
                $table->dropColumn('institution_id');
            }
        });
    }
};