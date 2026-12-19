<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'role' => $this->role,
            'photo_path' => $this->photo_path,
            $this->mergeWhen($this->relationLoaded('factories'), function (): array {
                $enterprise = $this->enterprise ?? $this->factories->first()?->enterprise;

                return [
                    'enterprise_id' => $enterprise?->id,
                    'enterprise_name' => $enterprise?->name,
                    'factory_ids' => $this->factories->pluck('id'),
                    'factory_names' => $this->factories->pluck('name'),
                ];
            }),
            $this->mergeWhen(
                in_array($request->user()?->role, [UserRole::Admin, UserRole::Manager, UserRole::SuperAdmin], true),
                [
                    'email' => $this->email,
                    'email_verified_at' => $this->email_verified_at,
                    'created_at' => $this->created_at,
                    'updated_at' => $this->updated_at,
                ]
            ),
        ];
    }
}
