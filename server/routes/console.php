<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

Artisan::command('sunoboom:user-add {email}', function (): int {
    $email = strtolower(trim($this->argument('email')));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        $this->error('Укажи корректный email.');
        return 1;
    }
    if (User::where('email', $email)->exists()) {
        $this->error('Такая учётная запись уже есть.');
        return 1;
    }
    $password = (string) $this->secret('Пароль (от 12 до 72 байт)');
    if (strlen($password) < 12 || strlen($password) > 72) {
        $this->error('Пароль должен содержать от 12 до 72 байт.');
        return 1;
    }
    if ($password !== (string) $this->secret('Повтори пароль')) {
        $this->error('Пароли не совпадают.');
        return 1;
    }
    User::create(['email' => $email, 'password' => Hash::make($password)]);
    $this->info('Пользователь создан.');
    return 0;
})->purpose('Создать пользователя без публичной регистрации');

Artisan::command('sunoboom:admin-grant {email}', function (): int {
    $user = User::where('email', strtolower(trim($this->argument('email'))))->first();
    if (! $user) {
        $this->error('Сначала создай учётную запись командой sunoboom:user-add.');
        return 1;
    }
    $user->is_admin = true;
    $user->save();
    if (User::where('is_admin', true)->count() === 1 && !User::where('is_owner', true)->exists()) {
        $user->is_owner = true;
        $user->save();
    }
    $this->info('Администратору открыт список заявок.');
    return 0;
})->purpose('Выдать администратору доступ к заявкам');


Artisan::command('sunoboom:owner-grant {email}', function (): int {
    $user = User::where('email', strtolower(trim($this->argument('email'))))->where('is_admin', true)->first();
    if (! $user) {
        $this->error('Укажи почту уже существующего администратора.');
        return 1;
    }
    if (User::where('is_owner', true)->whereKeyNot($user->id)->exists()) {
        $this->error('Владелец уже назначен. Эта команда не меняет владельца.');
        return 1;
    }
    $user->is_owner = true;
    $user->save();
    $this->info('Владельцу доступно назначение администраторов.');
    return 0;
})->purpose('Включить назначение администраторов для владельца при первоначальной настройке');
