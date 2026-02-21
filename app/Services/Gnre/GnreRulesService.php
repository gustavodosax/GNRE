<?php

namespace App\Services\Gnre;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class GnreRulesService
{
    /**
     * @var array<string, mixed>|null
     */
    private ?array $package = null;

    /**
     * @return array<string, mixed>
     */
    public function getPackage(): array
    {
        if ($this->package !== null) {
            return $this->package;
        }

        $package = $this->loadPackage();
        $name = trim((string) Arr::get($package, 'name'));
        $version = trim((string) Arr::get($package, 'version'));
        $rules = Arr::get($package, 'rules', []);

        if ($name === '' || $version === '' || ! is_array($rules)) {
            throw new InvalidArgumentException('Arquivo local de regras invalido. Campos obrigatorios: name, version, rules.');
        }

        $this->package = [
            'name' => $name,
            'version' => $version,
            'rules' => array_values($rules),
        ];

        return $this->package;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findRule(string $uf, string|int $receita, string $scenario): ?array
    {
        $uf = strtoupper(trim($uf));
        $receita = (string) $receita;
        $scenario = strtolower(trim($scenario));

        $rules = Arr::get($this->getPackage(), 'rules', []);

        foreach ($rules as $rule) {
            if (! is_array($rule)) {
                continue;
            }

            $ruleUf = strtoupper(trim((string) Arr::get($rule, 'uf')));
            $ruleReceita = (string) Arr::get($rule, 'receita');
            $ruleScenario = strtolower(trim((string) Arr::get($rule, 'scenario')));

            if ($ruleUf === $uf && $ruleReceita === $receita && $ruleScenario === $scenario) {
                return $rule;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $payload
     * @return array{valid: bool, errors: array<int, array<string, string>>}
     */
    public function validate(array $rule, array $payload): array
    {
        $errors = [];

        $required = Arr::get($rule, 'required_fields', []);
        if (! is_array($required)) {
            $required = [];
        }

        foreach ($required as $field) {
            $fieldName = (string) $field;
            $value = Arr::get($payload, $fieldName);
            if ($value === null || (is_string($value) && trim($value) === '')) {
                $errors[] = [
                    'field' => $fieldName,
                    'rule' => 'required',
                    'message' => "Campo obrigatorio ausente: {$fieldName}",
                ];
            }
        }

        $validations = Arr::get($rule, 'validation', []);
        if (is_array($validations)) {
            foreach ($validations as $field => $definition) {
                if (! is_array($definition)) {
                    continue;
                }

                $value = Arr::get($payload, (string) $field);
                $errors = [...$errors, ...$this->validateField((string) $field, $value, $definition)];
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

        if ($value === null || (is_string($value) && trim($value) === '')) {
            return $errors;
        }

        $type = Arr::get($rules, 'type');
        if ($type === 'numeric' && ! is_numeric($value)) {
            $errors[] = [
                'field' => $field,
                'rule' => 'type',
                'message' => "Campo {$field} deve ser numerico.",
            ];

            return $errors;
        }

        if ($type === 'string' && ! is_string($value)) {
            $errors[] = [
                'field' => $field,
                'rule' => 'type',
                'message' => "Campo {$field} deve ser texto.",
            ];

            return $errors;
        }

        if ($type === 'date') {
            $date = date_create((string) $value);
            if (! $date) {
                $errors[] = [
                    'field' => $field,
                    'rule' => 'type',
                    'message' => "Campo {$field} deve ser data valida.",
                ];

                return $errors;
            }
        }

        $len = Arr::get($rules, 'len');
        if ($len !== null && mb_strlen((string) $value) !== (int) $len) {
            $errors[] = [
                'field' => $field,
                'rule' => 'len',
                'message' => "Campo {$field} deve ter {$len} caracteres.",
            ];
        }

        $regex = (string) (Arr::get($rules, 'regex') ?? '');
        if ($regex !== '') {
            $pattern = $this->normalizeRegex($regex);
            if (@preg_match($pattern, (string) $value) !== 1) {
                $errors[] = [
                    'field' => $field,
                    'rule' => 'regex',
                    'message' => "Campo {$field} fora do formato esperado.",
                ];
            }
        }

        $min = Arr::get($rules, 'min');
        if ($min !== null && is_numeric($value) && (float) $value < (float) $min) {
            $errors[] = [
                'field' => $field,
                'rule' => 'min',
                'message' => "Campo {$field} deve ser maior ou igual a {$min}.",
            ];
        }

        $max = Arr::get($rules, 'max');
        if ($max !== null && is_numeric($value) && (float) $value > (float) $max) {
            $errors[] = [
                'field' => $field,
                'rule' => 'max',
                'message' => "Campo {$field} deve ser menor ou igual a {$max}.",
            ];
        }

        return $errors;
    }

    private function normalizeRegex(string $regex): string
    {
        $trimmed = trim($regex);
        if ($trimmed === '') {
            return '//';
        }

        if (str_starts_with($trimmed, '/') && str_ends_with($trimmed, '/')) {
            return $trimmed;
        }

        return '/'.str_replace('/', '\\/', $trimmed).'/';
    }

    /**
     * @return array<string, mixed>
     */
    private function loadPackage(): array
    {
        $candidates = [];

        $configPath = (string) config('gnre_local.rules_path');
        if ($configPath !== '') {
            $candidates[] = $configPath;
        }

        $candidates[] = storage_path('app/gnre/rules.json');
        $candidates[] = resource_path('gnre/rules/local-rules.json');

        foreach (array_unique($candidates) as $path) {
            if ($path === '') {
                continue;
            }

            if (str_starts_with($path, 'private:')) {
                $relative = substr($path, strlen('private:'));
                if (Storage::disk('private')->exists($relative)) {
                    $content = Storage::disk('private')->get($relative);
                    return $this->decodePackage($content);
                }

                continue;
            }

            if (! file_exists($path)) {
                continue;
            }

            $content = file_get_contents($path);
            if (is_string($content)) {
                return $this->decodePackage($content);
            }
        }

        throw new InvalidArgumentException('Nenhum arquivo de regras local encontrado.');
    }

    /**
     * @return array<string, mixed>
     */
    private function decodePackage(string $content): array
    {
        $decoded = json_decode($content, true);
        if (! is_array($decoded)) {
            throw new InvalidArgumentException('JSON de regras local invalido.');
        }

        return $decoded;
    }
}
