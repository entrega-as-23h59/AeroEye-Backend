<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Factory;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $user instanceof User
            && ($this->user()?->can('update', $user) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->route('user');
        $editor = $this->user();
        $isSelfEdit = $editor->is($user);
        $isFactoryMember = $user->hasRole(UserRole::Manager, UserRole::Operator);

        return [
            'name' => [
                'sometimes',
                'string',
                'max:255'
            ],
            'email' => [
                'sometimes',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'password' => [
                Rule::prohibitedIf(! $this->user()->is($user)),
                'sometimes',
                'string',
                'min:8',
            ],
            'photo_path' => [
                'sometimes',
                'nullable',
                'image',
                'max:5120',
            ],
            'role' => [
                Rule::prohibitedIf($isSelfEdit || ! $isFactoryMember || ! $editor->hasRole(UserRole::Admin)),
                'sometimes',
                Rule::enum(UserRole::class)->only([UserRole::Manager, UserRole::Operator]),
            ],
            'factory_ids' => [
                Rule::prohibitedIf($isSelfEdit || ! $isFactoryMember),
                'sometimes',
                'array',
                'min:1',
            ],
            'factory_ids.*' => [
                'integer',
                'distinct',
                Rule::in(Factory::visibleTo($editor)->pluck('factories.id')),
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
