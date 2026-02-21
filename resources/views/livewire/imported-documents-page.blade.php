<div class="space-y-4">
    <div>
        <h2 class="text-2xl font-semibold text-slate-900">Documentos Importados</h2>
        <p class="text-sm text-slate-600">NF-e e CT-e com deduplicacao por chave.</p>
    </div>

    @if (session('import_message'))
        <div class="rounded-lg border border-teal-300 bg-teal-50 px-4 py-3 text-sm text-teal-900">
            {{ session('import_message') }}
        </div>
    @endif

    @if ($canOperate)
        <form wire:submit="importFiles" class="space-y-3 rounded-lg bg-white p-4 shadow">
            <div class="grid gap-3 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600">Empresa</label>
                    <select wire:model="companyId" class="w-full rounded border-slate-300 text-sm">
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}">{{ $company->legal_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600">Arquivos (.xml/.zip)</label>
                    <input wire:model="uploads" type="file" multiple accept=".xml,.zip" class="w-full rounded border-slate-300 text-sm" />
                    <p class="mt-1 text-xs text-slate-500">O processamento ocorre via fila. Status: recebido -> processando -> importado/erro.</p>
                </div>
            </div>

            @error('uploads')
                <p class="text-sm text-rose-600">{{ $message }}</p>
            @enderror
            @error('uploads.*')
                <p class="text-sm text-rose-600">{{ $message }}</p>
            @enderror

            <button type="submit" class="rounded bg-teal-700 px-4 py-2 text-sm font-medium text-white hover:bg-teal-800">
                Importar Arquivos
            </button>

            <button type="button" wire:click="processPendingNow" class="ml-2 rounded bg-slate-700 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                Processar Pendentes Agora
            </button>
        </form>
    @endif

    <div class="overflow-hidden rounded-lg bg-white shadow">
        <div class="border-b bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-700">Ultimos lotes de importacao</div>
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-3">Arquivo</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Importados</th>
                    <th class="px-4 py-3">Erros</th>
                    <th class="px-4 py-3">Recebido</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($batches as $batch)
                    <tr class="border-t">
                        <td class="px-4 py-3">{{ $batch->source_filename }}</td>
                        <td class="px-4 py-3">{{ $batch->status }}</td>
                        <td class="px-4 py-3">{{ $batch->total_files }}</td>
                        <td class="px-4 py-3">{{ $batch->imported_files }}</td>
                        <td class="px-4 py-3">{{ $batch->error_files }}</td>
                        <td class="px-4 py-3">{{ optional($batch->received_at)->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-slate-500">Nenhum lote enviado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="grid gap-3 rounded-lg bg-white p-4 shadow md:grid-cols-7">
        <select wire:model.live="companyId" class="rounded border-slate-300 text-sm">
            @foreach ($companies as $company)
                <option value="{{ $company->id }}">{{ $company->legal_name }}</option>
            @endforeach
        </select>
        <select wire:model.live="docType" class="rounded border-slate-300 text-sm">
            <option value="">Tipo Doc</option>
            <option value="NFe">NFe</option>
            <option value="CTe">CTe</option>
        </select>
        <input wire:model.live="uf" placeholder="UF destino" class="rounded border-slate-300 text-sm uppercase" />
        <input wire:model.live="periodFrom" type="date" class="rounded border-slate-300 text-sm" />
        <input wire:model.live="periodTo" type="date" class="rounded border-slate-300 text-sm" />
        <input wire:model.live="emitente" placeholder="Emitente" class="rounded border-slate-300 text-sm" />
        <select wire:model.live="status" class="rounded border-slate-300 text-sm">
            <option value="">Status</option>
            <option value="received">recebido</option>
            <option value="processing">processando</option>
            <option value="imported">importado</option>
            <option value="error">erro</option>
            <option value="duplicated">duplicado</option>
        </select>
    </div>

    <div class="overflow-hidden rounded-lg bg-white shadow">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3">Chave</th>
                    <th class="px-4 py-3">Emitente</th>
                    <th class="px-4 py-3">Destino</th>
                    <th class="px-4 py-3">UF</th>
                    <th class="px-4 py-3">Emissao</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">XML</th>
                    <th class="px-4 py-3">GNRE</th>
                    @if ($canOperate)
                        <th class="px-4 py-3">Acoes</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($documents as $doc)
                    <tr class="border-t">
                        <td class="px-4 py-3">{{ $doc->doc_type }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $doc->document_key }}</td>
                        <td class="px-4 py-3">{{ $doc->emitente_razao }}</td>
                        <td class="px-4 py-3">{{ $doc->destinatario_razao ?? $doc->tomador_razao }}</td>
                        <td class="px-4 py-3">{{ $doc->uf_destino }}</td>
                        <td class="px-4 py-3">{{ optional($doc->issued_at)->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $doc->status }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('documents.xml', $doc) }}" target="_blank" class="text-teal-700 hover:underline">Ver XML</a>
                        </td>
                        <td class="px-4 py-3">
                            @if ($canOperate)
                                <button wire:click="suggestGnres({{ $doc->id }})" class="text-emerald-700 hover:underline">Sugerir GNRE</button>
                            @else
                                -
                            @endif
                        </td>
                        @if ($canOperate)
                            <td class="px-4 py-3">
                                <button
                                    type="button"
                                    wire:click="deleteDocument({{ $doc->id }})"
                                    onclick="if(!confirm('Confirma excluir este documento importado?')){event.stopImmediatePropagation();}"
                                    class="text-rose-700 hover:underline"
                                >
                                    Excluir
                                </button>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canOperate ? 10 : 9 }}" class="px-4 py-6 text-center text-slate-500">Nenhum documento encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($selectedDocument && count($suggestions))
        <div class="space-y-3 rounded-lg bg-white p-4 shadow">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-slate-800">Sugestoes de GNRE para documento {{ $selectedDocument->document_key }}</h3>
                    <p class="text-xs text-slate-500">Selecione uma sugestao para criar o rascunho automaticamente.</p>
                </div>
                <button wire:click="clearSuggestions" class="text-xs text-slate-500 hover:text-slate-800">Fechar</button>
            </div>

            <div class="overflow-hidden rounded border border-slate-200">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Cenario</th>
                            <th class="px-4 py-3">UF</th>
                            <th class="px-4 py-3">Receita</th>
                            <th class="px-4 py-3">Valor</th>
                            <th class="px-4 py-3">Regra</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($suggestions as $index => $suggestion)
                            <tr class="border-t">
                                <td class="px-4 py-3">{{ $suggestion['scenario_name'] }}</td>
                                <td class="px-4 py-3">{{ $suggestion['state_code'] }}</td>
                                <td class="px-4 py-3">{{ $suggestion['revenue_code'] ?? '-' }}</td>
                                <td class="px-4 py-3">{{ number_format((float) ($suggestion['suggested_value'] ?? 0), 2, ',', '.') }}</td>
                                <td class="px-4 py-3">{{ $suggestion['rule_version'] ?? 'fallback' }}</td>
                                <td class="px-4 py-3">
                                    <button wire:click="createDraftFromSuggestion({{ $index }})" class="rounded bg-teal-700 px-3 py-1 text-xs font-medium text-white hover:bg-teal-800">
                                        Criar rascunho
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{ $documents->links() }}
</div>
