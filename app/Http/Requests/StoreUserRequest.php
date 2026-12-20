<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Factory;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::enum(UserRole::class)->only($this->user()->role->factoryMemberRoles())],
            'photo_path' => ['nullable', 'image', 'max:5120'],
            'factory_ids' => ['required', 'array', 'min:1'],
            'factory_ids.*' => [
                'integer',
                'distinct',
                Rule::in(Factory::visibleTo($this->user())->pluck('factories.id')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo_path.uploaded' => 'The photo could not be uploaded. Make sure the file is 5 MB or smaller.',
        ];
    }
}
