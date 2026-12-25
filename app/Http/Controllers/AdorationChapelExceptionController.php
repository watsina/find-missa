<?php

namespace App\Http\Controllers;

use App\Models\Church;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use App\Models\AdorationChapelException;
use App\Http\Resources\AdorationChapelExceptionResource;
use App\Http\Requests\AdorationChapel\AdorationChapelExceptionRequest;

class AdorationChapelExceptionController extends Controller
{
    public function store(AdorationChapelExceptionRequest $request, Church $church): AdorationChapelExceptionResource
    {
        $chapel = $church->adorationChapel()->firstOrFail();

        Gate::authorize('update', $chapel);

        $exception = $chapel->exceptions()->create($request->validated());

        return new AdorationChapelExceptionResource($exception);
    }

    public function update(AdorationChapelExceptionRequest $request, Church $church, AdorationChapelException $exception): AdorationChapelExceptionResource
    {
        $chapel = $church->adorationChapel()->firstOrFail();

        Gate::authorize('update', $chapel);

        abort_unless($exception->adorationChapel()->is($chapel), 404);

        $exception->update($request->validated());

        return new AdorationChapelExceptionResource($exception);
    }

    public function destroy(Church $church, AdorationChapelException $exception): Response
    {
        $chapel = $church->adorationChapel()->firstOrFail();

        Gate::authorize('update', $chapel);

        abort_unless($exception->adorationChapel()->is($chapel), 404);

        $exception->delete();

        return response()->noContent();
    }
}
