<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleSheetsSyncService
{
    private const DEFAULT_APPS_SCRIPT_URL = 'https://script.google.com/macros/s/AKfycbyfDaZ4SbsNqzV_iWsFqmF68ZWCYJtwKkoW2QidLyMFNPoOiL0TuV_xmNnDIj3rtCBDhQ/exec';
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

            $response = Http::timeout(25)->post($url, [
                'action' => 'upload_file',
                'drive_folder_id' => $settings['drive_folder_id'] ?? self::DEFAULT_DRIVE_FOLDER_ID,
                'filename' => $filename,
                'mimeType' => $file->getMimeType() ?: 'application/octet-stream',
                'base64' => base64_encode($contents),
            ]);

            if ($response->successful()) {
                $json = $response->json();
                if (($json['status'] ?? '') === 'success' && !empty($json['url'])) {
                    return (string) $json['url'];
                }
                $this->lastError = $json['message'] ?? 'Respon Apps Script tidak sukses.';
            } else {
                $this->lastError = 'HTTP ' . $response->status() . ' dari Apps Script.';
            }
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            Log::warning('GoogleSheetsSyncService uploadFileToDrive error: ' . $e->getMessage());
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
