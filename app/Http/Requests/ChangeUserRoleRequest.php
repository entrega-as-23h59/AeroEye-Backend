<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ChangeUserRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $user instanceof User
            && ($this->user()?->can('changeRole', $user) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => [
                'required',
                Rule::enum(UserRole::class)->only($this->user()->role->assignableRoles()),
            ],
        ];
    }

    /**
     * Rules about the target user, checked after the field rules.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $target = $this->route('user');

                if ($this->user()->is($target)) {
                    $validator->errors()->add('role', 'You cannot change your own role.');
                }

                if ($target->hasRole(UserRole::Admin)) {
                    $validator->errors()->add('role', 'The role of an admin cannot be changed.');
                }
            },
        ];
    }
}
