<?php

namespace App\Http\Controllers;

use App\Models\Parish;
use App\Models\Diocese;
use Illuminate\Http\Request;
use App\Http\Requests\DioceseRequest;
use App\Http\Resources\DioceseResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DioceseController extends Controller
{
    #[Authorize('viewAny', Diocese::class)]
    public function index(Request $request): AnonymousResourceCollection
    {
        return DioceseResource::collection(
            Diocese::search($request->search)
                ->query(fn ($query) => $query->withCount('parishes'))
                ->paginate($this->getItemsPerPage($request))
        );
    }

    #[Authorize('create', Diocese::class)]
    public function store(DioceseRequest $request): DioceseResource
    {
        $diocese = Diocese::create($request->validated());

        return new DioceseResource($diocese);
    }

    #[Authorize('view', 'diocese')]
    public function show(Diocese $diocese): DioceseResource
    {
        $this->loadVisible($diocese, ['parishes' => Parish::class]);

        return new DioceseResource($diocese);
    }

    #[Authorize('update', 'diocese')]
    public function update(DioceseRequest $request, Diocese $diocese): DioceseResource
    {
        $diocese->update($request->validated());

        return new DioceseResource($diocese);
    }

    #[Authorize('update', 'diocese')]
    public function syncCodeName(Diocese $diocese): DioceseResource
    {
        $diocese->generateCodeName();
        $diocese->save();

        return new DioceseResource($diocese);
    }
}
