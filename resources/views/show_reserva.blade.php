@extends('layouts.main')

@section('content')
    <h1>Reserva nº {{ $reservation->id }}</h1>
    <p>Data da reserva: {{ $reservation->data_reserva->format('d/m/Y H:i') }}</p>
    <p>Estado:
        @if($isActive)
            Ativa
        @elseif($reservation->concluded)
            Concluída
        @else
            Em curso
        @endif
    </p>
    <p>Nº de alugueres: {{ $reservation->rentals->count() }}</p>

    @if($isActive && auth()->id() === $reservation->users_id_user)
        <a href="/reservas/ativa" class="button-link">Gerir reserva ativa</a>
    @endif

    <h3>Alugueres</h3>
    @if($reservation->rentals->isEmpty())
        <p>Esta reserva não tem alugueres.</p>
    @else
        <div class="catalog-grid">
            @foreach($reservation->rentals as $rental)
                <div class="equipment-card">
                    <p><strong>{{ $rental->equipment->nome ?? 'Equipamento removido' }}</strong></p>
                    <p>Quantidade: {{ $rental->quantidade }}</p>
                    <p>Início: {{ $rental->dataInicio->format('d/m/Y') }}</p>
                    <p>Fim: {{ $rental->dataFim->format('d/m/Y') }}</p>
                    <p>Estado: {{ $rental->estado() }}</p>
                    @if($rental->equipmentReturn)
                        <p>{{ $rental->estado() === 'Devolvido' ? 'Devolvido em' : 'Devolução prevista' }}:
                            {{ $rental->equipmentReturn->data_devolucao->format('d/m/Y') }}</p>
                    @endif
                    @if(auth()->id() === $reservation->users_id_user && $rental->equipmentReturn?->podeSerDevolvido())
                        <form action="/devolucoes/{{ $rental->equipmentReturn->id }}/devolver" method="POST"
                              onsubmit="return confirm('Devolver este equipamento?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit">Devolver equipamento</button>
                        </form>
                    @endif
                    @if($rental->equipment)
                        <a href="/equipamentos/{{ $rental->equipment->id }}" class="button-link">Ver equipamento</a>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <br>
    <a href="/dashboard">Voltar ao Dashboard</a>
@endsection
