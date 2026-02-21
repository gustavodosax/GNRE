<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GnreBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'created_by_user_id',
        'name',
        'status',
        'total_gnres',
        'total_value',
        'zip_storage_disk',
        'zip_storage_path',
        'zip_hash',
        'generated_at',
        'summary',
    ];

    protected function casts(): array
    {
        return [
            'total_value' => 'decimal:2',
            'generated_at' => 'datetime',
            'summary' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(GnreBatchItem::class);
    }
}
