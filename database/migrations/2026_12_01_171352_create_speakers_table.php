<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('speakers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('type', ['workshop', 'lecturer']); // tallerista / conferencista
            $table->string('topic_name');
            $table->decimal('hours', 5, 2);
            $table->string('full_name');
            $table->string('specialty');
            $table->string('institution_provenance');   // snapshot
            $table->foreignId('call_id')->nullable()->constrained('calls')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'call_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('speakers');
    }
};