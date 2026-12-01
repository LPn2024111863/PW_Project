@extends('layouts.main')

@section('content')
    <h1>Dashboard</h1>
    <h2>Olá {{auth()->user()->name}}, {{auth()->user()->papel}}</h2>
    @if(auth()->user()->papel === "Responsável")

        <h3>Os teus equipamentos</h3>
        @if($equipments -> isEmpty())
            <p>Ainda não existem equipamentos registados.</p>
            <a href="/equipamentos/create" class="button-link">Criar Equipamento</a>
        @else
            <div class="catalog-grid">
                @foreach($equipments as $equipement)
                    <div class="equipment-card">
                        <p>ID: {{$equipement->id}}</p>
                        <p>Nome: {{$equipement->nome}}</p>
                        <p>Descrição: {{$equipement->descricaoEquipamento}}</p>
                        <a href="/equipamentos/{{$equipement->id}}" class="button-link">Ver mais informação</a>
                        <div>
                            <a class="button-link">Alterar Estado</a>
                            <a class="button-link">Eliminar</a>
                        </div>
                    </div>

                @endforeach
            </div>
            <a href="/equipamentos/create" class="button-link">Adicionar Equipamento</a>
        @endif

    @endif
    <a href="/">Página Inicial</a>

@endsection

