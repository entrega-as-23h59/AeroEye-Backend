<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\DroneFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;

/**
 * @method static Builder<Drone> visibleTo(User $user)
 */
class Drone extends Model implements AuthenticatableContract
{
    /** @use HasFactory<DroneFactory> */
    use Authenticatable, HasApiTokens, HasFactory, SoftDeletes;

    // protected $table = 'drones';
    protected $fillable = ['factory_id', 'name', 'serial_number', 'battery_level', 'is_active', 'active_since', 'last_ping'];

    protected function casts(): array
    {
        return [
            'battery_level' => 'integer',
            'is_active' => 'boolean',
            'active_since' => 'datetime',
            'last_ping' => 'datetime',
        ];
    }

    public function belongsToFactory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(History::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {

            $user->hasRole(UserRole::Admin) => $query->whereHas(
                'belongsToFactory.enterprise',
                fn ($q) => $q->where('user_id', $user->id)
            ),

            $user->hasRole(UserRole::Manager),
            $user->hasRole(UserRole::Operator) => $query->whereHas(
                'belongsToFactory.users',
                fn ($q) => $q->where('users.id', $user->id)
            ),

            default => $query->whereRaw('1 = 0'),
        };
    }
}
