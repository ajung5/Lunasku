<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('lunasaku:admin', function () {
    $name = trim((string) $this->ask('Nama admin'));
    $email = strtolower(trim((string) $this->ask('Email admin')));
    $password = $this->secret('Password admin (minimal 12 karakter)');
    $confirm = $this->secret('Ulangi password');
    $check = Validator::make(
        [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $confirm,
        ],
        [
            'name' => 'required|max:100',
            'email' => 'required|email|max:254|unique:users,email',
            'password' => 'required|string|min:12|max:64|confirmed',
        ],
    );
    if ($check->fails() || strlen((string) $password) > 72) {
        $this->error($check->errors()->first() ?: 'Password maksimal 72 byte.');

        return 1;
    }
    $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
    $user->role = 'admin';
    $user->save();
    $this->info('Akun Admin berhasil dibuat.');

    return 0;
})->purpose('Buat akun Admin melalui terminal server');

Schedule::command('lunasku:remind')->hourly()->between('08:00', '22:00')
    ->timezone('Asia/Jakarta')->withoutOverlapping(60);
