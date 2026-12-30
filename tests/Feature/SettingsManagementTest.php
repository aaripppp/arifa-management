<?php

namespace Tests\Feature;

use App\Livewire\Settings\SettingsManagement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_inactive_users_cannot_access_settings(): void
    {
        $this->get(route('settings.index'))->assertRedirect(route('login'));

        $inactiveUser = User::factory()->create(['is_active' => false]);

        $this->actingAs($inactiveUser)
            ->get(route('settings.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_can_update_profile_with_normalized_username_and_unique_validation(): void
    {
        $user = User::factory()->create([
            'username' => 'old.username',
            'email' => 'old@example.com',
        ]);
        User::factory()->create([
            'username' => 'used.username',
            'email' => 'used@example.com',
        ]);
        $this->actingAs($user);

        Livewire::test(SettingsManagement::class)
            ->set('profileName', 'Nama Baru')
            ->set('profileUsername', '  NEW.USERNAME  ')
            ->set('profileEmail', 'new@example.com')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('new.username', $user->username);
        $this->assertSame('new@example.com', $user->email);

        Livewire::test(SettingsManagement::class)
            ->set('profileUsername', 'used.username')
            ->set('profileEmail', 'used@example.com')
            ->call('saveProfile')
            ->assertHasErrors(['profileUsername', 'profileEmail']);

        Livewire::test(SettingsManagement::class)
            ->set('profileEmail', 'not-an-email')
            ->call('saveProfile')
            ->assertHasErrors('profileEmail');
    }

    public function test_multiple_accounts_can_be_created_without_email(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(SettingsManagement::class)
            ->set('accountName', 'Akun Tanpa Email 1')
            ->set('accountUsername', 'tanpa.email.satu')
            ->set('accountEmail', '')
            ->set('accountPassword', 'password-satu')
            ->set('accountPasswordConfirmation', 'password-satu')
            ->call('saveAccount')
            ->assertHasNoErrors();

        Livewire::test(SettingsManagement::class)
            ->set('accountName', 'Akun Tanpa Email 2')
            ->set('accountUsername', 'tanpa.email.dua')
            ->set('accountEmail', '')
            ->set('accountPassword', 'password-dua')
            ->set('accountPasswordConfirmation', 'password-dua')
            ->call('saveAccount')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'username' => 'tanpa.email.satu',
            'email' => null,
        ]);
        $this->assertDatabaseHas('users', [
            'username' => 'tanpa.email.dua',
            'email' => null,
        ]);

        Livewire::test(SettingsManagement::class)
            ->assertSee('—');
    }

    public function test_existing_profile_email_can_be_removed(): void
    {
        $user = User::factory()->create(['email' => 'existing@example.com']);
        $this->actingAs($user);

        Livewire::test(SettingsManagement::class)
            ->set('profileEmail', '')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => null,
        ]);
    }

    public function test_account_email_invalid_and_duplicate_values_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        User::factory()->create(['email' => 'duplicate@example.com']);

        Livewire::test(SettingsManagement::class)
            ->set('accountName', 'Invalid Email')
            ->set('accountUsername', 'invalid.email')
            ->set('accountEmail', 'not-an-email')
            ->set('accountPassword', 'password-baru')
            ->set('accountPasswordConfirmation', 'password-baru')
            ->call('saveAccount')
            ->assertHasErrors('accountEmail');

        Livewire::test(SettingsManagement::class)
            ->set('accountName', 'Duplicate Email')
            ->set('accountUsername', 'duplicate.email')
            ->set('accountEmail', 'duplicate@example.com')
            ->set('accountPassword', 'password-baru')
            ->set('accountPasswordConfirmation', 'password-baru')
            ->call('saveAccount')
            ->assertHasErrors('accountEmail');
    }

    public function test_user_can_change_password_and_wrong_current_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'password-lama']);
        $oldRememberToken = $user->remember_token;
        $this->actingAs($user);

        Livewire::test(SettingsManagement::class)
            ->set('currentPassword', 'password-salah')
            ->set('newPassword', 'password-baru')
            ->set('newPasswordConfirmation', 'password-baru')
            ->call('changePassword')
            ->assertHasErrors('currentPassword');

        Livewire::test(SettingsManagement::class)
            ->set('currentPassword', 'password-lama')
            ->set('newPassword', 'password-baru')
            ->set('newPasswordConfirmation', 'password-baru')
            ->call('changePassword')
            ->assertHasNoErrors()
            ->assertSet('currentPassword', '')
            ->assertSet('newPassword', '')
            ->assertSet('newPasswordConfirmation', '');

        $user->refresh();
        $this->assertTrue(Hash::check('password-baru', $user->password));
        $this->assertNotSame($oldRememberToken, $user->remember_token);
    }

    public function test_changing_own_password_keeps_current_session_and_invalidates_other_database_sessions(): void
    {
        config()->set('session.driver', 'database');
        $user = User::factory()->create(['password' => 'password-lama']);
        $this->actingAs($user);
        $currentSessionId = session()->getId();

        DB::table('sessions')->insert([
            [
                'id' => $currentSessionId,
                'user_id' => $user->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'current-device',
                'payload' => base64_encode('current'),
                'last_activity' => now()->timestamp,
            ],
            [
                'id' => 'other-device-session',
                'user_id' => $user->id,
                'ip_address' => '127.0.0.2',
                'user_agent' => 'other-device',
                'payload' => base64_encode('other'),
                'last_activity' => now()->timestamp,
            ],
        ]);

        Livewire::test(SettingsManagement::class)
            ->set('currentPassword', 'password-lama')
            ->set('newPassword', 'password-baru')
            ->set('newPasswordConfirmation', 'password-baru')
            ->call('changePassword')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($currentSessionId, session()->getId());
        $this->assertDatabaseCount('sessions', 1);
        $this->assertDatabaseHas('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session']);
    }

    public function test_user_can_create_and_edit_account(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(SettingsManagement::class)
            ->set('accountName', 'Akun Keluarga')
            ->set('accountUsername', '  FAMILY.USER  ')
            ->set('accountEmail', 'family@example.com')
            ->set('accountPassword', 'password-keluarga')
            ->set('accountPasswordConfirmation', 'password-keluarga')
            ->call('saveAccount')
            ->assertHasNoErrors();

        $account = User::query()->where('email', 'family@example.com')->firstOrFail();
        $this->assertSame('family.user', $account->username);
        $this->assertTrue(Hash::check('password-keluarga', $account->password));
        $this->assertTrue($account->is_active);

        Livewire::test(SettingsManagement::class)
            ->call('editAccount', $account->id)
            ->set('accountName', 'Akun Keluarga Updated')
            ->set('accountUsername', 'family.updated')
            ->set('accountEmail', 'family.updated@example.com')
            ->call('saveAccount')
            ->assertHasNoErrors();

        $account->refresh();
        $this->assertSame('Akun Keluarga Updated', $account->name);
        $this->assertSame('family.updated', $account->username);
        $this->assertSame('family.updated@example.com', $account->email);
    }

    public function test_user_can_reset_another_account_password_with_security_confirmation(): void
    {
        $owner = User::factory()->create(['password' => 'owner-password']);
        $target = User::factory()->create(['password' => 'old-target-password']);
        $oldRememberToken = $target->remember_token;
        $this->actingAs($owner);

        Livewire::test(SettingsManagement::class)
            ->call('openResetPasswordModal', $target->id)
            ->set('resetPassword', 'new-target-password')
            ->set('resetPasswordConfirmation', 'new-target-password')
            ->set('resetCurrentPassword', 'owner-password')
            ->call('resetAccountPassword')
            ->assertHasNoErrors();

        $target->refresh();
        $this->assertTrue(Hash::check('new-target-password', $target->password));
        $this->assertNotSame($oldRememberToken, $target->remember_token);
    }

    public function test_account_status_rules_prevent_self_deactivation_and_last_active_account(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner);

        Livewire::test(SettingsManagement::class)
            ->call('toggleAccountStatus', $owner->id, false);

        $this->assertTrue($owner->refresh()->is_active);

        Livewire::test(SettingsManagement::class)
            ->call('toggleAccountStatus', $other->id, false);

        $this->assertFalse($other->refresh()->is_active);

        Livewire::test(SettingsManagement::class)
            ->call('toggleAccountStatus', $other->id, true)
            ->assertHasNoErrors();

        $this->assertTrue($other->refresh()->is_active);
        Livewire::test(SettingsManagement::class)
            ->call('toggleAccountStatus', $other->id, false);
        $this->actingAs($other->refresh());
        $this->get(route('settings.index'))->assertRedirect(route('login'));
    }

    public function test_account_search_filter_and_pagination_work(): void
    {
        $this->actingAs(User::factory()->create());
        User::factory()->count(11)->create(['name' => 'Keluarga Arifa']);
        User::factory()->create(['name' => 'Nama Berbeda', 'username' => 'berbeda.user']);

        Livewire::test(SettingsManagement::class)
            ->set('perPage', 10)
            ->set('searchAccount', 'berbeda')
            ->assertSee('berbeda.user')
            ->set('statusFilter', 'inactive')
            ->call('resetFilters')
            ->assertSet('searchAccount', '')
            ->assertSet('statusFilter', '')
            ->assertSet('perPage', 10);
    }
}
