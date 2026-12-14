@extends('layouts.main')

@section('content')

    <h1>Catálogo de Equipamentos</h1>

    <form method="GET" action="/equipamentos" class="styled-form" style="margin-bottom: 1.5rem;">
        <div class="form-row">
            <div class="form-group">
                <label for="nome">Pesquisar por nome</label>
                <input
                    type="text"
                    id="nome"
                    name="nome"
                    class="form-control"
                    value="{{ request('nome') }}"
                    placeholder="Ex.: Betoneira, Escavadora..."
                >
            </div>

            <div class="form-group">
                <label for="fabricante">Fabricante</label>
                <select id="fabricante" name="fabricante" class="form-control">
                    <option value="">Todos os fabricantes</option>
                    @foreach($fabricantes ?? [] as $fabricante)
                        <option value="{{ $fabricante }}" {{ request('fabricante') == $fabricante ? 'selected' : '' }}>
                            {{ $fabricante }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="disponibilidade">Disponibilidade</label>
                <select id="disponibilidade" name="disponibilidade" class="form-control">
                    <option value="">Todos</option>
                    <option value="disponiveis" {{ request('disponibilidade') === 'disponiveis' ? 'selected' : '' }}>
                        Disponíveis (com stock)
                    </option>
                    <option value="indisponiveis" {{ request('disponibilidade') === 'indisponiveis' ? 'selected' : '' }}>
                        Indisponíveis / Sem stock
                    </option>
                </select>
            </div>

            <div class="form-group" style="display: flex; align-items: flex-end; gap: 0.5rem;">
                <button type="submit" class="btn-amber">Filtrar</button>
                <a href="/equipamentos" class="button-link">Limpar</a>
            </div>
        </div>
    </form>

    @if($equipements->isEmpty())
        <p>Não existem equipamentos com esses critérios.</p>
    @else
        <div class="catalog-grid">
            @foreach($equipements as $equipement)
                <div class="equipment-card">
                    @if($equipement->imagem)
                        <img src="{{ Storage::url($equipement->imagem) }}" alt="{{ $equipement->nome }}" class="equipment-img">
                    @else
                        <img src="{{ asset('images/placeholder-equipamento.jpeg') }}" alt="{{ $equipement->nome }}" class="equipment-img">
                    @endif
                    <p>ID: {{ $equipement->id }}</p>
                    <p>Nome: {{ $equipement->nome }}</p>
                    <p>Descrição: {{ $equipement->descricaoEquipamento }}</p>
                    <a href="/equipamentos/{{ $equipement->id }}" class="button-link">Ver mais informação</a>
                </div>
            @endforeach
        </div>
    @endif

@endsection
