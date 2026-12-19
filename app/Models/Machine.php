<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\MachineFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @method static Builder<Machine> visibleTo(User $user)
 */
class Machine extends Model
{
    /** @use HasFactory<MachineFactory> */
    use HasFactory, SoftDeletes;

    // protected $table = 'machines';
    protected $fillable = ['factory_id', 'name', 'code', 'location', 'max_temperature', 'max_noise'];

    protected function casts(): array
    {
        return [
            'max_temperature' => 'float',
            'max_noise' => 'float',
        ];
    }
    public function belongsToFactory() : BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(History::class);
    }

    public function latestHistory(): HasOne
    {
        return $this->hasOne(History::class)->latestOfMany('recorded_at');
    }

    public function anomalies(): HasManyThrough
    {
        return $this->hasManyThrough(Anomaly::class, History::class);
    }

    protected function qrCodeValue(): Attribute
    {
        return Attribute::get(fn (): string => sprintf(
            'machine_%d_%d_%d',
            $this->belongsToFactory->enterprise_id,
            $this->factory_id,
            $this->id,
        ));
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {

            $user->hasRole(UserRole::Admin) => $query->whereHas(
                'belongsToFactory.enterprise',
                fn ($q) => $q->where('user_id', $user->id)
            ),

            $user->hasRole(UserRole::Manager, UserRole::Operator) => $query->whereHas(
                'belongsToFactory.users',
                fn ($q) => $q->where('users.id', $user->id)
            ),
            $user->hasRole(UserRole::Technician) => $query->whereHas(
                'anomalies',
                fn ($q) => $q->where('technician_id', $user->id)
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
            ->where('location', 'like', "%{$search}%")
            ->orWhere('code', 'like', "%{$search}%")
            ->orWhereHas('belongsToFactory', fn ($f) => $f->where('name', 'like', "%{$search}%"))
        );
    }
}
