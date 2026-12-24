<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name')->index();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->boolean('singleton')->default(true)->unique();
            $table->timestamps();
        });
        Schema::create('academic_years', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name')->unique();
            $table->date('starts_on')->index();
            $table->date('ends_on')->index();
            $table->timestamps();
        });
        Schema::create('semesters', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('year_id')->index()->constrained('academic_years')->restrictOnDelete();
            $table->string('name')->index();
            $table->date('starts_on')->index();
            $table->date('ends_on')->index();
            $table->unique(['year_id', 'name']);
            $table->timestamps();
        });
        Schema::create('stages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name')->unique();
            $table->timestamps();
        });
        Schema::create('grades', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('stage_id')->index()->constrained('stages')->restrictOnDelete();
            $table->string('name')->index();
            $table->unique(['stage_id', 'name']);
            $table->timestamps();
        });
        Schema::create('classrooms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('year_id')->index()->constrained('academic_years')->restrictOnDelete();
            $table->foreignUuid('grade_id')->index()->constrained('grades')->restrictOnDelete();
            $table->string('name')->index();
            $table->unique(['year_id', 'grade_id', 'name']);
            $table->timestamps();
        });
        Schema::create('people', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('name')->index();
            $table->foreignUuid('user_id')->nullable()->unique()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('students', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('person_id')->unique()->constrained('people')->restrictOnDelete();
            $table->string('code')->unique();
            $table->timestamps();
        });
        Schema::create('guardians', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('person_id')->unique()->constrained('people')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('employees', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('person_id')->unique()->constrained('people')->restrictOnDelete();
            $table->string('code')->unique();
            $table->boolean('is_teacher')->default(false);
            $table->timestamps();
        });
        Schema::create('guardianships', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->index()->constrained('students')->restrictOnDelete();
            $table->foreignUuid('guardian_id')->index()->constrained('guardians')->restrictOnDelete();
            $table->string('relationship')->index();
            $table->unique(['student_id', 'guardian_id']);
            $table->timestamps();
        });
        Schema::create('teachings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('teacher_id')->index()->constrained('employees')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->index()->constrained('classrooms')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('placements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->index()->constrained('students')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->index()->constrained('classrooms')->restrictOnDelete();
            $table->date('starts_on')->index();
            $table->date('ends_on')->nullable()->index();
            $table->timestamps();
        });
        Schema::create('supervisions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('employee_id')->index()->constrained('employees')->restrictOnDelete();
            $table->foreignUuid('manager_id')->index()->constrained('employees')->restrictOnDelete();
            $table->date('starts_on')->index();
            $table->date('ends_on')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supervisions');
        Schema::dropIfExists('placements');
        Schema::dropIfExists('teachings');
        Schema::dropIfExists('guardianships');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('students');
        Schema::dropIfExists('people');
        Schema::dropIfExists('classrooms');
        Schema::dropIfExists('grades');
        Schema::dropIfExists('stages');
        Schema::dropIfExists('semesters');
        Schema::dropIfExists('academic_years');
        Schema::dropIfExists('schools');
    }
};
