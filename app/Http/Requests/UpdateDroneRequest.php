<?php

namespace App\Http\Requests;

use App\Models\Drone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDroneRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $drone = $this->route('drone');

        return $drone instanceof Drone
            && ($this->user()?->can('update', $drone) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $drone = $this->route('drone');

        return [
            'factory_id' => ['sometimes', 'integer', 'exists:factories,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'serial_number' => ['sometimes', 'string', 'max:255', Rule::unique('drones', 'serial_number')->ignore($drone)],
            'battery_level' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            'is_active' => ['sometimes', 'boolean'],
            'active_since' => ['sometimes', 'nullable', 'date'],
            'last_ping' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
