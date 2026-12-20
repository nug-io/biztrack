<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_internal_get_routes_redirect_guests_to_login_when_user_exists(): void
    {
        User::factory()->create();
        $transaction = Transaction::factory()->for(User::first())->create();

        $paths = [
            '/',
            '/transactions',
            '/transactions?month=2026-12',
            '/transactions/sale/create',
            '/transactions/expense/create',
            '/transactions/'.$transaction->id.'/edit',
            '/export/csv?month=2026-12',
        ];

        foreach ($paths as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_internal_routes_redirect_to_setup_when_no_user_exists(): void
    {
        $this->get('/')->assertRedirect('/setup');
        $this->get('/transactions')->assertRedirect('/setup');
        $this->get('/transactions/sale/create')->assertRedirect('/setup');
        $this->get('/transactions/expense/create')->assertRedirect('/setup');
        $this->get('/export/csv?month=2026-12')->assertRedirect('/setup');
    }

    public function test_write_routes_redirect_guests_to_login(): void
    {
        User::factory()->create();
        $transaction = Transaction::factory()->for(User::first())->create();

        $this->post('/transactions/sale', [])->assertRedirect('/login');
        $this->post('/transactions/expense', [])->assertRedirect('/login');
        $this->put('/transactions/'.$transaction->id.'/sale', [])->assertRedirect('/login');
        $this->put('/transactions/'.$transaction->id.'/expense', [])->assertRedirect('/login');
        $this->delete('/transactions/'.$transaction->id)->assertRedirect('/login');
        $this->post('/logout')->assertRedirect('/login');
    }

    public function test_guest_cannot_access_any_page_without_a_user(): void
    {
        $this->get('/login')->assertRedirect('/setup');
        $this->get('/setup')->assertOk();
    }

    public function test_authenticated_user_is_redirected_to_root_from_login_and_setup(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/login')->assertRedirect('/');
        $this->actingAs($user)->get('/setup')->assertRedirect('/');
    }

    public function test_there_is_no_public_registration_route(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }
}