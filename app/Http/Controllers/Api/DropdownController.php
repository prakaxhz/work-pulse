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

    public function status(): JsonResponse
    {
        $event_status = [
            'immediately' => 'Immediately',
            '1_hour' => '1 Hour',
            '2_hours' => '2 Hours',
            '1_day' => '1 Day',
        ];

        return response()->json([
            'event_status' => $event_status,
        ]);
    }
}
