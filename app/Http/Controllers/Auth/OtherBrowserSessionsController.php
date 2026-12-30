<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class OtherBrowserSessionsController extends Controller
{
    /**
     * Log out everywhere except in this browser.
     *
     * Laravel saves a new hash of the same password. Sanctum then ends every
     * session that still has the old one, on its next request.
     */
    public function destroy(Request $request): Response
    {
        $validated = $request->validate(['password' => ['required', 'current_password']]);

        Auth::logoutOtherDevices($validated['password']);

        return response()->noContent();
    }
}
