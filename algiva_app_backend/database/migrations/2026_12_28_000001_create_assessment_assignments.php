<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_periods', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name');
            $t->foreignUuid('year_id')->index()->constrained('academic_years')->restrictOnDelete();
            $t->foreignUuid('semester_id')->index()->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('slot')->nullable();
            $t->foreignUuid('version_id')->index()->constrained('assessment_versions')->restrictOnDelete();
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('assessment_assignments', function (Blueprint $t) {
            $t->uuid('id')->primary();
            foreach (['period' => 'assessment_periods', 'version' => 'assessment_versions', 'template' => 'assessment_templates', 'year' => 'academic_years', 'semester' => 'semesters', 'creator' => 'users', 'rater' => 'employees', 'rater_user' => 'users'] as $field => $table) {
                $t->foreignUuid($field.'_id')->index()->constrained($table)->restrictOnDelete();
            }
            foreach (['student', 'employee', 'classroom', 'stage', 'grade'] as $field) {
                $t->foreignUuid($field.'_id')->nullable()->index()->constrained()->restrictOnDelete();
            }
            $t->string('kind', 16);
            $t->string('participant');
            $t->string('assessor');
            $t->jsonb('snapshot');
            $t->dateTime('starts_at')->index();
            $t->dateTime('ends_at');
            $t->string('status', 24)->index();
            $t->timestamps();
            $t->index(['rater_user_id', 'status', 'starts_at'], 'assignment_inbox');
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE assessment_periods ADD CHECK (starts_at < ends_at AND (slot IS NULL OR slot IN (1,2)))');
            DB::statement("ALTER TABLE assessment_assignments ADD CHECK (
                starts_at < ends_at AND status IN ('scheduled','assigned','in_progress','completed','cancelled') AND (
                (kind='teacher' AND student_id IS NOT NULL AND employee_id IS NULL AND classroom_id IS NOT NULL AND grade_id IS NOT NULL AND stage_id IS NOT NULL)
                OR (student_id IS NULL AND employee_id IS NOT NULL AND classroom_id IS NULL AND grade_id IS NULL AND stage_id IS NULL AND
                ((kind='self' AND rater_id=employee_id) OR (kind='manager' AND rater_id<>employee_id)))
                )
            )");
        }
        DB::statement("CREATE UNIQUE INDEX assignment_student_once ON assessment_assignments(student_id, template_id, semester_id) WHERE status <> 'cancelled' AND student_id IS NOT NULL");
        DB::statement("CREATE UNIQUE INDEX assignment_staff_once ON assessment_assignments(employee_id, semester_id, kind) WHERE status <> 'cancelled' AND employee_id IS NOT NULL");
        Schema::create('assessment_assignment_histories', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('assignment_id')->index()->constrained('assessment_assignments')->restrictOnDelete();
            $t->foreignUuid('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('action');
            $t->jsonb('before')->nullable();
            $t->jsonb('after');
            $t->string('reason', 500)->nullable();
            $t->timestamps();
        });
        foreach (['assessment.assign' => ['Superadmin', 'Operator'], 'assessment.tasks' => ['Guru', 'SDM', 'Manager']] as $name => $roles) {
            $permission = Permission::findOrCreate($name, 'web');
            foreach ($roles as $role) {
                Role::findOrCreate($role, 'web')->givePermissionTo($permission);
            }
        }
    }

    public function down(): void {}
};
