<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HistoryTest extends TestCase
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

    private function makeSale(array $overrides = []): Transaction
    {
        return Transaction::create(array_merge([
            'user_id' => $this->user->id,
            'date' => '2026-12-02',
            'type' => 'sale',
            'category' => 'sale',
            'item_name' => 'Kaos',
            'cost_price' => 3000,
            'selling_price' => 3500,
            'amount' => null,
        ], $overrides));
    }

    private function makeExpense(array $overrides = []): Transaction
    {
        return Transaction::create(array_merge([
            'user_id' => $this->user->id,
            'date' => '2026-12-03',
            'type' => 'operational',
            'category' => 'operational',
            'item_name' => 'Kemasan',
            'cost_price' => null,
            'selling_price' => null,
            'amount' => 3000,
        ], $overrides));
    }

    public function test_history_shows_only_selected_month_ordered_desc(): void
    {
        $nov = $this->makeSale(['date' => '2026-11-30', 'item_name' => 'Barang November']);
        $early = $this->makeSale(['date' => '2026-12-01', 'item_name' => 'Barang Awal']);
        $late = $this->makeSale(['date' => '2026-12-20', 'item_name' => 'Barang Malam']);
        $sameDayFirst = $this->makeSale(['date' => '2026-12-20', 'item_name' => 'Barang Sore']);
        $expense = $this->makeExpense(['date' => '2026-12-15', 'item_name' => 'Kemasan Desember']);

        $response = $this->actingAs($this->user)->get('/transactions?month=2026-12');

        $response->assertOk()
            ->assertSeeInOrder(['Barang Sore', 'Barang Malam', 'Kemasan Desember', 'Barang Awal'])
            ->assertDontSee('Barang November')
            ->assertSee('Riwayat Desember 2026')
            ->assertSee('Jual '.format_rupiah(3500))
            ->assertSee('Modal '.format_rupiah(3000))
            ->assertSee('Profit '.format_rupiah(500))
            ->assertSee('Keluar '.format_rupiah(3000));
    }

    public function test_history_defaults_to_current_month_when_month_missing_or_invalid(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 0, 0, 'Asia/Jakarta'));

        $this->makeSale(['date' => '2026-12-02', 'item_name' => 'Barang Desember']);
        $this->makeSale(['date' => '2026-11-02', 'item_name' => 'Barang November']);

        $this->actingAs($this->user)
            ->get('/transactions')
            ->assertOk()
            ->assertSee('Barang Desember')
            ->assertDontSee('Barang November')
            ->assertSee('Riwayat Desember 2026');

        $this->actingAs($this->user)
            ->get('/transactions?month=ngawur')
            ->assertOk()
            ->assertSee('Barang Desember')
            ->assertDontSee('Barang November');
    }

    public function test_empty_month_shows_empty_state_and_record_buttons(): void
    {
        $this->actingAs($this->user)
            ->get('/transactions?month=2026-12')
            ->assertOk()
            ->assertSee('Belum ada transaksi pada bulan ini.')
            ->assertSee('Catat Penjualan')
            ->assertSee('Catat Pengeluaran');
    }

    public function test_history_shows_negative_balance_banner(): void
    {
        $this->makeExpense(['date' => '2026-12-03', 'amount' => 5000]);

        $this->actingAs($this->user)
            ->get('/transactions?month=2026-12')
            ->assertOk()
            ->assertSee('Saldo kas per 31/12/2026 negatif (-Rp5.000).');
    }

    public function test_history_shows_edit_and_delete_controls_with_confirmation_text(): void
    {
        $sale = $this->makeSale();

        $response = $this->actingAs($this->user)->get('/transactions?month=2026-12');

        $response->assertOk()
            ->assertSee(url('/transactions/'.$sale->id.'/edit'), false)
            ->assertSee('action="'.url('/transactions/'.$sale->id).'"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('Hapus transaksi ini? Laporan akan berubah dan tidak dapat dibatalkan.')
            ->assertSee('Hapus');
    }

    public function test_history_guests_are_redirected_to_login(): void
    {
        $this->get('/transactions')->assertRedirect('/login');
    }

    public function test_sale_edit_form_shows_readonly_type_and_prefilled_values(): void
    {
        $sale = $this->makeSale(['item_name' => 'Kaos Polos']);

        $this->actingAs($this->user)
            ->get('/transactions/'.$sale->id.'/edit')
            ->assertOk()
            ->assertSee('Edit Penjualan')
            ->assertSee('Penjualan')
            ->assertSee('value="Kaos Polos"', false)
            ->assertSee('action="'.url('/transactions/'.$sale->id.'/sale').'"', false)
            ->assertSee('name="_method" value="PUT"', false);
    }

    public function test_expense_edit_form_shows_readonly_category_without_select(): void
    {
        $expense = $this->makeExpense(['item_name' => 'Kemasan', 'amount' => 3000]);

        $this->actingAs($this->user)
            ->get('/transactions/'.$expense->id.'/edit')
            ->assertOk()
            ->assertSee('Edit Pengeluaran')
            ->assertSee('Operasional')
            ->assertDontSee('name="category"', false)
            ->assertSee('value="Kemasan"', false)
            ->assertSee('action="'.url('/transactions/'.$expense->id.'/expense').'"', false);
    }

    public function test_update_sale_changes_values_and_ignores_type_and_category_input(): void
    {
        $sale = $this->makeSale();

        $response = $this->actingAs($this->user)->put('/transactions/'.$sale->id.'/sale', [
            'date' => '2026-12-10',
            'type' => 'operational',
            'category' => 'operational',
            'item_name' => 'Kaos Update',
            'cost_price' => '4000',
            'selling_price' => '6000',
        ]);

        $response->assertRedirect('/transactions?month=2026-12');
        $response->assertSessionHas('success', 'Transaksi berhasil diperbarui.');

        $sale->refresh();
        $this->assertSame('sale', $sale->type);
        $this->assertSame('sale', $sale->category);
        $this->assertSame('Kaos Update', $sale->item_name);
        $this->assertSame(4000, $sale->cost_price);
        $this->assertSame(6000, $sale->selling_price);
        $this->assertNull($sale->amount);
        $this->assertSame('2026-12-10', $sale->date->toDateString());
    }

    public function test_update_sale_validates_future_date_and_numbers(): void
    {
        $sale = $this->makeSale();
        $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();

        $this->actingAs($this->user)->from('/transactions/'.$sale->id.'/edit')->put('/transactions/'.$sale->id.'/sale', [
            'date' => $tomorrow,
            'item_name' => '',
            'cost_price' => '',
            'selling_price' => '0',
        ])->assertRedirect('/transactions/'.$sale->id.'/edit')->assertSessionHasErrors(['date', 'item_name', 'cost_price', 'selling_price']);

        $this->assertSame('Kaos', $sale->fresh()->item_name);
    }

    public function test_update_sale_adds_negative_balance_warning(): void
    {
        $sale = $this->makeSale();
        $this->makeExpense(['date' => '2026-12-01', 'amount' => 5000]);

        $response = $this->actingAs($this->user)->put('/transactions/'.$sale->id.'/sale', [
            'date' => '2026-12-02',
            'item_name' => 'Kaos',
            'cost_price' => '3000',
            'selling_price' => '1000',
        ]);

        $response->assertRedirect('/transactions?month=2026-12');
        $response->assertSessionHas('warning', 'Saldo kas per 02/12/2026 menjadi negatif (-Rp4.000). Transaksi tetap disimpan.');
    }

    public function test_update_expense_changes_values_and_keeps_category(): void
    {
        $expense = $this->makeExpense();

        $response = $this->actingAs($this->user)->put('/transactions/'.$expense->id.'/expense', [
            'date' => '2026-12-11',
            'category' => 'sale',
            'type' => 'sale',
            'item_name' => 'Kemasan Baru',
            'amount' => '4500',
        ]);

        $response->assertRedirect('/transactions?month=2026-12');
        $response->assertSessionHas('success', 'Transaksi berhasil diperbarui.');

        $expense->refresh();
        $this->assertSame('operational', $expense->type);
        $this->assertSame('operational', $expense->category);
        $this->assertSame('Kemasan Baru', $expense->item_name);
        $this->assertSame(4500, $expense->amount);
        $this->assertNull($expense->cost_price);
        $this->assertNull($expense->selling_price);
        $this->assertSame('2026-12-11', $expense->date->toDateString());
    }

    public function test_update_expense_validates_and_rejects_invalid_amount(): void
    {
        $expense = $this->makeExpense();

        $this->actingAs($this->user)->from('/transactions/'.$expense->id.'/edit')->put('/transactions/'.$expense->id.'/expense', [
            'date' => '2026-12-11',
            'item_name' => 'Kemasan Baru',
            'amount' => '0',
        ])->assertRedirect('/transactions/'.$expense->id.'/edit')->assertSessionHasErrors('amount');

        $this->assertSame(3000, $expense->fresh()->amount);
    }

    public function test_update_endpoints_reject_wrong_transaction_type_with_404(): void
    {
        $sale = $this->makeSale();
        $expense = $this->makeExpense();

        $this->actingAs($this->user)->put('/transactions/'.$sale->id.'/expense', [
            'date' => '2026-12-10',
            'item_name' => 'X',
            'amount' => '100',
        ])->assertNotFound();

        $this->actingAs($this->user)->put('/transactions/'.$expense->id.'/sale', [
            'date' => '2026-12-10',
            'item_name' => 'X',
            'cost_price' => '100',
            'selling_price' => '200',
        ])->assertNotFound();
    }

    public function test_delete_transaction_hard_deletes_and_redirects_to_its_month(): void
    {
        $sale = $this->makeSale(['date' => '2026-11-30']);

        $response = $this->actingAs($this->user)->delete('/transactions/'.$sale->id);

        $response->assertRedirect('/transactions?month=2026-11');
        $response->assertSessionHas('success', 'Transaksi berhasil dihapus.');
        $response->assertSessionMissing('warning');
        $this->assertSame(0, Transaction::count());
    }

    public function test_delete_transaction_adds_warning_when_today_balance_is_negative(): void
    {
        $sale = $this->makeSale(['date' => '2026-12-02', 'selling_price' => 3500]);
        $this->makeExpense(['date' => '2026-12-03', 'amount' => 5000]);

        $response = $this->actingAs($this->user)->delete('/transactions/'.$sale->id);

        $response->assertRedirect('/transactions?month=2026-12');
        $response->assertSessionHas('warning', 'Saldo kas saat ini menjadi negatif (-Rp5.000).');
        $this->assertSame(1, Transaction::count());
    }

    public function test_missing_transaction_edit_update_delete_return_404(): void
    {
        $this->actingAs($this->user)->get('/transactions/999/edit')->assertNotFound();
        $this->actingAs($this->user)->put('/transactions/999/sale', [])->assertNotFound();
        $this->actingAs($this->user)->delete('/transactions/999')->assertNotFound();
    }
}