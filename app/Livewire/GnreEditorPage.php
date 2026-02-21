<?php

namespace App\Livewire;

use App\Models\BrazilState;
use App\Models\GnreDraft;
use App\Models\GnreRevenue;
use App\Models\GnreScenario;
use App\Models\GnreValidationIssue;
use App\Services\Gnre\GnreXmlBuilder;
use App\Services\RuleEngine\RuleEngineService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Throwable;

class GnreEditorPage extends Component
{
    public ?int $draftId = null;

    public int $step = 1;

    public ?int $companyId = null;

    public ?string $stateCode = null;

    public ?string $scenarioSlug = null;

    public ?string $revenueCode = null;

    public string $documentOriginType = 'NFe';

    public ?string $documentOriginKey = null;

    public ?string $referencePeriod = null;

    public ?string $dueDate = null;

    public ?string $paymentDate = null;

    public string $tipoValor = '11';

    public string $value = '0.00';

    public string $emitenteDocumento = '';

    public string $emitenteRazao = '';

    public string $emitenteIe = '';

    public string $emitenteUf = '';

    public string $destinatarioDocumento = '';

    public string $destinatarioRazao = '';

    public string $destinatarioIe = '';

    public string $destinatarioUf = '';

    public string $extrasJson = '{}';

    /**
     * @var array<int, array<string, string>>
     */
    public array $validationErrors = [];

    /**
     * @var array<string, mixed>|null
     */
    public ?array $uiSchema = null;

    public function mount(?int $draftId = null): void
    {
        $this->draftId = $draftId;
        $this->companyId = Auth::user()?->current_company_id;
        $this->referencePeriod = now()->format('Y-m');

        if ($this->draftId) {
            $this->loadDraft((int) $this->draftId);
        }
    }

    public function updatedStateCode(): void
    {
        $this->refreshRuleSchema();
    }

    public function updatedScenarioSlug(): void
    {
        $this->refreshRuleSchema();
    }

    public function updatedRevenueCode(): void
    {
        $this->refreshRuleSchema();
    }

    public function updatedDocumentOriginType(): void
    {
        $this->refreshRuleSchema();
    }

    public function nextStep(): void
    {
        $this->step = min(5, $this->step + 1);
    }

