<?php

namespace App\Jobs;

use App\Models\GnreBatch;
use App\Services\Export\BatchExportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateGnreBatchExportJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $batchId) {}

    public function handle(BatchExportService $service): void
    {
        $batch = GnreBatch::query()->find($this->batchId);
        if (! $batch) {
            return;
        }

        try {
            $service->exportBatch($batch);
        } catch (\Throwable $e) {
            $batch->forceFill([
                'status' => 'error',
                'summary' => array_merge($batch->summary ?? [], ['error' => $e->getMessage()]),
            ])->save();
        }
    }
}
