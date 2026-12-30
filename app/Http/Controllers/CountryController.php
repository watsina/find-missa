<?php

namespace App\Http\Controllers;

use App\Models\Team;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class CountryController extends Controller
{
    /**
     * List the countries that don't have a team yet, for the form of a new team.
     */
    #[Authorize('create', Team::class)]
    public function __invoke(): JsonResponse
    {
        $taken = Team::pluck('country')->all();

        return response()->json(['data' => array_values(array_diff(config('countries'), $taken))]);
    }
}
