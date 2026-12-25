<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\ActivityTimeException;
use App\Http\Requests\ActivityTimeExceptionRequest;
use App\Http\Resources\ActivityTimeExceptionResource;
use App\Http\Resources\ActivityTimeExceptionCollection;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class ActivityTimeExceptionController extends Controller
{
    #[Authorize('viewAny', ActivityTimeException::class)]
    public function index(Request $request): ActivityTimeExceptionCollection
    {
        $activityTimeExceptions = ActivityTimeException::all();

        return new ActivityTimeExceptionCollection($activityTimeExceptions);
    }

    #[Authorize('create', ActivityTimeException::class)]
    public function store(ActivityTimeExceptionRequest $request): ActivityTimeExceptionResource
    {
        $activityTimeException = ActivityTimeException::create($request->validated());

        return new ActivityTimeExceptionResource($activityTimeException);
    }

    #[Authorize('view', 'activity_time_exception')]
    public function show(Request $request, ActivityTimeException $activityTimeException): ActivityTimeExceptionResource
    {
        return new ActivityTimeExceptionResource($activityTimeException);
    }

    #[Authorize('update', 'activity_time_exception')]
    public function update(ActivityTimeExceptionRequest $request, ActivityTimeException $activityTimeException): ActivityTimeExceptionResource
    {
        $activityTimeException->update($request->validated());

        return new ActivityTimeExceptionResource($activityTimeException);
    }

    #[Authorize('delete', 'activity_time_exception')]
    public function destroy(Request $request, ActivityTimeException $activityTimeException): Response
    {
        $activityTimeException->delete();

        return response()->noContent();
    }
}
