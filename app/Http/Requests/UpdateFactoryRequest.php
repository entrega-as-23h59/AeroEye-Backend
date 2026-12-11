<?php

namespace App\Http\Requests;

use App\Models\Factory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFactoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $factory = $this->route('factory');

        return $factory instanceof Factory
            && ($this->user()?->can('update', $factory) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $factory = $this->route('factory');

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'code' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('factories', 'code')
                    ->ignore($factory)
                    ->where('enterprise_id', $factory?->enterprise_id),
            ],
            'location' => ['sometimes', 'string', 'max:255'],
        ];
    }
}
