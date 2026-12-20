<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Models\Transaction;
use App\Services\KeuanganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(private readonly KeuanganService $keuangan) {}

    public function index(): View
    {
        return view('transactions.index');
    }

    public function createSale(): View
    {
        return view('transactions.sale-form', [
            'sale' => new Transaction([
                'date' => now('Asia/Jakarta')->toDateString(),
            ]),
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