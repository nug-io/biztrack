<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportCsvTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    private function makeSale(string $date, int $cost, int $selling, string $item): void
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

    private function makeExpense(string $date, string $category, int $amount, string $item): void
    {
        Transaction::create([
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

    private function csvLines(string $content): array
    {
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

    public function test_export_returns_csv_stream_with_bom_headers_and_filename(): void
    {
        $this->makeSale('2026-12-02', 3000, 3500, 'Kaos');

        $response = $this->actingAs($this->user)->get('/export/csv?month=2026-12');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString(
            'attachment; filename="biztrack-transaksi-2026-12.csv"',
            $response->headers->get('Content-Disposition'),
        );

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $lines = $this->csvLines(substr($content, 3));
        $this->assertSame([
            'Tanggal', 'Jenis', 'Kategori', 'Nama Item', 'Harga Beli',
            'Harga Jual', 'Nominal Masuk', 'Nominal Keluar', 'Profit',
        ], $lines[0]);
    }

    public function test_export_formats_rows_for_all_types_ordered_asc_and_excludes_other_months(): void
    {
        $this->makeSale('2026-12-04', 10000, 12000, 'Kaos');
        $this->makeExpense('2026-12-01', 'stock_purchase', 20000, 'Stok kaos');
        $this->makeExpense('2026-12-03', 'operational', 3000, 'Kemasan');
        $this->makeExpense('2026-12-05', 'other', 1500, 'Lain');
        $this->makeSale('2026-12-02', 1000, 500, 'Rugi');
        $this->makeSale('2026-11-30', 1000, 5000, 'November');

        $response = $this->actingAs($this->user)->get('/export/csv?month=2026-12');
        $content = substr($response->streamedContent(), 3);
        $lines = $this->csvLines($content);

        $this->assertCount(6, $lines);

        $this->assertSame(['2026-12-01', 'Beli stok barang', 'Beli stok barang', 'Stok kaos', '', '', '', '20000', ''], $lines[1]);
        $this->assertSame(['2026-12-02', 'Penjualan', 'Penjualan', 'Rugi', '1000', '500', '500', '', '-500'], $lines[2]);
        $this->assertSame(['2026-12-03', 'Operasional', 'Operasional', 'Kemasan', '', '', '', '3000', ''], $lines[3]);
        $this->assertSame(['2026-12-04', 'Penjualan', 'Penjualan', 'Kaos', '10000', '12000', '12000', '', '2000'], $lines[4]);
        $this->assertSame(['2026-12-05', 'Lain-lain', 'Lain-lain', 'Lain', '', '', '', '1500', ''], $lines[5]);

        $this->assertStringNotContainsString('November', $content);
    }

    public function test_export_escapes_commas_quotes_and_newlines(): void
    {
        $this->makeSale('2026-12-02', 1000, 2000, 'Kaos "Polos", Lengan Panjang');

        $response = $this->actingAs($this->user)->get('/export/csv?month=2026-12');
        $content = substr($response->streamedContent(), 3);

        $lines = $this->csvLines($content);
        $this->assertSame('Kaos "Polos", Lengan Panjang', $lines[1][3]);
        $this->assertStringContainsString('"Kaos ""Polos"", Lengan Panjang"', $content);
    }

    public function test_export_empty_month_contains_only_header(): void
    {
        $response = $this->actingAs($this->user)->get('/export/csv?month=2026-12');
        $content = substr($response->streamedContent(), 3);

        $lines = $this->csvLines($content);
        $this->assertCount(1, $lines);
        $this->assertSame('Tanggal', $lines[0][0]);
    }

    public function test_export_defaults_to_current_month_when_month_missing(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 20));

        $response = $this->actingAs($this->user)->get('/export/csv');
        $response->assertOk();
        $this->assertStringContainsString(
            'biztrack-transaksi-2026-12.csv',
            $response->headers->get('Content-Disposition'),
        );
    }

    public function test_export_rejects_invalid_month_with_422(): void
    {
        $this->actingAs($this->user)
            ->get('/export/csv?month=2026-13')
            ->assertStatus(422);

        $this->actingAs($this->user)
            ->get('/export/csv?month=ngawur')
            ->assertStatus(422);
    }

    public function test_guest_cannot_export_csv(): void
    {
        $this->get('/export/csv?month=2026-12')->assertRedirect('/login');
    }
}