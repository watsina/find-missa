<?php

namespace App\Http\Controllers\AppUsers;

use Carbon\CarbonImmutable;
use UnexpectedValueException;
use App\Services\DailyReadings;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReadingsRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Resources\Json\JsonResource;

class ShowReadingsController extends Controller
{
    public function __invoke(ReadingsRequest $request, DailyReadings $readings): JsonResource
    {
        try {
            return JsonResource::make($readings->on(CarbonImmutable::parse($request->validated('date'))));
        } catch (RequestException|ConnectionException|UnexpectedValueException $exception) {
            report($exception);
            abort(502, 'The readings can\'t be loaded right now. Please try again later.');
        }
    }
}
