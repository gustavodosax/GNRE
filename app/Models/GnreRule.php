<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GnreRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'rule_package_id',
        'state_id',
        'scenario_id',
        'revenue_id',
        'source_doc_type',
        'rule_code',
        'version',
        'priority',
        'valid_from',
        'valid_to',
        'is_active',
        'required_fields',
        'extra_fields_schema',
        'validation_rules',
        'dependencies',
        'prefill_map',
        'allowed_tipo_valor',
        'flags',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'valid_from' => 'date',
            'valid_to' => 'date',
            'is_active' => 'boolean',
            'required_fields' => 'array',
            'extra_fields_schema' => 'array',
            'validation_rules' => 'array',
            'dependencies' => 'array',
            'prefill_map' => 'array',
            'allowed_tipo_valor' => 'array',
            'flags' => 'array',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(GnreRulePackage::class, 'rule_package_id');
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(BrazilState::class, 'state_id');
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(GnreScenario::class, 'scenario_id');
    }

    public function revenue(): BelongsTo
    {
        return $this->belongsTo(GnreRevenue::class, 'revenue_id');
    }
}
