@extends('layouts.main')

@section('content')
    <div class="contact-header">
        <div>
            <h1>Reservar Equipamento</h1>
            <p>Configure a quantidade e o período pretendido para <strong>{{ $equipement->nome }}</strong>.</p>
        </div>

        <div class="equipment-actions" style="margin-top: 0;">
            <a href="/equipamentos/{{ $equipement->id }}" class="button-link">Voltar ao equipamento</a>
        </div>
    </div>

    <div class="contact-card" style="margin-bottom: 1.25rem;">
        <h2 style="margin-bottom: 0.4rem;">{{ $equipement->nome }} <span style="font-weight: 400; color: #64748b;">({{ $equipement->fabricante }})</span></h2>
        <p style="color: #475569; margin-bottom: 0.5rem;"><strong>Descrição:</strong> {{ $equipement->descricaoEquipamento }}</p>
        <p style="color: #334155; margin-bottom: 0;">
            <strong>Unidades:</strong> {{ $equipement->stock }} no total,
            <strong>{{ $equipement->stockDisponivelAgora() }}</strong> livre(s) neste momento
        </p>
    </div>

    @if($reservation)
        <div class="guest-notice" style="margin-bottom: 1.25rem;">
            Este aluguer será adicionado à tua <a href="/reservas/ativa">reserva ativa</a>
            (feita em {{ $reservation->data_reserva->format('d/m/Y H:i') }}).
        </div>
    @else
        <div class="guest-notice" style="margin-bottom: 1.25rem;">
            Será criada uma nova reserva com este aluguer.
        </div>
    @endif

    @include('confirmar_aluguer')

    <div class="contact-form-card">
        <form class="styled-form" action="/alugueres" method="POST">
            @csrf
            <input type="hidden" name="equipments_id_equipment" value="{{ $equipement->id }}">
            @error('equipments_id_equipment')
            <p class="form-error" style="margin-bottom: 0.75rem;">{{ $message }}</p>
            @enderror

            <div class="form-group">
                <label for="quantidade">Quantidade:</label>
                <input
                    type="number"
                    id="quantidade"
                    name="quantidade"
                    class="form-control"
                    value="{{ old('quantidade', 1) }}"
                    min="1"
                    max="{{ $equipement->stock }}"
                    required
                >
                @error('quantidade') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="dataInicio">Data de início:</label>
                    <input
                        type="date"
                        id="dataInicio"
                        name="dataInicio"
                        class="form-control"
                        value="{{ old('dataInicio') }}"
                        min="{{ now()->toDateString() }}"
                        required
                    >
                    @error('dataInicio') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="dataFim">Data de fim:</label>
                    <input
                        type="date"
                        id="dataFim"
                        name="dataFim"
                        class="form-control"
                        value="{{ old('dataFim') }}"
                        min="{{ now()->addDay()->toDateString() }}"
                        required
                    >
                    @error('dataFim') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="equipment-actions" style="margin-top: 0.5rem;">
                <button type="submit" class="btn-amber">Confirmar Reserva</button>
                <a href="/equipamentos/{{ $equipement->id }}" class="button-link">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
