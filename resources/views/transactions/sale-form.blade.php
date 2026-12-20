@extends('layouts.app')

@section('title', ($heading ?? 'Catat Penjualan').' - BizTrack')

@section('content')
    <h1 class="page-title">{{ $heading ?? 'Catat Penjualan' }}</h1>

    <div class="card">
        <form method="POST" action="{{ $action ?? url('/transactions/sale') }}" novalidate>
            @csrf
            @if (($method ?? 'POST') !== 'POST')
                @method($method)
            @endif

            @if (($method ?? 'POST') === 'PUT')
                <div class="form-group">
                    <span class="readonly-label">Jenis</span>
                    <p class="readonly-value">Penjualan</p>
                </div>
            @endif

            <div class="form-grid">
                <div class="form-group">
                    <label for="date">Tanggal</label>
                    <input id="date" name="date" type="date" value="{{ old('date', $sale->date?->format('Y-m-d') ?? now('Asia/Jakarta')->toDateString()) }}" max="{{ now('Asia/Jakarta')->toDateString() }}" required>
                    @error('date')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="item_name">Nama Barang</label>
                    <input id="item_name" name="item_name" type="text" value="{{ old('item_name', $sale->item_name ?? '') }}" maxlength="255" required>
                    @error('item_name')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="cost_price">Harga Beli</label>
                    <input id="cost_price" name="cost_price" type="text" inputmode="numeric" pattern="[0-9]*" value="{{ old('cost_price', $sale->cost_price ?? '') }}" required>
                    <p class="field-hint">Isi sama dengan harga jual bila harga beli tidak diketahui atau tidak ingin mencatat modal.</p>
                    @error('cost_price')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="selling_price">Harga Jual</label>
                    <input id="selling_price" name="selling_price" type="text" inputmode="numeric" pattern="[0-9]*" value="{{ old('selling_price', $sale->selling_price ?? '') }}" required>
                    @error('selling_price')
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