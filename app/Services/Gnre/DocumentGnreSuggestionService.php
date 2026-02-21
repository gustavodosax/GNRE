<?php

namespace App\Services\Gnre;

use App\Models\GnreScenario;
use App\Models\ImportedDocument;
use App\Services\Plugins\PluginRegistry;
use App\Services\RuleEngine\RuleEngineService;

class DocumentGnreSuggestionService
{
    public function __construct(
        private readonly PluginRegistry $pluginRegistry,
        private readonly RuleEngineService $ruleEngine
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function suggestForDocument(ImportedDocument $document): array
    {
        $documentData = $document->toArray();
        $baseSuggestions = $this->baseSuggestions($documentData);
        $rows = [];

        foreach ($baseSuggestions as $row) {
            $scenarioSlug = (string) ($row['scenario_slug'] ?? '');
            if ($scenarioSlug === '') {
                continue;
            }

            $scenario = GnreScenario::query()->where('slug', $scenarioSlug)->first();
            if (! $scenario) {
                continue;
            }

            $scenarioPlugin = $this->pluginRegistry->scenarioPlugin($scenarioSlug);
            $scenarioSuggestion = $scenarioPlugin ? $scenarioPlugin->suggest($documentData) : [];

            $stateCode = (string) ($row['state_code'] ?? $scenarioSuggestion['state_code'] ?? $document->uf_destino ?? '');
            $revenueCode = $row['revenue_code'] ?? $scenarioSuggestion['revenue_code'] ?? null;
            $suggestedValue = $row['suggested_value'] ?? $document->valor_icms ?? $document->valor_total;
            $suggestedExtras = array_merge(
                is_array($scenarioSuggestion['extras'] ?? null) ? $scenarioSuggestion['extras'] : [],
                is_array($row['extras'] ?? null) ? $row['extras'] : []
            );

            $rule = $stateCode !== ''
                ? $this->ruleEngine->resolveRule([
                    'company_id' => $document->company_id,
                    'uf' => $stateCode,
                    'scenario_slug' => $scenarioSlug,
                    'source_doc_type' => $document->doc_type,
                    'revenue_code' => $revenueCode,
                    'date' => $document->issued_at,
                ])
                : null;

            $rows[] = [
                'scenario_slug' => $scenarioSlug,
                'scenario_name' => $scenario->name,
                'state_code' => $stateCode,
                'revenue_code' => $revenueCode ?? $rule?->revenue?->code,
                'suggested_value' => $suggestedValue,
                'suggested_tipo_valor' => $rule?->allowed_tipo_valor[0] ?? '11',
                'suggested_extras' => $suggestedExtras,
                'requires_recipient' => $scenario->requires_recipient,
                'rule_id' => $rule?->id,
                'rule_version' => $rule?->version,
                'ui_schema' => $rule ? $this->ruleEngine->buildUiSchema($rule) : null,
            ];
        }

        return collect($rows)
            ->unique(fn (array $row): string => implode('|', [
                $row['scenario_slug'],
                (string) $row['state_code'],
                (string) $row['revenue_code'],
            ]))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $documentData
     * @return array<int, array<string, mixed>>
     */
    private function baseSuggestions(array $documentData): array
    {
        $type = (string) ($documentData['doc_type'] ?? '');
        $plugin = $this->pluginRegistry->documentPlugin($type);

        if ($plugin) {
            return $plugin->suggestGnres($documentData);
        }

        if ($type === 'CTe') {
            return [[
                'scenario_slug' => 'transporte',
                'state_code' => $documentData['uf_destino'] ?? null,
                'revenue_code' => '100099',
                'suggested_value' => $documentData['valor_icms'] ?? $documentData['valor_total'] ?? null,
            ]];
        }

        return [
            [
                'scenario_slug' => 'difal_fcp',
                'state_code' => $documentData['uf_destino'] ?? null,
                'revenue_code' => '100102',
                'suggested_value' => $documentData['valor_total'] ?? null,
            ],
            [
                'scenario_slug' => 'icms_st',
                'state_code' => $documentData['uf_destino'] ?? null,
                'revenue_code' => '100099',
                'suggested_value' => $documentData['valor_icms_st'] ?? null,
            ],
            [
                'scenario_slug' => 'antecipacao',
                'state_code' => $documentData['uf_destino'] ?? null,
                'revenue_code' => '100110',
                'suggested_value' => $documentData['valor_icms'] ?? null,
            ],
        ];
    }
}
