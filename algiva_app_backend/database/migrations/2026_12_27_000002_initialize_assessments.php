<?php

use Database\Seeders\AssessmentSeeder;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Role::findByName('Superadmin', 'web')->givePermissionTo(Permission::findOrCreate('assessment.manage', 'web'));
        (new AssessmentSeeder)->run();
    }

    public function down(): void {}
};
