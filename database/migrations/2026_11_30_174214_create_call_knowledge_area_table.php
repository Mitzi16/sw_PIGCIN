<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Agregamos la verificación
        if (!Schema::hasTable('call_knowledge_area')) {
            Schema::create('call_knowledge_area', function (Blueprint $table) {
                $table->id();
                $table->foreignId('call_id')->constrained()->cascadeOnDelete();
                $table->foreignId('knowledge_area_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('call_knowledge_area');
    }
};