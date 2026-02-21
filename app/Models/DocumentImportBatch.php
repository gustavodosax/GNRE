<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentImportBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'uploaded_by_user_id',
        'source_filename',
        'storage_disk',
        'storage_path',
        'file_hash',
        'status',
        'received_at',
        'started_at',
        'finished_at',
        'total_files',
        'processed_files',
        'imported_files',
        'error_files',
        'error_summary',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ImportedDocument::class, 'import_batch_id');
    }
}
