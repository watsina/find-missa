<?php

namespace App\Http\Controllers;

use App\Models\Church;
use App\Models\SpecialDay;
use Carbon\CarbonImmutable;
use App\Enums\ScheduleScope;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Calendar\CountryCalendar;
use App\Http\Requests\SpecialDayRequest;
use App\Http\Resources\SpecialDayResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SpecialDayController extends Controller
{
    /**
     * List the special days of one diocese or church, by when they are next.
     * For a church, this includes the ones of its diocese. There are few, so
     * there are no pages.
     */
    #[Authorize('viewAny', SpecialDay::class)]
    public function index(Request $request): AnonymousResourceCollection
    {
        $calendar = CountryCalendar::current();

        $specialDays = SpecialDay::query()
            ->when($request->integer('church_id'), fn ($query, int $id) => $query->forChurch(Church::findOrFail($id)))
            ->when($request->integer('diocese_id'), fn ($query, int $id) => $query->where('scope_type', ScheduleScope::Diocese)->where('scope_id', $id))
            ->latest('id')
            ->get()
            // The ones that are over come last.
            ->sortBy(fn (SpecialDay $specialDay) => $specialDay->comingDays(CarbonImmutable::today(), $calendar)[0]['starts'] ?? CarbonImmutable::endOfTime());

        return SpecialDayResource::collection($specialDays);
    }

    #[Authorize('create', SpecialDay::class)]
    public function store(SpecialDayRequest $request): SpecialDayResource
    {
        return SpecialDayResource::make(SpecialDay::create($request->validated())->refresh());
    }

    #[Authorize('update', 'special_day')]
    public function update(SpecialDayRequest $request, SpecialDay $specialDay): SpecialDayResource
    {
        $specialDay->update($request->validated());

        return SpecialDayResource::make($specialDay);
    }

    #[Authorize('delete', 'special_day')]
    public function destroy(SpecialDay $specialDay): Response
    {
        $specialDay->delete();

        return response()->noContent();
    }
}
