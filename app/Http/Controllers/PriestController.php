<?php

namespace App\Http\Controllers;

use App\Models\Priest;
use Illuminate\Http\Request;
use App\Http\Requests\PriestRequest;
use App\Http\Resources\PriestResource;
use App\Http\Resources\PriestCollection;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class PriestController extends Controller
{
    #[Authorize('viewAny', Priest::class)]
    public function index(Request $request): PriestCollection
    {
        $priests = Priest::search($request->search)
            ->query(fn ($q) => $q->with('parish:id,name,city'))
            ->paginate($perPage = $this->getItemsPerPage($request), $pageName = 'page', $page = $request->page ?? 1);

        return new PriestCollection($priests);
    }

    #[Authorize('create', Priest::class)]
    public function store(PriestRequest $request): PriestResource
    {
        $priest = Priest::create($request->validated());
        $priest->loadMissing('parish:id,name,city');

        return new PriestResource($priest);
    }

    #[Authorize('view', 'priest')]
    public function show(Request $request, Priest $priest): PriestResource
    {
        $priest->loadMissing('parish:id,name,city');

        return new PriestResource($priest);
    }

    #[Authorize('update', 'priest')]
    public function update(PriestRequest $request, Priest $priest): PriestResource
    {
        $priest->update($request->validated());

        return new PriestResource($priest);
    }
}
