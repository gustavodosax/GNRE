<?php

namespace App\Livewire;

use App\Models\Company;
use App\Models\GnreDraft;
use App\Models\GnreValidationIssue;
use App\Models\ImportedDocument;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class DashboardPage extends Component
{
    public ?int $companyId = null;

    public string $period = '30';

    public ?string $uf = null;

    public ?string $docType = null;

    public ?string $scenario = null;

    public function mount(): void
    {
        $this->companyId = Auth::user()?->current_company_id ?? Company::query()->value('id');
    }

    public function render()
    {
        $startDate = Carbon::now()->subDays((int) $this->period)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        $docsBase = ImportedDocument::query()
            ->when($this->companyId, fn (Builder $q) => $q->where('company_id', $this->companyId))
            ->when($this->uf, fn (Builder $q) => $q->where('uf_destino', $this->uf))
            ->when($this->docType, fn (Builder $q) => $q->where('doc_type', $this->docType));

        $gnreBase = GnreDraft::query()
            ->with(['state', 'scenario', 'revenue'])
            ->when($this->companyId, fn (Builder $q) => $q->where('company_id', $this->companyId))
            ->when($this->scenario, fn (Builder $q) => $q->whereHas('scenario', fn ($sq) => $sq->where('slug', $this->scenario)))
            ->when($this->uf, fn (Builder $q) => $q->whereHas('state', fn ($sq) => $sq->where('code', $this->uf)));

        $metrics = [
            'docs_7' => (clone $docsBase)->where('created_at', '>=', now()->subDays(7))->count(),
            'docs_30' => (clone $docsBase)->where('created_at', '>=', now()->subDays(30))->count(),
            'docs_90' => (clone $docsBase)->where('created_at', '>=', now()->subDays(90))->count(),
            'gnre_rascunho' => (clone $gnreBase)->where('status', 'rascunho')->count(),
            'gnre_prontas' => (clone $gnreBase)->where('status', 'pronta_exportar')->count(),
            'gnre_exportadas' => (clone $gnreBase)->where('status', 'exportada')->count(),
        ];

        $valueByUf = (clone $gnreBase)
            ->select('brazil_states.code as uf', DB::raw('SUM(value) as total'))
            ->join('brazil_states', 'brazil_states.id', '=', 'gnre_drafts.state_id')
            ->whereBetween('gnre_drafts.created_at', [$startDate, $endDate])
            ->groupBy('brazil_states.code')
            ->orderByDesc('total')
            ->get();

        $valueByScenario = (clone $gnreBase)
            ->select('gnre_scenarios.slug as scenario', DB::raw('SUM(value) as total'))
            ->join('gnre_scenarios', 'gnre_scenarios.id', '=', 'gnre_drafts.scenario_id')
            ->whereBetween('gnre_drafts.created_at', [$startDate, $endDate])
            ->groupBy('gnre_scenarios.slug')
            ->orderByDesc('total')
            ->get();

        $validationErrors = GnreValidationIssue::query()
            ->select('field', DB::raw('COUNT(*) as total'))
            ->join('gnre_drafts', 'gnre_drafts.id', '=', 'gnre_validation_issues.gnre_draft_id')
            ->when($this->companyId, fn (Builder $q) => $q->where('gnre_drafts.company_id', $this->companyId))
            ->whereBetween('gnre_validation_issues.created_at', [$startDate, $endDate])
            ->groupBy('field')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $importsSeries = (clone $docsBase)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $gnresSeries = (clone $gnreBase)
            ->selectRaw('DATE(gnre_drafts.created_at) as day, COUNT(*) as total')
            ->whereBetween('gnre_drafts.created_at', [$startDate, $endDate])
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $chartLabels = collect($importsSeries)->pluck('day')
            ->merge(collect($gnresSeries)->pluck('day'))
            ->unique()
            ->sort()
            ->values();

        $importsMap = collect($importsSeries)->pluck('total', 'day');
        $gnresMap = collect($gnresSeries)->pluck('total', 'day');

        $charts = [
            'series_labels' => $chartLabels,
            'imports_data' => $chartLabels->map(fn ($day) => (int) ($importsMap[$day] ?? 0))->values(),
            'gnres_data' => $chartLabels->map(fn ($day) => (int) ($gnresMap[$day] ?? 0))->values(),
            'uf_labels' => $valueByUf->pluck('uf')->values(),
            'uf_values' => $valueByUf->pluck('total')->map(fn ($n) => (float) $n)->values(),
            'scenario_labels' => $valueByScenario->pluck('scenario')->values(),
            'scenario_values' => $valueByScenario->pluck('total')->map(fn ($n) => (float) $n)->values(),
        ];

        return view('livewire.dashboard-page', [
            'companies' => Company::query()->orderBy('legal_name')->get(['id', 'legal_name']),
            'metrics' => $metrics,
            'valueByUf' => $valueByUf,
            'valueByScenario' => $valueByScenario,
            'validationErrors' => $validationErrors,
            'charts' => $charts,
        ])->layout('layouts.app', ['title' => 'Dashboard']);
    }
}
