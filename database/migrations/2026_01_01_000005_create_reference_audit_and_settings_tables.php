<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coding_references', function (Blueprint $table) {
            $table->id();
            $table->string('code_system', 20)->index(); // ICD10, ICD9CM, INACBG
            $table->string('code', 30);
            $table->string('description_id', 255);
            $table->string('description_en', 255)->nullable();
            $table->string('chapter', 100)->nullable();
            $table->boolean('is_cc')->default(false);
            $table->boolean('is_mcc')->default(false);
            $table->unsignedTinyInteger('severity_hint')->nullable();
            $table->json('typical_procedures')->nullable();
            $table->text('pending_risk_notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['code_system', 'code']);
        });

        Schema::create('tariff_references', function (Blueprint $table) {
            $table->id();
            $table->string('inacbg_code', 30)->index();
            $table->string('description', 255);
            $table->string('service_type', 10)->default('RI'); // RI, RJ
            $table->string('hospital_class', 5)->default('C'); // A, B, C, D
            $table->unsignedTinyInteger('regional')->default(1);
            $table->string('kelas_rawat', 10)->default('3');
            $table->unsignedTinyInteger('severity_level')->default(1);
            $table->decimal('tariff_amount', 15, 2)->default(0);
            $table->unsignedSmallInteger('effective_year')->default(2024);
            $table->string('source_regulation', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['inacbg_code', 'service_type', 'kelas_rawat', 'severity_level'], 'tariff_lookup_idx');
        });

        Schema::create('claim_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80)->index();
            $table->string('entity_type', 80)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('no_sep', 60)->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->string('group', 50)->default('general');
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('claim_audit_logs');
        Schema::dropIfExists('tariff_references');
        Schema::dropIfExists('coding_references');
    }
};
