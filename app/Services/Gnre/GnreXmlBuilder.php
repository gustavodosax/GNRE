<?php

namespace App\Services\Gnre;

use App\Models\GnreDraft;
use App\Services\Audit\AuditLogger;
use DOMDocument;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;

class GnreXmlBuilder
{
    private const GNRE_NAMESPACE = 'http://www.gnre.pe.gov.br';

    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @return array{xml: string, file_name: string, path: string, hash: string}
     */
    public function generateAndStore(GnreDraft $draft, string $disk = 'private'): array
    {
        $xml = $this->buildXml($draft);
        $this->validateXml($xml);

        $hash = hash('sha256', $xml);
        $fileName = $this->makeFilename($draft);
        $path = "gnre/xml/{$draft->company_id}/{$fileName}";

        Storage::disk($disk)->put($path, $xml);

        $draft->forceFill([
            'xml_storage_disk' => $disk,
            'xml_storage_path' => $path,
            'xml_hash' => $hash,
            'status' => $draft->status === 'validada' ? 'pronta_exportar' : $draft->status,
        ])->save();

        $this->auditLogger->log(
            action: 'gnre.xml.generated',
            entityType: 'gnre_draft',
            entityId: (string) $draft->id,
            companyId: $draft->company_id,
            userId: $draft->created_by_user_id,
            context: [
                'file_name' => $fileName,
                'path' => $path,
                'hash' => $hash,
                'rule_version' => $draft->rule_version,
            ]
        );

        return [
            'xml' => $xml,
            'file_name' => $fileName,
            'path' => $path,
            'hash' => $hash,
        ];
    }

    public function buildXml(GnreDraft $draft): string
    {
        $draft->loadMissing(['state', 'scenario', 'revenue']);

        $root = new SimpleXMLElement(
            '<?xml version="1.0" encoding="UTF-8"?><TLote_GNRE xmlns="'.self::GNRE_NAMESPACE.'" versao="2.00"></TLote_GNRE>'
        );

        $guias = $root->addChild('guias');
        $dadosGnre = $guias->addChild('TDadosGNRE');
        $dadosGnre->addAttribute('versao', '2.00');

        $this->addChildText($dadosGnre, 'ufFavorecida', strtoupper((string) optional($draft->state)->code));
        $this->addChildText($dadosGnre, 'tipoGnre', $this->resolveTipoGnre($draft));

        $this->appendContribuinteEmitente($dadosGnre, $draft);
        $this->appendItensGnre($dadosGnre, $draft);

        $this->addChildText($dadosGnre, 'valorGNRE', number_format((float) $draft->value, 2, '.', ''));

        if ($draft->payment_date) {
            $this->addChildText($dadosGnre, 'dataPagamento', optional($draft->payment_date)->format('Y-m-d'));
        }

        $identificadorGuia = $this->resolveIdentificadorGuia($draft);
        if ($identificadorGuia !== null) {
            $this->addChildText($dadosGnre, 'identificadorGuia', $identificadorGuia);
        }

        $xml = $root->asXML();

        return is_string($xml) ? $xml : '';
    }

    private function appendContribuinteEmitente(SimpleXMLElement $dadosGnre, GnreDraft $draft): void
    {
        $documento = preg_replace('/\D+/', '', (string) data_get($draft->emitente, 'cnpj_cpf'));
        $ie = trim((string) data_get($draft->emitente, 'ie'));
        $razao = (string) data_get($draft->emitente, 'razao');

        if ($documento === '' && $ie === '' && trim($razao) === '') {
            return;
        }

        $emitente = $dadosGnre->addChild('contribuinteEmitente');
        $identificacao = $emitente->addChild('identificacao');

        if (strlen($documento) === 11) {
            $this->addChildText($identificacao, 'CPF', $documento);
        } elseif (strlen($documento) === 14) {
            $this->addChildText($identificacao, 'CNPJ', $documento);
        }

        if ($ie !== '') {
            $this->addChildText($identificacao, 'IE', preg_replace('/\D+/', '', $ie));
        }

        $this->addChildText($emitente, 'razaoSocial', $razao);

        $extras = is_array($draft->extras) ? $draft->extras : [];
        $this->addChildText($emitente, 'endereco', (string) data_get($extras, 'enderecoEmitente'));
        $this->addChildText($emitente, 'municipio', $this->normalizeMunicipioCode((string) data_get($extras, 'municipioEmitente')));
        $this->addChildText($emitente, 'uf', strtoupper((string) data_get($draft->emitente, 'uf')));
        $this->addChildText($emitente, 'cep', preg_replace('/\D+/', '', (string) data_get($extras, 'cepEmitente')));
        $this->addChildText($emitente, 'telefone', preg_replace('/\D+/', '', (string) data_get($extras, 'telefoneEmitente')));
    }

