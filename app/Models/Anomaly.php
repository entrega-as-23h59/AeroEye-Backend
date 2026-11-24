<?php

namespace App\Models;

use App\Enums\AnomalyStatus;
use App\Enums\AnomalyType;
use Database\Factories\AnomalyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Anomaly extends Model
{
    /** @use HasFactory<AnomalyFactory> */
    use HasFactory, softDeletes;

    //protected $table = 'anomalies';
    protected function casts(): array
    {
        return [
            'type' => AnomalyType::class,
            'status' => AnomalyStatus::class,
            'annotations' => 'array',
            'detected_at' => 'datetime',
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


}
