<?php

namespace App\Http\Controllers;

use App\Models\Parish;
use Illuminate\Http\Request;
use App\Http\Requests\ParishRequest;
use App\Http\Resources\ParishResource;
use App\Http\Resources\ParishCollection;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class ParishController extends Controller
{
    #[Authorize('viewAny', Parish::class)]
    public function index(Request $request): ParishCollection
    {
        $parishes = Parish::search($request->search)
            ->query(fn ($q) => $q->with('diocese')->withCount('churches', 'subParishes'))
            ->paginate($perPage = $this->getItemsPerPage($request), $pageName = 'page', $page = $request->page ?? 1);

        return new ParishCollection($parishes);
    }

    #[Authorize('create', Parish::class)]
    public function store(ParishRequest $request): ParishResource
    {
        $parish = Parish::create($request->validated());

        $parish->loadMissing('diocese');

        return new ParishResource($parish);
    }

    #[Authorize('view', 'parish')]
    public function show(Request $request, Parish $parish): ParishResource
    {
        $parish->loadMissing('diocese', 'subParishes', 'churches', 'priests');

        return new ParishResource($parish);
    }

    #[Authorize('update', 'parish')]
    public function update(ParishRequest $request, Parish $parish): ParishResource
    {
        $parish->update($request->validated());

        $parish->loadMissing('diocese');

        return new ParishResource($parish);
    }

    #[Authorize('update', 'parish')]
    public function syncCodeName(Request $request, Parish $parish): ParishResource
    {
        $parish->generateCodeName();
        $parish->save();

        return new ParishResource($parish);
    }
}
