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
                        @if($equipement->imagem)
                            <img src="{{ Storage::url($equipement->imagem) }}" alt="{{ $equipement->nome }}" class="equipment-img">
                        @else
                            <img src="{{ asset('images/placeholder-equipamento.jpeg') }}" alt="{{ $equipement->nome }}" class="equipment-img">
                        @endif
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

        <br>
        <h3>Alugueres dos teus equipamentos</h3>
        @if($rentals->isEmpty())
            <p>Ainda não existem alugueres dos teus equipamentos.</p>
        @else
            <div class="catalog-grid">
                @foreach($rentals as $rental)
                    <div class="equipment-card">
                        <p><strong>{{ $rental->equipment->nome }}</strong> (Aluguer nº {{ $rental->id }})</p>
                        <p>Cliente: {{ $rental->reservation->user->name ?? 'N/D' }}</p>
                        <p>Quantidade: {{ $rental->quantidade }}</p>
                        <p>De {{ $rental->dataInicio->format('d/m/Y') }} a {{ $rental->dataFim->format('d/m/Y') }}</p>
                        <p>Estado atual: <strong>{{ $rental->estado() }}</strong></p>

                        {{-- Ação seguinte, conforme o estado do aluguer --}}
                        @if($rental->estado() === 'Pendente')
                            <form action="/alugueres/{{ $rental->id }}/estado" method="POST">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="estado" value="Ativo">
                                <button type="submit">Ativar (equipamento levantado)</button>
                            </form>
                            <form action="/alugueres/{{ $rental->id }}" method="POST"
                                  onsubmit="return confirm('Recusar este aluguer? O stock volta ao equipamento.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Recusar aluguer</button>
                            </form>
                        @elseif($rental->estado() === 'Aguarda Confirmação')
                            <p>Devolvido pelo cliente em {{ $rental->equipmentReturn->data_devolucao->format('d/m/Y H:i') }}</p>
                            <form action="/devolucoes/{{ $rental->equipmentReturn->id }}/confirmar" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit">Marcar como devolvido</button>
                            </form>
                            <form action="/devolucoes/{{ $rental->equipmentReturn->id }}/rejeitar" method="POST"
                                  onsubmit="return confirm('Rejeitar esta devolução? O equipamento continua com o cliente.');">
                                @csrf
                                @method('PATCH')
                                <button type="submit">Rejeitar devolução</button>
                            </form>
                        @elseif($rental->estado() === 'Atrasado')
                            <p style="color:red"><strong>Devolução atrasada! O cliente devia ter devolvido até {{ $rental->dataFim->format('d/m/Y') }}.</strong></p>
                            <p>Contacto: {{ $rental->reservation->user->email ?? 'N/D' }}</p>
                        @elseif($rental->estado() === 'Ativo')
                            <p>A aguardar devolução do cliente.</p>
                        @elseif($rental->estado() === 'Devolvido')
                            <p>Devolvido em {{ $rental->equipmentReturn->data_devolucao->format('d/m/Y') }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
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

    {{--DASHBOARD CLIENTE--}}

    @if(auth()->user()->papel === "Cliente")
        <h3>Reserva ativa</h3>
        @if($activeReservation)
            <div class="equipment-card">
                <p>Reserva nº {{ $activeReservation->id }}</p>
                <p>Data: {{ $activeReservation->data_reserva->format('d/m/Y H:i') }}</p>
                <p>Nº de alugueres: {{ $activeReservation->rentals->count() }}</p>
                <a href="/reservas/ativa" class="button-link">Gerir reserva</a>
            </div>
        @else
            <p>Não tens nenhuma reserva ativa.</p>
            <a href="/equipamentos" class="button-link">Ver equipamentos</a>
        @endif

        <br>
        <h3>Equipamentos por devolver</h3>
        @if($porDevolver->isEmpty())
            <p>Não tens equipamentos por devolver.</p>
        @else
            <div class="catalog-grid">
                @foreach($porDevolver as $return)
                    <div class="equipment-card">
                        <p><strong>{{ $return->rental->equipment->nome ?? 'Equipamento removido' }}</strong></p>
                        <p>Quantidade: {{ $return->rental->quantidade }}</p>
                        @if($return->estado === 'Atrasado')
                            <p style="color:red"><strong>Devolução atrasada! Devias ter devolvido até {{ $return->rental->dataFim->format('d/m/Y') }}.</strong></p>
                        @else
                            <p>Devolver até: {{ $return->rental->dataFim->format('d/m/Y') }}</p>
                        @endif
                        <form action="/devolucoes/{{ $return->id }}/devolver" method="POST"
                              onsubmit="return confirm('Devolver este equipamento?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit">Devolver equipamento</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif

        @if($porConfirmar->isNotEmpty())
            <br>
            <h3>Devoluções a aguardar confirmação</h3>
            <div class="catalog-grid">
                @foreach($porConfirmar as $return)
                    <div class="equipment-card">
                        <p><strong>{{ $return->rental->equipment->nome ?? 'Equipamento removido' }}</strong></p>
                        <p>Quantidade: {{ $return->rental->quantidade }}</p>
                        <p>Devolvido em: {{ $return->data_devolucao->format('d/m/Y H:i') }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        <br>
        <h3>Devoluções anteriores</h3>
        @if($devolvidas->isEmpty())
            <p>Ainda não tens devoluções concluídas.</p>
        @else
            <div class="catalog-grid">
                @foreach($devolvidas as $return)
                    <div class="equipment-card">
                        <p><strong>{{ $return->rental->equipment->nome ?? 'Equipamento removido' }}</strong></p>
                        <p>Quantidade: {{ $return->rental->quantidade }}</p>
                        <p>Fim previsto: {{ $return->rental->dataFim->format('d/m/Y') }}</p>
                        <p>Devolvido em: {{ $return->data_devolucao->format('d/m/Y') }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        <br>
        <h3>Reservas anteriores</h3>
        @if($previousReservations->isEmpty())
            <p>Ainda não tens reservas anteriores.</p>
        @else
            <div class="catalog-grid">
                @foreach($previousReservations as $reservation)
                    <div class="equipment-card">
                        <p><strong>Reserva nº {{ $reservation->id }}</strong></p>
                        <p>Data: {{ $reservation->data_reserva->format('d/m/Y') }}</p>
                        <p>Equipamentos: {{ $reservation->rentals->map(fn ($r) => $r->equipment->nome ?? '?')->join(', ') }}</p>
                        <p>Estado: {{ $reservation->concluded ? 'Concluída' : 'Em curso' }}</p>
                        <a href="/reservas/{{ $reservation->id }}" class="button-link">Ver mais informação</a>
                    </div>
                @endforeach
            </div>
        @endif
        <br>

    @endif
    <a href="/" class="button-link">Página Inicial</a>

@endsection

