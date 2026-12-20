<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ringkasan - BizTrack</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <h1 class="auth-brand">BizTrack</h1>
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        <p>Setup akun berhasil. Halaman ringkasan akan tersedia pada tahap berikutnya.</p>
    </main>
</body>
</html>