<?php

// Block 1 - Users, Roles and Permissions Management | Student name / number: ________

namespace App\Http\Requests;

use App\Support\Block1\Access;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form Request for ADDING a role and its permissions (chapter 6: "Form Request Classes").
 * UpdateRoleRequest (edit form) extends this class: the role's own name is then allowed.
 */
class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Access::has($this->user(), 'roles.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'role_name'   => strtolower(trim((string) $this->input('role_name'))),
            'description' => trim(strip_tags((string) $this->input('description'))) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'role_name'     => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z_]+$/',
                                Rule::unique('roles', 'role_name')->ignore($this->ignoredRoleId(), 'role_id')],
            'description'   => ['nullable', 'string', 'max:255'],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(Access::catalog())],
        ];
    }

    /** The role to ignore in the unique check (none when adding a new role). */
    protected function ignoredRoleId(): ?int
    {
        return null;
    }

    public function messages(): array
    {
        return [
            'role_name.regex' => 'The role name may only contain lowercase English letters and underscores (e.g. exam_affairs).',
        ];
    }
}
