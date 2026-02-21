<?php

namespace App\Services\Export;

use App\Models\GnreBatch;
use App\Services\Gnre\GnreXmlBuilder;
use Illuminate\Support\Facades\Storage;
use Phar;
use PharData;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

class BatchExportService
{
    public function __construct(private readonly GnreXmlBuilder $xmlBuilder) {}

    /**
     * @return array{zip_path: string, zip_hash: string, total: int, archive_format: string}
     */
    public function exportBatch(GnreBatch $batch, string $disk = 'private'): array
    {
        try {
            return $this->doExportBatch($batch, $disk);
        } catch (\Throwable $e) {
            $batch->update([
                'status' => 'error',
                'summary' => array_merge($batch->summary ?? [], [
                    'error' => $e->getMessage(),
                ]),
            ]);

            throw $e;
        }
    }

    /**
     * @return array{zip_path: string, zip_hash: string, total: int, archive_format: string}
     */
    private function doExportBatch(GnreBatch $batch, string $disk = 'private'): array
    {
        $batch->loadMissing(['company', 'items.draft.state', 'items.draft.scenario', 'items.draft.revenue']);

        $batch->update(['status' => 'processing']);

        $tmpDir = storage_path("app/tmp/gnre_batch_{$batch->id}");
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0775, true);
        }

        $xmlTempDir = "{$tmpDir}/xml";
        if (! is_dir($xmlTempDir)) {
            mkdir($xmlTempDir, 0775, true);
        }

        $csvTempPath = "{$tmpDir}/relatorio.csv";

        $csv = fopen($csvTempPath, 'wb');
        if ($csv === false) {
            throw new RuntimeException('Nao foi possivel abrir arquivo temporario de relatorio.');
        }

        fputcsv($csv, ['empresa', 'UF', 'cenario', 'receita', 'chave', 'valor', 'vencimento', 'status', 'erros']);

        $processed = 0;
        $totalValue = 0.0;
        try {
            try {
                foreach ($batch->items as $item) {
                    $draft = $item->draft;

                    if ($draft === null) {
                        $item->update(['status' => 'error', 'error_message' => 'Rascunho nao encontrado']);

                        continue;
                    }

                    try {
                        if (blank($draft->xml_storage_path)) {
                            $this->xmlBuilder->generateAndStore($draft, $disk);
                            $draft->refresh();
                        }

                        $xmlContent = Storage::disk((string) $draft->xml_storage_disk)->get((string) $draft->xml_storage_path);
                        file_put_contents("{$xmlTempDir}/".basename((string) $draft->xml_storage_path), $xmlContent);

                        fputcsv($csv, [
                            $batch->company?->legal_name ?? '',
                            $draft->state?->code ?? '',
                            $draft->scenario?->slug ?? '',
                            $draft->revenue?->code ?? '',
                            $draft->document_origin_key ?? '',
                            number_format((float) $draft->value, 2, '.', ''),
                            optional($draft->due_date)->format('Y-m-d'),
                            'ok',
                            '',
                        ]);

                        $item->update(['status' => 'exported', 'error_message' => null]);
                        $draft->update(['status' => 'exportada', 'exported_at' => now()]);
                        $processed++;
                        $totalValue += (float) $draft->value;
                    } catch (\Throwable $e) {
                        $item->update(['status' => 'error', 'error_message' => $e->getMessage()]);

                        fputcsv($csv, [
                            $batch->company?->legal_name ?? '',
                            $draft->state?->code ?? '',
                            $draft->scenario?->slug ?? '',
                            $draft->revenue?->code ?? '',
                            $draft->document_origin_key ?? '',
                            number_format((float) $draft->value, 2, '.', ''),
                            optional($draft->due_date)->format('Y-m-d'),
                            'erro',
                            $e->getMessage(),
                        ]);
                    }
                }
            } finally {
                fclose($csv);
            }

            $archiveInfo = $this->buildArchive(
                batch: $batch,
                tmpDir: $tmpDir,
                xmlTempDir: $xmlTempDir,
                csvTempPath: $csvTempPath,
                disk: $disk,
            );

            $zipPath = $archiveInfo['path'];
            $zipHash = $archiveInfo['hash'];

            $batch->update([
                'status' => 'ready',
                'total_gnres' => $processed,
                'total_value' => $totalValue,
                'zip_storage_disk' => $disk,
                'zip_storage_path' => $zipPath,
                'zip_hash' => $zipHash,
                'generated_at' => now(),
                'summary' => [
                    'processed' => $processed,
                    'errors' => $batch->items()->where('status', 'error')->count(),
                    'archive_format' => $archiveInfo['format'],
                ],
            ]);

            return [
                'zip_path' => $zipPath,
                'zip_hash' => $zipHash,
                'total' => $processed,
                'archive_format' => $archiveInfo['format'],
            ];
        } finally {
            $this->cleanupDirectory($tmpDir);
        }
    }

    /**
     * @return array{path: string, hash: string, format: string}
     */
    private function buildArchive(
        GnreBatch $batch,
        string $tmpDir,
        string $xmlTempDir,
        string $csvTempPath,
        string $disk
    ): array {
        if (class_exists(\ZipArchive::class)) {
            $zipTempPath = "{$tmpDir}/batch_{$batch->id}.zip";

            $zip = new \ZipArchive;
            if ($zip->open($zipTempPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Nao foi possivel criar o arquivo ZIP do lote.');
            }

            foreach (glob("{$xmlTempDir}/*.xml") ?: [] as $xmlFile) {
                $zip->addFile($xmlFile, 'xml/'.basename($xmlFile));
            }

            $zip->addFile($csvTempPath, 'relatorio.csv');
            $zip->close();

            $zipPath = "gnre/batches/{$batch->company_id}/lote_{$batch->id}.zip";
            Storage::disk($disk)->put($zipPath, file_get_contents($zipTempPath) ?: '');

            return [
                'path' => $zipPath,
                'hash' => hash_file('sha256', $zipTempPath),
                'format' => 'zip',
            ];
        }

        if (class_exists(PharData::class)) {
            $zipTempPath = "{$tmpDir}/batch_{$batch->id}.zip";
            @unlink($zipTempPath);

            try {
                $phar = new PharData($zipTempPath, 0, null, Phar::ZIP);
                foreach (glob("{$xmlTempDir}/*.xml") ?: [] as $xmlFile) {
                    $phar->addFile($xmlFile, 'xml/'.basename($xmlFile));
                }
                $phar->addFile($csvTempPath, 'relatorio.csv');
                unset($phar);
            } catch (\Throwable $e) {
                throw new RuntimeException('Nao foi possivel criar ZIP via PharData: '.$e->getMessage(), 0, $e);
            }

            $zipPath = "gnre/batches/{$batch->company_id}/lote_{$batch->id}.zip";
            Storage::disk($disk)->put($zipPath, file_get_contents($zipTempPath) ?: '');

            return [
                'path' => $zipPath,
                'hash' => hash_file('sha256', $zipTempPath),
                'format' => 'zip',
            ];
        }

        throw new RuntimeException('Nao foi possivel criar ZIP: ZipArchive e PharData indisponiveis.');
    }

    private function cleanupDirectory(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }

        @rmdir($path);
    }
}
