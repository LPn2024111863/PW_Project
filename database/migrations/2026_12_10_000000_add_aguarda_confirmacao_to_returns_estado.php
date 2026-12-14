<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('returns', function (Blueprint $table) {
            $table->enum('estado', ['Pendente', 'Ativo', 'Atrasado', 'Aguarda Confirmação', 'Devolvido'])
                ->default('Pendente')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Devoluções por confirmar voltam a Ativo
        DB::table('returns')->where('estado', 'Aguarda Confirmação')->update(['estado' => 'Ativo']);

        Schema::table('returns', function (Blueprint $table) {
            $table->enum('estado', ['Pendente', 'Ativo', 'Devolvido', 'Atrasado'])
                ->default('Pendente')
                ->change();
        });
    }
};
