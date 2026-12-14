<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parser_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 120);
            $table->string('version', 40)->nullable();
            $table->string('delimiter', 10)->default("\t");
            $table->string('encoding', 30)->default('UTF-8');
            $table->boolean('has_header')->default(true);
            $table->string('diagnosis_separator', 10)->default(';');
            $table->string('procedure_separator', 10)->default(';');
            $table->string('date_format', 30)->default('Y-m-d');
            $table->string('decimal_separator', 5)->default('.');
            $table->json('signature_headers')->nullable();
            $table->json('column_mapping');
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('casemix_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('parser_profile_id')->nullable()->constrained('parser_profiles')->nullOnDelete();
            $table->string('batch_code', 50)->unique();
            $table->string('original_filename', 255);
            $table->string('stored_path', 255);
            $table->string('file_hash', 64)->index();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('detected_encoding', 30)->nullable();
            $table->string('detected_delimiter', 20)->nullable();
            $table->string('detected_format', 100)->nullable();
            $table->string('detected_version', 50)->nullable();
            $table->string('record_structure', 50)->nullable();
            $table->json('header_columns')->nullable();
            $table->json('preview_rows')->nullable();
            $table->json('mapping_override')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('processed_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->json('error_summary')->nullable();
            $table->json('ai_executive_summary')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('casemix_imports');
        Schema::dropIfExists('parser_profiles');
    }
};
