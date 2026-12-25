<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\OneTimeActivity;
use Illuminate\Database\Eloquent\Builder;
use App\Http\Resources\OneTimeActivityResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\OneTimeActivity\StoreOneTimeActivityRequest;
use App\Http\Requests\OneTimeActivity\UpdateOneTimeActivityRequest;

class OneTimeActivityController extends Controller
{
    #[Authorize('viewAny', OneTimeActivity::class)]
    public function index(Request $request): AnonymousResourceCollection
    {
        $oneTimeActivities = OneTimeActivity::query()
            ->with('church:id,name')
            ->when($request->has('church_id'), function (Builder $query) use ($request) {
                $query->forChurch((int) $request->input('church_id'));
            })
            ->when($request->has('type'), function (Builder $query) use ($request) {
                $query->where('type', $request->input('type'));
            })
            ->when($request->has('date'), function (Builder $query) use ($request) {
                $query->onDate($request->input('date'));
            })
            ->when($request->has('date_from'), function (Builder $query) use ($request) {
                $query->whereDate('date', '>=', $request->input('date_from'));
            })
            ->when($request->has('date_to'), function (Builder $query) use ($request) {
                $query->whereDate('date', '<=', $request->input('date_to'));
            })
            ->orderBy('date', 'asc')
            ->orderBy('start_time', 'asc')
            ->paginate(perPage: $this->getItemsPerPage($request), pageName: 'page', page: $request->page ?? 1);

        return OneTimeActivityResource::collection($oneTimeActivities);
    }

    #[Authorize('create', OneTimeActivity::class)]
    public function store(StoreOneTimeActivityRequest $request): OneTimeActivityResource
    {
        $oneTimeActivity = OneTimeActivity::create($request->validated());

        return new OneTimeActivityResource($oneTimeActivity);
    }

    #[Authorize('view', 'one_time_activity')]
    public function show(Request $request, OneTimeActivity $oneTimeActivity): OneTimeActivityResource
    {
        $oneTimeActivity->loadMissing('church');

        return new OneTimeActivityResource($oneTimeActivity);
    }

    #[Authorize('update', 'one_time_activity')]
    public function update(UpdateOneTimeActivityRequest $request, OneTimeActivity $oneTimeActivity): OneTimeActivityResource
    {
        $oneTimeActivity->update($request->validated());

        return new OneTimeActivityResource($oneTimeActivity);
    }

    #[Authorize('delete', 'one_time_activity')]
    public function destroy(Request $request, OneTimeActivity $oneTimeActivity): Response
    {
        $oneTimeActivity->delete();

        return response()->noContent();
    }
}
