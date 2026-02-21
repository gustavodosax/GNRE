<?php

namespace App\Services\RuleEngine;

use App\Models\BrazilState;
use App\Models\GnreRevenue;
use App\Models\GnreRule;
use App\Models\GnreRulePackage;
use App\Models\GnreScenario;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RulePackageImporter
{
    /**
     * @return array{package_id: int, imported_rules: int, skipped_rules: int}
     */
    public function importFromJson(string $json, ?int $companyId = null, ?int $userId = null): array
    {
        /** @var mixed $decoded */
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            throw new InvalidArgumentException('JSON de pacote de regras invalido.');
        }

        [$packageName, $packageVersion, $rules, $metadata] = $this->normalizePayload($decoded);

        return DB::transaction(function () use ($companyId, $userId, $packageName, $packageVersion, $rules, $metadata): array {
            $package = GnreRulePackage::query()->updateOrCreate(
                ['company_id' => $companyId, 'name' => $packageName, 'version' => $packageVersion],
                [
                    'source' => 'upload',
                    'checksum' => hash('sha256', json_encode([
                        'name' => $packageName,
                        'version' => $packageVersion,
                        'rules' => $rules,
                    ])),
                    'imported_by_user_id' => $userId,
                    'imported_at' => now(),
                    'metadata' => $metadata,
                ]
            );

            $imported = 0;
            $skipped = 0;

            foreach ($rules as $row) {
                $normalized = $this->normalizeRuleRow(is_array($row) ? $row : []);
                if (! is_array($normalized)) {
                    $skipped++;

                    continue;
                }

                $state = BrazilState::query()->where('code', $normalized['uf'])->first();
                $scenario = GnreScenario::query()->where('slug', $normalized['scenario_slug'])->first();

                if (! $state || ! $scenario) {
                    $skipped++;

                    continue;
                }

                $revenue = filled($normalized['revenue_code'])
                    ? GnreRevenue::query()->where('code', $normalized['revenue_code'])->first()
                    : null;

                GnreRule::query()->updateOrCreate(
                    [
                        'company_id' => $companyId,
                        'state_id' => $state->id,
                        'scenario_id' => $scenario->id,
                        'revenue_id' => $revenue?->id,
                        'rule_code' => $normalized['rule_code'],
                        'version' => $normalized['version'],
                        'valid_from' => $normalized['valid_from'],
                    ],
                    [
                        'rule_package_id' => $package->id,
                        'source_doc_type' => $normalized['source_doc_type'],
                        'priority' => $normalized['priority'],
                        'valid_to' => $normalized['valid_to'],
                        'is_active' => $normalized['is_active'],
                        'required_fields' => $normalized['required_fields'],
                        'extra_fields_schema' => $normalized['extra_fields_schema'],
                        'validation_rules' => $normalized['validation_rules'],
                        'dependencies' => $normalized['dependencies'],
                        'prefill_map' => $normalized['prefill_map'],
                        'allowed_tipo_valor' => $normalized['allowed_tipo_valor'],
                        'flags' => $normalized['flags'],
                        'created_by_user_id' => $userId,
                    ]
                );

                $imported++;
            }

            return [
                'package_id' => $package->id,
                'imported_rules' => $imported,
                'skipped_rules' => $skipped,
            ];
        });
    }

    /**
     * @param  array<string, mixed>|array<int, mixed>  $payload
     * @return array{0: string, 1: string, 2: array<int, mixed>, 3: array<string, mixed>}
     */
    private function normalizePayload(array $payload): array
    {
        $rules = [];
        $metadata = [];

        if (Arr::isAssoc($payload) && is_array(Arr::get($payload, 'rules'))) {
            $rules = array_values(Arr::get($payload, 'rules', []));
            $metadata = Arr::except($payload, ['rules']);
            $name = trim((string) Arr::get($payload, 'name'));
            $version = trim((string) Arr::get($payload, 'version'));
        } elseif (! Arr::isAssoc($payload)) {
            $rules = $payload;
            $metadata = ['source_format' => 'rules_list'];
            $name = '';
            $version = '';
        } elseif ($this->looksLikeRule($payload)) {
            $rules = [$payload];
            $metadata = ['source_format' => 'single_rule'];
            $name = '';
            $version = '';
        } else {
            throw new InvalidArgumentException('Formato de pacote invalido. Use pacote completo, lista de regras ou regra unica.');
        }

        $name = $name !== '' ? $name : 'pacote-importado-'.now()->format('YmdHis');
        $version = $version !== '' ? $version : now()->format('Y.m.d');

        return [$name, $version, $rules, $metadata];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>|null
     */
    private function normalizeRuleRow(array $row): ?array
    {
        $uf = strtoupper(trim((string) (Arr::get($row, 'uf') ?? Arr::get($row, 'state_code'))));
        $scenarioSlug = trim((string) (Arr::get($row, 'scenario_slug') ?? Arr::get($row, 'scenario')));

        if ($uf === '' || $scenarioSlug === '') {
            return null;
        }

        $revenueCode = trim((string) (Arr::get($row, 'revenue_code') ?? Arr::get($row, 'receita') ?? ''));
        if ($revenueCode === '') {
            $revenueCode = null;
        }

        $ruleCode = trim((string) Arr::get($row, 'rule_code'));
        if ($ruleCode === '') {
            $ruleCode = strtoupper($scenarioSlug).'_'.$uf.($revenueCode ? '_'.$revenueCode : '');
        }

        $sourceDocType = strtoupper(trim((string) (Arr::get($row, 'source_doc_type') ?? Arr::get($row, 'document_type') ?? 'NFE')));
        $sourceDocType = match ($sourceDocType) {
            'NFE' => 'NFe',
            'CTE' => 'CTe',
            default => 'Outros',
        };

        $requiredFields = Arr::get($row, 'required_fields', []);
        if (is_string($requiredFields)) {
            $requiredFields = collect(explode(',', $requiredFields))
                ->map(static fn (string $item): string => trim($item))
                ->filter(static fn (string $item): bool => $item !== '')
                ->values()
                ->all();
        }
        if (! is_array($requiredFields)) {
            $requiredFields = [];
        }

        $validationRules = Arr::get($row, 'validation_rules', []);
        if (is_string($validationRules)) {
            $decodedValidation = json_decode($validationRules, true);
            $validationRules = is_array($decodedValidation) ? $decodedValidation : [];
        }
        if (is_array($validationRules) && ! array_key_exists('fields', $validationRules)) {
            $validationRules = ['fields' => $validationRules];
        }

        $extraFieldsSchema = Arr::get($row, 'extra_fields_schema', []);
        if (! is_array($extraFieldsSchema)) {
            $extraFieldsSchema = [];
        }

        $dependencies = Arr::get($row, 'dependencies', []);
        if (! is_array($dependencies)) {
            $dependencies = [];
        }

        $prefillMap = Arr::get($row, 'prefill_map', []);
        if (! is_array($prefillMap)) {
            $prefillMap = [];
        }

        $allowedTipoValor = Arr::get($row, 'allowed_tipo_valor', ['11']);
        if (is_string($allowedTipoValor)) {
            $allowedTipoValor = collect(explode(',', $allowedTipoValor))
                ->map(static fn (string $item): string => trim($item))
                ->filter(static fn (string $item): bool => $item !== '')
                ->values()
                ->all();
        }
        if (! is_array($allowedTipoValor) || count($allowedTipoValor) === 0) {
            $allowedTipoValor = ['11'];
        }

        $flags = Arr::get($row, 'flags', []);
        if (! is_array($flags)) {
            $flags = [];
        }

        $priority = (int) Arr::get($row, 'priority', 50);
        if ($priority < 1) {
            $priority = 1;
        }
        if ($priority > 255) {
            $priority = 255;
        }

        return [
            'uf' => $uf,
            'scenario_slug' => $scenarioSlug,
            'revenue_code' => $revenueCode,
            'rule_code' => $ruleCode,
            'version' => (string) Arr::get($row, 'version', '1.0.0'),
            'valid_from' => (string) Arr::get($row, 'valid_from', now()->toDateString()),
            'valid_to' => Arr::get($row, 'valid_to'),
            'source_doc_type' => $sourceDocType,
            'priority' => $priority,
            'is_active' => (bool) Arr::get($row, 'is_active', true),
            'required_fields' => array_values($requiredFields),
            'extra_fields_schema' => $extraFieldsSchema,
            'validation_rules' => $validationRules,
            'dependencies' => $dependencies,
            'prefill_map' => $prefillMap,
            'allowed_tipo_valor' => array_values($allowedTipoValor),
            'flags' => $flags,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function looksLikeRule(array $payload): bool
    {
        return filled(Arr::get($payload, 'uf') ?? Arr::get($payload, 'state_code'))
            && filled(Arr::get($payload, 'scenario_slug') ?? Arr::get($payload, 'scenario'));
    }
}
