<?php

use App\Assessment\Calculation\AbsCalculator;
use App\Assignments\Assignment;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

Artisan::command('assessment:calculate-abs {--year= : UUID tahun ajaran}', function (AbsCalculator $calculator) {
    $year = $this->option('year');
    if ($year !== null && ! Str::isUuid($year)) {
        $this->error('Gunakan UUID tahun ajaran.');

        return 1;
    }
    $created = $existing = $skipped = 0;
    $cycles = Assignment::whereNotNull('employee_id')->where('status', '!=', 'cancelled')
        ->when($year, fn ($q) => $q->whereYearId($year))
        ->select(['year_id', 'employee_id'])->distinct()->orderBy('year_id')->orderBy('employee_id')->lazy(100);
    foreach ($cycles as $cycle) {
        $tasks = Assignment::whereEmployeeId($cycle->employee_id)->whereYearId($cycle->year_id)
            ->whereStatus('completed')->with(['version.sections.indicators', 'submission.answers'])->get();
        $result = $calculator->calculate($tasks);
        if (! $result) {
            $skipped++;
        } elseif ($result->wasRecentlyCreated) {
            $created++;
        } else {
            $existing++;
        }
    }
    $this->info("Siklus baru $created, sudah tersimpan $existing, tanpa skor $skipped.");

    return 0;
})->purpose('Hitung ulang skor indikator ABS dari empat jawaban final tanpa mengubah histori.');
