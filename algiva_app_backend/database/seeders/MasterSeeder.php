<?php

namespace Database\Seeders;

use App\Models\Grade;
use App\Models\Stage;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class MasterSeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::findOrCreate('master.manage', 'web');
        foreach (['Superadmin', 'Operator'] as $role) {
            Role::findOrCreate($role, 'web')->givePermissionTo($permission);
        }
        foreach (['TK' => ['TK A', 'TK B'], 'SD' => ['SD 1', 'SD 2', 'SD 3', 'SD 4', 'SD 5', 'SD 6']] as $stage => $grades) {
            $parent = Stage::firstOrCreate(['name' => $stage]);
            foreach ($grades as $grade) {
                Grade::firstOrCreate(['stage_id' => $parent->id, 'name' => $grade]);
            }
        }
    }
}
