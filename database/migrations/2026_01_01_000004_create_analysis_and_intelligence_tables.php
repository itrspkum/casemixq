<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('claim_risk_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('casemix_claims')->cascadeOnDelete();
            $table->foreignId('import_id')->constrained('casemix_imports')->cascadeOnDelete();
            $table->unsignedTinyInteger('pending_risk_score')->default(0)->index();
            $table->string('risk_category', 30)->default('RENDAH')->index();
            $table->boolean('is_actual_pending')->default(false)->index();
            $table->string('verification_label', 80)->default('PERLU VERIFIKASI REKAM MEDIS');
            $table->string('primary_pending_type', 60)->nullable();
            $table->json('risk_categories_triggered')->nullable();
            $table->json('risk_factors')->nullable();
            $table->json('mismatched_data')->nullable();
            $table->json('required_documents')->nullable();
            $table->text('prevention_recommendation')->nullable();
            $table->string('priority', 20)->default('SEDANG');
            $table->text('ai_summary')->nullable();
            $table->timestamps();
        });

        Schema::create('claim_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('casemix_claims')->cascadeOnDelete();
            $table->foreignId('import_id')->constrained('casemix_imports')->cascadeOnDelete();
            $table->string('no_sep', 60)->index();
            $table->string('issue_type', 80)->index();
            $table->json('source_data')->nullable();
            $table->text('finding_reason');
            $table->text('evidence_to_check');
            $table->text('recommendation');
            $table->decimal('financial_impact', 15, 2)->nullable();
            $table->unsignedTinyInteger('confidence_level')->default(75);
            $table->string('followup_status', 40)->default('open')->index();
            $table->string('assigned_unit', 80)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('followup_updated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('claim_financial_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('casemix_claims')->cascadeOnDelete();
            $table->foreignId('import_id')->constrained('casemix_imports')->cascadeOnDelete();
            $table->decimal('current_claim_value', 15, 2)->default(0);
            $table->decimal('approved_value', 15, 2)->default(0);
            $table->decimal('actual_pending_value', 15, 2)->default(0);
            $table->decimal('rejected_value', 15, 2)->default(0);
            $table->decimal('potential_revenue_loss', 15, 2)->default(0);
            $table->decimal('conservative_optimization', 15, 2)->default(0);
            $table->decimal('moderate_optimization', 15, 2)->default(0);
            $table->decimal('potential_after_verification', 15, 2)->default(0);
            $table->decimal('tariff_gap', 15, 2)->default(0);
            $table->string('recommended_review_type', 60)->nullable();
            $table->text('basis_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('claim_optimization_strategies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained('casemix_imports')->cascadeOnDelete();
            $table->string('strategy_dimension', 50)->index();
            $table->string('title', 180);
            $table->text('finding');
            $table->json('supporting_data')->nullable();
            $table->text('recommendation');
            $table->string('responsible_unit', 100);
            $table->string('priority', 20)->default('TINGGI');
            $table->unsignedSmallInteger('target_days')->default(30);
            $table->decimal('estimated_financial_impact', 15, 2)->default(0);
            $table->unsignedInteger('affected_claims_count')->default(0);
            $table->boolean('ai_generated')->default(false);
            $table->timestamps();
        });

        Schema::create('claim_action_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->nullable()->constrained('casemix_imports')->nullOnDelete();
            $table->foreignId('strategy_id')->nullable()->constrained('claim_optimization_strategies')->nullOnDelete();
            $table->string('title', 180);
            $table->text('finding');
            $table->text('recommendation');
            $table->string('pic', 120);
            $table->string('priority', 20)->default('Tinggi');
            $table->unsignedSmallInteger('target_days')->default(30);
            $table->date('due_date')->nullable();
            $table->text('success_indicator');
            $table->string('status', 30)->default('belum_dikerjakan')->index();
            $table->text('progress_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claim_action_plans');
        Schema::dropIfExists('claim_optimization_strategies');
        Schema::dropIfExists('claim_financial_analyses');
        Schema::dropIfExists('claim_recommendations');
        Schema::dropIfExists('claim_risk_assessments');
    }
};
