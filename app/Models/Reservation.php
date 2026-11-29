<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class Reservation extends Model
{
    /** @use HasFactory<Reservation> */
    use HasFactory;

    public function user()
    {
        return $this->belongsTo(User::class, 'users_id_user');
    }

    public function rentals()
    {
        return $this->hasMany(Rental::class, 'reservations_id_reservation');
    }

}
