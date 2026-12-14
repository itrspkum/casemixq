<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purification_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('holiday_date')->unique();
            $table->string('name', 150);
            $table->string('category', 40)->default('nasional')->index(); // nasional, cuti_bersama, khusus_rs
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('claim_purifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('casemix_claims')->cascadeOnDelete();
            $table->foreignId('import_id')->constrained('casemix_imports')->cascadeOnDelete();
            $table->string('no_sep', 60)->index();
            $table->date('sep_issue_date')->nullable()->index();
            $table->unsignedTinyInteger('cleanliness_score')->default(100);
            $table->string('purification_status', 30)->default('BERSIH')->index(); // BERSIH, PERLU_PERBAIKAN, TIDAK_LAYAK_AJU
            $table->boolean('is_duplicate')->default(false)->index();
            $table->string('duplicate_type', 60)->nullable();
            $table->boolean('is_incomplete')->default(false)->index();
            $table->json('missing_items')->nullable();
            $table->boolean('is_holiday_sep')->default(false)->index();
            $table->string('holiday_type', 50)->nullable();
            $table->string('holiday_name', 150)->nullable();
            $table->json('issues')->nullable();
            $table->json('recommendations')->nullable();
            $table->string('followup_status', 40)->default('belum_diperiksa')->index();
            $table->string('verifier_name', 120)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->text('verifier_notes')->nullable();
            $table->timestamps();

            $table->unique('claim_id');
            $table->index(['import_id', 'purification_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claim_purifications');
        Schema::dropIfExists('purification_holidays');
    }
};
