<?php

namespace App\Console\Commands;

use App\Models\CasemixImport;
use App\Models\User;
use App\Services\Casemix\ClaimIngestionService;
use App\Services\Casemix\SmartTxtParserService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class IngestSampleTxtCommand extends Command
{
    protected $signature = 'casemix:ingest-sample {file=storage/app/samples/sample_eklaim_v5_tab.txt}';

    protected $description = 'Impor dan analisis file TXT sampel E-Klaim ke database Casemix';

    public function handle(SmartTxtParserService $parser, ClaimIngestionService $ingestion): int
    {
        $path = base_path($this->argument('file'));
        if (! file_exists($path)) {
            $this->error("File tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $raw = file_get_contents($path);
        $hash = hash('sha256', $raw);
        if (CasemixImport::where('file_hash', $hash)->exists()) {
            $this->info('File sampel sudah terimpor di database.');

            return self::SUCCESS;
        }

        $stored = 'casemix_uploads/sample_'.basename($path);
        Storage::disk('local')->put($stored, $raw);

        $user = User::where('email', 'casemix@casemix.rs')->first() ?? User::first();
        $insp = $parser->inspect($raw);

        $import = CasemixImport::create([
            'user_id' => optional($user)->id,
            'parser_profile_id' => optional($insp['matched_profile'])->id,
            'batch_code' => 'CMX-SAMPLE-'.now()->format('YmdHis'),
            'original_filename' => basename($path),
            'stored_path' => $stored,
            'file_hash' => $hash,
            'file_size' => strlen($raw),
            'detected_encoding' => $insp['encoding'],
            'detected_delimiter' => $insp['delimiter_label'],
            'detected_format' => $insp['detected_format'],
            'detected_version' => $insp['detected_version'],
            'record_structure' => $insp['record_structure'],
            'header_columns' => $insp['headers'],
            'preview_rows' => $insp['preview_rows'],
            'status' => 'pending',
            'total_rows' => $insp['total_data_rows'],
        ]);

        $processed = $ingestion->processImport($import);
        $this->info("Batch {$processed->batch_code} selesai dianalisis ({$processed->processed_rows} klaim).");

        return self::SUCCESS;
    }
}
