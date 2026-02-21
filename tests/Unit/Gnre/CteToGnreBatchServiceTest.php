<?php

namespace Tests\Unit\Gnre;

use App\Services\Gnre\CteToGnreBatchService;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CteToGnreBatchServiceTest extends TestCase
{
    public function test_generates_ba_100102_batch_from_cte_with_document_type_23(): void
    {
        Storage::fake('private');

        $file = $this->makeCteFile('cte_valid.xml', '35260212345678000199570010000012341000012345');
        $service = app(CteToGnreBatchService::class);

        $result = $service->generateFromFiles([$file], [
            'uf_favorecida' => 'BA',
            'receita' => '100102',
            'scenario' => 'cte',
            'value' => '150.00',
            'data_vencimento' => '2026-02-28',
        ]);

        $this->assertIsString($result['xml']);
        $this->assertStringContainsString('<documentoOrigem tipo="23">35260212345678000199570010000012341000012345</documentoOrigem>', (string) $result['xml']);
        $this->assertSame(1, data_get($result, 'report.summary.guides_generated'));
        $this->assertSame(0, data_get($result, 'report.summary.errors'));
    }

    public function test_fails_when_document_key_has_43_digits(): void
    {
        Storage::fake('private');

        $file = $this->makeCteFile('cte_invalid_key.xml', '3526021234567800019957001000001234100001234');
        $service = app(CteToGnreBatchService::class);

        $result = $service->generateFromFiles([$file], [
            'uf_favorecida' => 'BA',
            'receita' => '100102',
            'scenario' => 'cte',
            'value' => '150.00',
            'data_vencimento' => '2026-02-28',
        ]);

        $this->assertNull($result['xml']);
        $this->assertSame(1, data_get($result, 'report.summary.errors'));
    }

    public function test_fails_when_value_is_zero(): void
    {
        Storage::fake('private');

        $file = $this->makeCteFile('cte_value_zero.xml', '35260212345678000199570010000012341000012345');
        $service = app(CteToGnreBatchService::class);

        $result = $service->generateFromFiles([$file], [
            'uf_favorecida' => 'BA',
            'receita' => '100102',
            'scenario' => 'cte',
            'value' => '0',
            'data_vencimento' => '2026-02-28',
        ]);

        $this->assertNull($result['xml']);
        $this->assertSame(1, data_get($result, 'report.summary.errors'));
    }

    private function makeCteFile(string $fileName, string $key): string
    {
        $xml = $this->buildCteXml($key);

        $dir = storage_path('framework/testing/gnre');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $path = $dir.DIRECTORY_SEPARATOR.$fileName;
        file_put_contents($path, $xml);

        return $path;
    }

    private function buildCteXml(string $key): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<cteProc xmlns="http://www.portalfiscal.inf.br/cte" versao="4.00">
  <CTe>
    <infCte versao="4.00" Id="CTe{$key}">
      <ide>
        <mod>57</mod>
        <serie>1</serie>
        <nCT>12345</nCT>
        <dhEmi>2026-02-20T10:00:00-03:00</dhEmi>
        <UFIni>SP</UFIni>
        <UFFim>BA</UFFim>
      </ide>
      <emit>
        <CNPJ>12345678000199</CNPJ>
        <IE>12345678</IE>
        <xNome>DIAS &amp; DIAS LTDA</xNome>
        <enderEmit>
          <xLgr>Rua Exemplo</xLgr>
          <nro>123</nro>
          <xBairro>Centro</xBairro>
          <cMun>2910800</cMun>
          <xMun>Feira de Santana</xMun>
          <UF>BA</UF>
          <CEP>40000000</CEP>
          <fone>71999999999</fone>
        </enderEmit>
      </emit>
      <dest>
        <CNPJ>98765432000155</CNPJ>
        <IE>10203040</IE>
        <xNome>Cliente Teste</xNome>
        <enderDest>
          <cMun>2910800</cMun>
          <xMun>Feira de Santana</xMun>
          <UF>BA</UF>
        </enderDest>
      </dest>
      <vPrest>
        <vTPrest>150.00</vTPrest>
      </vPrest>
      <imp>
        <ICMS>
          <ICMS00>
            <vBC>150.00</vBC>
            <vICMS>18.00</vICMS>
          </ICMS00>
        </ICMS>
      </imp>
    </infCte>
  </CTe>
  <protCTe>
    <infProt>
      <cStat>100</cStat>
      <xMotivo>Autorizado o uso do CT-e</xMotivo>
    </infProt>
  </protCTe>
</cteProc>
XML;
    }
}
