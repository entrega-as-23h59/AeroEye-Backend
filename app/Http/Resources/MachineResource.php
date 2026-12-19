<?php

namespace App\Http\Resources;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MachineResource extends JsonResource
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
            'code' => $this->code,
            'location' => $this->location,
            'max_temperature' => $this->max_temperature,
            'max_noise' => $this->max_noise,
            'last_temperature' => $this->latestHistory?->registered_temperature,
            'last_noise' => $this->latestHistory?->registered_noise,
            'last_recorded_at' => $this->latestHistory?->recorded_at,
            'qr_code' => $this->qrCodeSvg(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function qrCodeSvg(): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(300), new SvgImageBackEnd()));

        return 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($this->qr_code_value));
    }
}
