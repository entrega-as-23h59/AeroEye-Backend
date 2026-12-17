<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\FactoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @method static Builder<Factory> visibleTo(User $user)
 */
class Factory extends Model
{
    /** @use HasFactory<FactoryFactory> */
    use HasFactory, SoftDeletes;

    // protected $table = 'factories';
    protected $fillable = ['enterprise_id', 'name', 'code', 'location'];

    public function enterprise(): BelongsTo
    {
        return $this->belongsTo(Enterprise::class);
    }

    public function drones(): HasMany
    {
        return $this->hasMany(Drone::class);
    }

    public function machines(): HasMany
    {
        return $this->hasMany(Machine::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {

            $user->hasRole(UserRole::Admin) => $query->whereHas(
                'enterprise',
                fn ($q) => $q->where('user_id', $user->id)
            ),

            $user->hasRole(UserRole::Manager, UserRole::Operator) => $query->whereHas(
                'users',
                fn ($q) => $q->where('users.id', $user->id)
            ),

            default => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * @param  array{factoryId?: ?string, search?: ?string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['factoryId'] ?? null, fn ($q, $id) => $q->inFactory($id))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->search($search));
    }

    public function scopeInFactory(Builder $query, string $id): Builder
    {
        return $query->whereKey($id);
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(fn ($s) => $s
            ->where('name', 'like', "%{$search}%")
            ->orWhere('code', 'like', "%{$search}%")
            ->orWhere('location', 'like', "%{$search}%")
        );
    }
}
