<?php

namespace App\DTOs\Gnre;

class CTeDataDTO
{
    /**
     * @param  array<string, mixed>  $emitente
     * @param  array<string, mixed>  $destinatario
     * @param  array<string, mixed>  $tomador
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        public readonly string $documentKey,
        public readonly string $documentModel,
        public readonly ?string $documentNumber,
        public readonly ?string $series,
        public readonly ?string $issuedAt,
        public readonly ?string $ufEmitente,
        public readonly ?string $ufDestino,
        public readonly array $emitente,
        public readonly array $destinatario,
        public readonly array $tomador,
        public readonly array $values,
        public readonly bool $isCanceled,
        public readonly ?string $cancellationReason,
        public readonly ?string $sourceFile,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'document_key' => $this->documentKey,
            'document_model' => $this->documentModel,
            'document_number' => $this->documentNumber,
            'series' => $this->series,
            'issued_at' => $this->issuedAt,
            'uf_emitente' => $this->ufEmitente,
            'uf_destino' => $this->ufDestino,
            'emitente' => $this->emitente,
            'destinatario' => $this->destinatario,
            'tomador' => $this->tomador,
            'values' => $this->values,
            'is_canceled' => $this->isCanceled,
            'cancellation_reason' => $this->cancellationReason,
            'source_file' => $this->sourceFile,
        ];
    }
}
