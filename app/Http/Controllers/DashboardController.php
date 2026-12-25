<?php

namespace App\Http\Controllers;

use App\Models\Church;
use App\Models\Parish;
use App\Models\Priest;
use App\Models\Diocese;
use App\Models\SubParish;
use App\Models\ActivitySchedule;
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
            'activities' => ActivitySchedule::count(),
        ]]);
    }
}
