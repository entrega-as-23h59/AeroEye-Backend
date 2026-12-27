<?php

namespace App\Http\Requests;

use App\Enums\AnomalyType;
use App\Models\Drone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHistoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() instanceof Drone;
    }

    public function drone(): Drone
    {
        return $this->user();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'machine_id' => [
                'required',
                'integer',
                Rule::exists('machines', 'id')
                    ->where('factory_id', $this->drone()->factory_id)
                    ->whereNull('deleted_at'),
            ],
            // Null or missing when the drone's sensor had no reading.
            'registered_temperature' => ['nullable', 'numeric', 'between:-999.99,999.99'],
            'registered_noise' => ['nullable', 'numeric', 'between:0,999.99'],
            'recorded_at' => ['required', 'date', 'before_or_equal:+1 minute'],
            'battery_level' => ['nullable', 'integer', 'between:0,100'],
            'detections' => ['nullable', 'array'],
            'detections.*.type' => [
                'required',
                'distinct',
                Rule::enum(AnomalyType::class)->only([AnomalyType::Smoke, AnomalyType::Oil]),
            ],
            'detections.*.image' => ['required', 'image', 'max:5120'],
        ];
    }
}
