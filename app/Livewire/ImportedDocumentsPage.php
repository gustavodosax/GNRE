<?php

namespace App\Livewire;

use App\Jobs\ProcessDocumentImportBatchJob;
use App\Models\Company;
use App\Models\DocumentImportBatch;
use App\Models\ImportedDocument;
use App\Services\Gnre\DocumentGnreSuggestionService;
use App\Services\Gnre\GnreDraftBuilder;
use App\Services\Import\DocumentImportProcessor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Throwable;

class ImportedDocumentsPage extends Component
{
    use WithFileUploads;
    use WithPagination;

    public ?int $companyId = null;

    public ?string $docType = null;

    public ?string $uf = null;

    public ?string $status = null;

    public ?string $periodFrom = null;

    public ?string $periodTo = null;

    public ?string $emitente = null;

    public ?int $selectedDocumentId = null;

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $suggestions = [];

    /**
     * @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile>
     */
    public array $uploads = [];

    public function mount(): void
    {
        $this->companyId = Auth::user()?->current_company_id ?? Company::query()->value('id');
    }

    public function importFiles(): void
    {
        $this->authorizeOperator();

        $validated = $this->validate([
            'companyId' => ['required', 'exists:companies,id'],
            'uploads' => ['required', 'array', 'min:1'],
            'uploads.*' => ['required', 'file', 'max:51200', 'mimes:xml,zip'],
        ]);

        $created = 0;
        $skipped = 0;

        foreach ($validated['uploads'] as $uploadedFile) {
            /** @var UploadedFile $uploadedFile */
            $fileHash = hash_file('sha256', (string) $uploadedFile->getRealPath());

            $existingBatchInFlight = DocumentImportBatch::query()
                ->where('company_id', $this->companyId)
                ->where('file_hash', $fileHash)
                ->whereIn('status', ['received', 'processing'])
                ->first();

            if ($existingBatchInFlight) {
                $skipped++;

                continue;
            }

            $storagePath = $uploadedFile->store("imports/{$this->companyId}/incoming", 'private');

            $batch = DocumentImportBatch::query()->create([
                'company_id' => $this->companyId,
                'file_hash' => $fileHash,
                'uploaded_by_user_id' => null,
                'source_filename' => $uploadedFile->getClientOriginalName(),
                'storage_disk' => 'private',
                'storage_path' => $storagePath,
                'status' => 'received',
                'received_at' => now(),
                'metadata' => [
                    'mime' => $uploadedFile->getMimeType(),
                    'size' => $uploadedFile->getSize(),
                ],
            ]);

            ProcessDocumentImportBatchJob::dispatch($batch->id)->onQueue('imports');
            $created++;
        }

        $this->uploads = [];
        $this->resetPage();

        session()->flash('import_message', "Arquivos recebidos: {$created}. Duplicados ignorados: {$skipped}.");
    }

    public function processPendingNow(): void
    {
        $this->authorizeOperator();

        $pending = DocumentImportBatch::query()
            ->where('company_id', $this->companyId)
            ->whereIn('status', ['received', 'processing'])
            ->orderBy('id')
            ->get();

        if ($pending->isEmpty()) {
            session()->flash('import_message', 'Nao ha lotes pendentes para processar.');

            return;
        }

        $processor = app(DocumentImportProcessor::class);
        $processed = 0;
        $errors = 0;

        foreach ($pending as $batch) {
            try {
                $processor->processBatch($batch);
                $processed++;
            } catch (Throwable $e) {
                $errors++;

                $batch->forceFill([
                    'status' => 'error',
                    'finished_at' => now(),
                    'error_summary' => $e->getMessage(),
                ])->save();
            }
        }

        session()->flash('import_message', "Processamento manual concluido. Lotes processados: {$processed}. Erros: {$errors}.");
    }

    public function suggestGnres(int $documentId, DocumentGnreSuggestionService $suggestionService): void
    {
        $this->authorizeOperator();

        $document = ImportedDocument::query()
            ->where('company_id', $this->companyId)
            ->find($documentId);

        if (! $document) {
            session()->flash('import_message', 'Documento nao encontrado para sugestao.');

            return;
        }

        $this->selectedDocumentId = $document->id;
        $this->suggestions = $suggestionService->suggestForDocument($document);

        if (count($this->suggestions) === 0) {
            session()->flash('import_message', 'Nenhuma sugestao encontrada para este documento.');
        }
    }

