<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_calculations', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('employee_id')->constrained('employees')->restrictOnDelete();
            $t->foreignUuid('year_id')->constrained('academic_years')->restrictOnDelete();
            $t->foreignUuid('version_id')->constrained('assessment_versions')->restrictOnDelete();
            $t->string('rule_version', 64);
            $t->jsonb('rule');
            $t->jsonb('sources');
            $t->char('input_hash', 64);
            $t->jsonb('scores');
            $t->timestampTz('calculated_at');
            $t->unique(['employee_id', 'year_id', 'version_id', 'rule_version', 'input_hash'], 'calculation_once');
        });
    }

    public function down(): void {}
};
