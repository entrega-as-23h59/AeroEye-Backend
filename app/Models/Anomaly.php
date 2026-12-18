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

            $user->hasRole(UserRole::Admin) => $query->whereHas(
                'history.machine.belongsToFactory.enterprise',
                fn ($q) => $q->where('user_id', $user->id)
            ),

            $user->hasRole(UserRole::Manager),
            $user->hasRole(UserRole::Operator) => $query->whereHas(
                'history.machine.belongsToFactory.users',
                fn ($q) => $q->where('users.id', $user->id)
            ),

            $user->hasRole(UserRole::Technician) => $query->where('technician_id', $user->id)-> where('status','!=', AnomalyStatus::Resolved),

            default => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * @param  array{factoryId?: ?string, resolutionFilter?: ?string, statusFilter?: ?string, typeFilter?: ?string, technicianId?: ?string, machineId?: ?string, droneId?: ?string, from?: ?string, to?: ?string, search?: ?string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['factoryId'] ?? null, fn ($q, $id) => $q->inFactory($id))
            ->when($filters['resolutionFilter'] ?? null, fn ($q, $resolution) => $q->withResolution($resolution))
            ->when($filters['statusFilter'] ?? null, fn ($q, $status) => $q->withStatus($status))
            ->when($filters['typeFilter'] ?? null, fn ($q, $type) => $q->ofType($type))
            ->when($filters['technicianId'] ?? null, fn ($q, $id) => $q->forTechnician($id))
            ->when($filters['machineId'] ?? null, fn ($q, $id) => $q->forMachine($id))
            ->when($filters['droneId'] ?? null, fn ($q, $id) => $q->forDrone($id))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->createdFrom($date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->createdUntil($date))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->search($search));
    }

    public function scopeInFactory(Builder $query, string $id): Builder
    {
        return $query->whereHas(
            'history.machine',
            fn ($m) => $m->where('factory_id', $id)
        );
    }

    public function scopeWithResolution(Builder $query, string $resolution): Builder
    {
        return match ($resolution) {
            'resolved' => $query->where('status', AnomalyStatus::Resolved),
            'active' => $query->where('status', '!=', AnomalyStatus::Resolved),
        };
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeForTechnician(Builder $query, string $id): Builder
    {
        return $query->where('technician_id', $id);
    }

    public function scopeForMachine(Builder $query, string $id): Builder
    {
        return $query->whereHas('history', fn ($h) => $h->where('machine_id', $id));
    }

    public function scopeForDrone(Builder $query, string $id): Builder
    {
        return $query->whereHas('history', fn ($h) => $h->where('drone_id', $id));
    }

    public function scopeCreatedFrom(Builder $query, string $date): Builder
    {
        return $query->whereDate('created_at', '>=', $date);
    }

    public function scopeCreatedUntil(Builder $query, string $date): Builder
    {
        return $query->whereDate('created_at', '<=', $date);
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(fn ($s) => $s
            ->where('type', 'like', "%{$search}%")
            ->orWhereHas('history.machine', fn ($m) => $m
                ->where('location', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%"))
            ->orWhereHas('history.machine.belongsToFactory', fn ($f) => $f->where('name', 'like', "%{$search}%"))
            ->orWhereHas('technician', fn ($t) => $t->where('name', 'like', "%{$search}%"))
        );
    }
}
