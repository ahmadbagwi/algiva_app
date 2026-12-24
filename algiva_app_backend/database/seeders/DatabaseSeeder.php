<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Operator', 'Guru', 'Orangtua'] as $name) {
            Role::findOrCreate($name, 'web');
        }
        Role::findOrCreate('Superadmin', 'web')->givePermissionTo(Permission::findOrCreate('access.manage', 'web'));
    }
}
