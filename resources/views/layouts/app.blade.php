<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'BizTrack')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="app-page">
    <header class="app-header">
        <div class="header-inner">
            <a class="brand" href="{{ url('/') }}">BizTrack</a>
            <nav class="main-nav" aria-label="Navigasi utama">
                <a href="{{ url('/') }}" class="nav-link {{ request()->is('/') ? 'active' : '' }}" @if (request()->is('/')) aria-current="page" @endif>Ringkasan</a>
                <a href="{{ url('/transactions') }}" class="nav-link {{ request()->is('transactions*') ? 'active' : '' }}" @if (request()->is('transactions*')) aria-current="page" @endif>Riwayat</a>
                <form method="POST" action="{{ url('/logout') }}" class="nav-logout">
                    @csrf
                    <button type="submit" class="nav-link nav-logout-button">Keluar</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="container">
        @if (session('success'))
            <div class="alert alert-success" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if (session('warning'))
            <div class="alert alert-warning" role="alert">
                <strong>Peringatan:</strong> {{ session('warning') }}
            </div>
        @endif

        @yield('content')
    </main>
    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>