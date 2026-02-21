<?php

namespace App\Services\Import;

use App\Models\DocumentImportBatch;
use App\Models\ImportedDocument;
use App\Services\Audit\AuditLogger;
use App\Services\Parsers\CTeParser;
use App\Services\Parsers\NFeParser;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PharData;
use RuntimeException;
use Throwable;
use ZipArchive;

class DocumentImportProcessor
{
    public function __construct(
        private readonly NFeParser $nfeParser,
        private readonly CTeParser $cteParser,
        private readonly AuditLogger $auditLogger
    ) {}

    public function processBatch(DocumentImportBatch $batch): void
    {
        $batch->forceFill([
            'status' => 'processing',
            'started_at' => now(),
            'error_summary' => null,
        ])->save();

        $processed = 0;
        $imported = 0;
        $errors = 0;
        $duplicates = 0;
        $errorMessages = [];

        foreach ($this->xmlEntriesFromBatch($batch) as $entry) {
            $processed++;

            try {
                $result = $this->importXmlEntry($batch, $entry['name'], $entry['content']);

                if ($result === 'imported') {
                    $imported++;

                    continue;
                }

                if ($result === 'duplicated') {
                    $duplicates++;

                    continue;
                }
            } catch (Throwable $e) {
                $errors++;
                $errorMessages[] = "{$entry['name']}: {$e->getMessage()}";

                $this->auditLogger->log(
                    action: 'document.import.error',
                    entityType: 'document_import_batch',
                    entityId: (string) $batch->id,
                    companyId: $batch->company_id,
                    context: [
                        'file' => $entry['name'],
                        'error' => $e->getMessage(),
                    ]
                );
            }
        }

        $status = 'imported';
        if ($errors > 0 && $imported === 0) {
            $status = 'error';
        } elseif ($errors > 0 || $duplicates > 0) {
            $status = 'partial';
        }

        $batch->forceFill([
            'status' => $status,
            'finished_at' => now(),
            'total_files' => $processed,
            'processed_files' => $processed,
            'imported_files' => $imported,
            'error_files' => $errors + $duplicates,
            'error_summary' => count($errorMessages) ? implode(PHP_EOL, array_slice($errorMessages, 0, 10)) : null,
            'metadata' => array_merge($batch->metadata ?? [], [
                'duplicates' => $duplicates,
            ]),
        ])->save();

        $this->auditLogger->log(
            action: 'document.import.finished',
            entityType: 'document_import_batch',
            entityId: (string) $batch->id,
            companyId: $batch->company_id,
            context: [
                'status' => $status,
                'processed' => $processed,
                'imported' => $imported,
                'errors' => $errors,
                'duplicates' => $duplicates,
            ]
        );
    }

