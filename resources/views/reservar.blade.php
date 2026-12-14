@extends('layouts.main')

@section('content')
    <h1>Reservar Equipamento</h1>
    <a href="/equipamentos/{{ $equipement->id }}">Voltar ao equipamento</a>

    <div class="equipment-card">
        <p><strong>{{ $equipement->nome }}</strong> ({{ $equipement->fabricante }})</p>
        <p>Descrição: {{ $equipement->descricaoEquipamento }}</p>
        <p>Unidades: {{ $equipement->stock }} no total, {{ $equipement->stockDisponivelAgora() }} livre(s) neste momento</p>
    </div>

    @if($reservation)
        <p>Este aluguer será adicionado à tua <a href="/reservas/ativa">reserva ativa</a>
            (feita em {{ $reservation->data_reserva->format('d/m/Y H:i') }}).</p>
    @else
        <p>Será criada uma nova reserva com este aluguer.</p>
    @endif

    @include('confirmar_aluguer')

    <form class="styled-form" action="/alugueres" method="POST">
        @csrf
        <input type="hidden" name="equipments_id_equipment" value="{{ $equipement->id }}">

        <div class="form-component">
            <label for="quantidade">Quantidade:</label>
            <input type="number" id="quantidade" name="quantidade" value="{{ old('quantidade', 1) }}"
                   min="1" max="{{ $equipement->stock }}" required><br>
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

        @error('equipments_id_equipment') <small style="color:red">{{ $message }}</small> @enderror

        <button type="submit">Confirmar Reserva</button>
    </form>
@endsection
