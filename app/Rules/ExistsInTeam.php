<?php

namespace App\Rules;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Checks that a record exists and that the current team may use it. Laravel's
 * own "exists" rule doesn't know about teams, so it would accept a record that
 * belongs to another one.
 */
class ExistsInTeam implements ValidationRule
{
    /**
     * @param  class-string<Model>  $modelClass
     */
    public function __construct(protected string $modelClass) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // TeamScope limits team-owned models to the current team.
        if ($this->modelClass::whereKey($value)->doesntExist()) {
            $fail('The selected :attribute is invalid.');
        }
    }
}
