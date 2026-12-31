<?php

namespace App\Http\Controllers;

use App\Models\PublicHoliday;
use Illuminate\Http\JsonResponse;
use Sabre\VObject\ParseException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Calendar\PublicHolidayFeed;
use Illuminate\Http\Client\RequestException;
use App\Http\Resources\PublicHolidayResource;
use Illuminate\Http\Client\ConnectionException;
use App\Http\Requests\PublicHolidayReviewRequest;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Someone reviews the public holidays of a year before they are saved, because
 * the calendar they come from can be wrong or incomplete.
 */
class PublicHolidayReviewController extends Controller
{
    /**
     * Compare the calendar with what is already saved. This saves nothing.
     */
    #[Authorize('create', PublicHoliday::class)]
    public function show(PublicHolidayFeed $feed, int $year): JsonResponse
    {
        $country = request()->user()->currentTeam->country;

        abort_unless($feed->hasCountry($country), 404, "There is no calendar for {$country} yet. Please add its public holidays by hand.");

        try {
            $found = $feed->forYear($country, $year);
        } catch (RequestException|ConnectionException|ParseException $exception) {
            report($exception);
            abort(502, 'The calendar with public holidays can\'t be read right now. Please try again later, or add them by hand.');
        }

        $saved = PublicHoliday::whereYear('date', $year)->get();

        return response()->json(['data' => $found->map(function (array $holiday) use ($saved, $found) {
            $match = $this->findSaved($holiday, $saved, $found);

            return [
                ...$holiday,
                'id' => $match?->id,
                'name' => $match->name ?? $holiday['name'],
                'saved_date' => $match?->date->toDateString(),
                'status' => match (true) {
                    $match === null => 'new',
                    $match->is_cancelled => 'cancelled',
                    $match->date->toDateString() !== $holiday['date'], $match->is_tentative !== $holiday['is_tentative'] => 'changed',
                    default => 'saved',
                },
            ];
        })]);
    }

    /**
     * Save the holidays that were chosen.
     */
    #[Authorize('create', PublicHoliday::class)]
    public function store(PublicHolidayReviewRequest $request): AnonymousResourceCollection
    {
        $holidays = DB::transaction(fn () => $request->collect('holidays')->map(
            fn (array $holiday) => PublicHoliday::updateOrCreate(['id' => $holiday['id'] ?? null], [
                'source_uid' => $holiday['source_uid'],
                'date' => $holiday['date'],
                'name' => $holiday['name'],
                'is_tentative' => $holiday['is_tentative'],
            ])
        ));

        return PublicHolidayResource::collection($holidays);
    }

    /**
     * Find a holiday of the calendar among the saved ones. Its ID changes when
     * its date does, and holidays that were added by hand have none, so the
     * name counts too.
     *
     * @param  array{source_uid: string, date: string, name: string, is_tentative: bool}  $holiday
     * @param  Collection<int, PublicHoliday>  $saved
     * @param  Collection<int, array{source_uid: string, date: string, name: string, is_tentative: bool}>  $found
     */
    protected function findSaved(array $holiday, Collection $saved, Collection $found): ?PublicHoliday
    {
        return $saved->firstWhere('source_uid', $holiday['source_uid'])
            ?? $saved->whereNotIn('source_uid', $found->pluck('source_uid'))->firstWhere('name', $holiday['name']);
    }
}
