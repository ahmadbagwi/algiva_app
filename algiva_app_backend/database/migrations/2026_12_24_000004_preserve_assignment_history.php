<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const KEYS = [
        'placements' => 'student_id, starts_on',
        'supervisions' => 'employee_id, starts_on',
        'teachings' => 'teacher_id, classroom_id',
    ];

    public function up(): void
    {
        foreach (self::KEYS as $table => $keys) {
            Schema::table($table, fn (Blueprint $t) => $t->softDeletes());
            DB::statement("CREATE UNIQUE INDEX {$table}_current_unique ON $table ($keys) WHERE deleted_at IS NULL");
        }
    }

    public function down(): void
    {
        foreach (self::KEYS as $table => $keys) {
            DB::statement("DROP INDEX {$table}_current_unique");
            Schema::table($table, fn (Blueprint $t) => $t->dropSoftDeletes());
        }
    }
};
