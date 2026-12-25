<?php

namespace App\Http\Controllers;

use App\Models\SubParish;
use Illuminate\Http\Request;
use App\Http\Requests\SubParishRequest;
use App\Http\Resources\SubParishResource;
use App\Http\Resources\SubParishCollection;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class SubParishController extends Controller
{
    #[Authorize('viewAny', SubParish::class)]
    public function index(Request $request): SubParishCollection
    {
        $subParishes = SubParish::search($request->search)
            ->query(fn ($q) => $q->with('parish')->withCount('churches'))
            ->paginate($perPage = $this->getItemsPerPage($request), $pageName = 'page', $page = $request->page ?? 1);

        return new SubParishCollection($subParishes);
    }

    #[Authorize('create', SubParish::class)]
    public function store(SubParishRequest $request): SubParishResource
    {
        $subParish = SubParish::create($request->validated());

        $subParish->loadMissing('parish');

        return new SubParishResource($subParish);
    }

    #[Authorize('view', 'sub_parish')]
    public function show(Request $request, SubParish $subParish): SubParishResource
    {
        $subParish->loadMissing('parish', 'churches');

        return new SubParishResource($subParish);
    }

    #[Authorize('update', 'sub_parish')]
    public function update(SubParishRequest $request, SubParish $subParish): SubParishResource
    {
        $subParish->update($request->validated());

        return new SubParishResource($subParish);
    }

    #[Authorize('update', 'sub_parish')]
    public function syncCodeName(Request $request, SubParish $subParish): SubParishResource
    {
        $subParish->generateCodeName();
        $subParish->save();

        return new SubParishResource($subParish);
    }
}
