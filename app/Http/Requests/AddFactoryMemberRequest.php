<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Factory;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AddFactoryMemberRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $factory = $this->route('factory');

        return $factory instanceof Factory
            && ($this->user()?->can('addMember', $factory) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $allowedRoles = array_map(
            fn (UserRole $role): string => $role->value,
            $this->user()->role->factoryMemberRoles(),
        );

        return [
            'user_id' => [
                'required',
                'integer',
                // Admins add managers and operators; managers add operators only, that's for what allowed roles is needed.
                Rule::exists('users', 'id')
                    ->whereIn('role', $allowedRoles)
                    ->withoutTrashed(),
            ],
        ];
    }

    /**
     * Rules that depend on the factory and the user's current factories.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $factory = $this->route('factory');
                $member = User::find($this->input('user_id'));

                if ($factory->users()->whereKey($member->id)->exists()) {
                    $validator->errors()->add('user_id', 'This user is already a member of this factory.');

                    return;
                }

                // A person can only work in factories of one enterprise.
                if ($member->factories()->where('enterprise_id', '!=', $factory->enterprise_id)->exists()) {
                    $validator->errors()->add('user_id', 'This user already belongs to another enterprise.');
                }
            },
        ];
    }
}
