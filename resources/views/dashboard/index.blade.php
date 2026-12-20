@extends('layouts.app')

@section('title', 'Ringkasan - BizTrack')

@section('content')
    <h1 class="page-title">Ringkasan {{ $monthLabel }}</h1>

    <div class="card toolbar-card">
        <form method="GET" action="{{ url('/') }}" class="month-form">
            <div class="form-group month-group">
                <label for="month">Bulan</label>
                <input id="month" name="month" type="month" value="{{ $monthKey }}">
            </div>
            <button type="submit" class="btn btn-secondary">Tampilkan</button>
        </form>

        <a href="{{ url('/export/csv?month='.$monthKey) }}" class="btn btn-secondary">Ekspor CSV</a>
    </div>

    <div class="summary-grid">
        <section class="card summary-card">
            <span class="summary-label">Total Masuk</span>
            <strong class="summary-value text-success">{{ format_rupiah($summary['total_in']) }}</strong>
            <span class="summary-note">Jumlah harga jual penjualan</span>
        </section>

        <section class="card summary-card">
            <span class="summary-label">Total Keluar</span>
            <strong class="summary-value text-danger">{{ format_rupiah($summary['total_out']) }}</strong>
            <span class="summary-note">Semua pengeluaran bulan ini</span>
        </section>

        <section class="card summary-card">
            <span class="summary-label">Profit</span>
            <strong class="summary-value {{ $summary['profit'] < 0 ? 'text-danger' : 'text-primary-accent' }}">{{ format_rupiah($summary['profit']) }}</strong>
            <span class="summary-note">Laba kotor penjualan &minus; Operasional dan Lain-lain</span>
        </section>

        <section class="card summary-card {{ $summary['cash_balance_negative'] ? 'summary-card-danger' : '' }}">
            <span class="summary-label">Saldo Kas</span>
            <strong class="summary-value {{ $summary['cash_balance_negative'] ? 'text-danger' : '' }}">{{ format_rupiah($summary['cash_balance']) }}</strong>
            @if ($summary['cash_balance_negative'])
                <span class="summary-note text-danger">Saldo kas negatif</span>
            @else
                <span class="summary-note">Kumulatif sampai akhir bulan</span>
            @endif
        </section>

        <section class="card summary-card">
            <span class="summary-label">Jumlah Transaksi</span>
            <strong class="summary-value">{{ $summary['transaction_count'] }}</strong>
            <span class="summary-note">Penjualan dan pengeluaran</span>
        </section>
    </div>

    <p class="summary-footnote">Profit = laba penjualan &minus; pengeluaran Operasional dan Lain-lain. Beli stok tidak mengurangi profit.</p>

    <div class="action-row">
        <a href="{{ url('/transactions/sale/create') }}" class="btn btn-primary">Catat Penjualan</a>
        <a href="{{ url('/transactions/expense/create') }}" class="btn btn-secondary">Catat Pengeluaran</a>
        <a href="{{ url('/transactions?month='.$monthKey) }}" class="btn btn-secondary">Lihat Riwayat</a>
    </div>
@endsection