    private function appendItensGnre(SimpleXMLElement $dadosGnre, GnreDraft $draft): void
    {
        $extras = is_array($draft->extras) ? $draft->extras : [];

        $itensGnre = $dadosGnre->addChild('itensGNRE');
        $item = $itensGnre->addChild('item');

        $receita = (string) optional($draft->revenue)->code;
        if ($receita !== '') {
            $this->addChildText($item, 'receita', $receita);
        }

        $detalhamentoReceita = trim((string) data_get($extras, 'detalhamentoReceita'));
        if ($detalhamentoReceita !== '') {
            $this->addChildText($item, 'detalhamentoReceita', $detalhamentoReceita);
        }

        $this->appendDocumentoOrigem($item, $draft);

        $produto = trim((string) data_get($extras, 'produto'));
        if ($produto !== '') {
            $this->addChildText($item, 'produto', $produto);
        }

        $this->appendReferencia($item, $draft);

        if ($draft->due_date) {
            $this->addChildText($item, 'dataVencimento', optional($draft->due_date)->format('Y-m-d'));
        }

        $valor = $item->addChild('valor', number_format((float) $draft->value, 2, '.', ''));
        $valor->addAttribute('tipo', $this->resolveTipoValor($draft));

        $convenio = trim((string) data_get($extras, 'convenio'));
        if ($convenio !== '') {
            $this->addChildText($item, 'convenio', $convenio);
        }

        $this->appendContribuinteDestinatario($item, $draft);
        $this->appendCamposExtras($item, $draft);

        $numeroControle = trim((string) data_get($extras, 'numeroControle'));
        if ($numeroControle !== '') {
            $this->addChildText($item, 'numeroControle', preg_replace('/\D+/', '', $numeroControle));
        }

        $numeroControleFecp = trim((string) data_get($extras, 'numeroControleFecp'));
        if ($numeroControleFecp !== '') {
            $this->addChildText($item, 'numeroControleFecp', preg_replace('/\D+/', '', $numeroControleFecp));
        }
    }

    private function appendDocumentoOrigem(SimpleXMLElement $item, GnreDraft $draft): void
    {
        $documentoOrigem = trim((string) $draft->document_origin_key);
        if ($documentoOrigem === '') {
            return;
        }

        $tipoDocumentoOrigem = $this->resolveDocumentoOrigemTipo($draft);
        $node = $item->addChild('documentoOrigem', $this->escapeXmlText($documentoOrigem));
        $node->addAttribute('tipo', $tipoDocumentoOrigem);
    }

    private function appendReferencia(SimpleXMLElement $item, GnreDraft $draft): void
    {
        $referencePeriod = trim((string) $draft->reference_period);
        if ($referencePeriod === '') {
            return;
        }

        $referencia = $item->addChild('referencia');
        $this->addChildText($referencia, 'periodo', '0');

        if (preg_match('/^(\d{4})-(\d{2})$/', $referencePeriod, $matches)) {
            $this->addChildText($referencia, 'mes', $matches[2]);
            $this->addChildText($referencia, 'ano', $matches[1]);
        }

        $extras = is_array($draft->extras) ? $draft->extras : [];
        $parcela = trim((string) data_get($extras, 'parcela'));
        if ($parcela !== '') {
            $this->addChildText($referencia, 'parcela', preg_replace('/\D+/', '', $parcela));
        }
    }

