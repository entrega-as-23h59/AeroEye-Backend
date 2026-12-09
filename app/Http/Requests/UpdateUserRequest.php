<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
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

        return [
            'name' => [
                Rule::prohibitedIf(! $this->user()->is($user)),
                'sometimes',
                'string',
                'max:255'
            ],
            'email' => [
                Rule::prohibitedIf(! $this->user()->is($user)),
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
            'role' => [
                Rule::prohibitedIf($this->user()->is($user) || $user->hasRole(UserRole::Admin)),
                'sometimes',
                Rule::enum(UserRole::class)->only($this->user()->role->assignableRoles()),
            ],
            'photo_path' => [
                Rule::prohibitedIf(! $this->user()->is($user)),
                'sometimes',
                'nullable',
                'string',
                'max:255'
            ],
        ];
    }
}
