<?php

namespace Tests\Unit\Gnre;

use App\DTOs\Gnre\GnreBatchDTO;
use App\DTOs\Gnre\GnreGuideDTO;
use App\Services\Gnre\GnreXmlBuilderService;
use Tests\TestCase;

class GnreXmlBuilderServiceTest extends TestCase
{
    public function test_builds_batch_xml_with_documento_origem_tipo_23_and_escape(): void
    {
        $service = app(GnreXmlBuilderService::class);

        $guide = new GnreGuideDTO(
            ufFavorecida: 'BA',
            receita: '100102',
            scenario: 'cte',
            documentOriginType: 23,
            documentOriginKey: '35260212345678000199570010000012341000012345',
            tipoGnre: '0',
            emitente: [
                'cnpj_cpf' => '12345678000199',
                'ie' => '12345678',
                'razao_social' => 'DIAS & DIAS LTDA',
                'endereco' => 'Rua Exemplo, 123',
                'municipio' => '11606',
                'uf' => 'BA',
                'cep' => '40000000',
                'telefone' => '71999999999',
            ],
            destinatario: null,
            dataVencimento: '2026-02-28',
            value: '150.00',
            tipoValor: '11',
            referencia: ['periodo' => '0', 'mes' => '02', 'ano' => '2026'],
        );

        $xml = $service->buildAndValidateBatchXml(new GnreBatchDTO([$guide]));

        $this->assertStringContainsString('<TLote_GNRE', $xml);
        $this->assertStringContainsString('<documentoOrigem tipo="23">35260212345678000199570010000012341000012345</documentoOrigem>', $xml);
        $this->assertStringContainsString('DIAS &amp; DIAS LTDA', $xml);
        $this->assertStringNotContainsString('&amp;amp;', $xml);
    }
}
