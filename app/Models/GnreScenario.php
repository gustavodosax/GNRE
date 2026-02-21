<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GnreScenario extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'description',
        'plugin_class',
        'requires_recipient',
        'is_active',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'requires_recipient' => 'boolean',
            'is_active' => 'boolean',
            'settings' => 'array',
        ];
    }

    public function rules(): HasMany
    {
        return $this->hasMany(GnreRule::class, 'scenario_id');
    }
}
