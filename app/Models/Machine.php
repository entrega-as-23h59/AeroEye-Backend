<?php

namespace App\Models;

use Database\Factories\MachineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Machine extends Model
{
    /** @use HasFactory<MachineFactory> */
    use HasFactory, SoftDeletes;
    //protected $table = 'machines';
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

    public function anomalies(): HasManyThrough
    {
        return $this->hasManyThrough(Anomaly::class, History::class);
    }
}
