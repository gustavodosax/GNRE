<x-layouts.auth title="Cadastro">
    <div class="space-y-4">
        <div>
            <h1 class="text-2xl font-semibold">Criar Conta</h1>
            <p class="text-sm text-slate-600">Inicie seu ambiente SaaS GNRE.</p>
        </div>

        @if ($errors->any())
            <div class="rounded border border-rose-300 bg-rose-50 px-3 py-2 text-sm text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('register.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="mb-1 block text-sm font-medium">Nome</label>
                <input name="name" required class="w-full rounded border-slate-300 text-sm" value="{{ old('name') }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">E-mail</label>
                <input name="email" type="email" required class="w-full rounded border-slate-300 text-sm" value="{{ old('email') }}">
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium">Senha</label>
                    <input name="password" type="password" required class="w-full rounded border-slate-300 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Confirmar Senha</label>
                    <input name="password_confirmation" type="password" required class="w-full rounded border-slate-300 text-sm">
                </div>
            </div>

            <hr>

            <div>
                <label class="mb-1 block text-sm font-medium">Razao Social da Empresa</label>
                <input name="company_name" required class="w-full rounded border-slate-300 text-sm" value="{{ old('company_name') }}">
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium">CNPJ/CPF</label>
                    <input name="company_document" required class="w-full rounded border-slate-300 text-sm" value="{{ old('company_document') }}">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">UF padrao</label>
                    <input name="company_uf" maxlength="2" class="w-full rounded border-slate-300 text-sm uppercase" value="{{ old('company_uf') }}">
                </div>
            </div>

            <button class="w-full rounded bg-teal-700 px-4 py-2 text-sm font-medium text-white hover:bg-teal-800">Criar conta</button>
        </form>

        <p class="text-center text-sm text-slate-600">
            Ja possui conta?
            <a href="{{ route('login') }}" class="text-teal-700 hover:underline">Entrar</a>
        </p>
    </div>
</x-layouts.auth>

