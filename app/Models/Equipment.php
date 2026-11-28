<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class Equipment extends Model
{
    /** @use HasFactory<Equipment> */
    use HasFactory;

    protected $table = 'equipments';
}
