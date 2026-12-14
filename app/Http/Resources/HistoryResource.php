<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HistoryResource extends JsonResource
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
            'machine_id' => $this->machine_id,
            'drone_id' => $this->drone_id,
            'registered_temperature' => $this->registered_temperature,
            'registered_noise' => $this->registered_noise,
            'recorded_at' => $this->recorded_at,
            'anomalies' => AnomalyResource::collection($this->whenLoaded('anomalies')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
