<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\JsonResponse;

class DropdownController extends Controller
{
    public function roles(): JsonResponse
    {
        $roles = Role::all(['id', 'name', 'slug']);

        return response()->json([
            'data' => $roles,
        ]);
    }
}
