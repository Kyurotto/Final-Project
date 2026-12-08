<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('data_records', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('data_category');
            $table->string('classification'); // public, internal, confidential, sensitive_personal
            $table->string('legal_basis'); // consent, contract, legal_obligation, legitimate_interest
            $table->text('purpose');
            $table->string('responsible_department');
            $table->string('retention_period');
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('consent_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('purpose');
            $table->string('legal_basis')->default('consent');
            $table->string('status'); // granted, declined, withdrawn
            $table->string('privacy_notice_version')->default('v1.0');
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('privacy_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('category'); // unauthorized_access, data_breach, consent_violation, ai_bias, ip_infringement, other
            $table->string('severity')->default('medium'); // low, medium, high, critical
            $table->string('status')->default('pending'); // pending, under_review, investigating, resolved, closed
            $table->text('description');
            $table->text('resolution_notes')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('module');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->text('description');
            $table->string('ip_address', 45)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['module', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('privacy_incidents');
        Schema::dropIfExists('consent_records');
        Schema::dropIfExists('data_records');
    }
};