    /**
     * @return \Generator<int, array{name: string, content: string}>
     */
    private function xmlEntriesFromBatch(DocumentImportBatch $batch): \Generator
    {
        $disk = $batch->storage_disk;
        $path = $batch->storage_path;
        $contents = Storage::disk($disk)->get($path);
        $filename = strtolower((string) $batch->source_filename);

        if (str_ends_with($filename, '.xml')) {
            yield [
                'name' => (string) $batch->source_filename,
                'content' => $contents,
            ];

            return;
        }

        if (! str_ends_with($filename, '.zip')) {
            throw new RuntimeException('Formato nao suportado. Use .xml ou .zip');
        }

        $tempZip = storage_path('app/tmp/import_'.$batch->id.'_'.Str::random(8).'.zip');
        if (! is_dir(dirname($tempZip))) {
            mkdir(dirname($tempZip), 0775, true);
        }

        file_put_contents($tempZip, $contents);

        try {
            if (class_exists(ZipArchive::class)) {
                $zip = new ZipArchive;
                if ($zip->open($tempZip) !== true) {
                    throw new RuntimeException('Nao foi possivel abrir o ZIP enviado.');
                }

                try {
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $name = (string) $zip->getNameIndex($i);

                        if (! str_ends_with(strtolower($name), '.xml')) {
                            continue;
                        }

                        $content = $zip->getFromIndex($i);
                        if ($content === false) {
                            continue;
                        }

                        yield [
                            'name' => $name,
                            'content' => $content,
                        ];
                    }
                } finally {
                    $zip->close();
                }
            } elseif (class_exists(PharData::class)) {
                $phar = new PharData($tempZip);
                $iterator = new \RecursiveIteratorIterator($phar);

                foreach ($iterator as $file) {
                    if (! $file instanceof \SplFileInfo) {
                        continue;
                    }

                    $name = str_replace('\\', '/', (string) $iterator->getSubPathName());
                    if (! str_ends_with(strtolower($name), '.xml')) {
                        continue;
                    }

                    $content = @file_get_contents($file->getPathname());
                    if (! is_string($content)) {
                        continue;
                    }

                    yield [
                        'name' => $name,
                        'content' => $content,
                    ];
                }
            } else {
                throw new RuntimeException('Nao foi possivel abrir ZIP: extensoes ZipArchive/Phar indisponiveis.');
            }
        } finally {
            @unlink($tempZip);
        }
    }

    private function importXmlEntry(DocumentImportBatch $batch, string $sourceName, string $xml): string
    {
        $parser = $this->resolveParser($xml);

        if ($parser === null) {
            throw new RuntimeException('XML nao identificado como NFe/CTe.');
        }

        $parsed = $parser->parse($xml);
        $docType = (string) ($parsed['doc_type'] ?? 'Outros');
        $documentKey = (string) ($parsed['document_key'] ?? '');

        if ($documentKey === '' || strlen($documentKey) !== 44) {
            throw new RuntimeException('Chave de documento invalida ou ausente.');
        }

        $exists = ImportedDocument::query()
            ->where('company_id', $batch->company_id)
            ->where('document_key', $documentKey)
            ->exists();

        if ($exists) {
            return 'duplicated';
        }

        $xmlHash = hash('sha256', $xml);
        $xmlPath = "imports/xml/{$batch->company_id}/{$docType}/{$documentKey}.xml";
        Storage::disk('private')->put($xmlPath, $xml);

        ImportedDocument::query()->create([
            'company_id' => $batch->company_id,
            'import_batch_id' => $batch->id,
            'status' => 'imported',
            'source_file_name' => $sourceName,
            'source_file_path' => $batch->storage_path,
            'source_file_hash' => $batch->file_hash,
            'xml_storage_disk' => 'private',
            'xml_storage_path' => $xmlPath,
            'xml_hash' => $xmlHash,
            'doc_type' => $docType,
            'document_key' => $documentKey,
            'document_number' => $parsed['document_number'] ?? null,
            'series' => $parsed['series'] ?? null,
            'issued_at' => $parsed['issued_at'] ?? null,
            'emitente_cnpj_cpf' => $parsed['emitente_cnpj_cpf'] ?? null,
            'emitente_razao' => $parsed['emitente_razao'] ?? null,
            'emitente_ie' => $parsed['emitente_ie'] ?? null,
            'emitente_uf' => $parsed['emitente_uf'] ?? null,
            'emitente_municipio_ibge' => $parsed['emitente_municipio_ibge'] ?? null,
            'destinatario_cnpj_cpf' => $parsed['destinatario_cnpj_cpf'] ?? null,
            'destinatario_razao' => $parsed['destinatario_razao'] ?? null,
            'destinatario_ie' => $parsed['destinatario_ie'] ?? null,
            'destinatario_uf' => $parsed['destinatario_uf'] ?? null,
            'destinatario_municipio_ibge' => $parsed['destinatario_municipio_ibge'] ?? null,
            'tomador_cnpj_cpf' => $parsed['tomador_cnpj_cpf'] ?? null,
            'tomador_razao' => $parsed['tomador_razao'] ?? null,
            'tomador_uf' => $parsed['tomador_uf'] ?? null,
            'uf_origem' => $parsed['uf_origem'] ?? null,
            'uf_destino' => $parsed['uf_destino'] ?? null,
            'valor_total' => $parsed['valor_total'] ?? null,
            'valor_icms' => $parsed['valor_icms'] ?? null,
            'valor_icms_st' => $parsed['valor_icms_st'] ?? null,
            'valor_fcp' => $parsed['valor_fcp'] ?? null,
            'parsed_payload' => $parsed['parsed_payload'] ?? null,
            'raw_metadata' => [
                'imported_at' => now()->toIso8601String(),
                'import_batch_id' => $batch->id,
            ],
        ]);

        $this->auditLogger->log(
            action: 'document.import.success',
            entityType: 'imported_document',
            entityId: $documentKey,
            companyId: $batch->company_id,
            context: [
                'doc_type' => $docType,
                'source_file' => $sourceName,
                'batch_id' => $batch->id,
            ]
        );

        return 'imported';
    }

    private function resolveParser(string $xml): NFeParser|CTeParser|null
    {
        if ($this->nfeParser->supports($xml)) {
            return $this->nfeParser;
        }

        if ($this->cteParser->supports($xml)) {
            return $this->cteParser;
        }

        return null;
    }
}
