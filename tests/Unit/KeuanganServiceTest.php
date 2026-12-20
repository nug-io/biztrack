<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\User;
use App\Services\KeuanganService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeuanganServiceTest extends TestCase
{
    use RefreshDatabase;

    private KeuanganService $service;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new KeuanganService;
        $this->user = User::factory()->create();
    }

    private function sale(string $date, int $costPrice, int $sellingPrice, string $item = 'Barang'): Transaction
    {
        return Transaction::create([
            'user_id' => $this->user->id,
            'date' => $date,
            'type' => Transaction::TYPE_SALE,
            'category' => Transaction::TYPE_SALE,
            'item_name' => $item,
            'cost_price' => $costPrice,
            'selling_price' => $sellingPrice,
            'amount' => null,
        ]);
    }

    private function expense(string $date, string $category, int $amount, string $item = 'Pengeluaran'): Transaction
    {
        return Transaction::create([
            'user_id' => $this->user->id,
            'date' => $date,
            'type' => $category,
            'category' => $category,
            'item_name' => $item,
            'cost_price' => null,
            'selling_price' => null,
            'amount' => $amount,
        ]);
    }

    public function test_empty_month_returns_zeros_and_keeps_cash_balance(): void
    {
        $this->sale('2026-11-20', 10000, 15000);

        $summary = $this->service->monthlySummary(2026, 12);

        $this->assertSame([
            'total_in' => 0,
            'total_out' => 0,
            'profit' => 0,
            'cash_balance' => 15000,
            'transaction_count' => 0,
            'cash_balance_negative' => false,
        ], $summary);
    }

    public function test_empty_database_summary_is_all_zero(): void
    {
        $summary = $this->service->monthlySummary(2026, 12);

        $this->assertSame(0, $summary['total_in']);
        $this->assertSame(0, $summary['total_out']);
        $this->assertSame(0, $summary['profit']);
        $this->assertSame(0, $summary['cash_balance']);
        $this->assertSame(0, $summary['transaction_count']);
        $this->assertFalse($summary['cash_balance_negative']);
    }

    public function test_monthly_summary_matches_business_rules_example(): void
    {
        $this->sale('2026-11-20', 10000, 15000, 'Kaos');
        $this->expense('2026-12-01', Transaction::TYPE_STOCK_PURCHASE, 20000, 'Stok kaos');
        $this->sale('2026-12-02', 10000, 12000, 'Kaos');
        $this->expense('2026-12-03', Transaction::TYPE_OPERATIONAL, 3000, 'Kemasan');
        $this->sale('2026-12-04', 10000000, 15000000, 'PS5 pribadi');

        $summary = $this->service->monthlySummary(2026, 12);

        $this->assertSame(15012000, $summary['total_in']);
        $this->assertSame(23000, $summary['total_out']);
        $this->assertSame(4999000, $summary['profit']);
        $this->assertSame(15004000, $summary['cash_balance']);
        $this->assertSame(4, $summary['transaction_count']);
        $this->assertFalse($summary['cash_balance_negative']);
    }

    public function test_stock_purchase_does_not_reduce_profit(): void
    {
        $this->sale('2026-12-02', 3000, 3500);
        $this->expense('2026-12-01', Transaction::TYPE_STOCK_PURCHASE, 20000);

        $summary = $this->service->monthlySummary(2026, 12);

        $this->assertSame(500, $summary['profit']);
    }

    public function test_operational_and_other_reduce_profit(): void
    {
        $this->sale('2026-12-02', 3000, 10000);
        $this->expense('2026-12-03', Transaction::TYPE_OPERATIONAL, 1000);
        $this->expense('2026-12-04', Transaction::TYPE_OTHER, 500);

        $summary = $this->service->monthlySummary(2026, 12);

        $this->assertSame(5500, $summary['profit']);
        $this->assertSame(1500, $summary['total_out']);
    }

    public function test_loss_month_has_negative_profit(): void
    {
        $this->sale('2026-12-02', 10000, 7000);
        $this->expense('2026-12-03', Transaction::TYPE_OTHER, 500);

        $summary = $this->service->monthlySummary(2026, 12);

        $this->assertSame(-3500, $summary['profit']);
        $this->assertSame(6500, $summary['cash_balance']);
    }

    public function test_negative_cash_balance_is_allowed_and_flagged(): void
    {
        $this->expense('2026-12-01', Transaction::TYPE_STOCK_PURCHASE, 5000);

        $summary = $this->service->monthlySummary(2026, 12);

        $this->assertSame(-5000, $summary['cash_balance']);
        $this->assertTrue($summary['cash_balance_negative']);
    }

    public function test_month_boundaries_are_inclusive_and_other_months_excluded(): void
    {
        $this->sale('2026-11-30', 1000, 2000);
        $this->sale('2026-12-01', 1000, 3000);
        $this->sale('2026-12-31', 1000, 4000);
        $this->sale('2027-01-01', 1000, 5000);

        $summary = $this->service->monthlySummary(2026, 12);

        $this->assertSame(7000, $summary['total_in']);
        $this->assertSame(2, $summary['transaction_count']);
        $this->assertSame(9000, $summary['cash_balance']);
    }

    public function test_cash_balance_is_cumulative_until_given_date(): void
    {
        $this->sale('2026-11-20', 10000, 15000);
        $this->expense('2026-12-01', Transaction::TYPE_STOCK_PURCHASE, 20000);
        $this->sale('2026-12-02', 10000, 12000);
        $this->expense('2026-12-03', Transaction::TYPE_OPERATIONAL, 3000);
        $this->sale('2026-12-04', 10000000, 15000000);

        $this->assertSame(15000, $this->service->cashBalanceOn('2026-11-30'));
        $this->assertSame(-5000, $this->service->cashBalanceOn('2026-12-01'));
        $this->assertSame(7000, $this->service->cashBalanceOn('2026-12-02'));
        $this->assertSame(4000, $this->service->cashBalanceOn('2026-12-03'));
        $this->assertSame(15004000, $this->service->cashBalanceOn('2026-12-04'));
        $this->assertSame(15004000, $this->service->cashBalanceOn('2026-12-31'));
    }

    public function test_sale_profit_per_transaction(): void
    {
        $this->assertSame(5000, $this->service->saleProfit(10000, 15000));
        $this->assertSame(0, $this->service->saleProfit(7500, 7500));
        $this->assertSame(-2000, $this->service->saleProfit(12000, 10000));
    }

    public function test_cash_balance_as_of_today_uses_jakarta_date(): void
    {
        $today = now('Asia/Jakarta')->toDateString();

        $this->sale($today, 1000, 5000);
        $this->expense($today, Transaction::TYPE_OTHER, 500);

        $this->assertSame(4500, $this->service->cashBalanceAsOfToday());
    }
    public function test_zero_cash_balance_is_not_flagged_negative(): void
    {
        $this->sale('2026-12-02', 1000, 2000);
        $this->expense('2026-12-03', Transaction::TYPE_OTHER, 2000);

        $summary = $this->service->monthlySummary(2026, 12);

        $this->assertSame(0, $summary['cash_balance']);
        $this->assertFalse($summary['cash_balance_negative']);
    }

    public function test_cash_balance_before_first_transaction_is_zero(): void
    {
        $this->sale('2026-12-02', 1000, 2000);

        $this->assertSame(0, $this->service->cashBalanceOn('2026-12-01'));
        $this->assertSame(2000, $this->service->cashBalanceOn('2026-12-02'));
    }
}