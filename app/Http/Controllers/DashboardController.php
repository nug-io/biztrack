<?php

namespace App\Http\Controllers;

use App\Services\KeuanganService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly KeuanganService $keuangan) {}

    public function index(Request $request): View
    {
        [$year, $month, $monthKey] = $this->resolveMonth($request->query('month'));

        $summary = $this->keuangan->monthlySummary($year, $month);
        $monthStart = Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Jakarta');

        return view('dashboard.index', [
            'summary' => $summary,
            'monthKey' => $monthKey,
            'monthLabel' => $monthStart->locale('id')->translatedFormat('F Y'),
        ]);
    }

    private function resolveMonth(mixed $value): array
    {
        if (is_string($value) && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $value, $matches)) {
            return [(int) $matches[1], (int) $matches[2], $value];
        }

        $now = now('Asia/Jakarta');

        return [(int) $now->year, (int) $now->month, $now->format('Y-m')];
    }
}