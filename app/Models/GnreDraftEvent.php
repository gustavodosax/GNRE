<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GnreDraftEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'gnre_draft_id',
        'user_id',
        'event',
        'old_status',
        'new_status',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public function draft(): BelongsTo
    {
        return $this->belongsTo(GnreDraft::class, 'gnre_draft_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
