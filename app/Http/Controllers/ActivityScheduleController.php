<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\ActivitySchedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;
use App\Http\Resources\ActivityScheduleResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\ActivitySchedule\StoreActivityScheduleRequest;
use App\Http\Requests\ActivitySchedule\UpdateActivityScheduleRequest;

class ActivityScheduleController extends Controller
{
    #[Authorize('viewAny', ActivitySchedule::class)]
    public function index(Request $request): AnonymousResourceCollection
    {
        $activitySchedules = ActivitySchedule::search($request->search)
            ->query(function (Builder $query) use ($request) {
                $query->with('church:id,name', 'dayDetails');

                // Filter by schedule period
                if ($request->has('schedule_period_id')) {
                    if ($request->input('schedule_period_id') === 'null' || $request->input('schedule_period_id') === '') {
                        $query->withoutSchedulePeriod();
                    } else {
                        $query->forSchedulePeriod((int) $request->input('schedule_period_id'));
                    }
                }

                // Filter by effective date
                if ($request->has('effective_on')) {
                    $query->effectiveOn($request->input('effective_on'));
                }

                // Filter by type
                if ($request->has('type')) {
                    $query->where('type', $request->input('type'));
                }

                // Filter by church
                if ($request->has('church_id')) {
                    $query->where('church_id', (int) $request->input('church_id'));
                }

                // Filter by day pattern
                if ($request->has('day_pattern')) {
                    $query->where('day_pattern', $request->input('day_pattern'));
                }

                // Filter by day of week (matches all patterns that occur on this day, excludes monthly-nth)
                if ($request->has('matches_day')) {
                    $query->matchesDayOfWeek($request->input('matches_day'));
                }
            })
            ->paginate(perPage: $this->getItemsPerPage($request), pageName: 'page', page: $request->page ?? 1);

        return ActivityScheduleResource::collection($activitySchedules);
    }

    #[Authorize('create', ActivitySchedule::class)]
    public function store(StoreActivityScheduleRequest $request): ActivityScheduleResource
    {
        $data = $request->validated();
        $dayDetails = $data['day_details'] ?? [];

        unset($data['day_details']);

        $activitySchedule = DB::transaction(function () use ($data, $dayDetails) {
            $activitySchedule = ActivitySchedule::create($data);

            // Create day details
            foreach ($dayDetails as $detail) {
                $activitySchedule->dayDetails()->create($detail);
            }

            return $activitySchedule;
        });

        $activitySchedule->load('dayDetails');

        return new ActivityScheduleResource($activitySchedule);
    }

    #[Authorize('view', 'activity_schedule')]
    public function show(Request $request, ActivitySchedule $activitySchedule): ActivityScheduleResource
    {
        $activitySchedule->loadMissing('church', 'dayDetails', 'schedulePeriod');

        return new ActivityScheduleResource($activitySchedule);
    }

    #[Authorize('update', 'activity_schedule')]
    public function update(UpdateActivityScheduleRequest $request, ActivitySchedule $activitySchedule): ActivityScheduleResource
    {
        $data = $request->validated();
        $dayDetails = $data['day_details'] ?? null;

        unset($data['day_details']);

        DB::transaction(function () use ($activitySchedule, $data, $dayDetails) {
            $activitySchedule->update($data);

            // Update day details if provided
            if ($dayDetails !== null) {
                // Delete existing day details
                $activitySchedule->dayDetails()->delete();

                // Create new day details
                foreach ($dayDetails as $detail) {
                    $activitySchedule->dayDetails()->create($detail);
                }
            }
        });

        $activitySchedule->load('dayDetails');

        return new ActivityScheduleResource($activitySchedule);
    }

    #[Authorize('delete', 'activity_schedule')]
    public function destroy(Request $request, ActivitySchedule $activitySchedule): Response
    {
        DB::transaction(function () use ($activitySchedule) {
            $activitySchedule->dayDetails()->delete();
            $activitySchedule->delete();
        });

        return response()->noContent();
    }
}
