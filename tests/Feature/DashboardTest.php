<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Services\KeuanganService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function sale(string $date, int $cost, int $selling, string $item = 'Barang'): void
    {
        Transaction::create([
            'user_id' => $this->user->id,
            'date' => $date,
            'type' => 'sale',
            'category' => 'sale',
            'item_name' => $item,
            'cost_price' => $cost,
            'selling_price' => $selling,
            'amount' => null,
        ]);
    }

    private function expense(string $date, string $category, int $amount): void
    {
        Transaction::create([
            'user_id' => $this->user->id,
            'date' => $date,
            'type' => $category,
            'category' => $category,
            'item_name' => 'Pengeluaran',
            'cost_price' => null,
            'selling_price' => null,
            'amount' => $amount,
        ]);
    }

    public function test_dashboard_shows_monthly_summary_matching_service(): void
    {
        $this->sale('2026-11-20', 10000, 15000, 'Kaos');
        $this->expense('2026-12-01', 'stock_purchase', 20000);
        $this->sale('2026-12-02', 10000, 12000, 'Kaos');
        $this->expense('2026-12-03', 'operational', 3000);
        $this->sale('2026-12-04', 10000000, 15000000, 'PS5 pribadi');

        $summary = app(KeuanganService::class)->monthlySummary(2026, 12);

        $response = $this->actingAs($this->user)->get('/?month=2026-12');

        $response->assertOk()
            ->assertSee('Ringkasan Desember 2026')
            ->assertSee('Total Masuk')
            ->assertSee('Total Keluar')
            ->assertSee('Profit')
            ->assertSee('Saldo Kas')
            ->assertSee('Jumlah Transaksi')
            ->assertSee(format_rupiah($summary['total_in']))
            ->assertSee(format_rupiah($summary['total_out']))
            ->assertSee(format_rupiah($summary['profit']))
            ->assertSee(format_rupiah($summary['cash_balance']))
            ->assertSee((string) $summary['transaction_count'])
            ->assertSee('Profit = laba penjualan')
            ->assertSee('Beli stok tidak mengurangi profit.')
            ->assertDontSee('Saldo kas negatif');
    }

    public function test_dashboard_defaults_to_current_month_and_ignores_invalid_month(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 0, 0, 'Asia/Jakarta'));

        $this->sale('2026-12-02', 1000, 2000, 'Barang Desember');
        $this->sale('2026-11-02', 1000, 9000, 'Barang November');

        $this->actingAs($this->user)
            ->get('/')
            ->assertOk()
            ->assertSee('Ringkasan Desember 2026')
            ->assertSee(format_rupiah(2000));

        $this->actingAs($this->user)
            ->get('/?month=tidakvalid')
            ->assertOk()
            ->assertSee('Ringkasan Desember 2026')
            ->assertSee(format_rupiah(2000));
    }

    public function test_dashboard_other_month_does_not_affect_month_totals_but_affects_cash_balance(): void
    {
        $this->sale('2026-11-20', 10000, 15000);
        $this->sale('2026-12-02', 10000, 12000);

        $response = $this->actingAs($this->user)->get('/?month=2026-12');

        $summary = app(KeuanganService::class)->monthlySummary(2026, 12);

        $response->assertOk()
            ->assertSee(format_rupiah(12000))
            ->assertSee(format_rupiah(27000));

        $this->assertSame(12000, $summary['total_in']);
        $this->assertSame(27000, $summary['cash_balance']);
    }

    public function test_dashboard_shows_red_negative_cash_balance_label(): void
    {
        $this->expense('2026-12-01', 'stock_purchase', 5000);

        $this->actingAs($this->user)
            ->get('/?month=2026-12')
            ->assertOk()
            ->assertSee('Saldo kas negatif')
            ->assertSee(format_rupiah(-5000))
            ->assertSee('summary-card-danger', false);
    }

    public function test_dashboard_shows_negative_profit_in_red(): void
    {
        $this->sale('2026-12-02', 10000, 7000);
        $this->expense('2026-12-03', 'other', 500);

        $this->actingAs($this->user)
            ->get('/?month=2026-12')
            ->assertOk()
            ->assertSee(format_rupiah(-3500))
            ->assertSee('text-danger', false);
    }

    public function test_dashboard_shows_action_links(): void
    {
        $this->actingAs($this->user)
            ->get('/?month=2026-12')
            ->assertOk()
            ->assertSee(url('/transactions/sale/create'), false)
            ->assertSee(url('/transactions/expense/create'), false)
            ->assertSee(url('/export/csv?month=2026-12'), false)
            ->assertSee(url('/transactions?month=2026-12'), false);
    }

    public function test_dashboard_has_no_transaction_list_or_chart(): void
    {
        $this->sale('2026-12-02', 1000, 2000, 'Barang Rahasia');

        $this->actingAs($this->user)
            ->get('/?month=2026-12')
            ->assertOk()
            ->assertDontSee('Barang Rahasia')
            ->assertDontSee('<canvas', false)
            ->assertDontSee('<svg', false);
    }

    public function test_dashboard_empty_month_shows_zeros(): void
    {
        $this->actingAs($this->user)
            ->get('/?month=2026-12')
            ->assertOk()
            ->assertSee('Rp0')
            ->assertSee('0');
    }
}