<?php

namespace App\Http\Resources;

use App\Enums\AnomalyStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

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
            'drone_id' => $this->history?->drone_id,
            'technician_id' => $this->technician_id,
            'technician_name' => $this->technician?->name,
            'type' => $this->type,
            'status' => $this->status,
            'image_url' => $this->media_path
                ? Storage::disk('local')->temporaryUrl($this->media_path, now()->addHours(24))
                : null,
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
