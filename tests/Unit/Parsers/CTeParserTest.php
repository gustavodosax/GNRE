<?php

namespace Tests\Unit\Parsers;

use App\Services\Parsers\CTeParser;
use App\Services\Parsers\Support\XmlNodeHelper;
use PHPUnit\Framework\TestCase;

class CTeParserTest extends TestCase
{
    public function test_parse_cte_with_namespace(): void
    {
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<cteProc xmlns="http://www.portalfiscal.inf.br/cte">
  <CTe>
    <infCte Id="CTe35240212345678000199570010000000011000000019">
      <ide>
        <nCT>1</nCT>
        <serie>1</serie>
        <dhEmi>2026-02-18T10:00:00-03:00</dhEmi>
        <UFIni>SP</UFIni>
        <UFFim>MG</UFFim>
      </ide>
      <emit>
        <CNPJ>12345678000199</CNPJ>
        <xNome>TRANSPORTADORA TESTE</xNome>
        <IE>110042490114</IE>
        <enderEmit>
          <cMun>3550308</cMun>
          <UF>SP</UF>
        </enderEmit>
      </emit>
      <dest>
        <CNPJ>99887766000100</CNPJ>
        <xNome>DEST TESTE</xNome>
        <IE>123456789</IE>
        <enderDest>
          <cMun>3106200</cMun>
          <UF>MG</UF>
        </enderDest>
      </dest>
      <vPrest>
        <vTPrest>999.99</vTPrest>
      </vPrest>
      <imp>
        <ICMS00>
          <vICMS>120.00</vICMS>
        </ICMS00>
      </imp>
    </infCte>
  </CTe>
</cteProc>
XML;

        $parser = new CTeParser(new XmlNodeHelper);
        $result = $parser->parse($xml);

        $this->assertSame('CTe', $result['doc_type']);
        $this->assertSame('35240212345678000199570010000000011000000019', $result['document_key']);
        $this->assertSame('SP', $result['uf_origem']);
        $this->assertSame('MG', $result['uf_destino']);
        $this->assertSame('999.99', $result['valor_total']);
    }
}
