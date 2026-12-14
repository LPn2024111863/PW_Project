@extends('layouts.main')

@section('content')
    <div class="contact-header">
        <div>
            <h1>Página de Contactos</h1>
            <p>Orçamentos, aluguer de equipamentos e apoio técnico.</p>
        </div>
        <a href="{{ url('/') }}" class="button-link">Voltar</a>
    </div>

    @if(session('success'))
        <div class="msg" style="margin-bottom: 1.25rem;">
            {{ session('success') }}
        </div>
    @endif

    <div class="contact-grid">
        <aside class="contact-sidebar">
            <section class="contact-card contact-card--dark">
                <h2>Informações Diretas</h2>
                <ul class="contact-list">
                    <li>
                        <span class="contact-label">Telefone</span>
                        <a href="tel:+351296000000">+351 296 000 000</a>
                    </li>
                    <li>
                        <span class="contact-label">Email</span>
                        <a href="mailto:geral@equipamentos-construcao.pt">geral@equipamentos-construcao.pt</a>
                    </li>
                    <li>
                        <span class="contact-label">Localização</span>
                        <span>Ponta Delgada, São Miguel</span>
                    </li>
                </ul>
            </section>

            <section class="contact-card">
                <h2>Horário</h2>
                <div class="hours-row">
                    <span>Seg – Sex</span>
                    <strong>08:00 – 18:00</strong>
                </div>
                <div class="hours-row">
                    <span>Sábado</span>
                    <strong>08:30 – 13:00</strong>
                </div>
                <div class="hours-row">
                    <span>Domingo</span>
                    <span>Encerrado</span>
                </div>
            </section>
        </aside>

        <section class="contact-form-card">
            <h2>Enviar Mensagem (PROTÓTIPO)</h2>

            <form action="/contactos" method="POST">
                @csrf

                <div class="form-row">
                    <div class="form-group">
                        <label for="nome">Nome</label>
                        <input id="nome" name="nome" type="text" class="form-control" value="{{ old('nome') }}" required>
                        @error('nome') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}" required>
                        @error('email') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="assunto">Assunto</label>
                    <input id="assunto" name="assunto" type="text" class="form-control" value="{{ old('assunto') }}" required>
                    @error('assunto') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="mensagem">Mensagem</label>
                    <textarea id="mensagem" name="mensagem" rows="5" class="form-control" required>{{ old('mensagem') }}</textarea>
                    @error('mensagem') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn-amber">Enviar</button>
            </form>
        </section>
    </div>
@endsection
