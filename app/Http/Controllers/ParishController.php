<?php

namespace App\Http\Controllers;

use App\Models\Church;
use App\Models\Parish;
use App\Models\Priest;
use App\Models\SubParish;
use Illuminate\Http\Request;
use App\Http\Requests\ParishRequest;
use App\Http\Resources\ParishResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ParishController extends Controller
{
    #[Authorize('viewAny', Parish::class)]
    public function index(Request $request): AnonymousResourceCollection
    {
        return ParishResource::collection(
            Parish::search($request->search)
                ->query(fn ($query) => $query->with('diocese')->withCount('churches', 'subParishes'))
                ->paginate($this->getItemsPerPage($request))
        );
    }

    #[Authorize('create', Parish::class)]
    public function store(ParishRequest $request): ParishResource
    {
        $parish = Parish::create($request->validated());

        return new ParishResource($parish->load('diocese'));
    }

    #[Authorize('view', 'parish')]
    public function show(Parish $parish): ParishResource
    {
        $this->loadVisible($parish, [
            'subParishes' => SubParish::class,
            'churches' => Church::class,
            'priests' => Priest::class,
        ]);

        return new ParishResource($parish->load('diocese'));
    }

    #[Authorize('update', 'parish')]
    public function update(ParishRequest $request, Parish $parish): ParishResource
    {
        $parish->update($request->validated());

        return new ParishResource($parish->load('diocese'));
    }

    #[Authorize('update', 'parish')]
    public function syncCodeName(Parish $parish): ParishResource
    {
        $parish->generateCodeName();
        $parish->save();

        return new ParishResource($parish);
    }
}
