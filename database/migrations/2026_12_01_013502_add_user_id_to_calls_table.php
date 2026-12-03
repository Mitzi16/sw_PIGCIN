<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up()
{
    Schema::table('calls', function (Blueprint $table) {
        // Agrega la columna user_id (puede ser nullable si no siempre hay un usuario logueado)
        $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
    });
}

public function down()
{
    Schema::table('calls', function (Blueprint $table) {
        $table->dropForeign(['user_id']);
        $table->dropColumn('user_id');
    });
}
};
