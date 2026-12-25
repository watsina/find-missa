<?php

namespace App\Http\Controllers\Acl;

use App\Models\Permission;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;

class PermissionsController extends Controller
{
    /**
     * Get permissions grouped by category from config.
     */
    public function categories(): JsonResponse
    {
        return response()->json(['data' => Permission::groupedByCategory()]);
    }
}
