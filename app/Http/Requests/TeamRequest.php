<?php

namespace App\Http\Requests;

use App\Models\Team;
use App\Rules\IsValidCountry;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class TeamRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // A new team has no route parameter: it always updates the current one.
        $team = $this->isMethod('post') ? null : $this->user()->currentTeam;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique(Team::class)->ignore($team)],
            // A team's country never changes.
            'country' => [$team ? 'exclude' : 'required', 'string', 'max:255', Rule::unique(Team::class), new IsValidCountry],
        ];
    }
}
