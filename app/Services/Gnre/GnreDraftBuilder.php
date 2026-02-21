<?php

namespace App\Services\Gnre;

use App\Models\BrazilState;
use App\Models\GnreDraft;
use App\Models\GnreRevenue;
use App\Models\GnreScenario;
use App\Models\ImportedDocument;
use App\Services\Audit\AuditLogger;
use App\Services\RuleEngine\RuleEngineService;
use Illuminate\Support\Arr;

class GnreDraftBuilder
{
    public function __construct(
        private readonly RuleEngineService $ruleEngine,
        private readonly AuditLogger $auditLogger
    ) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function buildFromDocument(ImportedDocument $document, array $context): GnreDraft
    {
        $stateCode = (string) (Arr::get($context, 'state_code') ?? $document->uf_destino ?? $document->destinatario_uf);
        $scenarioSlug = (string) Arr::get($context, 'scenario_slug');
        $revenueCode = Arr::get($context, 'revenue_code');

        $state = BrazilState::query()->where('code', $stateCode)->firstOrFail();
        $scenario = GnreScenario::query()->where('slug', $scenarioSlug)->firstOrFail();
        $revenue = filled($revenueCode)
            ? GnreRevenue::query()->where('code', $revenueCode)->first()
            : null;

        $rule = $this->ruleEngine->resolveRule([
            'company_id' => $document->company_id,
            'uf' => $stateCode,
            'scenario_slug' => $scenarioSlug,
            'source_doc_type' => $document->doc_type,
            'revenue_code' => $revenueCode,
            'date' => $document->issued_at,
        ]);

        $documentValue = (float) ($document->valor_icms ?? $document->valor_total ?? 0);
        $draftValue = (float) (Arr::get($context, 'value') ?? $documentValue);

        $mergedExtras = array_merge(
            $this->buildExtras($document, is_array($rule?->prefill_map) ? $rule->prefill_map : []),
            is_array(Arr::get($context, 'extras')) ? Arr::get($context, 'extras') : []
        );

        $payload = [
            'emitente' => [
                'cnpj_cpf' => $document->emitente_cnpj_cpf,
                'razao' => $document->emitente_razao,
                'ie' => $document->emitente_ie,
                'uf' => $document->emitente_uf,
            ],
            'destinatario' => [
                'cnpj_cpf' => $document->destinatario_cnpj_cpf,
                'razao' => $document->destinatario_razao,
                'ie' => $document->destinatario_ie,
                'uf' => $document->destinatario_uf,
            ],
            'document_origin_type' => $document->doc_type,
            'document_origin_key' => $document->document_key,
            'reference_period' => Arr::get($context, 'reference_period')
                ?? optional($document->issued_at)->format('Y-m'),
            'due_date' => Arr::get($context, 'due_date'),
            'payment_date' => Arr::get($context, 'payment_date'),
            'tipo_valor' => Arr::get($context, 'tipo_valor', '11'),
            'value' => $draftValue,
            'extras' => $mergedExtras,
        ];

        $validation = $rule ? $this->ruleEngine->validatePayload($rule, $payload) : ['valid' => true, 'errors' => []];

        $draft = GnreDraft::query()->create([
            'company_id' => $document->company_id,
            'imported_document_id' => $document->id,
            'rule_id' => $rule?->id,
            'state_id' => $state->id,
            'scenario_id' => $scenario->id,
            'revenue_id' => $revenue?->id ?? $rule?->revenue_id,
            'created_by_user_id' => Arr::get($context, 'user_id'),
            'status' => $validation['valid'] ? 'validada' : 'rascunho',
            'emitente' => $payload['emitente'],
            'destinatario' => $payload['destinatario'],
            'document_origin_type' => $payload['document_origin_type'],
            'document_origin_key' => $payload['document_origin_key'],
            'reference_period' => $payload['reference_period'],
            'due_date' => $payload['due_date'],
            'payment_date' => $payload['payment_date'],
            'tipo_valor' => $payload['tipo_valor'],
            'value' => $payload['value'],
            'use_document_suggested_value' => (bool) Arr::get($context, 'use_document_value', true),
            'extras' => $payload['extras'],
            'validation_errors' => $validation['errors'],
            'validation_passed_at' => $validation['valid'] ? now() : null,
            'rule_version' => $rule?->version,
            'rule_snapshot' => $rule ? $this->ruleEngine->buildUiSchema($rule) : null,
        ]);

        $this->auditLogger->log(
            action: 'gnre.draft.created',
            entityType: 'gnre_draft',
            entityId: (string) $draft->id,
            companyId: $document->company_id,
            userId: Arr::get($context, 'user_id'),
            context: [
                'document_id' => $document->id,
                'document_key' => $document->document_key,
                'scenario' => $scenarioSlug,
                'state' => $stateCode,
                'revenue' => $revenueCode,
                'rule_id' => $rule?->id,
                'rule_version' => $rule?->version,
                'status' => $draft->status,
            ]
        );

        return $draft;
    }

    /**
     * @param  array<string, string>  $prefillMap
     * @return array<string, mixed>
     */
    private function buildExtras(ImportedDocument $document, array $prefillMap): array
    {
        $extras = [];
        $base = $document->toArray();

        foreach ($prefillMap as $field => $path) {
            $value = Arr::get($base, (string) $path);
            if ($value === null) {
                $value = Arr::get($base['parsed_payload'] ?? [], (string) $path);
            }

            if ($value !== null) {
                $extras[$field] = $value;
            }
        }

        if (! isset($extras['chaveDocumento']) && filled($document->document_key)) {
            $extras['chaveDocumento'] = $document->document_key;
        }

        return $extras;
    }
}
