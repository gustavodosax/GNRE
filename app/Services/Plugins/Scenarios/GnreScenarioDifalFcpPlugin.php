<?php

namespace App\Services\Plugins\Scenarios;

use App\Services\Plugins\Contracts\ScenarioPluginInterface;

class GnreScenarioDifalFcpPlugin implements ScenarioPluginInterface
{
    public function scenarioSlug(): string
    {
        return 'difal_fcp';
    }

    public function suggest(array $documentData): array
    {
        return [
            'state_code' => $documentData['uf_destino'] ?? null,
            'revenue_code' => '100102',
            'extras' => [
                'chaveNFe' => $documentData['document_key'] ?? null,
                'periodo' => isset($documentData['issued_at']) ? date('Y-m', strtotime((string) $documentData['issued_at'])) : null,
            ],
        ];
    }
}
