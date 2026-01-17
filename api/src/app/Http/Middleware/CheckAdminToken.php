<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * CheckAdminToken verifies that incoming API requests contain a
 * matching bearer token.  Admin routes are grouped under
 * `Route::middleware('admin.auth')` in routes/api.php.  If the
 * token does not match the value specified in the `ADMIN_API_TOKEN`
 * environment variable the request will return a 401 response.
 */
class CheckAdminToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();
        $valid = env('ADMIN_API_TOKEN');
        if (!$valid || $token !== $valid) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }
        return $next($request);
    }
}