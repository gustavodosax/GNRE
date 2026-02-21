<?php

use App\Services\Gnre\CteToGnreBatchService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('gnre:from-cte
    {--xml=* : Caminhos dos arquivos XML de CT-e/CT-e OS}
    {--uf=BA : UF favorecida}
    {--receita=100102 : Codigo da receita GNRE}
    {--scenario=cte : Cenario da regra local}
    {--environment=1 : Ambiente interno (1=producao, 2=homologacao)}
    {--value= : Valor principal da GNRE}
    {--vencimento= : Data de vencimento YYYY-MM-DD}
    {--output= : Caminho de saida do XML do lote}'
, function (CteToGnreBatchService $service): int {
    $xmlFiles = array_values(array_filter(array_map(
        static fn (mixed $item): string => trim((string) $item),
        (array) $this->option('xml')
    ), static fn (string $path): bool => $path !== ''));

    if (count($xmlFiles) === 0) {
        $this->error('Informe pelo menos um arquivo com --xml=CAMINHO_DO_CTE.xml');

        return self::INVALID;
    }

    $params = [
        'uf_favorecida' => (string) $this->option('uf'),
        'receita' => (string) $this->option('receita'),
        'scenario' => (string) $this->option('scenario'),
        'environment' => (int) $this->option('environment'),
        'value' => $this->option('value') !== null ? (string) $this->option('value') : null,
        'data_vencimento' => $this->option('vencimento') !== null ? (string) $this->option('vencimento') : date('Y-m-d'),
    ];

    try {
        $result = $service->generateFromFiles($xmlFiles, $params);
    } catch (\Throwable $e) {
        $this->error($e->getMessage());

        return self::FAILURE;
    }

    if (! is_string($result['xml']) || $result['xml'] === '') {
        $this->error('Nenhuma guia foi gerada. Verifique os erros no relatorio.');
        $this->line(json_encode($result['report'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return self::FAILURE;
    }

    $output = (string) ($this->option('output') ?: ('gnre/lotes/lote_'.date('Ymd_His').'.xml'));
    Storage::disk('private')->put($output, $result['xml']);

    $this->info("XML GNRE gerado em storage private: {$output}");
    $this->line('Resumo: '.json_encode($result['report']['summary'] ?? [], JSON_UNESCAPED_UNICODE));
    $this->line('Auditoria: '.((string) ($result['audit_path'] ?? 'n/a')));

    return self::SUCCESS;
})->purpose('Gera lote GNRE 2.00 a partir de XML(s) CT-e sem webservice');
