<div class="space-y-4">
    @if (session('batch_message'))
        <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            {{ session('batch_message') }}
        </div>
    @endif

    <div>
        <h2 class="text-2xl font-semibold text-slate-900">Lotes</h2>
        <p class="text-sm text-slate-600">Exportacoes de arquivo de lote GNRE em processamento assinc.</p>
    </div>

    <div class="grid gap-3 rounded-lg bg-white p-4 shadow md:grid-cols-2">
        <select wire:model.live="companyId" class="rounded border-slate-300 text-sm">
            @foreach ($companies as $company)
                <option value="{{ $company->id }}">{{ $company->legal_name }}</option>
            @endforeach
        </select>
        <select wire:model.live="status" class="rounded border-slate-300 text-sm">
            <option value="">Status</option>
            <option value="draft">draft</option>
            <option value="processing">processing</option>
            <option value="ready">ready</option>
            <option value="error">error</option>
        </select>
    </div>

    <div class="overflow-hidden rounded-lg bg-white shadow">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-3">Nome</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Qtd</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Gerado em</th>
                    <th class="px-4 py-3">Acoes</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($batches as $batch)
                    <tr class="border-t">
                        <td class="px-4 py-3">{{ $batch->name }}</td>
                        <td class="px-4 py-3">{{ $batch->status }}</td>
                        <td class="px-4 py-3">{{ $batch->total_gnres }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $batch->total_value, 2, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ optional($batch->generated_at)->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-2">
                                @if ($canOperate)
                                    <button wire:click="enqueueExport({{ $batch->id }})" class="rounded bg-slate-700 px-2 py-1 text-xs text-white hover:bg-slate-800">
                                        Fila
                                    </button>
                                    <button wire:click="exportNow({{ $batch->id }})" class="rounded bg-teal-700 px-2 py-1 text-xs text-white hover:bg-teal-800">
                                        Exportar agora
                                    </button>
                                @endif
                                @if ($batch->status === 'ready' && $batch->zip_storage_path)
                                    <a href="{{ route('batches.download', $batch) }}" class="rounded bg-emerald-700 px-2 py-1 text-xs text-white hover:bg-emerald-800">
                                        Baixar arquivo
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-slate-500">Sem lotes.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $batches->links() }}
</div>
