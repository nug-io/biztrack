@extends('layouts.auth')

@section('title', 'Terlalu Banyak Percobaan - BizTrack')

@section('content')
    <h2 class="auth-title">Terlalu Banyak Percobaan</h2>
    <div class="alert alert-warning" role="alert">
        Terlalu banyak percobaan login. Coba lagi dalam {{ $seconds }} detik.
    </div>
    <a href="{{ url('/login') }}" class="btn btn-primary btn-block">Kembali ke Halaman Masuk</a>
@endsection