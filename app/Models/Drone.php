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
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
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

    /**
     * @return array{token: string, expires_in: int, refresh_token: string}
     */
    public function issueTokens(): array
    {
        $expiresIn = 3600;

        return [
            'token' => $this->createToken('access', ['telemetry:write'], now()->addSeconds($expiresIn))->plainTextToken,
            'expires_in' => $expiresIn,
            'refresh_token' => $this->createToken('refresh', ['token:refresh'], now()->addDays(30))->plainTextToken,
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

    public function anomalies(): HasManyThrough
    {
        return $this->hasManyThrough(Anomaly::class, History::class);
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
        return $query->where('factory_id', $id);
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(fn ($s) => $s
            ->where('name', 'like', "%{$search}%")
            ->orWhere('serial_number', 'like', "%{$search}%")
            ->orWhereHas('belongsToFactory', fn ($f) => $f->where('name', 'like', "%{$search}%"))
        );
    }
}
