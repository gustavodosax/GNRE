<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'GNRE SaaS' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-100 text-slate-800">
    <div class="flex min-h-screen">
        <aside class="w-64 bg-slate-900 text-slate-100">
            <div class="border-b border-slate-700 px-6 py-5">
                <p class="text-xs uppercase tracking-wider text-slate-400">GNRE SaaS</p>
                <h1 class="mt-1 text-lg font-semibold">Painel Operacional</h1>
            </div>

            <nav class="space-y-1 p-3 text-sm">
                <a class="block rounded px-3 py-2 hover:bg-slate-800" href="{{ route('dashboard') }}">Dashboard</a>
                <a class="block rounded px-3 py-2 hover:bg-slate-800" href="{{ route('documents.index') }}">Documentos Importados</a>
                <a class="block rounded px-3 py-2 hover:bg-slate-800" href="{{ route('gnres.index') }}">GNREs</a>
                <a class="block rounded px-3 py-2 hover:bg-slate-800" href="{{ route('batches.index') }}">Lotes</a>
                @if (auth()->check() && auth()->user()->hasRoleAtCurrentCompany('admin'))
                    <a class="block rounded px-3 py-2 hover:bg-slate-800" href="{{ route('companies.index') }}">Empresas</a>
                    <a class="block rounded px-3 py-2 hover:bg-slate-800" href="{{ route('users.index') }}">Usuarios</a>
                    <a class="block rounded px-3 py-2 hover:bg-slate-800" href="{{ route('rules.index') }}">Regras</a>
                @endif
            </nav>
        </aside>

        <main class="flex-1">
            <header class="flex items-center justify-between border-b bg-white px-6 py-3">
                <div class="text-sm text-slate-600">
                    @if (auth()->check())
                        Perfil: <span class="font-semibold">{{ auth()->user()->roleAtCurrentCompany() ?? '-' }}</span>
                    @endif
                </div>
                @if (auth()->check())
                    <div class="flex items-center gap-3">
                        <form method="POST" action="{{ route('company.switch') }}" class="flex items-center gap-2">
                            @csrf
                            <select name="company_id" class="rounded border-slate-300 text-xs">
                                @foreach (auth()->user()->companies as $company)
                                    <option value="{{ $company->id }}" @selected(auth()->user()->current_company_id === $company->id)>
                                        {{ $company->legal_name }}
                                    </option>
                                @endforeach
                            </select>
                            <button class="rounded bg-slate-200 px-2 py-1 text-xs hover:bg-slate-300">Trocar</button>
                        </form>

                        <span class="text-sm">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="rounded bg-slate-800 px-3 py-1 text-xs text-white hover:bg-slate-700">Sair</button>
                        </form>
                    </div>
                @endif
            </header>

            <section class="p-6">
            {{ $slot }}
            </section>
        </main>
    </div>

    @livewireScripts
</body>
</html>
