<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\CountryData;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\CountryDataRequest;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Download all data of a country, or replace it with such a file.
 */
class CountryDataController extends Controller
{
    public function show(Request $request, CountryData $countryData): StreamedResponse
    {
        $team = $request->user()->currentTeam;

        return response()->streamDownload(
            fn () => print $countryData->export($team),
            $countryData->fileName($team),
            ['Content-Type' => 'application/json'],
        );
    }

    public function update(CountryDataRequest $request, CountryData $countryData): JsonResponse
    {
        $data = $request->contents();

        return response()->json([
            'imported' => $countryData->import($request->user(), $data),
            // Temporary: see OldCountryData.
            'notes' => $data['notes'] ?? [],
        ]);
    }
}
