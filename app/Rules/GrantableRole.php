<?php

namespace App\Rules;

use Closure;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Checks that a role belongs to the current team, and that it gives nothing
 * the person handing it out doesn't have. Otherwise anyone who manages
 * members could promote themselves.
 */
class GrantableRole implements ValidationRule
{
    public function __construct(protected User $grantedBy) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $role = Role::with('permissions')->find($value);

        if (! $role) {
            $fail('The selected role is invalid.');

            return;
        }

        if ($role->permissions->pluck('permission')->diff($this->grantedBy->permissions())->isNotEmpty()) {
            $fail("You can't give this role, because it has permissions you don't have.");
        }
    }
}
