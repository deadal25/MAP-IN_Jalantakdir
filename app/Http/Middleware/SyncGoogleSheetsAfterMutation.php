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
        $writeMarker = '/tmp/.gs_last_write';
        $hydratedMarker = '/tmp/.gs_hydrated';

        if ($isVercel && !$request->is('up')) {
            $syncService = app(GoogleSheetsSyncService::class);
            $hydratedAt = file_exists($hydratedMarker) ? (int) trim((string) @file_get_contents($hydratedMarker)) : 0;
            $needsColdHydrate = $hydratedAt === 0;
            $needsReloginOrTtlHydrate = $request->is('quick-login*')
                || ($request->is('login') && $request->isMethod('POST'))
                || ($request->isMethod('GET') && (time() - $hydratedAt) > 300);

            if ($needsColdHydrate || $needsReloginOrTtlHydrate) {
                if ($syncService->pullAllFromGoogleSheets()) {
                    @file_put_contents($hydratedMarker, (string) time());
                }
            } elseif ($request->isMethod('GET') && $request->hasSession() && !$request->is('login', 'logout')) {
                $pullSheets = $request->session()->pull('gs_pull_sheets', null);
                $expectedWriteId = $request->session()->pull('gs_write_id', null);
                $localWriteId = file_exists($writeMarker) ? trim((string) @file_get_contents($writeMarker)) : '';

                // Hanya pull dari Google Sheets jika request jatuh ke container Vercel yang berbeda
                if ($pullSheets && $expectedWriteId && $localWriteId !== $expectedWriteId) {
                    if (is_array($pullSheets) && !empty($pullSheets)) {
                        $syncService->pullSheetsFromGoogleSheets($pullSheets);
                    } elseif ($pullSheets === 'all') {
                        $syncService->pullAllFromGoogleSheets();
                    }
                    @file_put_contents($writeMarker, $expectedWriteId);
                    @file_put_contents($hydratedMarker, (string) time());
                }
            }
        }

        $response = $next($request);

        if (
            in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && $response->getStatusCode() < 400
            && !$request->is('login', 'logout', 'quick-login*', 'karyawan/excel/preview', 'pengaturan-sistem/sync-all')
        ) {
            $syncService = app(GoogleSheetsSyncService::class);
            $affectedSheets = $this->resolveAffectedSheets($request);

            if ($isVercel) {
                $writeId = uniqid('', true);
                @file_put_contents($writeMarker, $writeId);
                @file_put_contents($hydratedMarker, (string) time());

                if (!empty($affectedSheets)) {
                    $syncService->syncSheets($affectedSheets);
                    if ($request->hasSession()) {
                        $request->session()->put('gs_pull_sheets', $affectedSheets);
                        $request->session()->put('gs_write_id', $writeId);
                    }
                } else {
                    $syncService->syncAllSheets();
                    if ($request->hasSession()) {
                        $request->session()->put('gs_pull_sheets', 'all');
                        $request->session()->put('gs_write_id', $writeId);
                    }
                }
            } else {
                $syncService->syncIfEnabled();
            }
        }

        return $response;
    }

    private function resolveAffectedSheets(Request $request): array
    {
        $path = strtolower($request->path());

        if (str_contains($path, 'destroy-sheet/')) {
            $slug = trim((string) str_replace('impor-data-talenta/destroy-sheet/', '', $path), '/');
            $map = [
                'profile' => ['Profile'],
                'riwayatkarier' => ['RiwayatKarir'],
                'performance' => ['Performance'],
                'potass' => ['Potass'],
                'strength' => ['KekuatanUtama'],
                'flyingrisk' => ['Flyingrisk'],
                'proyeksikarir' => ['ProyeksiKarir'],
                'rencanajob' => ['RencanaJob'],
                'statussuksesi' => ['PosisiSuksesi', 'CalonPengganti'],
                'developmentgap' => ['DetailGapManajerial', 'DetailGapTechnical'],
                'idp' => ['RencanaPengembanganManajerial', 'RencanaPengembanganTechnical'],
                'riwayatpelatihan' => ['RiwayatPelatihan'],
                'sertifikasi' => ['Sertifikasi'],
            ];
            return $map[$slug] ?? [];
        }
        if (str_contains($path, '/avatar')) {
            return ['Profile'];
        }
        if (str_contains($path, 'talent-snapshot/hav-box')) {
            return ['HAV16Box'];
        }
        if (str_ends_with($path, 'talent-snapshot')) {
            return ['Profile', 'Performance', 'Potass', 'HAV16Box', 'Flyingrisk'];
        }
        if (str_contains($path, 'development-review/feedback')) {
            return ['FeedbackAtasan', 'RekomendasiTindakLanjut'];
        }
        if (str_contains($path, 'certification') || str_contains($path, 'sertifikasi')) {
            return ['Sertifikasi'];
        }
        if (str_contains($path, 'training-history') || str_contains($path, 'riwayat-pelatihan')) {
            return ['RiwayatPelatihan'];
        }
        if (str_contains($path, 'idp')) {
            return ['RencanaPengembanganManajerial', 'RencanaPengembanganTechnical'];
        }
        if (str_contains($path, 'competency-gap') || str_contains($path, 'development-gap')) {
            return ['DetailGapManajerial', 'DetailGapTechnical', 'ReviewPengembanganManajerial', 'ReviewPengembanganTechnical', 'Potass'];
        }
        if (str_contains($path, 'development-review') || str_contains($path, 'review-pengembangan')) {
            return ['ReviewPengembanganManajerial', 'ReviewPengembanganTechnical', 'DetailGapManajerial', 'DetailGapTechnical', 'Potass'];
        }
        if (str_contains($path, 'performance')) {
            return ['Performance'];
        }
        if (str_contains($path, 'potass') || str_contains($path, 'talent-assessment')) {
            return ['Potass', 'DetailGapManajerial', 'ReviewPengembanganManajerial'];
        }
        if (str_contains($path, 'flying-risk')) {
            return ['Flyingrisk'];
        }
        if (str_contains($path, 'proyeksi-karir') || str_contains($path, 'career-plan') || str_contains($path, 'career-path')) {
            return ['ProyeksiKarir'];
        }
        if (str_contains($path, 'rencana-job') || str_contains($path, 'job-class')) {
            return ['RencanaJob'];
        }
        if (str_contains($path, 'career-history') || str_contains($path, 'riwayat-karier')) {
            return ['RiwayatKarir'];
        }
        if (str_contains($path, 'succession-position') || str_contains($path, 'status-suksesi')) {
            return ['PosisiSuksesi'];
        }
        if (str_contains($path, 'succession-candidate') || str_contains($path, 'calon-suksesi')) {
            return ['CalonPengganti'];
        }
        if (str_contains($path, 'strength')) {
            return ['KekuatanUtama'];
        }
        if (str_contains($path, 'profile')) {
            return ['Profile'];
        }
        if (str_contains($path, 'users') || str_contains($path, 'akun')) {
            return ['Users'];
        }
        if ($request->isMethod('POST') && $path === 'karyawan') {
            return ['Profile'];
        }
        if ($request->isMethod('PUT') && preg_match('#^karyawan/[^/]+$#', $path)) {
            return ['Profile'];
        }

        return [];
    }
}
