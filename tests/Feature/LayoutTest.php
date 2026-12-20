<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_internal_layout_shows_header_and_navigation(): void
    {
        $response = $this->actingAs($this->user)->get('/');

        $response->assertOk()
            ->assertSee('BizTrack')
            ->assertSee('Ringkasan')
            ->assertSee('Riwayat')
            ->assertSee('Keluar')
            ->assertSee('css/app.css', false)
            ->assertSee('js/app.js', false);
    }

    public function test_navigation_marks_active_page(): void
    {
        $response = $this->actingAs($this->user)->get('/');

        $response->assertSee('class="nav-link active"', false);
        $response->assertSee('aria-current="page"', false);
    }

    public function test_transactions_page_uses_internal_layout(): void
    {
        $response = $this->actingAs($this->user)->get('/transactions');

        $response->assertOk()
            ->assertSee('Riwayat Transaksi')
            ->assertSee('Keluar');
    }

    public function test_logout_button_is_a_post_form_with_csrf(): void
    {
        $this->actingAs($this->user)
            ->get('/')
            ->assertSee('action="'.url('/logout').'"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_flash_success_message_is_displayed(): void
    {
        $this->actingAs($this->user)
            ->withSession(['success' => 'Transaksi berhasil disimpan.'])
            ->get('/')
            ->assertSee('Transaksi berhasil disimpan.');
    }

    public function test_flash_warning_message_is_displayed_with_warning_label(): void
    {
        $this->actingAs($this->user)
            ->withSession(['warning' => 'Saldo kas per 20/12/2026 menjadi negatif (-Rp5.000). Transaksi tetap disimpan.'])
            ->get('/')
            ->assertSee('Peringatan')
            ->assertSee('Saldo kas per 20/12/2026 menjadi negatif (-Rp5.000). Transaksi tetap disimpan.');
    }

    public function test_guest_cannot_access_transactions_placeholder(): void
    {
        $this->get('/transactions')->assertRedirect('/login');
    }
}