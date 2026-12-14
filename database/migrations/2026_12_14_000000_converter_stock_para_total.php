<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Até agora o stock era descontado ao reservar e reposto ao devolver.
     * Passa a ser o total de unidades, por isso volta a somar-se o que está reservado e ainda não foi devolvido.
     */
    public function up(): void
    {
        foreach ($this->unidadesPorDevolver() as $equipmentId => $quantidade) {
            DB::table('equipments')->where('id', $equipmentId)->increment('stock', $quantidade);
        }
    }

    public function down(): void
    {
        foreach ($this->unidadesPorDevolver() as $equipmentId => $quantidade) {
            DB::table('equipments')->where('id', $equipmentId)->decrement('stock', $quantidade);
        }
    }

    // Unidades de alugueres ainda não devolvidos, por equipamento
    private function unidadesPorDevolver()
    {
        return DB::table('rentals')
            ->leftJoin('returns', 'returns.rentals_id_rental', '=', 'rentals.id')
            ->where(fn ($q) => $q->whereNull('returns.estado')->orWhere('returns.estado', '!=', 'Devolvido'))
            ->groupBy('rentals.equipments_id_equipment')
            ->selectRaw('rentals.equipments_id_equipment as equipamento, SUM(rentals.quantidade) as quantidade')
            ->pluck('quantidade', 'equipamento');
    }
};
