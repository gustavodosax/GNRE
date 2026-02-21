<?php

namespace App\DTOs\Gnre;

class GnreGuideDTO
{
    /**
     * @param  array<string, mixed>  $emitente
     * @param  array<string, mixed>|null  $destinatario
     * @param  array<string, mixed>|null  $referencia
     * @param  array<int, array{codigo: int, valor: string}>  $camposExtras
     */
    public function __construct(
        public readonly string $ufFavorecida,
        public readonly string $receita,
        public readonly string $scenario,
        public readonly int $documentOriginType,
        public readonly string $documentOriginKey,
        public readonly string $tipoGnre,
        public readonly array $emitente,
        public readonly ?array $destinatario,
        public readonly string $dataVencimento,
        public readonly string $value,
        public readonly string $tipoValor = '11',
        public readonly ?string $detalhamentoReceita = null,
        public readonly ?array $referencia = null,
        public readonly array $camposExtras = [],
        public readonly ?string $valorGnre = null,
        public readonly ?string $dataPagamento = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'uf_favorecida' => $this->ufFavorecida,
            'receita' => $this->receita,
            'scenario' => $this->scenario,
            'document_origin_type' => $this->documentOriginType,
            'document_origin_key' => $this->documentOriginKey,
            'tipo_gnre' => $this->tipoGnre,
            'emitente' => $this->emitente,
            'destinatario' => $this->destinatario,
            'data_vencimento' => $this->dataVencimento,
            'value' => $this->value,
            'tipo_valor' => $this->tipoValor,
            'detalhamento_receita' => $this->detalhamentoReceita,
            'referencia' => $this->referencia,
            'campos_extras' => $this->camposExtras,
            'valor_gnre' => $this->valorGnre,
            'data_pagamento' => $this->dataPagamento,
        ];
    }
}
