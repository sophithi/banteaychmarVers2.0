<?php

use App\Models\User;
use App\Support\AdminPasswordPrompt;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

Artisan::command('admin:hash', function () {
    $password = AdminPasswordPrompt::ask($this);
    if ($password === null) {
        return 1;
    }

    $this->line(Hash::make($password));
})->purpose('Generate a password hash for phpMyAdmin without changing any account');

Artisan::command('admin:create {email}', function () {
    $email = $this->argument('email');
    $validator = validator(compact('email'), [
        'email' => 'required|email|max:255|unique:users,email',
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }
    $password = AdminPasswordPrompt::ask($this);
    if ($password === null) {
        return 1;
    }
    $user = new User(['email' => $email, 'name' => 'Admin', 'password' => $password]);
    $user->is_admin = true;
    $user->save();
    $this->info('Admin created.');
})->purpose('Create a new showcase administrator');

Artisan::command('admin:password {email}', function () {
    $user = User::where('email', $this->argument('email'))->where('is_admin', true)->first();
    if (! $user) {
        $this->error('No administrator found with that email.');

        return 1;
    }

    $password = AdminPasswordPrompt::ask($this);
    if ($password === null) {
        return 1;
    }

    $user->password = $password;
    $user->setRememberToken(null);
    $user->save();
    $this->info('Admin password updated.');
})->purpose('Set a new password for an existing showcase administrator');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
