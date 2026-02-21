<?php

namespace App\Services\RuleEngine;

use App\Models\GnreRule;
use Carbon\Carbon;
use Illuminate\Support\Arr;

class RuleEngineService
{
    /**
     * @param  array<string, mixed>  $criteria
     */
    public function resolveRule(array $criteria): ?GnreRule
    {
        $companyId = Arr::get($criteria, 'company_id');
        $uf = Arr::get($criteria, 'uf');
        $scenarioSlug = Arr::get($criteria, 'scenario_slug');
        $sourceDocType = Arr::get($criteria, 'source_doc_type', 'NFe');
        $revenueCode = Arr::get($criteria, 'revenue_code');
        $date = Carbon::parse((string) (Arr::get($criteria, 'date') ?? now()))->toDateString();

        $baseQuery = GnreRule::query()
            ->with(['state', 'scenario', 'revenue'])
            ->active()
            ->where('source_doc_type', $sourceDocType)
            ->whereHas('state', fn ($q) => $q->where('code', $uf))
            ->whereHas('scenario', fn ($q) => $q->where('slug', $scenarioSlug))
            ->whereDate('valid_from', '<=', $date)
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhereDate('valid_to', '>=', $date))
            ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $companyId))
            ->orderByRaw('company_id IS NULL')
            ->orderBy('priority')
            ->orderByDesc('valid_from');

        if (filled($revenueCode)) {
            $exact = (clone $baseQuery)
                ->whereHas('revenue', fn ($q) => $q->where('code', $revenueCode))
                ->first();

            if ($exact instanceof GnreRule) {
                return $exact;
            }
        }

        return $baseQuery->whereNull('revenue_id')->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function buildUiSchema(GnreRule $rule): array
    {
        return [
            'rule_id' => $rule->id,
            'rule_code' => $rule->rule_code,
            'version' => $rule->version,
            'required_fields' => $rule->required_fields ?? [],
            'extra_fields' => $rule->extra_fields_schema ?? [],
            'validation' => $rule->validation_rules ?? [],
            'dependencies' => $rule->dependencies ?? [],
            'prefill_map' => $rule->prefill_map ?? [],
            'allowed_tipo_valor' => $rule->allowed_tipo_valor ?? ['11'],
            'flags' => $rule->flags ?? [],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{valid: bool, errors: array<int, array<string, string>>}
     */
    public function validatePayload(GnreRule $rule, array $payload): array
    {
        $errors = [];

        foreach (($rule->required_fields ?? []) as $field) {
            $value = $this->getPayloadValue($payload, (string) $field);
            if (blank($value) && $value !== '0') {
                $errors[] = [
                    'field' => (string) $field,
                    'rule' => 'required',
                    'message' => "Campo obrigatorio ausente: {$field}",
                ];
            }
        }

        $fieldRules = Arr::get($rule->validation_rules ?? [], 'fields', []);
        foreach ($fieldRules as $field => $rules) {
            $value = $this->getPayloadValue($payload, (string) $field);
            $errors = [...$errors, ...$this->validateField((string) $field, $value, is_array($rules) ? $rules : [])];
        }

        foreach (($rule->dependencies ?? []) as $dependency) {
            $ifField = Arr::get($dependency, 'if.field');
            $ifValue = Arr::get($dependency, 'if.value');
            $thenRequired = Arr::get($dependency, 'then_required', []);

            if ($ifField === null) {
                continue;
            }

            if ($this->getPayloadValue($payload, (string) $ifField) !== $ifValue) {
                continue;
            }

            foreach ($thenRequired as $depField) {
                $depValue = $this->getPayloadValue($payload, (string) $depField);
                if (blank($depValue) && $depValue !== '0') {
                    $errors[] = [
                        'field' => (string) $depField,
                        'rule' => 'dependency_required',
                        'message' => "Campo {$depField} obrigatorio pela dependencia {$ifField}",
                    ];
                }
            }
        }

        return [
            'valid' => count($errors) === 0,
            'errors' => $errors,
        ];
    }

    /**
     * @param  array<string, mixed>  $rules
     * @return array<int, array<string, string>>
     */
    private function validateField(string $field, mixed $value, array $rules): array
    {
        $errors = [];

        if (($rules['required'] ?? false) && blank($value) && $value !== '0') {
            $errors[] = [
                'field' => $field,
                'rule' => 'required',
                'message' => "Campo obrigatorio: {$field}",
            ];

            return $errors;
        }

        if (blank($value) && $value !== '0') {
            return $errors;
        }

        if (($rules['type'] ?? null) === 'numeric' && ! is_numeric($value)) {
            $errors[] = ['field' => $field, 'rule' => 'type', 'message' => "Campo {$field} deve ser numerico"];
        }

        if (($rules['type'] ?? null) === 'date' && strtotime((string) $value) === false) {
            $errors[] = ['field' => $field, 'rule' => 'type', 'message' => "Campo {$field} deve ser data valida"];
        }

        if (($rules['type'] ?? null) === 'string' && ! is_string($value)) {
            $errors[] = ['field' => $field, 'rule' => 'type', 'message' => "Campo {$field} deve ser texto"];
        }

        if (isset($rules['regex']) && ! preg_match((string) $rules['regex'], (string) $value)) {
            $errors[] = ['field' => $field, 'rule' => 'regex', 'message' => "Campo {$field} em formato invalido"];
        }

        if (isset($rules['length']) && mb_strlen((string) $value) !== (int) $rules['length']) {
            $errors[] = ['field' => $field, 'rule' => 'length', 'message' => "Campo {$field} deve ter tamanho {$rules['length']}"];
        }

        if (isset($rules['min']) && is_numeric($value) && (float) $value < (float) $rules['min']) {
            $errors[] = ['field' => $field, 'rule' => 'min', 'message' => "Campo {$field} abaixo do minimo"];
        }

        if (isset($rules['max']) && is_numeric($value) && (float) $value > (float) $rules['max']) {
            $errors[] = ['field' => $field, 'rule' => 'max', 'message' => "Campo {$field} acima do maximo"];
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function getPayloadValue(array $payload, string $field): mixed
    {
        if (str_starts_with($field, 'extras.')) {
            return Arr::get($payload['extras'] ?? [], str_replace('extras.', '', $field));
        }

        return Arr::get($payload, $field);
    }
}
