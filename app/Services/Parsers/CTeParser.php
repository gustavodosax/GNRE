<?php

namespace App\Services\Parsers;

use App\Services\Parsers\Contracts\DocumentParserInterface;
use App\Services\Parsers\Support\XmlNodeHelper;
use Illuminate\Support\Arr;

class CTeParser implements DocumentParserInterface
{
    public function __construct(private readonly XmlNodeHelper $helper) {}

    public function supports(string $xml): bool
    {
        return str_contains($xml, '<CTe')
            || str_contains($xml, '<cteProc')
            || str_contains($xml, '<CTeOS')
            || str_contains($xml, '<cteOSProc');
    }

    public function parse(string $xml): array
    {
        $xpath = $this->helper->makeXPath($xml);

        $id = $this->helper->attr($xpath, "//*[local-name()='infCte']", 'Id');
        $documentKey = ltrim((string) $id, 'CTe');

        $emitente = [
            'cnpj_cpf' => $this->helper->value($xpath, "//*[local-name()='emit']/*[local-name()='CNPJ']")
                ?? $this->helper->value($xpath, "//*[local-name()='emit']/*[local-name()='CPF']"),
            'razao' => $this->helper->value($xpath, "//*[local-name()='emit']/*[local-name()='xNome']"),
            'ie' => $this->helper->value($xpath, "//*[local-name()='emit']/*[local-name()='IE']"),
            'uf' => $this->helper->value($xpath, "//*[local-name()='emit']/*[local-name()='enderEmit']/*[local-name()='UF']"),
            'municipio_ibge' => $this->helper->value($xpath, "//*[local-name()='emit']/*[local-name()='enderEmit']/*[local-name()='cMun']"),
        ];

        $destinatario = [
            'cnpj_cpf' => $this->helper->value($xpath, "//*[local-name()='dest']/*[local-name()='CNPJ']")
                ?? $this->helper->value($xpath, "//*[local-name()='dest']/*[local-name()='CPF']"),
            'razao' => $this->helper->value($xpath, "//*[local-name()='dest']/*[local-name()='xNome']"),
            'ie' => $this->helper->value($xpath, "//*[local-name()='dest']/*[local-name()='IE']"),
            'uf' => $this->helper->value($xpath, "//*[local-name()='dest']/*[local-name()='enderDest']/*[local-name()='UF']"),
            'municipio_ibge' => $this->helper->value($xpath, "//*[local-name()='dest']/*[local-name()='enderDest']/*[local-name()='cMun']"),
        ];

        $tomador = $this->resolveTomador($xpath, $destinatario, [
            'cnpj_cpf' => $this->helper->value($xpath, "//*[local-name()='rem']/*[local-name()='CNPJ']")
                ?? $this->helper->value($xpath, "//*[local-name()='rem']/*[local-name()='CPF']"),
            'razao' => $this->helper->value($xpath, "//*[local-name()='rem']/*[local-name()='xNome']"),
            'uf' => $this->helper->value($xpath, "//*[local-name()='rem']/*[local-name()='enderReme']/*[local-name()='UF']"),
        ]);

        $data = [
            'doc_type' => 'CTe',
            'document_key' => $documentKey !== '' ? $documentKey : null,
            'document_number' => $this->helper->value($xpath, "//*[local-name()='ide']/*[local-name()='nCT']"),
            'series' => $this->helper->value($xpath, "//*[local-name()='ide']/*[local-name()='serie']"),
            'issued_at' => $this->helper->value($xpath, "//*[local-name()='ide']/*[local-name()='dhEmi']"),
            'emitente_cnpj_cpf' => Arr::get($emitente, 'cnpj_cpf'),
            'emitente_razao' => Arr::get($emitente, 'razao'),
            'emitente_ie' => Arr::get($emitente, 'ie'),
            'emitente_uf' => Arr::get($emitente, 'uf'),
            'emitente_municipio_ibge' => Arr::get($emitente, 'municipio_ibge'),
            'destinatario_cnpj_cpf' => Arr::get($destinatario, 'cnpj_cpf'),
            'destinatario_razao' => Arr::get($destinatario, 'razao'),
            'destinatario_ie' => Arr::get($destinatario, 'ie'),
            'destinatario_uf' => Arr::get($destinatario, 'uf'),
            'destinatario_municipio_ibge' => Arr::get($destinatario, 'municipio_ibge'),
            'tomador_cnpj_cpf' => Arr::get($tomador, 'cnpj_cpf'),
            'tomador_razao' => Arr::get($tomador, 'razao'),
            'tomador_uf' => Arr::get($tomador, 'uf'),
            'uf_origem' => $this->helper->value($xpath, "//*[local-name()='ide']/*[local-name()='UFIni']"),
            'uf_destino' => $this->helper->value($xpath, "//*[local-name()='ide']/*[local-name()='UFFim']"),
            'valor_total' => $this->helper->value($xpath, "//*[local-name()='vPrest']/*[local-name()='vTPrest']"),
            'valor_icms' => $this->helper->value($xpath, "//*[local-name()='imp']//*[local-name()='vICMS']"),
            'valor_icms_st' => null,
            'valor_fcp' => null,
            'parsed_payload' => [
                'emitente' => $emitente,
                'destinatario' => $destinatario,
                'tomador' => $tomador,
                'is_cte_os' => $this->helper->value($xpath, "//*[local-name()='ide']/*[local-name()='mod']") === '67',
            ],
        ];

        return array_map(
            static fn (mixed $value): mixed => is_string($value) ? trim($value) : $value,
            $data
        );
    }

    /**
     * @param  array<string, mixed>  $destinatario
     * @param  array<string, mixed>  $remetente
     * @return array<string, mixed>
     */
    private function resolveTomador(\DOMXPath $xpath, array $destinatario, array $remetente): array
    {
        $toma4 = [
            'cnpj_cpf' => $this->helper->value($xpath, "//*[local-name()='toma4']/*[local-name()='CNPJ']")
                ?? $this->helper->value($xpath, "//*[local-name()='toma4']/*[local-name()='CPF']"),
            'razao' => $this->helper->value($xpath, "//*[local-name()='toma4']/*[local-name()='xNome']"),
            'uf' => $this->helper->value($xpath, "//*[local-name()='toma4']/*[local-name()='enderToma']/*[local-name()='UF']"),
        ];

        if (filled($toma4['cnpj_cpf'] ?? null)) {
            return $toma4;
        }

        $toma3Code = $this->helper->value($xpath, "//*[local-name()='toma3']/*[local-name()='toma']");

        return match ($toma3Code) {
            '0' => $remetente,
            '1', '2', '3' => $destinatario,
            default => $destinatario,
        };
    }
}
