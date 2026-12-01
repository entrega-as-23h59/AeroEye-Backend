<?php

namespace App\Models;

use Database\Factories\HistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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
}
