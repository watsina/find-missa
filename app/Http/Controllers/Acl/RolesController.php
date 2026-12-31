<?php

namespace App\Http\Controllers\Acl;

use App\Models\Role;
use Illuminate\Http\Response;
use App\Http\Requests\RoleRequest;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Resources\RoleResource;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RolesController extends Controller
{
    #[Authorize('viewAny', Role::class)]
    public function index(): AnonymousResourceCollection
    {
        return RoleResource::collection(Role::with('permissions')->orderBy('name')->get());
    }

    #[Authorize('create', Role::class)]
    public function store(RoleRequest $request): RoleResource
    {
        return $this->save(new Role, $request);
    }

    #[Authorize('update', 'role')]
    public function update(RoleRequest $request, Role $role): RoleResource
    {
        return $this->save($role, $request);
    }

    #[Authorize('delete', 'role')]
    public function destroy(Role $role): Response
    {
        $role->delete();

        return response()->noContent();
    }

    protected function save(Role $role, RoleRequest $request): RoleResource
    {
        DB::transaction(function () use ($role, $request) {
            $role->fill($request->safe()->only('name', 'description'))->save();
            $role->syncPermissions($request->validated('permissions', []));
        });

        return new RoleResource($role->load('permissions'));
    }
}
