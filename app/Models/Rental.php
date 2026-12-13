<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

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


    public function restoreStock(): void
    {
        $equipment = Equipment::lockForUpdate()->find($this->equipments_id_equipment);

        if (! $equipment) {
            return;
        }

        // Se o equipamento ficou indisponível por falta de stock, volta a ficar disponível
        if ($equipment->stock <= 0) {
            $equipment->disponivel = true;
        }

        $equipment->stock += $this->quantidade;
        $equipment->save();
    }


    public function takeStock(): bool
    {
        $equipment = Equipment::lockForUpdate()->find($this->equipments_id_equipment);

        if (! $equipment || $equipment->stock < $this->quantidade) {
            return false;
        }

        $equipment->stock -= $this->quantidade;
        if ($equipment->stock <= 0) {
            $equipment->disponivel = false;
        }
        $equipment->save();

        return true;
    }

    public function estado(): string
    {
        return $this->equipmentReturn->estado ?? 'Pendente';
    }
}
