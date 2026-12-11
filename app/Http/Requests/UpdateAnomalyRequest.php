<?php

namespace App\Http\Requests;

use App\Enums\AnomalyStatus;
use App\Enums\AnomalyType;
use App\Enums\UserRole;
use App\Models\Anomaly;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAnomalyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $anomaly = $this->route('anomaly');

        return $anomaly instanceof Anomaly
            && ($this->user()?->can('update', $anomaly) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'technician_id' => [
                Rule::prohibitedIf($this->user()->hasRole(UserRole::Technician)),
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', UserRole::Technician->value)
                    ->withoutTrashed(),
            ],
            'type' => ['sometimes', Rule::enum(AnomalyType::class)],
            'status' => ['sometimes', Rule::enum(AnomalyStatus::class)],
            'media_path' => ['sometimes', 'nullable', 'string', 'max:255'],
            'annotations' => ['sometimes', 'nullable', 'array'],
            'solved_at' => [
                'sometimes',
                'nullable',
                'date',
                'before_or_equal:now',
            ],
        ];
    }



}
