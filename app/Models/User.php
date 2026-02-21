<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'current_company_id',
        'name',
        'email',
        'password',
        'timezone',
        'locale',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function currentCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'current_company_id');
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class)
            ->withPivot(['role', 'is_default'])
            ->withTimestamps();
    }

    public function uploadedBatches(): HasMany
    {
        return $this->hasMany(DocumentImportBatch::class, 'uploaded_by_user_id');
    }

    public function roleAtCurrentCompany(): ?string
    {
        if (! $this->current_company_id) {
            return null;
        }

        return $this->companies()
            ->where('companies.id', $this->current_company_id)
            ->value('company_user.role');
    }

    /**
     * @param  array<int, string>|string  $roles
     */
    public function hasRoleAtCurrentCompany(array|string $roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];
        $role = $this->roleAtCurrentCompany();

        return $role !== null && in_array($role, $roles, true);
    }
}
