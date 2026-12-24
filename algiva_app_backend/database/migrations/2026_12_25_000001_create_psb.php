<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('awaiting_payment')->default(false);
            $t->string('phone')->nullable();
        });
        Schema::table('students', function (Blueprint $t) {
            $t->date('birth_date')->nullable();
            $t->text('address')->nullable();
        });
        Schema::create('psb_periods', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('year_id')->index()->constrained('academic_years')->restrictOnDelete();
            $t->string('name');
            $t->timestamp('opens_at');
            $t->timestamp('closes_at')->index();
            $t->timestamp('deadline')->index();
            $t->boolean('active');
            $t->timestamps();
        });
        Schema::create('psb_templates', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name');
            $t->json('draft');
            $t->timestamps();
        });
        Schema::create('psb_versions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('template_id')->index()->constrained('psb_templates')->restrictOnDelete();
            $t->bigInteger('number');
            $t->string('name');
            $t->json('fields');
            $t->unique(['template_id', 'number']);
            $t->timestamps();
        });
        Schema::create('psb_offers', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('period_id')->index()->constrained('psb_periods')->restrictOnDelete();
            $t->foreignUuid('version_id')->index()->constrained('psb_versions')->restrictOnDelete();
            $t->foreignUuid('grade_id')->index()->constrained('grades')->restrictOnDelete();
            $t->bigInteger('price');
            $t->boolean('active');
            $t->unique(['period_id', 'version_id', 'grade_id']);
            $t->timestamps();
        });
        Schema::create('psb_purchases', function (Blueprint $t) {
            $t->foreignUuid('guardian_id')->index()->constrained('guardians')->restrictOnDelete();
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->index()->constrained('users')->restrictOnDelete();
            $t->foreignUuid('period_id')->index()->constrained('psb_periods')->restrictOnDelete();
            $t->string('request_key');
            $t->string('status')->index();
            $t->unique(['user_id', 'request_key']);
            $t->timestamps();
        });
        Schema::create('psb_items', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('purchase_id')->index()->constrained('psb_purchases')->restrictOnDelete();
            $t->foreignUuid('offer_id')->index()->constrained('psb_offers')->restrictOnDelete();
            $t->foreignUuid('version_id')->index()->constrained('psb_versions')->restrictOnDelete();
            $t->string('name');
            $t->bigInteger('price');
            $t->bigInteger('quantity');
            $t->bigInteger('subtotal');
            $t->unique(['purchase_id', 'offer_id']);
            $t->timestamps();
        });
        Schema::create('psb_invoices', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('purchase_id')->index()->constrained('psb_purchases')->restrictOnDelete();
            $t->bigInteger('total');
            $t->string('status')->index();
            $t->boolean('review');
            $t->unique(['purchase_id']);
            $t->timestamps();
        });
        Schema::create('psb_attempts', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('invoice_id')->index()->constrained('psb_invoices')->restrictOnDelete();
            $t->string('status')->index();
            $t->text('token')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->string('gateway_id')->nullable();
            $t->timestamps();
        });
        Schema::create('psb_entries', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('item_id')->index()->constrained('psb_items')->restrictOnDelete();
            $t->bigInteger('slot');
            $t->foreignUuid('user_id')->index()->constrained('users')->restrictOnDelete();
            $t->foreignUuid('version_id')->index()->constrained('psb_versions')->restrictOnDelete();
            $t->foreignUuid('student_id')->nullable()->index()->constrained('students')->restrictOnDelete();
            $t->string('status')->index();
            $t->string('verification')->index();
            $t->string('selection')->index();
            $t->text('note')->nullable();
            $t->json('answers');
            $t->timestamp('saved_at')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->unique(['item_id', 'slot']);
            $t->timestamps();
        });
        Schema::create('psb_documents', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('entry_id')->index()->constrained('psb_entries')->restrictOnDelete();
            $t->foreignUuid('user_id')->index()->constrained('users')->restrictOnDelete();
            $t->string('source');
            $t->string('field')->index();
            $t->string('original');
            $t->string('path');
            $t->string('mime');
            $t->bigInteger('size');
            $t->unique(['path']);
            $t->timestamps();
        });
        Schema::create('psb_events', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('invoice_id')->nullable()->index()->constrained('psb_invoices')->restrictOnDelete();
            $t->foreignUuid('entry_id')->nullable()->index()->constrained('psb_entries')->restrictOnDelete();
            $t->foreignUuid('actor_id')->nullable()->index()->constrained('users')->restrictOnDelete();
            $t->string('kind');
            $t->string('state');
            $t->text('note')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('psb_events');
        Schema::dropIfExists('psb_documents');
        Schema::dropIfExists('psb_entries');
        Schema::dropIfExists('psb_attempts');
        Schema::dropIfExists('psb_invoices');
        Schema::dropIfExists('psb_items');
        Schema::dropIfExists('psb_purchases');
        Schema::dropIfExists('psb_offers');
        Schema::dropIfExists('psb_versions');
        Schema::dropIfExists('psb_templates');
        Schema::dropIfExists('psb_periods');
        Schema::table('students', fn (Blueprint $t) => $t->dropColumn(['birth_date', 'address']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['awaiting_payment', 'phone']));
    }
};
