<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use App\Enums\HolidayType;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\HolidayInstance;
use App\Services\HolidayService;
use App\Http\Resources\HolidayResource;
use App\Http\Resources\HolidayInstanceResource;
use App\Http\Requests\Holiday\StoreHolidayRequest;
use App\Http\Requests\Holiday\UpdateHolidayRequest;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class HolidayController extends Controller
{
    public function __construct(
        private readonly HolidayService $holidayService
    ) {}

    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', Holiday::class)]
    public function index(Request $request): AnonymousResourceCollection
    {
        $teamId = $request->user()->currentTeam?->id;

        $holidays = Holiday::search($request->search)
            ->query(function ($query) use ($request, $teamId) {
                $query->availableForTeam($teamId);

                // Filter by type
                if ($request->has('type')) {
                    $type = HolidayType::tryFrom($request->type);
                    if ($type) {
                        $query->ofType($type);
                    }
                }

                // Filter by holy days of obligation
                if ($request->has('is_holy_day_of_obligation')) {
                    if ($request->boolean('is_holy_day_of_obligation')) {
                        $query->holyDaysOfObligation();
                    }
                }

                // Filter by universal/team-specific
                if ($request->has('is_universal')) {
                    $request->boolean('is_universal')
                        ? $query->universal()
                        : $query->teamSpecific();
                }

                // Filter by moveable feasts
                if ($request->has('is_moveable')) {
                    if ($request->boolean('is_moveable')) {
                        $query->moveable();
                    }
                }

                $query->orderBy('name');
            })
            ->paginate($perPage = $this->getItemsPerPage($request), $pageName = 'page', $page = $request->page ?? 1);

        return HolidayResource::collection($holidays);
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', Holiday::class)]
    public function store(StoreHolidayRequest $request): HolidayResource
    {
        $data = $request->validated();

        // Team-specific holidays get the current team's ID
        if (! ($data['is_universal'] ?? true)) {
            $data['team_id'] = $request->user()->currentTeam?->id;
        }

        $holiday = Holiday::create($data);

        return new HolidayResource($holiday);
    }

    /**
     * Display the specified resource.
     */
    #[Authorize('view', 'holiday')]
    public function show(Holiday $holiday): HolidayResource
    {
        return new HolidayResource($holiday);
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'holiday')]
    public function update(UpdateHolidayRequest $request, Holiday $holiday): HolidayResource
    {
        $holiday->update($request->validated());

        // Clear cached instances since the definition changed
        $this->holidayService->clearInstancesForHoliday($holiday);

        return new HolidayResource($holiday);
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'holiday')]
    public function destroy(Holiday $holiday): Response
    {
        // Instances are cascaded via foreign key
        $holiday->delete();

        return response()->noContent();
    }

    /**
     * Get holiday instances for a specific year.
     */
    #[Authorize('viewAny', Holiday::class)]
    public function instances(Request $request, int $year): AnonymousResourceCollection
    {
        $teamId = $request->user()->currentTeam?->id;
        $instances = $this->holidayService->computeInstancesForYear($year, $teamId);

        // Load the holiday relationship for all instances at once to avoid N+1
        // Use loadMissing via each since computeInstancesForYear returns a regular Collection
        $instanceIds = $instances->pluck('id')->filter();
        if ($instanceIds->isNotEmpty()) {
            $loadedInstances = HolidayInstance::whereIn('id', $instanceIds)
                ->with('holiday')
                ->get()
                ->keyBy('id');

            $instances = $instances->map(function ($instance) use ($loadedInstances) {
                return $loadedInstances->get($instance->id) ?? $instance;
            });
        }

        return HolidayInstanceResource::collection($instances);
    }
}
