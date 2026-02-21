<?php

namespace App\Services\Gnre;

use App\DTOs\Gnre\CTeDataDTO;
use DOMDocument;
use DOMXPath;
use InvalidArgumentException;

class CTeParserService
{
    public function parseFile(string $path): CTeDataDTO
    {
        if (! file_exists($path)) {
            throw new InvalidArgumentException("Arquivo CT-e nao encontrado: {$path}");
        }

        $xml = file_get_contents($path);
        if (! is_string($xml) || trim($xml) === '') {
            throw new InvalidArgumentException("Arquivo CT-e vazio ou invalido: {$path}");
        }

        return $this->parseXml($xml, basename($path));
    }

    public function parseXml(string $xml, ?string $sourceFile = null): CTeDataDTO
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();

        try {
            if (! $dom->loadXML($xml, LIBXML_NONET)) {
                throw new InvalidArgumentException('XML do CT-e invalido.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $xpath = new DOMXPath($dom);

        $infCteId = $this->attr($xpath, "//*[local-name()='infCte']", 'Id') ?? '';
        $documentKey = preg_replace('/\D+/', '', str_replace('CTe', '', $infCteId)) ?? '';

        if (strlen($documentKey) !== 44) {
            $fallback = preg_replace('/\D+/', '', (string) $this->value($xpath, "//*[local-name()='chCTe']")) ?? '';
            $documentKey = strlen($fallback) === 44 ? $fallback : $documentKey;
        }

        $modelCode = (string) ($this->value($xpath, "//*[local-name()='ide']/*[local-name()='mod']") ?? '57');
        $documentModel = $modelCode === '67' ? 'CTeOS' : 'CTe';

        $emitente = [
            'cnpj_cpf' => $this->value($xpath, "//*[local-name()='emit']/*[local-name()='CNPJ']")
                ?? $this->value($xpath, "//*[local-name()='emit']/*[local-name()='CPF']"),
            'ie' => $this->value($xpath, "//*[local-name()='emit']/*[local-name()='IE']"),
            'razao_social' => $this->value($xpath, "//*[local-name()='emit']/*[local-name()='xNome']"),
            'logradouro' => $this->value($xpath, "//*[local-name()='emit']//*[local-name()='xLgr']"),
            'numero' => $this->value($xpath, "//*[local-name()='emit']//*[local-name()='nro']"),
            'bairro' => $this->value($xpath, "//*[local-name()='emit']//*[local-name()='xBairro']"),
            'municipio_codigo' => $this->value($xpath, "//*[local-name()='emit']//*[local-name()='cMun']"),
            'municipio_nome' => $this->value($xpath, "//*[local-name()='emit']//*[local-name()='xMun']"),
            'uf' => $this->value($xpath, "//*[local-name()='emit']//*[local-name()='UF']"),
            'cep' => $this->value($xpath, "//*[local-name()='emit']//*[local-name()='CEP']"),
            'fone' => $this->value($xpath, "//*[local-name()='emit']//*[local-name()='fone']"),
        ];

        $destinatario = [
            'cnpj_cpf' => $this->value($xpath, "//*[local-name()='dest']/*[local-name()='CNPJ']")
                ?? $this->value($xpath, "//*[local-name()='dest']/*[local-name()='CPF']"),
            'ie' => $this->value($xpath, "//*[local-name()='dest']/*[local-name()='IE']"),
            'razao_social' => $this->value($xpath, "//*[local-name()='dest']/*[local-name()='xNome']"),
            'municipio_codigo' => $this->value($xpath, "//*[local-name()='dest']//*[local-name()='cMun']"),
            'municipio_nome' => $this->value($xpath, "//*[local-name()='dest']//*[local-name()='xMun']"),
            'uf' => $this->value($xpath, "//*[local-name()='dest']//*[local-name()='UF']"),
        ];

        $tomador = $this->resolveTomador($xpath, $destinatario);

        $cStat = $this->value($xpath, "//*[local-name()='protCTe']//*[local-name()='cStat']")
            ?? $this->value($xpath, "//*[local-name()='retEventoCTe']//*[local-name()='cStat']");

        $isCanceled = in_array((string) $cStat, ['101', '135', '155', '151'], true);
        $cancellationReason = $isCanceled
            ? ($this->value($xpath, "//*[local-name()='xMotivo']") ?? 'CT-e cancelado')
            : null;

        return new CTeDataDTO(
            documentKey: $documentKey,
            documentModel: $documentModel,
            documentNumber: $this->value($xpath, "//*[local-name()='ide']/*[local-name()='nCT']"),
            series: $this->value($xpath, "//*[local-name()='ide']/*[local-name()='serie']"),
            issuedAt: $this->value($xpath, "//*[local-name()='ide']/*[local-name()='dhEmi']")
                ?? $this->value($xpath, "//*[local-name()='ide']/*[local-name()='dEmi']"),
            ufEmitente: $emitente['uf'],
            ufDestino: $this->value($xpath, "//*[local-name()='ide']/*[local-name()='UFFim']")
                ?? $destinatario['uf'],
            emitente: $this->cleanArray($emitente),
            destinatario: $this->cleanArray($destinatario),
            tomador: $this->cleanArray($tomador),
            values: $this->cleanArray([
                'v_tprest' => $this->value($xpath, "//*[local-name()='vPrest']/*[local-name()='vTPrest']"),
                'v_rec' => $this->value($xpath, "//*[local-name()='vPrest']/*[local-name()='vRec']"),
                'v_icms' => $this->value($xpath, "//*[local-name()='imp']//*[local-name()='vICMS']"),
                'v_bc' => $this->value($xpath, "//*[local-name()='imp']//*[local-name()='vBC']"),
            ]),
            isCanceled: $isCanceled,
            cancellationReason: $cancellationReason,
            sourceFile: $sourceFile,
        );
    }

    /**
     * @param  array<string, mixed>  $destinatario
     * @return array<string, mixed>
     */
    private function resolveTomador(DOMXPath $xpath, array $destinatario): array
    {
        $toma4 = [
            'cnpj_cpf' => $this->value($xpath, "//*[local-name()='toma4']/*[local-name()='CNPJ']")
                ?? $this->value($xpath, "//*[local-name()='toma4']/*[local-name()='CPF']"),
            'ie' => $this->value($xpath, "//*[local-name()='toma4']/*[local-name()='IE']"),
            'razao_social' => $this->value($xpath, "//*[local-name()='toma4']/*[local-name()='xNome']"),
            'municipio_codigo' => $this->value($xpath, "//*[local-name()='toma4']//*[local-name()='cMun']"),
            'municipio_nome' => $this->value($xpath, "//*[local-name()='toma4']//*[local-name()='xMun']"),
            'uf' => $this->value($xpath, "//*[local-name()='toma4']//*[local-name()='UF']"),
        ];

        if (filled($toma4['cnpj_cpf'] ?? null)) {
            return $toma4;
        }

        $remetente = [
            'cnpj_cpf' => $this->value($xpath, "//*[local-name()='rem']/*[local-name()='CNPJ']")
                ?? $this->value($xpath, "//*[local-name()='rem']/*[local-name()='CPF']"),
            'ie' => $this->value($xpath, "//*[local-name()='rem']/*[local-name()='IE']"),
            'razao_social' => $this->value($xpath, "//*[local-name()='rem']/*[local-name()='xNome']"),
            'municipio_codigo' => $this->value($xpath, "//*[local-name()='rem']//*[local-name()='cMun']"),
            'municipio_nome' => $this->value($xpath, "//*[local-name()='rem']//*[local-name()='xMun']"),
            'uf' => $this->value($xpath, "//*[local-name()='rem']//*[local-name()='UF']"),
        ];

        $code = $this->value($xpath, "//*[local-name()='toma3']/*[local-name()='toma']");

        return match ($code) {
            '0' => $remetente,
            '1', '2', '3' => $destinatario,
            default => $destinatario,
        };
    }

    private function value(DOMXPath $xpath, string $query): ?string
    {
        $nodes = $xpath->query($query);
        if ($nodes === false || $nodes->length === 0) {
            return null;
        }

        $value = trim((string) $nodes->item(0)?->textContent);

        return $value === '' ? null : $value;
    }

    private function attr(DOMXPath $xpath, string $query, string $attribute): ?string
    {
        $nodes = $xpath->query($query);
        if ($nodes === false || $nodes->length === 0) {
            return null;
        }

        $node = $nodes->item(0);
        if (! $node || ! $node->attributes?->getNamedItem($attribute)) {
            return null;
        }

        $value = trim((string) $node->attributes->getNamedItem($attribute)?->nodeValue);

        return $value === '' ? null : $value;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function cleanArray(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $value = trim($value);
                $data[$key] = $value;
            }

            if ($value === '' || $value === null) {
                unset($data[$key]);
            }
        }

        return $data;
    }
}
