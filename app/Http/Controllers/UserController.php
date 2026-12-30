<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * For super admins only (see routes/api.php).
 */
class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return UserResource::collection(
            User::search($request->search)->paginate($this->getItemsPerPage($request))
        );
    }

    public function store(UserRequest $request): UserResource
    {
        $user = User::create($request->safe(['name', 'email']));

        return new UserResource($user);
    }

    public function update(UserRequest $request, User $user): UserResource
    {
        $user->update($request->safe(['name', 'email']));

        return new UserResource($user);
    }
}
