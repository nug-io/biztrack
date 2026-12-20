@extends('layouts.app')

@section('title', 'Riwayat - BizTrack')

@section('content')
    <div class="page-head">
        <h1 class="page-title">Riwayat Transaksi</h1>
    </div>

    <div class="card toolbar-card">
        <form method="GET" action="{{ url('/transactions') }}" class="month-form">
            <div class="form-group month-group">
                <label for="month">Bulan</label>
                <input id="month" name="month" type="month" value="{{ $monthKey }}">
            </div>
            <button type="submit" class="btn btn-secondary">Tampilkan</button>
        </form>
        <a href="{{ url('/export/csv?month='.$monthKey) }}" class="btn btn-secondary">Ekspor CSV</a>
    </div>

    <div class="action-row">
        <a href="{{ url('/transactions/sale/create') }}" class="btn btn-primary">Catat Penjualan</a>
        <a href="{{ url('/transactions/expense/create') }}" class="btn btn-secondary">Catat Pengeluaran</a>
    </div>

    @if ($summary['cash_balance_negative'])
        <div class="alert alert-warning" role="alert">
            <strong>Peringatan:</strong> Saldo kas per {{ format_tanggal($monthEndDate) }} negatif ({{ format_rupiah($summary['cash_balance']) }}).
        </div>
    @endif

    <p class="month-heading">Riwayat {{ $monthLabel }}</p>

    @if ($transactions->isEmpty())
        <div class="card empty-state">
            <p>Belum ada transaksi pada bulan ini.</p>
            <div class="empty-actions">
                <a href="{{ url('/transactions/sale/create') }}" class="btn btn-primary">Catat Penjualan</a>
                <a href="{{ url('/transactions/expense/create') }}" class="btn btn-secondary">Catat Pengeluaran</a>
            </div>
        </div>
    @else
        <div class="transaction-list">
            @foreach ($transactions as $transaction)
                @php
                    $isSale = $transaction->isSale();
                    $category = $transaction->category;
                @endphp
                <article class="card transaction-card">
                    <div class="transaction-head">
                        <span class="tx-date">{{ format_tanggal($transaction->date) }}</span>
                        <span class="badge badge-{{ $category }}">{{ $transaction->label() }}</span>
                    </div>
                    <p class="tx-item">{{ $transaction->item_name }}</p>

                    <div class="tx-values">
                        @if ($isSale)
                            <span class="tx-value">Jual {{ format_rupiah((int) $transaction->selling_price) }}</span>
                            <span class="tx-value">Modal {{ format_rupiah((int) $transaction->cost_price) }}</span>
                            <span class="tx-value {{ $profits[$transaction->id] < 0 ? 'text-danger' : '' }}">Profit {{ format_rupiah($profits[$transaction->id]) }}</span>
                        @else
                            <span class="tx-value text-danger">Keluar {{ format_rupiah((int) $transaction->amount) }}</span>
                        @endif
                    </div>

                    <div class="tx-actions">
                        <a href="{{ url('/transactions/'.$transaction->id.'/edit') }}" class="btn btn-secondary btn-small">Edit</a>
                        <form method="POST" action="{{ url('/transactions/'.$transaction->id) }}" class="delete-form" data-confirm="Hapus transaksi ini? Laporan akan berubah dan tidak dapat dibatalkan.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-small">Hapus</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection