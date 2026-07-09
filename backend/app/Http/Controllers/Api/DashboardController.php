<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json([
            'data' => [
                'total' => $request->user()->tasks()->count(),
                'pending' => $request->user()->tasks()->where('status', 'pending')->count(),
                'in_progress' => $request->user()->tasks()->where('status', 'in_progress')->count(),
                'done' => $request->user()->tasks()->where('status', 'done')->count(),
            ],
        ]);
    }
}
