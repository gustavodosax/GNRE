<div class="space-y-4">
    @if (session('company_message'))
        <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            {{ session('company_message') }}
        </div>
    @endif

    <div>
        <h2 class="text-2xl font-semibold text-slate-900">Empresas</h2>
        <p class="text-sm text-slate-600">Base multiempresa do tenant.</p>
    </div>

    <form wire:submit="createCompany" class="grid gap-3 rounded-lg bg-white p-4 shadow md:grid-cols-5">
        <input wire:model="legalName" placeholder="Razao social" class="rounded border-slate-300 text-sm">
        <input wire:model="tradeName" placeholder="Nome fantasia" class="rounded border-slate-300 text-sm">
        <input wire:model="document" placeholder="CNPJ/CPF" class="rounded border-slate-300 text-sm">
        <input wire:model="defaultUf" placeholder="UF" maxlength="2" class="rounded border-slate-300 text-sm uppercase">
        <button class="rounded bg-teal-700 px-4 py-2 text-sm font-medium text-white hover:bg-teal-800">Cadastrar</button>
        @error('legalName') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
        @error('document') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
    </form>

    <div class="overflow-hidden rounded-lg bg-white shadow">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-3">Razao Social</th>
                    <th class="px-4 py-3">Documento</th>
                    <th class="px-4 py-3">UF</th>
                    <th class="px-4 py-3">Usuarios</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($companies as $company)
                    <tr class="border-t">
                        <td class="px-4 py-3">{{ $company->legal_name }}</td>
                        <td class="px-4 py-3">{{ $company->document }}</td>
                        <td class="px-4 py-3">{{ $company->default_uf }}</td>
                        <td class="px-4 py-3">{{ $company->users_count }}</td>
                        <td class="px-4 py-3">{{ $company->is_active ? 'Ativa' : 'Inativa' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
