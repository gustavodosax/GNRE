<div class="space-y-5" x-data="{ showImport: false, showCadastros: false }">
    {{-- HEADER --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-semibold text-slate-900">Regras GNRE</h2>
            <p class="text-sm text-slate-500">Configure como o XML GNRE é gerado para cada UF, cenário e receita.</p>
        </div>
        <div class="flex gap-2">
            <button type="button" @click="showCadastros = !showCadastros"
                class="rounded border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                ⚙️ Cadastros Aux.
            </button>
            <button type="button" @click="showImport = !showImport"
                class="rounded border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                📥 Importar JSON
            </button>
            <button type="button" wire:click="openNewForm"
                class="rounded bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-emerald-700">
                + Nova Regra
            </button>
        </div>
    </div>

    {{-- MENSAGEM --}}
    @if (session('rules_message'))
        <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('rules_message') }}
        </div>
    @endif

    {{-- IMPORTAR PACOTE JSON (colapsável) --}}
    <div x-show="showImport" x-cloak class="rounded-lg bg-white p-4 shadow">
        <form wire:submit="importRulePackage" class="space-y-3">
            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600">Importar Pacote de Regras (JSON)</label>
            <textarea wire:model="packageJson" rows="5" class="w-full rounded border-slate-300 font-mono text-xs"
                placeholder='{"name":"pacote","version":"2026.02","rules":[...]} ou [{...}] ou {...}'></textarea>
            @error('packageJson') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
            <button type="submit" class="rounded bg-teal-700 px-4 py-2 text-xs font-medium text-white hover:bg-teal-800">Importar</button>
        </form>
    </div>

    {{-- CADASTROS AUXILIARES (colapsável) --}}
    <div x-show="showCadastros" x-cloak class="grid gap-4 lg:grid-cols-2">
        <form wire:submit="createRevenue" class="space-y-2 rounded-lg bg-white p-4 shadow">
            <h3 class="text-sm font-semibold text-slate-800">Cadastrar Receita</h3>
            <div class="grid gap-2 md:grid-cols-2">
                <input wire:model="newRevenueCode" placeholder="Código (ex: 100102)" class="rounded border-slate-300 text-sm">
                <input wire:model="newRevenueName" placeholder="Nome (ex: ICMS DIFAL)" class="rounded border-slate-300 text-sm">
            </div>
            @error('newRevenueCode') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
            <button class="rounded bg-slate-800 px-3 py-2 text-xs font-medium text-white hover:bg-slate-700">Salvar</button>
        </form>

        <form wire:submit="createScenario" class="space-y-2 rounded-lg bg-white p-4 shadow">
            <h3 class="text-sm font-semibold text-slate-800">Cadastrar Cenário</h3>
            <div class="grid gap-2 md:grid-cols-2">
                <input wire:model="newScenarioSlug" placeholder="Slug (ex: cte)" class="rounded border-slate-300 text-sm">
                <input wire:model="newScenarioName" placeholder="Nome (ex: CT-e DIFAL)" class="rounded border-slate-300 text-sm">
            </div>
            @error('newScenarioSlug') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
            <button class="rounded bg-slate-800 px-3 py-2 text-xs font-medium text-white hover:bg-slate-700">Salvar</button>
        </form>
    </div>

    {{-- TEMPLATES --}}
    @if ($showForm && !$editingRuleId)
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
            <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-amber-700">Templates — Clique para preen&shy;cher o formulário</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($ruleTemplates as $tplKey => $tpl)
                    <button type="button" wire:click="loadTemplate('{{ $tplKey }}')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-white px-3 py-2 text-xs font-medium text-amber-900 shadow-sm hover:bg-amber-100 hover:shadow transition"
                        title="{{ $tpl['description'] }}">
                        <span>{{ $tpl['icon'] }}</span>
                        {{ $tpl['label'] }}
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- FORMULÁRIO CRIAR / EDITAR --}}
    @if ($showForm)
        <form wire:submit="saveRule" class="space-y-5 rounded-lg border-2 border-emerald-200 bg-white p-5 shadow-lg">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold text-slate-900">
                    {{ $editingRuleId ? "✏️ Editando Regra #{$editingRuleId}" : '➕ Nova Regra' }}
                </h3>
                <button type="button" wire:click="closeForm" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
            </div>

            {{-- Seção 1: Config Básica --}}
            <fieldset class="rounded-lg border border-slate-200 p-4 space-y-3">
                <legend class="text-xs font-semibold uppercase tracking-wider text-slate-600 px-2">1. Configuração Básica</legend>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">UF (Estado)</label>
                        <select wire:model="formUf" class="w-full rounded border-slate-300 text-sm">
                            <option value="">Selecione...</option>
                            @foreach ($states as $st)
                                <option value="{{ $st->code }}">{{ $st->code }} - {{ $st->name }}</option>
                            @endforeach
                        </select>
                        @error('formUf') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Cenário</label>
                        <select wire:model="formScenario" class="w-full rounded border-slate-300 text-sm">
                            <option value="">Selecione...</option>
                            @foreach ($scenarios as $sc)
                                <option value="{{ $sc->slug }}">{{ $sc->name }}</option>
                            @endforeach
                        </select>
                        @error('formScenario') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Receita</label>
                        <select wire:model="formRevenue" class="w-full rounded border-slate-300 text-sm">
                            <option value="">Nenhuma (geral)</option>
                            @foreach ($revenues as $rev)
                                <option value="{{ $rev->code }}">{{ $rev->code }} - {{ $rev->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Tipo Doc. Origem</label>
                        <select wire:model="formSourceDocType" class="w-full rounded border-slate-300 text-sm">
                            <option value="CTe">CTe</option>
                            <option value="NFe">NFe</option>
                            <option value="Outros">Outros</option>
                        </select>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Código da Regra</label>
                        <input wire:model="formRuleCode" class="w-full rounded border-slate-300 text-sm" placeholder="Ex: BA_100102_CTE_DOC23">
                        @error('formRuleCode') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Versão</label>
                        <input wire:model="formVersion" class="w-full rounded border-slate-300 text-sm" placeholder="2.00.0">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Prioridade</label>
                        <input wire:model="formPriority" type="number" min="1" max="255" class="w-full rounded border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Tipo de Valor</label>
                        <select wire:model="formAllowedTipoValor" class="w-full rounded border-slate-300 text-sm">
                            @foreach ($valorTypes as $vt)
                                <option value="{{ $vt['code'] }}">{{ $vt['code'] }} — {{ $vt['name'] }}</option>
                            @endforeach
                        </select>
                        <p class="mt-0.5 text-xs text-slate-400">Para múltiplos, separe por vírgula.</p>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Válido de</label>
                        <input wire:model="formValidFrom" type="date" class="w-full rounded border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Válido até (opcional)</label>
                        <input wire:model="formValidTo" type="date" class="w-full rounded border-slate-300 text-sm">
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 text-sm">
                            <input wire:model="formIsActive" type="checkbox" class="rounded border-slate-300 text-emerald-600">
                            Regra Ativa
                        </label>
                    </div>
                </div>
            </fieldset>

            {{-- Seção 2: Validações de Campos --}}
            <fieldset class="rounded-lg border border-slate-200 p-4 space-y-3">
                <legend class="text-xs font-semibold uppercase tracking-wider text-slate-600 px-2">2. Validações de Campos</legend>
                <p class="text-xs text-slate-500">Defina quais campos são obrigatórios e suas regras de validação.</p>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-slate-500">
                                <th class="py-2 pr-2">Campo</th>
                                <th class="py-2 pr-2 text-center">Obrigatório</th>
                                <th class="py-2 pr-2">Tipo</th>
                                <th class="py-2 pr-2">Regex</th>
                                <th class="py-2 pr-2">Tamanho</th>
                                <th class="py-2 pr-2">Mín</th>
                                <th class="py-2 pr-2">Máx</th>
                                <th class="py-2"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($formValidationRows as $idx => $row)
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 pr-1">
                                        <input wire:model="formValidationRows.{{ $idx }}.field"
                                            class="w-full rounded border-slate-300 text-xs" placeholder="document_origin_key"
                                            list="knownFields">
                                    </td>
                                    <td class="py-1.5 pr-1 text-center">
                                        <input wire:model="formValidationRows.{{ $idx }}.required" type="checkbox"
                                            class="rounded border-slate-300 text-emerald-600">
                                    </td>
                                    <td class="py-1.5 pr-1">
                                        <select wire:model="formValidationRows.{{ $idx }}.type"
                                            class="w-full rounded border-slate-300 text-xs">
                                            <option value="">—</option>
                                            <option value="numeric">Numérico</option>
                                            <option value="string">Texto</option>
                                            <option value="date">Data</option>
                                        </select>
                                    </td>
                                    <td class="py-1.5 pr-1">
                                        <input wire:model="formValidationRows.{{ $idx }}.regex"
                                            class="w-full rounded border-slate-300 text-xs font-mono" placeholder="^\d{44}$">
                                    </td>
                                    <td class="py-1.5 pr-1">
                                        <input wire:model="formValidationRows.{{ $idx }}.length" type="number" min="0"
                                            class="w-20 rounded border-slate-300 text-xs">
                                    </td>
                                    <td class="py-1.5 pr-1">
                                        <input wire:model="formValidationRows.{{ $idx }}.min"
                                            class="w-20 rounded border-slate-300 text-xs" placeholder="0.01">
                                    </td>
                                    <td class="py-1.5 pr-1">
                                        <input wire:model="formValidationRows.{{ $idx }}.max"
                                            class="w-20 rounded border-slate-300 text-xs">
                                    </td>
                                    <td class="py-1.5">
                                        <button type="button" wire:click="removeValidationRow({{ $idx }})"
                                            class="text-rose-400 hover:text-rose-600" title="Remover">✕</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <datalist id="knownFields">
                    @foreach ($fieldLabels as $fieldKey => $fieldLabel)
                        <option value="{{ $fieldKey }}">{{ $fieldLabel }}</option>
                    @endforeach
                </datalist>

                <button type="button" wire:click="addValidationRow"
                    class="rounded border border-dashed border-slate-300 px-3 py-1.5 text-xs text-slate-500 hover:border-slate-400 hover:text-slate-700">
                    + Adicionar campo
                </button>
            </fieldset>

            {{-- Seção 3: Mapeamento Prefill --}}
            <fieldset class="rounded-lg border border-slate-200 p-4 space-y-3">
                <legend class="text-xs font-semibold uppercase tracking-wider text-slate-600 px-2">3. Mapeamento Prefill (Campo → Origem)</legend>
                <p class="text-xs text-slate-500">Define de onde cada campo extra é preenchido automaticamente ao importar um CT-e/NF-e.</p>

                @foreach ($formPrefillRows as $idx => $row)
                    <div class="flex items-center gap-2">
                        <input wire:model="formPrefillRows.{{ $idx }}.field"
                            class="w-1/3 rounded border-slate-300 text-xs" placeholder="Campo (ex: chaveDocumento)">
                        <span class="text-slate-400">→</span>
                        <input wire:model="formPrefillRows.{{ $idx }}.path"
                            class="flex-1 rounded border-slate-300 text-xs" placeholder="Origem no CT-e (ex: document_key)">
                        <button type="button" wire:click="removePrefillRow({{ $idx }})"
                            class="text-rose-400 hover:text-rose-600" title="Remover">✕</button>
                    </div>
                @endforeach

                <button type="button" wire:click="addPrefillRow"
                    class="rounded border border-dashed border-slate-300 px-3 py-1.5 text-xs text-slate-500 hover:border-slate-400 hover:text-slate-700">
                    + Adicionar mapeamento
                </button>
            </fieldset>

            {{-- Seção 4: Campos Extras --}}
            <fieldset class="rounded-lg border border-slate-200 p-4 space-y-3">
                <legend class="text-xs font-semibold uppercase tracking-wider text-slate-600 px-2">4. Campos Extras do XML</legend>
                <p class="text-xs text-slate-500">Campos adicionais no XML GNRE que este estado exige.</p>

                @foreach ($formExtraFieldRows as $idx => $row)
                    <div class="flex items-center gap-2">
                        <input wire:model="formExtraFieldRows.{{ $idx }}.name"
                            class="w-1/4 rounded border-slate-300 text-xs" placeholder="Nome (chaveDocumento)">
                        <input wire:model="formExtraFieldRows.{{ $idx }}.label"
                            class="w-1/4 rounded border-slate-300 text-xs" placeholder="Label (Chave CT-e)">
                        <select wire:model="formExtraFieldRows.{{ $idx }}.type"
                            class="rounded border-slate-300 text-xs">
                            <option value="string">Texto</option>
                            <option value="numeric">Numérico</option>
                            <option value="date">Data</option>
                        </select>
                        <label class="inline-flex items-center gap-1 text-xs text-slate-600">
                            <input wire:model="formExtraFieldRows.{{ $idx }}.required" type="checkbox"
                                class="rounded border-slate-300 text-emerald-600">
                            Obrig.
                        </label>
                        <button type="button" wire:click="removeExtraFieldRow({{ $idx }})"
                            class="text-rose-400 hover:text-rose-600" title="Remover">✕</button>
                    </div>
                @endforeach

                <button type="button" wire:click="addExtraFieldRow"
                    class="rounded border border-dashed border-slate-300 px-3 py-1.5 text-xs text-slate-500 hover:border-slate-400 hover:text-slate-700">
                    + Adicionar campo extra
                </button>
            </fieldset>

            {{-- Seção 5: Flags / JSON Avançado --}}
            <fieldset class="rounded-lg border border-slate-200 p-4 space-y-3" x-data="{ showFlags: false }">
                <legend class="text-xs font-semibold uppercase tracking-wider text-slate-600 px-2">5. Flags / Opções Avançadas</legend>
                <button type="button" @click="showFlags = !showFlags"
                    class="text-xs text-indigo-600 hover:text-indigo-800">
                    <span x-text="showFlags ? '▼ Ocultar JSON' : '▶ Mostrar JSON de flags'"></span>
                </button>
                <div x-show="showFlags" x-cloak>
                    <textarea wire:model="formFlagsJson" rows="4"
                        class="w-full rounded border-slate-300 font-mono text-xs"
                        placeholder='{"documento_origem_tipo": 23, "receita": "100102"}'></textarea>
                    <p class="mt-1 text-xs text-slate-400">JSON com flags extras que o motor de regras usa na geração do XML.</p>
                </div>
            </fieldset>

            {{-- AÇÕES DO FORMULÁRIO --}}
            <div class="flex items-center gap-3 pt-2">
                <button type="submit"
                    class="rounded bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-emerald-700">
                    {{ $editingRuleId ? '💾 Salvar Alterações' : '✅ Cadastrar Regra' }}
                </button>
                <button type="button" wire:click="closeForm"
                    class="rounded border border-slate-300 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">
                    Cancelar
                </button>
            </div>
        </form>
    @endif

    {{-- FILTROS --}}
    <div class="flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow">
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-600">Filtrar UF</label>
            <select wire:model.live="filterUf" class="rounded border-slate-300 text-sm">
                <option value="">Todas</option>
                @foreach ($states as $st)
                    <option value="{{ $st->code }}">{{ $st->code }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-600">Cenário</label>
            <select wire:model.live="filterScenario" class="rounded border-slate-300 text-sm">
                <option value="">Todos</option>
                @foreach ($scenarios as $sc)
                    <option value="{{ $sc->slug }}">{{ $sc->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-600">Tipo Doc.</label>
            <select wire:model.live="filterSourceDocType" class="rounded border-slate-300 text-sm">
                <option value="">Todos</option>
                <option value="CTe">CTe</option>
                <option value="NFe">NFe</option>
                <option value="Outros">Outros</option>
            </select>
        </div>
    </div>

    {{-- TABELA DE REGRAS --}}
    <div class="overflow-hidden rounded-lg bg-white shadow">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-200 bg-slate-50">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <th class="px-4 py-3">Código</th>
                    <th class="px-4 py-3">UF</th>
                    <th class="px-4 py-3">Cenário</th>
                    <th class="px-4 py-3">Receita</th>
                    <th class="px-4 py-3">Doc.</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-center">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rules as $rule)
                    <tr class="hover:bg-slate-50 transition {{ !$rule->is_active ? 'opacity-50' : '' }}">
                        <td class="px-4 py-3">
                            <button type="button" wire:click="toggleExpand({{ $rule->id }})"
                                class="text-left text-sm font-medium text-indigo-700 hover:text-indigo-900 hover:underline"
                                title="Clique para ver detalhes">
                                {{ $rule->rule_code }}
                            </button>
                            <span class="block text-xs text-slate-400">v{{ $rule->version }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded bg-slate-200 px-2 py-0.5 text-xs font-bold text-slate-700">
                                {{ $rule->state?->code ?? '—' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $rule->scenario?->name ?? $rule->scenario?->slug ?? '—' }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $rule->revenue?->code ?? '—' }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $rule->source_doc_type ?? '—' }}</td>
                        <td class="px-4 py-3 text-center">
                            @if ($rule->is_active)
                                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Ativa</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-500">Inativa</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-center gap-1">
                                <button type="button" wire:click="editRule({{ $rule->id }})"
                                    class="rounded p-1.5 text-slate-400 hover:bg-indigo-50 hover:text-indigo-600" title="Editar">
                                    ✏️
                                </button>
                                <button type="button" wire:click="duplicateRule({{ $rule->id }})"
                                    class="rounded p-1.5 text-slate-400 hover:bg-amber-50 hover:text-amber-600" title="Duplicar">
                                    📋
                                </button>
                                <button type="button" wire:click="toggleRule({{ $rule->id }})"
                                    class="rounded p-1.5 text-slate-400 hover:bg-emerald-50 hover:text-emerald-600"
                                    title="{{ $rule->is_active ? 'Desativar' : 'Ativar' }}">
                                    {{ $rule->is_active ? '⏸️' : '▶️' }}
                                </button>
                                <button type="button" wire:click="confirmDelete({{ $rule->id }})"
                                    class="rounded p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Excluir">
                                    🗑️
                                </button>
                            </div>
                        </td>
                    </tr>

                    {{-- DETALHES EXPANDIDOS --}}
                    @if ($expandedRuleId === $rule->id)
                        <tr class="bg-slate-50">
                            <td colspan="7" class="px-6 py-4">
                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    <div>
                                        <h4 class="mb-1 text-xs font-semibold uppercase text-slate-500">Campos Obrigatórios</h4>
                                        @if (is_array($rule->required_fields) && count($rule->required_fields))
                                            <ul class="space-y-0.5 text-xs text-slate-700">
                                                @foreach ($rule->required_fields as $field)
                                                    <li class="flex items-center gap-1">
                                                        <span class="text-emerald-500">✓</span>
                                                        {{ $fieldLabels[$field] ?? $field }}
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <p class="text-xs text-slate-400">Nenhum</p>
                                        @endif
                                    </div>

                                    <div>
                                        <h4 class="mb-1 text-xs font-semibold uppercase text-slate-500">Mapeamento Prefill</h4>
                                        @if (is_array($rule->prefill_map) && count($rule->prefill_map))
                                            <ul class="space-y-0.5 text-xs text-slate-700">
                                                @foreach ($rule->prefill_map as $field => $path)
                                                    <li><span class="font-mono text-indigo-600">{{ $field }}</span> ← {{ $path }}</li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <p class="text-xs text-slate-400">Nenhum</p>
                                        @endif
                                    </div>

                                    <div>
                                        <h4 class="mb-1 text-xs font-semibold uppercase text-slate-500">Flags & Tipo Valor</h4>
                                        <p class="text-xs text-slate-700">
                                            <span class="font-medium">Tipo Valor:</span>
                                            {{ is_array($rule->allowed_tipo_valor) ? implode(', ', $rule->allowed_tipo_valor) : ($rule->allowed_tipo_valor ?? '—') }}
                                        </p>

                                        @if (is_array($rule->flags) && count($rule->flags))
                                            <div class="mt-1 space-y-0.5 text-xs text-slate-700">
                                                @foreach ($rule->flags as $fk => $fv)
                                                    <p><span class="font-mono text-indigo-600">{{ $fk }}</span>: {{ is_bool($fv) ? ($fv ? 'sim' : 'não') : $fv }}</p>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    <div>
                                        <h4 class="mb-1 text-xs font-semibold uppercase text-slate-500">Validade</h4>
                                        <p class="text-xs text-slate-700">
                                            De {{ optional($rule->valid_from)?->format('d/m/Y') ?? '—' }}
                                            {{ $rule->valid_to ? 'até ' . $rule->valid_to->format('d/m/Y') : '(sem fim)' }}
                                        </p>
                                        <p class="text-xs text-slate-500">Prioridade: {{ $rule->priority }}</p>
                                    </div>

                                    @if (is_array($rule->validation_rules) && !empty(Arr::get($rule->validation_rules, 'fields')))
                                        <div class="sm:col-span-2">
                                            <h4 class="mb-1 text-xs font-semibold uppercase text-slate-500">Regras de Validação</h4>
                                            <div class="overflow-x-auto rounded border border-slate-200">
                                                <table class="w-full text-xs">
                                                    <thead class="bg-slate-100">
                                                        <tr class="text-left text-slate-500">
                                                            <th class="px-2 py-1">Campo</th>
                                                            <th class="px-2 py-1">Tipo</th>
                                                            <th class="px-2 py-1">Regex</th>
                                                            <th class="px-2 py-1">Tamanho</th>
                                                            <th class="px-2 py-1">Mín/Máx</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach (Arr::get($rule->validation_rules, 'fields', []) as $vf => $vr)
                                                            <tr class="border-t border-slate-100">
                                                                <td class="px-2 py-1 font-mono text-indigo-700">{{ $vf }}</td>
                                                                <td class="px-2 py-1">{{ $vr['type'] ?? '—' }}</td>
                                                                <td class="px-2 py-1 font-mono">{{ $vr['regex'] ?? '—' }}</td>
                                                                <td class="px-2 py-1">{{ $vr['length'] ?? '—' }}</td>
                                                                <td class="px-2 py-1">
                                                                    {{ isset($vr['min']) ? "mín:{$vr['min']}" : '' }}
                                                                    {{ isset($vr['max']) ? "máx:{$vr['max']}" : '' }}
                                                                    {{ !isset($vr['min']) && !isset($vr['max']) ? '—' : '' }}
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                            Nenhuma regra cadastrada. Clique em <strong>+ Nova Regra</strong> para começar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="border-t border-slate-200 px-4 py-3">
            {{ $rules->links() }}
        </div>
    </div>

    {{-- MODAL DE CONFIRMAÇÃO DE EXCLUSÃO --}}
    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40"
             wire:click.self="cancelDelete">
            <div class="w-full max-w-sm rounded-lg bg-white p-6 shadow-xl">
                <h3 class="text-lg font-semibold text-slate-900">Confirmar Exclusão</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Tem certeza que deseja excluir a regra <strong>#{{ $confirmingDeleteId }}</strong>?
                    Esta ação não pode ser desfeita.
                </p>
                <div class="mt-5 flex justify-end gap-3">
                    <button type="button" wire:click="cancelDelete"
                        class="rounded border border-slate-300 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">
                        Cancelar
                    </button>
                    <button type="button" wire:click="deleteRule"
                        class="rounded bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">
                        Excluir
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