    private function appendContribuinteDestinatario(SimpleXMLElement $item, GnreDraft $draft): void
    {
        $documento = preg_replace('/\D+/', '', (string) data_get($draft->destinatario, 'cnpj_cpf'));
        $ie = trim((string) data_get($draft->destinatario, 'ie'));
        $razao = trim((string) data_get($draft->destinatario, 'razao'));

        $extras = is_array($draft->extras) ? $draft->extras : [];
        $municipio = $this->normalizeMunicipioCode((string) data_get($extras, 'municipioDestinatario'));

        if ($documento === '' && $ie === '' && $razao === '' && $municipio === '') {
            return;
        }

        $destinatario = $item->addChild('contribuinteDestinatario');
        $identificacao = $destinatario->addChild('identificacao');

        if (strlen($documento) === 11) {
            $this->addChildText($identificacao, 'CPF', $documento);
        } elseif (strlen($documento) === 14) {
            $this->addChildText($identificacao, 'CNPJ', $documento);
        }

        if ($ie !== '') {
            $this->addChildText($identificacao, 'IE', preg_replace('/\D+/', '', $ie));
        }

        if ($razao !== '') {
            $this->addChildText($destinatario, 'razaoSocial', $razao);
        }

        if ($municipio !== '') {
            $this->addChildText($destinatario, 'municipio', $municipio);
        }
    }

    private function appendCamposExtras(SimpleXMLElement $item, GnreDraft $draft): void
    {
        $camposExtras = $this->extractCamposExtras($draft);
        if (count($camposExtras) === 0) {
            return;
        }

        $node = $item->addChild('camposExtras');
        foreach (array_slice($camposExtras, 0, 3) as $campoExtra) {
            $row = $node->addChild('campoExtra');
            $this->addChildText($row, 'codigo', (string) $campoExtra['codigo']);
            $this->addChildText($row, 'valor', (string) $campoExtra['valor']);
        }
    }

    /**
     * @return array<int, array{codigo: int, valor: string}>
     */
    private function extractCamposExtras(GnreDraft $draft): array
    {
        $extras = is_array($draft->extras) ? $draft->extras : [];
        $rows = [];

        $manualRows = data_get($extras, 'camposExtras');
        if (is_array($manualRows)) {
            foreach ($manualRows as $row) {
                $codigo = (int) data_get($row, 'codigo');
                $valor = trim((string) data_get($row, 'valor'));

                if ($codigo > 0 && $valor !== '') {
                    $rows[] = ['codigo' => $codigo, 'valor' => $valor];
                }
            }
        }

        for ($i = 1; $i <= 3; $i++) {
            $codigo = (int) data_get($extras, "campoExtra{$i}Codigo");
            $valor = trim((string) data_get($extras, "campoExtra{$i}Valor"));

            if ($codigo > 0 && $valor !== '') {
                $rows[] = ['codigo' => $codigo, 'valor' => $valor];
            }
        }

        foreach ($extras as $key => $value) {
            if (! is_scalar($value)) {
                continue;
            }

            if (! is_numeric($key)) {
                continue;
            }

            $codigo = (int) $key;
            $valor = trim((string) $value);

            if ($codigo > 0 && $valor !== '') {
                $rows[] = ['codigo' => $codigo, 'valor' => $valor];
            }
        }

        return collect($rows)
            ->unique(static fn (array $row): string => $row['codigo'].'|'.$row['valor'])
            ->values()
            ->all();
    }

    private function resolveTipoGnre(GnreDraft $draft): string
    {
        $extras = is_array($draft->extras) ? $draft->extras : [];
        $value = (string) data_get($extras, 'tipoGnre', '0');

        return in_array($value, ['0', '1', '2'], true) ? $value : '0';
    }

