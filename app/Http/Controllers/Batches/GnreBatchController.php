<?php

namespace App\Http\Controllers\Batches;

use App\Http\Controllers\Controller;
use App\Models\GnreBatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GnreBatchController extends Controller
{
    public function download(GnreBatch $batch): StreamedResponse|RedirectResponse
    {
        $user = request()->user();
        if (! $user || ! $user->companies()->where('companies.id', $batch->company_id)->exists()) {
            abort(403);
        }

        $disk = (string) ($batch->zip_storage_disk ?? 'private');
        $path = (string) ($batch->zip_storage_path ?? '');

        if ($path === '' || ! Storage::disk($disk)->exists($path)) {
            return back()->with('batch_message', 'Arquivo do lote ainda nao foi gerado.');
        }

        return Storage::disk($disk)->download($path);
    }
}
