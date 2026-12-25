<?php

namespace App\Http\Controllers;

use App\Models\Church;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\AdorationChapel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use App\Http\Resources\AdorationChapelResource;
use App\Http\Requests\AdorationChapel\StoreAdorationChapelRequest;
use App\Http\Requests\AdorationChapel\UpdateAdorationChapelRequest;

class AdorationChapelController extends Controller
{
    public function show(Request $request, Church $church): AdorationChapelResource
    {
        $chapel = $church->adorationChapel()->firstOrFail();

        Gate::authorize('view', $chapel);

        $chapel->loadMissing('schedules.dayDetails', 'exceptions');

        return new AdorationChapelResource($chapel);
    }

    public function store(StoreAdorationChapelRequest $request, Church $church): AdorationChapelResource
    {
        Gate::authorize('create', AdorationChapel::class);

        abort_if($church->adorationChapel()->exists(), 422, 'This church already has an adoration chapel.');

        $chapel = $church->adorationChapel()->create($request->validated());

        $chapel->load('schedules.dayDetails', 'exceptions');

        return new AdorationChapelResource($chapel);
    }

    public function update(UpdateAdorationChapelRequest $request, Church $church): AdorationChapelResource
    {
        $chapel = $church->adorationChapel()->firstOrFail();

        Gate::authorize('update', $chapel);

        $chapel->update($request->validated());

        $chapel->load('schedules.dayDetails', 'exceptions');

        return new AdorationChapelResource($chapel);
    }

    public function destroy(Request $request, Church $church): Response
    {
        $chapel = $church->adorationChapel()->firstOrFail();

        Gate::authorize('delete', $chapel);

        DB::transaction(function () use ($chapel) {
            foreach ($chapel->schedules as $schedule) {
                $schedule->dayDetails()->delete();
            }
            $chapel->schedules()->delete();
            $chapel->exceptions()->delete();
            $chapel->delete();
        });

        return response()->noContent();
    }
}
