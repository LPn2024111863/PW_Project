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
        Schema::create('returns', function (Blueprint $table) {
            $table->id('id_return');
            $table->dateTime('data_devolucao');
            $table->enum('estado', ['Pendente', 'Ativo', 'Devolvido', 'Atrasado'])->default('Pendente');
            $table->timestamps();
            $table->foreignId('rentals_id_rental')->unique()
                ->constrained('rentals', 'id_rental')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('returns');
    }
};
