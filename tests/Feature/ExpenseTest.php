<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ExpenseTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_expense_create_form_is_displayed_with_categories_and_stock_hint(): void
    {
        $today = now('Asia/Jakarta')->toDateString();

        $this->actingAs($this->user)
            ->get('/transactions/expense/create')
            ->assertOk()
            ->assertSee('Catat Pengeluaran')
            ->assertSee('value="'.$today.'"', false)
            ->assertSee('Beli stok barang')
            ->assertSee('Operasional')
            ->assertSee('Lain-lain')
            ->assertSee('Catat saat membayar supplier. Jangan catat stok yang sudah dimiliki sebelum BizTrack dipakai.');
    }

    public function test_guest_cannot_open_expense_form(): void
    {
        $this->get('/transactions/expense/create')->assertRedirect('/login');
    }

    public function test_store_expense_saves_each_category_correctly(): void
    {
        $cases = [
            'stock_purchase' => 20000,
            'operational' => 3000,
            'other' => 1500,
        ];

        foreach ($cases as $category => $amount) {
            $response = $this->actingAs($this->user)->post('/transactions/expense', [
                'date' => '2026-12-03',
                'category' => $category,
                'item_name' => 'Item '.$category,
                'amount' => (string) $amount,
            ]);

            $response->assertRedirect('/transactions?month=2026-12');
            $response->assertSessionHas('success', 'Transaksi berhasil disimpan.');
        }

        $this->assertSame(3, Transaction::count());

        foreach ($cases as $category => $amount) {
            $transaction = Transaction::where('category', $category)->sole();
            $this->assertSame($category, $transaction->type);
            $this->assertSame($category, $transaction->category);
            $this->assertSame($this->user->id, $transaction->user_id);
            $this->assertSame($amount, $transaction->amount);
            $this->assertNull($transaction->cost_price);
            $this->assertNull($transaction->selling_price);
            $this->assertSame('Item '.$category, $transaction->item_name);
            $this->assertSame('2026-12-03', $transaction->date->toDateString());
        }
    }

    public function test_expense_validation_errors_use_indonesian_messages(): void
    {
        $this->actingAs($this->user)->from('/transactions/expense/create')->post('/transactions/expense', [
            'date' => '',
            'category' => '',
            'item_name' => '',
            'amount' => '',
        ])->assertRedirect('/transactions/expense/create')->assertSessionHasErrors(['date', 'category', 'item_name', 'amount']);

        $errors = session('errors')->getBag('default');
        $this->assertContains('Tanggal wajib diisi.', $errors->get('date'));
        $this->assertContains('Kategori wajib dipilih.', $errors->get('category'));
        $this->assertContains('Nama item wajib diisi.', $errors->get('item_name'));
        $this->assertContains('Nominal wajib diisi.', $errors->get('amount'));
    }

    public function test_expense_validation_rejects_invalid_category_and_numbers(): void
    {
        $this->actingAs($this->user)->from('/transactions/expense/create')->post('/transactions/expense', [
            'date' => '2026-12-03',
            'category' => 'sale',
            'item_name' => 'Kemasan',
            'amount' => '0',
        ])->assertSessionHasErrors(['category', 'amount']);

        $errors = session('errors')->getBag('default');
        $this->assertContains('Kategori wajib dipilih.', $errors->get('category'));
        $this->assertContains('Nominal harus berupa angka bulat minimal 1.', $errors->get('amount'));
    }

    public function test_expense_validation_rejects_too_long_name_and_non_integer_amount(): void
    {
        $this->actingAs($this->user)->from('/transactions/expense/create')->post('/transactions/expense', [
            'date' => '2026-12-03',
            'category' => 'operational',
            'item_name' => str_repeat('a', 256),
            'amount' => '3.000',
        ])->assertSessionHasErrors(['item_name', 'amount']);

        $errors = session('errors')->getBag('default');
        $this->assertContains('Nama item maksimal 255 karakter.', $errors->get('item_name'));
        $this->assertContains('Nominal harus berupa angka bulat minimal 1.', $errors->get('amount'));
    }

    public function test_backdated_expense_is_allowed_but_future_date_is_rejected(): void
    {
        $this->actingAs($this->user)->post('/transactions/expense', [
            'date' => '2020-01-15',
            'category' => 'other',
            'item_name' => 'Lama',
            'amount' => '500',
        ])->assertRedirect('/transactions?month=2020-01');

        $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();

        $this->actingAs($this->user)->from('/transactions/expense/create')->post('/transactions/expense', [
            'date' => $tomorrow,
            'category' => 'other',
            'item_name' => 'Besok',
            'amount' => '500',
        ])->assertRedirect('/transactions/expense/create')->assertSessionHasErrors('date');

        $errors = session('errors')->getBag('default');
        $this->assertContains('Tanggal tidak boleh melewati hari ini.', $errors->get('date'));
        $this->assertSame(1, Transaction::count());
    }

    public function test_store_expense_adds_negative_balance_warning(): void
    {
        $response = $this->actingAs($this->user)->post('/transactions/expense', [
            'date' => '2026-12-03',
            'category' => 'stock_purchase',
            'item_name' => 'Stok kaos',
            'amount' => '20000',
        ]);

        $response->assertRedirect('/transactions?month=2026-12');
        $response->assertSessionHas('success', 'Transaksi berhasil disimpan.');
        $response->assertSessionHas('warning', 'Saldo kas per 03/12/2026 menjadi negatif (-Rp20.000). Transaksi tetap disimpan.');
        $this->assertSame(1, Transaction::count());
    }
}