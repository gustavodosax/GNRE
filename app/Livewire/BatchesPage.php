<?php

namespace App\Livewire;

use App\Jobs\GenerateGnreBatchExportJob;
use App\Models\Company;
use App\Models\GnreBatch;
use App\Services\Export\BatchExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class BatchesPage extends Component
{
    use WithPagination;

    public ?int $companyId = null;

    public ?string $status = null;

    public function mount(): void
    {
        $this->companyId = Auth::user()?->current_company_id ?? Company::query()->value('id');
    }

    public function enqueueExport(int $batchId): void
    {
        if (! Auth::user()?->hasRoleAtCurrentCompany(['admin', 'operator'])) {
            abort(403);
        }

        $batch = GnreBatch::query()
            ->where('company_id', $this->companyId)
            ->find($batchId);

        if (! $batch) {
            session()->flash('batch_message', 'Lote nao encontrado.');

            return;
        }

        GenerateGnreBatchExportJob::dispatch($batch->id)->onQueue('exports');
        session()->flash('batch_message', 'Exportacao enviada para fila.');
    }

    public function exportNow(int $batchId, BatchExportService $service): void
    {
        if (! Auth::user()?->hasRoleAtCurrentCompany(['admin', 'operator'])) {
            abort(403);
        }

        $batch = GnreBatch::query()
            ->where('company_id', $this->companyId)
            ->find($batchId);

        if (! $batch) {
            session()->flash('batch_message', 'Lote nao encontrado.');

            return;
        }

        try {
            $result = $service->exportBatch($batch);
            $format = strtoupper((string) ($result['archive_format'] ?? 'zip'));
            session()->flash('batch_message', "Lote exportado com sucesso ({$format}).");
        } catch (Throwable $e) {
            $batch->refresh();
            session()->flash('batch_message', "Falha na exportacao: {$e->getMessage()}");
        }
    }

    public function render()
    {
        $batches = GnreBatch::query()
            ->with('company')
            ->when($this->companyId, fn (Builder $q) => $q->where('company_id', $this->companyId))
            ->when($this->status, fn (Builder $q) => $q->where('status', $this->status))
            ->latest()
            ->paginate(15);

        return view('livewire.batches-page', [
            'companies' => Company::query()->orderBy('legal_name')->get(['id', 'legal_name']),
            'batches' => $batches,
            'canOperate' => Auth::user()?->hasRoleAtCurrentCompany(['admin', 'operator']) ?? false,
        ])->layout('layouts.app', ['title' => 'Lotes']);
    }
}
