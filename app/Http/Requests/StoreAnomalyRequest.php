<?php

namespace App\Http\Requests;

use App\Enums\AnomalyStatus;
use App\Enums\AnomalyType;
use App\Models\Anomaly;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnomalyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Anomaly::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'history_id' => ['required', 'integer', 'exists:history,id'],
            'technician_id' => ['nullable', 'integer', 'exists:users,id'],
            'type' => ['required', Rule::enum(AnomalyType::class)],
            'status' => ['sometimes', Rule::enum(AnomalyStatus::class)],
            'media_path' => ['nullable', 'string', 'max:255'],
            'annotations' => ['nullable', 'array'],
            'solved_at' => ['nullable', 'date'],
        ];
    }
}
