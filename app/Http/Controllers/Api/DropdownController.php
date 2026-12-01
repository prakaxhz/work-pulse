<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;

class DropdownController extends Controller
{
    public function roles()
    {
        $roles = Role::all(['id', 'name', 'slug']);

        return response()->json([
            'data' => $roles,
        ]);
    }
}
