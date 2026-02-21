<?php

namespace App\Http\Controllers\Documents;

use App\Http\Controllers\Controller;
use App\Models\ImportedDocument;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;

class ImportedDocumentController extends Controller
{
    public function showXml(ImportedDocument $document): View
    {
        $user = request()->user();
        if (! $user || ! $user->companies()->where('companies.id', $document->company_id)->exists()) {
            abort(403);
        }

        $xml = Storage::disk((string) $document->xml_storage_disk)->exists((string) $document->xml_storage_path)
            ? Storage::disk((string) $document->xml_storage_disk)->get((string) $document->xml_storage_path)
            : 'XML nao encontrado no storage.';

        return view('documents.show-xml', [
            'document' => $document,
            'xml' => $xml,
        ]);
    }
}
