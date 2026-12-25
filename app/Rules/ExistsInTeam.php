<?php

namespace App\Rules;

use Closure;
use App\Models\Team;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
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

        // TeamScope limits team-owned models to the current team. Models that
        // also have universal records offer a scope for both.
        $exists = $this->modelClass::query()
            ->when(
                method_exists($this->modelClass, 'scopeAvailableForTeam'),
                fn (Builder $query) => $query->scopes(['availableForTeam' => Team::currentId()])
            )
            ->where($this->column, $value)
            ->exists();

        if (! $exists) {
            $fail('The selected :attribute is invalid.');
        }
    }
}
