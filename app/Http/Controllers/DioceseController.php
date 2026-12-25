<?php

namespace App\Http\Controllers;

use App\Models\Diocese;
use Illuminate\Http\Request;
use App\Http\Requests\DioceseRequest;
use App\Http\Resources\DioceseResource;
use App\Http\Resources\DioceseCollection;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class DioceseController extends Controller
{
    #[Authorize('viewAny', Diocese::class)]
    public function index(Request $request): DioceseCollection
    {
        $dioceses = Diocese::search($request->search)
            ->query(fn ($q) => $q->withCount('parishes'))
            ->paginate($perPage = $this->getItemsPerPage($request), $pageName = 'page', $page = $request->page ?? 1);

        return new DioceseCollection($dioceses);
    }

    #[Authorize('create', Diocese::class)]
    public function store(DioceseRequest $request): DioceseResource
    {
        $diocese = Diocese::create($request->validated());

        $diocese->loadMissing('parishes');

        return new DioceseResource($diocese);
    }

    #[Authorize('view', 'diocese')]
    public function show(Request $request, Diocese $diocese): DioceseResource
    {
        $diocese->loadMissing('parishes');

        return new DioceseResource($diocese);
    }

    #[Authorize('update', 'diocese')]
    public function update(DioceseRequest $request, Diocese $diocese): DioceseResource
    {
        $diocese->update($request->validated());

        $diocese->loadMissing('parishes');

        return new DioceseResource($diocese);
    }

    #[Authorize('update', 'diocese')]
    public function syncCodeName(Request $request, Diocese $diocese): DioceseResource
    {
        $diocese->generateCodeName();
        $diocese->save();

        return new DioceseResource($diocese);
    }
}
