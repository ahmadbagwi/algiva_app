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
    if (User::role('Superadmin')->exists()) {
        $this->error('Superadmin sudah tersedia.');

        return 1;
    }
    $data = validator([
        'name' => $this->ask('Nama'),
        'email' => strtolower(trim((string) $this->ask('Email'))),
        'password' => $this->secret('Password (minimal 8 karakter)'),
    ], [
        'name' => 'required|string|max:255',
        'email' => 'required|email|max:255|unique:users',
        'password' => 'required|string|min:8|max:72',
    ])->validate();
    DB::transaction(function () use ($data) {
        $role = Role::where('name', 'Superadmin')->lockForUpdate()->firstOrFail();
        if ($role->users()->exists()) {
            throw new RuntimeException('Superadmin sudah tersedia.');
        }
        $user = new User($data);
        $user->active = true;
        $user->save();
        $user->assignRole($role);
    });
    $this->info('Superadmin dibuat.');
});

Artisan::command('psb:midtrans-check', function () {
    $production = (bool) config('services.midtrans.production');
    $this->line('Mode '.($production ? 'production' : 'sandbox'));
    $this->line('Cache konfigurasi '.(app()->configurationIsCached() ? 'aktif' : 'tidak aktif'));
    foreach (['server', 'client'] as $field) {
        $key = trim((string) config("services.midtrans.$field"));
        $expected = ($production ? '' : 'SB-').'Mid-'.$field.'-';
        $this->line(ucfirst($field).' Key '.($key === '' ? 'kosong' : (str_starts_with($key, $expected) ? 'terbaca, awalan sesuai' : 'terbaca, periksa jenis key dan mode')));
    }
    $this->line('Durasi Snap '.config('services.midtrans.snap_minutes').' menit');
    $this->line('Pemeriksaan lokal saja. Validitas key ditentukan oleh Midtrans.');
})->purpose('Periksa konfigurasi Snap tanpa mencetak kredensial atau membuat transaksi');
