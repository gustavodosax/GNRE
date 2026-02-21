<?php

namespace App\Services\Plugins\Scenarios;

use App\Services\Plugins\Contracts\ScenarioPluginInterface;

class GnreScenarioTransportPlugin implements ScenarioPluginInterface
{
    public function scenarioSlug(): string
    {
        return 'transporte';
    }

    public function suggest(array $documentData): array
    {
        return [
            'state_code' => $documentData['uf_destino'] ?? $documentData['tomador_uf'] ?? null,
            'revenue_code' => '100099',
            'extras' => [
                'chaveDocumento' => $documentData['document_key'] ?? null,
            ],
        ];
    }
}
