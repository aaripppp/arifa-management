<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

#[Signature('arifa:create-user')]
#[Description('Membuat akun awal Arifa Management')]
class ArifaCreateUser extends Command
{
    public function handle(): int
    {
        $name = $this->askForName();
        $username = $this->askForUsername();
        $email = $this->askForEmail();
        $password = $this->askForPassword();

        User::create([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => Hash::make($password),
            'is_active' => true,
        ]);

        $this->info('Akun Arifa Management berhasil dibuat.');

        return self::SUCCESS;
    }

    private function askForName(): string
    {
        do {
            $name = trim($this->ask('Nama'));

            if ($name === '') {
                $this->error('Nama wajib diisi.');
            }
        } while ($name === '');

        return $name;
    }

    private function askForUsername(): string
    {
        do {
            $username = Str::lower(trim($this->ask('Username')));

            if ($username === '' || ! preg_match('/^[a-z0-9][a-z0-9._-]*$/', $username)) {
                $this->error('Username hanya boleh berisi huruf kecil, angka, titik, garis bawah, atau tanda hubung.');

                continue;
            }

            if (User::where('username', $username)->exists()) {
                $this->error('Username tersebut sudah digunakan.');
                $username = '';
            }
        } while ($username === '');

        return $username;
    }

    private function askForEmail(): ?string
    {
        do {
            $email = trim($this->ask('Email'));

            if ($email === '') {
                return null;
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->error('Email tidak valid.');
                $email = '';

                continue;
            }

            if (User::where('email', $email)->exists()) {
                $this->error('Email tersebut sudah digunakan.');
                $email = '';
            }
        } while ($email === '');

        return $email;
    }

    private function askForPassword(): string
    {
        do {
            $password = $this->secret('Password');

            if (! is_string($password) || strlen($password) < 8) {
                $this->error('Password minimal 8 karakter.');
                $password = '';

                continue;
            }

            $confirmation = $this->secret('Konfirmasi password');

            if ($password !== $confirmation) {
                $this->error('Konfirmasi password tidak cocok.');
                $password = '';
            }
        } while ($password === '');

        return $password;
    }
}
