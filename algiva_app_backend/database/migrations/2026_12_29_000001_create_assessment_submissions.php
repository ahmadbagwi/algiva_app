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
        Schema::table('assessment_assignments', fn (Blueprint $t) => $t->unique(['id', 'version_id'], 'task_version_pair'));
        Schema::table('assessment_indicators', fn (Blueprint $t) => $t->unique(['id', 'version_id'], 'indicator_version_pair'));
        Schema::table('assessment_options', fn (Blueprint $t) => $t->unique(['id', 'indicator_id'], 'option_indicator_pair'));
        Schema::create('assessment_submissions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('assignment_id')->unique();
            $t->foreignUuid('version_id')->index()->constrained('assessment_versions')->restrictOnDelete();
            $t->foreign(['assignment_id', 'version_id'], 'submission_assignment_version')->references(['id', 'version_id'])->on('assessment_assignments')->restrictOnDelete();
            $t->unique(['id', 'version_id'], 'submission_version_pair');
            $t->foreignUuid('assessor_id')->index()->constrained('users')->restrictOnDelete();
            $t->integer('revision');
            $t->dateTime('finalized_at')->nullable()->index();
            $t->timestamps();
        });
        Schema::create('assessment_answers', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('submission_id');
            $t->uuid('version_id');
            $t->uuid('indicator_id')->index();
            $t->uuid('option_id')->nullable()->index();
            $t->string('choice')->nullable();
            $t->decimal('numeric_value', 12, 4)->nullable();
            $t->text('narrative')->nullable();
            $t->timestamps();
            $t->unique(['submission_id', 'indicator_id'], 'answer_once');
            $t->foreign(['submission_id', 'version_id'], 'answer_submission_version')->references(['id', 'version_id'])->on('assessment_submissions')->restrictOnDelete();
            $t->foreign(['indicator_id', 'version_id'], 'answer_indicator_version')->references(['id', 'version_id'])->on('assessment_indicators')->restrictOnDelete();
            $t->foreign(['option_id', 'indicator_id'], 'answer_indicator_option')->references(['id', 'indicator_id'])->on('assessment_options')->restrictOnDelete();
        });
        Role::findByName('Superadmin', 'web')->givePermissionTo(Permission::findOrCreate('assessment.results', 'web'));
    }

    public function down(): void {}
};
