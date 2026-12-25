<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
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
            fn () => print json_encode($countryData->export($team), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            Str::slug($team->name).'-'.now()->format('Y-m-d-His').'.json',
            ['Content-Type' => 'application/json'],
        );
    }

    public function update(CountryDataRequest $request, CountryData $countryData): JsonResponse
    {
        return response()->json([
            'imported' => $countryData->import($request->user()->currentTeam, $request->contents()),
        ]);
    }
}
