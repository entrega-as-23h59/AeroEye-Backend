<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\EnterpriseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @method static Builder<Enterprise> visibleTo(User $user)
 */
class Enterprise extends Model
{
    /** @use HasFactory<EnterpriseFactory> */
    use HasFactory, SoftDeletes;

    //protected $table = 'enterprises';

    protected $fillable = [
        'user_id',
        'name',
        'code',
        'logo_path',
        'description'
    ];
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function factories(): HasMany
    {
        return $this->hasMany(Factory::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->hasRole(UserRole::SuperAdmin) => $query,

            $user->hasRole(UserRole::Admin) => $query->where('user_id', $user->id),

            $user->hasRole(UserRole::Manager),
            $user->hasRole(UserRole::Operator) => $query->whereHas(
                'factories.users',
                fn ($q) => $q->where('users.id', $user->id)
            ),

            default => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * @param  array{search?: ?string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query->when($filters['search'] ?? null, fn ($q, $search) => $q->search($search));
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(fn ($s) => $s
            ->where('name', 'like', "%{$search}%")
            ->orWhere('code', 'like', "%{$search}%")
            ->orWhereHas('owner', fn ($o) => $o
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"))
        );
    }
}
