<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Requests\HolidayRequest;
use App\Http\Resources\HolidayResource;
use Illuminate\Validation\ValidationException;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class HolidayController extends Controller
{
    /**
     * List every holiday of the current country. There are only a few dozen,
     * so there are no pages.
     */
    #[Authorize('viewAny', Holiday::class)]
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['year' => ['nullable', 'integer', 'between:1900,2200']]);

        return HolidayResource::collection(
            Holiday::availableTo($request->user()->current_team_id)
                ->withExists('sharedVersion')
                ->orderBy('name')
                ->get()
        );
    }

    #[Authorize('create', Holiday::class)]
    public function store(HolidayRequest $request): HolidayResource
    {
        return HolidayResource::make(Holiday::create([
            ...$request->holiday(),
            'slug' => $request->slug(),
            'team_id' => $request->boolean('is_shared') ? null : $request->user()->current_team_id,
        ])->refresh()->loadExists('sharedVersion'));
    }

    #[Authorize('view', 'holiday')]
    public function show(Holiday $holiday): HolidayResource
    {
        return HolidayResource::make($holiday->loadExists('sharedVersion'));
    }

    #[Authorize('update', 'holiday')]
    public function update(HolidayRequest $request, Holiday $holiday): HolidayResource
    {
        $holiday->update($request->holiday());

        return HolidayResource::make($holiday->loadExists('sharedVersion'));
    }

    /**
     * Delete a holiday. A country that deletes its own version of a shared
     * holiday uses the shared one again.
     */
    #[Authorize('delete', 'holiday')]
    public function destroy(Holiday $holiday): Response
    {
        if (! $holiday->isCustomised() && $holiday->isInUse()) {
            throw ValidationException::withMessages([
                'holiday' => "Schedules use {$holiday->name}. Delete those first, or mark the holiday as not observed.",
            ]);
        }

        $holiday->delete();

        return response()->noContent();
    }
}
