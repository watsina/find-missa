<?php

namespace App\Http\Controllers;

use App\Models\Church;
use App\Enums\ScheduleScope;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\ScheduleOverride;
use App\Http\Requests\ScheduleOverrideRequest;
use App\Http\Resources\ScheduleOverrideResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ScheduleOverrideController extends Controller
{
    /**
     * List the overrides, for one diocese or for one church. For a church, this
     * includes the ones of its diocese.
     */
    #[Authorize('viewAny', ScheduleOverride::class)]
    public function index(Request $request): AnonymousResourceCollection
    {
        return ScheduleOverrideResource::collection(
            ScheduleOverride::query()
                ->when($request->integer('church_id'), function ($query, int $id) {
                    $church = Church::findOrFail($id);
                    $query->applicableToChurch($church, $church->diocese_id);
                })
                ->when($request->integer('diocese_id'), fn ($query, int $id) => $query
                    ->where('scope_type', ScheduleScope::Diocese)
                    ->where('scope_id', $id))
                ->orderByDesc('start_date')
                ->orderByDesc('id')
                ->paginate($this->getItemsPerPage($request))
        );
    }

    #[Authorize('create', ScheduleOverride::class)]
    public function store(ScheduleOverrideRequest $request): ScheduleOverrideResource
    {
        return ScheduleOverrideResource::make(ScheduleOverride::create($request->validated())->refresh());
    }

    #[Authorize('update', 'schedule_override')]
    public function update(ScheduleOverrideRequest $request, ScheduleOverride $scheduleOverride): ScheduleOverrideResource
    {
        $scheduleOverride->update($request->validated());

        return ScheduleOverrideResource::make($scheduleOverride);
    }

    #[Authorize('delete', 'schedule_override')]
    public function destroy(ScheduleOverride $scheduleOverride): Response
    {
        $scheduleOverride->delete();

        return response()->noContent();
    }
}
