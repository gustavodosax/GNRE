<?php

namespace App\Services\Gnre;

use App\DTOs\Gnre\GnreBatchDTO;
use App\DTOs\Gnre\GnreGuideDTO;
use DOMDocument;
use DOMElement;
use RuntimeException;

class GnreXmlBuilderService
{
    private const NS = 'http://www.gnre.pe.gov.br';

    public function buildBatchXml(GnreBatchDTO $batch): string
    {
        $guides = $batch->guides;
        if (count($guides) === 0) {
            throw new RuntimeException('Lote sem guias.');
        }

        if (count($guides) > (int) config('gnre_local.max_guides_per_batch', 50)) {
            throw new RuntimeException('Lote excede o limite maximo de guias (50).');
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $root = $dom->createElementNS(self::NS, 'TLote_GNRE');
        $root->setAttribute('versao', '2.00');
        $dom->appendChild($root);

        $guias = $dom->createElement('guias');
        $root->appendChild($guias);

        foreach ($guides as $guide) {
            $guias->appendChild($this->buildGuideNode($dom, $guide));
        }

        $xml = $dom->saveXML();

        return is_string($xml) ? $xml : '';
    }

    public function buildAndValidateBatchXml(GnreBatchDTO $batch): string
    {
        $xml = $this->buildBatchXml($batch);
        $this->validateByXsd($xml);

        return $xml;
    }

    private function buildGuideNode(DOMDocument $dom, GnreGuideDTO $guide): DOMElement
    {
        $dados = $dom->createElement('TDadosGNRE');
        $dados->setAttribute('versao', '2.00');

        $this->appendTextNode($dom, $dados, 'ufFavorecida', strtoupper($guide->ufFavorecida));
        $this->appendTextNode($dom, $dados, 'tipoGnre', $guide->tipoGnre);

        $this->appendEmitente($dom, $dados, $guide);

        $itensGnre = $dom->createElement('itensGNRE');
        $item = $dom->createElement('item');

        $this->appendTextNode($dom, $item, 'receita', $guide->receita);

        if ($guide->detalhamentoReceita !== null && trim($guide->detalhamentoReceita) !== '') {
            $this->appendTextNode($dom, $item, 'detalhamentoReceita', $guide->detalhamentoReceita);
        }

        $documentoOrigem = $dom->createElement('documentoOrigem');
        $documentoOrigem->setAttribute('tipo', str_pad((string) $guide->documentOriginType, 2, '0', STR_PAD_LEFT));
        $documentoOrigem->appendChild($dom->createTextNode($guide->documentOriginKey));
        $item->appendChild($documentoOrigem);

        if (is_array($guide->referencia) && count($guide->referencia) > 0) {
            $referencia = $dom->createElement('referencia');
            $this->appendTextNode($dom, $referencia, 'periodo', (string) ($guide->referencia['periodo'] ?? ''));
            $this->appendTextNode($dom, $referencia, 'mes', (string) ($guide->referencia['mes'] ?? ''));
            $this->appendTextNode($dom, $referencia, 'ano', (string) ($guide->referencia['ano'] ?? ''));
            $this->appendTextNode($dom, $referencia, 'parcela', (string) ($guide->referencia['parcela'] ?? ''));
            if ($referencia->hasChildNodes()) {
                $item->appendChild($referencia);
            }
        }

        $this->appendTextNode($dom, $item, 'dataVencimento', $guide->dataVencimento);

        $valor = $dom->createElement('valor');
        $valor->setAttribute('tipo', $guide->tipoValor);
        $valor->appendChild($dom->createTextNode($guide->value));
        $item->appendChild($valor);

        if ($guide->destinatario !== null) {
            $this->appendDestinatario($dom, $item, $guide->destinatario);
        }

        if (count($guide->camposExtras) > 0) {
            $camposExtras = $dom->createElement('camposExtras');
            foreach (array_slice($guide->camposExtras, 0, 3) as $campo) {
                $row = $dom->createElement('campoExtra');
                $this->appendTextNode($dom, $row, 'codigo', (string) ($campo['codigo'] ?? ''));
                $this->appendTextNode($dom, $row, 'valor', (string) ($campo['valor'] ?? ''));
                if ($row->hasChildNodes()) {
                    $camposExtras->appendChild($row);
                }
            }

            if ($camposExtras->hasChildNodes()) {
                $item->appendChild($camposExtras);
            }
        }

        $itensGnre->appendChild($item);
        $dados->appendChild($itensGnre);

        $valorGnre = $guide->valorGnre ?? $guide->value;
        $this->appendTextNode($dom, $dados, 'valorGNRE', $valorGnre);

        if ($guide->dataPagamento !== null && trim($guide->dataPagamento) !== '') {
            $this->appendTextNode($dom, $dados, 'dataPagamento', $guide->dataPagamento);
        }

        return $dados;
    }

    private function appendEmitente(DOMDocument $dom, DOMElement $dados, GnreGuideDTO $guide): void
    {
        $emitente = $dom->createElement('contribuinteEmitente');

        $identificacao = $dom->createElement('identificacao');
        $doc = preg_replace('/\D+/', '', (string) ($guide->emitente['cnpj_cpf'] ?? ''));

        if (strlen($doc) === 14) {
            $this->appendTextNode($dom, $identificacao, 'CNPJ', $doc);
        } elseif (strlen($doc) === 11) {
            $this->appendTextNode($dom, $identificacao, 'CPF', $doc);
        }

        $ie = preg_replace('/\D+/', '', (string) ($guide->emitente['ie'] ?? ''));
        if ($ie !== '') {
            $this->appendTextNode($dom, $identificacao, 'IE', $ie);
        }

        $emitente->appendChild($identificacao);

        $this->appendTextNode($dom, $emitente, 'razaoSocial', (string) ($guide->emitente['razao_social'] ?? ''));
        $this->appendTextNode($dom, $emitente, 'endereco', (string) ($guide->emitente['endereco'] ?? ''));
        $this->appendTextNode($dom, $emitente, 'municipio', (string) ($guide->emitente['municipio'] ?? ''));
        $this->appendTextNode($dom, $emitente, 'uf', strtoupper((string) ($guide->emitente['uf'] ?? '')));
        $this->appendTextNode($dom, $emitente, 'cep', preg_replace('/\D+/', '', (string) ($guide->emitente['cep'] ?? '')));
        $this->appendTextNode($dom, $emitente, 'telefone', preg_replace('/\D+/', '', (string) ($guide->emitente['telefone'] ?? '')));

        if ($emitente->hasChildNodes()) {
            $dados->appendChild($emitente);
        }
    }

    /**
     * @param  array<string, mixed>  $destinatario
     */
    private function appendDestinatario(DOMDocument $dom, DOMElement $item, array $destinatario): void
    {
        $node = $dom->createElement('contribuinteDestinatario');
        $identificacao = $dom->createElement('identificacao');

        $doc = preg_replace('/\D+/', '', (string) ($destinatario['cnpj_cpf'] ?? ''));
        if (strlen($doc) === 14) {
            $this->appendTextNode($dom, $identificacao, 'CNPJ', $doc);
        } elseif (strlen($doc) === 11) {
            $this->appendTextNode($dom, $identificacao, 'CPF', $doc);
        }

        $ie = preg_replace('/\D+/', '', (string) ($destinatario['ie'] ?? ''));
        if ($ie !== '') {
            $this->appendTextNode($dom, $identificacao, 'IE', $ie);
        }

        $node->appendChild($identificacao);
        $this->appendTextNode($dom, $node, 'razaoSocial', (string) ($destinatario['razao_social'] ?? ''));
        $this->appendTextNode($dom, $node, 'municipio', (string) ($destinatario['municipio'] ?? ''));

        if ($node->hasChildNodes()) {
            $item->appendChild($node);
        }
    }

    private function appendTextNode(DOMDocument $dom, DOMElement $parent, string $name, ?string $value): void
    {
        if ($value === null) {
            return;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return;
        }

        $node = $dom->createElement($name);
        $node->appendChild($dom->createTextNode($trimmed));
        $parent->appendChild($node);
    }

    private function validateByXsd(string $xml): void
    {
        $xsdPath = base_path('resources/gnre/xsd/lote_gnre_v2.00.xsd');
        if (! file_exists($xsdPath)) {
            throw new RuntimeException('XSD do GNRE nao encontrado para validacao.');
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadXML($xml, LIBXML_NONET);

        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();

        try {
            if (! $dom->schemaValidate($xsdPath)) {
                $messages = collect(libxml_get_errors())
                    ->map(static fn (\LibXMLError $error): string => trim($error->message))
                    ->filter(static fn (string $message): bool => $message !== '')
                    ->take(5)
                    ->values()
                    ->all();

                $summary = count($messages) > 0 ? implode(' | ', $messages) : 'Erro de schema.';
                throw new RuntimeException("XML GNRE invalido no XSD: {$summary}");
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
