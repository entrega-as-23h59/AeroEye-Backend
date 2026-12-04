<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\HistoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @method static Builder<History> visibleTo(User $user)
 */
class History extends Model
{
    /** @use HasFactory<HistoryFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'history';

    protected $fillable = ['drone_id', 'machine_id', 'registered_temperature', 'registered_noise'];

    protected function casts(): array
    {
        return [
            'registered_temperature' => 'float',
            'registered_noise' => 'float',
        ];
    }
    public function drone() :BelongsTo
    {
        return $this->belongsTo(Drone::class);
    }
    public function machine() : BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function anomalies() : HasMany
    {
        return $this->hasMany(Anomaly::class);
    }
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->hasRole(UserRole::SuperAdmin) => $query,

            $user->hasRole(UserRole::Admin) => $query->whereHas(
                'drone.belongsToFactory.enterprise',
                fn ($q) => $q->where('user_id', $user->id)
            ),

            $user->hasRole(UserRole::Manager, UserRole::Operator) => $query->whereHas(
                'drone.belongsToFactory.users',
                fn ($q) => $q->where('users.id', $user->id)
            ),
            $user->hasRole(UserRole::Technician) => $query->whereHas(
                'anomalies',
                fn ($q) => $q->where('technician_id', $user->id)
            ),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
