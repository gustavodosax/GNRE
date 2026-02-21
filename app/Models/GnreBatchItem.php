<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GnreBatchItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'gnre_batch_id',
        'gnre_draft_id',
        'status',
        'error_message',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(GnreBatch::class, 'gnre_batch_id');
    }

    public function draft(): BelongsTo
    {
        return $this->belongsTo(GnreDraft::class, 'gnre_draft_id');
    }
}
