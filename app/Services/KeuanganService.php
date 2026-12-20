<?php

namespace App\Services;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class KeuanganService
{
    public function monthlySummary(int $year, int $month): array
    {
        $monthStart = Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Jakarta');
        $start = $monthStart->copy()->startOfMonth()->toDateString();
        $end = $monthStart->copy()->endOfMonth()->toDateString();

        $summary = DB::table('transactions')
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = ? THEN selling_price ELSE 0 END), 0) AS total_in,
                COALESCE(SUM(CASE WHEN type IN (?, ?, ?) THEN amount ELSE 0 END), 0) AS total_out,
                COALESCE(SUM(CASE WHEN type = ? THEN selling_price - cost_price ELSE 0 END), 0) AS gross_profit,
                COALESCE(SUM(CASE WHEN type IN (?, ?) THEN amount ELSE 0 END), 0) AS operational_out,
                COUNT(*) AS transaction_count
            ", [
                Transaction::TYPE_SALE,
                Transaction::TYPE_STOCK_PURCHASE,
                Transaction::TYPE_OPERATIONAL,
                Transaction::TYPE_OTHER,
                Transaction::TYPE_SALE,
                Transaction::TYPE_OPERATIONAL,
                Transaction::TYPE_OTHER,
            ])
            ->whereBetween('date', [$start, $end])
            ->first();

        $totalIn = (int) $summary->total_in;
        $totalOut = (int) $summary->total_out;
        $profit = (int) $summary->gross_profit - (int) $summary->operational_out;
        $cashBalance = $this->cashBalanceOn($end);

        return [
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'profit' => $profit,
            'cash_balance' => $cashBalance,
            'transaction_count' => (int) $summary->transaction_count,
            'cash_balance_negative' => $cashBalance < 0,
        ];
    }

    public function cashBalanceOn(string $date): int
    {
        $summary = DB::table('transactions')
            ->where('date', '<=', $date)
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = ? THEN selling_price ELSE 0 END), 0) AS cash_in,
                COALESCE(SUM(CASE WHEN type IN (?, ?, ?) THEN amount ELSE 0 END), 0) AS cash_out
            ", [
                Transaction::TYPE_SALE,
                Transaction::TYPE_STOCK_PURCHASE,
                Transaction::TYPE_OPERATIONAL,
                Transaction::TYPE_OTHER,
            ])
            ->first();

        return (int) $summary->cash_in - (int) $summary->cash_out;
    }

    public function cashBalanceAsOfToday(): int
    {
        return $this->cashBalanceOn(Carbon::now('Asia/Jakarta')->toDateString());
    }

    public function saleProfit(int $costPrice, int $sellingPrice): int
    {
        return $sellingPrice - $costPrice;
    }
}