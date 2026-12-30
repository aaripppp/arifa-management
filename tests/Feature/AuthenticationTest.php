<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_user_can_login_with_normalized_username_and_reach_dashboard(): void
    {
        $user = User::factory()->create([
            'username' => 'arifa.admin',
            'password' => 'password-rahasia',
        ]);

        Livewire::test(Login::class)
            ->set('username', 'ARIFA.ADMIN')
            ->set('password', 'password-rahasia')
            ->set('remember', true)
            ->call('authenticate')
            ->assertRedirectToRoute('dashboard');

        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertOk()->assertSee($user->name);
    }

    public function test_user_without_email_can_login_with_username_and_password(): void
    {
        $user = User::factory()->create([
            'username' => 'arifa.noemail',
            'email' => null,
            'password' => 'password-rahasia',
        ]);

        Livewire::test(Login::class)
            ->set('username', $user->username)
            ->set('password', 'password-rahasia')
            ->call('authenticate')
            ->assertRedirectToRoute('dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_show_indonesian_error(): void
    {
        User::factory()->create(['username' => 'arifa.admin']);

        Livewire::test(Login::class)
            ->set('username', 'arifa.admin')
            ->set('password', 'password-salah')
            ->call('authenticate')
            ->assertHasErrors(['username' => ['Username atau password yang Anda masukkan salah.']]);

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login_or_access_dashboard(): void
    {
        $user = User::factory()->create([
            'username' => 'arifa.inactive',
            'is_active' => false,
        ]);

        Livewire::test(Login::class)
            ->set('username', $user->username)
            ->set('password', 'password')
            ->call('authenticate')
            ->assertHasErrors(['username' => ['Username atau password yang Anda masukkan salah.']]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_authenticated_user_is_redirected_away_from_login(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('login'))->assertRedirect(route('dashboard'));
    }

    public function test_dashboard_uses_the_authenticated_admin_layout(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Arifa Management')
            ->assertSee('Penjualan')
            ->assertSee('Pengaturan')
            ->assertSee('toastManager')
            ->assertSee('confirmationDialog');
    }

    public function test_logout_invalidates_session_and_redirects_to_login(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertFalse(Auth::check());
    }

    public function test_registration_endpoint_is_not_available(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
