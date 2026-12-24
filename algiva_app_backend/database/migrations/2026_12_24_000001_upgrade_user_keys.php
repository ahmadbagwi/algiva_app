<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getColumnType('users', 'id') === 'uuid' || (DB::getDriverName() === 'sqlite' && Schema::getColumnType('users', 'id') === 'varchar')) {
            return;
        }
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Upgrade akun lama memerlukan PostgreSQL.');
        }
        DB::transaction(function () {
            DB::statement('LOCK TABLE users, sessions, personal_access_tokens, model_has_roles, model_has_permissions IN ACCESS EXCLUSIVE MODE');
            DB::statement('CREATE TEMP TABLE user_key_map (old_id bigint PRIMARY KEY, new_id uuid UNIQUE NOT NULL) ON COMMIT DROP');
            DB::table('users')->select('id')->chunkById(500, function ($users) {
                DB::table('user_key_map')->insert($users->map(fn ($u) => ['old_id' => $u->id, 'new_id' => (string) Str::uuid7()])->all());
            });
            DB::unprepared('CREATE FUNCTION pg_temp.user_uuid(bigint) RETURNS uuid LANGUAGE sql STABLE STRICT AS $$ SELECT new_id FROM pg_temp.user_key_map WHERE old_id = $1 $$');
            foreach (['sessions' => 'user', 'personal_access_tokens' => 'tokenable', 'model_has_roles' => 'model', 'model_has_permissions' => 'model'] as $table => $prefix) {
                $key = $prefix.'_id';
                if ($table !== 'sessions' && DB::table($table)->where($prefix.'_type', '<>', User::class)->exists()) {
                    throw new RuntimeException("Tipe model tidak dikenal pada $table.");
                }
                if (DB::table($table)->whereNotNull($key)->whereNotIn($key, DB::table('user_key_map')->select('old_id'))->exists()) {
                    throw new RuntimeException("Referensi akun tidak ditemukan pada $table.");
                }
                DB::statement("ALTER TABLE $table ALTER COLUMN $key TYPE uuid USING pg_temp.user_uuid($key)");
            }
            DB::statement('ALTER TABLE users ALTER COLUMN id DROP DEFAULT');
            DB::statement('ALTER TABLE users ALTER COLUMN id TYPE uuid USING pg_temp.user_uuid(id)');
            DB::statement('DROP FUNCTION pg_temp.user_uuid(bigint)');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Konversi ID satu arah. Gunakan pemulihan backup terverifikasi.');
    }
};
