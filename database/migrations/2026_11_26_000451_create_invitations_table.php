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
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->string('token')->unique(); // El código único del enlace
            $table->foreignId('role_id')->constrained('roles'); // Spatie roles
            $table->foreignId('institution_id')->constrained('institutions');
            $table->foreignId('call_id')->nullable()->constrained('calls'); // Puede ser nulo si no es para una convocatoria
            $table->timestamp('expires_at')->nullable(); // Opcional: para que el enlace caduque
            $table->timestamp('used_at')->nullable(); // Para saber si ya se usó
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
