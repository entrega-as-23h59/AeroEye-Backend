<?php

namespace App\Http\Resources;

use App\Enums\AnomalyStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnomalyResource extends JsonResource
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
            'history_id' => $this->history_id,
            'technician_id' => $this->technician_id,
            'technician_name' => $this->technician?->name,
            'type' => $this->type,
            'status' => $this->status,
            'media_path' => $this->media_path,
            'annotations' => $this->annotations,
            'solved_at' => $this->solved_at,
            'recorded_at' => $this->history?->recorded_at,
            'factory_name' => $this->history?->machine?->belongsToFactory?->name,
            'enterprise_name' => $this->history?->machine?->belongsToFactory?->enterprise?->name,
            'machine_name' => $this->history?->machine?->name,
            'machine_code' => $this->history?->machine?->code,
            'is_resolved' => $this->status === AnomalyStatus::Resolved,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
