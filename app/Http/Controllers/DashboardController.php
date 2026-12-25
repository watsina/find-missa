<?php

namespace App\Http\Controllers;

use App\Models\Church;
use App\Models\Parish;
use App\Models\Priest;
use App\Models\Diocese;
use App\Models\Schedule;
use App\Models\SubParish;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    /**
     * Count what the current team manages.
     */
    public function __invoke(): JsonResponse
    {
        return response()->json(['stats' => [
            'dioceses' => Diocese::count(),
            'parishes' => Parish::count(),
            'subParishes' => SubParish::count(),
            'churches' => Church::count(),
            'priests' => Priest::count(),
            'schedules' => Schedule::count(),
        ]]);
    }
}
