<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use App\Http\Requests\HolidayRequest;
use App\Http\Resources\HolidayResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class CustomiseHolidayController extends Controller
{
    /**
     * Give the current country its own version of a shared holiday. It has the
     * same slug, so it takes the place of the shared one everywhere.
     */
    #[Authorize('create', Holiday::class)]
    public function __invoke(HolidayRequest $request, Holiday $holiday): HolidayResource
    {
        abort_unless($holiday->isShared(), 404);

        $version = Holiday::updateOrCreate(
            ['slug' => $holiday->slug, 'team_id' => $request->user()->current_team_id],
            $request->holiday()
        );

        return HolidayResource::make($version->refresh()->loadExists('sharedVersion'));
    }
}
