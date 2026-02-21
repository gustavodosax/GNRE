<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>XML Documento {{ $document->document_key }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 p-6 text-slate-900">
    <div class="mx-auto max-w-6xl space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold">XML Importado</h1>
                <p class="text-sm text-slate-600">{{ $document->doc_type }} - {{ $document->document_key }}</p>
            </div>
            <a href="{{ route('documents.index') }}" class="rounded bg-slate-800 px-4 py-2 text-sm text-white hover:bg-slate-700">
                Voltar
            </a>
        </div>

        <pre class="overflow-auto rounded-lg bg-slate-900 p-4 text-xs text-slate-100">{{ $xml }}</pre>
    </div>
</body>
</html>

