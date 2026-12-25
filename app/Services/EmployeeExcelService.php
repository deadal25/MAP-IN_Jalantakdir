<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\PerformanceAppraisal;
use App\Models\TalentAssessment;
use App\Models\CareerPlan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class EmployeeExcelService
{
    /**
     * Definisi kolom-kolom Excel dan pemetaannya ke kolom database.
     */
    public static function getColumnDefinitions(): array
    {
        return [
            [
                'field' => 'nik',
                'header' => 'NRP',
                'required' => true,
                'type' => 'Teks / Angka',
                'example' => '012349',
                'description' => 'Nomor Registrasi Pokok / NRP (unik, tidak boleh kosong)',
                'aliases' => ['nrp', 'no_nrp', 'nomor_registrasi_pokok', 'nik', 'no_induk', 'nomor_induk', 'no_karyawan', 'nomor_karyawan', 'employee_id', 'id_karyawan']
            ],
            [
                'field' => 'name',
                'header' => 'Nama',
                'required' => true,
                'type' => 'Teks',
                'example' => 'Budi Santoso',
                'description' => 'Nama lengkap karyawan',
                'aliases' => ['nama', 'nama_karyawan', 'nama_lengkap', 'name', 'employee_name', 'full_name']
            ],
            [
                'field' => 'division',
                'header' => 'Divisi',
                'required' => false,
                'type' => 'Teks',
                'example' => 'QUALITY ASSURANCE',
                'description' => 'Nama divisi',
                'aliases' => ['divisi', 'division']
            ],
            [
                'field' => 'department',
                'header' => 'Departemen',
                'required' => true,
                'type' => 'Teks',
                'example' => 'Manufacturing Engineering',
                'description' => 'Nama departemen',
                'aliases' => ['departemen', 'department', 'dept']
            ],
            [
                'field' => 'current_job_class',
                'header' => 'Job Class',
                'required' => true,
                'type' => 'Teks',
                'example' => 'JC4',
                'description' => 'Job class karyawan (contoh: JC3, JC4, JC5, KJ 6)',
                'aliases' => ['job_class', 'jc', 'current_job_class', 'job_class_saat_ini', 'jobclass']
            ],
            [
                'field' => 'current_grade',
                'header' => 'Grade Saat Ini',
                'required' => true,
                'type' => 'Teks',
                'example' => 'G4-1',
                'description' => 'Golongan grade saat ini (contoh: G3-2, G4-1, 3 E)',
                'aliases' => ['grade_saat_ini', 'grade', 'current_grade', 'golongan', 'sub_golongan']
            ],
            [
                'field' => 'performance_current',
                'header' => 'Performance Terakhir',
                'required' => false,
                'type' => 'Teks',
                'example' => 'A',
                'description' => 'Hasil penilaian kinerja terkini (A, B+, B, C, S, AS)',
                'aliases' => ['performance_terakhir', 'performance', 'kinerja', 'performance_current', 'rating_performance']
            ],
            [
                'field' => 'potass_current',
                'header' => 'POTASS Terakhir',
                'required' => false,
                'type' => 'Teks (Persen)',
                'example' => '100%',
                'description' => 'Nilai asesmen potensi terkini berupa persentase (contoh: 100%, 94%, 45%)',
                'aliases' => ['potass_terakhir', 'potass', 'potass_current', 'skor_potass', 'potass_persen']
            ],
            [
                'field' => 'hav_box_current',
                'header' => 'HAV 16 Box',
                'required' => false,
                'type' => 'Teks',
                'example' => 'STAR',
                'description' => 'Klasifikasi 16 Box Talenta berupa nama kategori (contoh: STAR, Deadwood, Future Star, Minimal Contributor) atau Box 1 - 16',
                'aliases' => ['hav_16_box', 'hav_box', 'hav_box_current', '16_box', 'box_hav', 'hav']
            ],
            [
                'field' => 'talent_pool_status',
                'header' => 'Talent Pool',
                'required' => false,
                'type' => 'Pilihan (YA/TIDAK)',
                'example' => 'YA',
                'description' => 'Status masuk talent pool: YA atau TIDAK (default: YA)',
                'aliases' => ['talent_pool', 'talent_pool_status', 'status_talent_pool']
            ],
            [
                'field' => 'flying_risk',
                'header' => 'Flying Risk',
                'required' => false,
                'type' => 'Pilihan (Low Risk / Moderate Risk / High Risk)',
                'example' => 'Moderate Risk',
                'description' => 'Tingkat risiko turn-over: Low Risk, Moderate Risk, atau High Risk (default: Moderate Risk)',
                'aliases' => ['flying_risk', 'risk_level', 'tingkat_risiko', 'risk', 'moderate_risk', 'medium_risk', 'flying_risk_level']
            ],
            [
                'field' => 'position',
                'header' => 'Jabatan',
                'required' => false,
                'type' => 'Teks',
                'example' => 'Engineering Section Head',
                'description' => 'Posisi / jabatan saat ini (opsional, jika kosong diisi Staff Departemen)',
                'aliases' => ['jabatan', 'posisi', 'position', 'job_title', 'title']
            ],
            [
                'field' => 'section',
                'header' => 'Seksi',
                'required' => false,
                'type' => 'Teks',
                'example' => 'Process Engineering',
                'description' => 'Unit kerja / bagian di bawah departemen',
                'aliases' => ['seksi', 'unit_kerja', 'seksi_unit_kerja', 'section', 'bagian', 'sub_dept']
            ],
            [
                'field' => 'age',
                'header' => 'Usia',
                'required' => true,
                'type' => 'Angka',
                'example' => '36',
                'description' => 'Usia karyawan dalam tahun (18-65)',
                'aliases' => ['usia', 'umur', 'age']
            ],
            [
                'field' => 'tenure_years',
                'header' => 'Masa Kerja (Tahun)',
                'required' => true,
                'type' => 'Angka',
                'example' => '6',
                'description' => 'Total masa kerja dalam tahun',
                'aliases' => ['masa_kerja', 'masa_kerja_tahun', 'tenure', 'tenure_years', 'lama_kerja']
            ],
            [
                'field' => 'education',
                'header' => 'Pendidikan',
                'required' => false,
                'type' => 'Teks',
                'example' => 'S1 Teknik Mesin',
                'description' => 'Pendidikan terakhir karyawan',
                'aliases' => ['pendidikan', 'pendidikan_terakhir', 'education', 'tingkat_pendidikan']
            ],
            [
                'field' => 'grade_since',
                'header' => 'Grade Sejak',
                'required' => false,
                'type' => 'Teks',
                'example' => 'April 2026',
                'description' => 'Waktu perolehan grade (contoh: April 2026)',
                'aliases' => ['grade_sejak', 'grade_since', 'tmt_grade']
            ],
            [
                'field' => 'position_since',
                'header' => 'Jabatan Sejak',
                'required' => false,
                'type' => 'Teks',
                'example' => 'April 2023',
                'description' => 'Waktu mulai menjabat posisi saat ini',
                'aliases' => ['jabatan_sejak', 'posisi_sejak', 'position_since', 'tmt_jabatan']
            ],
            [
                'field' => 'flying_risk_reason',
                'header' => 'Alasan Flying Risk',
                'required' => false,
                'type' => 'Teks',
                'example' => 'Career Progression',
                'description' => 'Faktor pemicu flying risk',
                'aliases' => ['alasan_flying_risk', 'flying_risk_reason', 'keterangan_risiko']
            ],
            [
                'field' => 'next_possible_position',
                'header' => 'Posisi Selanjutnya',
                'required' => false,
                'type' => 'Teks',
                'example' => 'Engineering Manager',
                'description' => 'Proyeksi jabatan suksesi berikutnya',
                'aliases' => ['posisi_selanjutnya', 'next_possible_position', 'proyeksi_posisi', 'target_posisi']
            ],
            [
                'field' => 'career_projection',
                'header' => 'Proyeksi Karir',
                'required' => false,
                'type' => 'Teks',
                'example' => 'Manufacturing Engineering Division Head',
                'description' => 'Target jenjang karir jangka panjang',
                'aliases' => ['proyeksi_karir', 'career_projection', 'tujuan_karir']
            ],
            [
                'field' => 'readiness_level',
                'header' => 'Kesiapan Promosi',
                'required' => false,
                'type' => 'Teks',
                'example' => 'Siap dalam 1-2 Tahun',
                'description' => 'Status kesiapan suksesi (contoh: Siap Sekarang, Siap dalam 1-2 Tahun)',
                'aliases' => ['kesiapan_promosi', 'readiness_level', 'tingkat_kesiapan', 'kesiapan']
            ],
            [
                'field' => 'retirement_year',
                'header' => 'Tahun Pensiun',
                'required' => false,
                'type' => 'Angka',
                'example' => '2045',
                'description' => 'Estimasi tahun pensiun (usia 55 tahun)',
                'aliases' => ['tahun_pensiun', 'retirement_year', 'pensiun']
            ],
            [
                'field' => 'recommended_career_path',
                'header' => 'Jalur Karir Rekomendasi',
                'required' => false,
                'type' => 'Teks',
                'example' => 'Managerial',
                'description' => 'Jalur rekomendasi pengembangan karir (Managerial, Specialist, Both, dll)',
                'aliases' => ['jalur_karir_rekomendasi', 'jalur_karir', 'rekomendasi_jalur_karir', 'recommended_career_path', 'career_path']
            ],
            [
                'field' => 'profile_notes',
                'header' => 'Catatan Profil',
                'required' => false,
                'type' => 'Teks',
                'example' => 'Kandidat talent pool dengan dedikasi tinggi dan kepemimpinan solid.',
                'description' => 'Catatan ringkas mengenai karyawan',
                'aliases' => ['catatan_profil', 'catatan', 'profile_notes', 'keterangan', 'notes']
            ],
        ];
    }

    /**
     * Unduh template resmi Excel (.xlsx) per-sheet atau all-sheet dalam bahasa Inggris ('en') atau Indonesia ('id').
     */
    public function generateTemplate(?string $sheetKey = 'all', string $lang = 'en'): Spreadsheet
    {
        $lang = strtolower($lang) === 'id' ? 'id' : 'en';
        $sheetKey = strtolower(trim((string)($sheetKey ?: 'all')));

        $catalog = [
            'profile' => [
                [
                    'en' => ['title' => 'Profile', 'headers' => ['NRP', 'Name', 'Division', 'Department', 'Section / Unit', 'Position', 'Education', 'Job Class', 'Current Grade', 'Age', 'Tenure (Years)', 'Grade Since', 'Position Since']],
                    'id' => ['title' => 'Profile', 'headers' => ['NRP', 'Nama', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Pendidikan', 'Job Class', 'Grade Saat Ini', 'Usia', 'Masa Kerja (Tahun)', 'Grade Sejak', 'Jabatan Sejak']],
                ],
            ],
            'riwayatkarier' => [
                [
                    'en' => ['title' => 'CareerHistory', 'headers' => ['No.', 'NRP', 'Name', 'Effective Date', 'Department', 'Section', 'Position', 'Job Class', 'Grade', 'Change Type', 'Notes']],
                    'id' => ['title' => 'RiwayatKarir', 'headers' => ['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Job Class', 'Grade', 'Tanggal Efektif', 'Jenis Perubahan', 'Keterangan']],
                ],
            ],
            'performance' => [
                [
                    'en' => ['title' => 'Performance', 'headers' => ['NRP', 'Name', '2023', '2024', '2025', '2026']],
                    'id' => ['title' => 'Performance', 'headers' => ['NRP', 'NAMA', '2023', '2024', '2025', '2026']],
                ],
            ],
            'potass' => [
                [
                    'en' => ['title' => 'Potass', 'headers' => ['NRP', 'Name', 'Tanggal / Periode Asesmen', 'Standar Jabatan', 'Assessor / Penilai', 'Vision & Bus Sense', 'Cust. Focus', 'Interpers. Skill', 'Analysis & Judgment', 'Plan. & Drvg Act.', 'Leading & Motivating', 'Teamwork', 'Drive, Courg & Integrity']],
                    'id' => ['title' => 'Potass', 'headers' => ['No.', 'NRP', 'Nama Lengkap', 'Tanggal / Periode Asesmen', 'Standar Jabatan', 'Assessor / Penilai', 'Vision & Bus Sense', 'Cust. Focus', 'Interpers. Skill', 'Analysis & Judgment', 'Plan. & Drvg Act.', 'Leading & Motivating', 'Teamwork', 'Drive, Courg & Integrity']],
                ],
            ],
            'strength' => [
                'sheets' => [
                    'en' => ['title' => 'Strength', 'headers' => ['NRP', 'Nama Lengkap', 'Nama Kekuatan', 'Deskripsi Singkat']],
                    'id' => ['title' => 'Strength', 'headers' => ['NRP', 'Nama Lengkap', 'Nama Kekuatan', 'Deskripsi Singkat']],
                ],
            ],
            'flyingrisk' => [
                [
                    'en' => ['title' => 'Flyingrisk', 'headers' => ['NRP', 'Name', 'Careergrowthpotential', 'Jobmarketdemand', 'CompensationCompetitiveness']],
                    'id' => ['title' => 'Flyingrisk', 'headers' => ['NRP', 'NAMA', 'Careergrowthpotential', 'Jobmarketdemand', 'CompensationCompetitiveness']],
                ],
            ],
            'proyeksikarir' => [
                [
                    'en' => ['title' => 'CareerProjection', 'headers' => ['NRP', 'Name', 'Division', 'Department', 'Position', 'Next Position', 'Career Projection', 'Promotion Readiness', 'Retirement Year', 'Next Department / Function', 'Recommended Career Path']],
                    'id' => ['title' => 'ProyeksiKarir', 'headers' => ['NRP', 'Nama', 'Divisi', 'Departemen', 'Jabatan', 'Posisi Selanjutnya', 'Area yang Diminati Karyawan', 'Jalur Karir yang Direkomendasikan', 'Kemungkinan Jabatan Berikutnya', 'Departemen Berikutnya', 'Proyeksi Puncak Karir', 'Catatan Arah Karir']],
                ],
            ],
            'rencanajob' => [
                [
                    'en' => ['title' => 'JobClassPlan', 'headers' => ['No.', 'NRP', 'Name', 'Plan Year', 'Projected Age', 'Planned Job Class', 'Planned Grade', 'Change Type', 'Target Position', 'Target Department / Function', 'Notes']],
                    'id' => ['title' => 'RencanaJob', 'headers' => ['No.', 'NRP', 'NAMA', 'Tahun Rencana', 'Usia (Proyeksi)', 'Job Class Rencana', 'Grade Rencana', 'Jenis Perubahan', 'Target Jabatan', 'Target Departemen / Fungsi', 'Keterangan']],
                ],
            ],
            'statussuksesi' => [
                [
                    'en' => ['title' => 'SuccessionPosition', 'headers' => ['No.', 'NRP', 'Name', 'Target Position', 'Division', 'Department', 'Section', 'Position Level', 'Reason', 'Needed At', 'Active Status']],
                    'id' => ['title' => 'PosisiSuksesi', 'headers' => ['No.', 'NRP', 'NAMA', 'Jabatan yang Disiapkan untuk Suksesi', 'Divisi', 'Departemen', 'Seksi', 'Level Jabatan', 'Alasan Disiapkan untuk Suksesi', 'Dibutuhkan Pada', 'Status Aktif']],
                ],
                [
                    'en' => ['title' => 'SuccessionCandidate', 'headers' => ['No.', 'Candidate NRP', 'Candidate Name', 'Division', 'Department', 'Section', 'Current Position', 'Readiness', 'Needed At', 'Ranking', 'Notes', 'Target NRP', 'Target Name']],
                    'id' => ['title' => 'CalonPengganti', 'headers' => ['No.', 'NRP', 'Nama Kandidat', 'Divisi', 'Departemen', 'Seksi', 'Jabatan Saat Ini', 'Kesiapan', 'Kapan Dibutuhkan', 'Peringkat Suksesor', 'Catatan', 'NRP KARYAWAN YANG MAU DIGANTI', 'NAMA']],
                ],
            ],
            'developmentgap' => [
                [
                    'en' => ['title' => 'DevGapManagerial', 'headers' => ['No.', 'NRP', 'Name', 'Competency', 'PreviousLevel', 'Short Desc(1)', 'CurrentLevel', 'Short Desc(2)', 'TargetLevel', 'Short Desc(3)', 'Expected Improvement']],
                    'id' => ['title' => 'DetailGapManajerial', 'headers' => ['No.', 'NRP', 'NAMA', 'Kompetensi', 'LevelSebelumnya', 'Deskripsi Singkat(1)', 'LevelSaatIni', 'Deskripsi Singkat(2)', 'TargetLevel', 'Deskripsi Singkat(3)', 'Peningkatan yang Diharapkan']],
                ],
                [
                    'en' => ['title' => 'DevGapTechnical', 'headers' => ['No.', 'NRP', 'Name', 'Competency', 'PreviousLevel', 'Short Desc(1)', 'CurrentLevel', 'Short Desc(2)', 'TargetLevel', 'Short Desc(3)', 'Expected Improvement']],
                    'id' => ['title' => 'DetailGapTechnical', 'headers' => ['No.', 'NRP', 'NAMA', 'Kompetensi', 'LevelSebelumnya', 'Deskripsi Singkat(1)', 'LevelSaatIni', 'Deskripsi Singkat(2)', 'TargetLevel', 'Deskripsi Singkat(3)', 'Peningkatan yang Diharapkan']],
                ],
            ],
            'idp' => [
                [
                    'en' => ['title' => 'IDPManagerial', 'headers' => ['No.', 'NRP', 'Name', 'Competency to Develop', 'Specific Goal (Target)', 'Development Method', 'Activity / Program', 'PIC / Supporter', 'Start', 'End', 'Success Indicator', 'Status', 'Progress']],
                    'id' => ['title' => 'RencanaPengembanganManajerial', 'headers' => ['No.', 'NRP', 'NAMA', 'Kompetensi yang Dikembangkan', 'Metode Pengembangan', 'Aktivitas / Program', 'PIC / Pendukung', 'Mulai', 'Selesai', 'Indikator Keberhasilan', 'Progres']],
                ],
                [
                    'en' => ['title' => 'IDPTechnical', 'headers' => ['No.', 'NRP', 'Name', 'Competency to Develop', 'Specific Goal (Target)', 'Development Method', 'Activity / Program', 'PIC / Supporter', 'Start', 'End', 'Success Indicator', 'Status', 'Progress']],
                    'id' => ['title' => 'RencanaPengembanganTechnical', 'headers' => ['No.', 'NRP', 'NAMA', 'Kompetensi yang Dikembangkan', 'Metode Pengembangan', 'Aktivitas / Program', 'PIC / Pendukung', 'Mulai', 'Selesai', 'Indikator Keberhasilan', 'Progres']],
                ],
            ],
            'reviewpengembangan' => [
                [
                    'en' => ['title' => 'ReviewManagerial', 'headers' => ['No.', 'NRP', 'Name', 'Period', 'Competency (Managerial)', 'Previous Level', 'Current Level', 'Target Level', 'Growth', 'Status', 'Reviewer Notes']],
                    'id' => ['title' => 'ReviewManajerial', 'headers' => ['No.', 'NRP', 'NAMA', 'Periode', 'Kompetensi (Manajerial)', 'Level Sebelumnya', 'Level Saat Ini', 'Level Target', 'Peningkatan', 'Status', 'Catatan Reviewer']],
                ],
                [
                    'en' => ['title' => 'ReviewTechnical', 'headers' => ['No.', 'NRP', 'Name', 'Period', 'Competency (Technical)', 'Previous Level', 'Current Level', 'Target Level', 'Growth', 'Status', 'Reviewer Notes']],
                    'id' => ['title' => 'ReviewTechnical', 'headers' => ['No.', 'NRP', 'NAMA', 'Periode', 'Kompetensi (Technical)', 'Level Sebelumnya', 'Level Saat Ini', 'Level Target', 'Peningkatan', 'Status', 'Catatan Reviewer']],
                ],
            ],
            'riwayatpelatihan' => [
                [
                    'en' => ['title' => 'TrainingHistory', 'headers' => ['No.', 'NRP', 'Name', 'Training Name', 'Category', 'Training Type', 'Organizer', 'Start Date', 'End Date', 'Duration (Hours)', 'Notes', 'Documentation URL']],
                    'id' => ['title' => 'RiwayatPelatihan', 'headers' => ['No.', 'NRP', 'Nama Lengkap', 'Nama Pelatihan', 'Kategori', 'Jenis Pelatihan', 'Penyelenggara', 'Tanggal Mulai', 'Tanggal Selesai', 'Durasi( Jam)', 'Catatan', 'Bukti Dokumentasi URL']],
                ],
            ],
            'sertifikasi' => [
                [
                    'en' => ['title' => 'Certifications', 'headers' => ['NO', 'NRP', 'Name', 'Certification Name', 'Issuer', 'Obtained Date', 'Valid Until', 'Certificate URL']],
                    'id' => ['title' => 'Sertifikasi', 'headers' => ['NO', 'NRP', 'Nama Lengkap', 'Nama Sertifikasi', 'Lembaga Penyelenggara', 'Diperoleh', 'Tanggal Berakhir', 'Bukti Sertifikat URL']],
                ],
            ],
        ];

        $selectedGroups = ($sheetKey === 'all' || !isset($catalog[$sheetKey]))
            ? array_values(array_diff_key($catalog, ['reviewpengembangan' => true]))
            : [$catalog[$sheetKey]];

        $spreadsheet = new Spreadsheet();
        $idx = 0;
        foreach ($selectedGroups as $group) {
            foreach ($group as $def) {
                $cfg = $def[$lang];
                $sheet = $idx === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
                $sheet->setTitle(substr($cfg['title'], 0, 31));

                foreach ($cfg['headers'] as $cIdx => $hText) {
                    $colLetter = Coordinate::stringFromColumnIndex($cIdx + 1);
                    $sheet->setCellValue("{$colLetter}1", $hText);
                }

                $highestCol = Coordinate::stringFromColumnIndex(count($cfg['headers']));
                $sheet->getStyle("A1:{$highestCol}1")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B233E']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1E3A5F']]],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(26);
                for ($c = 1; $c <= count($cfg['headers']); $c++) {
                    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
                }
                $sheet->freezePane('A2');
                $idx++;
            }
        }

        $spreadsheet->setActiveSheetIndex(0);
        return $spreadsheet;
    }

    /**
     * Export seluruh data karyawan ke format Excel multi-sheet terpadu yang 100% kompatibel dengan Data.xlsx:
     * Sheet 1: Profile (12 Kolom)
     * Sheet 2: Performance (C1: NRP, NAME, 2023, 2024, 2025)
     * Sheet 3: Potass (C6: NRP, NAME, dan 8 Indikator Kompetensi Perilaku)
     * Sheet 4: Flyingrisk (C5: NRP, NAME, Careergrowth, Jobmarket, Compensation)
     * Sheet 5: Proyeksikarir (11 Kolom lengkap dengan Jalur Karir Rekomendasi)
     * Sheet 6: Rencanajob (ICP D2 Rencana Job Class & Grade)
     * Sheet 7: RencanaPengembanganManajerial (IDP Manajerial)
     * Sheet 8: RencanaPengembanganTechnical (IDP Technical)
     */
    public function exportAllEmployees(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $karyawanRows = \Illuminate\Support\Facades\DB::table('karyawan')->orderBy('NRP')->get();
        $perfByNrp = \Illuminate\Support\Facades\DB::table('Performance')->get()->groupBy('NRP');
        $potassByNrp = \Illuminate\Support\Facades\DB::table('Potass')->get()->groupBy('NRP');
        $frByNrp = \Illuminate\Support\Facades\DB::table('FlyingRisk')->get()->keyBy('NRP');
        $karirByNrp = \Illuminate\Support\Facades\DB::table('RiwayatKarir')->get()->groupBy('NRP');

        $employees = $karyawanRows->map(function ($k) use ($perfByNrp, $potassByNrp, $frByNrp, $karirByNrp) {
            $nrp = (string) ($k->NRP ?? '');
            $fr = $frByNrp->get($nrp);

            $emp = new \stdClass();
            $emp->nik = $nrp;
            $emp->name = $k->{'Nama Lengkap'} ?? '-';
            $emp->division = $k->Divisi ?? '-';
            $emp->department = $k->Departemen ?? '-';
            $emp->section = $k->Seksi ?? '-';
            $emp->position = $k->Jabatan ?? '-';
            $emp->education = $k->Pendidikan ?? '-';
            $emp->current_job_class = $k->{'Job Class'} ?? '-';
            $emp->current_grade = $k->Grade ?? '-';
            $emp->age = $k->Usia ?? 0;
            $emp->tenure_years = $k->{'Masa Kerja'} ?? 0;
            $emp->grade_since = $k->{'Grade Sejak'} ?? '-';
            $emp->position_since = $k->{'Jabatan Sejak'} ?? '-';
            $emp->flying_risk_status = $fr->Kategori ?? ($k->{'Status Flying Risk'} ?? '-');
            $emp->flying_risk_score = $fr->{'Skor Total'} ?? 0;
            $emp->flying_risk_reason = $fr->Alasan ?? '-';
            $emp->career_growth_potential = $fr->{'Career Growth Potential'} ?? ($fr->{'Pertumbuhan Karir'} ?? '-');
            $emp->job_market_demand = $fr->{'Job Market Demand'} ?? ($fr->{'Pasar Kerja'} ?? '-');
            $emp->compensation_competitiveness = $fr->{'Compensation Competitiveness'} ?? ($fr->Kompensasi ?? '-');

            $emp->performanceAppraisals = ($perfByNrp->get($nrp) ?? collect())->map(function ($p) {
                $o = new \stdClass();
                $o->year_2024 = $p->{'2024'} ?? '-';
                $o->year_2025 = $p->{'2025'} ?? '-';
                $o->year_2026 = $p->{'2026'} ?? '-';
                $o->notes = $p->Catatan ?? '-';
                return $o;
            });

            $emp->talentAssessments = ($potassByNrp->get($nrp) ?? collect())->map(function ($pt) {
                $o = new \stdClass();
                $o->assessment_date = $pt->{'Tanggal / Periode Asesmen'} ?? '-';
                $o->position_standard = $pt->{'Standar Jabatan'} ?? '-';
                $o->potass_score = $pt->{'Skor POTASS (%)'} ?? '-';
                $o->category = $pt->Kategori ?? '-';
                $o->assessor = $pt->Assessor ?? '-';
                return $o;
            });

            $emp->careerHistories = ($karirByNrp->get($nrp) ?? collect())->map(function ($rk) {
                $o = new \stdClass();
                $o->order_no = $rk->{'No.'} ?? '';
                $o->effective_date = $rk->{'Tanggal Efektif'} ?? '-';
                $o->division = $rk->Divisi ?? '-';
                $o->department_section = trim(($rk->Departemen ?? '-') . ' / ' . ($rk->Seksi ?? '-'));
                $o->position = $rk->Jabatan ?? '-';
                $o->job_class_grade = trim(($rk->{'Job Class'} ?? '-') . ' / ' . ($rk->Grade ?? '-'));
                $o->change_type = $rk->{'Jenis Perubahan'} ?? '-';
                $o->notes = $rk->Keterangan ?? '-';
                return $o;
            });

            $emp->careerPlan = null;
            $emp->jobClassPlans = collect();
            $emp->successionPositions = collect();
            $emp->competencyGaps = collect();
            $emp->idpActionPlans = collect();
            $emp->developmentReviews = collect();
            $emp->trainingHistories = collect();
            $emp->certifications = collect();

            return $emp;
        });

        $buildTableSheet = function (string $title, string $table, array $excludeCols = []): array {
            $colsInfo = DB::select("PRAGMA table_info(\"{$table}\")");
            $headers = [];
            foreach ($colsInfo as $c) {
                if (!in_array($c->name, $excludeCols, true)) {
                    $headers[] = $c->name;
                }
            }
            if (empty($headers)) {
                $headers = ['No Data'];
            }
            $dbRows = DB::table($table)->get();
            $rows = [];
            foreach ($dbRows as $r) {
                $rowVals = [];
                foreach ($headers as $col) {
                    $val = $r->{$col} ?? '-';
                    $rowVals[] = ($val === null || $val === '') ? '-' : (string) $val;
                }
                $rows[] = $rowVals;
            }
            return [
                'title' => $title,
                'headers' => $headers,
                'rows' => fn() => $rows,
            ];
        };

        $buildMergedTypedSheet = function (string $title, string $manTable, string $techTable, array $excludeCols = []): array {
            $colsInfo = DB::select("PRAGMA table_info(\"{$manTable}\")");
            $dbCols = [];
            foreach ($colsInfo as $c) {
                if (!in_array($c->name, $excludeCols, true)) {
                    $dbCols[] = $c->name;
                }
            }
            $headers = array_merge(['No.', 'Tipe'], array_values(array_filter($dbCols, fn($c) => $c !== 'No.')));
            $rows = [];
            $no = 1;
            foreach (['Manajerial' => $manTable, 'Technical' => $techTable] as $typeLabel => $tbl) {
                foreach (DB::table($tbl)->get() as $r) {
                    $rowVals = [(string) ($no++), $typeLabel];
                    foreach ($dbCols as $col) {
                        if ($col === 'No.') continue;
                        $val = $r->{$col} ?? '-';
                        $rowVals[] = ($val === null || $val === '') ? '-' : (string) $val;
                    }
                    $rows[] = $rowVals;
                }
            }
            return [
                'title' => $title,
                'headers' => $headers,
                'rows' => fn() => $rows,
            ];
        };

        $sheetConfigs = [
            $buildTableSheet('Profile', 'Profile'),
            $buildTableSheet('Career History', 'RiwayatKarir'),
            $buildTableSheet('Performance', 'Performance'),
            $buildTableSheet('Potass', 'Potass'),
            $buildTableSheet('Strength', 'KekuatanUtama'),
            $buildTableSheet('Flying Risk', 'Flyingrisk'),
            $buildTableSheet('Career Projection', 'ProyeksiKarir'),
            $buildTableSheet('Job Class Plan', 'RencanaJob'),
            $buildTableSheet('Succession Status', 'PosisiSuksesi'),
            $buildTableSheet('Prospective Replacement', 'CalonPengganti'),
            $buildMergedTypedSheet('Development Gap', 'DetailGapManajerial', 'DetailGapTechnical'),
            $buildMergedTypedSheet('Individual Development', 'RencanaPengembanganManajerial', 'RencanaPengembanganTechnical', ['Tujuan Spesifik (Target)']),
            $buildTableSheet('Training History', 'RiwayatPelatihan'),
            $buildTableSheet('Certifications', 'Sertifikasi'),
        ];

        foreach ($sheetConfigs as $idx => $cfg) {
            $sheet = $idx === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheet->setTitle($cfg['title']);

            // Header Row
            foreach ($cfg['headers'] as $cIdx => $hText) {
                $colLetter = Coordinate::stringFromColumnIndex($cIdx + 1);
                $sheet->setCellValue("{$colLetter}1", $hText);
            }

            $highestCol = Coordinate::stringFromColumnIndex(count($cfg['headers']));
            $sheet->getStyle("A1:{$highestCol}1")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B233E']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1E3A5F']]],
            ]);
            $sheet->getRowDimension(1)->setRowHeight(26);

            $rowIdx = 2;
            if (isset($cfg['rows']) && is_callable($cfg['rows'])) {
                $allRows = ($cfg['rows'])($employees);
                foreach ($allRows as $rVals) {
                    foreach ($rVals as $cIdx => $v) {
                        $colLetter = Coordinate::stringFromColumnIndex($cIdx + 1);
                        $sheet->setCellValueExplicit("{$colLetter}{$rowIdx}", (string)$v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    }
                    $sheet->getRowDimension($rowIdx)->setRowHeight(20);
                    $rowIdx++;
                }
            } else {
                foreach ($employees as $emp) {
                    $rowVals = ($cfg['fields'])($emp);
                    foreach ($rowVals as $cIdx => $v) {
                        $colLetter = Coordinate::stringFromColumnIndex($cIdx + 1);
                        $sheet->setCellValueExplicit("{$colLetter}{$rowIdx}", (string)$v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    }
                    $sheet->getRowDimension($rowIdx)->setRowHeight(20);
                    $rowIdx++;
                }
            }

            if ($rowIdx > 2) {
                $sheet->getStyle("A2:{$highestCol}" . ($rowIdx - 1))->applyFromArray([
                    'font' => ['size' => 10],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
                ]);
            }

            foreach (range(1, count($cfg['headers'])) as $c) {
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
            }
            $sheet->freezePane('A2');
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Pratinjau / Review file Excel sebelum diimpor ke sistem.
     * Mengembalikan data sheet, jumlah baris, sampel data terurai, dan status NRP baru vs terdaftar.
     */
    public function previewExcel(UploadedFile $file, ?string $targetSheet = null): array
    {
        $tempDir = storage_path('app/temp_imports');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $tempFileName = 'import_' . bin2hex(random_bytes(8)) . '.' . ($file->getClientOriginalExtension() ?: 'xlsx');
        $targetPath = $tempDir . DIRECTORY_SEPARATOR . $tempFileName;

        $sourcePath = $file->getRealPath() ?: $file->getPathname();
        $moved = false;

        // Windows NTFS fix: Symfony's File::move() checks is_writable() which returns false
        // even when directory has write permissions. We use move_uploaded_file / copy first.
        if ($sourcePath && (file_exists($sourcePath) || is_uploaded_file($sourcePath))) {
            if (@move_uploaded_file($sourcePath, $targetPath) || @copy($sourcePath, $targetPath)) {
                $moved = true;
            }
        }

        if (!$moved) {
            try {
                $file->move($tempDir, $tempFileName);
                $moved = true;
            } catch (\Throwable $e) {
                if (!file_exists($targetPath)) {
                    Log::error('Upload file move error: ' . $e->getMessage());
                    return [
                        'success' => false,
                        'message' => 'Gagal menyimpan file upload ke server: ' . $e->getMessage(),
                    ];
                }
                $moved = true;
            }
        }

        try {
            $reader = IOFactory::createReaderForFile($targetPath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($targetPath);
            $sheetNames = $spreadsheet->getSheetNames();

            $sheetsMeta = [];
            $totalUniqueNrp = [];

            foreach ($sheetNames as $sheetName) {
                if (!$this->sheetMatchesTarget($sheetName, $targetSheet)) {
                    continue;
                }

                $sheet = $spreadsheet->getSheetByName($sheetName);
                $rows = $sheet->toArray(null, true, true, true);
                if (empty($rows)) continue;

                $headerRow = array_shift($rows);
                $normName = $this->normalizeString($sheetName);

                $sheetType = $this->detectSheetType($normName, $headerRow);
                $title = $this->getSheetTitle($sheetType, $sheetName);

                $validCols = array_values(array_filter($headerRow));
                $colLetterMap = [];
                foreach ($headerRow as $cKey => $colName) {
                    if ($colName !== null && $colName !== '') {
                        $colLetterMap[$this->normalizeString($colName)] = $cKey;
                    }
                }

                if ($sheetType === 'calonsuksesi') {
                    $nrpCol = $colLetterMap['nrp_karyawan_yang_mau_diganti'] ?? ($colLetterMap['target_nrp'] ?? 'J');
                    $nameCol = $colLetterMap['target_name'] ?? ($colLetterMap['nama'] ?? 'K');
                } elseif ($sheetType === 'sertifikasi') {
                    $nrpCol = $colLetterMap['nrp'] ?? ($colLetterMap['nik'] ?? 'B');
                    $nameCol = $colLetterMap['nama_lengkap'] ?? ($colLetterMap['nama'] ?? ($colLetterMap['name'] ?? 'C'));
                } else {
                    $nrpCol = $colLetterMap['nrp'] ?? ($colLetterMap['nik'] ?? 'A');
                    $nameCol = $colLetterMap['nama_lengkap'] ?? ($colLetterMap['nama'] ?? ($colLetterMap['name'] ?? 'B'));
                }

                $sampleRows = [];
                $sheetRowCount = 0;

                foreach ($rows as $rKey => $row) {
                    $nrpVal = trim((string)($row[$nrpCol] ?? ''));
                    if ($nrpVal === '') continue;

                    $nameVal = trim((string)($row[$nameCol] ?? ''));
                    $totalUniqueNrp[$nrpVal] = $nameVal;
                    $sheetRowCount++;

                    if ($sheetRowCount <= 8) {
                        $previewBadge = $this->generatePreviewBadge($sheetType, $row, $colLetterMap, $nrpCol, $nameCol);
                        $sampleRows[] = [
                            'nrp' => $nrpVal,
                            'name' => $nameVal,
                            'is_existing' => \Illuminate\Support\Facades\DB::table('Profile')->where('NRP', $nrpVal)->exists(),
                            'preview_badge' => $previewBadge,
                            'row_data' => array_intersect_key($row, array_flip(array_slice(array_keys($headerRow), 0, 15))),
                        ];
                    }
                }

                $sheetsMeta[] = [
                    'name' => $sheetName,
                    'type' => $sheetType,
                    'title' => $title,
                    'total_rows' => $sheetRowCount,
                    'columns' => $validCols,
                    'sample_rows' => $sampleRows,
                ];
            }

            $allExistingNrps = \Illuminate\Support\Facades\DB::table('Profile')->whereIn('NRP', array_keys($totalUniqueNrp))->pluck('NRP')->toArray();
            $existingCount = count($allExistingNrps);
            $newCount = count($totalUniqueNrp) - $existingCount;

            $hasProfileSheetInPreview = collect($sheetsMeta)->contains(function ($s) {
                return $s['type'] === 'profile' && ($s['total_rows'] ?? 0) > 0;
            });
            $totalEmployeesInDb = \Illuminate\Support\Facades\DB::table('Profile')->count();
            $isNonProfileTarget = $targetSheet && $targetSheet !== 'all' && $this->normalizeString($targetSheet) !== 'profile';

            if ($isNonProfileTarget && $totalEmployeesInDb === 0) {
                if (file_exists($targetPath)) @unlink($targetPath);
                return [
                    'success' => false,
                    'message' => 'Data Profile karyawan masih kosong! Wajib mengimpor atau mengisi data Profile terlebih dahulu sebelum mengimpor sheet lain.',
                ];
            }
            if ((!$targetSheet || $targetSheet === 'all') && !$hasProfileSheetInPreview && $totalEmployeesInDb === 0) {
                if (file_exists($targetPath)) @unlink($targetPath);
                return [
                    'success' => false,
                    'message' => 'Sheet "Profile" wajib ada dan berisi data karyawan terlebih dahulu sebelum mengimpor sheet lainnya.',
                ];
            }

            return [
                'success' => true,
                'temp_file_id' => $tempFileName,
                'filename' => $file->getClientOriginalName(),
                'filesize' => number_format(filesize($targetPath) / 1024, 1) . ' KB',
                'is_multisheet' => count($sheetNames) > 1,
                'total_sheets' => count($sheetsMeta),
                'unique_nrp_count' => count($totalUniqueNrp),
                'new_nrp_count' => $newCount,
                'existing_nrp_count' => $existingCount,
                'sheets' => $sheetsMeta,
            ];

        } catch (\Throwable $e) {
            Log::error('Preview Excel Error: ' . $e->getMessage());
            if (file_exists($targetPath)) {
                @unlink($targetPath);
            }
            return [
                'success' => false,
                'message' => 'Gagal membaca isi file Excel: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Memproses impor data karyawan dari UploadedFile atau temp_file_id.
     * Menangani multi-sheet (Profile, Performance, Potass, Flyingrisk, Proyeksikarir) maupun sheet tunggal.
     */
    public function importEmployees(UploadedFile|string $fileOrTempId, bool $updateExisting = true, ?string $targetSheet = null): array
    {
        $filePath = '';
        $isTemp = false;

        if (is_string($fileOrTempId)) {
            if (file_exists($fileOrTempId)) {
                $filePath = $fileOrTempId;
                $isTemp = false;
            } else {
                $filePath = storage_path('app/temp_imports/' . $fileOrTempId);
                $isTemp = true;
            }
            if (!file_exists($filePath)) {
                return [
                    'success' => false,
                    'message' => 'File pratinjau impor tidak ditemukan atau sudah kadaluarsa. Silakan pilih kembali file Excel Anda.',
                    'imported' => 0,
                    'updated' => 0,
                    'skipped' => 0,
                    'errors' => ['File temporer tidak ditemukan'],
                ];
            }
        } else {
            $filePath = $fileOrTempId->getRealPath();
        }

        try {
            $reader = IOFactory::createReaderForFile($filePath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($filePath);
            $sheetNames = $spreadsheet->getSheetNames();
        } catch (\Throwable $e) {
            Log::error('Load Spreadsheet Error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Format file Excel tidak dapat dibaca: ' . $e->getMessage(),
                'imported' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => [$e->getMessage()],
            ];
        }

        // Tentukan sheet yang akan diproses
        $sheetsToProcess = [];
        foreach ($sheetNames as $sName) {
            if (!$this->sheetMatchesTarget($sName, $targetSheet)) {
                continue;
            }
            $sheet = $spreadsheet->getSheetByName($sName);
            $rows = $sheet->toArray(null, true, true, true);
            if (empty($rows)) continue;

            $hdr = array_shift($rows);
            $type = $this->detectSheetType($this->normalizeString($sName), $hdr);

            $sheetsToProcess[] = [
                'name' => $sName,
                'type' => $type,
                'sheet' => $sheet,
                'header' => $hdr,
                'rows' => $rows,
            ];
        }

        // Urutkan pemrosesan: profile harus diproses pertama kali agar master employee terbentuk
        usort($sheetsToProcess, function($a, $b) {
            $order = [
                'profile' => 1,
                'riwayatkarier' => 2,
                'performance' => 3,
                'potass' => 4,
                'strength' => 4.5,
                'flyingrisk' => 5,
                'proyeksikarir' => 6,
                'rencanajob' => 7,
                'statussuksesi' => 8,
                'calonsuksesi' => 8,
                'developmentgap' => 9,
                'idp_manajerial' => 10,
                'idp_technical' => 11,
                'idp' => 12,
                'reviewpengembangan' => 13,
                'riwayatpelatihan' => 14,
                'sertifikasi' => 14,
                'general' => 15
            ];
            $ordA = $order[$a['type']] ?? 20;
            $ordB = $order[$b['type']] ?? 20;
            return $ordA <=> $ordB;
        });

        // Validasi Wajib Profile: jika DB Profile masih kosong dan tidak ada sheet Profile yang valid, tolak impor
        $totalEmployeesInDb = \Illuminate\Support\Facades\DB::table('Profile')->count();
        $hasValidProfileSheet = false;
        foreach ($sheetsToProcess as $stp) {
            if ($stp['type'] === 'profile') {
                foreach ($stp['rows'] as $rCheck) {
                    $firstCell = trim((string)reset($rCheck));
                    if ($firstCell !== '' && !str_starts_with($firstCell, '(')) {
                        $hasValidProfileSheet = true;
                        break 2;
                    }
                }
            }
        }
        $isNonProfileTarget = $targetSheet && $targetSheet !== 'all' && $this->normalizeString($targetSheet) !== 'profile';
        if ($isNonProfileTarget && $totalEmployeesInDb === 0) {
            if ($isTemp && file_exists($filePath)) @unlink($filePath);
            return [
                'success' => false,
                'message' => 'Impor dibatalkan: Data Profile karyawan masih kosong. Wajib import data Profile terlebih dahulu sebelum mengimpor sheet lainnya.',
                'imported' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => ['Data Profile karyawan belum ada di database.'],
            ];
        }
        if ((!$targetSheet || $targetSheet === 'all') && !$hasValidProfileSheet && $totalEmployeesInDb === 0) {
            if ($isTemp && file_exists($filePath)) @unlink($filePath);
            return [
                'success' => false,
                'message' => 'Impor dibatalkan: Sheet "Profile" wajib ada dan berisi data karyawan terlebih dahulu sebelum mengimpor sheet lainnya.',
                'imported' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => ['Sheet Profile wajib ada dan tidak boleh kosong.'],
            ];
        }

        DB::beginTransaction();

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $rowErrors = [];
        $affectedEmployees = [];
        $wipedJobClassEmployees = [];
        $wipedIdpEmployees = [];
        $wipedCareerHistoryEmployees = [];
        $wipedSuccessionEmployees = [];
        $wipedCandidateEmployees = [];
        $wipedGapEmployees = [];
        $wipedReviewEmployees = [];
        $wipedTrainingEmployees = [];
        $wipedCertificationEmployees = [];

        $parseExcelDate = function($val) {
            if ($val !== null && is_numeric($val) && (int)$val > 30000 && (int)$val < 70000) {
                try {
                    return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float)$val)->format('F Y');
                } catch (\Throwable $e) {}
            }
            return trim((string)$val);
        };

        try {
            foreach ($sheetsToProcess as $item) {
                $type = $item['type'];
                $sName = $item['name'];
                $header = $item['header'];
                $rows = $item['rows'];

                if ($type === 'general') {
                    continue;
                }

                $colLetterMap = [];
                foreach ($header as $cKey => $colName) {
                    if ($colName !== null && $colName !== '') {
                        $colLetterMap[$this->normalizeString($colName)] = $cKey;
                    }
                }

                if ($type === 'calonsuksesi') {
                    $nrpCol = $colLetterMap['nrp_karyawan_yang_mau_diganti'] ?? ($colLetterMap['target_nrp'] ?? 'J');
                    $nameCol = $colLetterMap['target_name'] ?? ($colLetterMap['nama'] ?? 'K');
                } elseif ($type === 'sertifikasi') {
                    $nrpCol = $colLetterMap['nrp'] ?? ($colLetterMap['nik'] ?? 'B');
                    $nameCol = $colLetterMap['nama_lengkap'] ?? ($colLetterMap['nama'] ?? ($colLetterMap['name'] ?? 'C'));
                } else {
                    $nrpCol = $colLetterMap['nrp'] ?? ($colLetterMap['nik'] ?? 'A');
                    $nameCol = $colLetterMap['nama_lengkap'] ?? ($colLetterMap['nama'] ?? ($colLetterMap['name'] ?? 'B'));
                }

                foreach ($rows as $rIdx => $row) {
                    $nrp = trim((string)($row[$nrpCol] ?? ''));
                    if ($nrp === '' || str_starts_with($nrp, '(')) continue;

                    $name = trim((string)($row[$nameCol] ?? ''));

                    // Cari atau inisialisasi employee dari tabel Profile
                    $employee = \Illuminate\Support\Facades\DB::table('Profile')->where('NRP', $nrp)->first();

                    if (!$employee) {
                        if ($type === 'profile') {
                            $div = trim((string)($row[$colLetterMap['divisi'] ?? ($colLetterMap['division'] ?? 'D')] ?? '-'));
                            $dept = trim((string)($row[$colLetterMap['departemen'] ?? ($colLetterMap['department'] ?? 'C')] ?? 'Staff'));
                            $pos = trim((string)($row[$colLetterMap['jabatan'] ?? ($colLetterMap['position'] ?? 'I')] ?? 'Staff'));
                            $jc = strtoupper(trim((string)($row[$colLetterMap['job_class'] ?? 'D'] ?? 'JC4')));
                            $gr = strtoupper(trim((string)($row[$colLetterMap['grade_saat_ini'] ?? ($colLetterMap['current_grade'] ?? 'E')] ?? 'G4-1')));
                            $ageCol = $colLetterMap['usia'] ?? ($colLetterMap['age'] ?? 'F');
                            $age = isset($row[$ageCol]) && is_numeric($row[$ageCol]) ? (int)$row[$ageCol] : 35;
                            $tenCol = $colLetterMap['masa_kerja_tahun'] ?? ($colLetterMap['tenure_years'] ?? 'G');
                            $tenure = isset($row[$tenCol]) && is_numeric($row[$tenCol]) ? (int)$row[$tenCol] : 5;
                            $edu = trim((string)($row[$colLetterMap['pendidikan'] ?? ($colLetterMap['education'] ?? 'H')] ?? 'S1'));
                            $sec = trim((string)($row[$colLetterMap['seksi_unit_kerja'] ?? ($colLetterMap['section_unit'] ?? ($colLetterMap['section'] ?? 'J'))] ?? ''));
                            $grSince = $parseExcelDate($row[$colLetterMap['grade_sejak'] ?? ($colLetterMap['grade_since'] ?? 'K')] ?? 'April 2026');
                            $posSince = $parseExcelDate($row[$colLetterMap['jabatan_sejak'] ?? ($colLetterMap['position_since'] ?? 'L')] ?? 'April 2023');

                            $nextNo = \Illuminate\Support\Facades\DB::table('Profile')->count() + 1;
                            $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
                            $stmt = $pdo->prepare('INSERT INTO "Profile" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Pendidikan", "Job Class", "Grade", "Usia", "Masa Kerja", "Grade Sejak", "Jabatan Sejak", "Foto URL") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                            $stmt->execute([
                                (string)$nextNo,
                                $nrp,
                                $name ?: 'Karyawan ' . $nrp,
                                $div ?: '-',
                                $dept ?: 'Staff',
                                $sec ?: '-',
                                $pos ?: 'Staff',
                                $edu ?: 'S1',
                                $jc ?: 'JC4',
                                $gr ?: 'G4-1',
                                (string)$age,
                                (string)$tenure,
                                $grSince ?: 'April 2026',
                                $posSince ?: 'April 2023',
                                trim((string)($row[$colLetterMap['foto_url'] ?? ($colLetterMap['photo_url'] ?? '')] ?? '')),
                            ]);
                            $employee = (object) ['NRP' => $nrp, 'nrp' => $nrp];
                            $imported++;
                        } else {
                            // Sheet non-Profile wajib merujuk ke karyawan yang sudah terdaftar di Profile
                            $skipped++;
                            $rowErrors[] = "Sheet {$sName} baris {$rIdx}: NRP {$nrp} belum terdaftar di Profile (wajib ada di Profile terlebih dahulu).";
                            continue;
                        }
                    } else {
                        if (!$updateExisting) {
                            $skipped++;
                            continue;
                        }
                        $updated++;
                    }

                    $affectedEmployees[$employee->NRP ?? $employee->nrp ?? $nrp] = $employee;

                    // 1. Sheet Profile
                    if ($type === 'profile') {
                        $profileData = [];
                        if (!empty($name)) $profileData['name'] = $name;
                        $mapFirst = function(array $keys) use ($colLetterMap, $row) {
                            foreach ($keys as $k) {
                                if (isset($colLetterMap[$k]) && $row[$colLetterMap[$k]] !== null && trim((string)$row[$colLetterMap[$k]]) !== '') {
                                    return $row[$colLetterMap[$k]];
                                }
                            }
                            return null;
                        };
                        if (($v = $mapFirst(['divisi', 'division'])) !== null) $profileData['division'] = trim((string)$v);
                        if (($v = $mapFirst(['departemen', 'department'])) !== null) $profileData['department'] = trim((string)$v);
                        if (($v = $mapFirst(['jabatan', 'position'])) !== null) $profileData['position'] = trim((string)$v);
                        if (($v = $mapFirst(['job_class'])) !== null) $profileData['current_job_class'] = strtoupper(trim((string)$v));
                        if (($v = $mapFirst(['grade_saat_ini', 'current_grade', 'grade'])) !== null) $profileData['current_grade'] = strtoupper(trim((string)$v));
                        if (($v = $mapFirst(['usia', 'age'])) !== null && is_numeric($v)) $profileData['age'] = (int)$v;
                        if (($v = $mapFirst(['masa_kerja_tahun', 'tenure_years', 'masa_kerja'])) !== null && is_numeric($v)) $profileData['tenure_years'] = (int)$v;
                        if (($v = $mapFirst(['pendidikan', 'education'])) !== null) $profileData['education'] = trim((string)$v);
                        if (($v = $mapFirst(['seksi_unit_kerja', 'section_unit', 'section', 'seksi'])) !== null) $profileData['section'] = trim((string)$v);
                        if (($v = $mapFirst(['grade_sejak', 'grade_since'])) !== null) $profileData['grade_since'] = $parseExcelDate($v);
                        if (($v = $mapFirst(['jabatan_sejak', 'position_since'])) !== null) $profileData['position_since'] = $parseExcelDate($v);
                        if (($v = $mapFirst(['jalur_karir_rekomendasi', 'recommended_career_path'])) !== null) $profileData['recommended_career_path'] = trim((string)$v);
                        if (($v = $mapFirst(['proyeksi_karir', 'career_projection'])) !== null) $profileData['career_projection'] = trim((string)$v);
                        if (($v = $mapFirst(['posisi_selanjutnya', 'next_position'])) !== null) $profileData['next_possible_position'] = trim((string)$v);
                        if (($v = $mapFirst(['kesiapan_promosi', 'promotion_readiness'])) !== null) $profileData['readiness_level'] = trim((string)$v);
                        if (($v = $mapFirst(['tahun_pensiun', 'retirement_year'])) !== null) $profileData['retirement_year'] = trim((string)$v);

                        if (!empty($profileData)) {
                            $colMap = [
                                'name' => 'Nama Lengkap',
                                'division' => 'Divisi',
                                'department' => 'Departemen',
                                'section' => 'Seksi',
                                'position' => 'Jabatan',
                                'education' => 'Pendidikan',
                                'current_job_class' => 'Job Class',
                                'current_grade' => 'Grade',
                                'age' => 'Usia',
                                'tenure_years' => 'Masa Kerja',
                                'grade_since' => 'Grade Sejak',
                                'position_since' => 'Jabatan Sejak',
                            ];
                            $dbProfileUpdate = [];
                            foreach ($colMap as $oldKey => $newCol) {
                                if (array_key_exists($oldKey, $profileData)) {
                                    $dbProfileUpdate[$newCol] = (string)$profileData[$oldKey];
                                }
                            }
                            if (!empty($dbProfileUpdate)) {
                                \Illuminate\Support\Facades\DB::table('Profile')->where('NRP', $nrp)->update($dbProfileUpdate);
                            }
                        }
                    }

                    // 2. Sheet Performance -> Talent Snapshot C1
                    elseif ($type === 'performance') {
                        $latestYear = 0;
                        $latestRating = '-';
                        $yearRatings = ['2023' => '-', '2024' => '-', '2025' => '-', '2026' => '-'];
                        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();

                        foreach ($row as $cKey => $val) {
                            $hdrName = trim((string)($header[$cKey] ?? ''));
                            if (preg_match('/\b(20\d{2})\b/', $hdrName, $yMatches)) {
                                $year = (int)$yMatches[1];
                                $rating = strtoupper(trim((string)$val));
                                if (!empty($rating)) {
                                    $yearRatings[(string)$year] = $rating;
                                    if ($year >= $latestYear) {
                                        $latestYear = $year;
                                        $latestRating = $rating;
                                    }
                                }
                            }
                        }

                        // Pastikan kolom tahun baru (mis. 2027, 2028, 2029, 2030) otomatis ditambahkan ke Performance & karyawan
                        $perfCols = $pdo->query('PRAGMA table_info("Performance")')->fetchAll(\PDO::FETCH_COLUMN, 1);
                        $karCols = $pdo->query('PRAGMA table_info("karyawan")')->fetchAll(\PDO::FETCH_COLUMN, 1);
                        foreach (array_keys($yearRatings) as $yrCol) {
                            if (!in_array((string)$yrCol, $perfCols, true)) {
                                $pdo->exec('ALTER TABLE "Performance" ADD COLUMN "' . $yrCol . '" TEXT');
                                $perfCols[] = (string)$yrCol;
                            }
                            if (!in_array((string)$yrCol, $karCols, true)) {
                                $pdo->exec('ALTER TABLE "karyawan" ADD COLUMN "' . $yrCol . '" TEXT');
                                $karCols[] = (string)$yrCol;
                            }
                        }

                        $catatanPerf = trim((string)($row[$colLetterMap['catatan'] ?? ''] ?? ''));
                        \Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nrp)->delete();
                        $nextNo = \Illuminate\Support\Facades\DB::table('Performance')->count() + 1;

                        $yearKeys = array_keys($yearRatings);
                        $insertCols = array_merge(['No.', 'NRP', 'Nama Lengkap', 'Divisi', 'Departemen', 'Seksi', 'Jabatan'], $yearKeys, ['Catatan']);
                        $quotedCols = array_map(fn($c) => '"' . $c . '"', $insertCols);
                        $placeholders = implode(', ', array_fill(0, count($insertCols), '?'));
                        $stmt = $pdo->prepare('INSERT INTO "Performance" (' . implode(', ', $quotedCols) . ') VALUES (' . $placeholders . ')');
                        $stmt->execute(array_merge([
                            (string)$nextNo,
                            $nrp,
                            $name ?: ($employee->{'Nama Lengkap'} ?? '-'),
                            $employee->Divisi ?? '-',
                            $employee->Departemen ?? '-',
                            $employee->Seksi ?? '-',
                            $employee->Jabatan ?? '-',
                        ], array_values($yearRatings), [$catatanPerf ?: '-']));

                        $setParts = array_map(fn($y) => '"' . $y . '" = ?', $yearKeys);
                        $setParts[] = '"Catatan Performance" = ?';
                        $setParts[] = '"Performance Terakhir" = ?';
                        $stmtUpd = $pdo->prepare('UPDATE "karyawan" SET ' . implode(', ', $setParts) . ' WHERE "NRP" = ?');
                        $stmtUpd->execute(array_merge(array_values($yearRatings), [
                            $catatanPerf ?: '-',
                            $latestYear > 0 ? $latestRating : '-',
                            $nrp,
                        ]));
                        $imported++;
                    }

                    // 3. Sheet Potass -> Talent Snapshot C6
                    elseif ($type === 'potass') {
                        $b1Col = $colLetterMap['vision_&_bus_sense'] ?? ($colLetterMap['vision_bus_sense'] ?? ($colLetterMap['b1'] ?? 'D'));
                        $b2Col = $colLetterMap['cust_focus'] ?? ($colLetterMap['b2'] ?? 'E');
                        $b3Col = $colLetterMap['interpers_skill'] ?? ($colLetterMap['b3'] ?? 'F');
                        $b4Col = $colLetterMap['analysis_&_judgment'] ?? ($colLetterMap['analysis_judgment'] ?? ($colLetterMap['b4'] ?? 'G'));
                        $b5Col = $colLetterMap['plan_&_drvg_act'] ?? ($colLetterMap['plan_drvg_act'] ?? ($colLetterMap['b5'] ?? 'H'));
                        $b6Col = $colLetterMap['leading_&_motivating'] ?? ($colLetterMap['leading_motivating'] ?? ($colLetterMap['b6'] ?? 'I'));
                        $b7Col = $colLetterMap['teamwork'] ?? ($colLetterMap['b7'] ?? 'J');
                        $b8Col = $colLetterMap['drive_courg_&_integrity'] ?? ($colLetterMap['drive_courg_integrity'] ?? ($colLetterMap['b8'] ?? 'K'));

                        $b1 = isset($row[$b1Col]) && is_numeric($row[$b1Col]) ? (float)$row[$b1Col] : 4.0;
                        $b2 = isset($row[$b2Col]) && is_numeric($row[$b2Col]) ? (float)$row[$b2Col] : 4.0;
                        $b3 = isset($row[$b3Col]) && is_numeric($row[$b3Col]) ? (float)$row[$b3Col] : 4.0;
                        $b4 = isset($row[$b4Col]) && is_numeric($row[$b4Col]) ? (float)$row[$b4Col] : 3.0;
                        $b5 = isset($row[$b5Col]) && is_numeric($row[$b5Col]) ? (float)$row[$b5Col] : 3.0;
                        $b6 = isset($row[$b6Col]) && is_numeric($row[$b6Col]) ? (float)$row[$b6Col] : 4.0;
                        $b7 = isset($row[$b7Col]) && is_numeric($row[$b7Col]) ? (float)$row[$b7Col] : 4.0;
                        $b8 = isset($row[$b8Col]) && is_numeric($row[$b8Col]) ? (float)$row[$b8Col] : 4.0;

                        $comp = \App\Services\TalentCalculatorService::calculateBehaviorCompetency([
                            'b1_vision_business' => $b1,
                            'b2_customer_focus' => $b2,
                            'b3_interpersonal_skill' => $b3,
                            'b4_analysis_judgment' => $b4,
                            'b5_planning_driving' => $b5,
                            'b6_leading_motivating' => $b6,
                            'b7_teamwork' => $b7,
                            'b8_drive_courage_integrity' => $b8,
                        ]);

                        $dateCol = $colLetterMap['tanggal_periode_asesmen'] ?? ($colLetterMap['tanggal_/_periode_asesmen'] ?? ($colLetterMap['periode_asesmen'] ?? null));
                        $posCol = $colLetterMap['standar_jabatan'] ?? null;
                        $assessorCol = $colLetterMap['assessor_penilai'] ?? ($colLetterMap['assessor_/_penilai'] ?? ($colLetterMap['assessor'] ?? null));

                        $rawDateVal = ($dateCol && !empty(trim((string)($row[$dateCol] ?? '')))) ? trim((string)$row[$dateCol]) : 'Oct-26';
                        if (is_numeric($rawDateVal) && (float)$rawDateVal > 20000 && (float)$rawDateVal < 100000) {
                            try {
                                $assessmentDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float)$rawDateVal)->format('d F Y');
                            } catch (\Throwable $e) {
                                $assessmentDate = $rawDateVal;
                            }
                        } else {
                            $assessmentDate = $rawDateVal;
                        }
                        $posStd = ($posCol && !empty(trim((string)($row[$posCol] ?? '')))) ? trim((string)$row[$posCol]) : ($employee->Jabatan ?? 'STAFF');
                        $assessor = ($assessorCol && !empty(trim((string)($row[$assessorCol] ?? '')))) ? trim((string)$row[$assessorCol]) : 'Tim Asesor Internal MAP-IN';
                        $pctStr = round($comp['percentage']) . '%';

                        \Illuminate\Support\Facades\DB::table('Potass')
                            ->where('NRP', $nrp)
                            ->where('Tanggal / Periode Asesmen', $assessmentDate)
                            ->delete();
                        $nextNo = \Illuminate\Support\Facades\DB::table('Potass')->count() + 1;
                        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
                        $stmt = $pdo->prepare('INSERT INTO "Potass" ("No.", "NRP", "Nama Lengkap", "Departemen", "Seksi", "Jabatan", "Tanggal / Periode Asesmen", "Standar Jabatan", "Assessor / Penilai", "Vision & Bus. Sense (15%)", "Cust. Focus (15%)", "Interpers. Skill (10%)", "Analysis & Judgment (10%)", "Plan. & Drvg Act. (10%)", "Leading & Motivating (15%)", "Teamwork (10%)", "Drive, Courg & Integ. (15%)", "Skor Tertimbang", "Skor POTASS (%)", "Kolom HAV", "Kategori", "Catatan") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                        $stmt->execute([
                            (string)$nextNo,
                            $nrp,
                            $name ?: ($employee->{'Nama Lengkap'} ?? '-'),
                            $employee->Departemen ?? '-',
                            $employee->Seksi ?? '-',
                            $employee->Jabatan ?? '-',
                            $assessmentDate,
                            $posStd,
                            $assessor,
                            (string)$b1,
                            (string)$b2,
                            (string)$b3,
                            (string)$b4,
                            (string)$b5,
                            (string)$b6,
                            (string)$b7,
                            (string)$b8,
                            (string)$comp['weighted_score'],
                            $pctStr,
                            (string)$comp['kolom_hav'],
                            (string)$comp['category'],
                            '-',
                        ]);

                        $stmtUpd = $pdo->prepare('UPDATE "karyawan" SET "Tanggal / Periode Asesmen" = ?, "Standar Jabatan" = ?, "Assessor / Penilai" = ?, "Vision & Bus. Sense (15%)" = ?, "Cust. Focus (15%)" = ?, "Interpers. Skill (10%)" = ?, "Analysis & Judgment (10%)" = ?, "Plan. & Drvg Act. (10%)" = ?, "Leading & Motivating (15%)" = ?, "Teamwork (10%)" = ?, "Drive, Courg & Integ. (15%)" = ?, "Skor Tertimbang" = ?, "Skor POTASS (%)" = ?, "Kolom HAV" = ?, "Kategori Potass" = ?, "Potass Terakhir" = ? WHERE "NRP" = ?');
                        $stmtUpd->execute([
                            $assessmentDate,
                            $posStd,
                            $assessor,
                            (string)$b1,
                            (string)$b2,
                            (string)$b3,
                            (string)$b4,
                            (string)$b5,
                            (string)$b6,
                            (string)$b7,
                            (string)$b8,
                            (string)$comp['weighted_score'],
                            $pctStr,
                            (string)$comp['kolom_hav'],
                            (string)$comp['category'],
                            $pctStr . ' (' . $comp['category'] . ')',
                            $nrp,
                        ]);
                        $imported++;
                    }

                    // 3b. Sheet Strength -> KekuatanUtama (C4)
                    elseif ($type === 'strength') {
                        $strengthName = trim((string)($row[$colLetterMap['nama_kekuatan'] ?? 'C'] ?? ''));
                        $desc = trim((string)($row[$colLetterMap['deskripsi_singkat'] ?? 'D'] ?? '-'));
                        $valSrc = trim((string)($row[$colLetterMap['sumber_validasi'] ?? 'E'] ?? '-'));
                        $docUrl = trim((string)($row[$colLetterMap['dokumentasi_url'] ?? 'F'] ?? '-'));

                        if ($strengthName !== '') {
                            $nextNo = \Illuminate\Support\Facades\DB::table('KekuatanUtama')->count() + 1;
                            $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
                            $stmt = $pdo->prepare('INSERT INTO "KekuatanUtama" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Nama Kekuatan", "Deskripsi Singkat", "Sumber Validasi", "Dokumentasi URL") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                            $stmt->execute([
                                (string)$nextNo,
                                $nrp,
                                $name ?: ($employee->{'Nama Lengkap'} ?? '-'),
                                $employee->Divisi ?? '-',
                                $employee->Departemen ?? '-',
                                $employee->Seksi ?? '-',
                                $employee->Jabatan ?? '-',
                                $strengthName,
                                $desc !== '' ? $desc : '-',
                                $valSrc !== '' ? $valSrc : '-',
                                $docUrl !== '' ? $docUrl : '-',
                            ]);
                            $imported++;
                        }
                    }

                    // 4. Sheet Flyingrisk -> Talent Snapshot C5
                    elseif ($type === 'flyingrisk') {
                        $growthVal = isset($row['C']) && is_numeric($row['C']) ? (float)$row['C'] : 0.0;
                        $marketVal = isset($row['D']) && is_numeric($row['D']) ? (float)$row['D'] : 0.0;
                        $compVal = isset($row['E']) && is_numeric($row['E']) ? (float)$row['E'] : 0.0;

                        $totalScore = (int)round($growthVal + $marketVal + $compVal);

                        $growthLabel = match((int)round($growthVal)) {
                            2 => 'No clear advancement path',
                            1 => 'Some opportunities, but limited',
                            default => 'Clear advancement opportunities',
                        };
                        $marketLabel = match((int)round($marketVal)) {
                            2 => 'High demand for similar roles in industry',
                            1 => 'Moderate demand',
                            default => 'Low demand',
                        };
                        $compLabel = match((int)round($compVal)) {
                            2 => 'Below industry standard',
                            1 => 'At industry standard',
                            default => 'Above industry standard',
                        };

                        if ($totalScore <= 2) {
                            $riskLevel = 'Low Risk';
                            $interp = 'Employee is highly likely to stay. Minimal intervention needed.';
                        } elseif ($totalScore <= 4) {
                            $riskLevel = 'Moderate Risk';
                            $interp = 'Employee may have some concerns but is not actively looking to leave. Engagement and career development efforts recommended.';
                        } else {
                            $riskLevel = 'High Risk';
                            $interp = 'Employee shows multiple risk factors and could leave within the next 6-12 months. Proactive retention strategies needed.';
                        }

                        \Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nrp)->delete();
                        $nextNo = \Illuminate\Support\Facades\DB::table('Flyingrisk')->count() + 1;
                        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();

                        $stmt = $pdo->prepare('INSERT INTO "Flyingrisk" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Careergrowthpotential", "Jobmarketdemand", "CompensationCompetitiveness", "SkorTotal", "Kategori", "Alasan") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                        $stmt->execute([
                            (string)$nextNo,
                            $nrp,
                            $name ?: ($employee->{'Nama Lengkap'} ?? '-'),
                            $employee->Divisi ?? '-',
                            $employee->Departemen ?? '-',
                            $employee->Seksi ?? '-',
                            $employee->Jabatan ?? '-',
                            $growthLabel,
                            $marketLabel,
                            $compLabel,
                            (string)$totalScore,
                            $riskLevel,
                            $interp,
                        ]);

                        $stmtUpd = $pdo->prepare('UPDATE "karyawan" SET "Careergrowthpotential" = ?, "Jobmarketdemand" = ?, "CompensationCompetitiveness" = ?, "SkorTotal" = ?, "Kategori Flyingrisk" = ?, "Alasan" = ? WHERE "NRP" = ?');
                        $stmtUpd->execute([
                            $growthLabel,
                            $marketLabel,
                            $compLabel,
                            (string)$totalScore,
                            $riskLevel,
                            $interp,
                            $nrp,
                        ]);
                        $imported++;
                    }

                    // 5. Sheet Proyeksikarir -> Informasi Arah Karir & Career Plan
                    elseif ($type === 'proyeksikarir') {
                        $posisiSelanjutnya = trim((string)($row[$colLetterMap['posisi_selanjutnya'] ?? ($colLetterMap['next_position'] ?? 'F')] ?? ''));
                        $areaDiminati = trim((string)($row[$colLetterMap['area_yang_diminati_karyawan'] ?? 'G'] ?? ''));
                        $jalurKarir = trim((string)($row[$colLetterMap['jalur_karir_yang_direkomendasikan'] ?? ($colLetterMap['jalur_karir_rekomendasi'] ?? ($colLetterMap['jalur_karir'] ?? ($colLetterMap['recommended_career_path'] ?? 'H')))] ?? ''));
                        $jabatanBerikutnya = trim((string)($row[$colLetterMap['kemungkinan_jabatan_berikutnya'] ?? 'I'] ?? ''));
                        $deptBerikutnya = trim((string)($row[$colLetterMap['departemen_berikutnya'] ?? ($colLetterMap['kemungkinan_departemen_fungsi_berikutnya'] ?? ($colLetterMap['next_department_function'] ?? 'J'))] ?? ''));
                        $proyeksiPuncak = trim((string)($row[$colLetterMap['proyeksi_puncak_karir'] ?? ($colLetterMap['proyeksi_karir'] ?? ($colLetterMap['career_projection'] ?? 'K'))] ?? ''));
                        $catatanArah = trim((string)($row[$colLetterMap['catatan_arah_karir'] ?? 'L'] ?? ''));

                        $nrpVal = trim((string) ($employee->NRP ?? ($employee->nik ?? '')));
                        $nameVal = trim((string) ($employee->{'Nama Lengkap'} ?? ($employee->name ?? '-'))) ?: '-';
                        $divVal = trim((string) ($employee->Divisi ?? ($employee->division ?? '-'))) ?: '-';
                        $deptVal = trim((string) ($employee->Departemen ?? ($employee->department ?? '-'))) ?: '-';
                        $posVal = trim((string) ($employee->Jabatan ?? ($employee->position ?? '-'))) ?: '-';

                        $pdo = DB::connection()->getPdo();
                        $existsStmt = $pdo->prepare('SELECT COUNT(*) FROM "ProyeksiKarir" WHERE "NRP" = ?');
                        $existsStmt->execute([$nrpVal]);
                        $exists = ((int) $existsStmt->fetchColumn()) > 0;

                        if ($exists) {
                            $stmt = $pdo->prepare('UPDATE "ProyeksiKarir" SET "Nama Lengkap" = ?, "Divisi" = ?, "Departemen" = ?, "Jabatan" = ?, "Area yang Diminati Karyawan" = ?, "Jalur Karir yang Direkomendasikan" = ?, "Kemungkinan Jabatan Berikutnya" = ?, "Departemen Berikutnya" = ?, "Proyeksi Puncak Karir" = ?, "Catatan Arah Karir" = ? WHERE "NRP" = ?');
                            $stmt->execute([
                                $nameVal,
                                $divVal,
                                $deptVal,
                                $posVal,
                                $areaDiminati ?: '-',
                                $jalurKarir ?: '-',
                                $jabatanBerikutnya ?: '-',
                                $deptBerikutnya ?: '-',
                                $proyeksiPuncak ?: '-',
                                $catatanArah ?: '-',
                                $nrpVal,
                            ]);
                        } else {
                            $maxNoStmt = $pdo->query('SELECT MAX(CAST("No." AS INTEGER)) FROM "ProyeksiKarir"');
                            $nextNo = ((int) $maxNoStmt->fetchColumn()) + 1;
                            $stmt = $pdo->prepare('INSERT INTO "ProyeksiKarir" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Jabatan", "Area yang Diminati Karyawan", "Jalur Karir yang Direkomendasikan", "Kemungkinan Jabatan Berikutnya", "Departemen Berikutnya", "Proyeksi Puncak Karir", "Catatan Arah Karir") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                            $stmt->execute([
                                (string) $nextNo,
                                $nrpVal,
                                $nameVal,
                                $divVal,
                                $deptVal,
                                $posVal,
                                $areaDiminati ?: '-',
                                $jalurKarir ?: '-',
                                $jabatanBerikutnya ?: '-',
                                $deptBerikutnya ?: '-',
                                $proyeksiPuncak ?: '-',
                                $catatanArah ?: '-',
                            ]);
                        }
                    }

                    // 6. Sheet Rencanajob -> D2. Rencana Job Class & Grade (JobClassPlan)
                    elseif ($type === 'rencanajob') {
                        $nrpVal = trim((string) ($employee->NRP ?? ($employee->nik ?? '')));
                        $pdo = DB::connection()->getPdo();
                        $pdo->exec('CREATE TABLE IF NOT EXISTS "StatusSuksesi" ("No." TEXT, "NRP" TEXT, "Nama Lengkap" TEXT, "Jabatan yang Disiapkan untuk Suksesi" TEXT, "Divisi" TEXT, "Departemen" TEXT, "Seksi" TEXT, "Level Jabatan" TEXT, "Alasan Disiapkan untuk Suksesi" TEXT, "Dibutuhkan Pada" TEXT, "Status Aktif" TEXT)');

                        if (!isset($wipedJobClassEmployees[$nrpVal])) {
                            $delStmt = $pdo->prepare('DELETE FROM "RencanaJob" WHERE "NRP" = ?');
                            $delStmt->execute([$nrpVal]);
                            $wipedJobClassEmployees[$nrpVal] = true;
                        }

                        $planYear = trim((string)($row[$colLetterMap['tahun_rencana'] ?? ($colLetterMap['plan_year'] ?? 'D')] ?? ''));
                        $projAgeCol = $colLetterMap['usia_proyeksi'] ?? ($colLetterMap['projected_age'] ?? ($colLetterMap['usia'] ?? ($colLetterMap['age'] ?? null)));
                        $projectedAge = ($projAgeCol && isset($row[$projAgeCol]) && is_numeric($row[$projAgeCol]))
                            ? (int)$row[$projAgeCol]
                            : (int)($employee->Usia ?? ($employee->age ?? 35));

                        $jobClass = trim((string)($row[$colLetterMap['job_class_rencana'] ?? ($colLetterMap['planned_job_class'] ?? ($colLetterMap['job_class'] ?? 'F'))] ?? '-'));
                        $grade = trim((string)($row[$colLetterMap['grade_rencana'] ?? ($colLetterMap['planned_grade'] ?? ($colLetterMap['grade'] ?? 'G'))] ?? '-'));
                        $changeType = trim((string)($row[$colLetterMap['jenis_perubahan'] ?? ($colLetterMap['change_type'] ?? 'H')] ?? 'Kenaikan Pangkat Reguler'));
                        $targetPosition = trim((string)($row[$colLetterMap['target_jabatan'] ?? ($colLetterMap['target_position'] ?? ($colLetterMap['target_posisi'] ?? 'I'))] ?? ''));
                        $targetDepartment = trim((string)($row[$colLetterMap['target_departemen_fungsi'] ?? ($colLetterMap['target_department_function'] ?? ($colLetterMap['target_departemen'] ?? 'J'))] ?? ''));
                        $notes = trim((string)($row[$colLetterMap['keterangan'] ?? ($colLetterMap['notes'] ?? ($colLetterMap['catatan'] ?? 'K'))] ?? ''));

                        if (!empty($planYear)) {
                            $maxNoStmt = $pdo->query('SELECT MAX(CAST("No." AS INTEGER)) FROM "RencanaJob"');
                            $nextNo = ((int) $maxNoStmt->fetchColumn()) + 1;
                            $insStmt = $pdo->prepare('INSERT INTO "RencanaJob" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Tahun Rencana", "Usia (Proyeksi)", "Job Class Rencana", "Grade Rencana", "Jenis Perubahan", "Target Jabatan", "Target Departemen", "Keterangan") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                            $insStmt->execute([
                                (string) $nextNo,
                                $nrpVal,
                                trim((string) ($employee->{'Nama Lengkap'} ?? ($employee->name ?? '-'))) ?: '-',
                                trim((string) ($employee->Divisi ?? ($employee->division ?? '-'))) ?: '-',
                                trim((string) ($employee->Departemen ?? ($employee->department ?? '-'))) ?: '-',
                                $planYear,
                                (string) $projectedAge,
                                $jobClass ?: '-',
                                $grade ?: '-',
                                $changeType ?: '-',
                                $targetPosition ?: '-',
                                $targetDepartment ?: '-',
                                $notes ?: '-',
                            ]);
                        }
                    }

                    // 7. Sheet RencanaPengembanganManajerial, RencanaPengembanganTechnical, dan IDP
                    elseif ($type === 'idp_manajerial' || $type === 'idp_technical' || $type === 'idp') {
                        $compType = 'Manajerial';
                        if ($type === 'idp_technical') {
                            $compType = 'Technical';
                        } elseif ($type === 'idp_manajerial') {
                            $compType = 'Manajerial';
                        } elseif (isset($colLetterMap['tipe_kompetensi']) && !empty($row[$colLetterMap['tipe_kompetensi']])) {
                            $compType = ucwords(strtolower(trim($row[$colLetterMap['tipe_kompetensi']])));
                        } elseif (str_contains(strtolower($sName), 'technical') || str_contains(strtolower($sName), 'teknikal')) {
                            $compType = 'Technical';
                        }

                        $competency = trim((string)($row[$colLetterMap['kompetensi_yang_dikembangkan'] ?? ($colLetterMap['competency_to_develop'] ?? ($colLetterMap['kompetensi'] ?? ($colLetterMap['competency'] ?? 'D')))] ?? ''));
                        // Lewati baris sub-header seperti "(8 Kompetensi, 10 Rencana)"
                        if (empty($competency) || str_starts_with($competency, '(')) {
                            continue;
                        }

                        $isTechnical = str_contains(strtolower($compType), 'technical') || str_contains(strtolower($compType), 'teknikal');
                        $targetTable = $isTechnical ? 'RencanaPengembanganTechnical' : 'RencanaPengembanganManajerial';
                        $nrp = (string) ($employee->NRP ?? $nik);
                        $idpTrackKey = $nrp . '_' . $targetTable;
                        if (!isset($wipedIdpEmployees[$idpTrackKey])) {
                            \Illuminate\Support\Facades\DB::table($targetTable)->where('NRP', $nrp)->delete();
                            $wipedIdpEmployees[$idpTrackKey] = true;
                        }

                        $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne("SELECT MAX(CAST(\"No.\" AS INTEGER)) as m FROM \"{$targetTable}\" WHERE \"NRP\" = ?", [$nrp])->m ?? 0);
                        $orderNo = isset($colLetterMap['no']) && is_numeric($row[$colLetterMap['no']])
                            ? (int)$row[$colLetterMap['no']]
                            : ($maxNo + 1);

                        $specificGoal = trim((string)($row[$colLetterMap['tujuan_spesifik_target'] ?? ($colLetterMap['specific_goal_target'] ?? ($colLetterMap['tujuan'] ?? 'E'))] ?? ''));
                        $devMethods = trim((string)($row[$colLetterMap['metode_pengembangan'] ?? ($colLetterMap['development_method'] ?? ($colLetterMap['metode'] ?? 'F'))] ?? ''));
                        $activity = trim((string)($row[$colLetterMap['aktivitas_program'] ?? ($colLetterMap['activity_program'] ?? ($colLetterMap['aktivitas'] ?? 'G'))] ?? ''));
                        $pic = trim((string)($row[$colLetterMap['pic_pendukung'] ?? ($colLetterMap['pic_supporter'] ?? ($colLetterMap['pic'] ?? 'H'))] ?? ''));
                        $startDate = $parseExcelDate($row[$colLetterMap['mulai'] ?? ($colLetterMap['start'] ?? ($colLetterMap['start_date'] ?? 'I'))] ?? '');
                        $endDate = $parseExcelDate($row[$colLetterMap['selesai'] ?? ($colLetterMap['end'] ?? ($colLetterMap['end_date'] ?? 'J'))] ?? '');
                        $indicator = trim((string)($row[$colLetterMap['indikator_keberhasilan'] ?? ($colLetterMap['success_indicator'] ?? ($colLetterMap['indikator'] ?? 'K'))] ?? ''));
                        $status = trim((string)($row[$colLetterMap['status'] ?? 'L'] ?? 'On Progress'));
                        if (empty($status)) $status = 'On Progress';

                        $rawProg = trim((string)($row[$colLetterMap['progres'] ?? ($colLetterMap['progress'] ?? 'M')] ?? '0'));
                        $cleanProg = str_replace('%', '', $rawProg);
                        $progVal = 0;
                        if (is_numeric($cleanProg)) {
                            $num = (float)$cleanProg;
                            if ($num > 0 && $num <= 1.0 && str_contains($rawProg, '.')) {
                                $progVal = (int)round($num * 100);
                            } else {
                                $progVal = (int)round($num);
                            }
                        }
                        if ($progVal < 0) $progVal = 0;
                        if ($progVal > 100) $progVal = 100;

                        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
                        $stmt = $pdo->prepare("INSERT INTO \"{$targetTable}\" (\"No.\", \"NRP\", \"Nama Lengkap\", \"Divisi\", \"Departemen\", \"Seksi\", \"Jabatan\", \"Kompetensi yang Dikembangkan\", \"Tujuan Spesifik (Target)\", \"Metode Pengembangan\", \"Aktivitas / Program\", \"PIC / Pendukung\", \"Mulai\", \"Selesai\", \"Indikator Keberhasilan\", \"Progres\", \"Status\") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([
                            (string) $orderNo,
                            $nrp,
                            $employee->{'Nama Lengkap'} ?? '-',
                            $employee->Divisi ?? '-',
                            $employee->Departemen ?? '-',
                            $employee->Seksi ?? '-',
                            $employee->Jabatan ?? '-',
                            $competency,
                            $specificGoal !== '' ? $specificGoal : '-',
                            $devMethods !== '' ? $devMethods : '-',
                            $activity !== '' ? $activity : '-',
                            $pic !== '' ? $pic : '-',
                            $startDate !== '' ? $startDate : '-',
                            $endDate !== '' ? $endDate : '-',
                            $indicator !== '' ? $indicator : '-',
                            $progVal . '%',
                            $status,
                        ]);
                    }

                    // 8. Sheet RiwayatKarier / CareerHistory -> CareerHistory (Tab Riwayat Karier)
                    elseif ($type === 'riwayatkarier') {
                        $effDate = $parseExcelDate($row[$colLetterMap['tanggal_berlaku'] ?? ($colLetterMap['tanggal_efektif'] ?? ($colLetterMap['effective_date'] ?? 'D'))] ?? '');
                        $deptSec = trim((string)($row[$colLetterMap['departemen_bagian'] ?? ($colLetterMap['departemen_seksi'] ?? ($colLetterMap['departemen'] ?? ($colLetterMap['department_section'] ?? ($colLetterMap['department'] ?? 'E'))))] ?? ''));
                        $secPart = trim((string)($row[$colLetterMap['seksi'] ?? ($colLetterMap['section'] ?? '')] ?? ''));
                        if ($secPart !== '' && !str_contains($deptSec, '/')) {
                            $deptSec = trim($deptSec . ' / ' . $secPart, ' /');
                        }
                        $posVal = trim((string)($row[$colLetterMap['jabatan'] ?? ($colLetterMap['position'] ?? 'F')] ?? ''));
                        $jcGrade = trim((string)($row[$colLetterMap['job_class_grade'] ?? 'G'] ?? ''));
                        if (empty($jcGrade) && (isset($colLetterMap['job_class']) || isset($colLetterMap['grade']))) {
                            $jcPart = trim((string)($row[$colLetterMap['job_class'] ?? 'G'] ?? ''));
                            $grPart = trim((string)($row[$colLetterMap['grade'] ?? 'H'] ?? ''));
                            $jcGrade = trim($jcPart . ($grPart !== '' ? ' / ' . $grPart : ''), ' /');
                        }
                        $chgType = trim((string)($row[$colLetterMap['jenis_perubahan'] ?? ($colLetterMap['change_type'] ?? 'H')] ?? 'Reguler'));
                        $notesVal = trim((string)($row[$colLetterMap['catatan'] ?? ($colLetterMap['keterangan'] ?? ($colLetterMap['notes'] ?? 'I'))] ?? ''));

                        if (empty($effDate) && empty($posVal)) {
                            continue;
                        }

                        $empKey = $employee->NRP ?? $employee->id ?? $nrp;
                        if (!isset($wipedCareerHistoryEmployees[$empKey])) {
                            \Illuminate\Support\Facades\DB::table('RiwayatKarir')->where('NRP', $nrp)->delete();
                            $wipedCareerHistoryEmployees[$empKey] = true;
                        }

                        $nextNo = \Illuminate\Support\Facades\DB::table('RiwayatKarir')->count() + 1;
                        $divVal = trim((string)($row[$colLetterMap['divisi'] ?? ($colLetterMap['division'] ?? '')] ?? ($employee->Divisi ?? '-')));
                        $deptOnly = trim((string)($row[$colLetterMap['departemen'] ?? ($colLetterMap['department'] ?? '')] ?? ($employee->Departemen ?? '-')));
                        $secOnly = trim((string)($row[$colLetterMap['seksi'] ?? ($colLetterMap['section'] ?? '')] ?? ($employee->Seksi ?? '-')));
                        $jcOnly = trim((string)($row[$colLetterMap['job_class'] ?? ''] ?? ''));
                        $grOnly = trim((string)($row[$colLetterMap['grade'] ?? ''] ?? ''));

                        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
                        $stmt = $pdo->prepare('INSERT INTO "RiwayatKarir" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Job Class", "Grade", "Tanggal Efektif", "Jenis Perubahan", "Keterangan") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                        $stmt->execute([
                            (string)$nextNo,
                            $nrp,
                            $name ?: ($employee->{'Nama Lengkap'} ?? '-'),
                            $divVal ?: '-',
                            $deptOnly ?: '-',
                            $secOnly ?: '-',
                            $posVal ?: '-',
                            $jcOnly ?: '-',
                            $grOnly ?: '-',
                            $effDate ?: '-',
                            $chgType ?: 'Reguler',
                            $notesVal ?: '-',
                        ]);

                        $imported++;
                    }

                    // 9. Sheet StatusSuksesi -> SuccessionPosition (Tab Status Suksesi)
                    elseif ($type === 'statussuksesi') {
                        $targetPos = trim((string)($row[$colLetterMap['jabatan_yang_disiapkan_untuk_suksesi'] ?? ($colLetterMap['target_jabatan'] ?? ($colLetterMap['target_position'] ?? 'D'))] ?? ''));
                        if (empty($targetPos) || str_starts_with($targetPos, '(')) {
                            continue;
                        }

                        $nrpVal = trim((string) ($employee->NRP ?? ($employee->nik ?? '')));
                        $pdo = DB::connection()->getPdo();
                        $pdo->exec('CREATE TABLE IF NOT EXISTS "PosisiSuksesi" ("No." TEXT, "NRP" TEXT, "Nama Lengkap" TEXT, "Jabatan yang Disiapkan untuk Suksesi" TEXT, "Divisi" TEXT, "Departemen" TEXT, "Seksi" TEXT, "Level Jabatan" TEXT, "Alasan Disiapkan untuk Suksesi" TEXT, "Dibutuhkan Pada" TEXT, "Status Aktif" TEXT)');

                        if (!isset($wipedSuccessionEmployees[$nrpVal])) {
                            $delStmt = $pdo->prepare('DELETE FROM "PosisiSuksesi" WHERE "NRP" = ?');
                            $delStmt->execute([$nrpVal]);
                            $wipedSuccessionEmployees[$nrpVal] = true;
                        }

                        $maxNoStmt = $pdo->query('SELECT MAX(CAST("No." AS INTEGER)) FROM "PosisiSuksesi"');
                        $nextNo = ((int) $maxNoStmt->fetchColumn()) + 1;

                        $divVal = trim((string)($row[$colLetterMap['divisi'] ?? ($colLetterMap['division'] ?? 'E')] ?? '')) ?: trim((string) ($employee->Divisi ?? ($employee->division ?? '-')));
                        $deptVal = trim((string)($row[$colLetterMap['departemen'] ?? ($colLetterMap['department'] ?? 'F')] ?? '')) ?: trim((string) ($employee->Departemen ?? ($employee->department ?? '-')));
                        $secVal = trim((string)($row[$colLetterMap['seksi'] ?? ($colLetterMap['section'] ?? 'G')] ?? '')) ?: trim((string) ($employee->Seksi ?? ($employee->section ?? '-')));
                        $lvlVal = trim((string)($row[$colLetterMap['level_jabatan'] ?? ($colLetterMap['position_level'] ?? 'H')] ?? '-')) ?: '-';
                        $reasonVal = trim((string)($row[$colLetterMap['alasan_disiapkan_untuk_suksesi'] ?? ($colLetterMap['alasan'] ?? ($colLetterMap['reason'] ?? 'I'))] ?? '-')) ?: '-';
                        $needVal = trim((string)($row[$colLetterMap['dibutuhkan_pada'] ?? ($colLetterMap['kebutuhan'] ?? ($colLetterMap['needed_at'] ?? 'J'))] ?? '-')) ?: '-';
                        if (is_numeric($needVal) && (float) $needVal > 1000) {
                            $needVal = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $needVal)->format('M-Y');
                        }
                        $statusAktif = trim((string)($row[$colLetterMap['status_aktif'] ?? 'K'] ?? 'Aktif')) ?: 'Aktif';

                        $insStmt = $pdo->prepare('INSERT INTO "PosisiSuksesi" ("No.", "NRP", "Nama Lengkap", "Jabatan yang Disiapkan untuk Suksesi", "Divisi", "Departemen", "Seksi", "Level Jabatan", "Alasan Disiapkan untuk Suksesi", "Dibutuhkan Pada", "Status Aktif") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                        $insStmt->execute([
                            (string) $nextNo,
                            $nrpVal,
                            trim((string) ($employee->{'Nama Lengkap'} ?? ($employee->name ?? '-'))) ?: '-',
                            $targetPos,
                            $divVal ?: '-',
                            $deptVal ?: '-',
                            $secVal ?: '-',
                            $lvlVal,
                            $reasonVal,
                            $needVal,
                            $statusAktif,
                        ]);
                    }

                    // 9b. Sheet CalonPengganti / SuccessionCandidate -> SuccessionCandidate (Tab Status Suksesi)
                    elseif ($type === 'calonsuksesi') {
                        $candName = trim((string)($row[$colLetterMap['nama_kandidat'] ?? ($colLetterMap['candidate_name'] ?? 'C')] ?? ''));
                        if (empty($candName) || str_starts_with($candName, '(')) {
                            continue;
                        }

                        $nrpVal = trim((string) ($employee->NRP ?? ($employee->nik ?? '')));
                        $pdo = DB::connection()->getPdo();
                        $pdo->exec('CREATE TABLE IF NOT EXISTS "CalonPengganti" ("No." TEXT, "NRP" TEXT, "Nama Kandidat" TEXT, "Divisi" TEXT, "Departemen" TEXT, "Seksi" TEXT, "Jabatan Saat Ini" TEXT, "Kesiapan" TEXT, "Kapan Dibutuhkan" TEXT, "Peringkat Suksesor" TEXT, "Catatan" TEXT, "NRP KARYAWAN YANG MAU DIGANTI" TEXT, "NAMA" TEXT)');

                        if (!isset($wipedCandidateEmployees[$nrpVal])) {
                            $delStmt = $pdo->prepare('DELETE FROM "CalonPengganti" WHERE "NRP KARYAWAN YANG MAU DIGANTI" = ?');
                            $delStmt->execute([$nrpVal]);
                            $wipedCandidateEmployees[$nrpVal] = true;
                        }

                        $maxNoStmt = $pdo->query('SELECT MAX(CAST("No." AS INTEGER)) FROM "CalonPengganti"');
                        $nextNo = ((int) $maxNoStmt->fetchColumn()) + 1;

                        $candNrp = trim((string)($row[$colLetterMap['nrp'] ?? 'B'] ?? '-')) ?: '-';
                        $candDiv = trim((string)($row[$colLetterMap['divisi'] ?? 'D'] ?? '-')) ?: '-';
                        $candDept = trim((string)($row[$colLetterMap['departemen'] ?? ($colLetterMap['departemen_fungsi_saat_ini'] ?? ($colLetterMap['current_department'] ?? 'E'))] ?? '-')) ?: '-';
                        $candSec = trim((string)($row[$colLetterMap['seksi'] ?? 'F'] ?? '-')) ?: '-';
                        $candPos = trim((string)($row[$colLetterMap['jabatan_saat_ini'] ?? ($colLetterMap['current_position'] ?? 'G')] ?? '-')) ?: '-';
                        $candRdy = trim((string)($row[$colLetterMap['kesiapan'] ?? ($colLetterMap['readiness'] ?? 'H')] ?? '-')) ?: '-';
                        $candNeed = trim((string)($row[$colLetterMap['kapan_dibutuhkan'] ?? ($colLetterMap['needed_at'] ?? 'I')] ?? '-')) ?: '-';
                        if (is_numeric($candNeed) && (float) $candNeed > 1000) {
                            $candNeed = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $candNeed)->format('M-Y');
                        }
                        $candRank = trim((string)($row[$colLetterMap['peringkat_suksesor'] ?? ($colLetterMap['ranking'] ?? 'J')] ?? (string)$nextNo)) ?: (string)$nextNo;
                        $candNotes = trim((string)($row[$colLetterMap['catatan'] ?? ($colLetterMap['notes'] ?? 'K')] ?? '-')) ?: '-';

                        $insStmt = $pdo->prepare('INSERT INTO "CalonPengganti" ("No.", "NRP", "Nama Kandidat", "Divisi", "Departemen", "Seksi", "Jabatan Saat Ini", "Kesiapan", "Kapan Dibutuhkan", "Peringkat Suksesor", "Catatan", "NRP KARYAWAN YANG MAU DIGANTI", "NAMA") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                        $insStmt->execute([
                            (string) $nextNo,
                            $candNrp,
                            $candName,
                            $candDiv,
                            $candDept,
                            $candSec,
                            $candPos,
                            $candRdy,
                            $candNeed,
                            $candRank,
                            $candNotes,
                            $nrpVal,
                            trim((string) ($employee->{'Nama Lengkap'} ?? ($employee->name ?? '-'))) ?: '-',
                        ]);
                    }

                    // 12b. Sheet Sertifikasi -> Certification
                    elseif ($type === 'sertifikasi') {
                        $certName = trim((string)($row[$colLetterMap['nama_sertifikasi'] ?? ($colLetterMap['certification_name'] ?? 'D')] ?? ''));
                        if (empty($certName) || str_starts_with($certName, '(')) {
                            continue;
                        }

                        $nrp = (string) ($employee->NRP ?? $nik);
                        if (!isset($wipedCertificationEmployees[$nrp])) {
                            \Illuminate\Support\Facades\DB::table('Sertifikasi')->where('NRP', $nrp)->delete();
                            $wipedCertificationEmployees[$nrp] = true;
                        }

                        $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "Sertifikasi" WHERE "NRP" = ?', [$nrp])->m ?? 0);
                        $orderNo = isset($colLetterMap['no']) && is_numeric($row[$colLetterMap['no']])
                            ? (int)$row[$colLetterMap['no']]
                            : ($maxNo + 1);

                        $issuer = trim((string)($row[$colLetterMap['lembaga_penyelenggara'] ?? ($colLetterMap['penyelenggara'] ?? ($colLetterMap['issuer'] ?? ($colLetterMap['penerbit'] ?? 'E')))] ?? ''));
                        $obtainedDate = $parseExcelDate($row[$colLetterMap['diperoleh'] ?? ($colLetterMap['obtained_date'] ?? ($colLetterMap['tanggal_diperoleh'] ?? 'F'))] ?? '');
                        $validUntil = $parseExcelDate($row[$colLetterMap['tanggal_berakhir'] ?? ($colLetterMap['valid_until'] ?? ($colLetterMap['berlaku_hingga'] ?? 'G'))] ?? '');
                        $certUrl = trim((string)($row[$colLetterMap['bukti_sertifikat_url'] ?? ($colLetterMap['certificate_url'] ?? 'H')] ?? ''));

                        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
                        $stmt = $pdo->prepare('INSERT INTO "Sertifikasi" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Nama Sertifikasi", "Lembaga Penyelenggara", "Diperoleh", "Tanggal Berakhir", "Bukti Sertifikat URL") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                        $stmt->execute([
                            (string) $orderNo,
                            $nrp,
                            $employee->{'Nama Lengkap'} ?? '-',
                            $employee->Divisi ?? '-',
                            $employee->Departemen ?? '-',
                            $employee->Seksi ?? '-',
                            $employee->Jabatan ?? '-',
                            $certName,
                            ($issuer !== '' && $issuer !== '-') ? $issuer : '-',
                            $obtainedDate !== '' ? $obtainedDate : '-',
                            $validUntil !== '' ? $validUntil : '-',
                            ($certUrl !== '' && $certUrl !== '-') ? $certUrl : '-',
                        ]);
                    }

                    // 10. Sheet DevelopmentGap -> DetailGapManajerial / DetailGapTechnical (Tab Development Gap)
                    elseif ($type === 'developmentgap') {
                        $compName = trim((string)($row[$colLetterMap['kompetensi'] ?? ($colLetterMap['competency'] ?? 'D')] ?? ''));
                        if (empty($compName) || str_starts_with($compName, '(')) {
                            continue;
                        }

                        $rawType = trim((string)($row[$colLetterMap['tipe'] ?? ($colLetterMap['competency_type'] ?? '')] ?? ''));
                        $isTechnical = str_contains(strtolower($sName), 'technical')
                            || str_contains(strtolower($sName), 'teknikal')
                            || str_contains(strtolower($rawType), 'technical')
                            || str_contains(strtolower($rawType), 'teknikal');
                        $targetTable = $isTechnical ? 'DetailGapTechnical' : 'DetailGapManajerial';

                        $nrp = (string) ($employee->NRP ?? $nik);
                        $wipeKey = $nrp . '|' . $targetTable;
                        if (!isset($wipedGapEmployees[$wipeKey])) {
                            \Illuminate\Support\Facades\DB::table($targetTable)->where('NRP', $nrp)->delete();
                            $wipedGapEmployees[$wipeKey] = true;
                        }

                        $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne("SELECT MAX(CAST(\"No.\" AS INTEGER)) as m FROM \"{$targetTable}\" WHERE \"NRP\" = ?", [$nrp])->m ?? 0);
                        $orderNo = isset($colLetterMap['no']) && is_numeric($row[$colLetterMap['no']])
                            ? (int)$row[$colLetterMap['no']]
                            : ($maxNo + 1);

                        $prevLvl = trim((string)($row[$colLetterMap['levelsebelumnya'] ?? ($colLetterMap['level_sebelumnya'] ?? ($colLetterMap['previouslevel'] ?? 'E'))] ?? ''));
                        $prevDesc = trim((string)($row[$colLetterMap['deskripsi_singkat1'] ?? ($colLetterMap['deskripsi_singkat_1'] ?? 'F')] ?? ''));
                        $curLvl = (int)($row[$colLetterMap['levelsaatini'] ?? ($colLetterMap['level_saat_ini'] ?? ($colLetterMap['current_level'] ?? 'G'))] ?? 0);
                        $curDesc = trim((string)($row[$colLetterMap['deskripsi_singkat2'] ?? ($colLetterMap['deskripsi_singkat_2'] ?? ($colLetterMap['deskripsi_saat_ini'] ?? ($colLetterMap['current_desc'] ?? 'H')))] ?? ''));
                        $stdLvl = (int)($row[$colLetterMap['targetlevel'] ?? ($colLetterMap['target_level'] ?? ($colLetterMap['standar_jabatan'] ?? ($colLetterMap['standard_level'] ?? 'I')))] ?? 0);
                        $stdDesc = trim((string)($row[$colLetterMap['deskripsi_singkat3'] ?? ($colLetterMap['deskripsi_singkat_3'] ?? ($colLetterMap['deskripsi_standar'] ?? ($colLetterMap['standard_desc'] ?? 'J')))] ?? ''));
                        $rawGap = $row[$colLetterMap['gap'] ?? ''] ?? null;
                        $gapVal = is_numeric($rawGap) ? (int)$rawGap : ($stdLvl - $curLvl);
                        $sevVal = trim((string)($row[$colLetterMap['tingkat_gap'] ?? ($colLetterMap['tingkat_keparahan'] ?? ($colLetterMap['gap_severity'] ?? ''))] ?? ''));
                        if (empty($sevVal) || $sevVal === '-') {
                            $absGap = abs($gapVal);
                            $sevVal = $absGap >= 2 ? 'Tinggi' : ($absGap === 1 ? 'Sedang' : 'Rendah');
                        }
                        $expImp = trim((string)($row[$colLetterMap['peningkatan_yang_diharapkan'] ?? ($colLetterMap['harapan_peningkatan'] ?? ($colLetterMap['harapan'] ?? ($colLetterMap['expected_improvement'] ?? 'K')))] ?? ''));

                        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
                        $stmt = $pdo->prepare("INSERT INTO \"{$targetTable}\" (\"No.\", \"NRP\", \"Nama Lengkap\", \"Divisi\", \"Departemen\", \"Seksi\", \"Jabatan\", \"Kompetensi\", \"LevelSebelumnya\", \"Deskripsi Singkat(1)\", \"LevelSaatIni\", \"Deskripsi Singkat(2)\", \"TargetLevel\", \"Deskripsi Singkat(3)\", \"Gap\", \"Tingkat Gap\", \"Harapan\") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([
                            (string) $orderNo,
                            $nrp,
                            $employee->{'Nama Lengkap'} ?? '-',
                            $employee->Divisi ?? '-',
                            $employee->Departemen ?? '-',
                            $employee->Seksi ?? '-',
                            $employee->Jabatan ?? '-',
                            $compName,
                            ($prevLvl !== '' && $prevLvl !== '-') ? $prevLvl : '-',
                            ($prevDesc !== '' && $prevDesc !== '-') ? $prevDesc : '-',
                            (string) $curLvl,
                            ($curDesc !== '' && $curDesc !== '-') ? $curDesc : '-',
                            (string) $stdLvl,
                            ($stdDesc !== '' && $stdDesc !== '-') ? $stdDesc : '-',
                            (string) $gapVal,
                            $sevVal,
                            ($expImp !== '' && $expImp !== '-') ? $expImp : '-',
                        ]);
                    }

                    // 11. Sheet ReviewPengembangan -> DevelopmentReview (Tab Review Hasil Pengembangan)
                    elseif ($type === 'reviewpengembangan') {
                        $compName = trim((string)($row[$colLetterMap['kompetensi'] ?? ($colLetterMap['competency'] ?? 'E')] ?? ''));
                        if (empty($compName) || str_starts_with($compName, '(')) {
                            continue;
                        }

                        if (!isset($wipedReviewEmployees[$employee->id])) {
                            $employee->developmentReviews()->delete();
                            $wipedReviewEmployees[$employee->id] = true;
                        }

                        $orderNo = isset($colLetterMap['no']) && is_numeric($row[$colLetterMap['no']])
                            ? (int)$row[$colLetterMap['no']]
                            : (($employee->developmentReviews()->max('order_no') ?? 0) + 1);

                        $periodVal = trim((string)($row[$colLetterMap['periode'] ?? ($colLetterMap['period'] ?? 'D')] ?? 'Juni 2026 – Mei 2027'));
                        $prevLvl = (int)($row[$colLetterMap['level_sebelumnya'] ?? ($colLetterMap['previous_level'] ?? 'F')] ?? 0);
                        $curLvl = (int)($row[$colLetterMap['level_saat_ini'] ?? ($colLetterMap['current_level'] ?? 'G')] ?? 0);
                        $tgtLvl = (int)($row[$colLetterMap['target_level'] ?? 'H'] ?? 0);
                        $rawGrowth = $row[$colLetterMap['growth'] ?? 'I'] ?? null;
                        $growthVal = is_numeric($rawGrowth) ? (int)$rawGrowth : ($curLvl - $prevLvl);
                        $statusVal = trim((string)($row[$colLetterMap['status'] ?? 'J'] ?? ''));
                        if (empty($statusVal) || $statusVal === '-') {
                            $statusVal = $growthVal > 0 ? 'Meningkat' : ($growthVal === 0 ? 'Stabil' : 'Belum Meningkat');
                        }
                        $notesVal = trim((string)($row[$colLetterMap['catatan_reviewer'] ?? ($colLetterMap['reviewer_notes'] ?? 'K')] ?? ''));

                        $employee->developmentReviews()->create([
                            'order_no' => $orderNo,
                            'period' => $periodVal ?: 'Juni 2026 – Mei 2027',
                            'competency' => $compName,
                            'previous_level' => $prevLvl,
                            'current_level' => $curLvl,
                            'target_level' => $tgtLvl,
                            'growth' => $growthVal,
                            'status' => $statusVal,
                            'reviewer_notes' => ($notesVal && $notesVal !== '-') ? $notesVal : null,
                        ]);
                    }

                    // 12. Sheet RiwayatPelatihan -> TrainingHistory (Tab Riwayat Pelatihan)
                    elseif ($type === 'riwayatpelatihan') {
                        $tName = trim((string)($row[$colLetterMap['nama_pelatihan'] ?? ($colLetterMap['training_name'] ?? 'D')] ?? ''));
                        if (empty($tName) || str_starts_with($tName, '(')) {
                            continue;
                        }

                        $nrp = (string) ($employee->NRP ?? $nik);
                        if (!isset($wipedTrainingEmployees[$nrp])) {
                            \Illuminate\Support\Facades\DB::table('RiwayatPelatihan')->where('NRP', $nrp)->delete();
                            $wipedTrainingEmployees[$nrp] = true;
                        }

                        $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "RiwayatPelatihan" WHERE "NRP" = ?', [$nrp])->m ?? 0);
                        $orderNo = isset($colLetterMap['no']) && is_numeric($row[$colLetterMap['no']])
                            ? (int)$row[$colLetterMap['no']]
                            : ($maxNo + 1);

                        $catVal = trim((string)($row[$colLetterMap['kategori'] ?? ($colLetterMap['category'] ?? 'E')] ?? 'Functional'));
                        $typeVal = trim((string)($row[$colLetterMap['jenis_pelatihan'] ?? ($colLetterMap['tipe'] ?? ($colLetterMap['training_type'] ?? 'F'))] ?? 'Classroom'));
                        $orgVal = trim((string)($row[$colLetterMap['penyelenggara'] ?? ($colLetterMap['organizer'] ?? 'G')] ?? ''));
                        $startDate = $parseExcelDate($row[$colLetterMap['tanggal_mulai'] ?? ($colLetterMap['tanggalmulai'] ?? ($colLetterMap['start_date'] ?? ($colLetterMap['tanggal_pelatihan'] ?? 'H')))] ?? '');
                        $endDate = $parseExcelDate($row[$colLetterMap['tanggal_selesai'] ?? ($colLetterMap['tanggalselesai'] ?? ($colLetterMap['end_date'] ?? 'I'))] ?? '');
                        $durKey = $colLetterMap['durasi_jam'] ?? ($colLetterMap['durasi'] ?? ($colLetterMap['duration_hours'] ?? 'J'));
                        $durVal = isset($row[$durKey]) && is_numeric($row[$durKey]) ? (string)(int)$row[$durKey] : '8';
                        $notesVal = trim((string)($row[$colLetterMap['catatan'] ?? ($colLetterMap['notes'] ?? 'K')] ?? ''));
                        $docUrl = trim((string)($row[$colLetterMap['bukti_dokumentasi_url'] ?? ($colLetterMap['documentation_url'] ?? 'L')] ?? ''));

                        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
                        $stmt = $pdo->prepare('INSERT INTO "RiwayatPelatihan" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Nama Pelatihan", "Kategori", "Jenis Pelatihan", "Penyelenggara", "TanggalMulai", "TanggalSelesai", "Durasi(Jam)", "Catatan", "Bukti Dokumentasi URL") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                        $stmt->execute([
                            (string) $orderNo,
                            $nrp,
                            $employee->{'Nama Lengkap'} ?? '-',
                            $employee->Divisi ?? '-',
                            $employee->Departemen ?? '-',
                            $employee->Seksi ?? '-',
                            $employee->Jabatan ?? '-',
                            $tName,
                            ($catVal !== '' && $catVal !== '-') ? $catVal : 'Functional',
                            ($typeVal !== '' && $typeVal !== '-') ? $typeVal : 'Classroom',
                            ($orgVal !== '' && $orgVal !== '-') ? $orgVal : '-',
                            $startDate !== '' ? $startDate : '-',
                            $endDate !== '' ? $endDate : '-',
                            $durVal,
                            ($notesVal !== '' && $notesVal !== '-') ? $notesVal : '-',
                            ($docUrl !== '' && $docUrl !== '-') ? $docUrl : '-',
                        ]);
                    }
                }
            }

            // Sinkronkan dan hitung ulang kalkulator talenta (C1 + C6 -> HAV 16-Box & Talent Pool) untuk semua karyawan yang terpengaruh
            foreach ($affectedEmployees as $emp) {
                if ($emp instanceof Employee) {
                    \App\Services\TalentCalculatorService::syncEmployeeTalentSnapshot($emp);
                }
            }

            DB::commit();

            if ($isTemp && file_exists($filePath)) {
                @unlink($filePath);
            }

            return [
                'success' => true,
                'message' => "Proses impor berhasil! {$imported} data karyawan baru ditambahkan, {$updated} data diperbarui" . ($skipped > 0 ? ", {$skipped} data dilewati" : '') . '.',
                'imported' => $imported,
                'updated' => $updated,
                'skipped' => $skipped,
                'errors' => $rowErrors,
            ];

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Import Excel Transaction Failed: ' . $e->getMessage() . "\n" . $e->getTraceAsString());

            if ($isTemp && file_exists($filePath)) {
                @unlink($filePath);
            }

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses data ke database: ' . $e->getMessage(),
                'imported' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => [$e->getMessage()],
            ];
        }
    }

    /**
     * Deteksi tipe sheet berdasarkan nama sheet dan header kolom
     */
    private function detectSheetType(string $normalizedSheetName, array $headers): string
    {
        if (str_contains($normalizedSheetName, 'profile') || str_contains($normalizedSheetName, 'profil')) {
            return 'profile';
        }
        if (str_contains($normalizedSheetName, 'riwayatkarier') || str_contains($normalizedSheetName, 'riwayatkarir') || str_contains($normalizedSheetName, 'riwayat_karier') || str_contains($normalizedSheetName, 'riwayat_karir') || str_contains($normalizedSheetName, 'careerhistory') || str_contains($normalizedSheetName, 'career_history')) {
            return 'riwayatkarier';
        }
        if (str_contains($normalizedSheetName, 'performance') || str_contains($normalizedSheetName, 'performa') || str_contains($normalizedSheetName, 'kinerja')) {
            return 'performance';
        }
        if (str_contains($normalizedSheetName, 'potass') || str_contains($normalizedSheetName, 'potensi')) {
            return 'potass';
        }
        if (str_contains($normalizedSheetName, 'strength') || str_contains($normalizedSheetName, 'kekuatan')) {
            return 'strength';
        }
        if (str_contains($normalizedSheetName, 'flying') || str_contains($normalizedSheetName, 'risk') || str_contains($normalizedSheetName, 'risiko')) {
            return 'flyingrisk';
        }
        if (str_contains($normalizedSheetName, 'rencanajob') || str_contains($normalizedSheetName, 'rencana_job') || str_contains($normalizedSheetName, 'jobclass') || str_contains($normalizedSheetName, 'job_class')) {
            return 'rencanajob';
        }
        if (str_contains($normalizedSheetName, 'calonpengganti') || str_contains($normalizedSheetName, 'calon_pengganti') || str_contains($normalizedSheetName, 'calonsukses') || str_contains($normalizedSheetName, 'calon_sukses') || str_contains($normalizedSheetName, 'successioncandidate') || str_contains($normalizedSheetName, 'succession_candidate')) {
            return 'calonsuksesi';
        }
        if (str_contains($normalizedSheetName, 'statussuksesi') || str_contains($normalizedSheetName, 'status_suksesi') || str_contains($normalizedSheetName, 'posisisuksesi') || str_contains($normalizedSheetName, 'posisi_suksesi') || str_contains($normalizedSheetName, 'suksesi') || str_contains($normalizedSheetName, 'succession')) {
            return 'statussuksesi';
        }
        if (str_contains($normalizedSheetName, 'sertifika') || str_contains($normalizedSheetName, 'serifika') || str_contains($normalizedSheetName, 'certification')) {
            return 'sertifikasi';
        }
        if (str_contains($normalizedSheetName, 'developmentgap') || str_contains($normalizedSheetName, 'development_gap') || str_contains($normalizedSheetName, 'competency_gap') || str_contains($normalizedSheetName, 'gap')) {
            return 'developmentgap';
        }
        if (str_contains($normalizedSheetName, 'reviewpengembangan') || str_contains($normalizedSheetName, 'review_pengembangan') || str_contains($normalizedSheetName, 'developmentreview') || str_contains($normalizedSheetName, 'development_review') || str_contains($normalizedSheetName, 'review')) {
            return 'reviewpengembangan';
        }
        if (str_contains($normalizedSheetName, 'riwayatpelatihan') || str_contains($normalizedSheetName, 'riwayat_pelatihan') || str_contains($normalizedSheetName, 'pelatihan') || str_contains($normalizedSheetName, 'training')) {
            return 'riwayatpelatihan';
        }
        if (str_contains($normalizedSheetName, 'pengembanganmanajerial') || (str_contains($normalizedSheetName, 'pengembangan') && str_contains($normalizedSheetName, 'manajerial')) || str_contains($normalizedSheetName, 'idp_manajerial') || str_contains($normalizedSheetName, 'idpmanagerial') || str_contains($normalizedSheetName, 'idp_managerial')) {
            return 'idp_manajerial';
        }
        if (str_contains($normalizedSheetName, 'pengembangantechnical') || (str_contains($normalizedSheetName, 'pengembangan') && (str_contains($normalizedSheetName, 'technical') || str_contains($normalizedSheetName, 'teknikal'))) || str_contains($normalizedSheetName, 'idp_technical') || str_contains($normalizedSheetName, 'idptechnical') || $normalizedSheetName === 'technical' || $normalizedSheetName === 'teknikal') {
            return 'idp_technical';
        }
        if (str_contains($normalizedSheetName, 'idp') || str_contains($normalizedSheetName, 'pengembangan')) {
            return 'idp';
        }
        if (str_contains($normalizedSheetName, 'proyeksi') || str_contains($normalizedSheetName, 'projection') || str_contains($normalizedSheetName, 'karir') || str_contains($normalizedSheetName, 'career')) {
            return 'proyeksikarir';
        }

        // Cek isi header jika nama sheet bukan standar
        $hdrStrings = implode(' ', array_map([$this, 'normalizeString'], array_values(array_filter($headers))));
        if (str_contains($hdrStrings, 'nrp_karyawan_yang_mau_diganti') || str_contains($hdrStrings, 'target_nrp') || str_contains($hdrStrings, 'nama_kandidat') || str_contains($hdrStrings, 'candidate_name')) {
            return 'calonsuksesi';
        }
        if (str_contains($hdrStrings, 'nama_sertifikasi') || str_contains($hdrStrings, 'certification_name')) {
            return 'sertifikasi';
        }
        if (str_contains($hdrStrings, 'vision') || str_contains($hdrStrings, 'b1')) {
            return 'potass';
        }
        if (str_contains($hdrStrings, 'careergrowth') || str_contains($hdrStrings, 'jobmarket')) {
            return 'flyingrisk';
        }
        if (str_contains($hdrStrings, 'posisi_selanjutnya') || str_contains($hdrStrings, 'kesiapan_promosi')) {
            return 'proyeksikarir';
        }
        if (str_contains($hdrStrings, 'tahun_rencana') || str_contains($hdrStrings, 'job_class_rencana') || str_contains($hdrStrings, 'grade_rencana')) {
            return 'rencanajob';
        }
        if (str_contains($hdrStrings, 'kompetensi_yang_dikembangkan') || str_contains($hdrStrings, 'metode_pengembangan')) {
            if (str_contains($hdrStrings, 'technical') || str_contains($normalizedSheetName, 'technical') || str_contains($normalizedSheetName, 'teknikal')) {
                return 'idp_technical';
            }
            if (str_contains($hdrStrings, 'manajerial') || str_contains($normalizedSheetName, 'manajerial')) {
                return 'idp_manajerial';
            }
            return 'idp';
        }
        if (preg_match('/\b20\d{2}\b/', $hdrStrings)) {
            return 'performance';
        }

        return 'general';
    }

    /**
     * Dapatkan judul human-readable untuk tipe sheet
     */
    private function getSheetTitle(string $type, string $sheetName): string
    {
        return match ($type) {
            'profile' => 'Employee Profile Master Data',
            'riwayatkarier' => 'Career History',
            'performance' => 'Performance Appraisal (Talent Snapshot C1)',
            'potass' => 'Potential Assessment (Talent Snapshot C6)',
            'strength' => 'Kekuatan Utama (Talent Snapshot C4)',
            'flyingrisk' => 'Turnover Risk (Talent Snapshot C5)',
            'proyeksikarir' => 'Career Direction & Projection',
            'rencanajob' => 'Job Class & Grade Plan (ICP D2)',
            'statussuksesi' => 'Succession Status & Target Position',
            'developmentgap' => 'Competency Development Gap',
            'idp_manajerial' => 'Managerial Development Plan (IDP)',
            'idp_technical' => 'Technical Development Plan (IDP)',
            'idp' => 'Individual Development Plan (IDP)',
            'calonsuksesi' => 'Succession Candidates',
            'reviewpengembangan' => 'Development Review',
            'riwayatpelatihan' => 'Training History',
            'sertifikasi' => 'Certifications',
            default => 'Data Sheet: ' . $sheetName,
        };
    }

    /**
     * Buat badge ringkasan kalkulasi cerdas untuk preview baris sampel
     */
    private function generatePreviewBadge(string $type, array $row, array $colLetterMap, string $nrpCol, string $nameCol): string
    {
        if ($type === 'profile') {
            $dept = $row[$colLetterMap['departemen'] ?? ($colLetterMap['department'] ?? 'C')] ?? '-';
            $pos = $row[$colLetterMap['jabatan'] ?? ($colLetterMap['position'] ?? 'I')] ?? '-';
            return "{$dept} | {$pos}";
        }

        if ($type === 'performance') {
            $pts = 0;
            $yrCount = 0;
            foreach ($row as $cK => $val) {
                if ($cK !== $nrpCol && $cK !== $nameCol && !empty($val)) {
                    $pts += \App\Services\TalentCalculatorService::ratingToPoints((string)$val);
                    $yrCount++;
                }
            }
            $b = \App\Services\TalentCalculatorService::calculateBarisHav($pts);
            return "Total Skor: {$pts} | Baris HAV: {$b['code']} ({$b['label']})";
        }

        if ($type === 'potass') {
            $bScores = [
                'b1_vision_business' => (float)($row['C'] ?? 4.0),
                'b2_customer_focus' => (float)($row['D'] ?? 4.0),
                'b3_interpersonal_skill' => (float)($row['E'] ?? 4.0),
                'b4_analysis_judgment' => (float)($row['F'] ?? 3.0),
                'b5_planning_driving' => (float)($row['G'] ?? 3.0),
                'b6_leading_motivating' => (float)($row['H'] ?? 4.0),
                'b7_teamwork' => (float)($row['I'] ?? 4.0),
                'b8_drive_courage_integrity' => (float)($row['J'] ?? 4.0),
            ];
            $comp = \App\Services\TalentCalculatorService::calculateBehaviorCompetency($bScores);
            return "POTASS: {$comp['percentage']}% | Kolom HAV: {$comp['kolom_hav']} ({$comp['category']})";
        }

        if ($type === 'flyingrisk') {
            $g = (float)($row['C'] ?? 0);
            $m = (float)($row['D'] ?? 0);
            $c = (float)($row['E'] ?? 0);
            $tot = (int)round($g + $m + $c);
            $lvl = $tot <= 2 ? 'Low Risk' : ($tot <= 4 ? 'Moderate Risk' : 'High Risk');
            return "Skor Turn-over: {$tot}/6 | {$lvl}";
        }

        if ($type === 'proyeksikarir') {
            $next = $row[$colLetterMap['posisi_selanjutnya'] ?? 'F'] ?? '-';
            $rdy = $row[$colLetterMap['kesiapan_promosi'] ?? 'H'] ?? '-';
            $jalur = $row[$colLetterMap['jalur_karir_rekomendasi'] ?? ($colLetterMap['jalur_karir'] ?? ($colLetterMap['recommended_career_path'] ?? ($colLetterMap['rekomendasi_jalur_karir'] ?? 'K')))] ?? '';
            $badge = "Target: {$next} (Kesiapan: {$rdy})";
            if (!empty($jalur)) {
                $badge .= " | Jalur: {$jalur}";
            }
            return $badge;
        }

        if ($type === 'rencanajob') {
            $yr = $row[$colLetterMap['tahun_rencana'] ?? 'D'] ?? '-';
            $jc = $row[$colLetterMap['job_class_rencana'] ?? 'F'] ?? '-';
            $gr = $row[$colLetterMap['grade_rencana'] ?? 'G'] ?? '-';
            $chg = $row[$colLetterMap['jenis_perubahan'] ?? 'H'] ?? '-';
            return "Rencana: {$yr} | {$jc} ({$gr}) | {$chg}";
        }

        if ($type === 'idp_manajerial' || $type === 'idp_technical' || $type === 'idp') {
            $comp = $row[$colLetterMap['kompetensi_yang_dikembangkan'] ?? ($colLetterMap['kompetensi'] ?? 'D')] ?? '-';
            $st = $row[$colLetterMap['status'] ?? 'L'] ?? 'On Progress';
            $pr = $row[$colLetterMap['progres'] ?? ($colLetterMap['progress'] ?? 'M')] ?? '0%';
            return "Kompetensi: {$comp} | Status: {$st} ({$pr})";
        }

        return 'Data Terverifikasi';
    }

    /**
     * Memeriksa apakah nama sheet cocok dengan filter target sheet
     */
    private function sheetMatchesTarget(string $sheetName, ?string $targetSheet): bool
    {
        if (!$targetSheet || $targetSheet === 'all') {
            return true;
        }
        if (strcasecmp($sheetName, $targetSheet) === 0) {
            return true;
        }
        $normTarget = $this->normalizeString($targetSheet);
        $normSheet = $this->normalizeString($sheetName);

        if ($normTarget === 'reviewpengembangan' || $normTarget === 'review_pengembangan' || $normTarget === 'developmentreview' || $normTarget === 'development_review') {
            return str_contains($normSheet, 'review');
        }
        if ($normTarget === 'idp' || $normTarget === 'rencanapengembangan') {
            return (str_contains($normSheet, 'pengembangan') || str_contains($normSheet, 'idp') || str_contains($normSheet, 'technical') || str_contains($normSheet, 'teknikal') || str_contains($normSheet, 'manajerial') || str_contains($normSheet, 'managerial')) && !str_contains($normSheet, 'review') && !str_contains($normSheet, 'gap');
        }
        if ($normTarget === 'idpmanagerial' || $normTarget === 'idp_managerial' || $normTarget === 'rencanapengembanganmanajerial') {
            return (str_contains($normSheet, 'managerial') || str_contains($normSheet, 'manajerial')) && (str_contains($normSheet, 'idp') || str_contains($normSheet, 'pengembangan'));
        }
        if ($normTarget === 'idptechnical' || $normTarget === 'idp_technical' || $normTarget === 'rencanapengembangantechnical') {
            return (str_contains($normSheet, 'technical') || str_contains($normSheet, 'teknikal')) && (str_contains($normSheet, 'idp') || str_contains($normSheet, 'pengembangan'));
        }
        if ($normTarget === 'rencanajob' || $normTarget === 'jobclass' || $normTarget === 'jobclassplan' || $normTarget === 'job_class_plan') {
            return (str_contains($normSheet, 'job') || str_contains($normSheet, 'rencanajob')) && !str_contains($normSheet, 'pengembangan');
        }
        if ($normTarget === 'riwayatkarier' || $normTarget === 'riwayatkarir' || $normTarget === 'riwayat_karier' || $normTarget === 'careerhistory' || $normTarget === 'career_history') {
            return str_contains($normSheet, 'riwayatkarier') || str_contains($normSheet, 'riwayatkarir') || str_contains($normSheet, 'riwayat_karier') || str_contains($normSheet, 'riwayat_karir') || str_contains($normSheet, 'careerhistory') || str_contains($normSheet, 'career_history');
        }
        if ($normTarget === 'sertifikasi' || $normTarget === 'certifications' || $normTarget === 'certification') {
            return str_contains($normSheet, 'sertifikasi') || str_contains($normSheet, 'certif') || $normSheet === 'sheet1';
        }
        if ($normTarget === 'proyeksikarir' || $normTarget === 'careerprojection' || $normTarget === 'career_projection') {
            return str_contains($normSheet, 'proyeksi') || str_contains($normSheet, 'projection');
        }
        if ($normTarget === 'statussuksesi' || $normTarget === 'status_suksesi' || $normTarget === 'successionstatus' || $normTarget === 'succession_status') {
            return str_contains($normSheet, 'suksesi') || str_contains($normSheet, 'succession') || str_contains($normSheet, 'calon');
        }
        if ($normTarget === 'developmentgap' || $normTarget === 'development_gap') {
            return str_contains($normSheet, 'gap');
        }
        if ($normTarget === 'riwayatpelatihan' || $normTarget === 'riwayat_pelatihan' || $normTarget === 'traininghistory' || $normTarget === 'training_history') {
            return str_contains($normSheet, 'pelatihan') || str_contains($normSheet, 'training') || str_contains($normSheet, 'sertifika') || str_contains($normSheet, 'serifika') || str_contains($normSheet, 'certification');
        }
        return $normTarget === $normSheet;
    }

    /**
     * Normalisasi string untuk pencocokan header fleksibel (lowercase, tanpa simbol & spasi)
     */
    private function normalizeString(string $str): string
    {
        $clean = str_replace(['*', '(', ')', '/', '\\', '-', '.', ',', "\n", "\r", '&'], ' ', $str);
        $clean = trim($clean);
        $clean = preg_replace('/[\s_]+/', '_', $clean);
        return strtolower(trim($clean, '_'));
    }
}
