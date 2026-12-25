<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleSheetsSyncService
{
    private const DEFAULT_APPS_SCRIPT_URL = 'https://script.google.com/macros/s/AKfycbyfDaZ4SbsNqzV_iWsFqmF68ZWCYJtwKkoW2QidLyMFNPoOiL0TuV_xmNnDIj3rtCBDhQ/exec';

    public function getSettings(): array
    {
        $path = storage_path('app/system_settings.json');
        $data = file_exists($path) ? json_decode(file_get_contents($path), true) : [];
        return [
            'db_mode' => $data['db_mode'] ?? 'google_sheets',
            'spreadsheet_id' => $data['spreadsheet_id'] ?? '1LIhp3M-al4WNrTHrVQWYcw8w6sl6Gp1ZA5BxVkueVcA',
            'drive_folder_id' => $data['drive_folder_id'] ?? '1bVpho5_fT-sv13dRk0ml8JYBpnwKFiqu',
            'apps_script_url' => !empty($data['apps_script_url']) ? $data['apps_script_url'] : self::DEFAULT_APPS_SCRIPT_URL,
        ];
    }

    public function syncIfEnabled(): void
    {
        $settings = $this->getSettings();
        if (($settings['db_mode'] ?? 'sqlite') !== 'google_sheets' || empty($settings['apps_script_url'])) {
            return;
        }
        dispatch(function () {
            app(self::class)->syncAllSheets();
        })->afterResponse();
    }

    public function syncUsersSheetAsync(): void
    {
        $settings = $this->getSettings();
        if (($settings['db_mode'] ?? 'sqlite') !== 'google_sheets' || empty($settings['apps_script_url'])) {
            return;
        }
        $base = base_path();
        $cmd = 'php -r "require \'' . str_replace('\\', '\\\\', $base) . '\\\\vendor\\\\autoload.php\'; $app = require \'' . str_replace('\\', '\\\\', $base) . '\\\\bootstrap\\\\app.php\'; $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); app(App\\Services\\GoogleSheetsSyncService::class)->syncUsersSheet();"';
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            @pclose(@popen('start /B "" ' . $cmd, 'r'));
        } else {
            @exec($cmd . ' > /dev/null 2>&1 &');
        }
    }

    public function syncUsersSheet(): void
    {
        $settings = $this->getSettings();
        if (($settings['db_mode'] ?? 'sqlite') !== 'google_sheets' || empty($settings['apps_script_url'])) {
            return;
        }
        try {
            $userRows = [['ID', 'Nama', 'Email', 'Password', 'Role', 'Divisi', 'Departemen', 'Jabatan', 'Dibuat Pada']];
            foreach (\App\Models\User::orderBy('id')->get() as $u) {
                $userRows[] = [
                    (string)$u->id,
                    (string)$u->name,
                    (string)$u->email,
                    (string)($u->plain_password ?: '-'),
                    (string)$u->role,
                    (string)($u->division ?? '-'),
                    (string)($u->department ?? '-'),
                    (string)($u->position ?? '-'),
                    (string)($u->created_at ? $u->created_at->format('Y-m-d H:i:s') : '-'),
                ];
            }
            Http::timeout(5)->post($settings['apps_script_url'], [
                'action' => 'sync_sheet',
                'sheet' => 'Users',
                'rows' => $userRows,
            ]);
        } catch (\Throwable $e) {
            Log::warning('GoogleSheetsSyncService syncUsersSheet error: ' . $e->getMessage());
        }
    }

    public function syncAllSheets(): array
    {
        $settings = $this->getSettings();
        $url = $settings['apps_script_url'] ?? '';
        if (empty($url)) {
            return ['success' => false, 'message' => 'Apps Script URL belum diisi.'];
        }

        try {
            $excelService = app(EmployeeExcelService::class);
            $spreadsheet = $excelService->exportAllEmployees();
            $synced = 0;

            $titleMap = [
                'CareerHistory' => 'RiwayatKarir',
                'FlyingRisk' => 'Flyingrisk',
                'CareerProjection' => 'ProyeksiKarir',
                'JobClassPlan' => 'RencanaJob',
                'SuccessionStatus' => 'PosisiSuksesi',
                'SuccessionCandidate' => 'CalonPengganti',
                'IDPManajerial' => 'RencanaPengembanganManajerial',
                'IDPTechnical' => 'RencanaPengembanganTechnical',
                'TrainingHistory' => 'RiwayatPelatihan',
                'Certifications' => 'Sertifikasi',
            ];
            $skipSheets = ['DevelopmentGap', 'DevelopmentReview'];

            foreach ($spreadsheet->getAllSheets() as $sheet) {
                $rawTitle = $sheet->getTitle();
                if (in_array($rawTitle, $skipSheets, true) || $rawTitle === 'Profile') {
                    continue;
                }
                $title = $titleMap[$rawTitle] ?? $rawTitle;
                $rows = $sheet->toArray(null, true, false, false);
                $cleanRows = array_map(function ($r) {
                    return array_map(fn($v) => $v === null ? '' : (string)$v, $r);
                }, $rows);

                Http::timeout(20)->post($url, [
                    'action' => 'sync_sheet',
                    'sheet' => $title,
                    'rows' => array_slice($cleanRows, 1),
                ]);
                $synced++;
            }

            // Sinkronkan juga tabel users
            $userRows = [];
            foreach (\App\Models\User::orderBy('id')->get() as $u) {
                $userRows[] = [
                    (string)$u->id,
                    (string)$u->name,
                    (string)$u->email,
                    (string)($u->plain_password ?: '-'),
                    (string)$u->role,
                    (string)($u->division ?? '-'),
                    (string)($u->department ?? '-'),
                    (string)($u->position ?? '-'),
                    (string)($u->created_at ? $u->created_at->format('Y-m-d H:i:s') : '-'),
                ];
            }
            Http::timeout(20)->post($url, [
                'action' => 'sync_sheet',
                'sheet' => 'Users',
                'rows' => $userRows,
            ]);
            $synced++;

            // Sinkronkan sheet tambahan (HAV16Box, KekuatanUtama, ReviewPengembangan, FeedbackAtasan, RekomendasiTindakLanjut)
            $employees = \App\Models\Employee::with([
                'keyStrengths',
                'developmentReviews',
            ])->orderBy('nik')->get();

            $havRows = [];
            $strengthRows = [];
            $revManRows = [];
            $revTechRows = [];
            $feedbackRows = [];
            $recRows = [];

            $iHav = 1; $iStr = 1; $iRM = 1; $iRT = 1; $iFb = 1; $iRec = 1;
            foreach ($employees as $emp) {
                $havRows[] = [
                    (string)$iHav++,
                    (string)$emp->nik,
                    (string)$emp->name,
                    (string)($emp->division ?? '-'),
                    (string)($emp->department ?? '-'),
                    (string)($emp->section ?? '-'),
                    (string)($emp->position ?? '-'),
                    (string)($emp->performance_last ?? '-'),
                    (string)($emp->potass_score_last ?? '-'),
                    $emp->talent_pool ? 'YA' : 'TIDAK',
                    (string)($emp->hav_box ?? '-'),
                    (string)($emp->hav_label ?? '-'),
                ];

                foreach ($emp->keyStrengths as $ks) {
                    $strengthRows[] = [
                        (string)$iStr++,
                        (string)$emp->nik,
                        (string)$emp->name,
                        (string)($emp->division ?? '-'),
                        (string)($emp->department ?? '-'),
                        (string)($emp->section ?? '-'),
                        (string)($emp->position ?? '-'),
                        (string)($ks->strength_name ?? ''),
                        (string)($ks->description ?? ''),
                        (string)($ks->validation_source ?? ''),
                        (string)($ks->documentation_path ?? ''),
                    ];
                }

                foreach ($emp->developmentReviews as $rev) {
                    $row = [
                        '',
                        (string)$emp->nik,
                        (string)$emp->name,
                        (string)($emp->division ?? '-'),
                        (string)($emp->department ?? '-'),
                        (string)($emp->section ?? '-'),
                        (string)($emp->position ?? '-'),
                        (string)($rev->competency ?? ''),
                        (string)($rev->period ?? ''),
                        (string)($rev->previous_level ?? ''),
                        (string)($rev->current_level ?? ''),
                        (string)($rev->target_level ?? ''),
                        (string)($rev->growth ?? ''),
                        (string)($rev->status ?? ''),
                        (string)($rev->reviewer_notes ?? ''),
                    ];
                    if (strtolower($rev->competency_type ?? '') === 'technical') {
                        $row[0] = (string)$iRT++;
                        $revTechRows[] = $row;
                    } else {
                        $row[0] = (string)$iRM++;
                        $revManRows[] = $row;
                    }
                }

                if (!empty($emp->reviewer_feedback)) {
                    $feedbackRows[] = [
                        (string)$iFb++,
                        (string)$emp->nik,
                        (string)$emp->name,
                        (string)$emp->reviewer_feedback,
                        (string)($emp->reviewer_name ?? '-'),
                        (string)($emp->reviewer_position ?? '-'),
                        (string)($emp->review_date ?? '-'),
                    ];
                }

                if (!empty($emp->follow_up_recommendations)) {
                    $recText = is_array($emp->follow_up_recommendations)
                        ? implode("\n", $emp->follow_up_recommendations)
                        : (string)$emp->follow_up_recommendations;
                    $recRows[] = [
                        (string)$iRec++,
                        (string)$emp->nik,
                        (string)$emp->name,
                        (string)($emp->division ?? '-'),
                        (string)($emp->department ?? '-'),
                        (string)($emp->section ?? '-'),
                        (string)($emp->position ?? '-'),
                        $recText,
                    ];
                }
            }

            $profileRows = [];
            $iProf = 1;
            foreach ($employees as $emp) {
                $profileRows[] = [
                    (string)$iProf++,
                    (string)$emp->nik,
                    (string)$emp->name,
                    (string)($emp->division ?: '-'),
                    (string)($emp->department ?: '-'),
                    (string)($emp->section ?: '-'),
                    (string)($emp->position ?: '-'),
                    (string)($emp->education ?: '-'),
                    (string)($emp->current_job_class ?: '-'),
                    (string)($emp->current_grade ?: '-'),
                    (string)($emp->age ?? ''),
                    (string)($emp->tenure_years ?? ''),
                    (string)($emp->grade_since ?: '-'),
                    (string)($emp->position_since ?: '-'),
                    (string)($emp->photo_path ?: ''),
                ];
            }

            $extraSheets = [
                'Profile' => $profileRows,
                'HAV16Box' => $havRows,
                'KekuatanUtama' => $strengthRows,
                'ReviewPengembanganManajerial' => $revManRows,
                'ReviewPengembanganTechnical' => $revTechRows,
                'FeedbackAtasan' => $feedbackRows,
                'RekomendasiTindakLanjut' => $recRows,
            ];
            foreach ($extraSheets as $sName => $sRows) {
                Http::timeout(20)->post($url, [
                    'action' => 'sync_sheet',
                    'sheet' => $sName,
                    'rows' => $sRows,
                ]);
                $synced++;
            }

            return ['success' => true, 'synced' => $synced, 'message' => "{$synced} sheet berhasil disinkronkan ke Google Sheets."];
        } catch (\Throwable $e) {
            Log::warning('GoogleSheetsSyncService error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal sinkronisasi: ' . $e->getMessage()];
        }
    }
}
