<?php

namespace App\Jobs;

use App\Models\CasemixImport;
use App\Services\Casemix\ClaimIngestionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProcessCasemixImportJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 300;

    public function __construct(public int $importId) {}

    public function handle(ClaimIngestionService $ingestionService): void
    {
        $import = CasemixImport::find($this->importId);
        if (! $import) {
            return;
        }

        $ingestionService->processImport($import);
    }

    public function failed(Throwable $exception): void
    {
        $import = CasemixImport::find($this->importId);
        if ($import) {
            $import->update([
                'status' => 'failed',
                'error_summary' => array_merge($import->error_summary ?? [], [
                    ['row' => 0, 'message' => 'Queue gagal memproses import: '.$exception->getMessage()],
                ]),
                'completed_at' => now(),
            ]);
        }
    }
}
