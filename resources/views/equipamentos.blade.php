@extends('layouts.main')

@section('content')

    <h1>Catálogo de Equipamentos</h1>
    @if($equipements->isEmpty())
        <p>Não existem equipamentos.</p>
    @else
        <div class="catalog-grid">
            @foreach($equipements as $equipement)
                <div class="equipment-card">
                    <p>ID: {{$equipement->id}}</p>
                    <p>Nome: {{$equipement->nome}}</p>
                    <p>Descrição: {{$equipement->descricaoEquipamento}}</p>
                    <a href="/equipamentos/{{$equipement->id}}" class="button-link">Ver mais informação</a>
                </div>

          @endforeach
        </div>
    @endif


@endsection
