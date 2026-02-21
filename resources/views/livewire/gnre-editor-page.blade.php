<div class="space-y-4">
    @if (session('gnre_editor_message'))
        <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            {{ session('gnre_editor_message') }}
        </div>
    @endif

    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-semibold text-slate-900">Editor GNRE</h2>
            <p class="text-sm text-slate-600">Assistente + modo avancado com validacao por regra.</p>
        </div>
        @if ($draft)
            <span class="rounded bg-slate-200 px-2 py-1 text-xs font-medium">Rascunho #{{ $draft->id }} ({{ $draft->status }})</span>
        @endif
    </div>

    <div class="rounded-lg bg-white p-4 shadow">
        <div class="mb-3 flex items-center gap-2 text-xs">
            @for ($i = 1; $i <= 5; $i++)
                <button wire:click="$set('step', {{ $i }})" class="rounded px-3 py-1 {{ $step === $i ? 'bg-teal-700 text-white' : 'bg-slate-200 text-slate-700' }}">
                    Passo {{ $i }}
                </button>
            @endfor
        </div>

        @if ($step === 1)
            <div class="grid gap-3 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium">UF Favorecida</label>
                    <select wire:model.live="stateCode" class="w-full rounded border-slate-300 text-sm">
                        <option value="">Selecione</option>
                        @foreach ($states as $state)
                            <option value="{{ $state->code }}">{{ $state->code }} - {{ $state->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Cenario</label>
                    <select wire:model.live="scenarioSlug" class="w-full rounded border-slate-300 text-sm">
                        <option value="">Selecione</option>
                        @foreach ($scenarios as $scenario)
                            <option value="{{ $scenario->slug }}">{{ $scenario->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Receita</label>
                    <select wire:model.live="revenueCode" class="w-full rounded border-slate-300 text-sm">
                        <option value="">Sem receita fixa</option>
                        @foreach ($revenues as $revenue)
                            <option value="{{ $revenue->code }}">{{ $revenue->code }} - {{ $revenue->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endif

        @if ($step === 2)
            <div class="grid gap-3 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium">Tipo Documento Origem</label>
                    <select wire:model.live="documentOriginType" class="w-full rounded border-slate-300 text-sm">
                        <option value="NFe">NFe</option>
                        <option value="CTe">CTe</option>
                        <option value="Outros">Outros</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium">Chave 44</label>
                    <input wire:model.live="documentOriginKey" class="w-full rounded border-slate-300 text-sm font-mono" maxlength="44" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Periodo (AAAA-MM)</label>
                    <input wire:model.live="referencePeriod" class="w-full rounded border-slate-300 text-sm" placeholder="2026-02" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Vencimento</label>
                    <input wire:model.live="dueDate" type="date" class="w-full rounded border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Pagamento</label>
                    <input wire:model.live="paymentDate" type="date" class="w-full rounded border-slate-300 text-sm" />
                </div>
            </div>
        @endif

        @if ($step === 3)
            <div class="grid gap-3 md:grid-cols-4">
                <div>
                    <label class="mb-1 block text-sm font-medium">Tipo Valor</label>
                    <input wire:model.live="tipoValor" class="w-full rounded border-slate-300 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Valor</label>
                    <input wire:model.live="value" class="w-full rounded border-slate-300 text-sm" />
                </div>
            </div>
        @endif

        @if ($step === 4)
            <div class="grid gap-3 md:grid-cols-2">
                <div class="rounded border border-slate-200 p-3">
                    <h3 class="mb-2 text-sm font-semibold">Emitente</h3>
                    <div class="space-y-2">
                        <input wire:model.live="emitenteDocumento" placeholder="CNPJ/CPF" class="w-full rounded border-slate-300 text-sm" />
                        <input wire:model.live="emitenteRazao" placeholder="Razao" class="w-full rounded border-slate-300 text-sm" />
                        <input wire:model.live="emitenteIe" placeholder="IE" class="w-full rounded border-slate-300 text-sm" />
                        <input wire:model.live="emitenteUf" placeholder="UF" maxlength="2" class="w-full rounded border-slate-300 text-sm uppercase" />
                    </div>
                </div>
                <div class="rounded border border-slate-200 p-3">
                    <h3 class="mb-2 text-sm font-semibold">Destinatario/Tomador</h3>
                    <div class="space-y-2">
                        <input wire:model.live="destinatarioDocumento" placeholder="CNPJ/CPF" class="w-full rounded border-slate-300 text-sm" />
                        <input wire:model.live="destinatarioRazao" placeholder="Razao" class="w-full rounded border-slate-300 text-sm" />
                        <input wire:model.live="destinatarioIe" placeholder="IE" class="w-full rounded border-slate-300 text-sm" />
                        <input wire:model.live="destinatarioUf" placeholder="UF" maxlength="2" class="w-full rounded border-slate-300 text-sm uppercase" />
                    </div>
                </div>
            </div>
        @endif

        @if ($step === 5)
            <div class="space-y-3">
                <div>
                    <label class="mb-1 block text-sm font-medium">Extras JSON (modo avancado)</label>
                    <textarea wire:model.live="extrasJson" rows="8" class="w-full rounded border-slate-300 text-sm font-mono"></textarea>
                </div>
                @if ($uiSchema)
                    <div class="rounded border border-slate-200 bg-slate-50 p-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Schema da regra ativa</p>
                        <pre class="mt-2 overflow-auto text-xs text-slate-700">{{ json_encode($uiSchema, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                @endif
            </div>
        @endif

        <div class="mt-4 flex items-center justify-between">
            <button wire:click="prevStep" class="rounded bg-slate-200 px-3 py-2 text-xs hover:bg-slate-300">Anterior</button>
            <button wire:click="nextStep" class="rounded bg-slate-200 px-3 py-2 text-xs hover:bg-slate-300">Proximo</button>
        </div>
    </div>

    @if (count($validationErrors))
        <div class="rounded-lg border border-rose-300 bg-rose-50 p-4">
            <h3 class="mb-2 text-sm font-semibold text-rose-800">Erros de validacao</h3>
            <ul class="space-y-1 text-sm text-rose-700">
                @foreach ($validationErrors as $error)
                    <li><strong>{{ $error['field'] }}:</strong> {{ $error['message'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex flex-wrap gap-2">
        <button wire:click="saveDraft" class="rounded bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
            Salvar rascunho
        </button>
        <button wire:click="validateWithRuleEngine" class="rounded bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700">
            Validar
        </button>
        <button wire:click="generateXml" class="rounded bg-teal-700 px-4 py-2 text-sm font-medium text-white hover:bg-teal-800">
            Gerar XML
        </button>
        <a href="{{ route('gnres.index') }}" class="rounded bg-slate-200 px-4 py-2 text-sm hover:bg-slate-300">Voltar</a>
    </div>
</div>

