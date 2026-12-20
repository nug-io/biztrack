@extends('layouts.app')

@section('title', ($heading ?? 'Catat Pengeluaran').' - BizTrack')

@section('content')
    <h1 class="page-title">{{ $heading ?? 'Catat Pengeluaran' }}</h1>

    <div class="card">
        <form method="POST" action="{{ $action ?? url('/transactions/expense') }}" novalidate>
            @csrf
            @if (($method ?? 'POST') !== 'POST')
                @method($method)
            @endif

            <div class="form-grid">
                <div class="form-group">
                    <label for="date">Tanggal</label>
                    <input id="date" name="date" type="date" value="{{ old('date', $expense->date?->format('Y-m-d') ?? now('Asia/Jakarta')->toDateString()) }}" max="{{ now('Asia/Jakarta')->toDateString() }}" required>
                    @error('date')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    @if (($method ?? 'POST') === 'PUT')
                        <span class="readonly-label">Kategori</span>
                        <p class="readonly-value">{{ $categories[$expense->category] ?? $expense->category }}</p>
                    @else
                        <label for="category">Kategori</label>
                        <select id="category" name="category" required>
                            <option value="">— Pilih kategori —</option>
                            @foreach ($categories as $value => $label)
                                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="field-hint" id="stock-hint" hidden>Catat saat membayar supplier. Jangan catat stok yang sudah dimiliki sebelum BizTrack dipakai.</p>
                    @endif
                    @error('category')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="item_name">Nama Item / Keterangan</label>
                    <input id="item_name" name="item_name" type="text" value="{{ old('item_name', $expense->item_name ?? '') }}" maxlength="255" required>
                    @error('item_name')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="amount">Nominal</label>
                    <input id="amount" name="amount" type="text" inputmode="numeric" pattern="[0-9]*" value="{{ old('amount', $expense->amount ?? '') }}" required>
                    @error('amount')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ $cancelUrl ?? url('/transactions') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection