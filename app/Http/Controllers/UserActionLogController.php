<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\SpecialDay;
use App\Models\UserActionLog;
use Illuminate\Support\Facades\Gate;
use App\Http\Resources\UserActionLogResource;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserActionLogController extends Controller
{
    /**
     * Show what people did in the current team, newest first.
     */
    public function __invoke(): AnonymousResourceCollection
    {
        Gate::authorize('action-logs.read');

        $logs = UserActionLog::with('user')->latest('occurred_at')->latest('id')->cursorPaginate(20);

        // Old entries can be about kinds of records that the app no longer has.
        $logs->getCollection()
            ->whereIn('entity_type', array_keys(Relation::morphMap()))
            ->load(['entity' => fn (MorphTo $entity) => $entity->morphWith([Schedule::class => ['church'], SpecialDay::class => ['place']])]);

        return UserActionLogResource::collection($logs);
    }
}
