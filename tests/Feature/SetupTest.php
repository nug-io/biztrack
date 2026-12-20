<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_setup_when_no_user_exists(): void
    {
        $this->get('/')->assertRedirect('/setup');
    }

    public function test_setup_page_is_available_when_no_user_exists(): void
    {
        $this->get('/setup')
            ->assertOk()
            ->assertSee('Setup Akun Pertama')
            ->assertSee('Buat Akun');
    }

    public function test_setup_creates_first_user_logs_in_and_hashes_password(): void
    {
        $response = $this->post('/setup', [
            'username' => 'pemilik',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();

        $user = User::sole();
        $this->assertSame('pemilik', $user->username);
        $this->assertSame('pemilik', $user->name);
        $this->assertNotSame('rahasia123', $user->password);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_setup_redirects_to_dashboard_with_success_flash(): void
    {
        $this->followingRedirects()->post('/setup', [
            'username' => 'pemilik',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertOk()->assertSee('Akun berhasil dibuat.');
    }

    public function test_setup_is_closed_after_first_user_exists(): void
    {
        User::factory()->create(['username' => 'pemilik']);

        $this->get('/setup')->assertRedirect('/login');
        $this->post('/setup', [
            'username' => 'kedua',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/login');

        $this->assertSame(1, User::count());
    }

    public function test_setup_redirects_authenticated_user_to_root(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/setup')->assertRedirect('/');
    }

    public function test_setup_validates_username_and_password(): void
    {
        $this->from('/setup')->post('/setup', [
            'username' => 'a',
            'password' => 'pendek',
            'password_confirmation' => 'beda',
        ])->assertRedirect('/setup')->assertSessionHasErrors(['username', 'password']);

        $this->assertSame(0, User::count());
    }

    public function test_setup_validates_username_format_and_required_fields(): void
    {
        $this->from('/setup')->post('/setup', [
            'username' => 'spasi tidak boleh',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect('/setup')->assertSessionHasErrors(['username', 'password']);

        $errors = session('errors')->getBag('default');
        $this->assertContains('Username 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau strip.', $errors->get('username'));
        $this->assertContains('Password wajib diisi.', $errors->get('password'));
    }

    public function test_setup_password_confirmation_message(): void
    {
        $this->from('/setup')->post('/setup', [
            'username' => 'pemilik',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia124',
        ])->assertRedirect('/setup')->assertSessionHasErrors('password');

        $errors = session('errors')->getBag('default');
        $this->assertContains('Konfirmasi password tidak sama.', $errors->get('password'));
    }
}
