<div class="space-y-4">
    @if (session('user_message'))
        <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            {{ session('user_message') }}
        </div>
    @endif

    <div>
        <h2 class="text-2xl font-semibold text-slate-900">Usuarios</h2>
        <p class="text-sm text-slate-600">Administracao de acesso por empresa.</p>
    </div>

    <form wire:submit="createUser" class="grid gap-3 rounded-lg bg-white p-4 shadow md:grid-cols-5">
        <input wire:model="name" placeholder="Nome" class="rounded border-slate-300 text-sm">
        <input wire:model="email" type="email" placeholder="E-mail" class="rounded border-slate-300 text-sm">
        <input wire:model="password" type="password" placeholder="Senha" class="rounded border-slate-300 text-sm">
        <select wire:model="companyId" class="rounded border-slate-300 text-sm">
            @foreach ($companies as $company)
                <option value="{{ $company->id }}">{{ $company->legal_name }}</option>
            @endforeach
        </select>
        <select wire:model="role" class="rounded border-slate-300 text-sm">
            <option value="admin">Admin</option>
            <option value="operator">Operador</option>
            <option value="reader">Leitor</option>
        </select>
        <button class="rounded bg-teal-700 px-4 py-2 text-sm font-medium text-white hover:bg-teal-800 md:col-span-5">Criar usuario</button>
        @error('email') <p class="text-sm text-rose-600 md:col-span-5">{{ $message }}</p> @enderror
    </form>

    <div class="overflow-hidden rounded-lg bg-white shadow">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-3">Nome</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Empresas</th>
                    <th class="px-4 py-3">Empresa ativa</th>
                    <th class="px-4 py-3">Papel</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr class="border-t">
                        <td class="px-4 py-3">{{ $user->name }}</td>
                        <td class="px-4 py-3">{{ $user->email }}</td>
                        <td class="px-4 py-3">
                            {{ $user->companies->pluck('legal_name')->join(', ') ?: '-' }}
                        </td>
                        <td class="px-4 py-3">{{ $user->currentCompany?->legal_name ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $user->roleAtCurrentCompany() ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
