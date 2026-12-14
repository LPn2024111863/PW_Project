<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Equipment extends Model
{
    /** @use HasFactory<Equipment> */
    use HasFactory;

    protected $table = 'equipments';

    protected $appends = ['stock_disponivel'];

    public function user()
    {
        return $this->belongsTo(User::class, 'users_id_user');
    }

    public function rentals()
    {
        return $this->hasMany(Rental::class, 'equipments_id_equipment');
    }

    // O campo stock é o número total de unidades; a disponibilidade calcula-se a partir dos alugueres

    // Unidades que estão neste momento com clientes
    public function stockOcupado(): int
    {
        return (int) $this->rentals()
            ->whereHas('equipmentReturn', fn ($q) => $q->whereIn('estado', EquipmentReturn::ESTADOS_OCUPADO))
            ->sum('quantidade');
    }

    // Unidades que podem ser levantadas agora
    public function stockDisponivelAgora(): int
    {
        return max(0, $this->stock - $this->stockOcupado());
    }

    // Alugueres por devolver que ocupam o equipamento em algum dia do período
    public function alugueresNoPeriodo($inicio, $fim)
    {
        $inicio = Carbon::parse($inicio)->startOfDay();
        $fim = Carbon::parse($fim)->startOfDay();

        return $this->rentals()
            ->with('equipmentReturn')
            ->whereHas('reservation', fn ($q) => $q->where('concluded', false))
            ->where('dataInicio', '<=', $fim->copy()->endOfDay())
            ->get()
            ->filter(fn ($rental) => $rental->estado() !== 'Devolvido' && $rental->fimEfetivo()->gte($inicio))
            ->values();
    }

    // Menor número de unidades livres num dia do período (o dia mais ocupado é que decide)
    public function stockDisponivelEntre($inicio, $fim): int
    {
        $inicio = Carbon::parse($inicio)->startOfDay();
        $fim = Carbon::parse($fim)->startOfDay();
        $alugueres = $this->alugueresNoPeriodo($inicio, $fim);

        $minimo = $this->stock;
        for ($dia = $inicio->copy(); $dia->lte($fim); $dia->addDay()) {
            $ocupado = $alugueres
                ->filter(fn ($rental) => $rental->dataInicio->copy()->startOfDay()->lte($dia) && $rental->fimEfetivo()->gte($dia))
                ->sum('quantidade');
            $minimo = min($minimo, $this->stock - $ocupado);
        }

        return max(0, $minimo);
    }

    // Para a API mostrar também as unidades disponíveis agora
    public function getStockDisponivelAttribute(): int
    {
        return $this->stockDisponivelAgora();
    }
}
