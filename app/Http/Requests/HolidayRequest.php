<?php

namespace App\Http\Requests;

use App\Models\Holiday;
use App\Enums\HolidayType;
use Illuminate\Support\Str;
use App\Enums\LiturgicalColor;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class HolidayRequest extends FormRequest
{
    protected const array WEEKDAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', Rule::enum(HolidayType::class)],

            'fixed_month' => ['required_if:type,fixed', 'nullable', 'integer', 'between:1,12'],
            'fixed_day' => ['required_if:type,fixed', 'nullable', 'integer', 'between:1,31'],

            'easter_offset_days' => ['required_if:type,easter_relative', 'nullable', 'integer', 'between:-100,100'],

            // See Holiday::dateFromRule() for what each rule means.
            'computation_rule' => ['required_if:type,computed', 'nullable', 'array:special,month,day,nth,last,on_or_after'],
            'computation_rule.special' => ['nullable', Rule::in('sunday_in_octave_of_christmas')],
            'computation_rule.month' => ['exclude_with:computation_rule.special', 'required_with:computation_rule', 'integer', 'between:1,12'],
            'computation_rule.day' => ['exclude_with:computation_rule.special', 'required_with:computation_rule', Rule::in(self::WEEKDAYS)],
            'computation_rule.nth' => ['nullable', 'integer', 'between:1,5'],
            'computation_rule.last' => ['nullable', 'boolean'],
            'computation_rule.on_or_after' => ['nullable', 'integer', 'between:1,31'],

            'liturgical_color' => ['nullable', Rule::enum(LiturgicalColor::class)],
            'is_holy_day_of_obligation' => ['boolean'],
            'is_observed' => ['boolean'],
            'suppresses_regular_schedule' => ['boolean'],
            'closes_adoration_chapels' => ['boolean'],

            // Every country uses the shared holidays, so only super admins add them.
            'is_shared' => ['sometimes', $this->user()->is_admin ? 'boolean' : 'declined'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                // 2024 is a leap year, so 29 February is fine.
                if ($this->input('type') === HolidayType::Fixed->value
                    && $validator->errors()->isEmpty()
                    && ! checkdate($this->integer('fixed_month'), $this->integer('fixed_day'), 2024)) {
                    $validator->errors()->add('fixed_day', 'This month doesn\'t have that many days.');
                }

                if ($this->isMethod('POST') && $this->routeIs('holidays.store') && $this->nameIsTaken()) {
                    $validator->errors()->add('name', 'There is already a holiday with this name. If it is a shared one, you can customise it for your country.');
                }
            },
        ];
    }

    /**
     * Schedules refer to a holiday by its slug, so it never changes after this.
     */
    public function slug(): string
    {
        return Str::slug($this->string('name')->value());
    }

    /**
     * Get the values to save.
     *
     * @return array<string, mixed>
     */
    public function holiday(): array
    {
        return $this->safe()->except('is_shared');
    }

    protected function nameIsTaken(): bool
    {
        return Holiday::where('slug', $this->slug())
            ->where(fn ($query) => $query
                ->whereNull('team_id')
                ->when(! $this->boolean('is_shared'), fn ($query) => $query->orWhere('team_id', $this->user()->current_team_id)))
            ->exists();
    }
}
