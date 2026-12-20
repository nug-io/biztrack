<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_sale_create_form_is_displayed_with_today_default(): void
    {
        $today = now('Asia/Jakarta')->toDateString();

        $this->actingAs($this->user)
            ->get('/transactions/sale/create')
            ->assertOk()
            ->assertSee('Catat Penjualan')
            ->assertSee('value="'.$today.'"', false)
            ->assertSee('Isi sama dengan harga jual bila harga beli tidak diketahui atau tidak ingin mencatat modal.');
    }

    public function test_guest_cannot_open_sale_form(): void
    {
        $this->get('/transactions/sale/create')->assertRedirect('/login');
    }

    public function test_store_sale_saves_transaction_and_redirects_to_month(): void
    {
        $response = $this->actingAs($this->user)->post('/transactions/sale', [
            'date' => '2026-12-02',
            'item_name' => 'Kaos',
            'cost_price' => '3000',
            'selling_price' => '3500',
        ]);

        $response->assertRedirect('/transactions?month=2026-12');
        $response->assertSessionHas('success', 'Transaksi berhasil disimpan.');
        $response->assertSessionMissing('warning');

        $transaction = Transaction::sole();
        $this->assertSame($this->user->id, $transaction->user_id);
        $this->assertSame('sale', $transaction->type);
        $this->assertSame('sale', $transaction->category);
        $this->assertSame('Kaos', $transaction->item_name);
        $this->assertSame(3000, $transaction->cost_price);
        $this->assertSame(3500, $transaction->selling_price);
        $this->assertNull($transaction->amount);
        $this->assertSame('2026-12-02', $transaction->date->toDateString());
    }

    public function test_sale_with_selling_price_below_cost_price_is_allowed(): void
    {
        $this->actingAs($this->user)->post('/transactions/sale', [
            'date' => '2026-12-02',
            'item_name' => 'Barang rugi',
            'cost_price' => '10000',
            'selling_price' => '7000',
        ])->assertRedirect('/transactions?month=2026-12');

        $this->assertSame(1, Transaction::count());
    }

    public function test_sale_does_not_create_automatic_cash_out(): void
    {
        $this->actingAs($this->user)->post('/transactions/sale', [
            'date' => '2026-12-02',
            'item_name' => 'Kaos',
            'cost_price' => '3000',
            'selling_price' => '3500',
        ]);

        $this->assertSame(1, Transaction::count());
        $this->assertSame(0, Transaction::where('type', '!=', 'sale')->count());
    }

    public function test_backdated_sale_is_allowed_but_future_date_is_rejected(): void
    {
        $this->actingAs($this->user)->post('/transactions/sale', [
            'date' => '2020-01-15',
            'item_name' => 'Kaos lama',
            'cost_price' => '1000',
            'selling_price' => '2000',
        ])->assertRedirect('/transactions?month=2020-01');

        $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();

        $this->actingAs($this->user)->from('/transactions/sale/create')->post('/transactions/sale', [
            'date' => $tomorrow,
            'item_name' => 'Kaos besok',
            'cost_price' => '1000',
            'selling_price' => '2000',
        ])->assertRedirect('/transactions/sale/create')->assertSessionHasErrors('date');

        $errors = session('errors')->getBag('default');
        $this->assertContains('Tanggal tidak boleh melewati hari ini.', $errors->get('date'));
        $this->assertSame(1, Transaction::count());
    }

    public function test_sale_validation_errors_use_indonesian_messages(): void
    {
        $this->actingAs($this->user)->from('/transactions/sale/create')->post('/transactions/sale', [
            'date' => '',
            'item_name' => '',
            'cost_price' => '',
            'selling_price' => '',
        ])->assertRedirect('/transactions/sale/create')->assertSessionHasErrors(['date', 'item_name', 'cost_price', 'selling_price']);

        $errors = session('errors')->getBag('default');
        $this->assertContains('Tanggal wajib diisi.', $errors->get('date'));
        $this->assertContains('Nama barang wajib diisi.', $errors->get('item_name'));
        $this->assertContains('Harga beli wajib diisi.', $errors->get('cost_price'));
        $this->assertContains('Harga jual wajib diisi.', $errors->get('selling_price'));
    }

    public function test_sale_validation_rejects_invalid_numbers(): void
    {
        $this->actingAs($this->user)->from('/transactions/sale/create')->post('/transactions/sale', [
            'date' => '2026-12-02',
            'item_name' => 'Kaos',
            'cost_price' => '-1',
            'selling_price' => '0',
        ])->assertSessionHasErrors(['cost_price', 'selling_price']);

        $errors = session('errors')->getBag('default');
        $this->assertContains('Harga beli harus berupa angka bulat minimal 0.', $errors->get('cost_price'));
        $this->assertContains('Harga jual harus berupa angka bulat minimal 1.', $errors->get('selling_price'));
    }

    public function test_sale_validation_rejects_non_integer_and_too_long_name(): void
    {
        $this->actingAs($this->user)->from('/transactions/sale/create')->post('/transactions/sale', [
            'date' => '2026-12-02',
            'item_name' => str_repeat('a', 256),
            'cost_price' => '3.500',
            'selling_price' => 'abc',
        ])->assertSessionHasErrors(['item_name', 'cost_price', 'selling_price']);

        $errors = session('errors')->getBag('default');
        $this->assertContains('Nama barang maksimal 255 karakter.', $errors->get('item_name'));
        $this->assertContains('Harga beli harus berupa angka bulat minimal 0.', $errors->get('cost_price'));
        $this->assertContains('Harga jual harus berupa angka bulat minimal 1.', $errors->get('selling_price'));
    }

    public function test_sale_validation_accepts_zero_cost_price(): void
    {
        $this->actingAs($this->user)->post('/transactions/sale', [
            'date' => '2026-12-02',
            'item_name' => 'Hadiah',
            'cost_price' => '0',
            'selling_price' => '5000',
        ])->assertRedirect('/transactions?month=2026-12');

        $this->assertSame(0, Transaction::sole()->cost_price);
    }

    public function test_store_sale_adds_negative_balance_warning(): void
    {
        Transaction::create([
            'user_id' => $this->user->id,
            'date' => '2026-12-02',
            'type' => 'stock_purchase',
            'category' => 'stock_purchase',
            'item_name' => 'Stok',
            'amount' => 5000,
        ]);

        $response = $this->actingAs($this->user)->post('/transactions/sale', [
            'date' => '2026-12-02',
            'item_name' => 'Kaos',
            'cost_price' => '1000',
            'selling_price' => '3500',
        ]);

        $response->assertRedirect('/transactions?month=2026-12');
        $response->assertSessionHas('success', 'Transaksi berhasil disimpan.');
        $response->assertSessionHas('warning', 'Saldo kas per 02/12/2026 menjadi negatif (-Rp1.500). Transaksi tetap disimpan.');
        $this->assertSame(2, Transaction::count());
    }
}