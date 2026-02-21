<?php

namespace App\Services\Parsers;

use App\Services\Parsers\Contracts\DocumentParserInterface;
use App\Services\Parsers\Support\XmlNodeHelper;
use Illuminate\Support\Arr;

class NFeParser implements DocumentParserInterface
{
    public function __construct(private readonly XmlNodeHelper $helper) {}

    public function supports(string $xml): bool
    {
        return str_contains($xml, '<NFe') || str_contains($xml, '<nfeProc');
    }

    public function parse(string $xml): array
    {
        $xpath = $this->helper->makeXPath($xml);

        $id = $this->helper->attr($xpath, "//*[local-name()='infNFe']", 'Id');
        $documentKey = ltrim((string) $id, 'NFe');

        $issuedAt = $this->helper->value($xpath, "//*[local-name()='ide']/*[local-name()='dhEmi']")
            ?? $this->helper->value($xpath, "//*[local-name()='ide']/*[local-name()='dEmi']");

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

        $data = [
            'doc_type' => 'NFe',
            'document_key' => $documentKey !== '' ? $documentKey : null,
            'document_number' => $this->helper->value($xpath, "//*[local-name()='ide']/*[local-name()='nNF']"),
            'series' => $this->helper->value($xpath, "//*[local-name()='ide']/*[local-name()='serie']"),
            'issued_at' => $issuedAt,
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
            'tomador_cnpj_cpf' => null,
            'tomador_razao' => null,
            'tomador_uf' => null,
            'uf_origem' => Arr::get($emitente, 'uf'),
            'uf_destino' => Arr::get($destinatario, 'uf'),
            'valor_total' => $this->helper->value($xpath, "//*[local-name()='ICMSTot']/*[local-name()='vNF']"),
            'valor_icms' => $this->helper->value($xpath, "//*[local-name()='ICMSTot']/*[local-name()='vICMS']"),
            'valor_icms_st' => $this->helper->value($xpath, "//*[local-name()='ICMSTot']/*[local-name()='vST']"),
            'valor_fcp' => $this->helper->value($xpath, "//*[local-name()='ICMSTot']/*[local-name()='vFCP']")
                ?? $this->helper->value($xpath, "//*[local-name()='ICMSTot']/*[local-name()='vFCPUFDest']"),
            'parsed_payload' => [
                'emitente' => $emitente,
                'destinatario' => $destinatario,
            ],
        ];

        return array_map(
            static fn (mixed $value): mixed => is_string($value) ? trim($value) : $value,
            $data
        );
    }
}
