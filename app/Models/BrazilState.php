<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BrazilState extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'ibge_code',
        'region',
    ];

    public function rules(): HasMany
    {
        return $this->hasMany(GnreRule::class, 'state_id');
    }
}
