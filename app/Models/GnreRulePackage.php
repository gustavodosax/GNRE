<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GnreRulePackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'version',
        'source',
        'checksum',
        'imported_by_user_id',
        'imported_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'imported_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function importedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by_user_id');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(GnreRule::class, 'rule_package_id');
    }
}
