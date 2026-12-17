<?php

namespace App\Http\Requests;

use App\Enums\AnomalyStatus;
use App\Enums\AnomalyType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexAnomalyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'factoryId' => ['nullable', 'integer'],
            'resolutionFilter' => ['nullable', Rule::in(['active', 'resolved'])],
            'statusFilter' => ['nullable', Rule::enum(AnomalyStatus::class)],
            'typeFilter' => ['nullable', Rule::enum(AnomalyType::class)],
            'technicianId' => ['nullable', 'integer'],
            'machineId' => ['nullable', 'integer'],
            'droneId' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }
}
