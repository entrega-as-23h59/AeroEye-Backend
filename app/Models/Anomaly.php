<?php

namespace App\Models;

use App\Enums\AnomalyStatus;
use App\Enums\AnomalyType;
use App\Enums\UserRole;
use Database\Factories\AnomalyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @method static Builder<Anomaly> visibleTo(User $user)
 */
class Anomaly extends Model
{
    /** @use HasFactory<AnomalyFactory> */
    use HasFactory, SoftDeletes;

    // protected $table = 'anomalies';

    protected $fillable = [
        'history_id',
        'technician_id',
        'type',
        'status',
        'media_path',
        'annotations',
        'solved_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => AnomalyType::class,
            'status' => AnomalyStatus::class,
            'annotations' => 'array',
            'solved_at' => 'datetime',
        ];
    }

    public function history(): BelongsTo
    {
        return $this->belongsTo(History::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->hasRole(UserRole::SuperAdmin) => $query,

            $user->hasRole(UserRole::Admin) => $query->whereHas(
                'history.machine.belongsToFactory.enterprise',
                fn ($q) => $q->where('user_id', $user->id)
            ),

            $user->hasRole(UserRole::Manager),
            $user->hasRole(UserRole::Operator) => $query->whereHas(
                'history.machine.belongsToFactory.users',
                fn ($q) => $q->where('users.id', $user->id)
            ),

            $user->hasRole(UserRole::Technician) => $query->where('technician_id', $user->id),

            default => $query->whereRaw('1 = 0'),
        };
    }
}
