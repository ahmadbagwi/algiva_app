<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_templates', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('code')->unique();
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('assessment_versions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('template_id')->constrained('assessment_templates')->restrictOnDelete();
            $t->integer('number');
            $t->integer('revision')->default(1);
            $t->string('status')->default('draft')->index();
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('target');
            $t->foreignUuid('grade_id')->nullable()->index()->constrained()->restrictOnDelete();
            $t->string('grade_label')->nullable();
            $t->jsonb('rules');
            $t->timestamps();
            $t->unique(['template_id', 'number']);
        });
        Schema::create('assessment_sections', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('version_id')->constrained('assessment_versions')->restrictOnDelete();
            $t->string('key');
            $t->string('parent')->nullable();
            $t->string('name');
            $t->text('description')->nullable();
            $t->integer('position');
            $t->boolean('active');
            $t->unique(['version_id', 'key']);
        });
        Schema::create('assessment_indicators', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('section_id')->constrained('assessment_sections')->cascadeOnDelete();
            $t->foreignUuid('version_id')->constrained('assessment_versions')->restrictOnDelete();
            $t->string('key');
            $t->text('name');
            $t->text('description')->nullable();
            $t->integer('position');
            $t->boolean('active');
            $t->boolean('required');
            $t->string('type');
            $t->jsonb('scale')->nullable();
            $t->decimal('weight', 10, 4)->nullable();
            $t->unique(['version_id', 'key']);
            $t->index(['section_id', 'position']);
        });
        Schema::create('assessment_options', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('indicator_id')->constrained('assessment_indicators')->cascadeOnDelete();
            $t->string('label');
            $t->string('value');
            $t->decimal('score', 12, 4);
            $t->integer('position');
            $t->unique(['indicator_id', 'value']);
        });
    }

    public function down(): void {}
};
