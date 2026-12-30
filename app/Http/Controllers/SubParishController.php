<?php

namespace App\Http\Controllers;

use App\Models\Church;
use App\Models\SubParish;
use Illuminate\Http\Request;
use App\Http\Requests\SubParishRequest;
use App\Http\Resources\SubParishResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SubParishController extends Controller
{
    #[Authorize('viewAny', SubParish::class)]
    public function index(Request $request): AnonymousResourceCollection
    {
        return SubParishResource::collection(
            SubParish::search($request->search)
                ->query(fn ($query) => $query->with('parish')->withCount('churches'))
                ->paginate($this->getItemsPerPage($request))
        );
    }

    #[Authorize('create', SubParish::class)]
    public function store(SubParishRequest $request): SubParishResource
    {
        $subParish = SubParish::create($request->validated());

        return new SubParishResource($subParish->load('parish'));
    }

    #[Authorize('view', 'sub_parish')]
    public function show(SubParish $subParish): SubParishResource
    {
        $this->loadVisible($subParish, ['churches' => Church::class]);

        return new SubParishResource($subParish->load('parish'));
    }

    #[Authorize('update', 'sub_parish')]
    public function update(SubParishRequest $request, SubParish $subParish): SubParishResource
    {
        $subParish->update($request->validated());

        return new SubParishResource($subParish->load('parish'));
    }

    #[Authorize('update', 'sub_parish')]
    public function syncCodeName(SubParish $subParish): SubParishResource
    {
        $subParish->generateCodeName();
        $subParish->save();

        return new SubParishResource($subParish);
    }
}
