<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            // 1. Eliminamos primero la llave foránea
            $table->dropForeign(['role_id']);

            // 2. Ahora sí, eliminamos la columna
            $table->dropColumn('role_id');

            // 3. Agregamos la nueva columna JSON
            $table->json('role_ids')->nullable()->after('token');
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn('role_ids');
            $table->foreignId('role_id')->nullable()->constrained('roles'); // Para revertir
        });
    }
};
