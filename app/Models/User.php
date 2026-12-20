<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use App\Notifications\ResetPasswordNotification;
use DateTimeInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

/**
 * @method static Builder<User> visibleTo(User $viewer)
 */
#[Fillable(['name', 'email', 'password', 'role', 'photo_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, Prunable;


    public function prunable(): Builder
    {
        return static::whereNull('email_verified_at')
            ->where('updated_at', '<=', now()->subDays(7))
            ->whereDoesntHave('enterprise');
    }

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
            'role' => UserRole::class,
        ];
    }

    protected function photoPath(): Attribute
    {
        return Attribute::get(fn (?string $path): ?string => $path
            ? Storage::disk('local')->temporaryUrl($path, now()->addHours(24))
            : null);
    }

    protected function serializeDate(DateTimeInterface $date): string
    {
        return Carbon::instance($date)->jsonSerialize();
    }

    public function enterprise() : HasOne
    {
        return $this->hasOne(Enterprise::class);
    }
    public function factories() : BelongsToMany
    {
        return $this->belongsToMany(Factory::class);
    }
    public function assignedAnomalies() : HasMany
    {
        return $this->hasMany(Anomaly::class, 'technician_id');
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
    public function outranks(User $other): bool
    {
        return $this->role->outranks($other->role);
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function scopeVisibleTo(Builder $query, User $viewer): Builder
    {
        return match (true) {
            $viewer->hasRole(UserRole::SuperAdmin) => $query
                ->where(fn ($q) => $q->where('users.id', $viewer->id)
                    ->orWhere('role', UserRole::Admin)),

            $viewer->hasRole(UserRole::Admin) => $query->where(function ($q) use ($viewer) {
                $q->where('users.id', $viewer->id)
                    ->orWhereHas('factories.enterprise', fn ($e) => $e->where('user_id', $viewer->id));
            }),

            $viewer->hasRole(UserRole::Manager, UserRole::Operator) => $query->where(function ($q) use ($viewer) {
                $q->where('users.id', $viewer->id)
                    ->orWhereHas('factories.users', fn ($u) => $u->where('users.id', $viewer->id));
            }),

            default => $query->where('users.id', $viewer->id),
        };
    }

    /**
     * @param  array{factoryId?: ?string, role?: ?string, search?: ?string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['factoryId'] ?? null, fn ($q, $id) => $q->inFactory($id))
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->withRole($role))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->search($search));
    }

    public function scopeInFactory(Builder $query, string $id): Builder
    {
        return $query->whereHas(
            'factories',
            fn ($f) => $f->where('factories.id', $id)
        );
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(fn ($s) => $s
            ->where('name', 'like', "%{$search}%")
            ->orWhere('email', 'like', "%{$search}%")
        );
    }

    public function scopeWithRole(Builder $query, string $role): Builder
    {
        return $query->where('role', $role);
    }
}
