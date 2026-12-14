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

        <h3>Adicionar aluguer</h3>
        @include('confirmar_aluguer')
        @if($equipments->isEmpty())
            <p>Não existem equipamentos disponíveis de momento.</p>
        @else
            <form class="styled-form" action="/alugueres" method="POST">
                @csrf
                <div class="form-component">
                    <label for="equipments_id_equipment">Equipamento:</label>
                    <select id="equipments_id_equipment" name="equipments_id_equipment" required>
                        @foreach($equipments as $equipment)
                            <option value="{{ $equipment->id }}"
                                {{ old('equipments_id_equipment') == $equipment->id ? 'selected' : '' }}>
                                {{ $equipment->nome }} ({{ $equipment->stock }} unidade(s))
                            </option>
                        @endforeach
                    </select><br>
                    @error('equipments_id_equipment') <small style="color:red">{{ $message }}</small> @enderror
                </div>

                <div class="form-component">
                    <label for="quantidade">Quantidade:</label>
                    <input type="number" id="quantidade" name="quantidade" value="{{ old('quantidade', 1) }}" min="1" required><br>
                    @error('quantidade') <small style="color:red">{{ $message }}</small> @enderror
                </div>

                <div class="form-component">
                    <label for="dataInicio">Data de início:</label>
                    <input type="date" id="dataInicio" name="dataInicio" value="{{ old('dataInicio') }}"
                           min="{{ now()->toDateString() }}" required><br>
                    @error('dataInicio') <small style="color:red">{{ $message }}</small> @enderror
                </div>

                <div class="form-component">
                    <label for="dataFim">Data de fim:</label>
                    <input type="date" id="dataFim" name="dataFim" value="{{ old('dataFim') }}"
                           min="{{ now()->addDay()->toDateString() }}" required><br>
                    @error('dataFim') <small style="color:red">{{ $message }}</small> @enderror
                </div>

                <button type="submit">Adicionar à reserva</button>
            </form>
        @endif

        <h3>Cancelar reserva</h3>
        <form action="/reservas/{{ $reservation->id }}" method="POST"
              onsubmit="return confirm('Cancelar toda a reserva e todos os seus alugueres?');">
            @csrf
            @method('DELETE')
            <button type="submit">Cancelar reserva completa</button>
        </form>
    @endif
@endsection