    public function prevStep(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function saveDraft(): void
    {
        $this->validate($this->baseRules());

        $extras = $this->decodeExtras();
        $state = BrazilState::query()->where('code', $this->stateCode)->first();
        $scenario = GnreScenario::query()->where('slug', $this->scenarioSlug)->first();
        $revenue = $this->revenueCode ? GnreRevenue::query()->where('code', $this->revenueCode)->first() : null;

        if (! $state || ! $scenario) {
            session()->flash('gnre_editor_message', 'UF/cenario invalido.');

            return;
        }

        $draft = $this->draftId ? GnreDraft::query()->find($this->draftId) : new GnreDraft;

        if (! $draft) {
            session()->flash('gnre_editor_message', 'Rascunho nao encontrado.');

            return;
        }

        $draft->fill([
            'company_id' => $draft->company_id ?? $this->companyId,
            'state_id' => $state->id,
            'scenario_id' => $scenario->id,
            'revenue_id' => $revenue?->id,
            'document_origin_type' => $this->documentOriginType,
            'document_origin_key' => $this->documentOriginKey,
            'reference_period' => $this->referencePeriod,
            'due_date' => $this->dueDate,
            'payment_date' => $this->paymentDate,
            'tipo_valor' => $this->tipoValor,
            'value' => (float) $this->value,
            'emitente' => [
                'cnpj_cpf' => $this->emitenteDocumento,
                'razao' => $this->emitenteRazao,
                'ie' => $this->emitenteIe,
                'uf' => $this->emitenteUf,
            ],
            'destinatario' => [
                'cnpj_cpf' => $this->destinatarioDocumento,
                'razao' => $this->destinatarioRazao,
                'ie' => $this->destinatarioIe,
                'uf' => $this->destinatarioUf,
            ],
            'extras' => $extras,
            'status' => $draft->status ?: 'rascunho',
            'created_by_user_id' => $draft->created_by_user_id ?? Auth::id(),
        ]);
        $draft->save();

        $this->draftId = $draft->id;
        $this->refreshRuleSchema();
        session()->flash('gnre_editor_message', "Rascunho #{$draft->id} salvo.");
    }

    public function validateWithRuleEngine(RuleEngineService $ruleEngine): void
    {
        if (! $this->draftId) {
            $this->saveDraft();
        }

        $draft = $this->draftId ? GnreDraft::query()->find($this->draftId) : null;
        if (! $draft) {
            session()->flash('gnre_editor_message', 'Salve o rascunho antes de validar.');

            return;
        }

        $rule = $ruleEngine->resolveRule([
            'company_id' => $draft->company_id,
            'uf' => $this->stateCode,
            'scenario_slug' => $this->scenarioSlug,
            'source_doc_type' => $this->documentOriginType,
            'revenue_code' => $this->revenueCode,
            'date' => now(),
        ]);

        if (! $rule) {
            $this->validationErrors = [[
                'field' => 'rule',
                'message' => 'Regra nao encontrada para a combinacao selecionada.',
            ]];
            $draft->update([
                'status' => 'rascunho',
                'validation_errors' => $this->validationErrors,
                'validation_passed_at' => null,
            ]);
            session()->flash('gnre_editor_message', 'Regra nao encontrada.');

            return;
        }

        $payload = [
            'document_origin_type' => $this->documentOriginType,
            'document_origin_key' => $this->documentOriginKey,
            'reference_period' => $this->referencePeriod,
            'tipo_valor' => $this->tipoValor,
            'value' => (float) $this->value,
            'extras' => $this->decodeExtras(),
        ];

        $validation = $ruleEngine->validatePayload($rule, $payload);
        $this->validationErrors = array_map(
            static fn (array $error): array => [
                'field' => (string) ($error['field'] ?? ''),
                'message' => (string) ($error['message'] ?? ''),
            ],
            $validation['errors']
        );

        $draft->update([
            'rule_id' => $rule->id,
            'rule_version' => $rule->version,
            'rule_snapshot' => $ruleEngine->buildUiSchema($rule),
            'validation_errors' => $this->validationErrors,
            'status' => $validation['valid'] ? 'validada' : 'rascunho',
            'validation_passed_at' => $validation['valid'] ? now() : null,
        ]);

        GnreValidationIssue::query()->where('gnre_draft_id', $draft->id)->delete();
        foreach ($this->validationErrors as $issue) {
            GnreValidationIssue::query()->create([
                'gnre_draft_id' => $draft->id,
                'field' => $issue['field'],
                'rule' => 'rule_engine',
                'message' => $issue['message'],
            ]);
        }

        session()->flash(
            'gnre_editor_message',
            $validation['valid'] ? 'GNRE validada com sucesso.' : 'Validacao com erros. Revise os campos.'
        );
    }

    public function generateXml(GnreXmlBuilder $xmlBuilder): void
    {
        if (! $this->draftId) {
            session()->flash('gnre_editor_message', 'Salve e valide antes de gerar XML.');

            return;
        }

        $draft = GnreDraft::query()->find($this->draftId);
        if (! $draft) {
            return;
        }

        if (! in_array($draft->status, ['validada', 'pronta_exportar'], true)) {
            session()->flash('gnre_editor_message', 'Somente rascunhos validados podem gerar XML.');

            return;
        }

        try {
            $xmlBuilder->generateAndStore($draft);
            $draft->refresh();
            $this->loadDraft($draft->id);
            session()->flash('gnre_editor_message', 'XML GNRE gerado com sucesso.');
        } catch (Throwable $e) {
            session()->flash('gnre_editor_message', "Falha ao gerar XML: {$e->getMessage()}");
        }
    }

    private function loadDraft(int $draftId): void
    {
        $draft = GnreDraft::query()->with(['state', 'scenario', 'revenue'])->find($draftId);

        if (! $draft) {
            return;
        }

        $this->draftId = $draft->id;
        $this->stateCode = $draft->state?->code;
        $this->scenarioSlug = $draft->scenario?->slug;
        $this->revenueCode = $draft->revenue?->code;
        $this->documentOriginType = (string) ($draft->document_origin_type ?: 'NFe');
        $this->documentOriginKey = $draft->document_origin_key;
        $this->referencePeriod = $draft->reference_period;
        $this->dueDate = optional($draft->due_date)->format('Y-m-d');
        $this->paymentDate = optional($draft->payment_date)->format('Y-m-d');
        $this->tipoValor = (string) $draft->tipo_valor;
        $this->value = number_format((float) $draft->value, 2, '.', '');
        $this->emitenteDocumento = (string) data_get($draft->emitente, 'cnpj_cpf');
        $this->emitenteRazao = (string) data_get($draft->emitente, 'razao');
        $this->emitenteIe = (string) data_get($draft->emitente, 'ie');
        $this->emitenteUf = (string) data_get($draft->emitente, 'uf');
        $this->destinatarioDocumento = (string) data_get($draft->destinatario, 'cnpj_cpf');
        $this->destinatarioRazao = (string) data_get($draft->destinatario, 'razao');
        $this->destinatarioIe = (string) data_get($draft->destinatario, 'ie');
        $this->destinatarioUf = (string) data_get($draft->destinatario, 'uf');
        $this->extrasJson = json_encode($draft->extras ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}';
        $this->validationErrors = is_array($draft->validation_errors) ? $draft->validation_errors : [];
        $this->uiSchema = is_array($draft->rule_snapshot) ? $draft->rule_snapshot : null;
    }

    private function refreshRuleSchema(): void
    {
        if (! $this->companyId || ! $this->stateCode || ! $this->scenarioSlug) {
            return;
        }

        $ruleEngine = app(RuleEngineService::class);
        $rule = $ruleEngine->resolveRule([
            'company_id' => $this->companyId,
            'uf' => $this->stateCode,
            'scenario_slug' => $this->scenarioSlug,
            'source_doc_type' => $this->documentOriginType,
            'revenue_code' => $this->revenueCode,
            'date' => now(),
        ]);

        $this->uiSchema = $rule ? $ruleEngine->buildUiSchema($rule) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeExtras(): array
    {
        $decoded = json_decode((string) $this->extrasJson, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function baseRules(): array
    {
        return [
            'stateCode' => ['required', 'string', 'size:2'],
            'scenarioSlug' => ['required', 'string'],
            'documentOriginType' => ['required', 'in:NFe,CTe,Outros'],
            'documentOriginKey' => ['nullable', 'string', 'size:44'],
            'referencePeriod' => ['nullable', 'date_format:Y-m'],
            'dueDate' => ['nullable', 'date'],
            'paymentDate' => ['nullable', 'date'],
            'tipoValor' => ['required', 'string', 'max:2'],
            'value' => ['required', 'numeric', 'min:0'],
            'emitenteDocumento' => ['nullable', 'string', 'max:20'],
            'emitenteRazao' => ['nullable', 'string', 'max:255'],
            'emitenteIe' => ['nullable', 'string', 'max:20'],
            'emitenteUf' => ['nullable', 'string', 'size:2'],
            'destinatarioDocumento' => ['nullable', 'string', 'max:20'],
            'destinatarioRazao' => ['nullable', 'string', 'max:255'],
            'destinatarioIe' => ['nullable', 'string', 'max:20'],
            'destinatarioUf' => ['nullable', 'string', 'size:2'],
        ];
    }

    public function render()
    {
        $draft = $this->draftId
            ? GnreDraft::query()->with(['state', 'scenario', 'revenue'])->find($this->draftId)
            : null;

        return view('livewire.gnre-editor-page', [
            'draft' => $draft,
            'states' => BrazilState::query()->orderBy('code')->get(['code', 'name']),
            'scenarios' => GnreScenario::query()->where('is_active', true)->orderBy('name')->get(['slug', 'name']),
            'revenues' => GnreRevenue::query()->where('is_active', true)->orderBy('code')->get(['code', 'name']),
        ])->layout('layouts.app', ['title' => 'Editor GNRE']);
    }
}
