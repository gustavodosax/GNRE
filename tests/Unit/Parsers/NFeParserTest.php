<?php

namespace Tests\Unit\Parsers;

use App\Services\Parsers\NFeParser;
use App\Services\Parsers\Support\XmlNodeHelper;
use PHPUnit\Framework\TestCase;

class NFeParserTest extends TestCase
{
    public function test_parse_nfe_with_namespace(): void
    {
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<nfeProc xmlns="http://www.portalfiscal.inf.br/nfe">
  <NFe>
    <infNFe Id="NFe35240212345678000199550010000000011000000019">
      <ide>
        <nNF>1</nNF>
        <serie>1</serie>
        <dhEmi>2026-02-18T10:00:00-03:00</dhEmi>
      </ide>
      <emit>
        <CNPJ>12345678000199</CNPJ>
        <xNome>EMITENTE TESTE</xNome>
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
          <cMun>3304557</cMun>
          <UF>RJ</UF>
        </enderDest>
      </dest>
      <total>
        <ICMSTot>
          <vNF>1500.00</vNF>
          <vICMS>180.00</vICMS>
          <vST>0.00</vST>
          <vFCP>12.00</vFCP>
        </ICMSTot>
      </total>
    </infNFe>
  </NFe>
</nfeProc>
XML;

        $parser = new NFeParser(new XmlNodeHelper);
        $result = $parser->parse($xml);

        $this->assertSame('NFe', $result['doc_type']);
        $this->assertSame('35240212345678000199550010000000011000000019', $result['document_key']);
        $this->assertSame('SP', $result['uf_origem']);
        $this->assertSame('RJ', $result['uf_destino']);
        $this->assertSame('1500.00', $result['valor_total']);
    }
}
