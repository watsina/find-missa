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
    public function __construct(
        protected string $modelClass,
        protected string $column = 'id'
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null) {
            return;
        }

        // TeamScope limits team-owned models to the current team.
        if ($this->modelClass::where($this->column, $value)->doesntExist()) {
            $fail('The selected :attribute is invalid.');
        }
    }
}
