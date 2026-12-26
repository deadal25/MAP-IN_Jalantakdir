<?php

namespace App\Http\Middleware;

use App\Services\GoogleSheetsSyncService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SyncGoogleSheetsAfterMutation
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && $response->getStatusCode() < 400
            && !$request->is('login', 'logout', 'quick-login*')
        ) {
            app(GoogleSheetsSyncService::class)->syncIfEnabled();
        }

        return $response;
    }
}
