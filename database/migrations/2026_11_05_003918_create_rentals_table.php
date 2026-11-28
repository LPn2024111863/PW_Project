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
        Schema::create('rentals', function (Blueprint $table) {
            $table->id('id_rental');
            $table->integer('quantidade');
            $table->dateTime('dataInicio');
            $table->dateTime('dataFim');
            $table->timestamps();
            $table->id('id_rental');
            $table->foreignId('reservations_id_reservation')
                ->constrained('reservations', 'id_reservation')
                ->onDelete('cascade');
            $table->foreignId('equipments_id_equipment')
                ->constrained('equipments', 'id_equipment')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rentals');
    }
};
