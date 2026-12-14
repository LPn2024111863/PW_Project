@extends('layouts.main')

@section('content')
    <div class="equipment-detail-header">
        <a href="/equipamentos" class="button-link">Voltar ao Catálogo</a>
        <h1>{{ $equipement->nome }}</h1>
    </div>

    <div class="equipment-detail-card">
        <div class="equipment-detail-media">
            @if($equipement->imagem)
                <img src="{{ Storage::url($equipement->imagem) }}" alt="{{ $equipement->nome }}" class="equipment-img">
            @else
                <img src="{{ asset('images/placeholder-equipamento.jpeg') }}" alt="{{ $equipement->nome }}" class="equipment-img">
            @endif
        </div>

        <div class="equipment-detail-info">
            @if(!empty($equipement->fabricante))
                <p><strong>Fabricante:</strong> {{ $equipement->fabricante }}</p>
            @endif

            <p><strong>Descrição:</strong> {{ $equipement->descricaoEquipamento }}</p>

            <p>
                <strong>Estado:</strong>
                {{ $equipement->disponivel ? 'Disponível' : 'Indisponível' }}
            </p>

            <p>
                <strong>Unidades:</strong>
                {{ $equipement->stock }} no total,
                <strong>{{ $equipement->stockDisponivelAgora() }}</strong> livre(s) neste momento
            </p>

            @guest
                <div class="guest-notice">
                    <span>Pretende reservar um equipamento ou consultar o seu histórico?</span>
                    <a href="{{ url('/auth/login') }}">Iniciar sessão</a> ou
                    <a href="{{ url('/Contactos') }}">pedir informações</a>.
                </div>
            @endguest

            @auth
                <div class="equipment-actions">
                    @if(auth()->user()->papel === 'Cliente')
                        @if($equipement->disponivel && $equipement->stockDisponivelAgora() > 0)
                            <a href="/equipamentos/{{ $equipement->id }}/reservar" class="btn-amber">Reservar</a>
                        @else
                            <span>Equipamento temporariamente indisponível.</span>
                        @endif
                    @endif

                    @if(auth()->user()->papel === 'Responsável' && $equipement->users_id_user === auth()->id())
                        <a href="/equipamentos/{{ $equipement->id }}/edit" class="button-link">Editar</a>
                    @endif

                    @if(auth()->user()->papel === 'Administrador' ||
                        (auth()->user()->papel === 'Responsável' && $equipement->users_id_user === auth()->id()))
                        <form action="/equipamentos/{{ $equipement->id }}/estado" method="POST" style="display:inline;">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="button-link">
                                {{ $equipement->disponivel ? 'Marcar como Indisponível' : 'Marcar como Disponível' }}
                            </button>
                        </form>

                        <form
                            action="/equipamentos/{{ $equipement->id }}/delete"
                            method="POST"
                            style="display:inline;"
                            onsubmit="return confirm('Tem a certeza de que pretende eliminar este equipamento?');"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger">Eliminar</button>
                        </form>
                    @endif
                </div>
            @endauth
        </div>
    </div>
@endsection
