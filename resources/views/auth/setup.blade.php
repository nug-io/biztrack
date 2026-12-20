@extends('layouts.auth')

@section('title', 'Setup Akun Pertama - BizTrack')

@section('content')
    <h2 class="auth-title">Setup Akun Pertama</h2>
    <p class="auth-note">Akun ini hanya dapat dibuat sekali.</p>

    <form method="POST" action="{{ url('/setup') }}" novalidate>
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
            <input id="password" name="password" type="password" autocomplete="new-password" required>
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label for="password_confirmation">Konfirmasi Password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Buat Akun</button>
    </form>
@endsection