<?php

namespace App\Http\Controllers;

use App\Models\Church;
use App\Models\Schedule;
use Illuminate\Http\Response;
use App\Calendar\CountryCalendar;
use App\Http\Requests\ScheduleRequest;
use App\Http\Resources\ScheduleResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ScheduleController extends Controller
{
    /**
     * List everything that is scheduled at a church, in the order of its
     * timetable. One church has few schedules, so there are no pages.
     */
    #[Authorize('viewAny', Schedule::class)]
    public function index(Church $church): AnonymousResourceCollection
    {
        return ScheduleResource::collection(
            $church->schedules->sortBy(fn (Schedule $schedule) => $schedule->timetableOrder(CountryCalendar::current()))
        );
    }

    #[Authorize('create', Schedule::class)]
    public function store(ScheduleRequest $request, Church $church): ScheduleResource
    {
        return ScheduleResource::make($church->schedules()->create($request->schedule())->refresh());
    }

    #[Authorize('update', 'schedule')]
    public function update(ScheduleRequest $request, Schedule $schedule): ScheduleResource
    {
        $schedule->update($request->schedule());

        return ScheduleResource::make($schedule);
    }

    #[Authorize('delete', 'schedule')]
    public function destroy(Schedule $schedule): Response
    {
        $schedule->delete();

        return response()->noContent();
    }
}
