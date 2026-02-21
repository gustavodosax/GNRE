<?php

namespace App\Services\Plugins\Documents;

use App\Services\Parsers\NFeParser;
use App\Services\Plugins\Contracts\DocumentPluginInterface;

class PluginNFeParser implements DocumentPluginInterface
{
    public function __construct(private readonly NFeParser $parser) {}

    public function type(): string
    {
        return 'NFe';
    }

    public function extract(string $xml): array
    {
        return $this->parser->parse($xml);
    }

    public function suggestGnres(array $documentData): array
    {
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
