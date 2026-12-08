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
        Schema::create('ai_decision_records', function (Blueprint $table) {
            $table->id();
            $table->string('model_name');
            $table->string('decision_context');
            $table->string('applicant_group');
            $table->string('decision_outcome');
            $table->unsignedTinyInteger('fairness_score')->default(80);
            $table->boolean('bias_flag')->default(false);
            $table->string('status')->default('pending_review'); // pending_review, reviewed, flagged
            $table->text('explanation');
            $table->timestamps();
        });

        Schema::create('fairness_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_decision_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->string('assessment_status'); // fair, needs_mitigation, biased
            $table->string('bias_category')->nullable();
            $table->text('findings');
            $table->text('mitigation_plan')->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamps();
        });

        Schema::create('intellectual_properties', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('asset_type'); // software, document, dataset, media, research
            $table->string('creator_name');
            $table->string('owner_department');
            $table->string('license_type');
            $table->string('copyright_status')->default('registered'); // registered, pending, open_license, internal_only
            $table->text('permitted_usage');
            $table->string('attribution_requirement')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('intellectual_properties');
        Schema::dropIfExists('fairness_reviews');
        Schema::dropIfExists('ai_decision_records');
    }
};
