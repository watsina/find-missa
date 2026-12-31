<?php

namespace App\Http\Controllers\AppUsers;

use App\Models\Team;
use PostHog\PostHog;
use App\Enums\ActivityType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use App\Calendar\DaySchedule;
use App\Http\Controllers\Controller;
use App\Http\Requests\SearchActivitiesRequest;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SearchActivitiesController extends Controller
{
    protected const int PER_PAGE = 30;

    /**
     * Find what happens in a country on one day, from a certain time.
     */
    public function __invoke(SearchActivitiesRequest $request): AnonymousResourceCollection
    {
        $this->trackSearch($request);

        $search = $request->safe();
        $team = Team::forCountry($search['country'] ?? null);
        $day = DaySchedule::get($team, CarbonImmutable::parse($search['date']));

        $activities = collect($day['activities'])
            ->where('type', $search['type'])
            ->filter(fn (array $activity) => $this->isStillAhead($activity, $search['start_time'] ?? '00:00')
                && $this->contains($activity['church']['name'], $search['church_name'] ?? null)
                && $this->contains("{$activity['church']['district']}\n{$activity['church']['city']}", $search['district'] ?? null));

        $page = $request->integer('page', 1);

        return JsonResource::collection(new LengthAwarePaginator(
            $activities->forPage($page, self::PER_PAGE)->values(),
            $activities->count(),
            self::PER_PAGE,
            $page
        ))->additional(['churches' => $activities->unique('church.code_name')->count(), 'day' => [
            'date' => $search['date'],
            'country' => $team->country,
            'holidays' => $day['holidays'],
            'public_holiday' => $day['public_holiday'],
        ]]);
    }

    /**
     * You can still join confession and adoration that have started, but not a Mass.
     *
     * @param  array<string, mixed>  $activity
     */
    protected function isStillAhead(array $activity, string $time): bool
    {
        return $activity['type'] === ActivityType::Mass->value
            ? $activity['start_time'] >= $time
            : $activity['end_time'] === null || $activity['end_time'] > $time;
    }

    protected function contains(string $text, ?string $search): bool
    {
        return blank($search) || Str::contains($text, trim($search), ignoreCase: true);
    }

    /**
     * Count searches without sending who made them.
     */
    protected function trackSearch(SearchActivitiesRequest $request): void
    {
        if (! config('services.posthog.enabled') || ! config('services.posthog.key')) {
            return;
        }

        PostHog::capture([
            'distinctId' => $request->user()
                ? "user:{$request->user()->id}"
                : 'guest:'.($request->hasSession() ? sha1($request->session()->getId()) : 'unknown'),
            'event' => 'home-page-search-v2',
            'properties' => ['request_body' => $request->validated(), '$geoip_disable' => true],
            '$groups' => ['environment' => config('app.env')],
        ]);
    }
}
