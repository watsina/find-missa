<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\Church;
use App\Models\Parish;
use App\Models\Priest;
use App\Models\Diocese;
use App\Models\Schedule;
use App\Models\SubParish;
use App\Models\SpecialDay;
use Illuminate\Http\Request;
use App\Models\PublicHoliday;
use App\Calendar\MissingTimes;
use Illuminate\Http\JsonResponse;
use App\Http\Resources\PublicHolidayResource;

class DashboardController extends Controller
{
    /**
     * Count what the current team manages, and say what needs attention.
     */
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json([
            'stats' => [
                'dioceses' => Diocese::count(),
                'parishes' => Parish::count(),
                'subParishes' => SubParish::count(),
                'churches' => Church::count(),
                'priests' => Priest::count(),
                'schedules' => Schedule::count(),
            ],
            'public_holidays' => $request->user()->can('create', PublicHoliday::class) ? [
                'missing_years' => PublicHoliday::missingYears(),
                'unconfirmed' => PublicHolidayResource::collection(PublicHoliday::unconfirmedSoon()->get()),
            ] : null,
            // Church pages are where people add them.
            'missing_times' => $request->user()->can('create', SpecialDay::class) && $request->user()->can('viewAny', Church::class)
                ? MissingTimes::for(Team::findOrFail(Team::currentId()))
                : [],
        ]);
    }
}
