<?php

namespace App\Services\Plugins\Scenarios;

use App\Services\Plugins\Contracts\ScenarioPluginInterface;

class GnreScenarioIcmsStPlugin implements ScenarioPluginInterface
{
    public function scenarioSlug(): string
    {
        return 'icms_st';
    }

    public function suggest(array $documentData): array
    {
        return [
            'state_code' => $documentData['uf_destino'] ?? null,
            'revenue_code' => '100099',
            'extras' => [
                'chaveDocumento' => $documentData['document_key'] ?? null,
                'inscricaoEstadual' => $documentData['destinatario_ie'] ?? null,
            ],
        ];
    }
}
