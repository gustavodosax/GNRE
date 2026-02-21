<?php

namespace App\Services\Gnre;

use App\DTOs\Gnre\GnreBatchDTO;
use App\DTOs\Gnre\GnreGuideDTO;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class CteToGnreBatchService
{
    public function __construct(
        private readonly CTeParserService $cteParser,
        private readonly GnreRulesService $rulesService,
        private readonly GnreXmlBuilderService $xmlBuilder,
    ) {}

    /**
     * @param  array<int, string>  $xmlFiles
     * @param  array<string, mixed>  $params
     * @return array{xml: string|null, report: array<string, mixed>, audit_path: string|null}
     */
    public function generateFromFiles(array $xmlFiles, array $params): array
    {
        if (count($xmlFiles) === 0) {
            throw new InvalidArgumentException('Nenhum XML de CT-e informado.');
        }

        $uf = strtoupper(trim((string) ($params['uf_favorecida'] ?? '')));
        $receita = (string) ($params['receita'] ?? '');
        $scenario = strtolower(trim((string) ($params['scenario'] ?? 'cte')));

        if ($uf === '' || $receita === '') {
            throw new InvalidArgumentException('Parametros obrigatorios: uf_favorecida e receita.');
        }

        $rule = $this->rulesService->findRule($uf, $receita, $scenario);
        if (! $rule) {
            throw new InvalidArgumentException("Regra local nao encontrada para {$uf}/{$receita}/{$scenario}.");
        }

        $report = [
            'uf_favorecida' => $uf,
            'receita' => $receita,
            'scenario' => $scenario,
            'guides' => [],
            'errors' => [],
        ];

        $guides = [];

        foreach ($xmlFiles as $path) {
            try {
                $cte = $this->cteParser->parseFile($path);
                $payload = $this->mountPayload($cte->toArray(), $params, $rule);
                $validation = $this->rulesService->validate($rule, $payload);

                if (! $validation['valid']) {
                    $report['errors'][] = [
                        'file' => basename($path),
                        'document_key' => $cte->documentKey,
                        'errors' => $validation['errors'],
                    ];

                    continue;
                }

                $guide = $this->makeGuideDto($payload, $rule, $scenario);
                $guides[] = $guide;

                $report['guides'][] = [
                    'file' => basename($path),
                    'document_key' => $cte->documentKey,
                    'document_model' => $cte->documentModel,
                    'is_canceled' => $cte->isCanceled,
                    'warning' => $cte->isCanceled ? ($cte->cancellationReason ?? 'CT-e cancelado') : null,
                    'payload' => $payload,
                ];
            } catch (\Throwable $e) {
                $report['errors'][] = [
                    'file' => basename($path),
                    'document_key' => null,
                    'errors' => [[
                        'field' => 'xml',
                        'rule' => 'parse',
                        'message' => $e->getMessage(),
                    ]],
                ];
            }
        }

        $xml = null;
        if (count($guides) > 0) {
            $batch = new GnreBatchDTO(
                guides: array_slice($guides, 0, (int) config('gnre_local.max_guides_per_batch', 50)),
                environment: (int) ($params['environment'] ?? 1),
                batchReference: (string) ($params['batch_reference'] ?? ''),
            );

            $xml = $this->xmlBuilder->buildAndValidateBatchXml($batch);
        }

        $report['summary'] = [
            'files' => count($xmlFiles),
            'guides_generated' => count($guides),
            'errors' => count($report['errors']),
        ];

        $auditPath = $this->saveAudit($report, $xml);

        return [
            'xml' => $xml,
            'report' => $report,
            'audit_path' => $auditPath,
        ];
    }

    /**
     * @param  array<string, mixed>  $cte
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $rule
     * @return array<string, mixed>
     */
    private function mountPayload(array $cte, array $params, array $rule): array
    {
        $emitente = [
            'cnpj_cpf' => $params['emitente_cnpj_cpf'] ?? data_get($cte, 'emitente.cnpj_cpf'),
            'ie' => $params['emitente_ie'] ?? data_get($cte, 'emitente.ie'),
            'razao_social' => $params['emitente_razao_social'] ?? data_get($cte, 'emitente.razao_social'),
            'endereco' => $params['emitente_endereco']
                ?? $this->mergeEndereco((array) data_get($cte, 'emitente', [])),
            'municipio' => $params['emitente_municipio']
                ?? $this->normalizeMunicipio((string) (data_get($cte, 'emitente.municipio_codigo') ?? '')),
            'uf' => $params['emitente_uf'] ?? data_get($cte, 'emitente.uf'),
            'cep' => $params['emitente_cep'] ?? data_get($cte, 'emitente.cep'),
            'telefone' => $params['emitente_telefone'] ?? data_get($cte, 'emitente.fone'),
        ];

        $destinatarioSource = (array) (data_get($cte, 'destinatario', []) ?: data_get($cte, 'tomador', []));
        $destinatario = [
            'cnpj_cpf' => $params['destinatario_cnpj_cpf'] ?? data_get($destinatarioSource, 'cnpj_cpf'),
            'ie' => $params['destinatario_ie'] ?? data_get($destinatarioSource, 'ie'),
            'razao_social' => $params['destinatario_razao_social'] ?? data_get($destinatarioSource, 'razao_social'),
            'municipio' => $params['destinatario_municipio']
                ?? $this->normalizeMunicipio((string) (data_get($destinatarioSource, 'municipio_codigo') ?? '')),
        ];

        $value = (string) ($params['value']
            ?? data_get($cte, 'values.v_icms')
            ?? data_get($cte, 'values.v_tprest')
            ?? '0');

        $reference = [
            'periodo' => (string) ($params['periodo'] ?? '0'),
            'mes' => (string) ($params['mes'] ?? date('m')),
            'ano' => (string) ($params['ano'] ?? date('Y')),
            'parcela' => (string) ($params['parcela'] ?? ''),
        ];

        $payload = [
            'uf_favorecida' => strtoupper((string) ($params['uf_favorecida'] ?? '')),
            'receita' => (string) ($params['receita'] ?? ''),
            'document_origin_key' => (string) (data_get($cte, 'document_key') ?? ''),
            'document_origin_type' => (int) (Arr::get($rule, 'document_origin_type', 23)),
            'value' => number_format((float) $value, 2, '.', ''),
            'tipo_valor' => (string) ($params['tipo_valor'] ?? '11'),
            'tipo_gnre' => (string) ($params['tipo_gnre'] ?? '0'),
            'data_vencimento' => (string) ($params['data_vencimento'] ?? date('Y-m-d')),
            'data_pagamento' => (string) ($params['data_pagamento'] ?? ''),
            'detalhamento_receita' => (string) ($params['detalhamento_receita'] ?? ''),
            'emitente' => $emitente,
            'destinatario' => $destinatario,
            'referencia' => $reference,
            'campos_extras' => is_array($params['campos_extras'] ?? null) ? $params['campos_extras'] : [],
            'is_canceled' => (bool) ($cte['is_canceled'] ?? false),
        ];

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $rule
     */
    private function makeGuideDto(array $payload, array $rule, string $scenario): GnreGuideDTO
    {
        $destinatarioRequired = strtoupper((string) Arr::get($rule, 'require_destinatario', 'N')) === 'S';

        return new GnreGuideDTO(
            ufFavorecida: (string) $payload['uf_favorecida'],
            receita: (string) $payload['receita'],
            scenario: $scenario,
            documentOriginType: (int) $payload['document_origin_type'],
            documentOriginKey: (string) $payload['document_origin_key'],
            tipoGnre: (string) $payload['tipo_gnre'],
            emitente: (array) $payload['emitente'],
            destinatario: $destinatarioRequired ? (array) $payload['destinatario'] : null,
            dataVencimento: (string) $payload['data_vencimento'],
            value: (string) $payload['value'],
            tipoValor: (string) $payload['tipo_valor'],
            detalhamentoReceita: trim((string) $payload['detalhamento_receita']) !== ''
                ? (string) $payload['detalhamento_receita']
                : null,
            referencia: is_array($payload['referencia'] ?? null) ? (array) $payload['referencia'] : null,
            camposExtras: is_array($payload['campos_extras'] ?? null) ? (array) $payload['campos_extras'] : [],
            valorGnre: (string) $payload['value'],
            dataPagamento: trim((string) $payload['data_pagamento']) !== '' ? (string) $payload['data_pagamento'] : null,
        );
    }

    /**
     * @param  array<string, mixed>  $emitente
     */
    private function mergeEndereco(array $emitente): string
    {
        $parts = [
            (string) ($emitente['logradouro'] ?? ''),
            (string) ($emitente['numero'] ?? ''),
            (string) ($emitente['bairro'] ?? ''),
        ];

        return trim(implode(', ', array_filter(array_map('trim', $parts), static fn (string $part): bool => $part !== '')));
    }

    private function normalizeMunicipio(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if (strlen($digits) === 7) {
            return substr($digits, 2, 5);
        }

        return strlen($digits) === 5 ? $digits : $digits;
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function saveAudit(array $report, ?string $xml): ?string
    {
        $disk = (string) config('gnre_local.audit_disk', 'private');
        $reference = now()->format('Ymd_His').'_'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        $path = "gnre/audit/lote_{$reference}.json";

        $payload = [
            'generated_at' => now()->toIso8601String(),
            'report' => $report,
            'xml_preview' => $xml ? mb_substr($xml, 0, 5000) : null,
        ];

        Storage::disk($disk)->put($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $path;
    }
}
