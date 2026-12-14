@extends('layouts.main')

@section('content')
    <section class="hero-banner">
        <div class="hero-badge">Aluguer de Equipamentos</div>
        <h1>Equipamentos de construção prontos para a sua obra.</h1>
        <p>
            Consulte o catálogo disponível, faça pedidos de reserva e entre em contacto connosco para orçamentos ou apoio técnico.
        </p>

        <div class="hero-actions">
            <a href="{{ url('/equipamentos') }}" class="btn-hero-primary">Ver Equipamentos</a>
            <a href="{{ url('/Contactos') }}" class="btn-hero-ghost">Contactos</a>
        </div>

        <div class="hero-stats">
            <div class="hero-stat">
                <strong>Catálogo</strong>
                <span>Equipamentos disponíveis para consulta</span>
            </div>
            <div class="hero-stat">
                <strong>Reservas</strong>
                <span>Gestão de pedidos e alugueres</span>
            </div>
            <div class="hero-stat">
                <strong>Apoio</strong>
                <span>Contacto direto para orçamentos</span>
            </div>
        </div>
    </section>

    <h2 class="home-section-title">Acesso rápido</h2>
    <div class="catalog-grid">
        <article class="equipment-card">
            <div>
                <span class="feature-tag">Catálogo</span>
                <h2>Equipamentos</h2>
                <p>Veja a lista de equipamentos, detalhes e disponibilidade atual.</p>
            </div>
            <a href="{{ url('/equipamentos') }}" class="button-link">Abrir Catálogo</a>
        </article>

        <article class="equipment-card">
            <div>
                <span class="feature-tag">Conta</span>
                @auth
                    <h2>Dashboard e Reservas</h2>
                    <p>Aceda ao seu painel para gerir reservas e alugueres ativos.</p>
                @else
                    <h2>Login e Reservas</h2>
                    <p>Entre na sua conta para gerir reservas e alugueres ativos.</p>
                @endauth
            </div>
            @auth
                <a href="{{ route('dashboard') }}" class="button-link">Ir para o Dashboard</a>
            @else
                <a href="{{ url('/auth/login') }}" class="button-link">Iniciar Sessão</a>
            @endauth
        </article>

        <article class="equipment-card">
            <div>
                <span class="feature-tag">Suporte</span>
                <h2>Contactos</h2>
                <p>Envie uma mensagem para pedir informações, prazos ou orçamentos.</p>
            </div>
            <a href="{{ url('/Contactos') }}" class="button-link">Ir para Contactos</a>
        </article>
    </div>
@endsection
