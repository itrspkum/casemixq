<?php

namespace App\Jobs;

use App\Models\CasemixImport;
use App\Services\Casemix\ClaimIngestionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProcessCasemixImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 300;

    public int $importId;

    public function __construct(int $importId)
    {
        $this->importId = $importId;
    }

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
