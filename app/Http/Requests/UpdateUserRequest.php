<?php

// Block 1 - Users, Roles and Permissions Management | Student name / number: ________

namespace App\Http\Requests;

use App\Support\Block1\Access;

/**
 * Form Request for EDITING a user (chapter 6: "update" in the controller with a Form Request).
 * Same rules as StoreUserRequest, except:
 *   - the permission checked is users.edit
 *   - the username and email stay unique, but the edited user's own values are allowed
 *   - the password is optional: left empty, the current password is kept
 */
class UpdateUserRequest extends StoreUserRequest
{
    public function authorize(): bool
    {
        return Access::has($this->user(), 'users.edit');
    }

    public function rules(): array
    {
        $rules = parent::rules();

        // 'required' -> 'nullable': an empty password field means "do not change the password".
        $rules['password'][0] = 'nullable';

        return $rules;
    }

    protected function ignoredUserId(): ?int
    {
        return $this->route('user')?->user_id;
    }
}
