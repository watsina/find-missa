<?php

namespace App\Http\Controllers;

use App\Models\Church;
use Illuminate\Http\Request;
use App\Http\Requests\ChurchRequest;
use App\Http\Resources\ChurchResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ChurchController extends Controller
{
    #[Authorize('viewAny', Church::class)]
    public function index(Request $request): AnonymousResourceCollection
    {
        return ChurchResource::collection(
            Church::search($request->search)
                ->query(fn ($query) => $query->with('parishable:id,name,city'))
                ->paginate($this->getItemsPerPage($request))
        );
    }

    #[Authorize('create', Church::class)]
    public function store(ChurchRequest $request): ChurchResource
    {
        return $this->save(new Church, $request);
    }

    #[Authorize('view', 'church')]
    public function show(Church $church): ChurchResource
    {
        return new ChurchResource($church->load('parishable:id,name,city'));
    }

    #[Authorize('update', 'church')]
    public function update(ChurchRequest $request, Church $church): ChurchResource
    {
        return $this->save($church, $request);
    }

    #[Authorize('update', 'church')]
    public function syncCodeName(Church $church): ChurchResource
    {
        $church->generateCodeName();
        $church->save();

        return new ChurchResource($church);
    }

    protected function save(Church $church, ChurchRequest $request): ChurchResource
    {
        $church->fill($request->safe()->except('parishable_id'));

        $church->parishable()->associate($request->parishableClass()::findOrFail($request->validated('parishable_id')));
        $church->save();

        return new ChurchResource($church->load('parishable:id,name,city'));
    }
}
