<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('active')->default(true);
            $table->unsignedInteger('session_version')->default(0);
        });
        foreach (['Superadmin', 'Operator', 'Guru', 'Orangtua'] as $name) {
            Role::findOrCreate($name, 'web');
        }
        foreach (['admissions', 'assessments', 'hr', 'performance', 'documents', 'learning'] as $module) {
            foreach (['view', 'create', 'update', 'delete'] as $action) {
                Permission::findOrCreate("$module.$action", 'web');
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['active', 'session_version']));
    }
};
