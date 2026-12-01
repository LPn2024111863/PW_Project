@extends('layouts.main')

@section('content')

    <h1>Equipamento</h1>
    <p>ID: {{$equipement->id}}</p>
    <p>Nome: {{$equipement->nome}}</p>
    <p>Descrição: {{$equipement->descricaoEquipamento}}</p>
    @auth
        @if(auth()->user()->papel === 'Cliente')
            <a class="button-link">Reservar</a>
        @endif
        @if(auth()->user()->papel === 'Responsável' && $equipement->users_id_user === auth()->id())
            <a class="button-link">Editar</a>
        @endif
        @if(auth()->user()->papel === 'Administrador' ||
            auth()->user()->papel === 'Responsável' && $equipement->users_id_user === auth()->id())
            <a class="button-link">Alterar Estado</a>
            <a class="button-link">Eliminar</a>
        @endif
    @endauth


    <a href="/equipamentos">Voltar</a>

@endsection
