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
    Schema::create('knowledge_sub_areas', function (Blueprint $table) {
        $table->id();
        // Asumiendo que una subárea pertenece a un área (knowledge_areas)
        $table->foreignId('knowledge_area_id')->nullable()->constrained('knowledge_areas')->onDelete('cascade');
        $table->string('name');
        $table->text('description')->nullable();
        // Aquí agregamos los campos que necesitas para el SuperAdmin
        $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('knowledge_sub_areas');
}
};
