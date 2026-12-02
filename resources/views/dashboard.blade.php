@extends('layouts.main')

@section('content')
    <h1>Dashboard</h1>
    <h2>Olá {{auth()->user()->name}}, {{auth()->user()->papel}}</h2>

    {{--DASHBOARD RESPONSÁVEL--}}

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
                        <p>Disponível? {{$equipement->disponivel ? 'Sim' : 'Não'}}</p>
                        <a href="/equipamentos/{{$equipement->id}}" class="button-link">Ver mais informação</a>
                    </div>
                @endforeach
            </div>
            <a href="/equipamentos/create" class="button-link">Adicionar Equipamento</a>
        @endif

    @endif

    {{--DASHBOARD ADMINISTRADOR--}}

    @if(auth()->user()->papel === 'Administrador')
        <h3>Dados Gerais</h3>
        <div class="catalog-grid">
            <div class="equipment-card">
                <p>Total de Utilizadores</p>
                <p>{{ $totalUsers }}</p>
            </div>
            <div class="equipment-card">
                <p>Total de Equipamentos</p>
                <p>{{ $totalEquipments }}</p>
            </div>
            <div class="equipment-card">
                <p>Equipamentos Disponíveis</p>
                <p>{{ $availableEquipments }}</p>
            </div>
        </div>
        <br>
        <h3>Todos os Equipamentos</h3>
        @if($equipments->isEmpty())
            <p>Não existem equipamentos registados no sistema.</p>
        @else
            <div class="catalog-grid">
                @foreach($equipments as $equipement)
                    <div class="equipment-card">
                        <p><strong>{{ $equipement->nome }}</strong> (ID: {{ $equipement->id }})</p>
                        <p>Responsável: {{ $equipement->user->name ?? 'N/D' }}</p>
                        <p>Stock: {{ $equipement->stock }}</p>
                        <p>Disponível? {{ $equipement->disponivel ? 'Sim' : 'Não' }}</p>
                        <a href="/equipamentos/{{ $equipement->id }}" class="button-link">Gerir</a>
                    </div>
                @endforeach
            </div>
        @endif
        <br>
        <h3>Gestão de Utilizadores</h3>
        <table style="width: 100%; border-collapse: collapse; margin-top: 1rem;">
            <thead>
            <tr>
                <th>ID</th>
                <th>Nome</th>
                <th>Email</th>
                <th>Papel Atual</th>
            </tr>
            </thead>
            <tbody>
            @foreach($users as $u)
                <tr>
                    <td>{{ $u->id }}</td>
                    <td>{{ $u->name }}</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->papel }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <a href="/" class="button-link">Página Inicial</a>

@endsection

