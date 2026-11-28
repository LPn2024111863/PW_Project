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
        Schema::create('equipments', function (Blueprint $table) {
            $table->id('id_equipment');
            $table->string('nome', 45);
            $table->string('descricaoEquipamento', 45);
            $table->boolean('disponivel');
            $table->integer('stock');
            $table->string('fabricante', 45);
            $table->timestamps();
            $table->foreignId('users_id_user')
                ->constrained('users', 'id_user')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipments');
    }
};
