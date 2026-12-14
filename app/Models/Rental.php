<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

class Rental extends Model
{
    /** @use HasFactory<Rental> */
    use HasFactory;

    public function reservation()
    {
        return $this->belongsTo(Reservation::class, 'reservations_id_reservation');
    }

    public function equipment()
    {
        return $this->belongsTo(Equipment::class, 'equipments_id_equipment');
    }
    public function equipmentReturn()
    {
        return $this->hasOne(EquipmentReturn::class, 'rentals_id_rental');
    }
    protected function casts(): array
    {
        return [
            'dataInicio' => 'datetime',
            'dataFim' => 'datetime',
        ];
    }
    public function isCancelable(): bool
    {
        return ! $this->equipmentReturn || $this->equipmentReturn->estado === 'Pendente';
    }


    // O equipamento está fisicamente com o cliente (já foi levantado e ainda não foi confirmada a devolução)
    public function ocupaEquipamento(): bool
    {
        return in_array($this->estado(), EquipmentReturn::ESTADOS_OCUPADO);
    }

    // Último dia em que o aluguer ocupa o equipamento: um aluguer por devolver ocupa-o pelo menos até hoje
    public function fimEfetivo(): Carbon
    {
        $fim = $this->dataFim->copy()->startOfDay();

        return $this->ocupaEquipamento() && $fim->lt(today()) ? today() : $fim;
    }

    public function estado(): string
    {
        return $this->equipmentReturn->estado ?? 'Pendente';
    }
}
