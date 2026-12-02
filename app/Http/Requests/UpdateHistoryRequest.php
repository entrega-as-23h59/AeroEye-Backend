<?php

namespace App\Http\Requests;

use App\Models\History;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateHistoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $history = $this->route('history');

        return $history instanceof History
            && ($this->user()?->can('update', $history) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'machine_id' => ['sometimes', 'integer', 'exists:machines,id'],
            'drone_id' => ['sometimes', 'integer', 'exists:drones,id'],
            'registered_temperature' => ['sometimes', 'numeric', 'between:0,999.99'],
            'registered_noise' => ['sometimes', 'numeric', 'between:0,999.99'],
        ];
    }
}
