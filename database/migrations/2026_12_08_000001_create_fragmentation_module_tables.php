<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('casemix_claims', function (Blueprint $table) {
            $table->string('no_peserta_hash', 64)->nullable()->after('no_peserta_masked')->index();
            $table->string('patient_mrn_hash', 64)->nullable()->after('patient_mrn_masked')->index();
            $table->string('patient_nik_masked', 40)->nullable()->after('patient_mrn_hash');
            $table->text('patient_nik_encrypted')->nullable()->after('patient_nik_masked');
            $table->string('patient_nik_hash', 64)->nullable()->after('patient_nik_encrypted')->index();
            $table->string('patient_name_masked', 120)->nullable()->after('patient_name_encrypted');
            $table->string('patient_name_search', 120)->nullable()->after('patient_name_masked')->index();
            $table->date('sep_date')->nullable()->after('service_date')->index();
            $table->string('hospital_code', 40)->nullable()->after('user_id')->index();
            $table->string('hospital_name', 150)->nullable()->after('hospital_code');
        });

        Schema::create('fragmentation_episodes', function (Blueprint $table) {
            $table->id();
            $table->string('episode_code', 60)->unique();
            $table->string('patient_identity_key', 100)->index();
            $table->string('no_peserta_masked', 60)->nullable();
            $table->string('no_peserta_hash', 64)->nullable()->index();
            $table->text('no_peserta_encrypted')->nullable();
            $table->string('patient_mrn_masked', 40)->nullable();
            $table->string('patient_mrn_hash', 64)->nullable()->index();
            $table->string('patient_nik_masked', 40)->nullable();
            $table->string('patient_nik_hash', 64)->nullable()->index();
            $table->string('patient_name_masked', 120)->nullable();
            $table->string('patient_name_search', 120)->nullable()->index();
            $table->text('patient_name_encrypted')->nullable();
            $table->string('hospital_code', 40)->nullable()->index();
            $table->string('hospital_name', 150)->nullable();
            $table->string('primary_icd10', 20)->nullable()->index();
            $table->string('primary_icd10_desc', 255)->nullable();
            $table->date('first_visit_date')->nullable()->index();
            $table->date('last_visit_date')->nullable()->index();
            $table->unsignedSmallInteger('visit_count')->default(1);
            $table->unsignedInteger('min_gap_days')->nullable();
            $table->unsignedInteger('max_gap_days')->nullable();
            $table->string('severity_status', 15)->default('green')->index(); // red, yellow, green
            $table->string('detection_label', 100)->default('TIDAK TERDETEKSI FRAGMENTASI')->index();
            $table->unsignedTinyInteger('risk_score')->default(0);
            $table->decimal('potential_pending_value', 15, 2)->default(0);
            $table->string('verification_status', 40)->default('belum_diperiksa')->index();
            $table->string('verifier_name', 120)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->string('verification_result', 150)->nullable();
            $table->text('verifier_notes')->nullable();
            $table->json('supporting_documents')->nullable();
            $table->json('bpjs_context')->nullable();
            $table->json('ai_analysis')->nullable();
            $table->timestamps();

            $table->index(['patient_identity_key', 'hospital_code', 'primary_icd10'], 'frag_ep_identity_hosp_dx_idx');
            $table->index(['severity_status', 'verification_status'], 'frag_ep_status_idx');
        });

        Schema::create('fragmentation_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('episode_id')->nullable()->constrained('fragmentation_episodes')->cascadeOnDelete();
            $table->foreignId('claim_id')->constrained('casemix_claims')->cascadeOnDelete();
            $table->foreignId('import_id')->constrained('casemix_imports')->cascadeOnDelete();
            $table->string('patient_identity_key', 100)->index();
            $table->string('no_sep', 60)->index();
            $table->string('no_peserta_masked', 60)->nullable();
            $table->string('no_peserta_hash', 64)->nullable()->index();
            $table->string('patient_mrn_masked', 40)->nullable();
            $table->string('patient_mrn_hash', 64)->nullable()->index();
            $table->string('patient_nik_hash', 64)->nullable()->index();
            $table->string('patient_name_masked', 120)->nullable();
            $table->string('patient_name_search', 120)->nullable()->index();
            $table->text('patient_name_encrypted')->nullable();
            $table->string('hospital_code', 40)->nullable()->index();
            $table->string('hospital_name', 150)->nullable();
            $table->date('service_date')->nullable()->index();
            $table->date('sep_date')->nullable()->index();
            $table->string('jenis_pelayanan', 20)->nullable()->index();
            $table->string('poli_name', 120)->nullable()->index();
            $table->string('dpjp_name', 120)->nullable()->index();
            $table->string('primary_icd10', 20)->nullable()->index();
            $table->string('primary_icd10_desc', 255)->nullable();
            $table->json('secondary_icd10_list')->nullable();
            $table->decimal('claim_value', 15, 2)->default(0);
            $table->string('claim_status', 40)->nullable();
            $table->unsignedBigInteger('previous_visit_id')->nullable()->index();
            $table->string('previous_no_sep', 60)->nullable();
            $table->date('previous_service_date')->nullable();
            $table->integer('days_since_previous')->nullable()->index();
            $table->integer('days_from_first_in_chain')->nullable();
            $table->string('status_color', 15)->default('green')->index(); // red, yellow, green
            $table->string('detection_category', 60)->default('kunjungan_tunggal')->index();
            $table->text('detection_reason')->nullable();
            $table->json('missing_fields')->nullable();
            $table->boolean('is_duplicate_sep')->default(false)->index();
            $table->timestamps();

            $table->unique('claim_id');
            $table->index(['patient_identity_key', 'hospital_code', 'service_date'], 'frag_visit_chain_idx');
            $table->index(['hospital_code', 'primary_icd10', 'service_date'], 'frag_visit_hosp_dx_date_idx');
        });

        Schema::create('fragmentation_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('episode_id')->constrained('fragmentation_episodes')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('officer_name', 120);
            $table->string('old_status', 40)->nullable();
            $table->string('new_status', 40);
            $table->string('verification_result', 150)->nullable();
            $table->text('notes')->nullable();
            $table->json('supporting_documents')->nullable();
            $table->timestamps();
        });

        Schema::create('fragmentation_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->nullable()->constrained('casemix_imports')->cascadeOnDelete();
            $table->string('title', 160);
            $table->text('message');
            $table->unsignedInteger('indicated_patients_count')->default(0);
            $table->unsignedInteger('indicated_visits_count')->default(0);
            $table->unsignedInteger('verification_needed_count')->default(0);
            $table->boolean('is_read')->default(false)->index();
            $table->foreignId('read_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fragmentation_notifications');
        Schema::dropIfExists('fragmentation_status_logs');
        Schema::dropIfExists('fragmentation_visits');
        Schema::dropIfExists('fragmentation_episodes');

        Schema::table('casemix_claims', function (Blueprint $table) {
            $table->dropIndex(['no_peserta_hash']);
            $table->dropIndex(['patient_mrn_hash']);
            $table->dropIndex(['patient_nik_hash']);
            $table->dropIndex(['patient_name_search']);
            $table->dropIndex(['sep_date']);
            $table->dropIndex(['hospital_code']);

            $table->dropColumn([
                'no_peserta_hash',
                'patient_mrn_hash',
                'patient_nik_masked',
                'patient_nik_encrypted',
                'patient_nik_hash',
                'patient_name_masked',
                'patient_name_search',
                'sep_date',
                'hospital_code',
                'hospital_name',
            ]);
        });
    }
};
