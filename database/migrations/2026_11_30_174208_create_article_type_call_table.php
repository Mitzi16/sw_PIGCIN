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
        // Agregamos esta condición para que solo la cree si no existe
        if (!Schema::hasTable('article_type_call')) {
            Schema::create('article_type_call', function (Blueprint $table) {
                $table->id();
                $table->foreignId('call_id')->constrained()->cascadeOnDelete();
                $table->foreignId('article_type_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('article_type_call');
    }
};