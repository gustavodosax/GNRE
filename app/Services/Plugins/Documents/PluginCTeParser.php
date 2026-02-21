<?php

namespace App\Services\Plugins\Documents;

use App\Services\Parsers\CTeParser;
use App\Services\Plugins\Contracts\DocumentPluginInterface;

class PluginCTeParser implements DocumentPluginInterface
{
    public function __construct(private readonly CTeParser $parser) {}

    public function type(): string
    {
        return 'CTe';
    }

    public function extract(string $xml): array
    {
        return $this->parser->parse($xml);
    }

    public function suggestGnres(array $documentData): array
    {
        return [
            [
                'scenario_slug' => 'transporte',
                'state_code' => $documentData['uf_destino'] ?? null,
                'revenue_code' => '100099',
                'suggested_value' => $documentData['valor_icms'] ?? $documentData['valor_total'] ?? null,
            ],
        ];
    }
}
