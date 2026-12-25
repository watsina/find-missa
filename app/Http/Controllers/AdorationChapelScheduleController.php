<?php

namespace App\Http\Controllers;

use App\Models\Church;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use App\Models\AdorationChapelSchedule;
use App\Http\Resources\AdorationChapelScheduleResource;
use App\Http\Requests\AdorationChapel\StoreAdorationChapelScheduleRequest;
use App\Http\Requests\AdorationChapel\UpdateAdorationChapelScheduleRequest;

class AdorationChapelScheduleController extends Controller
{
    public function store(StoreAdorationChapelScheduleRequest $request, Church $church): AdorationChapelScheduleResource
    {
        $chapel = $church->adorationChapel()->firstOrFail();

        Gate::authorize('update', $chapel);

        $data = $request->validated();
        $dayDetails = $data['day_details'] ?? [];
        unset($data['day_details']);

        $schedule = DB::transaction(function () use ($chapel, $data, $dayDetails) {
            $schedule = $chapel->schedules()->create($data);

            foreach ($dayDetails as $detail) {
                $schedule->dayDetails()->create($detail);
            }

            return $schedule;
        });

        $schedule->load('dayDetails');

        return new AdorationChapelScheduleResource($schedule);
    }

    public function update(UpdateAdorationChapelScheduleRequest $request, Church $church, AdorationChapelSchedule $schedule): AdorationChapelScheduleResource
    {
        $chapel = $church->adorationChapel()->firstOrFail();

        Gate::authorize('update', $chapel);

        abort_unless($schedule->adorationChapel()->is($chapel), 404);

        $data = $request->validated();
        $dayDetails = $data['day_details'] ?? null;
        unset($data['day_details']);

        DB::transaction(function () use ($schedule, $data, $dayDetails) {
            $schedule->update($data);

            if ($dayDetails !== null) {
                $schedule->dayDetails()->delete();

                foreach ($dayDetails as $detail) {
                    $schedule->dayDetails()->create($detail);
                }
            }
        });

        $schedule->load('dayDetails');

        return new AdorationChapelScheduleResource($schedule);
    }

    public function destroy(Church $church, AdorationChapelSchedule $schedule): Response
    {
        $chapel = $church->adorationChapel()->firstOrFail();

        Gate::authorize('update', $chapel);

        abort_unless($schedule->adorationChapel()->is($chapel), 404);

        DB::transaction(function () use ($schedule) {
            $schedule->dayDetails()->delete();
            $schedule->delete();
        });

        return response()->noContent();
    }
}
