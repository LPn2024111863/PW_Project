@extends('layouts.main')

@section('content')
    <h1>A Minha Reserva</h1>

    @if(! $reservation)
        <p>Não tens nenhuma reserva ativa.</p>
        <a href="/equipamentos" class="button-link">Ver equipamentos</a>
    @else
        <p>Reserva nº {{ $reservation->id }}, feita em {{ $reservation->data_reserva->format('d/m/Y H:i') }}</p>

        <h3>Alugueres</h3>
        <div class="catalog-grid">
            @foreach($reservation->rentals as $rental)
                <div class="equipment-card">
                    <p><strong>{{ $rental->equipment->nome ?? 'Equipamento removido' }}</strong></p>
                    <p>Quantidade: {{ $rental->quantidade }}</p>
                    <p>Início: {{ $rental->dataInicio->format('d/m/Y') }}</p>
                    <p>Fim: {{ $rental->dataFim->format('d/m/Y') }}</p>
                    <p>Estado: {{ $rental->equipmentReturn->estado ?? 'Pendente' }}</p>
                    @if($rental->estado() === 'Atrasado')
                        <p style="color:red"><strong>Devolução atrasada!</strong></p>
                    @endif

                    @if($rental->equipmentReturn?->podeSerDevolvido())
                        <form action="/devolucoes/{{ $rental->equipmentReturn->id }}/devolver" method="POST"
                              onsubmit="return confirm('Devolver este equipamento?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit">Devolver equipamento</button>
                        </form>
                    @endif

                    @if($rental->isCancelable())
                        <form action="/alugueres/{{ $rental->id }}" method="POST"
                              onsubmit="return confirm('Cancelar este aluguer?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Cancelar aluguer</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>

        <h3>Cancelar reserva</h3>
        <form action="/reservas/{{ $reservation->id }}" method="POST"
              onsubmit="return confirm('Cancelar toda a reserva e todos os seus alugueres?');">
            @csrf
            @method('DELETE')
            <button type="submit">Cancelar reserva completa</button>
        </form>
    @endif
@endsection
