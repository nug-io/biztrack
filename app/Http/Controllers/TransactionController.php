<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\StoreSaleRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Http\Requests\UpdateSaleRequest;
use App\Models\Transaction;
use App\Services\KeuanganService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(private readonly KeuanganService $keuangan) {}

    public function index(Request $request): View
    {
        [$year, $month, $monthKey] = $this->resolveMonth($request->query('month'));

        $transactions = Transaction::query()
            ->inMonth($year, $month)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $profits = [];
        foreach ($transactions as $transaction) {
            if ($transaction->isSale()) {
                $profits[$transaction->id] = $this->keuangan->saleProfit(
                    (int) $transaction->cost_price,
                    (int) $transaction->selling_price,
                );
            }
        }

        $summary = $this->keuangan->monthlySummary($year, $month);
        $monthEnd = Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Jakarta')->endOfMonth();

        return view('transactions.index', [
            'transactions' => $transactions,
            'profits' => $profits,
            'monthKey' => $monthKey,
            'monthLabel' => $monthEnd->locale('id')->translatedFormat('F Y'),
            'monthEndDate' => $monthEnd->toDateString(),
            'summary' => $summary,
        ]);
    }

    public function createSale(): View
    {
        return view('transactions.sale-form', [
            'sale' => new Transaction([
                'date' => now('Asia/Jakarta')->toDateString(),
            ]),
            'heading' => 'Catat Penjualan',
            'action' => url('/transactions/sale'),
            'method' => 'POST',
            'cancelUrl' => url('/transactions'),
        ]);
    }

    public function storeSale(StoreSaleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $transaction = Transaction::create([
            'user_id' => $request->user()->id,
            'date' => $data['date'],
            'type' => Transaction::TYPE_SALE,
            'category' => Transaction::TYPE_SALE,
            'item_name' => $data['item_name'],
            'cost_price' => (int) $data['cost_price'],
            'selling_price' => (int) $data['selling_price'],
            'amount' => null,
        ]);

        return $this->redirectToMonth($transaction);
    }

    public function createExpense(): View
    {
        return view('transactions.expense-form', [
            'expense' => new Transaction([
                'date' => now('Asia/Jakarta')->toDateString(),
            ]),
            'categories' => $this->expenseCategories(),
            'heading' => 'Catat Pengeluaran',
            'action' => url('/transactions/expense'),
            'method' => 'POST',
            'cancelUrl' => url('/transactions'),
        ]);
    }

    public function storeExpense(StoreExpenseRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $transaction = Transaction::create([
            'user_id' => $request->user()->id,
            'date' => $data['date'],
            'type' => $data['category'],
            'category' => $data['category'],
            'item_name' => $data['item_name'],
            'cost_price' => null,
            'selling_price' => null,
            'amount' => (int) $data['amount'],
        ]);

        return $this->redirectToMonth($transaction);
    }

    public function edit(Request $request, Transaction $transaction): View
    {
        $cancelUrl = url('/transactions?month='.$transaction->date->format('Y-m'));

        if ($transaction->isSale()) {
            return view('transactions.sale-form', [
                'sale' => $transaction,
                'heading' => 'Edit Penjualan',
                'action' => url('/transactions/'.$transaction->id.'/sale'),
                'method' => 'PUT',
                'cancelUrl' => $cancelUrl,
            ]);
        }

        return view('transactions.expense-form', [
            'expense' => $transaction,
            'categories' => $this->expenseCategories(),
            'heading' => 'Edit Pengeluaran',
            'action' => url('/transactions/'.$transaction->id.'/expense'),
            'method' => 'PUT',
            'cancelUrl' => $cancelUrl,
        ]);
    }

    public function updateSale(UpdateSaleRequest $request, Transaction $transaction): RedirectResponse
    {
        abort_unless($transaction->isSale(), 404);

        $data = $request->validated();

        $transaction->update([
            'date' => $data['date'],
            'item_name' => $data['item_name'],
            'cost_price' => (int) $data['cost_price'],
            'selling_price' => (int) $data['selling_price'],
            'amount' => null,
        ]);

        return $this->redirectToMonth($transaction, 'Transaksi berhasil diperbarui.');
    }

    public function updateExpense(UpdateExpenseRequest $request, Transaction $transaction): RedirectResponse
    {
        abort_if($transaction->isSale(), 404);

        $data = $request->validated();

        $transaction->update([
            'date' => $data['date'],
            'item_name' => $data['item_name'],
            'amount' => (int) $data['amount'],
            'cost_price' => null,
            'selling_price' => null,
        ]);

        return $this->redirectToMonth($transaction, 'Transaksi berhasil diperbarui.');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $month = $transaction->date->format('Y-m');
        $transaction->delete();

        $response = redirect('/transactions?month='.$month)
            ->with('success', 'Transaksi berhasil dihapus.');

        $todayBalance = $this->keuangan->cashBalanceAsOfToday();

        if ($todayBalance < 0) {
            $response->with('warning', sprintf(
                'Saldo kas saat ini menjadi negatif (%s).',
                format_rupiah($todayBalance),
            ));
        }

        return $response;
    }

    private function resolveMonth(mixed $value): array
    {
        if (is_string($value) && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $value, $matches)) {
            return [(int) $matches[1], (int) $matches[2], $value];
        }

        $now = now('Asia/Jakarta');

        return [(int) $now->year, (int) $now->month, $now->format('Y-m')];
    }

    private function expenseCategories(): array
    {
        return [
            Transaction::TYPE_STOCK_PURCHASE => Transaction::CATEGORY_LABELS[Transaction::TYPE_STOCK_PURCHASE],
            Transaction::TYPE_OPERATIONAL => Transaction::CATEGORY_LABELS[Transaction::TYPE_OPERATIONAL],
            Transaction::TYPE_OTHER => Transaction::CATEGORY_LABELS[Transaction::TYPE_OTHER],
        ];
    }

    private function redirectToMonth(Transaction $transaction, string $successMessage = 'Transaksi berhasil disimpan.'): RedirectResponse
    {
        $date = $transaction->date->toDateString();
        $month = $transaction->date->format('Y-m');
        $response = redirect('/transactions?month='.$month)->with('success', $successMessage);

        $balance = $this->keuangan->cashBalanceOn($date);

        if ($balance < 0) {
            $response->with('warning', sprintf(
                'Saldo kas per %s menjadi negatif (%s). Transaksi tetap disimpan.',
                format_tanggal($date),
                format_rupiah($balance),
            ));
        }

        return $response;
    }
}