<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Requests\ProfileUpdateRequest;

class ProfileController extends Controller
{
    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): UserResource
    {
        $data = $request->validated();

        if (isset($data['photo'])) {
            $request->user()->updateProfilePhoto($data['photo']);
        }

        $request->user()->fill([
            'name' => $data['name'],
            'email' => $data['email'],
        ]);

        $request->user()->save();

        return new UserResource($request->user());
    }
}
