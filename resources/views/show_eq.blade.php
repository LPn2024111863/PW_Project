@extends('layouts.main')

@section('content')

    <h1>Equipamento</h1>
    <p>ID: {{$equipement->id}}</p>
    <p>Nome: {{$equipement->nome}}</p>
    <p>Descrição: {{$equipement->descricaoEquipamento}}</p>
    <p>Disponível: {{ $equipement->disponivel ? 'Sim' : 'Não' }}</p>
    <p>Unidades: {{ $equipement->stock }} no total, {{ $equipement->stockDisponivelAgora() }} livre(s) neste momento</p>
    @auth
        @if(auth()->user()->papel === 'Cliente')
            @if($equipement->disponivel && $equipement->stock > 0)
                <a href="/equipamentos/{{$equipement->id}}/reservar" class="button-link">Reservar</a>
            @endif
        @endif
        @if(auth()->user()->papel === 'Responsável' && $equipement->users_id_user === auth()->id())
            <a href="/equipamentos/{{$equipement->id}}/edit" class="button-link">Editar</a>
        @endif
        @if(auth()->user()->papel === 'Administrador' ||
            auth()->user()->papel === 'Responsável' && $equipement->users_id_user === auth()->id())
            <form action="/equipamentos/{{$equipement->id}}/estado" method="POST">
                @csrf
                @method('PATCH')
                <button type="submit">
                    {{$equipement->disponivel ? 'Marcar como Indisponivel' : 'Marcar como Disponivel'}}
                </button>
            </form>
            <form action="/equipamentos/{{$equipement->id}}/delete" method="POST">
                @csrf
                @method('DELETE')
                <button type="submit">Eliminar</button>
            </form>
        @endif
    @endauth


    <a href="/equipamentos">Voltar</a>

@endsection
