<?php

namespace Tests\Unit\Gnre;

use App\Models\BrazilState;
use App\Models\GnreDraft;
use App\Models\GnreRevenue;
use App\Models\GnreScenario;
use App\Services\Audit\AuditLogger;
use App\Services\Gnre\GnreXmlBuilder;
use Tests\TestCase;

class GnreXmlBuilderTest extends TestCase
{
    public function test_build_xml_uses_official_lote_layout(): void
    {
        $builder = new GnreXmlBuilder($this->createMock(AuditLogger::class));
        $draft = $this->makeDraft();

        $xml = $builder->buildXml($draft);

        $this->assertStringContainsString('<TLote_GNRE', $xml);
        $this->assertStringContainsString('<guias>', $xml);
        $this->assertStringContainsString('<TDadosGNRE versao="2.00">', $xml);
        $this->assertStringContainsString('<itensGNRE>', $xml);
        $this->assertStringContainsString('<documentoOrigem tipo="22">12345678901234567890123456789012345678901234</documentoOrigem>', $xml);
    }

    public function test_build_xml_does_not_double_escape_ampersand(): void
    {
        $builder = new GnreXmlBuilder($this->createMock(AuditLogger::class));
        $draft = $this->makeDraft([
            'emitente' => [
                'cnpj_cpf' => '12345678000199',
                'razao' => 'DIAS &amp; DIAS LTDA',
                'ie' => '12345678',
                'uf' => 'BA',
            ],
        ]);

        $xml = $builder->buildXml($draft);

        $this->assertStringContainsString('DIAS &amp; DIAS LTDA', $xml);
        $this->assertStringNotContainsString('&amp;amp;', $xml);
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function makeDraft(array $override = []): GnreDraft
    {
        $draft = new GnreDraft(array_merge([
            'id' => 9,
            'company_id' => 1,
            'document_origin_type' => 'NFe',
            'document_origin_key' => '12345678901234567890123456789012345678901234',
            'reference_period' => '2026-02',
            'tipo_valor' => '11',
            'value' => 150.25,
            'emitente' => [
                'cnpj_cpf' => '12345678000199',
                'razao' => 'Empresa Teste',
                'ie' => '12345678',
                'uf' => 'BA',
            ],
            'destinatario' => [
                'cnpj_cpf' => '12345678000188',
                'razao' => 'Cliente Teste',
                'ie' => '99887766',
                'uf' => 'BA',
            ],
            'extras' => [
                'documentoOrigemTipo' => '22',
                'municipioDestinatario' => '2910800',
            ],
        ], $override));

        $draft->setRelation('state', new BrazilState(['code' => 'BA']));
        $draft->setRelation('scenario', new GnreScenario(['slug' => 'difal_fcp']));
        $draft->setRelation('revenue', new GnreRevenue(['code' => '100102']));

        return $draft;
    }
}
