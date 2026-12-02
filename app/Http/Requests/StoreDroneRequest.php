<?php

namespace App\Http\Requests;

use App\Models\Drone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDroneRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Drone::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'factory_id' => ['required', 'integer', 'exists:factories,id'],
            'name' => ['required', 'string', 'max:255'],
            'serial_number' => ['required', 'string', 'max:255', 'unique:drones,serial_number'],
            'battery_level' => ['nullable', 'integer', 'between:0,100'],
            'is_active' => ['sometimes', 'boolean'],
            'active_since' => ['nullable', 'date'],
            'last_ping' => ['nullable', 'date'],
        ];
    }
}
