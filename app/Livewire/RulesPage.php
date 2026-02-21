<?php

namespace App\Livewire;

use App\Models\BrazilState;
use App\Models\GnreRevenue;
use App\Models\GnreRule;
use App\Models\GnreScenario;
use App\Services\Gnre\GnreReferenceData;
use App\Services\RuleEngine\RulePackageImporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class RulesPage extends Component
{
    use WithPagination;

    // --- Filtros da listagem ---
    public ?string $filterUf = null;

    public ?string $filterScenario = null;

    public ?string $filterSourceDocType = null;

    // --- Estado do formulário ---
    public bool $showForm = false;

    public ?int $editingRuleId = null;

    public ?int $confirmingDeleteId = null;

    public string $packageJson = '';

    // --- Campos do formulário ---
    public string $formUf = '';

    public string $formScenario = '';

    public ?string $formRevenue = null;

    public string $formSourceDocType = 'CTe';

    public string $formRuleCode = '';

    public string $formVersion = '2.00.0';

    public string $formValidFrom = '';

    public ?string $formValidTo = null;

    public string $formPriority = '10';

    public bool $formIsActive = true;

    public string $formAllowedTipoValor = '11';

    /**
     * @var array<int, string>
     */
    public array $formRequiredFields = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $formValidationRows = [];

    /**
     * @var array<int, array<string, string>>
     */
    public array $formPrefillRows = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $formExtraFieldRows = [];

    /**
     * @var array<string, mixed>
     */
    public array $formFlags = [];

    public string $formFlagsJson = '{}';

    // --- Expandir detalhes de regra ---
    public ?int $expandedRuleId = null;

    public function mount(): void
    {
        $this->formValidFrom = now()->toDateString();
    }

    // ==============================
    //  AÇÕES DE REGRAS
    // ==============================

    public function openNewForm(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingRuleId = null;
    }

    public function editRule(int $ruleId): void
    {
        $rule = GnreRule::query()->with(['state', 'scenario', 'revenue'])->find($ruleId);
        if (! $rule) {
            session()->flash('rules_message', 'Regra não encontrada.');

            return;
        }

        $this->editingRuleId = $rule->id;
        $this->formUf = $rule->state?->code ?? '';
        $this->formScenario = $rule->scenario?->slug ?? '';
        $this->formRevenue = $rule->revenue?->code;
        $this->formSourceDocType = $rule->source_doc_type ?? 'CTe';
        $this->formRuleCode = $rule->rule_code ?? '';
        $this->formVersion = $rule->version ?? '2.00.0';
        $this->formValidFrom = optional($rule->valid_from)?->format('Y-m-d') ?? now()->toDateString();
        $this->formValidTo = optional($rule->valid_to)?->format('Y-m-d');
        $this->formPriority = (string) ($rule->priority ?? 10);
        $this->formIsActive = (bool) $rule->is_active;
        $this->formAllowedTipoValor = is_array($rule->allowed_tipo_valor) ? implode(',', $rule->allowed_tipo_valor) : '11';

        $this->formRequiredFields = is_array($rule->required_fields) ? array_values($rule->required_fields) : [];

        $this->formValidationRows = [];
        $fieldRules = Arr::get($rule->validation_rules ?? [], 'fields', []);
        foreach ($fieldRules as $field => $rules) {
            $this->formValidationRows[] = [
                'field' => $field,
                'required' => (bool) Arr::get($rules, 'required', false),
                'type' => Arr::get($rules, 'type', ''),
                'regex' => str_replace(['/', '/'], '', Arr::get($rules, 'regex', '')),
                'length' => (string) (Arr::get($rules, 'length') ?? ''),
                'min' => (string) (Arr::get($rules, 'min') ?? ''),
                'max' => (string) (Arr::get($rules, 'max') ?? ''),
            ];
        }

        $this->formPrefillRows = [];
        $prefillMap = is_array($rule->prefill_map) ? $rule->prefill_map : [];
        foreach ($prefillMap as $field => $path) {
            $this->formPrefillRows[] = ['field' => (string) $field, 'path' => (string) $path];
        }

        $this->formExtraFieldRows = is_array($rule->extra_fields_schema) ? $rule->extra_fields_schema : [];
        $this->formFlags = is_array($rule->flags) ? $rule->flags : [];
        $this->formFlagsJson = json_encode($this->formFlags, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}';
        $this->showForm = true;
    }

    public function duplicateRule(int $ruleId): void
    {
        $rule = GnreRule::query()->with(['state', 'scenario', 'revenue'])->find($ruleId);
        if (! $rule) {
            return;
        }

        $this->editRule($ruleId);
        $this->editingRuleId = null;
        $this->formRuleCode = $rule->rule_code.'_COPIA';
        session()->flash('rules_message', 'Regra duplicada no formulário. Edite e salve.');
    }

    public function toggleRule(int $ruleId): void
    {
        $rule = GnreRule::query()->find($ruleId);
        if (! $rule) {
            return;
        }

        $rule->update(['is_active' => ! $rule->is_active]);
        session()->flash('rules_message', $rule->is_active ? 'Regra ativada.' : 'Regra desativada.');
    }

    public function confirmDelete(int $ruleId): void
    {
        $this->confirmingDeleteId = $ruleId;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDeleteId = null;
    }

    public function deleteRule(): void
    {
        if (! $this->confirmingDeleteId) {
            return;
        }

        $rule = GnreRule::query()->find($this->confirmingDeleteId);
        if ($rule) {
            $rule->delete();
            session()->flash('rules_message', "Regra #{$this->confirmingDeleteId} excluída.");
        }

        $this->confirmingDeleteId = null;
    }

    public function toggleExpand(int $ruleId): void
    {
        $this->expandedRuleId = $this->expandedRuleId === $ruleId ? null : $ruleId;
    }

    // ==============================
    //  TEMPLATES
    // ==============================

    public function loadTemplate(string $templateKey): void
    {
        $templates = GnreReferenceData::ruleTemplates();
        $template = $templates[$templateKey] ?? null;
        if (! $template) {
            return;
        }

        $data = $template['data'];
        $this->resetForm();
        $this->showForm = true;

        $this->formScenario = $data['scenario'] ?? '';
        $this->formRevenue = $data['revenue'] ?? null;
        $this->formSourceDocType = $data['source_doc_type'] ?? 'CTe';
        $this->formRuleCode = ($this->formUf ?: 'UF').$data['rule_code_suffix'];
        $this->formRequiredFields = $data['required_fields'] ?? [];
        $this->formValidationRows = $data['validation_rows'] ?? [];
        $this->formPrefillRows = $data['prefill_rows'] ?? [];
        $this->formAllowedTipoValor = $data['allowed_tipo_valor'] ?? '11';
        $this->formFlags = $data['flags'] ?? [];
        $this->formFlagsJson = json_encode($this->formFlags, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}';

        session()->flash('rules_message', "Template \"{$template['label']}\" carregado. Preencha a UF e ajuste os campos antes de salvar.");
    }

    // ==============================
    //  IMPORTAR PACOTE JSON
    // ==============================

    public function importRulePackage(RulePackageImporter $importer): void
    {
        $this->validate([
            'packageJson' => ['required', 'string', 'min:10'],
        ]);

        try {
            $result = $importer->importFromJson($this->packageJson, null, Auth::id());
            $this->packageJson = '';
            session()->flash(
                'rules_message',
                "Pacote importado. Regras importadas: {$result['imported_rules']}. Ignoradas: {$result['skipped_rules']}."
            );
        } catch (Throwable $e) {
            session()->flash('rules_message', "Falha ao importar pacote: {$e->getMessage()}");
        }
    }

    // ==============================
    //  SALVAR REGRA (CRIAR / EDITAR)
    // ==============================

    public function saveRule(): void
    {
        $this->validate([
            'formUf' => ['required', 'size:2'],
            'formScenario' => ['required', 'string'],
            'formRevenue' => ['nullable', 'string', 'max:10'],
            'formSourceDocType' => ['required', 'in:NFe,CTe,Outros'],
            'formRuleCode' => ['required', 'string', 'max:255'],
            'formVersion' => ['required', 'string', 'max:50'],
            'formValidFrom' => ['required', 'date'],
            'formValidTo' => ['nullable', 'date', 'after_or_equal:formValidFrom'],
            'formPriority' => ['required', 'integer', 'min:1', 'max:255'],
            'formAllowedTipoValor' => ['required', 'string'],
        ]);

        $state = BrazilState::query()->where('code', strtoupper($this->formUf))->first();
        $scenario = GnreScenario::query()->where('slug', $this->formScenario)->first();
        $revenue = $this->formRevenue ? GnreRevenue::query()->where('code', $this->formRevenue)->first() : null;

        if (! $state || ! $scenario) {
            session()->flash('rules_message', 'UF ou cenário inválido.');

            return;
        }

        $requiredFields = $this->buildRequiredFields();
        $validationRules = ['fields' => $this->buildValidationFields()];
        $extraFieldsSchema = $this->buildExtraFieldsSchema();
        $prefillMap = $this->buildPrefillMap();

        $flags = json_decode($this->formFlagsJson, true);
        if (! is_array($flags)) {
            $flags = [];
        }

        $allowedTipoValor = collect(explode(',', $this->formAllowedTipoValor))
            ->map(static fn (string $item): string => trim($item))
            ->filter(static fn (string $item): bool => $item !== '')
            ->values()
            ->all();

        $data = [
            'source_doc_type' => $this->formSourceDocType,
            'priority' => (int) $this->formPriority,
            'valid_to' => $this->formValidTo,
            'is_active' => $this->formIsActive,
            'required_fields' => $requiredFields,
            'extra_fields_schema' => $extraFieldsSchema,
            'validation_rules' => $validationRules,
            'dependencies' => [],
            'prefill_map' => $prefillMap,
            'allowed_tipo_valor' => count($allowedTipoValor) ? $allowedTipoValor : ['11'],
            'flags' => $flags,
            'created_by_user_id' => Auth::id(),
        ];

        if ($this->editingRuleId) {
            $rule = GnreRule::query()->find($this->editingRuleId);
            if ($rule) {
                $rule->update(array_merge($data, [
                    'state_id' => $state->id,
                    'scenario_id' => $scenario->id,
                    'revenue_id' => $revenue?->id,
                    'rule_code' => $this->formRuleCode,
                    'version' => $this->formVersion,
                    'valid_from' => $this->formValidFrom,
                ]));
                session()->flash('rules_message', "Regra #{$rule->id} atualizada com sucesso.");
            }
        } else {
            $rule = GnreRule::query()->create(array_merge($data, [
                'company_id' => null,
                'state_id' => $state->id,
                'scenario_id' => $scenario->id,
                'revenue_id' => $revenue?->id,
                'rule_code' => $this->formRuleCode,
                'version' => $this->formVersion,
                'valid_from' => $this->formValidFrom,
            ]));
            session()->flash('rules_message', "Regra #{$rule->id} cadastrada com sucesso.");
        }

        $this->showForm = false;
        $this->editingRuleId = null;
        $this->resetForm();
    }

    // ==============================
    //  CADASTRAR RECEITA / CENÁRIO (mantido)
    // ==============================

    public string $newRevenueCode = '';

    public string $newRevenueName = '';

    public string $newScenarioSlug = '';

    public string $newScenarioName = '';

    public function createRevenue(): void
    {
        $validated = $this->validate([
            'newRevenueCode' => ['required', 'string', 'max:10', 'unique:gnre_revenues,code'],
            'newRevenueName' => ['required', 'string', 'max:255'],
        ]);

        GnreRevenue::query()->create([
            'code' => $validated['newRevenueCode'],
            'name' => $validated['newRevenueName'],
            'default_tipo_valor' => '11',
            'is_active' => true,
        ]);

        $this->reset(['newRevenueCode', 'newRevenueName']);
        session()->flash('rules_message', 'Receita cadastrada.');
    }

    public function createScenario(): void
    {
        $validated = $this->validate([
            'newScenarioSlug' => ['required', 'string', 'max:255', 'unique:gnre_scenarios,slug'],
            'newScenarioName' => ['required', 'string', 'max:255'],
        ]);

        GnreScenario::query()->create([
            'slug' => $validated['newScenarioSlug'],
            'name' => $validated['newScenarioName'],
            'is_active' => true,
            'requires_recipient' => true,
        ]);

        $this->reset(['newScenarioSlug', 'newScenarioName']);
        session()->flash('rules_message', 'Cenário cadastrado.');
    }

    // ==============================
    //  MANIPULAÇÃO DE LINHAS DO FORMULÁRIO
    // ==============================

    public function addRequiredField(): void
    {
        $this->formRequiredFields[] = '';
    }

    public function removeRequiredField(int $index): void
    {
        unset($this->formRequiredFields[$index]);
        $this->formRequiredFields = array_values($this->formRequiredFields);
    }

    public function addValidationRow(): void
    {
        $this->formValidationRows[] = [
            'field' => '',
            'required' => false,
            'type' => '',
            'regex' => '',
            'length' => '',
            'min' => '',
            'max' => '',
        ];
    }

    public function removeValidationRow(int $index): void
    {
        unset($this->formValidationRows[$index]);
        $this->formValidationRows = array_values($this->formValidationRows);
    }

    public function addPrefillRow(): void
    {
        $this->formPrefillRows[] = ['field' => '', 'path' => ''];
    }

    public function removePrefillRow(int $index): void
    {
        unset($this->formPrefillRows[$index]);
        $this->formPrefillRows = array_values($this->formPrefillRows);
    }

    public function addExtraFieldRow(): void
    {
        $this->formExtraFieldRows[] = [
            'name' => '',
            'label' => '',
            'type' => 'string',
            'required' => false,
        ];
    }

    public function removeExtraFieldRow(int $index): void
    {
        unset($this->formExtraFieldRows[$index]);
        $this->formExtraFieldRows = array_values($this->formExtraFieldRows);
    }

    // ==============================
    //  BUILDERS INTERNOS
    // ==============================

    /**
     * @return array<int, string>
     */
    private function buildRequiredFields(): array
    {
        $fields = collect($this->formRequiredFields)
            ->map(static fn (mixed $field): string => trim((string) $field))
            ->filter(static fn (string $field): bool => $field !== '')
            ->values();

        foreach ($this->formValidationRows as $row) {
            $field = trim((string) Arr::get($row, 'field'));
            $isRequired = (bool) Arr::get($row, 'required', false);
            if ($field !== '' && $isRequired) {
                $fields->push($field);
            }
        }

        return $fields->unique()->values()->all();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function buildValidationFields(): array
    {
        $fields = [];
        foreach ($this->formValidationRows as $row) {
            $field = trim((string) Arr::get($row, 'field'));
            if ($field === '') {
                continue;
            }

            $rule = [];
            if ((bool) Arr::get($row, 'required', false)) {
                $rule['required'] = true;
            }

            $type = trim((string) Arr::get($row, 'type'));
            if (in_array($type, ['numeric', 'string', 'date'], true)) {
                $rule['type'] = $type;
            }

            $regex = trim((string) Arr::get($row, 'regex'));
            if ($regex !== '') {
                $rule['regex'] = $this->normalizeRegex($regex);
            }

            $length = trim((string) Arr::get($row, 'length'));
            if ($length !== '' && is_numeric($length)) {
                $rule['length'] = (int) $length;
            }

            $min = trim((string) Arr::get($row, 'min'));
            if ($min !== '' && is_numeric($min)) {
                $rule['min'] = (float) $min;
            }

            $max = trim((string) Arr::get($row, 'max'));
            if ($max !== '' && is_numeric($max)) {
                $rule['max'] = (float) $max;
            }

            $fields[$field] = $rule;
        }

        return $fields;
    }

    /**
     * @return array<int, array{name: string, label: string, type: string, required: bool}>
     */
    private function buildExtraFieldsSchema(): array
    {
        return collect($this->formExtraFieldRows)
            ->map(function (array $row): ?array {
                $name = trim((string) Arr::get($row, 'name'));
                if ($name === '') {
                    return null;
                }

                $type = trim((string) Arr::get($row, 'type'));
                if (! in_array($type, ['string', 'numeric', 'date'], true)) {
                    $type = 'string';
                }

                return [
                    'name' => $name,
                    'label' => trim((string) Arr::get($row, 'label')) ?: $name,
                    'type' => $type,
                    'required' => (bool) Arr::get($row, 'required', false),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function buildPrefillMap(): array
    {
        $map = [];
        foreach ($this->formPrefillRows as $row) {
            $field = trim((string) Arr::get($row, 'field'));
            $path = trim((string) Arr::get($row, 'path'));
            if ($field === '' || $path === '') {
                continue;
            }

            $map[$field] = $path;
        }

        return $map;
    }

    private function normalizeRegex(string $pattern): string
    {
        $trimmed = trim($pattern);
        if ($trimmed === '') {
            return $trimmed;
        }

        if (str_starts_with($trimmed, '/') && str_ends_with($trimmed, '/')) {
            return $trimmed;
        }

        return '/'.str_replace('/', '\\/', $trimmed).'/';
    }

    private function resetForm(): void
    {
        $this->editingRuleId = null;
        $this->formUf = '';
        $this->formScenario = '';
        $this->formRevenue = null;
        $this->formSourceDocType = 'CTe';
        $this->formRuleCode = '';
        $this->formVersion = '2.00.0';
        $this->formValidFrom = now()->toDateString();
        $this->formValidTo = null;
        $this->formPriority = '10';
        $this->formIsActive = true;
        $this->formAllowedTipoValor = '11';
        $this->formRequiredFields = ['document_origin_key', 'value'];
        $this->formValidationRows = [
            [
                'field' => 'document_origin_key',
                'required' => true,
                'type' => '',
                'regex' => '^\\d{44}$',
                'length' => '44',
                'min' => '',
                'max' => '',
            ],
            [
                'field' => 'value',
                'required' => true,
                'type' => 'numeric',
                'regex' => '',
                'length' => '',
                'min' => '0.01',
                'max' => '',
            ],
        ];
        $this->formPrefillRows = [];
        $this->formExtraFieldRows = [];
        $this->formFlags = [];
        $this->formFlagsJson = '{}';
    }

    // ==============================
    //  RENDER
    // ==============================

    public function render()
    {
        $rules = GnreRule::query()
            ->with(['state', 'scenario', 'revenue'])
            ->when($this->filterUf, fn (Builder $q) => $q->whereHas('state', fn ($sq) => $sq->where('code', $this->filterUf)))
            ->when($this->filterScenario, fn (Builder $q) => $q->whereHas('scenario', fn ($sq) => $sq->where('slug', $this->filterScenario)))
            ->when($this->filterSourceDocType, fn (Builder $q) => $q->where('source_doc_type', $this->filterSourceDocType))
            ->latest()
            ->paginate(20);

        return view('livewire.rules-page', [
            'rules' => $rules,
            'states' => BrazilState::query()->orderBy('code')->get(['code', 'name']),
            'scenarios' => GnreScenario::query()->orderBy('name')->get(['slug', 'name']),
            'revenues' => GnreRevenue::query()->orderBy('code')->get(['code', 'name']),
            'documentOriginTypes' => GnreReferenceData::documentOriginTypes(),
            'valorTypes' => GnreReferenceData::valorTypes(),
            'fieldLabels' => GnreReferenceData::knownFieldLabels(),
            'ruleTemplates' => GnreReferenceData::ruleTemplates(),
        ])->layout('layouts.app', ['title' => 'Regras']);
    }
}
