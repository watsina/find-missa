<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PublicHoliday;
use Illuminate\Http\Response;
use App\Http\Requests\PublicHolidayRequest;
use App\Http\Resources\PublicHolidayResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicHolidayController extends Controller
{
    #[Authorize('viewAny', PublicHoliday::class)]
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['year' => ['nullable', 'integer', 'between:1900,2200']]);

        return PublicHolidayResource::collection(
            PublicHoliday::whereYear('date', $request->integer('year', now()->year))->orderBy('date')->get()
        );
    }

    #[Authorize('create', PublicHoliday::class)]
    public function store(PublicHolidayRequest $request): PublicHolidayResource
    {
        return PublicHolidayResource::make(PublicHoliday::create($request->validated())->refresh());
    }

    /**
     * Update a public holiday. One that is cancelled is an ordinary day, until
     * it is restored.
     */
    #[Authorize('update', 'public_holiday')]
    public function update(PublicHolidayRequest $request, PublicHoliday $publicHoliday): PublicHolidayResource
    {
        $publicHoliday->update($request->validated());

        return PublicHolidayResource::make($publicHoliday);
    }

    #[Authorize('delete', 'public_holiday')]
    public function destroy(PublicHoliday $publicHoliday): Response
    {
        $publicHoliday->delete();

        return response()->noContent();
    }
}
