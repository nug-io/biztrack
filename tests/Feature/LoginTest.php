<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'username' => 'pemilik',
            'password' => 'rahasia123',
        ]);
    }

    public function test_login_page_is_available_for_guests(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk')
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false);
    }

    public function test_login_page_redirects_to_setup_when_no_user_exists(): void
    {
        User::query()->delete();

        $this->get('/login')->assertRedirect('/setup');
    }
    public function test_root_redirects_guest_to_login_when_user_exists(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_login_with_valid_credentials_authenticates_and_regenerates_session(): void
    {
        $oldSessionId = session()->getId();

        $response = $this->post('/login', [
            'username' => 'pemilik',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($this->user);
        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_login_redirects_to_intended_url(): void
    {
        $this->get('/')->assertRedirect('/login');

        $response = $this->post('/login', [
            'username' => 'pemilik',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/');
    }

    public function test_login_with_wrong_password_shows_indonesian_error_and_keeps_username(): void
    {
        $this->from('/login')
            ->post('/login', [
                'username' => 'pemilik',
                'password' => 'salah123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username')
            ->assertSessionHasInput('username', 'pemilik');

        $this->assertGuest();

        $errors = session('errors')->getBag('default');
        $this->assertContains('Username atau password salah.', $errors->get('username'));
    }

    public function test_login_with_unknown_username_shows_same_error(): void
    {
        $this->from('/login')
            ->post('/login', [
                'username' => 'tidakada',
                'password' => 'rahasia123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $errors = session('errors')->getBag('default');
        $this->assertContains('Username atau password salah.', $errors->get('username'));
    }

    public function test_login_validation_requires_username_and_password(): void
    {
        $this->from('/login')
            ->post('/login', [])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['username', 'password']);

        $errors = session('errors')->getBag('default');
        $this->assertContains('Username wajib diisi.', $errors->get('username'));
        $this->assertContains('Password wajib diisi.', $errors->get('password'));
    }

    public function test_login_remember_me_sets_remember_token(): void
    {
        $response = $this->post('/login', [
            'username' => 'pemilik',
            'password' => 'rahasia123',
            'remember' => '1',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($this->user);
        $this->assertNotNull($this->user->fresh()->remember_token);
        $this->assertSame($this->user->fresh()->remember_token, $this->user->remember_token);
    }

    public function test_authenticated_user_is_redirected_away_from_login_and_setup(): void
    {
        $this->actingAs($this->user)->get('/login')->assertRedirect('/');
        $this->actingAs($this->user)->get('/setup')->assertRedirect('/');
    }

    public function test_login_is_rate_limited_after_five_failed_attempts_per_username_and_ip(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')
                ->post('/login', [
                    'username' => 'pemilik',
                    'password' => 'salah123',
                ])
                ->assertRedirect('/login')
                ->assertSessionHasErrors('username');
        }

        $response = $this->from('/login')->post('/login', [
            'username' => 'pemilik',
            'password' => 'salah123',
        ]);

        $response->assertStatus(429);
        $response->assertSee('Terlalu banyak percobaan login. Coba lagi dalam');
        $this->assertGuest();
    }

    public function test_rate_limit_is_per_username_and_does_not_affect_other_username(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'username' => 'pemilik',
                'password' => 'salah123',
            ]);
        }

        $this->from('/login')->post('/login', [
            'username' => 'pemilik',
            'password' => 'salah123',
        ])->assertStatus(429);

        $this->post('/login', [
            'username' => 'lain',
            'password' => 'salah123',
        ])->assertRedirect('/login');

        $this->post('/login', [
            'username' => 'pemilik',
            'password' => 'salah123',
        ])->assertStatus(429);
    }

    public function test_logout_clears_session_and_redirects_to_login(): void
    {
        $this->actingAs($this->user);

        $response = $this->post('/logout');

        $response->assertRedirect('/login');
        $response->assertSessionHas('success', 'Berhasil logout.');
        $this->assertGuest();

        $this->get('/')->assertRedirect('/login');
    }
}