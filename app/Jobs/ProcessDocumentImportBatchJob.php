<?php

namespace App\Jobs;

use App\Models\DocumentImportBatch;
use App\Services\Import\DocumentImportProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessDocumentImportBatchJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $batchId) {}

    public function handle(DocumentImportProcessor $processor): void
    {
        $batch = DocumentImportBatch::query()->find($this->batchId);

        if (! $batch) {
            return;
        }

        try {
            $processor->processBatch($batch);
        } catch (Throwable $e) {
            $batch->forceFill([
                'status' => 'error',
                'finished_at' => now(),
                'error_summary' => $e->getMessage(),
            ])->save();
        }
    }
}
