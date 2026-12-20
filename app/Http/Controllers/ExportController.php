<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\KeuanganService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(private readonly KeuanganService $keuangan) {}

    public function csv(Request $request): StreamedResponse
    {
        $month = $request->query('month');

        if ($month === null) {
            $month = now('Asia/Jakarta')->format('Y-m');
        } elseif (! is_string($month) || ! preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $month)) {
            abort(422, 'Format bulan tidak valid. Gunakan format YYYY-MM.');
        }

        $year = (int) substr($month, 0, 4);
        $monthNumber = (int) substr($month, 5, 2);

        $transactions = Transaction::query()
            ->inMonth($year, $monthNumber)
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $filename = 'biztrack-transaksi-'.$month.'.csv';

        return response()->stream(function () use ($transactions) {
            $output = fopen('php://output', 'w');

            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, [
                'Tanggal',
                'Jenis',
                'Kategori',
                'Nama Item',
                'Harga Beli',
                'Harga Jual',
                'Nominal Masuk',
                'Nominal Keluar',
                'Profit',
            ]);

            foreach ($transactions as $transaction) {
                $label = $transaction->label();

                if ($transaction->isSale()) {
                    $sellingPrice = (int) $transaction->selling_price;
                    $costPrice = (int) $transaction->cost_price;

                    fputcsv($output, [
                        $transaction->date->toDateString(),
                        $label,
                        $label,
                        $transaction->item_name,
                        $costPrice,
                        $sellingPrice,
                        $sellingPrice,
                        '',
                        $this->keuangan->saleProfit($costPrice, $sellingPrice),
                    ]);
                } else {
                    fputcsv($output, [
                        $transaction->date->toDateString(),
                        $label,
                        $label,
                        $transaction->item_name,
                        '',
                        '',
                        '',
                        (int) $transaction->amount,
                        '',
                    ]);
                }
            }

            fclose($output);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}