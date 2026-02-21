<x-layouts.auth title="Login">
    <div class="space-y-4">
        <div>
            <h1 class="text-2xl font-semibold">Entrar</h1>
            <p class="text-sm text-slate-600">Acesse seu ambiente GNRE.</p>
        </div>

        @if ($errors->any())
            <div class="rounded border border-rose-300 bg-rose-50 px-3 py-2 text-sm text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="mb-1 block text-sm font-medium">E-mail</label>
                <input name="email" type="email" required class="w-full rounded border-slate-300 text-sm" value="{{ old('email') }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Senha</label>
                <input name="password" type="password" required class="w-full rounded border-slate-300 text-sm">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input name="remember" type="checkbox" class="rounded border-slate-300">
                Lembrar de mim
            </label>
            <button class="w-full rounded bg-teal-700 px-4 py-2 text-sm font-medium text-white hover:bg-teal-800">Entrar</button>
        </form>

        <p class="text-center text-sm text-slate-600">
            Nao tem conta?
            <a href="{{ route('register') }}" class="text-teal-700 hover:underline">Criar conta</a>
        </p>
    </div>
</x-layouts.auth>

