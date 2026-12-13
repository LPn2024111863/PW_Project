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

    protected function casts(): array
    {
        return [
            'data_reserva' => 'datetime',
            'concluded' => 'boolean',
        ];
    }

    public function refreshConcluded(): void
    {
        $rentals = $this->rentals()->with('equipmentReturn')->get();

        $this->concluded = $rentals->isNotEmpty()
            && $rentals->every(fn ($rental) => $rental->estado() === 'Devolvido');
        $this->save();
    }

    public static function activeFor(User $user): ?self
    {
        return static::where('users_id_user', $user->id)
            ->where('concluded', false)
            ->latest('data_reserva')
            ->latest('id')
            ->first();
    }

}
