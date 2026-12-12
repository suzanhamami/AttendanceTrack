<?php

// Block 1 - Users, Roles and Permissions Management | Student name / number: ________

namespace App\Http\Requests;

/**
 * Form Request for EDITING a role (chapter 6: "update" in the controller with a Form Request).
 * Same rules as StoreRoleRequest; the role name stays unique, but the edited role keeps its own name.
 */
class UpdateRoleRequest extends StoreRoleRequest
{
    protected function ignoredRoleId(): ?int
    {
        return $this->route('role')?->role_id;
    }
}
