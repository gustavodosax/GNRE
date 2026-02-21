<?php

namespace App\Livewire;

use App\Jobs\GenerateGnreBatchExportJob;
use App\Models\Company;
use App\Models\GnreBatch;
use App\Models\GnreBatchItem;
use App\Models\GnreDraft;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class GnresPage extends Component
{
    use WithPagination;

    public ?int $companyId = null;

    public ?string $status = null;

    public ?string $scenario = null;

    public string $batchName = '';

    /**
     * @var array<int, int>
     */
    public array $selectedDraftIds = [];

    public function mount(): void
    {
        $this->companyId = Auth::user()?->current_company_id ?? Company::query()->value('id');
    }

    public function toggleDraftSelection(int $draftId): void
    {
        if (in_array($draftId, $this->selectedDraftIds, true)) {
            $this->selectedDraftIds = array_values(array_filter(
                $this->selectedDraftIds,
                static fn (int $id): bool => $id !== $draftId
            ));

            return;
        }

        $this->selectedDraftIds[] = $draftId;
    }

    public function createBatch(AuditLogger $auditLogger)
    {
        if (! Auth::user()?->hasRoleAtCurrentCompany(['admin', 'operator'])) {
            abort(403, 'Perfil sem permissao para criar lote.');
        }

        $this->validate([
            'batchName' => ['required', 'string', 'max:120'],
        ]);

        $drafts = GnreDraft::query()
            ->where('company_id', $this->companyId)
            ->whereIn('id', $this->selectedDraftIds)
            ->whereIn('status', ['validada', 'pronta_exportar'])
            ->get();

        if ($drafts->isEmpty()) {
            session()->flash('gnre_message', 'Selecione GNREs validas para criar lote.');

            return null;
        }

        $batch = GnreBatch::query()->create([
            'company_id' => $this->companyId,
            'created_by_user_id' => Auth::id(),
            'name' => $this->batchName,
            'status' => 'draft',
            'total_gnres' => $drafts->count(),
            'total_value' => $drafts->sum('value'),
            'summary' => [
                'ufs' => $drafts->pluck('state_id')->unique()->count(),
                'scenarios' => $drafts->pluck('scenario_id')->unique()->count(),
                'revenues' => $drafts->pluck('revenue_id')->unique()->count(),
            ],
        ]);

        foreach ($drafts as $draft) {
            GnreBatchItem::query()->create([
                'gnre_batch_id' => $batch->id,
                'gnre_draft_id' => $draft->id,
                'status' => 'queued',
            ]);
        }

        GenerateGnreBatchExportJob::dispatch($batch->id)->onQueue('exports');

        $auditLogger->log(
            action: 'gnre.batch.created',
            entityType: 'gnre_batch',
            entityId: (string) $batch->id,
            companyId: $batch->company_id,
            userId: Auth::id(),
            context: [
                'batch_name' => $batch->name,
                'draft_count' => $drafts->count(),
                'draft_ids' => $drafts->pluck('id')->values()->all(),
            ]
        );

        $this->selectedDraftIds = [];
        $this->batchName = '';
        session()->flash('gnre_message', "Lote {$batch->name} criado e enviado para exportacao.");

        return redirect()->route('batches.index');
    }

    public function render()
    {
        $drafts = GnreDraft::query()
            ->with(['state', 'scenario', 'revenue'])
            ->when($this->companyId, fn (Builder $q) => $q->where('company_id', $this->companyId))
            ->when($this->status, fn (Builder $q) => $q->where('status', $this->status))
            ->when($this->scenario, fn (Builder $q) => $q->whereHas('scenario', fn ($sq) => $sq->where('slug', $this->scenario)))
            ->latest()
            ->paginate(15);

        return view('livewire.gnres-page', [
            'companies' => Company::query()->orderBy('legal_name')->get(['id', 'legal_name']),
            'drafts' => $drafts,
            'canCreateBatch' => Auth::user()?->hasRoleAtCurrentCompany(['admin', 'operator']) ?? false,
        ])->layout('layouts.app', ['title' => 'GNREs']);
    }
}
