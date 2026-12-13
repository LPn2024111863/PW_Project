<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class EquipmentReturn extends Model
{
    /** @use HasFactory<EquipmentReturn> */
    use HasFactory;

    protected $table = 'returns';

    public const ESTADOS = ['Pendente', 'Ativo', 'Devolvido', 'Atrasado'];

    protected function casts(): array
    {
        return [
            'data_devolucao' => 'datetime',
        ];
    }

    public function rental()
    {
        return $this->belongsTo(Rental::class, 'rentals_id_rental');
    }
}
