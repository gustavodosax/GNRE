<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportedDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'import_batch_id',
        'status',
        'error_message',
        'source_file_name',
        'source_file_path',
        'source_file_hash',
        'xml_storage_disk',
        'xml_storage_path',
        'xml_hash',
        'doc_type',
        'document_key',
        'document_number',
        'series',
        'issued_at',
        'emitente_cnpj_cpf',
        'emitente_razao',
        'emitente_ie',
        'emitente_uf',
        'emitente_municipio_ibge',
        'destinatario_cnpj_cpf',
        'destinatario_razao',
        'destinatario_ie',
        'destinatario_uf',
        'destinatario_municipio_ibge',
        'tomador_cnpj_cpf',
        'tomador_razao',
        'tomador_uf',
        'uf_origem',
        'uf_destino',
        'valor_total',
        'valor_icms',
        'valor_icms_st',
        'valor_fcp',
        'parsed_payload',
        'raw_metadata',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'valor_total' => 'decimal:2',
            'valor_icms' => 'decimal:2',
            'valor_icms_st' => 'decimal:2',
            'valor_fcp' => 'decimal:2',
            'parsed_payload' => 'array',
            'raw_metadata' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(DocumentImportBatch::class, 'import_batch_id');
    }

    public function gnreDrafts(): HasMany
    {
        return $this->hasMany(GnreDraft::class, 'imported_document_id');
    }
}
