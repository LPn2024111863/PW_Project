@extends('layouts.main')

@section('content')
    <div class="contact-header">
        <div>
            <h1>A Minha Reserva</h1>
            @if($reservation)
                <p>Reserva nº <strong>{{ $reservation->id }}</strong> · Feita em {{ $reservation->data_reserva->format('d/m/Y H:i') }}</p>
            @else
                <p>Consulte e gira os equipamentos da sua reserva ativa.</p>
            @endif
        </div>

        <div class="equipment-actions" style="margin-top: 0;">
            <a href="/equipamentos" class="button-link">Ver equipamentos</a>
            <a href="/dashboard" class="button-link">Voltar ao Dashboard</a>
        </div>
    </div>

    @if(session('msg'))
        <div class="msg" style="margin-bottom: 1.5rem;">
            {{ session('msg') }}
        </div>
    @endif

    @if(! $reservation)
        <div class="contact-form-card">
            <p style="color: #475569; margin-bottom: 1rem;">Não tens nenhuma reserva ativa.</p>
            <a href="/equipamentos" class="btn-amber">Explorar equipamentos</a>
        </div>
    @else
        <section style="margin-bottom: 2.5rem;">
            <h2 class="home-section-title">Alugueres</h2>

            <div class="catalog-grid">
                @foreach($reservation->rentals as $rental)
                    @php
                        $estadoDevolucao = $rental->equipmentReturn->estado ?? 'Pendente';
                    @endphp
                    <div class="equipment-card">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem;">
                                <span style="font-size: 0.8rem; color: #64748b;">Aluguer #{{ $rental->id }}</span>
                                @if($rental->estado() === 'Atrasado')
                                    <span class="badge-unavailable">Atrasado</span>
                                @elseif($estadoDevolucao === 'Devolvido')
                                    <span class="badge-available">Devolvido</span>
                                @else
                                    <span class="feature-tag" style="margin-bottom: 0;">{{ $estadoDevolucao }}</span>
                                @endif
                            </div>

                            <h2>{{ $rental->equipment->nome ?? 'Equipamento removido' }}</h2>
                            <p style="margin-bottom: 0.35rem;"><strong>Quantidade:</strong> {{ $rental->quantidade }}</p>
                            <p style="margin-bottom: 0.35rem;"><strong>Início:</strong> {{ $rental->dataInicio->format('d/m/Y') }}</p>
                            <p style="margin-bottom: 0.35rem;"><strong>Fim:</strong> {{ $rental->dataFim->format('d/m/Y') }}</p>
                            <p style="margin-bottom: 0.75rem;"><strong>Estado:</strong> {{ $estadoDevolucao }}</p>

                            @if($rental->estado() === 'Atrasado')
                                <div class="guest-notice" style="background-color: #fef2f2; border-color: #fecaca; border-left-color: #dc2626; color: #991b1b;">
                                    <strong>Devolução atrasada!</strong>
                                </div>
                            @endif
                        </div>

                        <div class="equipment-actions" style="margin-top: 0.5rem;">
                            @if($rental->equipmentReturn?->podeSerDevolvido())
                                <form action="/devolucoes/{{ $rental->equipmentReturn->id }}/devolver" method="POST"
                                      onsubmit="return confirm('Devolver este equipamento?');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-amber">Devolver equipamento</button>
                                </form>
                            @endif

                            @if($rental->isCancelable())
                                <form action="/alugueres/{{ $rental->id }}" method="POST"
                                      onsubmit="return confirm('Cancelar este aluguer?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger">Cancelar aluguer</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section>
            <h2 class="home-section-title">Cancelar todas as reservas</h2>
            <div class="contact-form-card">
                <p style="color: #475569; margin-bottom: 1rem;">
                    Esta ação cancela a reserva completa e todos os respetivos alugueres canceláveis.
                </p>
                <form action="/reservas/{{ $reservation->id }}" method="POST"
                      onsubmit="return confirm('Cancelar toda a reserva e todos os seus alugueres?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger">Cancelar reserva completa</button>
                </form>
            </div>
        </section>
    @endif
@endsection
