<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GnreDraft extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'imported_document_id',
        'rule_id',
        'state_id',
        'scenario_id',
        'revenue_id',
        'created_by_user_id',
        'status',
        'emitente',
        'destinatario',
        'document_origin_type',
        'document_origin_key',
        'reference_period',
        'apuracao_start',
        'apuracao_end',
        'due_date',
        'payment_date',
        'tipo_valor',
        'value',
        'use_document_suggested_value',
        'extras',
        'validation_errors',
        'validation_passed_at',
        'rule_version',
        'rule_snapshot',
        'xml_storage_disk',
        'xml_storage_path',
        'xml_hash',
        'exported_at',
    ];

    protected function casts(): array
    {
        return [
            'emitente' => 'array',
            'destinatario' => 'array',
            'apuracao_start' => 'date',
            'apuracao_end' => 'date',
            'due_date' => 'date',
            'payment_date' => 'date',
            'value' => 'decimal:2',
            'use_document_suggested_value' => 'boolean',
            'extras' => 'array',
            'validation_errors' => 'array',
            'validation_passed_at' => 'datetime',
            'rule_snapshot' => 'array',
            'exported_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ImportedDocument::class, 'imported_document_id');
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(GnreRule::class, 'rule_id');
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(GnreScenario::class, 'scenario_id');
    }

    public function revenue(): BelongsTo
    {
        return $this->belongsTo(GnreRevenue::class, 'revenue_id');
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(BrazilState::class, 'state_id');
    }

    public function validationIssues(): HasMany
    {
        return $this->hasMany(GnreValidationIssue::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(GnreDraftEvent::class);
    }
}
