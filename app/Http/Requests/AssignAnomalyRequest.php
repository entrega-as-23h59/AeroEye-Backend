<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignAnomalyRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'technician_id' => [
                Rule::prohibitedIf($this->user()->hasRole(UserRole::Technician)),
                'required',
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', UserRole::Technician->value)
                    ->withoutTrashed(),
            ],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
