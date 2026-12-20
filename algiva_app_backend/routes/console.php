<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('account:bootstrap', function () {
    $data = validator(['name' => $this->ask('Nama'), 'email' => strtolower(trim($this->ask('Email'))), 'password' => $this->secret('Password (minimal 8 karakter)')], ['name' => 'required|string|max:255', 'email' => 'required|email|max:255|unique:users', 'password' => 'required|string|min:8|max:72'])->validate();
    DB::transaction(function () use ($data) {
        $role = Role::where('name', 'Superadmin')->lockForUpdate()->firstOrFail();
        if ($role->users()->exists()) {
            throw new RuntimeException('Superadmin sudah tersedia.');
        }
        User::create($data)->assignRole($role);
    });
    $this->info('Superadmin dibuat.');
});
