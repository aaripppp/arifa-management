<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArifaCreateUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_user_command_allows_an_empty_email(): void
    {
        $this->artisan('arifa:create-user')
            ->expectsQuestion('Nama', 'Akun Tanpa Email')
            ->expectsQuestion('Username', 'akun.tanpa.email')
            ->expectsQuestion('Email', '')
            ->expectsQuestion('Password', 'password-rahasia')
            ->expectsQuestion('Konfirmasi password', 'password-rahasia')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'username' => 'akun.tanpa.email',
            'email' => null,
        ]);
    }
}
