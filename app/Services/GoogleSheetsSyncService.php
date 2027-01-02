<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleSheetsSyncService
{
    private const DEFAULT_APPS_SCRIPT_URL = 'https://script.google.com/macros/s/AKfycbzDLK8twHh5cWk-q0Y-nBBN8YgdyCpsdTA8ORjm47ihYeQxQZq0I2LVBX9L0oAr9g/exec';
    private const DEFAULT_SPREADSHEET_ID = '1svW3yBkBjhG_pgldMlK9U5JcrjmMFSwCQeh43C7DfD8';
    private const DEFAULT_DRIVE_FOLDER_ID = '1bVpho5_fT-sv13dRk0ml8JYBpnwKFiqu';

    public ?string $lastError = null;

    private const SHEET_HEADERS = [
        'Users' => ['ID', 'Nama', 'Email', 'Password', 'Role', 'Divisi', 'Departemen', 'Jabatan', 'Dibuat Pada'],
        'Profile' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Pendidikan', 'Job Class', 'Grade', 'Usia', 'Masa Kerja', 'Grade Sejak', 'Jabatan Sejak', 'Foto URL'],
        'RiwayatKarir' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Job Class', 'Grade', 'Tanggal Efektif', 'Jenis Perubahan', 'Keterangan'],
        'Performance' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', '2023', '2024', '2025', '2026', 'Catatan'],
        'Potass' => ['No.', 'NRP', 'Nama Lengkap', 'Departemen', 'Seksi', 'Jabatan', 'Tanggal / Periode Asesmen', 'Standar Jabatan', 'Assessor / Penilai', 'Vision & Bus. Sense (15%)', 'Cust. Focus (15%)', 'Interpers. Skill (10%)', 'Analysis & Judgment (10%)', 'Plan. & Drvg Act. (10%)', 'Leading & Motivating (15%)', 'Teamwork (10%)', 'Drive, Courg & Integ. (15%)', 'Skor Tertimbang', 'Skor POTASS (%)', 'Kolom HAV', 'Kategori', 'Catatan'],
        'HAV16Box' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Performance Terakhir', 'Potass Terakhir', 'Status Talent Pool', 'Posisi HAV 16 Box', 'Label / Kategori Box'],
        'KekuatanUtama' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Nama Kekuatan', 'Deskripsi Singkat', 'Sumber Validasi', 'Dokumentasi URL'],
        'Flyingrisk' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Careergrowthpotential', 'Jobmarketdemand', 'CompensationCompetitiveness', 'SkorTotal', 'Kategori', 'Alasan'],
        'ProyeksiKarir' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Area yang Diminati Karyawan', 'Jalur Karir yang Direkomendasikan', 'Kemungkinan Jabatan Berikutnya', 'Departemen Berikutnya', 'Proyeksi Puncak Karir', 'Catatan Arah Karir'],
        'RencanaJob' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Tahun Rencana', 'Usia (Proyeksi)', 'Job Class Rencana', 'Grade Rencana', 'Jenis Perubahan', 'Target Jabatan', 'Target Departemen', 'Keterangan'],
        'PosisiSuksesi' => ['No.', 'NRP', 'NAMA', 'Jabatan yang Disiapkan untuk Suksesi', 'Divisi', 'Departemen', 'Seksi', 'Level Jabatan', 'Alasan Disiapkan untuk Suksesi', 'Dibutuhkan Pada', 'Status Aktif'],
        'CalonPengganti' => ['No.', 'NRP', 'Nama Kandidat', 'Divisi', 'Departemen', 'Seksi', 'Jabatan Saat Ini', 'Kesiapan', 'Kapan Dibutuhkan', 'Peringkat Suksesor', 'Catatan', 'NRP KARYAWAN YANG MAU DIGANTI', 'NAMA'],
        'DetailGapManajerial' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'LevelSebelumnya', 'Deskripsi Singkat(1)', 'LevelSaatIni', 'Deskripsi Singkat(2)', 'TargetLevel', 'Deskripsi Singkat(3)', 'Gap', 'Tingkat Gap', 'Harapan'],
        'DetailGapTechnical' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'LevelSebelumnya', 'Deskripsi Singkat(1)', 'LevelSaatIni', 'Deskripsi Singkat(2)', 'TargetLevel', 'Deskripsi Singkat(3)', 'Gap', 'Tingkat Gap', 'Harapan'],
        'RencanaPengembanganManajerial' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Kompetensi yang Dikembangkan', 'Tujuan Spesifik (Target)', 'Metode Pengembangan', 'Aktivitas / Program', 'PIC / Pendukung', 'Mulai', 'Selesai', 'Indikator Keberhasilan', 'Progres', 'Status'],
        'RencanaPengembanganTechnical' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Kompetensi yang Dikembangkan', 'Tujuan Spesifik (Target)', 'Metode Pengembangan', 'Aktivitas / Program', 'PIC / Pendukung', 'Mulai', 'Selesai', 'Indikator Keberhasilan', 'Progres', 'Status'],
        'ReviewPengembanganManajerial' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Kompetensi Manajerial', 'Periode Review', 'Level Sebelumnya', 'Level Saat Ini', 'Level Target', 'Peningkatan', 'Status', 'Catatan Reviewer'],
        'ReviewPengembanganTechnical' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Kompetensi Technical', 'Periode Review', 'Level Sebelumnya', 'Level Saat Ini', 'Level Target', 'Peningkatan', 'Status', 'Catatan Reviewer'],
        'FeedbackAtasan' => ['No.', 'NRP Karyawan yang Dikomentari', 'Nama Karyawan yang Dikomentari', 'Catatan Umpan Balik (Feedback)', 'Nama Reviewer / Atasan', 'Jabatan Reviewer', 'Tanggal Pengisian Feedback'],
        'RekomendasiTindakLanjut' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Daftar Rekomendasi Tindak Lanjut'],
        'RiwayatPelatihan' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Nama Pelatihan', 'Kategori', 'Jenis Pelatihan', 'Penyelenggara', 'TanggalMulai', 'TanggalSelesai', 'Durasi(Jam)', 'Catatan', 'Bukti Dokumentasi URL'],
        'Sertifikasi' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Nama Sertifikasi', 'Lembaga Penyelenggara', 'Diperoleh', 'Tanggal Berakhir', 'Bukti Sertifikat URL'],
    ];

    public function getSettings(): array
    {
        $path = storage_path('app/system_settings.json');
        $data = file_exists($path) ? json_decode(@file_get_contents($path), true) : [];
        if (!is_array($data)) {
            $data = [];
        }
        return [
            'db_mode' => $data['db_mode'] ?? 'google_sheets',
            'spreadsheet_id' => $data['spreadsheet_id'] ?? self::DEFAULT_SPREADSHEET_ID,
            'drive_folder_id' => $data['drive_folder_id'] ?? self::DEFAULT_DRIVE_FOLDER_ID,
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

    public function uploadFileToDrive(UploadedFile $file, ?string $customFilename = null): ?string
    {
        $this->lastError = null;
        $settings = $this->getSettings();
        $url = $settings['apps_script_url'] ?? '';
        if (empty($url)) {
            $this->lastError = 'Apps Script URL belum dikonfigurasi.';
            return null;
        }

        try {
            $filename = $customFilename ?: (time() . '_' . preg_replace('/[^A-Za-z0-9_\.-]/', '_', $file->getClientOriginalName()));
            $contents = file_get_contents($file->getRealPath());
            if ($contents === false) {
                $this->lastError = 'Gagal membaca file upload.';
                return null;
            }
            $mimeType = $file->getMimeType() ?: 'application/octet-stream';
            return $this->uploadRawToDrive($contents, $filename, $mimeType);
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            Log::warning('GoogleSheetsSyncService uploadFileToDrive error: ' . $e->getMessage());
        }

        return null;
    }

    public function uploadRawToDrive(string $contents, string $filename, string $mimeType = 'image/jpeg'): ?string
    {
        $this->lastError = null;
        $settings = $this->getSettings();
        $url = $settings['apps_script_url'] ?? '';
        if (empty($url)) {
            $this->lastError = 'Apps Script URL belum dikonfigurasi.';
            return null;
        }

        try {
            $response = Http::timeout(25)->post($url, [
                'action' => 'upload_file',
                'drive_folder_id' => $settings['drive_folder_id'] ?? self::DEFAULT_DRIVE_FOLDER_ID,
                'filename' => $filename,
                'mimeType' => $mimeType,
                'base64' => base64_encode($contents),
            ]);

            if ($response->successful()) {
                $json = $response->json();
                if (($json['status'] ?? '') === 'success' && (!empty($json['viewUrl']) || !empty($json['url']))) {
                    if (!empty($json['viewUrl'])) {
                        return (string) $json['viewUrl'];
                    }
                    $rawUrl = (string) $json['url'];
                    if (preg_match('/[?&]id=([a-zA-Z0-9_-]+)/', $rawUrl, $m)) {
                        return 'https://drive.google.com/file/d/' . $m[1] . '/view';
                    }
                    return $rawUrl;
                }
                $this->lastError = $json['message'] ?? 'Respon Apps Script tidak sukses.';
            } else {
                $this->lastError = 'HTTP ' . $response->status() . ' dari Apps Script.';
            }
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            Log::warning('GoogleSheetsSyncService uploadRawToDrive error: ' . $e->getMessage());
        }

        return null;
    }

    public function syncUsersSheetAsync(): void
    {
        $this->syncIfEnabled();
    }

    public function syncUsersSheet(): void
    {
        $settings = $this->getSettings();
        if (($settings['db_mode'] ?? 'sqlite') !== 'google_sheets' || empty($settings['apps_script_url'])) {
            return;
        }
        try {
            $rows = $this->buildTableRows('Users', self::SHEET_HEADERS['Users']);
            Http::timeout(10)->post($settings['apps_script_url'], [
                'action' => 'sync_sheet',
                'sheet' => 'Users',
                'rows' => $rows,
            ]);
        } catch (\Throwable $e) {
            Log::warning('GoogleSheetsSyncService syncUsersSheet error: ' . $e->getMessage());
        }
    }

    public function syncSheets(array $sheetNames): array
    {
        $settings = $this->getSettings();
        $url = $settings['apps_script_url'] ?? '';
        if (($settings['db_mode'] ?? 'sqlite') !== 'google_sheets' || empty($url)) {
            return ['success' => false, 'message' => 'Sync tidak aktif.'];
        }

        $targets = array_values(array_intersect($sheetNames, array_keys(self::SHEET_HEADERS)));
        if (empty($targets)) {
            return $this->syncAllSheets();
        }

        try {
            $ssId = $settings['spreadsheet_id'] ?? self::DEFAULT_SPREADSHEET_ID;
            if (count($targets) === 1) {
                $name = $targets[0];
                $rows = $this->buildTableRows($name, self::SHEET_HEADERS[$name]);
                $res = Http::timeout(15)->post($url, [
                    'action' => 'sync_sheet',
                    'spreadsheet_id' => $ssId,
                    'sheet' => $name,
                    'rows' => $rows,
                ]);
                return ['success' => $res->successful(), 'synced' => 1];
            }

            $payloads = [];
            foreach ($targets as $name) {
                $payloads[$name] = $this->buildTableRows($name, self::SHEET_HEADERS[$name]);
            }
            $res = Http::timeout(20)->post($url, [
                'action' => 'sync_all',
                'spreadsheet_id' => $ssId,
                'sheets' => $payloads,
            ]);
            return ['success' => $res->successful(), 'synced' => count($targets)];
        } catch (\Throwable $e) {
            Log::warning('GoogleSheetsSyncService syncSheets error: ' . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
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
            $sheetsPayload = [];
            foreach (self::SHEET_HEADERS as $sheetName => $headers) {
                $sheetsPayload[$sheetName] = $this->buildTableRows($sheetName, $headers);
            }

            $response = Http::timeout(30)->post($url, [
                'action' => 'sync_all',
                'spreadsheet_id' => $settings['spreadsheet_id'] ?? self::DEFAULT_SPREADSHEET_ID,
                'sheets' => $sheetsPayload,
            ]);

            if ($response->successful()) {
                $json = $response->json();
                if (($json['status'] ?? '') === 'success') {
                    $count = count($sheetsPayload);
                    return ['success' => true, 'synced' => $count, 'message' => "{$count} sheet berhasil disinkronkan ke Google Sheets."];
                }
                return ['success' => false, 'message' => $json['message'] ?? 'Respon Apps Script tidak sukses.'];
            }

            return ['success' => false, 'message' => 'HTTP ' . $response->status() . ' saat menghubungi Apps Script.'];
        } catch (\Throwable $e) {
            Log::warning('GoogleSheetsSyncService syncAllSheets error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal sinkronisasi: ' . $e->getMessage()];
        }
    }

    public function pullSheetsFromGoogleSheets(array $sheetNames): bool
    {
        $settings = $this->getSettings();
        $url = $settings['apps_script_url'] ?? '';
        if (($settings['db_mode'] ?? 'sqlite') !== 'google_sheets' || empty($url)) {
            return false;
        }

        $targets = array_values(array_intersect($sheetNames, array_keys(self::SHEET_HEADERS)));
        if (empty($targets)) {
            return $this->pullAllFromGoogleSheets();
        }

        try {
            $ssId = $settings['spreadsheet_id'] ?? self::DEFAULT_SPREADSHEET_ID;
            $dataMap = [];
            foreach ($targets as $name) {
                $res = Http::timeout(12)->get($url, [
                    'spreadsheet_id' => $ssId,
                    'sheet' => $name,
                ]);
                if ($res->successful()) {
                    $j = $res->json();
                    if (($j['status'] ?? '') === 'success' && isset($j['rows']) && is_array($j['rows'])) {
                        $dataMap[$name] = $j['rows'];
                    }
                }
            }
            if (empty($dataMap)) {
                return false;
            }
            return $this->hydrateTablesFromData($dataMap);
        } catch (\Throwable $e) {
            Log::warning('GoogleSheetsSyncService pullSheetsFromGoogleSheets error: ' . $e->getMessage());
            return false;
        }
    }

    public function pullAllFromGoogleSheets(): bool
    {
        $settings = $this->getSettings();
        $url = $settings['apps_script_url'] ?? '';
        if (($settings['db_mode'] ?? 'sqlite') !== 'google_sheets' || empty($url)) {
            return false;
        }

        try {
            $response = Http::timeout(25)->get($url, [
                'spreadsheet_id' => $settings['spreadsheet_id'] ?? self::DEFAULT_SPREADSHEET_ID,
            ]);
            if (!$response->successful()) {
                return false;
            }
            $json = $response->json();
            if (($json['status'] ?? '') !== 'success' || empty($json['data']) || !is_array($json['data'])) {
                return false;
            }
            return $this->hydrateTablesFromData($json['data']);
        } catch (\Throwable $e) {
            Log::warning('GoogleSheetsSyncService pullAllFromGoogleSheets error: ' . $e->getMessage());
            return false;
        }
    }

    private function hydrateTablesFromData(array $dataMap): bool
    {
        $pdo = DB::connection()->getPdo();
        try {
            $pdo->beginTransaction();
            foreach ($dataMap as $tableName => $rows) {
                if ($tableName === 'Users' || !isset(self::SHEET_HEADERS[$tableName]) || !is_array($rows)) {
                    continue;
                }
                $headers = self::SHEET_HEADERS[$tableName];
                $exists = DB::selectOne("SELECT name FROM sqlite_master WHERE type='table' AND name = ?", [$tableName]);
                if (!$exists) {
                    continue;
                }
                $tableCols = collect(DB::select("PRAGMA table_info(\"{$tableName}\")"))->pluck('name')->all();
                $validIndexes = [];
                $insertCols = [];
                foreach ($headers as $idx => $colName) {
                    if (in_array($colName, $tableCols, true)) {
                        $validIndexes[] = $idx;
                        $insertCols[] = $colName;
                    }
                }
                if (empty($insertCols)) {
                    continue;
                }
                if (in_array($tableName, ['DetailGapManajerial', 'DetailGapTechnical'], true) && !in_array('Kompetensi', $insertCols, true)) {
                    continue;
                }

                $pdo->exec("DELETE FROM \"{$tableName}\"");
                if (!empty($rows)) {
                    $quotedCols = implode(', ', array_map(fn($c) => "\"{$c}\"", $insertCols));
                    $placeholders = implode(', ', array_fill(0, count($insertCols), '?'));
                    $stmt = $pdo->prepare("INSERT INTO \"{$tableName}\" ({$quotedCols}) VALUES ({$placeholders})");
                    foreach ($rows as $row) {
                        if (!is_array($row)) continue;
                        $vals = [];
                        foreach ($validIndexes as $idx) {
                            $v = $row[$idx] ?? '-';
                            $vals[] = ($v === '' || $v === null) ? '-' : (string) $v;
                        }
                        $stmt->execute($vals);
                    }
                }
            }
            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Log::warning('GoogleSheetsSyncService hydrateTablesFromData error: ' . $e->getMessage());
            return false;
        }
    }

    private function buildTableRows(string $tableName, array $headers): array
    {
        $exists = DB::selectOne("SELECT name FROM sqlite_master WHERE type='table' AND name = ?", [$tableName]);
        if (!$exists) {
            return [];
        }

        $query = DB::table($tableName);
        $tableCols = collect(DB::select("PRAGMA table_info(\"{$tableName}\")"))->pluck('name')->all();
        if (in_array('No.', $tableCols, true)) {
            $query->orderByRaw('CAST("No." AS INTEGER) ASC, rowid ASC');
        } elseif (in_array('ID', $tableCols, true)) {
            $query->orderByRaw('CAST("ID" AS INTEGER) ASC, rowid ASC');
        } else {
            $query->orderByRaw('rowid ASC');
        }

        $dbRows = $query->get();
        $result = [];
        foreach ($dbRows as $idx => $r) {
            $rowArr = [];
            foreach ($headers as $col) {
                $val = $r->{$col} ?? null;
                if (($val === null || $val === '') && $col === 'No.') {
                    $val = (string) ($idx + 1);
                }
                $rowArr[] = ($val === null || $val === '') ? '-' : (string) $val;
            }
            $result[] = $rowArr;
        }
        return $result;
    }
}
