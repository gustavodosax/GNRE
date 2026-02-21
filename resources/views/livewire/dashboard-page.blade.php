<div class="space-y-6">
    <div>
        <h2 class="text-2xl font-semibold text-slate-900">Dashboard</h2>
        <p class="text-sm text-slate-600">Visao consolidada de importacoes, GNREs e validacoes.</p>
    </div>

    <div class="grid gap-3 rounded-lg bg-white p-4 shadow sm:grid-cols-2 lg:grid-cols-5">
        <label class="text-sm">
            <span class="mb-1 block text-slate-600">Empresa</span>
            <select wire:model.live="companyId" class="w-full rounded border-slate-300 text-sm">
                @foreach ($companies as $company)
                    <option value="{{ $company->id }}">{{ $company->legal_name }}</option>
                @endforeach
            </select>
        </label>

        <label class="text-sm">
            <span class="mb-1 block text-slate-600">Periodo (dias)</span>
            <select wire:model.live="period" class="w-full rounded border-slate-300 text-sm">
                <option value="7">7</option>
                <option value="30">30</option>
                <option value="90">90</option>
            </select>
        </label>

        <label class="text-sm">
            <span class="mb-1 block text-slate-600">UF</span>
            <input wire:model.live="uf" placeholder="SP" class="w-full rounded border-slate-300 text-sm uppercase" />
        </label>

        <label class="text-sm">
            <span class="mb-1 block text-slate-600">Tipo Doc</span>
            <select wire:model.live="docType" class="w-full rounded border-slate-300 text-sm">
                <option value="">Todos</option>
                <option value="NFe">NFe</option>
                <option value="CTe">CTe</option>
            </select>
        </label>

        <label class="text-sm">
            <span class="mb-1 block text-slate-600">Cenario</span>
            <input wire:model.live="scenario" placeholder="transporte" class="w-full rounded border-slate-300 text-sm" />
        </label>
    </div>

    <div class="grid gap-4 md:grid-cols-3 lg:grid-cols-6">
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-xs uppercase text-slate-500">Docs 7d</p>
            <p class="mt-2 text-2xl font-bold">{{ $metrics['docs_7'] }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-xs uppercase text-slate-500">Docs 30d</p>
            <p class="mt-2 text-2xl font-bold">{{ $metrics['docs_30'] }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-xs uppercase text-slate-500">Docs 90d</p>
            <p class="mt-2 text-2xl font-bold">{{ $metrics['docs_90'] }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-xs uppercase text-slate-500">GNRE Rascunho</p>
            <p class="mt-2 text-2xl font-bold">{{ $metrics['gnre_rascunho'] }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-xs uppercase text-slate-500">GNRE Prontas</p>
            <p class="mt-2 text-2xl font-bold">{{ $metrics['gnre_prontas'] }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-xs uppercase text-slate-500">GNRE Exportadas</p>
            <p class="mt-2 text-2xl font-bold">{{ $metrics['gnre_exportadas'] }}</p>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-lg bg-white p-4 shadow">
            <h3 class="mb-3 text-sm font-semibold text-slate-700">Serie diaria: importacoes x GNREs</h3>
            <canvas id="chart-series" height="120"></canvas>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <h3 class="mb-3 text-sm font-semibold text-slate-700">Distribuicao por UF favorecida</h3>
            <canvas id="chart-uf" height="120"></canvas>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-lg bg-white p-4 shadow">
            <h3 class="mb-3 text-sm font-semibold text-slate-700">Valor por cenario/receita</h3>
            <canvas id="chart-scenario" height="120"></canvas>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <h3 class="mb-3 text-sm font-semibold text-slate-700">Erros de validacao mais comuns</h3>
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b text-left text-slate-500">
                        <th class="py-2">Campo</th>
                        <th class="py-2">Ocorrencias</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($validationErrors as $error)
                        <tr class="border-b">
                            <td class="py-2">{{ $error->field }}</td>
                            <td class="py-2">{{ $error->total }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-2 text-slate-500">Sem erros no periodo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@once
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endonce

@script
<script>
    const chartData = @json($charts);
    window.gnreCharts = window.gnreCharts || {};

    const upsertChart = (key, config) => {
        if (window.gnreCharts[key]) {
            window.gnreCharts[key].destroy();
        }

        const ctx = document.getElementById(key);
        if (!ctx) return;

        window.gnreCharts[key] = new Chart(ctx, config);
    };

    upsertChart('chart-series', {
        type: 'line',
        data: {
            labels: chartData.series_labels,
            datasets: [
                { label: 'Importacoes', data: chartData.imports_data, borderColor: '#0f766e', backgroundColor: '#0f766e' },
                { label: 'GNREs', data: chartData.gnres_data, borderColor: '#0369a1', backgroundColor: '#0369a1' }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    upsertChart('chart-uf', {
        type: 'pie',
        data: {
            labels: chartData.uf_labels,
            datasets: [{ data: chartData.uf_values }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    upsertChart('chart-scenario', {
        type: 'bar',
        data: {
            labels: chartData.scenario_labels,
            datasets: [{ label: 'Valor', data: chartData.scenario_values, backgroundColor: '#0f766e' }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endscript
