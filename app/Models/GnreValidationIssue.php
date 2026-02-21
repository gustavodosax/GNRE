<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GnreValidationIssue extends Model
{
    use HasFactory;

    protected $fillable = [
        'gnre_draft_id',
        'field',
        'rule',
        'message',
        'context',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
        ];
    }

    public function draft(): BelongsTo
    {
        return $this->belongsTo(GnreDraft::class, 'gnre_draft_id');
    }
}