    public function createDraftFromSuggestion(int $index, GnreDraftBuilder $builder)
    {
        $this->authorizeOperator();

        if ($this->selectedDocumentId === null || ! isset($this->suggestions[$index])) {
            session()->flash('import_message', 'Sugestao invalida.');

            return null;
        }

        $document = ImportedDocument::query()
            ->where('company_id', $this->companyId)
            ->find($this->selectedDocumentId);

        if (! $document) {
            session()->flash('import_message', 'Documento nao encontrado.');

            return null;
        }

        $suggestion = $this->suggestions[$index];
        $draft = $builder->buildFromDocument($document, [
            'scenario_slug' => $suggestion['scenario_slug'],
            'state_code' => $suggestion['state_code'],
            'revenue_code' => $suggestion['revenue_code'],
            'value' => $suggestion['suggested_value'],
            'tipo_valor' => $suggestion['suggested_tipo_valor'] ?? '11',
            'extras' => $suggestion['suggested_extras'] ?? [],
            'reference_period' => optional($document->issued_at)->format('Y-m'),
            'user_id' => Auth::id(),
        ]);

        session()->flash('import_message', "GNRE rascunho #{$draft->id} criada a partir da sugestao.");

        return redirect()->route('gnres.editor', ['draftId' => $draft->id]);
    }

    public function clearSuggestions(): void
    {
        $this->selectedDocumentId = null;
        $this->suggestions = [];
    }

    public function deleteDocument(int $documentId): void
    {
        $this->authorizeOperator();

        $document = ImportedDocument::query()
            ->where('company_id', $this->companyId)
            ->find($documentId);

        if (! $document) {
            session()->flash('import_message', 'Documento nao encontrado para exclusao.');

            return;
        }

        if (filled($document->xml_storage_disk) && filled($document->xml_storage_path)) {
            Storage::disk((string) $document->xml_storage_disk)->delete((string) $document->xml_storage_path);
        }

        $documentKey = (string) $document->document_key;
        $document->delete();

        if ($this->selectedDocumentId === $documentId) {
            $this->clearSuggestions();
        }

        $this->resetPage();
        session()->flash('import_message', "Documento {$documentKey} excluido.");
    }

    private function authorizeOperator(): void
    {
        if (! Auth::user()?->hasRoleAtCurrentCompany(['admin', 'operator'])) {
            abort(403, 'Perfil sem permissao para esta acao.');
        }
    }

    public function render()
    {
        $documents = ImportedDocument::query()
            ->when($this->companyId, fn (Builder $q) => $q->where('company_id', $this->companyId))
            ->when($this->docType, fn (Builder $q) => $q->where('doc_type', $this->docType))
            ->when($this->uf, fn (Builder $q) => $q->where('uf_destino', $this->uf))
            ->when($this->status, fn (Builder $q) => $q->where('status', $this->status))
            ->when($this->periodFrom, fn (Builder $q) => $q->whereDate('issued_at', '>=', $this->periodFrom))
            ->when($this->periodTo, fn (Builder $q) => $q->whereDate('issued_at', '<=', $this->periodTo))
            ->when($this->emitente, fn (Builder $q) => $q->where('emitente_razao', 'like', '%'.$this->emitente.'%'))
            ->latest('issued_at')
            ->paginate(15);

        $batches = DocumentImportBatch::query()
            ->when($this->companyId, fn (Builder $q) => $q->where('company_id', $this->companyId))
            ->latest()
            ->limit(10)
            ->get();

        return view('livewire.imported-documents-page', [
            'companies' => Company::query()->orderBy('legal_name')->get(['id', 'legal_name']),
            'documents' => $documents,
            'batches' => $batches,
            'selectedDocument' => $this->selectedDocumentId
                ? ImportedDocument::query()
                    ->where('company_id', $this->companyId)
                    ->find($this->selectedDocumentId)
                : null,
            'canOperate' => Auth::user()?->hasRoleAtCurrentCompany(['admin', 'operator']) ?? false,
        ])->layout('layouts.app', ['title' => 'Documentos Importados']);
    }
}
