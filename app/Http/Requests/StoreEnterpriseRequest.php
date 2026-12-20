<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Enterprise;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnterpriseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Enterprise::class) ?? false;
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
            'code' => ['required', 'string', 'max:255', 'unique:enterprises,code'],
            'logo_path' => ['nullable', 'image', 'max:5120'],
            'description' => ['nullable', 'string'],
            'admin.name' => ['required', 'string', 'max:255'],
            'admin.email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'admin.photo_path' => ['nullable', 'image', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'logo_path.uploaded' => 'The logo could not be uploaded. Make sure the file is 5 MB or smaller.',
            'admin.photo_path.uploaded' => 'The admin photo could not be uploaded. Make sure the file is 5 MB or smaller.',
        ];
    }
}
