<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\ScheduleOverride;
use Illuminate\Database\Eloquent\Builder;
use App\Http\Resources\ScheduleOverrideResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\ScheduleOverride\StoreScheduleOverrideRequest;
use App\Http\Requests\ScheduleOverride\UpdateScheduleOverrideRequest;

class ScheduleOverrideController extends Controller
{
    #[Authorize('viewAny', ScheduleOverride::class)]
    public function index(Request $request): AnonymousResourceCollection
    {
        $scheduleOverrides = ScheduleOverride::query()
            ->when($request->has('scope_type'), function (Builder $query) use ($request) {
                $query->where('scope_type', $request->input('scope_type'));
            })
            ->when($request->has('scope_id'), function (Builder $query) use ($request) {
                $query->where('scope_id', (int) $request->input('scope_id'));
            })
            ->when($request->has('church_id'), function (Builder $query) use ($request) {
                $query->forChurch((int) $request->input('church_id'));
            })
            ->when($request->has('diocese_id'), function (Builder $query) use ($request) {
                $query->forDiocese((int) $request->input('diocese_id'));
            })
            ->when($request->has('date'), function (Builder $query) use ($request) {
                $query->coversDate($request->input('date'));
            })
            ->when($request->has('is_active'), function (Builder $query) use ($request) {
                $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
            })
            ->orderBy('start_date', 'asc')
            ->paginate(perPage: $this->getItemsPerPage($request), pageName: 'page', page: $request->page ?? 1);

        return ScheduleOverrideResource::collection($scheduleOverrides);
    }

    #[Authorize('create', ScheduleOverride::class)]
    public function store(StoreScheduleOverrideRequest $request): ScheduleOverrideResource
    {
        $scheduleOverride = ScheduleOverride::create($request->validated());

        return new ScheduleOverrideResource($scheduleOverride);
    }

    #[Authorize('view', 'schedule_override')]
    public function show(Request $request, ScheduleOverride $scheduleOverride): ScheduleOverrideResource
    {
        return new ScheduleOverrideResource($scheduleOverride);
    }

    #[Authorize('update', 'schedule_override')]
    public function update(UpdateScheduleOverrideRequest $request, ScheduleOverride $scheduleOverride): ScheduleOverrideResource
    {
        $scheduleOverride->update($request->validated());

        return new ScheduleOverrideResource($scheduleOverride);
    }

    #[Authorize('delete', 'schedule_override')]
    public function destroy(Request $request, ScheduleOverride $scheduleOverride): Response
    {
        $scheduleOverride->delete();

        return response()->noContent();
    }
}
