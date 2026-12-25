<?php

namespace App\Http\Controllers;

use App\Models\Priest;
use Illuminate\Http\Request;
use App\Http\Requests\PriestRequest;
use App\Http\Resources\PriestResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PriestController extends Controller
{
    #[Authorize('viewAny', Priest::class)]
    public function index(Request $request): AnonymousResourceCollection
    {
        return PriestResource::collection(
            Priest::search($request->search)
                ->query(fn ($query) => $query->with('parish:id,name,city'))
                ->paginate($this->getItemsPerPage($request))
        );
    }

    #[Authorize('create', Priest::class)]
    public function store(PriestRequest $request): PriestResource
    {
        $priest = Priest::create($request->validated());

        return new PriestResource($priest->load('parish:id,name,city'));
    }

    #[Authorize('update', 'priest')]
    public function update(PriestRequest $request, Priest $priest): PriestResource
    {
        $priest->update($request->validated());

        return new PriestResource($priest->load('parish:id,name,city'));
    }
}
