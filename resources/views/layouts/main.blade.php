<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="/css/app.css">
    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
</head>
<body>
<header>
    <ul class="topnav">
        <li><a href="/">Página Inicial</a></li>
        <li><a href="/equipamentos">Equipamentos</a></li>
        <li><a href="/Contactos">Contactos</a></li>

        @auth
            <li><a href="/dashboard">Dashboard</a></li>
            @if(auth()->user()->papel === 'Cliente')
                <li><a href="/reservas/ativa">A Minha Reserva</a></li>
            @endif
            <li>
                <form id="myForm" action="{{ route('logout') }}" method="POST" style="display: none;">
                    @csrf
                </form>
                <a href="/logout" onclick="document.getElementById('myForm').submit(); return false;">Sair</a>
            </li>
        @endauth

        @guest
            <li><a href="/auth/login">Login</a></li>
            <li><a href="/auth/register">Registar</a></li>
        @endguest
    </ul>

</header>

<main>
    @if(session('msg'))
        <p class="msg">{{ session('msg') }}</p>
    @endif
    @yield('content')
</main>

<footer>Projeto de Programação Web</footer>
</body>
</html>
