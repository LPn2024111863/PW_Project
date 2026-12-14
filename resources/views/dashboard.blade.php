@extends('layouts.main')

@section('content')
    <div class="contact-header">
        <div>
            <h1>Dashboard</h1>
            <p>Olá, <strong>{{ auth()->user()->name }}</strong> · Perfil: <span class="feature-tag" style="margin-bottom: 0;">{{ auth()->user()->papel }}</span></p>
        </div>

        <div class="equipment-actions" style="margin-top: 0;">
            @if(auth()->user()->papel === 'Responsável')
                <a href="/equipamentos/create" class="btn-amber">+ Adicionar Equipamento</a>
            @elseif(auth()->user()->papel === 'Cliente')
                <a href="/equipamentos" class="btn-amber">Explorar Equipamentos</a>
            @endif
            <a href="/" class="button-link">Página Inicial</a>
        </div>
    </div>

    @if(session('msg'))
        <div class="msg" style="margin-bottom: 1.5rem;">
            {{ session('msg') }}
        </div>
    @endif

    {{-- ================= DASHBOARD RESPONSÁVEL ================= --}}
    @if(auth()->user()->papel === "Responsável")
        <section style="margin-bottom: 2.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h2 class="home-section-title" style="margin-bottom: 0;">Os teus equipamentos</h2>
            </div>

            @if($equipments->isEmpty())
                <div class="contact-form-card">
                    <p style="margin-bottom: 1rem; color: #475569;">Ainda não existem equipamentos registados na tua conta.</p>
                    <a href="/equipamentos/create" class="btn-amber">Criar Primeiro Equipamento</a>
                </div>
            @else
                <div class="catalog-grid">
                    @foreach($equipments as $equipement)
                        <div class="equipment-card">
                            <div>
                                @if($equipement->imagem)
                                    <img src="{{ Storage::url($equipement->imagem) }}" alt="{{ $equipement->nome }}" class="equipment-img">
                                @else
                                    <img src="{{ asset('images/placeholder-equipamento.jpeg') }}" alt="{{ $equipement->nome }}" class="equipment-img">
                                @endif

                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                    @if($equipement->disponivel)
                                        <span class="badge-available">Disponível</span>
                                    @else
                                        <span class="badge-unavailable">Indisponível</span>
                                    @endif
                                </div>

                                <h2>{{ $equipement->nome }}</h2>
                                <p>{{ \Illuminate\Support\Str::limit($equipement->descricaoEquipamento, 90) }}</p>
                            </div>

                            <div class="equipment-actions" style="margin-top: 0;">
                                <a href="/equipamentos/{{ $equipement->id }}" class="button-link">Gerir / Detalhes</a>
                                <a href="/equipamentos/{{ $equipement->id }}/edit" class="button-link">Editar</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section>
            <h2 class="home-section-title">Alugueres dos teus equipamentos</h2>

            @if($rentals->isEmpty())
                <div class="contact-form-card">
                    <p style="color: #475569;">Ainda não existem alugueres dos teus equipamentos.</p>
                </div>
            @else
                <div class="catalog-grid">
                    @foreach($rentals as $rental)
                        <div class="equipment-card">
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.6rem;">
                                    <span style="font-size: 0.8rem; color: #64748b;">Aluguer nº {{ $rental->id }}</span>
                                    @if($rental->estado() === 'Atrasado')
                                        <span class="badge-unavailable">{{ $rental->estado() }}</span>
                                    @else
                                        <span class="badge-available">{{ $rental->estado() }}</span>
                                    @endif
                                </div>

                                <h2>{{ $rental->equipment->nome }}</h2>
                                <p style="margin-bottom: 0.35rem;"><strong>Cliente:</strong> {{ $rental->reservation->user->name ?? 'N/D' }}</p>
                                <p style="margin-bottom: 0.35rem;"><strong>Quantidade:</strong> {{ $rental->quantidade }}</p>
                                <p style="margin-bottom: 0.75rem;"><strong>Período:</strong> {{ $rental->dataInicio->format('d/m/Y') }} a {{ $rental->dataFim->format('d/m/Y') }}</p>

                                @if($rental->estado() === 'Aguarda Confirmação')
                                    <p style="font-size: 0.85rem; color: #334155;">Devolvido pelo cliente em {{ $rental->equipmentReturn->data_devolucao->format('d/m/Y H:i') }}</p>
                                @elseif($rental->estado() === 'Atrasado')
                                    <div class="guest-notice" style="background-color: #fef2f2; border-color: #fecaca; border-left-color: #dc2626; color: #991b1b;">
                                        <strong>Devolução atrasada!</strong> Prevista até {{ $rental->dataFim->format('d/m/Y') }}.<br>
                                        Contacto: {{ $rental->reservation->user->email ?? 'N/D' }}
                                    </div>
                                @elseif($rental->estado() === 'Ativo')
                                    <p style="font-size: 0.85rem; color: #475569;">A aguardar devolução do cliente.</p>
                                @elseif($rental->estado() === 'Devolvido')
                                    <p style="font-size: 0.85rem; color: #166534;">Devolvido em {{ $rental->equipmentReturn->data_devolucao->format('d/m/Y') }}</p>
                                @endif
                            </div>

                            @if($rental->estado() === 'Pendente')
                                <div class="equipment-actions" style="margin-top: 0.75rem;">
                                    <form action="/alugueres/{{ $rental->id }}/estado" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="estado" value="Ativo">
                                        <button type="submit" class="btn-amber">Ativar (Levantado)</button>
                                    </form>
                                    <form action="/alugueres/{{ $rental->id }}" method="POST"
                                          onsubmit="return confirm('Recusar este aluguer? O período fica livre para outras reservas.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger">Recusar</button>
                                    </form>
                                </div>
                            @elseif($rental->estado() === 'Aguarda Confirmação')
                                <div class="equipment-actions" style="margin-top: 0.75rem;">
                                    <form action="/devolucoes/{{ $rental->equipmentReturn->id }}/confirmar" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-amber">Confirmar Devolução</button>
                                    </form>
                                    <form action="/devolucoes/{{ $rental->equipmentReturn->id }}/rejeitar" method="POST"
                                          onsubmit="return confirm('Rejeitar esta devolução? O equipamento continua com o cliente.');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-danger">Rejeitar</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    {{-- ================= DASHBOARD ADMINISTRADOR ================= --}}
    @if(auth()->user()->papel === 'Administrador')
        <section style="margin-bottom: 2.5rem;">
            <h2 class="home-section-title">Dados Gerais</h2>
            <div class="catalog-grid">
                <div class="contact-card contact-card--dark">
                    <span class="contact-label">Utilizadores</span>
                    <strong style="font-size: 2rem; display: block; margin-top: 0.25rem;">{{ $totalUsers }}</strong>
                </div>
                <div class="contact-card contact-card--dark">
                    <span class="contact-label">Total de Equipamentos</span>
                    <strong style="font-size: 2rem; display: block; margin-top: 0.25rem;">{{ $totalEquipments }}</strong>
                </div>
                <div class="contact-card contact-card--dark">
                    <span class="contact-label">Equipamentos Disponíveis</span>
                    <strong style="font-size: 2rem; display: block; margin-top: 0.25rem;">{{ $availableEquipments }}</strong>
                </div>
            </div>
        </section>

        <section style="margin-bottom: 2.5rem;">
            <h2 class="home-section-title">Todos os Equipamentos</h2>

            <div class="contact-form-card" style="margin-bottom: 1.25rem;">
                <form method="GET" action="{{ url('/dashboard') }}" class="form-row" style="align-items: end; margin-bottom: 0;">
                    <input type="hidden" name="user_pesquisa" value="{{ request('user_pesquisa') }}">
                    <input type="hidden" name="user_papel" value="{{ request('user_papel') }}">
                    @if(request('users_page'))
                        <input type="hidden" name="users_page" value="{{ request('users_page') }}">
                    @endif

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="equip_nome">Pesquisar equipamento</label>
                        <input
                            type="text"
                            id="equip_nome"
                            name="equip_nome"
                            class="form-control"
                            value="{{ request('equip_nome') }}"
                            placeholder="Ex.: Betoneira, Gerador, Martelo..."
                        >
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="equip_estado">Estado</label>
                        <select id="equip_estado" name="equip_estado" class="form-control">
                            <option value="">Todos</option>
                            <option value="disponivel" {{ request('equip_estado') === 'disponivel' ? 'selected' : '' }}>Disponíveis</option>
                            <option value="indisponivel" {{ request('equip_estado') === 'indisponivel' ? 'selected' : '' }}>Indisponíveis</option>
                        </select>
                    </div>

                    <div class="equipment-actions" style="margin-top: 0; grid-column: 1 / -1;">
                        <button type="submit" class="btn-amber">Filtrar Equipamentos</button>
                        <a href="{{ url('/dashboard') }}" class="button-link">Limpar</a>
                    </div>
                </form>
            </div>

            @if($equipments->isEmpty())
                <div class="contact-form-card">
                    <p style="color: #475569;">Não foram encontrados equipamentos com os critérios selecionados.</p>
                </div>
            @else
                <div class="catalog-grid">
                    @foreach($equipments as $equipement)
                        <div class="equipment-card">
                            <div>
                                @if($equipement->imagem)
                                    <img src="{{ Storage::url($equipement->imagem) }}" alt="{{ $equipement->nome }}" class="equipment-img">
                                @else
                                    <img src="{{ asset('images/placeholder-equipamento.jpeg') }}" alt="{{ $equipement->nome }}" class="equipment-img">
                                @endif

                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                    @if($equipement->disponivel)
                                        <span class="badge-available">Disponível</span>
                                    @else
                                        <span class="badge-unavailable">Indisponível</span>
                                    @endif
                                </div>

                                <h2>{{ $equipement->nome }}</h2>
                                <p style="margin-bottom: 0.35rem;"><strong>Responsável:</strong> {{ $equipement->user->name ?? 'N/D' }}</p>
                                <p><strong>Stock:</strong> {{ $equipement->stockDisponivelAgora() }} livre(s) de {{ $equipement->stock }}</p>
                            </div>

                            <a href="/equipamentos/{{ $equipement->id }}" class="button-link" style="text-align: center;">Gerir</a>
                        </div>
                    @endforeach
                </div>

                <div style="margin-top: 1.25rem;">
                    {{ $equipments->links() }}
                </div>
            @endif
        </section>

        <section>
            <h2 class="home-section-title">Gestão de Utilizadores</h2>

            <div class="contact-form-card" style="margin-bottom: 1.25rem;">
                <form method="GET" action="{{ url('/dashboard') }}" class="form-row" style="align-items: end; margin-bottom: 0;">
                    <input type="hidden" name="equip_nome" value="{{ request('equip_nome') }}">
                    <input type="hidden" name="equip_estado" value="{{ request('equip_estado') }}">
                    @if(request('equip_page'))
                        <input type="hidden" name="equip_page" value="{{ request('equip_page') }}">
                    @endif

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="user_pesquisa">Pesquisar utilizador (nome ou email)</label>
                        <input
                            type="text"
                            id="user_pesquisa"
                            name="user_pesquisa"
                            class="form-control"
                            value="{{ request('user_pesquisa') }}"
                            placeholder="Ex.: João, @equiprent.pt..."
                        >
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="user_papel">Papel</label>
                        <select id="user_papel" name="user_papel" class="form-control">
                            <option value="">Todos os papéis</option>
                            <option value="Administrador" {{ request('user_papel') === 'Administrador' ? 'selected' : '' }}>Administrador</option>
                            <option value="Responsável" {{ request('user_papel') === 'Responsável' ? 'selected' : '' }}>Responsável</option>
                            <option value="Cliente" {{ request('user_papel') === 'Cliente' ? 'selected' : '' }}>Cliente</option>
                        </select>
                    </div>

                    <div class="equipment-actions" style="margin-top: 0; grid-column: 1 / -1;">
                        <button type="submit" class="btn-amber">Pesquisar Utilizadores</button>
                        <a href="{{ url('/dashboard') }}" class="button-link">Limpar</a>
                    </div>
                </form>
            </div>

            @if($users->isEmpty())
                <div class="contact-form-card">
                    <p style="color: #475569;">Não foram encontrados utilizadores com os critérios selecionados.</p>
                </div>
            @else
                <div class="contact-form-card" style="overflow-x: auto; padding: 0;">
                    <table class="dashboard-table">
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
                                <td>#{{ $u->id }}</td>
                                <td><strong>{{ $u->name }}</strong></td>
                                <td>{{ $u->email }}</td>
                                <td><span class="feature-tag" style="margin-bottom: 0;">{{ $u->papel }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div style="margin-top: 1.25rem;">
                    {{ $users->links() }}
                </div>
            @endif
        </section>
    @endif

    {{-- ================= DASHBOARD CLIENTE ================= --}}
    @if(auth()->user()->papel === "Cliente")
        <section style="margin-bottom: 2.5rem;">
            <h2 class="home-section-title">Reserva ativa</h2>
            @if($activeReservation)
                <div class="contact-card contact-card--dark" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
                    <div>
                        <span class="contact-label">Reserva nº {{ $activeReservation->id }}</span>
                        <h3 style="margin: 0.25rem 0;">{{ $activeReservation->rentals->count() }} equipamento(s) na reserva</h3>
                        <p style="font-size: 0.9rem; color: #cbd5e1;">Criada em {{ $activeReservation->data_reserva->format('d/m/Y H:i') }}</p>
                    </div>
                    <a href="/reservas/ativa" class="btn-amber">Gerir Reserva</a>
                </div>
            @else
                <div class="contact-form-card">
                    <p style="margin-bottom: 1rem; color: #475569;">Não tens nenhuma reserva ativa de momento.</p>
                    <a href="/equipamentos" class="btn-amber">Ver Equipamentos</a>
                </div>
            @endif
        </section>

        <section style="margin-bottom: 2.5rem;">
            <h2 class="home-section-title">Equipamentos por devolver</h2>
            @if($porDevolver->isEmpty())
                <div class="contact-form-card">
                    <p style="color: #475569;">Não tens equipamentos por devolver.</p>
                </div>
            @else
                <div class="catalog-grid">
                    @foreach($porDevolver as $return)
                        <div class="equipment-card">
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                    <span style="font-size: 0.85rem; color: #64748b;">Qtd: {{ $return->rental->quantidade }}</span>
                                    @if($return->estado === 'Atrasado')
                                        <span class="badge-unavailable">Atrasado</span>
                                    @else
                                        <span class="badge-available">Em curso</span>
                                    @endif
                                </div>

                                <h2>{{ $return->rental->equipment->nome ?? 'Equipamento removido' }}</h2>

                                @if($return->estado === 'Atrasado')
                                    <div class="guest-notice" style="background-color: #fef2f2; border-color: #fecaca; border-left-color: #dc2626; color: #991b1b;">
                                        <strong>Devolução atrasada!</strong> Devias ter devolvido até {{ $return->rental->dataFim->format('d/m/Y') }}.
                                    </div>
                                @else
                                    <p>Devolver até: <strong>{{ $return->rental->dataFim->format('d/m/Y') }}</strong></p>
                                @endif
                            </div>

                            <form action="/devolucoes/{{ $return->id }}/devolver" method="POST"
                                  onsubmit="return confirm('Devolver este equipamento?');">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn-amber" style="width: 100%;">Devolver equipamento</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        @if($porConfirmar->isNotEmpty())
            <section style="margin-bottom: 2.5rem;">
                <h2 class="home-section-title">Devoluções a aguardar confirmação</h2>
                <div class="catalog-grid">
                    @foreach($porConfirmar as $return)
                        <div class="equipment-card">
                            <div>
                                <span class="feature-tag">A aguardar validação</span>
                                <h2>{{ $return->rental->equipment->nome ?? 'Equipamento removido' }}</h2>
                                <p style="margin-bottom: 0.35rem;"><strong>Quantidade:</strong> {{ $return->rental->quantidade }}</p>
                                <p><strong>Devolvido em:</strong> {{ $return->data_devolucao->format('d/m/Y H:i') }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section style="margin-bottom: 2.5rem;">
            <h2 class="home-section-title">Devoluções anteriores</h2>
            @if($devolvidas->isEmpty())
                <div class="contact-form-card">
                    <p style="color: #475569;">Ainda não tens devoluções concluídas.</p>
                </div>
            @else
                <div class="catalog-grid">
                    @foreach($devolvidas as $return)
                        <div class="equipment-card">
                            <div>
                                <span class="badge-available" style="margin-bottom: 0.5rem;">Concluída</span>
                                <h2>{{ $return->rental->equipment->nome ?? 'Equipamento removido' }}</h2>
                                <p style="margin-bottom: 0.35rem;"><strong>Quantidade:</strong> {{ $return->rental->quantidade }}</p>
                                <p style="margin-bottom: 0.35rem;"><strong>Fim previsto:</strong> {{ $return->rental->dataFim->format('d/m/Y') }}</p>
                                <p><strong>Devolvido em:</strong> {{ $return->data_devolucao->format('d/m/Y') }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section>
            <h2 class="home-section-title">Reservas anteriores</h2>
            @if($previousReservations->isEmpty())
                <div class="contact-form-card">
                    <p style="color: #475569;">Ainda não tens reservas anteriores.</p>
                </div>
            @else
                <div class="catalog-grid">
                    @foreach($previousReservations as $reservation)
                        <div class="equipment-card">
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                    <span style="font-size: 0.85rem; color: #64748b;">Reserva nº {{ $reservation->id }}</span>
                                    <span class="feature-tag" style="margin-bottom: 0;">{{ $reservation->concluded ? 'Concluída' : 'Em curso' }}</span>
                                </div>
                                <p style="margin-bottom: 0.35rem;"><strong>Data:</strong> {{ $reservation->data_reserva->format('d/m/Y') }}</p>
                                <p><strong>Equipamentos:</strong> {{ $reservation->rentals->map(fn ($r) => $r->equipment->nome ?? '?')->join(', ') }}</p>
                            </div>
                            <a href="/reservas/{{ $reservation->id }}" class="button-link" style="text-align: center;">Ver mais informação</a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
@endsection
