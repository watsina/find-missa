<?php

namespace App\Http\Controllers;

use App\Models\GlobalActivityTimeException;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use App\Http\Requests\GlobalActivityTimeExceptionRequest;

class GlobalActivityTimeExceptionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', GlobalActivityTimeException::class)]
    public function index()
    {
        return GlobalActivityTimeException::paginate(10)->toResourceCollection();
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', GlobalActivityTimeException::class)]
    public function store(GlobalActivityTimeExceptionRequest $request)
    {
        $activityTimeException = GlobalActivityTimeException::create($request->validated());

        return $activityTimeException->toResource();
    }

    /**
     * Display the specified resource.
     */
    #[Authorize('view', 'global_activity_time_exception')]
    public function show(GlobalActivityTimeException $globalActivityTimeException)
    {
        return $globalActivityTimeException->toResource();
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'global_activity_time_exception')]
    public function update(GlobalActivityTimeExceptionRequest $request, GlobalActivityTimeException $globalActivityTimeException)
    {
        $globalActivityTimeException->update($request->validated());

        return $globalActivityTimeException->toResource();
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'global_activity_time_exception')]
    public function destroy(GlobalActivityTimeException $globalActivityTimeException)
    {
        $globalActivityTimeException->delete();

        return response()->noContent();
    }
}
