<?php

namespace App\Http\Controllers;

use App\Services\Agent\CopilotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CopilotCancelController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'request_id' => ['required', 'string', 'min:6', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
        ]);

        CopilotService::markCancelled((int) $request->user()->id, $validated['request_id']);

        return response()->json([
            'cancelled' => true,
        ]);
    }
}
