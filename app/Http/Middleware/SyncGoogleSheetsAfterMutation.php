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
        $isVercel = isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || file_exists('/tmp/Jalantakdir.sqlite');

        if ($isVercel && $request->isMethod('GET') && !$request->is('login', 'logout', 'quick-login*', 'up')) {
            $hydratedFlag = '/tmp/.gsheets_hydrated';
            $needsPull = !file_exists($hydratedFlag) || ($request->hasSession() && $request->session()->pull('gs_pull_needed', false));
            if ($needsPull) {
                $ok = app(GoogleSheetsSyncService::class)->pullAllFromGoogleSheets();
                if ($ok) {
                    @file_put_contents($hydratedFlag, (string) time());
                }
            }
        }

        $response = $next($request);

        if (
            in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && $response->getStatusCode() < 400
            && !$request->is('login', 'logout', 'quick-login*')
        ) {
            $syncService = app(GoogleSheetsSyncService::class);
            if ($isVercel) {
                $syncService->syncAllSheets();
                @file_put_contents('/tmp/.gsheets_hydrated', (string) time());
                if ($request->hasSession()) {
                    $request->session()->put('gs_pull_needed', true);
                }
            } else {
                $syncService->syncIfEnabled();
            }
        }

        return $response;
    }
}
