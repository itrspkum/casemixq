<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('casemix_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained('casemix_imports')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('row_number')->default(1);
            $table->string('no_sep', 60)->index();
            $table->string('no_peserta_masked', 60)->nullable();
            $table->text('no_peserta_encrypted')->nullable();
            $table->text('patient_name_encrypted')->nullable();
            $table->string('patient_mrn_masked', 40)->nullable();
            $table->date('admission_date')->nullable();
            $table->date('discharge_date')->nullable();
            $table->date('service_date')->nullable()->index();
            $table->unsignedSmallInteger('los_days')->default(1);
            $table->string('jenis_pelayanan', 20)->nullable()->index(); // RI / RJ
            $table->string('kelas_rawat', 20)->nullable(); // 1, 2, 3, VIP
            $table->string('poli_name', 120)->nullable()->index();
            $table->string('dpjp_code', 40)->nullable();
            $table->string('dpjp_name', 120)->nullable()->index();
            $table->string('discharge_status', 60)->nullable();
            $table->string('primary_icd10', 20)->nullable()->index();
            $table->string('primary_icd10_desc', 255)->nullable();
            $table->json('secondary_icd10_list')->nullable();
            $table->json('icd9cm_list')->nullable();
            $table->string('inacbg_code', 30)->nullable()->index();
            $table->string('inacbg_desc', 255)->nullable();
            $table->unsignedTinyInteger('severity_level')->default(0);
            $table->decimal('tarif_inacbg', 15, 2)->default(0);
            $table->decimal('tarif_rs', 15, 2)->default(0);
            $table->decimal('claim_value', 15, 2)->default(0);
            $table->decimal('approved_value', 15, 2)->default(0);
            $table->string('claim_status', 40)->default('submitted')->index();
            $table->string('pending_actual_reason', 255)->nullable();
            $table->string('grouper_status', 40)->nullable();
            $table->json('grouper_payload')->nullable();
            $table->boolean('has_medical_record_attached')->default(false);
            $table->string('verification_status', 40)->default('unverified')->index();
            $table->text('raw_record_encrypted')->nullable();
            $table->timestamps();

            $table->unique(['import_id', 'row_number']);
        });

        Schema::create('claim_diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('casemix_claims')->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence')->default(1);
            $table->boolean('is_primary')->default(false);
            $table->string('icd10_code', 20)->index();
            $table->string('description', 255)->nullable();
            $table->string('diagnosis_type', 30)->default('secondary'); // primary, secondary, comorbidity, complication
            $table->boolean('documented_in_resume')->nullable();
            $table->string('verification_status', 40)->default('perlu_verifikasi');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('claim_procedures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('casemix_claims')->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence')->default(1);
            $table->string('icd9cm_code', 20)->index();
            $table->string('description', 255)->nullable();
            $table->date('procedure_date')->nullable();
            $table->boolean('documented_in_report')->nullable();
            $table->string('verification_status', 40)->default('perlu_verifikasi');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('claim_groupings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('casemix_claims')->cascadeOnDelete();
            $table->string('cmg_code', 10)->nullable();
            $table->string('cmg_desc', 150)->nullable();
            $table->string('inacbg_code', 30)->nullable();
            $table->string('inacbg_desc', 255)->nullable();
            $table->unsignedTinyInteger('severity_level')->default(0);
            $table->string('suggested_inacbg_code', 30)->nullable();
            $table->unsignedTinyInteger('suggested_severity_level')->nullable();
            $table->string('grouping_match_status', 30)->default('match');
            $table->text('grouper_notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('claim_tariffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('casemix_claims')->cascadeOnDelete();
            $table->decimal('tarif_inacbg', 15, 2)->default(0);
            $table->decimal('tarif_rs', 15, 2)->default(0);
            $table->decimal('tarif_diff', 15, 2)->default(0);
            $table->decimal('reference_tariff_min', 15, 2)->default(0);
            $table->decimal('reference_tariff_max', 15, 2)->default(0);
            $table->decimal('reference_tariff_expected', 15, 2)->default(0);
            $table->decimal('claim_value', 15, 2)->default(0);
            $table->decimal('approved_value', 15, 2)->default(0);
            $table->string('tariff_status', 40)->default('normal');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claim_tariffs');
        Schema::dropIfExists('claim_groupings');
        Schema::dropIfExists('claim_procedures');
        Schema::dropIfExists('claim_diagnoses');
        Schema::dropIfExists('casemix_claims');
    }
};
