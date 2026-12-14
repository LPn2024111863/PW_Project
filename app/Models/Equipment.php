<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Equipment extends Model
{
    /** @use HasFactory<Equipment> */
    use HasFactory;

    protected $table = 'equipments';

    protected $fillable = [
        'nome',
        'fabricante',
        'descricaoEquipamento',
        'imagem',
        'stock',
        'disponivel',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'users_id_user');
    }

    public function rentals()
    {
        return $this->hasMany(Rental::class, 'equipments_id_equipment');
    }
}
