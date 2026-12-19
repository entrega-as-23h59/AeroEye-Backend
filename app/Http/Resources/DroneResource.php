<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DroneResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'factory_id' => $this->factory_id,
            'factory_name' => $this->belongsToFactory?->name,
            'name' => $this->name,
            'serial_number' => $this->serial_number,
            'battery_level' => $this->battery_level,
            'is_active' => $this->is_active,
            'active_since' => $this->active_since,
            'last_ping' => $this->last_ping,
            'anomalies_count' => $this->anomalies_count ?? $this->anomalies()->count(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
