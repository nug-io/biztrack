<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Services\KeuanganService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlowTest extends TestCase
{
    use RefreshDatabase;

    private function downloadCsv(string $url): array
    {
        $response = $this->get($url);
        $response->assertOk();

        $content = substr($response->streamedContent(), 3);
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream, 0, ',', '"', '\\')) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    }

    public function test_full_end_to_end_user_flow(): void
    {
        $service = app(KeuanganService::class);

        $this->post('/setup', [
            'username' => 'pemilik',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/');
        $this->assertAuthenticated();

        $this->get('/?month=2026-12')
            ->assertOk()
            ->assertSee('Ringkasan Desember 2026')
            ->assertSee('Rp0');

        $this->post('/transactions/sale', [
            'date' => '2026-12-02',
            'item_name' => 'Kaos',
            'cost_price' => '10000',
            'selling_price' => '15000',
        ])->assertRedirect('/transactions?month=2026-12')
            ->assertSessionHas('success', 'Transaksi berhasil disimpan.');

        $this->post('/transactions/expense', [
            'date' => '2026-12-03',
            'category' => 'operational',
            'item_name' => 'Kemasan',
            'amount' => '2000',
        ])->assertRedirect('/transactions?month=2026-12');

        $this->post('/transactions/expense', [
            'date' => '2026-12-04',
            'category' => 'stock_purchase',
            'item_name' => 'Stok kaos',
            'amount' => '50000',
        ])->assertRedirect('/transactions?month=2026-12')
            ->assertSessionHas('warning', 'Saldo kas per 04/12/2026 menjadi negatif (-Rp37.000). Transaksi tetap disimpan.');

        $summary = $service->monthlySummary(2026, 12);
        $this->assertSame(15000, $summary['total_in']);
        $this->assertSame(52000, $summary['total_out']);
        $this->assertSame(3000, $summary['profit']);
        $this->assertSame(-37000, $summary['cash_balance']);
        $this->assertSame(3, $summary['transaction_count']);
        $this->assertTrue($summary['cash_balance_negative']);

        $this->get('/?month=2026-12')
            ->assertOk()
            ->assertSee('Rp15.000')
            ->assertSee('Rp52.000')
            ->assertSee('Rp3.000')
            ->assertSee('-Rp37.000')
            ->assertSee('Saldo kas negatif');

        $this->get('/transactions?month=2026-12')
            ->assertOk()
            ->assertSeeInOrder(['Stok kaos', 'Kemasan', 'Kaos'])
            ->assertSee('Saldo kas per 31/12/2026 negatif (-Rp37.000).');

        $operational = Transaction::where('category', 'operational')->sole();
        $this->put('/transactions/'.$operational->id.'/expense', [
            'date' => '2026-12-03',
            'category' => 'other',
            'item_name' => 'Kemasan Baru',
            'amount' => '1000',
        ])->assertRedirect('/transactions?month=2026-12')
            ->assertSessionHas('success', 'Transaksi berhasil diperbarui.');

        $operational->refresh();
        $this->assertSame('operational', $operational->category);
        $this->assertSame(1000, $operational->amount);

        $summary = $service->monthlySummary(2026, 12);
        $this->assertSame(4000, $summary['profit']);
        $this->assertSame(-36000, $summary['cash_balance']);

        $rows = $this->downloadCsv('/export/csv?month=2026-12');
        $this->assertCount(4, $rows);
        $this->assertSame('2026-12-02', $rows[1][0]);
        $this->assertSame('Kaos', $rows[1][3]);
        $this->assertSame('2026-12-03', $rows[2][0]);
        $this->assertSame('Kemasan Baru', $rows[2][3]);
        $this->assertSame('1000', $rows[2][7]);
        $this->assertSame('2026-12-04', $rows[3][0]);
        $this->assertSame('50000', $rows[3][7]);

        $stock = Transaction::where('category', 'stock_purchase')->sole();
        $this->delete('/transactions/'.$stock->id)
            ->assertRedirect('/transactions?month=2026-12')
            ->assertSessionHas('success', 'Transaksi berhasil dihapus.');

        $summary = $service->monthlySummary(2026, 12);
        $this->assertSame(14000, $summary['cash_balance']);
        $this->assertSame(2, $summary['transaction_count']);
        $this->assertFalse($summary['cash_balance_negative']);

        $this->post('/logout')->assertRedirect('/login');
        $this->get('/')->assertRedirect('/login');

        $this->post('/login', [
            'username' => 'pemilik',
            'password' => 'rahasia123',
        ])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertInstanceOf(User::class, auth()->user());
        $this->assertSame(2, Transaction::count());
    }
}