    private function resolveTipoValor(GnreDraft $draft): string
    {
        $tipoValor = trim((string) $draft->tipo_valor);

        return preg_match('/^(11|12|21|22|31|32|41|42|51|52)$/', $tipoValor) ? $tipoValor : '11';
    }

    private function resolveDocumentoOrigemTipo(GnreDraft $draft): string
    {
        $extras = is_array($draft->extras) ? $draft->extras : [];
        $raw = trim((string) (data_get($extras, 'documentoOrigemTipo') ?? data_get($extras, 'tipoDocumentoOrigem')));

        if ($raw !== '' && preg_match('/^\d{1,2}$/', $raw)) {
            return str_pad($raw, 2, '0', STR_PAD_LEFT);
        }

        return match ($draft->document_origin_type) {
            'CTe' => '23',
            'NFe' => '22',
            default => '10',
        };
    }

    private function resolveIdentificadorGuia(GnreDraft $draft): ?string
    {
        $extras = is_array($draft->extras) ? $draft->extras : [];
        $raw = preg_replace('/\D+/', '', (string) data_get($extras, 'identificadorGuia'));

        if ($raw !== '' && strlen($raw) <= 10) {
            return $raw;
        }

        $draftId = (string) $draft->id;

        return $draftId !== '' && strlen($draftId) <= 10 ? $draftId : null;
    }

    private function normalizeMunicipioCode(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value);
        if ($digits === '') {
            return '';
        }

        if (strlen($digits) === 7) {
            return substr($digits, 2, 5);
        }

        if (strlen($digits) === 5) {
            return $digits;
        }

        return '';
    }

    private function addChildText(SimpleXMLElement $parent, string $name, ?string $value): ?SimpleXMLElement
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        return $parent->addChild($name, $this->escapeXmlText($trimmed));
    }

    private function escapeXmlText(string $value): string
    {
        $decoded = htmlspecialchars_decode($value, ENT_QUOTES | ENT_XML1);

        return htmlspecialchars($decoded, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function validateXml(string $xml): void
    {
        $xsdPath = base_path('resources/gnre/xsd/lote_gnre_v2.00.xsd');
        if (! file_exists($xsdPath)) {
            throw new RuntimeException('Schema XSD da GNRE nao encontrado para validacao.');
        }

        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();

        try {
            $dom = new DOMDocument('1.0', 'UTF-8');

            if (! $dom->loadXML($xml)) {
                throw new RuntimeException('XML GNRE invalido. Estrutura nao pode ser lida.');
            }

            if (! $dom->schemaValidate($xsdPath)) {
                $errors = collect(libxml_get_errors())
                    ->map(static fn (\LibXMLError $error): string => trim($error->message))
                    ->filter(static fn (string $message): bool => $message !== '')
                    ->take(5)
                    ->values()
                    ->all();

                $errorSummary = count($errors) ? implode(' | ', $errors) : 'Erro de validacao no XSD.';
                throw new RuntimeException("XML GNRE reprovado no XSD: {$errorSummary}");
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function makeFilename(GnreDraft $draft): string
    {
        $draft->loadMissing(['state', 'scenario', 'revenue']);

        $uf = strtoupper((string) optional($draft->state)->code);
        $scenario = strtoupper(Str::of((string) optional($draft->scenario)->slug)->replace(['-', '_'], '')->value());
        $revenue = (string) optional($draft->revenue)->code;
        $cnpj = preg_replace('/\D+/', '', (string) data_get($draft->emitente, 'cnpj_cpf')) ?? '';
        $period = str_replace('-', '', (string) ($draft->reference_period ?? now()->format('Y-m')));
        $keySuffix = Str::of((string) $draft->document_origin_key)->substr(-6)->upper();

        return sprintf(
            'GNRE_%s%s%s%s_%s_%s.xml',
            $uf,
            $scenario,
            $revenue,
            $cnpj,
            $period,
            $keySuffix
        );
    }
}
