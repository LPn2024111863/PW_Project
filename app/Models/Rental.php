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
}
