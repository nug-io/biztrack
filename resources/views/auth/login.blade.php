@extends('layouts.auth')

@section('title', 'Masuk - BizTrack')

@section('content')
    <h2 class="auth-title">Masuk</h2>
    <p class="auth-note">Silakan masuk dengan akun BizTrack Anda.</p>

    <form method="POST" action="{{ url('/login') }}" novalidate>
        @csrf

        <div class="form-group">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" autofocus required>
            @error('username')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                Ingat saya
            </label>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Masuk</button>
    </form>
@endsection