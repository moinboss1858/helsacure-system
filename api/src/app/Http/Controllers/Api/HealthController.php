<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;

/**
 * HealthController responds with a simple status indicator.  This
 * endpoint can be used by monitoring systems to verify that the API
 * container is running.
 */
class HealthController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['status' => 'ok']);
    }
}