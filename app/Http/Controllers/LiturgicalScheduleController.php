<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\LiturgicalSchedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;
use App\Http\Resources\LiturgicalScheduleResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\LiturgicalSchedule\StoreLiturgicalScheduleRequest;
use App\Http\Requests\LiturgicalSchedule\UpdateLiturgicalScheduleRequest;

class LiturgicalScheduleController extends Controller
{
    #[Authorize('viewAny', LiturgicalSchedule::class)]
    public function index(Request $request): AnonymousResourceCollection
    {
        $liturgicalSchedules = LiturgicalSchedule::query()
            ->with('church:id,name', 'holiday:id,name,slug,type', 'times')
            ->when($request->has('church_id'), function (Builder $query) use ($request) {
                $query->forChurch((int) $request->input('church_id'));
            })
            ->when($request->has('holiday_id'), function (Builder $query) use ($request) {
                $query->forHoliday((int) $request->input('holiday_id'));
            })
            ->when($request->has('year'), function (Builder $query) use ($request) {
                $query->forYear((int) $request->input('year'));
            })
            ->orderBy('year', 'desc')
            ->paginate(perPage: $this->getItemsPerPage($request), pageName: 'page', page: $request->page ?? 1);

        return LiturgicalScheduleResource::collection($liturgicalSchedules);
    }

    #[Authorize('create', LiturgicalSchedule::class)]
    public function store(StoreLiturgicalScheduleRequest $request): LiturgicalScheduleResource
    {
        $data = $request->validated();
        $times = $data['times'] ?? [];

        unset($data['times']);

        $liturgicalSchedule = DB::transaction(function () use ($data, $times) {
            $liturgicalSchedule = LiturgicalSchedule::create($data);

            foreach ($times as $time) {
                $liturgicalSchedule->times()->create($time);
            }

            return $liturgicalSchedule;
        });

        $liturgicalSchedule->load('times', 'holiday');

        return new LiturgicalScheduleResource($liturgicalSchedule);
    }

    #[Authorize('view', 'liturgical_schedule')]
    public function show(Request $request, LiturgicalSchedule $liturgicalSchedule): LiturgicalScheduleResource
    {
        $liturgicalSchedule->loadMissing('church', 'holiday', 'times');

        return new LiturgicalScheduleResource($liturgicalSchedule);
    }

    #[Authorize('update', 'liturgical_schedule')]
    public function update(UpdateLiturgicalScheduleRequest $request, LiturgicalSchedule $liturgicalSchedule): LiturgicalScheduleResource
    {
        $data = $request->validated();
        $times = $data['times'] ?? null;

        unset($data['times']);

        DB::transaction(function () use ($liturgicalSchedule, $data, $times) {
            $liturgicalSchedule->update($data);

            // Update times if provided
            if ($times !== null) {
                // Delete existing times
                $liturgicalSchedule->times()->delete();

                // Create new times
                foreach ($times as $time) {
                    $liturgicalSchedule->times()->create($time);
                }
            }
        });

        $liturgicalSchedule->load('times', 'holiday');

        return new LiturgicalScheduleResource($liturgicalSchedule);
    }

    #[Authorize('delete', 'liturgical_schedule')]
    public function destroy(Request $request, LiturgicalSchedule $liturgicalSchedule): Response
    {
        DB::transaction(function () use ($liturgicalSchedule) {
            $liturgicalSchedule->times()->delete();
            $liturgicalSchedule->delete();
        });

        return response()->noContent();
    }
}
