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

    public const ESTADOS = ['Pendente', 'Ativo', 'Atrasado', 'Aguarda Confirmação', 'Devolvido'];

    // Estados em que o equipamento está com o cliente e conta como ocupado
    public const ESTADOS_OCUPADO = ['Ativo', 'Atrasado', 'Aguarda Confirmação'];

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

    // Só pode ser devolvido um equipamento que já foi levantado e ainda está com o cliente
    public function podeSerDevolvido(): bool
    {
        return in_array($this->estado, ['Ativo', 'Atrasado']);
    }

    // Alugueres levantados que já passaram da data de fim passam a Atrasado (o último dia ainda conta como dentro do prazo)
    public static function atualizarAtrasados(): void
    {
        static::where('estado', 'Ativo')
            ->whereHas('rental', fn ($q) => $q->where('dataFim', '<', today()))
            ->update(['estado' => 'Atrasado']);
    }
}
