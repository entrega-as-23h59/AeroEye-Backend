<?php

namespace App\Http\Requests;

use App\Models\Machine;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMachineRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $machine = $this->route('machine');

        return $machine instanceof Machine
            && ($this->user()?->can('update', $machine) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $machine = $this->route('machine');
        $factoryId = $this->input('factory_id', $machine?->factory_id);

        return [
            'factory_id' => ['sometimes', 'integer', 'exists:factories,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'code' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('machines', 'code')
                    ->ignore($machine)
                    ->where('factory_id', $factoryId),
            ],
            'location' => ['sometimes', 'string', 'max:255'],
            'max_temperature' => ['sometimes', 'numeric', 'between:0,999.99'],
            'max_noise' => ['sometimes', 'numeric', 'between:0,999.99'],
        ];
    }
}
