<div class="space-y-4">
    @if (session('gnre_message'))
        <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            {{ session('gnre_message') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-semibold text-slate-900">GNREs</h2>
            <p class="text-sm text-slate-600">Assistente e modo avancado para rascunhos GNRE.</p>
        </div>
        <a href="{{ route('gnres.editor') }}" class="rounded bg-teal-700 px-4 py-2 text-sm font-medium text-white hover:bg-teal-800">
            Novo rascunho
        </a>
    </div>

    <div class="grid gap-3 rounded-lg bg-white p-4 shadow md:grid-cols-3">
        <select wire:model.live="companyId" class="rounded border-slate-300 text-sm">
            @foreach ($companies as $company)
                <option value="{{ $company->id }}">{{ $company->legal_name }}</option>
            @endforeach
        </select>
        <select wire:model.live="status" class="rounded border-slate-300 text-sm">
            <option value="">Status</option>
            <option value="rascunho">rascunho</option>
            <option value="validada">validada</option>
            <option value="pronta_exportar">pronta_exportar</option>
            <option value="exportada">exportada</option>
        </select>
        <input wire:model.live="scenario" placeholder="cenario" class="rounded border-slate-300 text-sm" />
    </div>

    @if ($canCreateBatch)
        <form wire:submit="createBatch" class="rounded-lg bg-white p-4 shadow">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600">Nome do lote</label>
                    <input wire:model="batchName" class="rounded border-slate-300 text-sm" placeholder="Lote fevereiro">
                </div>
                <button class="rounded bg-teal-700 px-4 py-2 text-sm font-medium text-white hover:bg-teal-800">
                    Criar lote com selecionadas
                </button>
            </div>
            @error('batchName')
                <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </form>
    @endif

    <div class="overflow-hidden rounded-lg bg-white shadow">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    @if ($canCreateBatch)
                        <th class="px-4 py-3">Sel</th>
                    @endif
                    <th class="px-4 py-3">UF</th>
                    <th class="px-4 py-3">Cenario</th>
                    <th class="px-4 py-3">Receita</th>
                    <th class="px-4 py-3">Chave</th>
                    <th class="px-4 py-3">Valor</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($drafts as $draft)
                    <tr class="border-t">
                        @if ($canCreateBatch)
                            <td class="px-4 py-3">
                                <input
                                    type="checkbox"
                                    @checked(in_array($draft->id, $selectedDraftIds, true))
                                    wire:click="toggleDraftSelection({{ $draft->id }})"
                                    @disabled(! in_array($draft->status, ['validada', 'pronta_exportar']))
                                    class="rounded border-slate-300"
                                >
                            </td>
                        @endif
                        <td class="px-4 py-3">{{ $draft->state?->code }}</td>
                        <td class="px-4 py-3">{{ $draft->scenario?->name ?? $draft->scenario?->slug }}</td>
                        <td class="px-4 py-3">{{ $draft->revenue?->code }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $draft->document_origin_key }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $draft->value, 2, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ $draft->status }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('gnres.editor', ['draftId' => $draft->id]) }}" class="text-teal-700 hover:underline">Editar</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canCreateBatch ? 8 : 7 }}" class="px-4 py-6 text-center text-slate-500">Sem GNREs.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $drafts->links() }}
</div>
