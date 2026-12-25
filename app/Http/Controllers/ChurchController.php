<?php

namespace App\Http\Controllers;

use App\Models\Church;
use App\Models\Parish;
use App\Models\SubParish;
use Illuminate\Http\Request;
use App\Http\Requests\ChurchRequest;
use App\Http\Resources\ChurchResource;
use App\Http\Resources\ChurchCollection;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class ChurchController extends Controller
{
    #[Authorize('viewAny', Church::class)]
    public function index(Request $request): ChurchCollection
    {
        $churches = Church::search($request->search)
            ->query(fn ($q) => $q->with('parishable:id,name,city'))
            ->paginate($perPage = $this->getItemsPerPage($request), $pageName = 'page', $page = $request->page ?? 1);

        return new ChurchCollection($churches);
    }

    #[Authorize('create', Church::class)]
    public function store(ChurchRequest $request): ChurchResource
    {
        $church = Church::create($request->safe()->except('parishable_id'));
        $data = $request->validated();

        $parish = $data['type'] === 'sub-parish'
            ? SubParish::findOrFail($data['parishable_id'])
            : Parish::findOrFail($data['parishable_id']);

        $church->parishable()->associate($parish)->save();

        $church->loadMissing('activities', 'parishable:id,name,city');

        return new ChurchResource($church);
    }

    #[Authorize('view', 'church')]
    public function show(Request $request, Church $church): ChurchResource
    {
        $church->loadMissing('activities', 'parishable:id,name,city');

        return new ChurchResource($church);
    }

    #[Authorize('update', 'church')]
    public function update(ChurchRequest $request, Church $church): ChurchResource
    {
        $church->update($request->safe()->except('parishable_id'));
        $data = $request->validated();

        if (isset($data['parishable_id'])) {
            $parish = $data['type'] === 'sub-parish'
                ? SubParish::findOrFail($data['parishable_id'])
                : Parish::findOrFail($data['parishable_id']);

            $church->parishable()->associate($parish)->save();
        }

        $church->loadMissing('activities', 'parishable:id,name,city');

        return new ChurchResource($church);
    }

    #[Authorize('update', 'church')]
    public function syncCodeName(Request $request, Church $church): ChurchResource
    {
        $church->generateCodeName();
        $church->save();

        return new ChurchResource($church);
    }
}
