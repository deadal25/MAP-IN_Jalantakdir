<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\PerformanceAppraisal;
use App\Models\TalentAssessment;
use App\Models\CareerPlan;
use App\Models\CareerHistory;
use App\Models\JobClassPlan;
use App\Models\KeyStrength;
use App\Models\SuccessionPosition;
use App\Models\SuccessionCandidate;
use App\Models\CompetencyGap;
use App\Models\IdpActionPlan;
use App\Models\DevelopmentReview;
use App\Models\TrainingHistory;
use App\Models\Certification;
use App\Services\TalentCalculatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TalentRawDataController extends Controller
{
    /**
     * Tampilan utama Impor Data Talenta: Kelola data mentah per sheet (Profile, Performance, Potass, Flyingrisk, Proyeksikarir)
     */
    public function index(Request $request)
    {
        $allEmployees = collect();

        // 1. Data Sheet: Profile
        $profiles = DB::table('Profile')->orderByRaw('CAST("No." AS INTEGER) ASC')->get()->map(function ($emp, $idx) {
            return [
                'no' => $emp->{'No.'} ?? ($idx + 1),
                'nik' => $emp->NRP ?? '-',
                'name' => $emp->{'Nama Lengkap'} ?? '-',
                'division' => $emp->Divisi ?: '-',
                'department' => $emp->Departemen ?: '-',
                'current_job_class' => $emp->{'Job Class'} ?: '-',
                'current_grade' => $emp->Grade ?: '-',
                'age' => $emp->Usia ?: '-',
                'tenure_years' => $emp->{'Masa Kerja'} ?: '-',
                'education' => $emp->Pendidikan ?: '-',
                'position' => $emp->Jabatan ?: '-',
                'section' => $emp->Seksi ?: '-',
                'grade_since' => $emp->{'Grade Sejak'} ?: '-',
                'position_since' => $emp->{'Jabatan Sejak'} ?: '-',
            ];
        });

        // 2. Data Sheet: Performance (C1)
        $performances = DB::table('Performance')
            ->selectRaw('"Performance".rowid as _rowid, "Performance".*')
            ->orderByRaw('CAST("No." AS INTEGER) ASC, rowid ASC')
            ->get()
            ->map(function ($p, $idx) {
            $p23 = $p->{'2023'} ?: '-';
            $p24 = $p->{'2024'} ?: '-';
            $p25 = $p->{'2025'} ?: '-';
            $p26 = $p->{'2026'} ?: '-';

            $pts = 0;
            if ($p23 !== '-') $pts += TalentCalculatorService::ratingToPoints($p23);
            if ($p24 !== '-') $pts += TalentCalculatorService::ratingToPoints($p24);
            if ($p25 !== '-') $pts += TalentCalculatorService::ratingToPoints($p25);
            if ($p26 !== '-') $pts += TalentCalculatorService::ratingToPoints($p26);
            $baris = TalentCalculatorService::calculateBarisHav($pts);

            return [
                'rowid' => $p->_rowid ?? null,
                'no' => !empty(trim((string) ($p->{'No.'} ?? ''))) ? $p->{'No.'} : ($idx + 1),
                'nik' => $p->NRP ?? '-',
                'name' => $p->{'Nama Lengkap'} ?? '-',
                'division' => $p->Divisi ?: '-',
                'department' => $p->Departemen ?: '-',
                'section' => $p->Seksi ?: '-',
                'position' => $p->Jabatan ?: '-',
                'p2023' => $p23,
                'p2024' => $p24,
                'p2025' => $p25,
                'p2026' => $p26,
                'notes' => $p->Catatan ?: '-',
                'total_points' => $pts,
                'baris_hav' => $baris['code'] . ' (' . $baris['label'] . ')',
                'performance_current' => $p26 !== '-' ? $p26 : ($p25 !== '-' ? $p25 : '-'),
            ];
        });

        // 3. Data Sheet: Potass (C6)
        $profileMapForPotass = DB::table('Profile')->get()->keyBy('NRP');
        $potasses = DB::table('Potass')->orderByRaw('CAST("No." AS INTEGER) ASC')->get()->map(function ($row, $idx) use ($profileMapForPotass) {
            $nrp = (string)($row->NRP ?? '');
            $prof = $profileMapForPotass->get($nrp);

            $b1 = (float)($row->{'Vision & Bus. Sense (15%)'} ?? 4.0);
            $b2 = (float)($row->{'Cust. Focus (15%)'} ?? 4.0);
            $b3 = (float)($row->{'Interpers. Skill (10%)'} ?? 4.0);
            $b4 = (float)($row->{'Analysis & Judgment (10%)'} ?? 3.0);
            $b5 = (float)($row->{'Plan. & Drvg Act. (10%)'} ?? 3.0);
            $b6 = (float)($row->{'Leading & Motivating (15%)'} ?? 4.0);
            $b7 = (float)($row->{'Teamwork (10%)'} ?? 4.0);
            $b8 = (float)($row->{'Drive, Courg & Integ. (15%)'} ?? 4.0);

            $comp = TalentCalculatorService::calculateBehaviorCompetency([
                'b1_vision_business' => $b1,
                'b2_customer_focus' => $b2,
                'b3_interpersonal_skill' => $b3,
                'b4_analysis_judgment' => $b4,
                'b5_planning_driving' => $b5,
                'b6_leading_motivating' => $b6,
                'b7_teamwork' => $b7,
                'b8_drive_courage_integrity' => $b8,
            ]);

            $scorePct = $row->{'Skor POTASS (%)'} ?? (round($comp['percentage']) . '%');
            $kolomHav = $row->{'Kolom HAV'} ?? $comp['kolom_hav'];
            $kategori = $row->Kategori ?? $comp['category'];

            $divisi = !empty($row->Divisi) ? $row->Divisi : ($prof->Divisi ?? '-');
            $dept = !empty($row->Departemen) ? $row->Departemen : ($prof->Departemen ?? '-');
            $seksi = !empty($row->Seksi) ? $row->Seksi : ($prof->Seksi ?? '-');
            $nama = !empty($row->{'Nama Lengkap'}) ? $row->{'Nama Lengkap'} : ($prof->{'Nama Lengkap'} ?? '-');

            return [
                'no' => $row->{'No.'} ?? ($idx + 1),
                'nik' => $nrp ?: '-',
                'name' => $nama,
                'division' => $divisi ?: '-',
                'department' => $dept ?: '-',
                'section' => $seksi ?: '-',
                'assessment_date' => $row->{'Tanggal / Periode Asesmen'} ?? '-',
                'position_standard' => $row->{'Standar Jabatan'} ?? '-',
                'assessor' => $row->{'Assessor / Penilai'} ?? '-',
                'b1' => number_format($b1, 1),
                'b2' => number_format($b2, 1),
                'b3' => number_format($b3, 1),
                'b4' => number_format($b4, 1),
                'b5' => number_format($b5, 1),
                'b6' => number_format($b6, 1),
                'b7' => number_format($b7, 1),
                'b8' => number_format($b8, 1),
                'score_pct' => str_ends_with((string)$scorePct, '%') ? $scorePct : ($scorePct . '%'),
                'kolom_hav' => $kolomHav . ' (' . $kategori . ')',
                'weighted_score' => number_format((float)($row->{'Skor Tertimbang'} ?? $comp['weighted_score']), 2),
            ];
        });

        // 3b. Data Sheet: Strength (Kekuatan Utama C4)
        $profileMapForStrength = DB::table('Profile')->get()->keyBy('NRP');
        $strengths = DB::table('KekuatanUtama')->orderByRaw('CAST("No." AS INTEGER) ASC')->get()->map(function ($row, $idx) use ($profileMapForStrength) {
            $nrp = (string)($row->NRP ?? '');
            $prof = $profileMapForStrength->get($nrp);

            return [
                'no' => $row->{'No.'} ?? ($idx + 1),
                'nik' => $nrp ?: '-',
                'name' => !empty($row->{'Nama Lengkap'}) ? $row->{'Nama Lengkap'} : ($prof->{'Nama Lengkap'} ?? '-'),
                'division' => !empty($row->Divisi) ? $row->Divisi : ($prof->Divisi ?? '-'),
                'department' => !empty($row->Departemen) ? $row->Departemen : ($prof->Departemen ?? '-'),
                'section' => !empty($row->Seksi) ? $row->Seksi : ($prof->Seksi ?? '-'),
                'strength_name' => $row->{'Nama Kekuatan'} ?? '-',
                'description' => $row->{'Deskripsi Singkat'} ?? '-',
                'validation_source' => $row->{'Sumber Validasi'} ?? '-',
                'doc_url' => $row->{'Dokumentasi URL'} ?? '-',
            ];
        });

        // 4. Data Sheet: Flying Risk (C5)
        $profileMapForRisk = DB::table('Profile')->get()->keyBy('NRP');
        $flyingRisks = DB::table('Flyingrisk')
            ->selectRaw('"Flyingrisk".rowid as _rowid, "Flyingrisk".*')
            ->orderByRaw('CAST("No." AS INTEGER) ASC, rowid ASC')
            ->get()
            ->map(function ($row, $idx) use ($profileMapForRisk) {
            $nrp = (string)($row->NRP ?? '');
            $prof = $profileMapForRisk->get($nrp);

            return [
                'rowid' => $row->_rowid ?? null,
                'no' => !empty(trim((string) ($row->{'No.'} ?? ''))) ? $row->{'No.'} : ($idx + 1),
                'nik' => $nrp ?: '-',
                'name' => !empty($row->{'Nama Lengkap'}) ? $row->{'Nama Lengkap'} : ($prof->{'Nama Lengkap'} ?? '-'),
                'division' => !empty($row->Divisi) ? $row->Divisi : ($prof->Divisi ?? '-'),
                'department' => !empty($row->Departemen) ? $row->Departemen : ($prof->Departemen ?? '-'),
                'section' => !empty($row->Seksi) ? $row->Seksi : ($prof->Seksi ?? '-'),
                'growth_pts' => 0,
                'growth_label' => $row->Careergrowthpotential ?? '-',
                'market_pts' => 0,
                'market_label' => $row->Jobmarketdemand ?? '-',
                'comp_pts' => 0,
                'comp_label' => $row->CompensationCompetitiveness ?? '-',
                'total_score' => $row->SkorTotal ?? '-',
                'risk_level' => $row->Kategori ?? 'Low Risk',
                'reason' => $row->Alasan ?? '-',
            ];
        });

        // 5. Data Sheet: Proyeksi Karir (ICP)
        $proyeksiKarirs = DB::table('ProyeksiKarir')
            ->selectRaw('"ProyeksiKarir".rowid as _rowid, "ProyeksiKarir".*')
            ->orderByRaw('CAST("No." AS INTEGER) ASC, rowid ASC')
            ->get()
            ->map(function ($r, $idx) {
            return [
                'rowid' => $r->_rowid ?? null,
                'no' => !empty(trim((string) ($r->{'No.'} ?? ''))) ? $r->{'No.'} : ($idx + 1),
                'nik' => (string) ($r->NRP ?? ''),
                'name' => $r->{'Nama Lengkap'} ?? '-',
                'division' => $r->Divisi ?? '-',
                'department' => $r->Departemen ?? '-',
                'position' => $r->Jabatan ?? '-',
                'interested_area' => $r->{'Area yang Diminati Karyawan'} ?? '-',
                'recommended_career_path' => $r->{'Jalur Karir yang Direkomendasikan'} ?? '-',
                'next_possible_position' => $r->{'Kemungkinan Jabatan Berikutnya'} ?? '-',
                'next_possible_department' => $r->{'Departemen Berikutnya'} ?? '-',
                'career_projection' => $r->{'Proyeksi Puncak Karir'} ?? '-',
                'notes' => $r->{'Catatan Arah Karir'} ?? '-',
            ];
        });

        // 6. Data Sheet: Rencana Job Class (ICP D2)
        $rencanajobs = DB::table('RencanaJob')
            ->selectRaw('"RencanaJob".rowid as _rowid, "RencanaJob".*')
            ->orderByRaw('CAST("No." AS INTEGER) ASC, rowid ASC')
            ->get()
            ->map(function ($plan, $idx) {
            return [
                'rowid' => $plan->_rowid ?? null,
                'no' => !empty(trim((string) ($plan->{'No.'} ?? ''))) ? $plan->{'No.'} : ($idx + 1),
                'id' => $plan->{'No.'} ?? ($idx + 1),
                'nik' => (string) ($plan->NRP ?? ''),
                'name' => $plan->{'Nama Lengkap'} ?? '-',
                'division' => $plan->Divisi ?? '-',
                'department' => $plan->Departemen ?? '-',
                'order_no' => $plan->{'No.'} ?? ($idx + 1),
                'plan_year' => $plan->{'Tahun Rencana'} ?? '-',
                'projected_age' => $plan->{'Usia (Proyeksi)'} ?? '-',
                'job_class' => $plan->{'Job Class Rencana'} ?? '-',
                'grade' => $plan->{'Grade Rencana'} ?? '-',
                'change_type' => $plan->{'Jenis Perubahan'} ?? '-',
                'target_position' => $plan->{'Target Jabatan'} ?? '-',
                'target_department' => $plan->{'Target Departemen'} ?? '-',
                'notes' => $plan->Keterangan ?? '-',
            ];
        });

        // 7. Data Sheet: Individual Development Plan (IDP Action Plans)
        $idpPlans = collect();
        $idpIdx = 1;
        foreach (['Manajerial' => 'RencanaPengembanganManajerial', 'Technical' => 'RencanaPengembanganTechnical'] as $idpType => $idpTable) {
            $idpRows = DB::table($idpTable)->get();
            foreach ($idpRows as $plan) {
                $rawProg = str_replace('%', '', trim((string) ($plan->Progres ?? '0')));
                $idpPlans->push([
                    'no' => $idpIdx++,
                    'id' => $plan->{'No.'} ?? $idpIdx,
                    'nik' => $plan->NRP ?? '-',
                    'name' => $plan->{'Nama Lengkap'} ?? '-',
                    'department' => $plan->Departemen ?? '-',
                    'order_no' => $plan->{'No.'} ?? $idpIdx,
                    'competency' => $plan->{'Kompetensi yang Dikembangkan'} ?? '-',
                    'competency_type' => $idpType,
                    'specific_goal' => $plan->{'Tujuan Spesifik (Target)'} ?? '-',
                    'development_methods' => $plan->{'Metode Pengembangan'} ?? '-',
                    'activity_program' => $plan->{'Aktivitas / Program'} ?? '-',
                    'pic_supporter' => $plan->{'PIC / Pendukung'} ?? '-',
                    'start_date' => $plan->Mulai ?? '-',
                    'end_date' => $plan->Selesai ?? '-',
                    'success_indicator' => $plan->{'Indikator Keberhasilan'} ?? '-',
                    'status' => $plan->Status ?? 'On Progress',
                    'progress_percent' => is_numeric($rawProg) ? (int) round((float) $rawProg) : 0,
                ]);
            }
        }

        // 8. Data Sheet: Riwayat Karier
        $careerHistories = DB::table('RiwayatKarir')->orderByRaw('CAST("No." AS INTEGER) ASC')->get()->map(function ($ch, $idx) {
            return [
                'no' => $ch->{'No.'} ?? ($idx + 1),
                'id' => $ch->NRP ?? ($idx + 1),
                'nik' => $ch->NRP ?? '-',
                'name' => $ch->{'Nama Lengkap'} ?? '-',
                'division' => $ch->Divisi ?: '-',
                'department' => $ch->Departemen ?: '-',
                'section' => $ch->Seksi ?: '-',
                'effective_date' => $ch->{'Tanggal Efektif'} ?: '-',
                'department_section' => trim(($ch->Departemen ?? '') . ' / ' . ($ch->Seksi ?? ''), ' /') ?: '-',
                'position' => $ch->Jabatan ?: '-',
                'job_class_grade' => trim(($ch->{'Job Class'} ?? '') . ' / ' . ($ch->Grade ?? ''), ' /') ?: '-',
                'current_grade' => $ch->Grade ?: '-',
                'change_type' => $ch->{'Jenis Perubahan'} ?: 'Reguler',
                'notes' => $ch->Keterangan ?: '-',
            ];
        });

        // 9. Data Sheet: Status Suksesi
        $successionPositions = DB::table('PosisiSuksesi')->orderByRaw('CAST("No." AS INTEGER) ASC')->get()->map(function ($sp, $idx) {
            return [
                'no' => $sp->{'No.'} ?? ($idx + 1),
                'id' => $sp->{'No.'} ?? ($idx + 1),
                'nik' => (string) ($sp->NRP ?? ''),
                'name' => $sp->{'Nama Lengkap'} ?? '-',
                'division' => $sp->Divisi ?? '-',
                'department' => $sp->Departemen ?? '-',
                'section' => $sp->Seksi ?? '-',
                'target_position' => $sp->{'Jabatan yang Disiapkan untuk Suksesi'} ?? '-',
                'target_department' => $sp->Departemen ?? '-',
                'position_level' => $sp->{'Level Jabatan'} ?? '-',
                'readiness' => '-',
                'needed_at' => $sp->{'Dibutuhkan Pada'} ?? '-',
                'ranking' => 1,
                'reason' => $sp->{'Alasan Disiapkan untuk Suksesi'} ?? '-',
                'status_aktif' => $sp->{'Status Aktif'} ?? 'Aktif',
            ];
        });

        // 9b. Data Sheet: Calon Pengganti (E2)
        $successionCandidates = DB::table('CalonPengganti')->orderByRaw('CAST("No." AS INTEGER) ASC')->get()->map(function ($sc, $idx) {
            return [
                'no' => $sc->{'No.'} ?? ($idx + 1),
                'id' => $sc->{'No.'} ?? ($idx + 1),
                'nik' => (string) ($sc->{'NRP KARYAWAN YANG MAU DIGANTI'} ?? ''),
                'name' => $sc->NAMA ?? ($sc->{'Nama Karyawan Diganti'} ?? '-'),
                'department' => $sc->Departemen ?? '-',
                'candidate_nik' => (string) ($sc->NRP ?? ''),
                'nrp' => (string) ($sc->NRP ?? '-'),
                'candidate_name' => $sc->{'Nama Kandidat'} ?? '-',
                'division' => $sc->Divisi ?? '-',
                'current_division' => $sc->Divisi ?? '-',
                'current_department' => $sc->Departemen ?? '-',
                'section' => $sc->Seksi ?? '-',
                'current_section' => $sc->Seksi ?? '-',
                'current_position' => $sc->{'Jabatan Saat Ini'} ?? '-',
                'readiness' => $sc->Kesiapan ?? '-',
                'needed_at' => $sc->{'Kapan Dibutuhkan'} ?? '-',
                'ranking' => $sc->{'Peringkat Suksesor'} ?? ($idx + 1),
                'notes' => $sc->Catatan ?? '-',
            ];
        });

        // 10. Data Sheet: Development Gap
        $competencyGaps = collect();
        $cgIdx = 1;
        foreach (['Manajerial' => 'DetailGapManajerial', 'Technical' => 'DetailGapTechnical'] as $gapType => $gapTable) {
            $gapRows = DB::table($gapTable)->get();
            foreach ($gapRows as $cg) {
                $competencyGaps->push([
                    'no' => $cgIdx++,
                    'id' => $cg->{'No.'} ?? $cgIdx,
                    'nik' => $cg->NRP ?? '-',
                    'name' => $cg->{'Nama Lengkap'} ?? '-',
                    'division' => $cg->Divisi ?? '-',
                    'department' => $cg->Departemen ?? '-',
                    'competency_type' => $gapType,
                    'competency' => $cg->Kompetensi ?? ($cg->LevelSebelumnya ?? '-'),
                    'previous_level' => $cg->LevelSebelumnya ?? '-',
                    'previous_desc' => $cg->{'Deskripsi Singkat(1)'} ?? '-',
                    'current_level' => $cg->LevelSaatIni ?? 0,
                    'current_desc' => $cg->{'Deskripsi Singkat(2)'} ?? '-',
                    'standard_level' => $cg->TargetLevel ?? 0,
                    'standard_desc' => $cg->{'Deskripsi Singkat(3)'} ?? '-',
                    'gap' => $cg->Gap ?? 0,
                    'gap_severity' => $cg->{'Tingkat Gap'} ?? 'Sedang',
                    'expected_improvement' => $cg->Harapan ?? '-',
                ]);
            }
        }

        // 11. Data Sheet: Review Pengembangan
        $developmentReviews = collect();
        $drIdx = 1;
        foreach ($allEmployees as $emp) {
            foreach ($emp->developmentReviews as $dr) {
                $developmentReviews->push([
                    'no' => $drIdx++,
                    'id' => $dr->id,
                    'nik' => $emp->nik,
                    'name' => $emp->name,
                    'division' => $emp->division ?: '-',
                    'department' => $emp->department,
                    'period' => $dr->period ?: '-',
                    'competency' => $dr->competency ?: '-',
                    'previous_level' => $dr->previous_level ?? 0,
                    'current_level' => $dr->current_level ?? 0,
                    'target_level' => $dr->target_level ?? 0,
                    'growth' => $dr->growth ?? 0,
                    'status' => $dr->status ?: 'Meningkat',
                    'reviewer_notes' => $dr->reviewer_notes ?: '-',
                ]);
            }
        }

        // 12. Data Sheet: Riwayat Pelatihan
        $trainingHistories = DB::table('RiwayatPelatihan')->get()->map(function ($th, $idx) {
            return [
                'no' => $idx + 1,
                'id' => $th->{'No.'} ?? ($idx + 1),
                'nik' => $th->NRP ?? '-',
                'name' => $th->{'Nama Lengkap'} ?? '-',
                'division' => $th->Divisi ?? '-',
                'department' => $th->Departemen ?? '-',
                'training_date' => $th->TanggalMulai ?? '-',
                'start_date' => $th->TanggalMulai ?? '-',
                'end_date' => $th->TanggalSelesai ?? '-',
                'training_name' => $th->{'Nama Pelatihan'} ?? '-',
                'category' => $th->Kategori ?? 'Functional',
                'training_type' => $th->{'Jenis Pelatihan'} ?? 'Classroom',
                'organizer' => $th->Penyelenggara ?? '-',
                'duration_hours' => $th->{'Durasi(Jam)'} ?? 8,
                'notes' => $th->Catatan ?? '-',
                'documentation_url' => $th->{'Bukti Dokumentasi URL'} ?? '-',
            ];
        });

        // 13. Data Sheet: Sertifikasi
        $certifications = DB::table('Sertifikasi')
            ->selectRaw('"Sertifikasi".rowid as _rowid, "Sertifikasi".*')
            ->orderByRaw('CAST("No." AS INTEGER) ASC, rowid ASC')
            ->get()
            ->map(function ($cert, $idx) {
            return [
                'rowid' => $cert->_rowid ?? null,
                'no' => $idx + 1,
                'id' => !empty(trim((string) ($cert->{'No.'} ?? ''))) ? $cert->{'No.'} : ($cert->_rowid ?? ($idx + 1)),
                'nik' => $cert->NRP ?? '-',
                'name' => $cert->{'Nama Lengkap'} ?? '-',
                'division' => $cert->Divisi ?? '-',
                'department' => $cert->Departemen ?? '-',
                'cert_name' => $cert->{'Nama Sertifikasi'} ?? '-',
                'issuer' => $cert->{'Lembaga Penyelenggara'} ?? '-',
                'obtained_date' => $cert->Diperoleh ?? '-',
                'valid_until' => $cert->{'Tanggal Berakhir'} ?? '-',
                'certificate_url' => $cert->{'Bukti Sertifikat URL'} ?? '-',
            ];
        });

        $counts = [
            'profile' => $profiles->count(),
            'riwayatkarier' => $careerHistories->count(),
            'performance' => $performances->count(),
            'potass' => $potasses->count(),
            'flyingrisk' => $flyingRisks->count(),
            'proyeksikarir' => $proyeksiKarirs->count(),
            'rencanajob' => $rencanajobs->count(),
            'statussuksesi' => $successionPositions->count(),
            'developmentgap' => $competencyGaps->count(),
            'idp' => $idpPlans->count(),
            'reviewpengembangan' => $developmentReviews->count(),
            'riwayatpelatihan' => $trainingHistories->count(),
            'sertifikasi' => $certifications->count(),
        ];

        $departments = $allEmployees->pluck('department')->filter()->unique()->sort()->values();
        $positions = TalentCalculatorService::getPositionStandards();
        $jobClasses = TalentCalculatorService::getJobClassList();

        $activeSheet = $request->query('sheet', 'profile');
        if (!in_array($activeSheet, ['profile', 'riwayatkarier', 'performance', 'potass', 'strength', 'flyingrisk', 'proyeksikarir', 'rencanajob', 'statussuksesi', 'developmentgap', 'idp', 'reviewpengembangan', 'riwayatpelatihan', 'sertifikasi'])) {
            $activeSheet = 'profile';
        }

        return view('karyawan.impor-data-talenta', compact(
            'allEmployees',
            'departments',
            'positions',
            'jobClasses',
            'profiles',
            'careerHistories',
            'performances',
            'potasses',
            'strengths',
            'flyingRisks',
            'proyeksiKarirs',
            'rencanajobs',
            'successionPositions',
            'successionCandidates',
            'competencyGaps',
            'idpPlans',
            'developmentReviews',
            'trainingHistories',
            'certifications',
            'counts',
            'activeSheet'
        ));
    }

    /**
     * Sheet 1: Tambah Profil Manual
     */
    public function storeProfile(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'nik' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'division' => 'nullable|string|max:255',
            'position' => 'required|string|max:255',
            'department' => 'required|string|max:255',
            'section' => 'nullable|string|max:255',
            'current_job_class' => 'required|string|max:20',
            'current_grade' => 'required|string|max:20',
            'age' => 'required|integer|min:18|max:100',
            'tenure_years' => 'required|integer|min:0',
            'education' => 'nullable|string|max:255',
            'grade_since' => 'nullable|string|max:50',
            'position_since' => 'nullable|string|max:50',
        ]);

        $nrp = trim($validated['nik']);
        $divisi = trim((string)($validated['division'] ?? '-')) ?: '-';
        $seksi = trim((string)($validated['section'] ?? '-')) ?: '-';
        $edu = trim((string)($validated['education'] ?? '-')) ?: '-';
        $gradeSince = trim((string)($validated['grade_since'] ?? '-')) ?: '-';
        $posSince = trim((string)($validated['position_since'] ?? '-')) ?: '-';

        $pdo = DB::connection()->getPdo();
        $exists = DB::table('Profile')->where('NRP', $nrp)->exists();

        if ($exists) {
            $stmt = $pdo->prepare('UPDATE "Profile" SET "Nama Lengkap" = ?, "Divisi" = ?, "Departemen" = ?, "Seksi" = ?, "Jabatan" = ?, "Pendidikan" = ?, "Job Class" = ?, "Grade" = ?, "Usia" = ?, "Masa Kerja" = ?, "Grade Sejak" = ?, "Jabatan Sejak" = ? WHERE "NRP" = ?');
            $stmt->execute([
                $validated['name'],
                $divisi,
                $validated['department'],
                $seksi,
                $validated['position'],
                $edu,
                $validated['current_job_class'],
                $validated['current_grade'],
                (string)$validated['age'],
                (string)$validated['tenure_years'],
                $gradeSince,
                $posSince,
                $nrp,
            ]);
            $msg = "Data profil karyawan {$validated['name']} ({$nrp}) berhasil diperbarui.";
        } else {
            $nextNo = DB::table('Profile')->count() + 1;
            $stmt = $pdo->prepare('INSERT INTO "Profile" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Pendidikan", "Job Class", "Grade", "Usia", "Masa Kerja", "Grade Sejak", "Jabatan Sejak", "Foto URL") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                (string)$nextNo,
                $nrp,
                $validated['name'],
                $divisi,
                $validated['department'],
                $seksi,
                $validated['position'],
                $edu,
                $validated['current_job_class'],
                $validated['current_grade'],
                (string)$validated['age'],
                (string)$validated['tenure_years'],
                $gradeSince,
                $posSince,
                '/images/avatar-budi.png',
            ]);
            $msg = "Data profil karyawan {$validated['name']} ({$nrp}) berhasil ditambahkan.";
        }

        return redirect()->route('impor-data-talenta', ['sheet' => 'profile'])
            ->with('success', $msg);
    }

    /**
     * Sheet 1: Update Profil
     */
    public function updateProfile(Request $request, string $nik)
    {
        $this->ensureSuperAdmin();

        $employee = Employee::where('nik', $nik)->firstOrFail();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'position' => 'required|string|max:255',
            'department' => 'required|string|max:255',
            'section' => 'nullable|string|max:255',
            'current_job_class' => 'required|string|max:20',
            'current_grade' => 'required|string|max:20',
            'age' => 'required|integer|min:18|max:100',
            'tenure_years' => 'required|integer|min:0',
            'education' => 'nullable|string|max:255',
            'grade_since' => 'nullable|string|max:50',
            'position_since' => 'nullable|string|max:50',
        ]);

        $validated['education'] = $request->input('education') ?: ($employee->education ?: 'S1');
        $validated['section'] = $request->input('section');
        $validated['grade_since'] = $request->input('grade_since') ?: $employee->grade_since;
        $validated['position_since'] = $request->input('position_since') ?: $employee->position_since;

        $employee->update($validated);

        return redirect()->route('impor-data-talenta', ['sheet' => 'profile'])
            ->with('success', "Data profil {$employee->name} ({$employee->nik}) berhasil diperbarui.");
    }

    /**
     * Sheet 1: Hapus Profil (Hapus Karyawan)
     */
    public function destroyProfile(string $nik)
    {
        $this->ensureSuperAdmin();

        $prof = DB::table('Profile')->where('NRP', $nik)->first();
        $name = $prof->{'Nama Lengkap'} ?? $nik;

        $pdo = DB::connection()->getPdo();
        $stmtP = $pdo->prepare('DELETE FROM "Profile" WHERE "NRP" = ?');
        $stmtP->execute([$nik]);
        $stmtK = $pdo->prepare('DELETE FROM "karyawan" WHERE "NRP" = ?');
        $stmtK->execute([$nik]);

        return redirect()->route('impor-data-talenta', ['sheet' => 'profile'])
            ->with('success', "Data karyawan {$name} ({$nik}) berhasil dihapus dari sistem.");
    }

    /**
     * Sheet 2: Tambah / Ubah Performance (C1)
     */
    public function storeOrUpdatePerformance(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'edit_rowid' => 'nullable|integer',
            'edit_no' => 'nullable|string|max:50',
            'orig_date' => 'nullable|string|max:100',
            'nik' => 'required|string|exists:karyawan,NRP',
        ]);

        $nrp = $validated['nik'];
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nrp)->first();
        if (!$karyawan) {
            abort(404);
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $colsInfo = \Illuminate\Support\Facades\DB::select('PRAGMA table_info("Performance")');
        $validYearCols = collect($colsInfo)
            ->pluck('name')
            ->filter(fn($c) => preg_match('/^\d{4}$/', (string) $c))
            ->values()
            ->all();

        $yearUpdates = [];
        foreach ($request->all() as $key => $val) {
            if (preg_match('/^(?:p|perf_)(\d{4})$/', (string) $key, $m)) {
                $yr = $m[1];
                if (in_array($yr, $validYearCols, true)) {
                    $cleanVal = strtoupper(trim((string) $val));
                    $yearUpdates[$yr] = $cleanVal !== '' ? $cleanVal : '-';
                }
            }
        }

        $editRowId = !empty($validated['edit_rowid']) ? (int) $validated['edit_rowid'] : null;
        $editNo = trim((string) ($validated['edit_no'] ?? ''));
        if ($editRowId !== null) {
            $setClauses = ['"NRP" = ?', '"Nama Lengkap" = ?', '"Divisi" = ?', '"Departemen" = ?', '"Jabatan" = ?'];
            $params = [
                $nrp,
                $karyawan->{'Nama Lengkap'} ?? '-',
                $karyawan->Divisi ?? '-',
                $karyawan->Departemen ?? '-',
                $karyawan->Jabatan ?? '-',
            ];
            foreach ($yearUpdates as $yr => $val) {
                $setClauses[] = '"' . $yr . '" = ?';
                $params[] = $val;
            }
            $params[] = $editRowId;
            $sql = 'UPDATE "Performance" SET ' . implode(', ', $setClauses) . ' WHERE rowid = ?';
            $pdo->prepare($sql)->execute($params);
        } elseif ($editNo !== '') {
            $setClauses = ['"NRP" = ?', '"Nama Lengkap" = ?', '"Divisi" = ?', '"Departemen" = ?', '"Jabatan" = ?'];
            $params = [
                $nrp,
                $karyawan->{'Nama Lengkap'} ?? '-',
                $karyawan->Divisi ?? '-',
                $karyawan->Departemen ?? '-',
                $karyawan->Jabatan ?? '-',
            ];
            foreach ($yearUpdates as $yr => $val) {
                $setClauses[] = '"' . $yr . '" = ?';
                $params[] = $val;
            }
            $params[] = $editNo;
            $sql = 'UPDATE "Performance" SET ' . implode(', ', $setClauses) . ' WHERE "No." = ?';
            $pdo->prepare($sql)->execute($params);
        } else {
            $existsStmt = $pdo->prepare('SELECT COUNT(*) FROM "Performance" WHERE "NRP" = ?');
            $existsStmt->execute([$nrp]);
            $exists = ((int) $existsStmt->fetchColumn()) > 0;

            if ($exists) {
                if (!empty($yearUpdates)) {
                    $setClauses = [];
                    $params = [];
                    foreach ($yearUpdates as $yr => $val) {
                        $setClauses[] = '"' . $yr . '" = ?';
                        $params[] = $val;
                    }
                    $params[] = $nrp;
                    $sql = 'UPDATE "Performance" SET ' . implode(', ', $setClauses) . ' WHERE "NRP" = ?';
                    $pdo->prepare($sql)->execute($params);
                }
            } else {
                $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "Performance"')->m ?? 0);
                $cols = ['"No."', '"NRP"', '"Nama Lengkap"', '"Divisi"', '"Departemen"', '"Jabatan"'];
                $vals = [
                    (string) ($maxNo + 1),
                    $nrp,
                    $karyawan->{'Nama Lengkap'} ?? '-',
                    $karyawan->Divisi ?? '-',
                    $karyawan->Departemen ?? '-',
                    $karyawan->Jabatan ?? '-',
                ];
                foreach ($yearUpdates as $yr => $val) {
                    $cols[] = '"' . $yr . '"';
                    $vals[] = $val;
                }
                $placeholders = implode(', ', array_fill(0, count($cols), '?'));
                $sql = 'INSERT INTO "Performance" (' . implode(', ', $cols) . ') VALUES (' . $placeholders . ')';
                $pdo->prepare($sql)->execute($vals);
            }
        }

        $empName = $karyawan->{'Nama Lengkap'} ?? $nrp;
        return redirect()->route('impor-data-talenta', ['sheet' => 'performance'])
            ->with('success', "Penilaian kinerja untuk {$empName} ({$nrp}) berhasil disimpan.");
    }

    /**
     * Sheet 2: Reset Performance
     */
    public function destroyPerformance(string $nik)
    {
        $this->ensureSuperAdmin();

        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404);
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('DELETE FROM "Performance" WHERE "NRP" = ?');
        $stmt->execute([$nik]);

        $empName = $karyawan->{'Nama Lengkap'} ?? $nik;
        return redirect()->route('impor-data-talenta', ['sheet' => 'performance'])
            ->with('success', "Data performa untuk {$empName} ({$nik}) berhasil direset.");
    }

    /**
     * Sheet 3: Tambah / Ubah Potass (C6)
     */
    public function storeOrUpdatePotass(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'edit_no' => 'nullable|string|max:50',
            'orig_date' => 'nullable|string|max:100',
            'nik' => 'required|string|exists:karyawan,NRP',
            'assessment_date' => 'nullable|string|max:50',
            'position_standard' => 'nullable|string|max:100',
            'assessor' => 'nullable|string|max:100',
            'b1_vision_business' => 'nullable|numeric|min:1|max:5',
            'b2_customer_focus' => 'nullable|numeric|min:1|max:5',
            'b3_interpersonal_skill' => 'nullable|numeric|min:1|max:5',
            'b4_analysis_judgment' => 'nullable|numeric|min:1|max:5',
            'b5_planning_driving' => 'nullable|numeric|min:1|max:5',
            'b6_leading_motivating' => 'nullable|numeric|min:1|max:5',
            'b7_teamwork' => 'nullable|numeric|min:1|max:5',
            'b8_drive_courage_integrity' => 'nullable|numeric|min:1|max:5',
            'b1' => 'nullable|numeric|min:1|max:5',
            'b2' => 'nullable|numeric|min:1|max:5',
            'b3' => 'nullable|numeric|min:1|max:5',
            'b4' => 'nullable|numeric|min:1|max:5',
            'b5' => 'nullable|numeric|min:1|max:5',
            'b6' => 'nullable|numeric|min:1|max:5',
            'b7' => 'nullable|numeric|min:1|max:5',
            'b8' => 'nullable|numeric|min:1|max:5',
        ]);

        $nrp = $validated['nik'];
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nrp)->first();
        if (!$karyawan) {
            abort(404);
        }

        $bScores = [
            'b1_vision_business' => (float)($request->input('b1_vision_business') ?? $request->input('b1') ?? 4.0),
            'b2_customer_focus' => (float)($request->input('b2_customer_focus') ?? $request->input('b2') ?? 4.0),
            'b3_interpersonal_skill' => (float)($request->input('b3_interpersonal_skill') ?? $request->input('b3') ?? 4.0),
            'b4_analysis_judgment' => (float)($request->input('b4_analysis_judgment') ?? $request->input('b4') ?? 3.0),
            'b5_planning_driving' => (float)($request->input('b5_planning_driving') ?? $request->input('b5') ?? 3.0),
            'b6_leading_motivating' => (float)($request->input('b6_leading_motivating') ?? $request->input('b6') ?? 4.0),
            'b7_teamwork' => (float)($request->input('b7_teamwork') ?? $request->input('b7') ?? 4.0),
            'b8_drive_courage_integrity' => (float)($request->input('b8_drive_courage_integrity') ?? $request->input('b8') ?? 4.0),
        ];

        $comp = TalentCalculatorService::calculateBehaviorCompetency($bScores);
        $rawDate = trim((string)($validated['assessment_date'] ?? ''));
        $formattedDate = $rawDate !== '' && strtotime($rawDate) ? date('d F Y', strtotime($rawDate)) : ($rawDate !== '' ? $rawDate : date('d F Y'));
        $posStandard = trim((string)($validated['position_standard'] ?? ($karyawan->Jabatan ?? 'STAFF')));
        $assessor = trim((string)($validated['assessor'] ?? 'HR Development'));

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $editNo = trim((string)($validated['edit_no'] ?? ''));
        $origDate = trim((string)($validated['orig_date'] ?? ''));

        if ($editNo !== '') {
            $stmt = $pdo->prepare('UPDATE "Potass" SET "NRP" = ?, "Nama Lengkap" = ?, "Tanggal / Periode Asesmen" = ?, "Standar Jabatan" = ?, "Assessor / Penilai" = ?, "Vision & Bus. Sense (15%)" = ?, "Cust. Focus (15%)" = ?, "Interpers. Skill (10%)" = ?, "Analysis & Judgment (10%)" = ?, "Plan. & Drvg Act. (10%)" = ?, "Leading & Motivating (15%)" = ?, "Teamwork (10%)" = ?, "Drive, Courg & Integ. (15%)" = ?, "Skor POTASS (%)" = ?, "Kategori" = ? WHERE "No." = ?');
            $stmt->execute([
                $nrp,
                $karyawan->{'Nama Lengkap'} ?? '-',
                $formattedDate,
                $posStandard,
                $assessor,
                $bScores['b1_vision_business'],
                $bScores['b2_customer_focus'],
                $bScores['b3_interpersonal_skill'],
                $bScores['b4_analysis_judgment'],
                $bScores['b5_planning_driving'],
                $bScores['b6_leading_motivating'],
                $bScores['b7_teamwork'],
                $bScores['b8_drive_courage_integrity'],
                round($comp['percentage']) . '%',
                $comp['category'],
                $editNo,
            ]);
        } elseif ($origDate !== '') {
            $stmt = $pdo->prepare('UPDATE "Potass" SET "Tanggal / Periode Asesmen" = ?, "Standar Jabatan" = ?, "Vision & Bus. Sense (15%)" = ?, "Cust. Focus (15%)" = ?, "Interpers. Skill (10%)" = ?, "Analysis & Judgment (10%)" = ?, "Plan. & Drvg Act. (10%)" = ?, "Leading & Motivating (15%)" = ?, "Teamwork (10%)" = ?, "Drive, Courg & Integ. (15%)" = ?, "Skor POTASS (%)" = ?, "Kategori" = ?, "Assessor / Penilai" = ? WHERE "NRP" = ? AND "Tanggal / Periode Asesmen" = ?');
            $stmt->execute([
                $formattedDate,
                $posStandard,
                $bScores['b1_vision_business'],
                $bScores['b2_customer_focus'],
                $bScores['b3_interpersonal_skill'],
                $bScores['b4_analysis_judgment'],
                $bScores['b5_planning_driving'],
                $bScores['b6_leading_motivating'],
                $bScores['b7_teamwork'],
                $bScores['b8_drive_courage_integrity'],
                round($comp['percentage']) . '%',
                $comp['category'],
                $assessor,
                $nrp,
                $origDate,
            ]);
        } else {
            $maxNoStmt = $pdo->query('SELECT MAX(CAST("No." AS INTEGER)) FROM "Potass"');
            $nextNo = ((int) $maxNoStmt->fetchColumn()) + 1;

            $stmt = $pdo->prepare('INSERT INTO "Potass" ("No.", "NRP", "Nama Lengkap", "Tanggal / Periode Asesmen", "Standar Jabatan", "Vision & Bus. Sense (15%)", "Cust. Focus (15%)", "Interpers. Skill (10%)", "Analysis & Judgment (10%)", "Plan. & Drvg Act. (10%)", "Leading & Motivating (15%)", "Teamwork (10%)", "Drive, Courg & Integ. (15%)", "Skor Tertimbang", "Skor POTASS (%)", "Kolom HAV", "Kategori", "Assessor / Penilai", "Catatan") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                (string) $nextNo,
                $nrp,
                $karyawan->{'Nama Lengkap'} ?? '-',
                $formattedDate,
                $posStandard,
                $bScores['b1_vision_business'],
                $bScores['b2_customer_focus'],
                $bScores['b3_interpersonal_skill'],
                $bScores['b4_analysis_judgment'],
                $bScores['b5_planning_driving'],
                $bScores['b6_leading_motivating'],
                $bScores['b7_teamwork'],
                $bScores['b8_drive_courage_integrity'],
                $comp['weighted_score'],
                round($comp['percentage']) . '%',
                $comp['kolom_hav'],
                $comp['category'],
                $assessor,
                '-',
            ]);
        }

        TalentCalculatorService::syncPotassToGapAndReview($nrp);

        $empName = $karyawan->{'Nama Lengkap'} ?? $nrp;
        return redirect()->route('impor-data-talenta', ['sheet' => 'potass'])
            ->with('success', "Data Potass untuk {$empName} ({$nrp}) berhasil disimpan.");
    }



    /**
     * Sheet 3: Reset Potass
     */
    public function destroyPotass(string $nik, ?int $id = null)
    {
        $this->ensureSuperAdmin();

        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404);
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM "Potass" WHERE "NRP" = ? AND "No." = ?');
            $stmt->execute([$nik, (string) $id]);
            $msg = "Data POTASS berhasil dihapus.";
        } else {
            $stmt = $pdo->prepare('DELETE FROM "Potass" WHERE "NRP" = ?');
            $stmt->execute([$nik]);
            $empName = $karyawan->{'Nama Lengkap'} ?? $nik;
            $msg = "Data POTASS untuk {$empName} ({$nik}) berhasil direset.";
        }

        return redirect()->route('impor-data-talenta', ['sheet' => 'potass'])
            ->with('success', $msg);
    }

    /**
     * Sheet 4: Tambah / Ubah Flying Risk (C5)
     */
    public function storeOrUpdateFlyingRisk(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'edit_rowid' => 'nullable|integer',
            'nik' => 'required|string|exists:Profile,NRP',
            'growth_pts' => 'nullable|integer|min:0|max:2',
            'market_pts' => 'nullable|integer|min:0|max:2',
            'comp_pts' => 'nullable|integer|min:0|max:2',
            'career_growth_pts' => 'nullable|integer|min:0|max:2',
            'job_market_pts' => 'nullable|integer|min:0|max:2',
            'compensation_pts' => 'nullable|integer|min:0|max:2',
        ]);

        $nrp = trim($validated['nik']);
        $karyawan = DB::table('Profile')->where('NRP', $nrp)->first();
        if (!$karyawan) {
            return redirect()->back()->with('error', "Karyawan dengan NRP {$nrp} tidak ditemukan.");
        }

        $g = (int)($request->input('growth_pts') ?? $request->input('career_growth_pts') ?? 0);
        $m = (int)($request->input('market_pts') ?? $request->input('job_market_pts') ?? 1);
        $c = (int)($request->input('comp_pts') ?? $request->input('compensation_pts') ?? 1);
        $total = $g + $m + $c;

        $gLabel = match($g) {
            2 => 'No clear advancement path',
            1 => 'Some opportunities, but limited',
            default => 'Clear advancement opportunities',
        };
        $mLabel = match($m) {
            2 => 'High demand for similar roles in industry',
            1 => 'Moderate demand',
            default => 'Low demand',
        };
        $cLabel = match($c) {
            2 => 'Below industry standard',
            1 => 'At industry standard',
            default => 'Above industry standard',
        };

        $risk = $total <= 2 ? 'Low Risk' : ($total <= 4 ? 'Moderate Risk' : 'High Risk');
        $interp = match($risk) {
            'Low Risk' => 'Employee is highly likely to stay. Minimal intervention needed.',
            'Moderate Risk' => 'Employee may have some concerns but is not actively looking to leave.',
            default => 'Employee shows multiple risk factors and could leave within 6-12 months.',
        };

        $pdo = DB::connection()->getPdo();
        $editRowId = !empty($validated['edit_rowid']) ? (int) $validated['edit_rowid'] : null;
        if ($editRowId !== null) {
            $stmt = $pdo->prepare('UPDATE "Flyingrisk" SET "NRP" = ?, "Nama Lengkap" = ?, "Divisi" = ?, "Departemen" = ?, "Seksi" = ?, "Jabatan" = ?, "Careergrowthpotential" = ?, "Jobmarketdemand" = ?, "CompensationCompetitiveness" = ?, "SkorTotal" = ?, "Kategori" = ?, "Alasan" = ? WHERE rowid = ?');
            $stmt->execute([
                $nrp,
                $karyawan->{'Nama Lengkap'} ?? '-',
                $karyawan->Divisi ?? '-',
                $karyawan->Departemen ?? '-',
                $karyawan->Seksi ?? '-',
                $karyawan->Jabatan ?? '-',
                $gLabel,
                $mLabel,
                $cLabel,
                (string) $total,
                $risk,
                $interp,
                $editRowId,
            ]);
        } else {
            $exists = DB::table('Flyingrisk')->where('NRP', $nrp)->exists();
            if ($exists) {
                $stmt = $pdo->prepare('UPDATE "Flyingrisk" SET "Nama Lengkap" = ?, "Divisi" = ?, "Departemen" = ?, "Seksi" = ?, "Jabatan" = ?, "Careergrowthpotential" = ?, "Jobmarketdemand" = ?, "CompensationCompetitiveness" = ?, "SkorTotal" = ?, "Kategori" = ?, "Alasan" = ? WHERE "NRP" = ?');
                $stmt->execute([
                    $karyawan->{'Nama Lengkap'} ?? '-',
                    $karyawan->Divisi ?? '-',
                    $karyawan->Departemen ?? '-',
                    $karyawan->Seksi ?? '-',
                    $karyawan->Jabatan ?? '-',
                    $gLabel,
                    $mLabel,
                    $cLabel,
                    (string) $total,
                    $risk,
                    $interp,
                    $nrp,
                ]);
            } else {
                $maxNo = (int) (DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "Flyingrisk"')->m ?? 0);
                $stmt = $pdo->prepare('INSERT INTO "Flyingrisk" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Careergrowthpotential", "Jobmarketdemand", "CompensationCompetitiveness", "SkorTotal", "Kategori", "Alasan") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    (string) ($maxNo + 1),
                    $nrp,
                    $karyawan->{'Nama Lengkap'} ?? '-',
                    $karyawan->Divisi ?? '-',
                    $karyawan->Departemen ?? '-',
                    $karyawan->Seksi ?? '-',
                    $karyawan->Jabatan ?? '-',
                    $gLabel,
                    $mLabel,
                    $cLabel,
                    (string) $total,
                    $risk,
                    $interp,
                ]);
            }
        }

        $empName = $karyawan->{'Nama Lengkap'} ?? $nrp;
        return redirect()->route('impor-data-talenta', ['sheet' => 'flyingrisk'])
            ->with('success', "Flying risk untuk {$empName} ({$nrp}) berhasil disimpan: {$risk} (Skor: {$total}/6).");
    }

    /**
     * Sheet 4: Reset Flying Risk
     */
    public function destroyFlyingRisk(string $nik, ?string $recordNo = null)
    {
        $this->ensureSuperAdmin();

        $profile = DB::table('Profile')->where('NRP', $nik)->first();
        $empName = $profile->{'Nama Lengkap'} ?? $nik;

        $pdo = DB::connection()->getPdo();
        if ($recordNo !== null && $recordNo !== '' && ctype_digit($recordNo)) {
            $stmt = $pdo->prepare('DELETE FROM "Flyingrisk" WHERE rowid = ?');
            $stmt->execute([(int) $recordNo]);
        } else {
            $stmt = $pdo->prepare('DELETE FROM "Flyingrisk" WHERE "NRP" = ?');
            $stmt->execute([$nik]);
        }

        return redirect()->route('impor-data-talenta', ['sheet' => 'flyingrisk'])
            ->with('success', "Data Flying Risk untuk {$empName} ({$nik}) berhasil dihapus.");
    }

    /**
     * Sheet 5: Tambah / Ubah Proyeksi Karir (ICP)
     */
    public function storeOrUpdateProyeksiKarir(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'edit_rowid' => 'nullable|integer',
            'nik' => 'required|string|exists:Profile,NRP',
            'interested_area' => 'nullable|string|max:500',
            'recommended_career_path' => 'nullable|string|max:500',
            'next_possible_position' => 'nullable|string|max:255',
            'next_possible_department' => 'nullable|string|max:255',
            'career_projection' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $nrp = trim($validated['nik']);
        $karyawan = DB::table('Profile')->where('NRP', $nrp)->first();
        if (!$karyawan) {
            return redirect()->back()->with('error', "Karyawan dengan NRP {$nrp} tidak ditemukan.");
        }

        $pdo = DB::connection()->getPdo();
        $editRowId = !empty($validated['edit_rowid']) ? (int) $validated['edit_rowid'] : null;
        $area = trim((string) ($validated['interested_area'] ?? '-')) ?: '-';
        $path = trim((string) ($validated['recommended_career_path'] ?? '-')) ?: '-';
        $pos = trim((string) ($validated['next_possible_position'] ?? '-')) ?: '-';
        $dept = trim((string) ($validated['next_possible_department'] ?? '-')) ?: '-';
        $peak = trim((string) ($validated['career_projection'] ?? '-')) ?: '-';
        $notes = trim((string) ($validated['notes'] ?? '-')) ?: '-';

        if ($editRowId !== null) {
            $stmt = $pdo->prepare('UPDATE "ProyeksiKarir" SET "NRP" = ?, "Nama Lengkap" = ?, "Divisi" = ?, "Departemen" = ?, "Jabatan" = ?, "Area yang Diminati Karyawan" = ?, "Jalur Karir yang Direkomendasikan" = ?, "Kemungkinan Jabatan Berikutnya" = ?, "Departemen Berikutnya" = ?, "Proyeksi Puncak Karir" = ?, "Catatan Arah Karir" = ? WHERE rowid = ?');
            $stmt->execute([
                $nrp,
                $karyawan->{'Nama Lengkap'} ?? '-',
                $karyawan->Divisi ?? '-',
                $karyawan->Departemen ?? '-',
                $karyawan->Jabatan ?? '-',
                $area,
                $path,
                $pos,
                $dept,
                $peak,
                $notes,
                $editRowId,
            ]);
        } else {
            $exists = DB::table('ProyeksiKarir')->where('NRP', $nrp)->exists();
            if ($exists) {
                $stmt = $pdo->prepare('UPDATE "ProyeksiKarir" SET "Nama Lengkap" = ?, "Divisi" = ?, "Departemen" = ?, "Jabatan" = ?, "Area yang Diminati Karyawan" = ?, "Jalur Karir yang Direkomendasikan" = ?, "Kemungkinan Jabatan Berikutnya" = ?, "Departemen Berikutnya" = ?, "Proyeksi Puncak Karir" = ?, "Catatan Arah Karir" = ? WHERE "NRP" = ?');
                $stmt->execute([
                    $karyawan->{'Nama Lengkap'} ?? '-',
                    $karyawan->Divisi ?? '-',
                    $karyawan->Departemen ?? '-',
                    $karyawan->Jabatan ?? '-',
                    $area,
                    $path,
                    $pos,
                    $dept,
                    $peak,
                    $notes,
                    $nrp,
                ]);
            } else {
                $maxNo = (int) (DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "ProyeksiKarir"')->m ?? 0);
                $stmt = $pdo->prepare('INSERT INTO "ProyeksiKarir" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Jabatan", "Area yang Diminati Karyawan", "Jalur Karir yang Direkomendasikan", "Kemungkinan Jabatan Berikutnya", "Departemen Berikutnya", "Proyeksi Puncak Karir", "Catatan Arah Karir") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    (string) ($maxNo + 1),
                    $nrp,
                    $karyawan->{'Nama Lengkap'} ?? '-',
                    $karyawan->Divisi ?? '-',
                    $karyawan->Departemen ?? '-',
                    $karyawan->Jabatan ?? '-',
                    $area,
                    $path,
                    $pos,
                    $dept,
                    $peak,
                    $notes,
                ]);
            }
        }

        $empName = $karyawan->{'Nama Lengkap'} ?? $nrp;
        return redirect()->route('impor-data-talenta', ['sheet' => 'proyeksikarir'])
            ->with('success', "Proyeksi karir untuk {$empName} ({$nrp}) berhasil disimpan.");
    }

    /**
     * Sheet 5: Reset Proyeksi Karir
     */
    public function destroyProyeksiKarir(string $nik, ?int $id = null)
    {
        $this->ensureSuperAdmin();

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM "ProyeksiKarir" WHERE "No." = ?');
            $stmt->execute([(string) $id]);
        } else {
            $stmt = $pdo->prepare('DELETE FROM "ProyeksiKarir" WHERE "NRP" = ?');
            $stmt->execute([$nik]);
        }

        return redirect()->route('impor-data-talenta', ['sheet' => 'proyeksikarir'])
            ->with('success', "Data Proyeksi Karir berhasil dihapus.");
    }

    /**
     * Sheet 6: Tambah / Perbarui Rencana Job Class & Grade
     */
    public function storeOrUpdateJobClassPlan(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'edit_rowid' => 'nullable|integer',
            'edit_no' => 'nullable|string|max:50',
            'nik' => 'required|string',
            'plan_year' => 'required|string|max:50',
            'projected_age' => 'nullable|integer|min:18|max:65',
            'job_class' => 'required|string|max:50',
            'grade' => 'required|string|max:50',
            'change_type' => 'required|string|max:100',
            'target_position' => 'nullable|string|max:255',
            'target_department' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $nrp = trim((string) $validated['nik']);
        $karyawan = DB::table('Profile')->where('NRP', $nrp)->first();
        if (!$karyawan) {
            $karyawan = DB::table('karyawan')->where('NRP', $nrp)->first();
        }
        if (!$karyawan) {
            return redirect()->back()->with('error', "Karyawan dengan NRP {$nrp} tidak ditemukan.");
        }

        $pdo = DB::connection()->getPdo();
        $editNo = trim((string) $request->input('edit_no', ''));
        $projAge = !empty($validated['projected_age']) ? (string) $validated['projected_age'] : '-';
        $targetPos = trim((string) ($validated['target_position'] ?? '-')) ?: '-';
        $targetDept = trim((string) ($validated['target_department'] ?? '-')) ?: '-';
        $notes = trim((string) ($validated['notes'] ?? '-')) ?: '-';

        if ($editNo !== '') {
            $stmt = $pdo->prepare('UPDATE "RencanaJob" SET "NRP" = ?, "Nama Lengkap" = ?, "Divisi" = ?, "Departemen" = ?, "Tahun Rencana" = ?, "Usia (Proyeksi)" = ?, "Job Class Rencana" = ?, "Grade Rencana" = ?, "Jenis Perubahan" = ?, "Target Jabatan" = ?, "Target Departemen" = ?, "Keterangan" = ? WHERE "No." = ?');
            $stmt->execute([
                $nrp,
                $karyawan->{'Nama Lengkap'} ?? '-',
                $karyawan->Divisi ?? '-',
                $karyawan->Departemen ?? '-',
                $validated['plan_year'],
                $projAge,
                $validated['job_class'],
                $validated['grade'],
                $validated['change_type'],
                $targetPos,
                $targetDept,
                $notes,
                $editNo,
            ]);
            $empName = $karyawan->{'Nama Lengkap'} ?? $nrp;
            return redirect()->route('impor-data-talenta', ['sheet' => 'rencanajob'])
                ->with('success', "Rencana Job Class tahun {$validated['plan_year']} untuk {$empName} ({$nrp}) berhasil diperbarui.");
        }

        $maxNo = (int) (DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "RencanaJob"')->m ?? 0);
        $stmt = $pdo->prepare('INSERT INTO "RencanaJob" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Tahun Rencana", "Usia (Proyeksi)", "Job Class Rencana", "Grade Rencana", "Jenis Perubahan", "Target Jabatan", "Target Departemen", "Keterangan") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            (string) ($maxNo + 1),
            $nrp,
            $karyawan->{'Nama Lengkap'} ?? '-',
            $karyawan->Divisi ?? '-',
            $karyawan->Departemen ?? '-',
            $validated['plan_year'],
            $projAge,
            $validated['job_class'],
            $validated['grade'],
            $validated['change_type'],
            $targetPos,
            $targetDept,
            $notes,
        ]);

        $empName = $karyawan->{'Nama Lengkap'} ?? $nrp;
        return redirect()->route('impor-data-talenta', ['sheet' => 'rencanajob'])
            ->with('success', "Rencana Job Class tahun {$validated['plan_year']} untuk {$empName} ({$nrp}) berhasil ditambahkan.");
    }

    /**
     * Sheet 6: Reset / Hapus Rencana Job Class
     */
    public function destroyJobClassPlan(string $nik, ?int $id = null)
    {
        $this->ensureSuperAdmin();

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM "RencanaJob" WHERE rowid = ?');
            $stmt->execute([$id]);
            if ($stmt->rowCount() === 0) {
                $stmtFallback = $pdo->prepare('DELETE FROM "RencanaJob" WHERE "NRP" = ? AND "No." = ?');
                $stmtFallback->execute([$nik, (string) $id]);
            }
            $msg = "Baris Rencana Job Class berhasil dihapus.";
        } else {
            $stmt = $pdo->prepare('DELETE FROM "RencanaJob" WHERE "NRP" = ?');
            $stmt->execute([$nik]);
            $msg = "Seluruh Rencana Job Class untuk NRP {$nik} berhasil direset.";
        }

        return redirect()->route('impor-data-talenta', ['sheet' => 'rencanajob'])->with('success', $msg);
    }

    /**
     * Sheet 7: Tambah / Perbarui IDP Action Plan
     */
    public function storeOrUpdateIdp(Request $request)
    {
        $this->ensureSuperAdmin();

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'edit_rowid' => 'nullable|integer',
            'edit_no' => 'nullable|string|max:50',
            'nik' => 'required|string',
            'competency' => 'required|string|max:255',
            'competency_type' => 'nullable|string|in:Manajerial,Technical',
            'specific_goal' => 'nullable|string',
            'development_methods' => 'nullable|string|max:255',
            'activity_program' => 'nullable|string',
            'pic_supporter' => 'nullable|string|max:255',
            'start_date' => 'nullable|string|max:100',
            'end_date' => 'nullable|string|max:100',
            'success_indicator' => 'nullable|string',
            'status' => 'nullable|string|max:50',
            'progress_percent' => 'nullable|integer|min:0|max:100',
        ]);

        $profile = DB::table('Profile')->where('NRP', $validated['nik'])->first();
        if (!$profile) {
            return redirect()->back()->with('error', 'Karyawan dengan NRP tersebut tidak ditemukan.')->withInput();
        }

        $compType = $validated['competency_type'] ?: 'Manajerial';
        $targetTable = $compType === 'Technical' ? 'RencanaPengembanganTechnical' : 'RencanaPengembanganManajerial';

        $startVal = '-';
        if (!empty($validated['start_date'])) {
            $ts = strtotime($validated['start_date']);
            $startVal = $ts ? date('d F Y', $ts) : $validated['start_date'];
        }

        $endVal = '-';
        if (!empty($validated['end_date'])) {
            $ts = strtotime($validated['end_date']);
            $endVal = $ts ? date('d F Y', $ts) : $validated['end_date'];
        }

        $progVal = isset($validated['progress_percent']) ? (int) $validated['progress_percent'] : 0;
        $statusVal = ($validated['status'] ?? null) ?: ($progVal >= 100 ? 'Completed' : ($progVal > 0 ? 'On Progress' : 'Not Started'));

        $pdo = DB::connection()->getPdo();
        if (!empty($validated['edit_no'])) {
            $stmt = $pdo->prepare("UPDATE \"{$targetTable}\" SET \"NRP\" = ?, \"Nama Lengkap\" = ?, \"Divisi\" = ?, \"Departemen\" = ?, \"Seksi\" = ?, \"Jabatan\" = ?, \"Kompetensi yang Dikembangkan\" = ?, \"Metode Pengembangan\" = ?, \"Aktivitas / Program\" = ?, \"PIC / Pendukung\" = ?, \"Mulai\" = ?, \"Selesai\" = ?, \"Indikator Keberhasilan\" = ?, \"Progres\" = ?, \"Status\" = ? WHERE \"No.\" = ?");
            $stmt->execute([
                $validated['nik'],
                $profile->{'Nama Lengkap'} ?? '-',
                $profile->Divisi ?? '-',
                $profile->Departemen ?? '-',
                $profile->Seksi ?? '-',
                $profile->Jabatan ?? '-',
                $validated['competency'],
                $validated['development_methods'] ?? '-',
                $validated['activity_program'] ?? '-',
                $validated['pic_supporter'] ?? '-',
                $startVal,
                $endVal,
                $validated['success_indicator'] ?? '-',
                $progVal . '%',
                $statusVal,
                (string) $validated['edit_no'],
            ]);

            return redirect()->route('impor-data-talenta', ['sheet' => 'idp'])
                ->with('success', "Rencana Aksi IDP ({$compType}) untuk " . ($profile->{'Nama Lengkap'} ?? $validated['nik']) . " ({$validated['nik']}) berhasil diperbarui.");
        }

        $maxNo = (int) (DB::selectOne("SELECT MAX(CAST(\"No.\" AS INTEGER)) as m FROM \"{$targetTable}\"")->m ?? 0);
        $stmt = $pdo->prepare("INSERT INTO \"{$targetTable}\" (\"No.\", \"NRP\", \"Nama Lengkap\", \"Divisi\", \"Departemen\", \"Seksi\", \"Jabatan\", \"Kompetensi yang Dikembangkan\", \"Tujuan Spesifik (Target)\", \"Metode Pengembangan\", \"Aktivitas / Program\", \"PIC / Pendukung\", \"Mulai\", \"Selesai\", \"Indikator Keberhasilan\", \"Progres\", \"Status\") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            (string) ($maxNo + 1),
            $validated['nik'],
            $profile->{'Nama Lengkap'} ?? '-',
            $profile->Divisi ?? '-',
            $profile->Departemen ?? '-',
            $profile->Seksi ?? '-',
            $profile->Jabatan ?? '-',
            $validated['competency'],
            $validated['specific_goal'] ?? '-',
            $validated['development_methods'] ?? '-',
            $validated['activity_program'] ?? '-',
            $validated['pic_supporter'] ?? '-',
            $startVal,
            $endVal,
            $validated['success_indicator'] ?? '-',
            $progVal . '%',
            $statusVal,
        ]);

        return redirect()->route('impor-data-talenta', ['sheet' => 'idp'])
            ->with('success', "Rencana Aksi IDP ({$compType}) untuk " . ($profile->{'Nama Lengkap'} ?? $validated['nik']) . " ({$validated['nik']}) berhasil ditambahkan.");
    }

    /**
     * Sheet 7: Reset / Hapus IDP Action Plan
     */
    public function destroyIdp(string $nik, ?int $id = null)
    {
        $this->ensureSuperAdmin();

        $pdo = DB::connection()->getPdo();
        if ($id) {
            $pdo->prepare('DELETE FROM "RencanaPengembanganManajerial" WHERE "No." = ? AND "NRP" = ?')->execute([(string) $id, $nik]);
            $pdo->prepare('DELETE FROM "RencanaPengembanganTechnical" WHERE "No." = ? AND "NRP" = ?')->execute([(string) $id, $nik]);
            $msg = "Rencana Aksi IDP berhasil dihapus.";
        } else {
            $pdo->prepare('DELETE FROM "RencanaPengembanganManajerial" WHERE "NRP" = ?')->execute([$nik]);
            $pdo->prepare('DELETE FROM "RencanaPengembanganTechnical" WHERE "NRP" = ?')->execute([$nik]);
            $msg = "Seluruh Rencana Aksi IDP untuk NRP {$nik} berhasil direset.";
        }

        return redirect()->route('impor-data-talenta', ['sheet' => 'idp'])->with('success', $msg);
    }

    /**
     * Sheet 8: Tambah Riwayat Karier
     */
    public function storeOrUpdateCareerHistory(Request $request)
    {
        $this->ensureSuperAdmin();
        $validated = $request->validate([
            'record_no' => 'nullable|string|max:50',
            'nik' => 'required|exists:karyawan,NRP',
            'effective_date' => 'required|string|max:100',
            'division' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'section' => 'nullable|string|max:255',
            'department_section' => 'nullable|string|max:255',
            'position' => 'required|string|max:255',
            'job_class' => 'nullable|string|max:50',
            'grade' => 'nullable|string|max:50',
            'job_class_grade' => 'nullable|string|max:100',
            'change_type' => 'required|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $validated['nik'])->first();
        if (!$karyawan) {
            abort(404);
        }

        $div = trim((string)($validated['division'] ?? ($karyawan->Divisi ?? '')));
        $dept = trim((string)($validated['department'] ?? ''));
        $seksi = trim((string)($validated['section'] ?? ''));
        if ($dept === '' && !empty($validated['department_section'])) {
            $deptParts = explode('/', $validated['department_section'], 2);
            $dept = trim($deptParts[0] ?? '');
            $seksi = $seksi !== '' ? $seksi : trim($deptParts[1] ?? ($deptParts[0] ?? ''));
        }

        $jc = trim((string)($validated['job_class'] ?? ''));
        $grade = trim((string)($validated['grade'] ?? ''));
        if ($jc === '' && $grade === '' && !empty($validated['job_class_grade'])) {
            $parts = explode('/', $validated['job_class_grade'], 2);
            $jc = trim($parts[0] ?? '');
            $grade = trim($parts[1] ?? '');
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $empName = $karyawan->{'Nama Lengkap'} ?? $validated['nik'];

        if (!empty($validated['record_no'])) {
            $updateStmt = $pdo->prepare('UPDATE "RiwayatKarir" SET "Tanggal Efektif" = ?, "Divisi" = ?, "Departemen" = ?, "Seksi" = ?, "Jabatan" = ?, "Job Class" = ?, "Grade" = ?, "Jenis Perubahan" = ?, "Keterangan" = ? WHERE "NRP" = ? AND "No." = ?');
            $updateStmt->execute([
                $validated['effective_date'],
                $div !== '' ? $div : '-',
                $dept !== '' ? $dept : '-',
                $seksi !== '' ? $seksi : '-',
                $validated['position'],
                $jc !== '' ? $jc : '-',
                $grade !== '' ? $grade : '-',
                $validated['change_type'],
                $validated['notes'] ?? '-',
                $validated['nik'],
                (string) $validated['record_no'],
            ]);

            return redirect()->route('impor-data-talenta', ['sheet' => 'riwayatkarier'])
                ->with('success', "Riwayat Karier untuk {$empName} ({$validated['nik']}) berhasil diperbarui.");
        }

        $maxStmt = $pdo->prepare('SELECT MAX(CAST("No." AS INTEGER)) FROM "RiwayatKarir" WHERE "NRP" = ?');
        $maxStmt->execute([$validated['nik']]);
        $nextNo = ((int) $maxStmt->fetchColumn()) + 1;

        $insertStmt = $pdo->prepare('INSERT INTO "RiwayatKarir" ("No.", "NRP", "Tanggal Efektif", "Divisi", "Departemen", "Seksi", "Jabatan", "Job Class", "Grade", "Jenis Perubahan", "Keterangan") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $insertStmt->execute([
            (string) $nextNo,
            $validated['nik'],
            $validated['effective_date'],
            $div !== '' ? $div : '-',
            $dept !== '' ? $dept : '-',
            $seksi !== '' ? $seksi : '-',
            $validated['position'],
            $jc !== '' ? $jc : '-',
            $grade !== '' ? $grade : '-',
            $validated['change_type'],
            $validated['notes'] ?? '-',
        ]);

        return redirect()->route('impor-data-talenta', ['sheet' => 'riwayatkarier'])
            ->with('success', "Riwayat Karier untuk {$empName} ({$validated['nik']}) berhasil ditambahkan.");
    }

    public function destroyCareerHistory(string $nik, ?int $id = null)
    {
        $this->ensureSuperAdmin();
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404);
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM "RiwayatKarir" WHERE "NRP" = ? AND "No." = ?');
            $stmt->execute([$nik, (string) $id]);
            $msg = "Riwayat Karier berhasil dihapus.";
        } else {
            $stmt = $pdo->prepare('DELETE FROM "RiwayatKarir" WHERE "NRP" = ?');
            $stmt->execute([$nik]);
            $empName = $karyawan->{'Nama Lengkap'} ?? $nik;
            $msg = "Seluruh Riwayat Karier {$empName} ({$nik}) berhasil direset.";
        }
        return redirect()->route('impor-data-talenta', ['sheet' => 'riwayatkarier'])->with('success', $msg);
    }

    /**
     * Sheet 9: Tambah Status Suksesi
     */
    public function storeOrUpdateSuccession(Request $request)
    {
        $this->ensureSuperAdmin();
        $validated = $request->validate([
            'id' => 'nullable|integer',
            'edit_no' => 'nullable|string|max:50',
            'nik' => 'required|string',
            'target_position' => 'required|string|max:255',
            'division' => 'nullable|string|max:255',
            'department' => 'required|string|max:255',
            'section' => 'nullable|string|max:255',
            'position_level' => 'required|string|max:100',
            'needed_at' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
            'reason' => 'nullable|string',
        ]);

        $nrp = trim((string) $validated['nik']);
        $karyawan = DB::table('Profile')->where('NRP', $nrp)->first();
        if (!$karyawan) {
            $karyawan = DB::table('karyawan')->where('NRP', $nrp)->first();
        }
        if (!$karyawan) {
            return redirect()->back()->with('error', "Karyawan dengan NRP {$nrp} tidak ditemukan.");
        }

        $pdo = DB::connection()->getPdo();
        $empName = $karyawan->{'Nama Lengkap'} ?? '-';
        $divVal = trim((string) ($validated['division'] ?? ($karyawan->Divisi ?? '-'))) ?: '-';
        $deptVal = trim((string) ($validated['department'] ?? ($karyawan->Departemen ?? '-'))) ?: '-';
        $secVal = trim((string) ($validated['section'] ?? ($karyawan->Seksi ?? '-'))) ?: '-';
        $neededVal = trim((string) ($validated['needed_at'] ?? '-')) ?: '-';
        $reasonVal = trim((string) ($validated['reason'] ?? '-')) ?: '-';
        $statusAktif = (!isset($validated['is_active']) || (bool) $validated['is_active']) ? 'Aktif' : 'Tidak Aktif';

        if (!empty($validated['id'])) {
            $stmt = $pdo->prepare('UPDATE "PosisiSuksesi" SET "NRP" = ?, "Nama Lengkap" = ?, "Jabatan yang Disiapkan untuk Suksesi" = ?, "Divisi" = ?, "Departemen" = ?, "Seksi" = ?, "Level Jabatan" = ?, "Alasan Disiapkan untuk Suksesi" = ?, "Dibutuhkan Pada" = ?, "Status Aktif" = ? WHERE "No." = ?');
            $stmt->execute([
                $nrp,
                $empName,
                $validated['target_position'],
                $divVal,
                $deptVal,
                $secVal,
                $validated['position_level'],
                $reasonVal,
                $neededVal,
                $statusAktif,
                (string) $validated['id'],
            ]);
            return redirect()->route('impor-data-talenta', ['sheet' => 'statussuksesi'])
                ->with('success', "Status Suksesi untuk {$empName} ({$nrp}) berhasil diperbarui.");
        }

        $maxNo = (int) (DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "PosisiSuksesi"')->m ?? 0);
        $stmt = $pdo->prepare('INSERT INTO "PosisiSuksesi" ("No.", "NRP", "Nama Lengkap", "Jabatan yang Disiapkan untuk Suksesi", "Divisi", "Departemen", "Seksi", "Level Jabatan", "Alasan Disiapkan untuk Suksesi", "Dibutuhkan Pada", "Status Aktif") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            (string) ($maxNo + 1),
            $nrp,
            $empName,
            $validated['target_position'],
            $divVal,
            $deptVal,
            $secVal,
            $validated['position_level'],
            $reasonVal,
            $neededVal,
            $statusAktif,
        ]);

        return redirect()->route('impor-data-talenta', ['sheet' => 'statussuksesi'])
            ->with('success', "Status Suksesi untuk {$empName} ({$nrp}) berhasil ditambahkan.");
    }

    public function destroySuccession(string $nik, ?int $id = null)
    {
        $this->ensureSuperAdmin();
        $pdo = DB::connection()->getPdo();
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM "PosisiSuksesi" WHERE "NRP" = ? AND "No." = ?');
            $stmt->execute([$nik, (string) $id]);
            $msg = "Data Status Suksesi berhasil dihapus.";
        } else {
            $stmt = $pdo->prepare('DELETE FROM "PosisiSuksesi" WHERE "NRP" = ?');
            $stmt->execute([$nik]);
            $msg = "Seluruh Status Suksesi untuk NRP {$nik} berhasil direset.";
        }
        return redirect()->route('impor-data-talenta', ['sheet' => 'statussuksesi'])->with('success', $msg);
    }

    public function storeOrUpdateSuccessionCandidate(Request $request)
    {
        $this->ensureSuperAdmin();
        $validated = $request->validate([
            'id' => 'nullable|integer',
            'edit_no' => 'nullable|string|max:50',
            'nik' => 'required|string',
            'candidate_nrp' => 'nullable|string|max:50',
            'candidate_name' => 'required|string|max:255',
            'division' => 'nullable|string|max:255',
            'current_department' => 'nullable|string|max:255',
            'section' => 'nullable|string|max:255',
            'current_position' => 'nullable|string|max:255',
            'readiness' => 'nullable|string|max:100',
            'needed_at' => 'nullable|string|max:100',
            'ranking' => 'nullable|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        $nrp = trim((string) $validated['nik']);
        $karyawan = DB::table('Profile')->where('NRP', $nrp)->first();
        if (!$karyawan) {
            $karyawan = DB::table('karyawan')->where('NRP', $nrp)->first();
        }
        if (!$karyawan) {
            return redirect()->back()->with('error', "Karyawan dengan NRP {$nrp} tidak ditemukan.");
        }

        $pdo = DB::connection()->getPdo();
        $empName = $karyawan->{'Nama Lengkap'} ?? '-';
        $candNrp = trim((string) ($validated['candidate_nrp'] ?? '-')) ?: '-';
        $divVal = trim((string) ($validated['division'] ?? '-')) ?: '-';
        $deptVal = trim((string) ($validated['current_department'] ?? '-')) ?: '-';
        $secVal = trim((string) ($validated['section'] ?? '-')) ?: '-';
        $posVal = trim((string) ($validated['current_position'] ?? '-')) ?: '-';
        $readyVal = trim((string) ($validated['readiness'] ?? '1–2 Tahun')) ?: '1–2 Tahun';
        $neededVal = trim((string) ($validated['needed_at'] ?? '-')) ?: '-';
        $rankVal = (string) ($validated['ranking'] ?? 1);
        $notesVal = trim((string) ($validated['notes'] ?? '-')) ?: '-';

        if (!empty($validated['id'])) {
            $stmt = $pdo->prepare('UPDATE "CalonPengganti" SET "NRP" = ?, "Nama Kandidat" = ?, "Divisi" = ?, "Departemen" = ?, "Seksi" = ?, "Jabatan Saat Ini" = ?, "Kesiapan" = ?, "Kapan Dibutuhkan" = ?, "Peringkat Suksesor" = ?, "Catatan" = ?, "NRP KARYAWAN YANG MAU DIGANTI" = ?, "NAMA" = ? WHERE "No." = ?');
            $stmt->execute([
                $candNrp,
                $validated['candidate_name'],
                $divVal,
                $deptVal,
                $secVal,
                $posVal,
                $readyVal,
                $neededVal,
                $rankVal,
                $notesVal,
                $nrp,
                $empName,
                (string) $validated['id'],
            ]);
            return redirect()->route('impor-data-talenta', ['sheet' => 'statussuksesi'])
                ->with('success', "Calon pengganti {$validated['candidate_name']} untuk {$empName} berhasil diperbarui.");
        }

        $maxNo = (int) (DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "CalonPengganti"')->m ?? 0);
        $stmt = $pdo->prepare('INSERT INTO "CalonPengganti" ("No.", "NRP", "Nama Kandidat", "Divisi", "Departemen", "Seksi", "Jabatan Saat Ini", "Kesiapan", "Kapan Dibutuhkan", "Peringkat Suksesor", "Catatan", "NRP KARYAWAN YANG MAU DIGANTI", "NAMA") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            (string) ($maxNo + 1),
            $candNrp,
            $validated['candidate_name'],
            $divVal,
            $deptVal,
            $secVal,
            $posVal,
            $readyVal,
            $neededVal,
            $rankVal,
            $notesVal,
            $nrp,
            $empName,
        ]);

        return redirect()->route('impor-data-talenta', ['sheet' => 'statussuksesi'])
            ->with('success', "Calon pengganti {$validated['candidate_name']} untuk {$empName} berhasil ditambahkan.");
    }

    public function destroySuccessionCandidate(int $id)
    {
        $this->ensureSuperAdmin();
        $pdo = DB::connection()->getPdo();
        $stmt = $pdo->prepare('DELETE FROM "CalonPengganti" WHERE "No." = ?');
        $stmt->execute([(string) $id]);
        return redirect()->route('impor-data-talenta', ['sheet' => 'statussuksesi'])->with('success', 'Calon pengganti berhasil dihapus.');
    }

    /**
     * Sheet 10: Tambah Development Gap
     */
    public function storeOrUpdateDevelopmentGap(Request $request)
    {
        $this->ensureSuperAdmin();
        $validated = $request->validate([
            'edit_rowid' => 'nullable|integer',
            'edit_no' => 'nullable|string|max:50',
            'nik' => 'required|string',
            'competency_type' => 'nullable|string|max:50',
            'competency' => 'required|string|max:255',
            'previous_level' => 'nullable|integer|min:0|max:5',
            'previous_desc' => 'nullable|string',
            'current_level' => 'required|integer|min:0|max:5',
            'current_desc' => 'nullable|string',
            'standard_level' => 'required|integer|min:0|max:5',
            'standard_desc' => 'nullable|string',
            'gap' => 'nullable|integer',
            'gap_severity' => 'nullable|string|max:50',
            'expected_improvement' => 'nullable|string',
        ]);

        $nrp = trim((string) $validated['nik']);
        $karyawan = DB::table('Profile')->where('NRP', $nrp)->first();
        if (!$karyawan) {
            $karyawan = DB::table('karyawan')->where('NRP', $nrp)->first();
        }
        if (!$karyawan) {
            return redirect()->back()->with('error', "Karyawan dengan NRP {$nrp} tidak ditemukan.");
        }

        $compType = ($validated['competency_type'] ?? 'Manajerial') === 'Technical' ? 'Technical' : 'Manajerial';
        $targetTable = $compType === 'Technical' ? 'DetailGapTechnical' : 'DetailGapManajerial';

        $currLevel = (int) $validated['current_level'];
        $targetLevel = (int) $validated['standard_level'];
        $prevLevel = isset($validated['previous_level']) ? (int) $validated['previous_level'] : 0;
        $gap = isset($validated['gap']) && $validated['gap'] !== '' ? (int) $validated['gap'] : ($targetLevel - $currLevel);
        $sev = $validated['gap_severity'] ?: (abs($gap) >= 2 ? 'Tinggi' : (abs($gap) === 1 ? 'Sedang' : 'Rendah'));

        $prevDesc = trim((string) ($validated['previous_desc'] ?? '-')) ?: '-';
        $currDesc = trim((string) ($validated['current_desc'] ?? '-')) ?: '-';
        $stdDesc = trim((string) ($validated['standard_desc'] ?? '-')) ?: '-';
        $expImp = trim((string) ($validated['expected_improvement'] ?? '-')) ?: '-';
        $pdo = DB::connection()->getPdo();

        $syncToReview = function () use ($pdo, $compType, $nrp, $karyawan, $validated, $prevLevel, $prevDesc, $currLevel, $currDesc, $targetLevel, $stdDesc, $expImp) {
            try {
                $revTable = $compType === 'Technical' ? 'ReviewPengembanganTechnical' : 'ReviewPengembanganManajerial';
                $revCols = collect(DB::select("PRAGMA table_info(\"{$revTable}\")"))->pluck('name')->all();
                $compCol = collect(['Kompetensi', 'Kompetensi Manajerial', 'Kompetensi Technical', 'Kompetensi yang Dikembangkan'])->first(fn($c) => in_array($c, $revCols));
                if (!$compCol) return;

                $growth = $currLevel - $targetLevel;
                $statusVal = $growth > 0 ? 'Meningkat' : ($growth === 0 ? 'Stabil' : 'Belum Meningkat');
                $growthStr = $growth > 0 ? ('+' . $growth) : (string) $growth;

                $updSql = "UPDATE \"{$revTable}\" SET \"Level Sebelumnya\" = ?, \"Deskripsi (1)\" = ?, \"Level Saat Ini\" = ?, \"Deskripsi (2)\" = ?, \"Level Target\" = ?, \"Deskripsi (3)\" = ?, \"Peningkatan\" = ?, \"Status\" = ?, \"Catatan Reviewer\" = ? WHERE \"NRP\" = ? AND LOWER(TRIM(\"{$compCol}\")) = LOWER(TRIM(?))";
                $updStmt = $pdo->prepare($updSql);
                $updStmt->execute([
                    (string) $prevLevel,
                    $prevDesc,
                    (string) $currLevel,
                    $currDesc,
                    (string) $targetLevel,
                    $stdDesc,
                    $growthStr,
                    $statusVal,
                    $expImp,
                    $nrp,
                    $validated['competency'],
                ]);

                if ($updStmt->rowCount() === 0) {
                    $revMaxNo = (int) (DB::selectOne("SELECT MAX(CAST(\"No.\" AS INTEGER)) as m FROM \"{$revTable}\"")->m ?? 0);
                    $rowMap = [
                        'No.' => (string) ($revMaxNo + 1),
                        'NRP' => $nrp,
                        'Nama Lengkap' => $karyawan->{'Nama Lengkap'} ?? '-',
                        'Divisi' => $karyawan->Divisi ?? '-',
                        'Departemen' => $karyawan->Departemen ?? '-',
                        'Seksi' => $karyawan->Seksi ?? '-',
                        'Jabatan' => $karyawan->Jabatan ?? '-',
                        $compCol => $validated['competency'],
                        'Level Sebelumnya' => (string) $prevLevel,
                        'Deskripsi (1)' => $prevDesc,
                        'Level Saat Ini' => (string) $currLevel,
                        'Deskripsi (2)' => $currDesc,
                        'Level Target' => (string) $targetLevel,
                        'Deskripsi (3)' => $stdDesc,
                        'Peningkatan' => $growthStr,
                        'Status' => $statusVal,
                        'Catatan Reviewer' => $expImp,
                    ];
                    $insertCols = array_values(array_intersect(array_keys($rowMap), $revCols));
                    if (!empty($insertCols)) {
                        $quotedCols = implode(', ', array_map(fn($c) => "\"{$c}\"", $insertCols));
                        $placeholders = implode(', ', array_fill(0, count($insertCols), '?'));
                        $insStmt = $pdo->prepare("INSERT INTO \"{$revTable}\" ({$quotedCols}) VALUES ({$placeholders})");
                        $insStmt->execute(array_map(fn($c) => $rowMap[$c], $insertCols));
                    }
                }
            } catch (\Throwable $e) {
                // Abaikan jika struktur kolom berbeda
            }
        };

        $pdo = DB::connection()->getPdo();
        if (!empty($validated['edit_no'])) {
            $stmt = $pdo->prepare("UPDATE \"{$targetTable}\" SET \"NRP\" = ?, \"Nama Lengkap\" = ?, \"Divisi\" = ?, \"Departemen\" = ?, \"Seksi\" = ?, \"Jabatan\" = ?, \"Kompetensi\" = ?, \"LevelSebelumnya\" = ?, \"Deskripsi Singkat(1)\" = ?, \"LevelSaatIni\" = ?, \"Deskripsi Singkat(2)\" = ?, \"TargetLevel\" = ?, \"Deskripsi Singkat(3)\" = ?, \"Gap\" = ?, \"Tingkat Gap\" = ?, \"Harapan\" = ? WHERE \"No.\" = ?");
            $stmt->execute([
                $nrp,
                $karyawan->{'Nama Lengkap'} ?? '-',
                $karyawan->Divisi ?? '-',
                $karyawan->Departemen ?? '-',
                $karyawan->Seksi ?? '-',
                $karyawan->Jabatan ?? '-',
                $validated['competency'],
                (string) $prevLevel,
                $prevDesc,
                (string) $currLevel,
                $currDesc,
                (string) $targetLevel,
                $stdDesc,
                (string) $gap,
                $sev,
                $expImp,
                (string) $validated['edit_no'],
            ]);
            $syncToReview();
            if ($compType === 'Manajerial') {
                TalentCalculatorService::syncGapToPotass($nrp, $validated['competency'], $currLevel, $prevLevel);
            }

            return redirect()->route('impor-data-talenta', ['sheet' => 'developmentgap'])
                ->with('success', "Data Development Gap ({$compType}) untuk " . ($karyawan->{'Nama Lengkap'} ?? $nrp) . " ({$nrp}) berhasil diperbarui.");
        }

        $maxNo = (int) (DB::selectOne("SELECT MAX(CAST(\"No.\" AS INTEGER)) as m FROM \"{$targetTable}\"")->m ?? 0);

        $stmt = $pdo->prepare("INSERT INTO \"{$targetTable}\" (\"No.\", \"NRP\", \"Nama Lengkap\", \"Divisi\", \"Departemen\", \"Seksi\", \"Jabatan\", \"Kompetensi\", \"LevelSebelumnya\", \"Deskripsi Singkat(1)\", \"LevelSaatIni\", \"Deskripsi Singkat(2)\", \"TargetLevel\", \"Deskripsi Singkat(3)\", \"Gap\", \"Tingkat Gap\", \"Harapan\") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            (string) ($maxNo + 1),
            $nrp,
            $karyawan->{'Nama Lengkap'} ?? '-',
            $karyawan->Divisi ?? '-',
            $karyawan->Departemen ?? '-',
            $karyawan->Seksi ?? '-',
            $karyawan->Jabatan ?? '-',
            $validated['competency'],
            (string) $prevLevel,
            $prevDesc,
            (string) $currLevel,
            $currDesc,
            (string) $targetLevel,
            $stdDesc,
            (string) $gap,
            $sev,
            $expImp,
        ]);
        $syncToReview();
        if ($compType === 'Manajerial') {
            TalentCalculatorService::syncGapToPotass($nrp, $validated['competency'], $currLevel, $prevLevel);
        }

        $empName = $karyawan->{'Nama Lengkap'} ?? $nrp;
        return redirect()->route('impor-data-talenta', ['sheet' => 'developmentgap'])
            ->with('success', "Development Gap ({$compType}) untuk {$empName} ({$nrp}) berhasil ditambahkan.");
    }

    public function destroyDevelopmentGap(string $nik, ?int $id = null)
    {
        $this->ensureSuperAdmin();
        $pdo = DB::connection()->getPdo();
        if ($id) {
            $stmtSel = $pdo->prepare('SELECT "Kompetensi" FROM "DetailGapManajerial" WHERE "No." = ? AND "NRP" = ? LIMIT 1');
            $stmtSel->execute([(string) $id, $nik]);
            $deletedComp = $stmtSel->fetchColumn();
            $stmtDel = $pdo->prepare('DELETE FROM "DetailGapManajerial" WHERE "No." = ? AND "NRP" = ?');
            $stmtDel->execute([(string) $id, $nik]);
            if ($stmtDel->rowCount() > 0 && $deletedComp) {
                TalentCalculatorService::syncGapToPotass($nik, (string) $deletedComp, 0);
            }
            $pdo->prepare('DELETE FROM "DetailGapTechnical" WHERE "No." = ? AND "NRP" = ?')->execute([(string) $id, $nik]);
            $msg = "Data Development Gap berhasil dihapus.";
        } else {
            $deletedComps = DB::table('DetailGapManajerial')->where('NRP', $nik)->pluck('Kompetensi');
            $pdo->prepare('DELETE FROM "DetailGapManajerial" WHERE "NRP" = ?')->execute([$nik]);
            foreach ($deletedComps as $cName) {
                if ($cName) {
                    TalentCalculatorService::syncGapToPotass($nik, (string) $cName, 0);
                }
            }
            $pdo->prepare('DELETE FROM "DetailGapTechnical" WHERE "NRP" = ?')->execute([$nik]);
            $msg = "Seluruh Development Gap NRP {$nik} berhasil direset.";
        }
        return redirect()->route('impor-data-talenta', ['sheet' => 'developmentgap'])->with('success', $msg);
    }

    /**
     * Sheet 11: Tambah Review Hasil Pengembangan
     */
    public function storeOrUpdateDevelopmentReview(Request $request)
    {
        $this->ensureSuperAdmin();
        $validated = $request->validate([
            'nik' => 'required|exists:employees,nik',
            'period' => 'required|string|max:100',
            'competency' => 'required|string|max:255',
            'previous_level' => 'required|integer|min:0|max:5',
            'current_level' => 'required|integer|min:0|max:5',
            'target_level' => 'required|integer|min:0|max:5',
            'status' => 'nullable|string|max:100',
            'reviewer_notes' => 'nullable|string',
        ]);
        $employee = Employee::where('nik', $validated['nik'])->firstOrFail();
        $nextOrder = ($employee->developmentReviews()->max('order_no') ?? 0) + 1;
        $growth = (int)$validated['current_level'] - (int)$validated['previous_level'];
        $status = $validated['status'] ?: ($growth > 0 ? 'Meningkat' : ($growth === 0 ? 'Stabil' : 'Belum Meningkat'));
        $employee->developmentReviews()->create([
            'order_no' => $nextOrder,
            'period' => $validated['period'],
            'competency' => $validated['competency'],
            'previous_level' => (int)$validated['previous_level'],
            'current_level' => (int)$validated['current_level'],
            'target_level' => (int)$validated['target_level'],
            'growth' => $growth,
            'status' => $status,
            'reviewer_notes' => $validated['reviewer_notes'] ?? null,
        ]);
        return redirect()->route('impor-data-talenta', ['sheet' => 'reviewpengembangan'])
            ->with('success', "Review Pengembangan untuk {$employee->name} ({$employee->nik}) berhasil ditambahkan.");
    }

    public function destroyDevelopmentReview(string $nik, ?int $id = null)
    {
        $this->ensureSuperAdmin();
        $employee = Employee::where('nik', $nik)->firstOrFail();
        if ($id) {
            $employee->developmentReviews()->where('id', $id)->delete();
            $msg = "Data Review Pengembangan berhasil dihapus.";
        } else {
            $employee->developmentReviews()->delete();
            $msg = "Seluruh Review Pengembangan {$employee->name} ({$nik}) berhasil direset.";
        }
        return redirect()->route('impor-data-talenta', ['sheet' => 'reviewpengembangan'])->with('success', $msg);
    }

    /**
     * Sheet 12: Tambah Riwayat Pelatihan
     */
    public function storeOrUpdateTrainingHistory(Request $request)
    {
        $this->ensureSuperAdmin();
        $validated = $request->validate([
            'edit_no' => 'nullable|string|max:50',
            'edit_no' => 'nullable|string|max:50',
            'nik' => 'required|string',
            'training_name' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'training_type' => 'nullable|string|max:100',
            'organizer' => 'nullable|string|max:255',
            'start_date' => 'required|string|max:100',
            'end_date' => 'nullable|string|max:100',
            'duration_hours' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'documentation_file' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $nrp = trim((string) $validated['nik']);
        $karyawan = DB::table('Profile')->where('NRP', $nrp)->first();
        if (!$karyawan) {
            $karyawan = DB::table('karyawan')->where('NRP', $nrp)->first();
        }
        if (!$karyawan) {
            return redirect()->back()->with('error', "Karyawan dengan NRP {$nrp} tidak ditemukan.");
        }

        $docUrl = null;
        if ($request->hasFile('documentation_file')) {
            $file = $request->file('documentation_file');
            $filename = time() . '_' . preg_replace('/[^A-Za-z0-9_\.-]/', '_', $file->getClientOriginalName());
            $dest = public_path('uploads/training');
            if (!is_dir($dest)) {
                @mkdir($dest, 0755, true);
            }
            $file->move($dest, $filename);
            $docUrl = asset('uploads/training/' . $filename);
        }

        $pdo = DB::connection()->getPdo();
        $rpCols = collect(DB::select('PRAGMA table_info("RiwayatPelatihan")'))->pluck('name')->all();
        $empName = $karyawan->{'Nama Lengkap'} ?? '-';
        $catVal = trim((string) ($validated['category'] ?? 'Manajerial')) ?: 'Manajerial';
        $typeVal = trim((string) ($validated['training_type'] ?? 'Offline')) ?: 'Offline';
        $orgVal = trim((string) ($validated['organizer'] ?? '-')) ?: '-';
        $fmtDate = function ($d) {
            $d = trim((string) $d);
            if ($d === '' || $d === '-') return '-';
            try {
                return \Carbon\Carbon::parse($d)->format('d F Y');
            } catch (\Throwable $e) {
                return $d;
            }
        };
        $startVal = $fmtDate($validated['start_date']);
        $endVal = !empty($validated['end_date']) ? $fmtDate($validated['end_date']) : $startVal;
        $durVal = isset($validated['duration_hours']) && $validated['duration_hours'] !== '' ? (string) $validated['duration_hours'] : '0';
        $notesVal = trim((string) ($validated['notes'] ?? '-')) ?: '-';
        $editNo = trim((string) ($validated['edit_no'] ?? ''));

        $colStart = in_array('Tanggal Mulai', $rpCols) ? 'Tanggal Mulai' : 'TanggalMulai';
        $colEnd = in_array('Tanggal Selesai', $rpCols) ? 'Tanggal Selesai' : 'TanggalSelesai';
        $colDur = in_array('Durasi( Jam)', $rpCols) ? 'Durasi( Jam)' : (in_array('Durasi(Jam)', $rpCols) ? 'Durasi(Jam)' : 'Durasi (Jam)');
        $colDoc = in_array('Bukti Dokumentasi URL', $rpCols) ? 'Bukti Dokumentasi URL' : 'BuktiDokumentasiURL';

        if ($editNo !== '') {
            $rowMap = [
                'NRP' => $nrp,
                'Nama Lengkap' => $empName,
                'Nama Pelatihan' => $validated['training_name'],
                'Kategori' => $catVal,
                'Jenis Pelatihan' => $typeVal,
                'Penyelenggara' => $orgVal,
                $colStart => $startVal,
                $colEnd => $endVal,
                $colDur => $durVal,
                'Catatan' => $notesVal,
            ];
            if ($docUrl !== null) {
                $rowMap[$colDoc] = $docUrl;
            }
            $updCols = array_values(array_intersect(array_keys($rowMap), $rpCols));
            $setClause = implode(', ', array_map(fn($c) => "\"{$c}\" = ?", $updCols));
            $stmt = $pdo->prepare("UPDATE \"RiwayatPelatihan\" SET {$setClause} WHERE \"No.\" = ?");
            $params = array_map(fn($c) => $rowMap[$c], $updCols);
            $params[] = $editNo;
            $stmt->execute($params);

            return redirect()->route('impor-data-talenta', ['sheet' => 'riwayatpelatihan'])
                ->with('success', "Riwayat Pelatihan untuk {$empName} ({$nrp}) berhasil diperbarui.");
        }

        $maxNo = (int) (DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "RiwayatPelatihan"')->m ?? 0);
        $rowMap = [
            'No.' => (string) ($maxNo + 1),
            'NRP' => $nrp,
            'Nama Lengkap' => $empName,
            'Nama Pelatihan' => $validated['training_name'],
            'Kategori' => $catVal,
            'Jenis Pelatihan' => $typeVal,
            'Penyelenggara' => $orgVal,
            $colStart => $startVal,
            $colEnd => $endVal,
            $colDur => $durVal,
            'Catatan' => $notesVal,
            $colDoc => $docUrl ?? '-',
        ];
        $insCols = array_values(array_intersect(array_keys($rowMap), $rpCols));
        $quotedCols = implode(', ', array_map(fn($c) => "\"{$c}\"", $insCols));
        $placeholders = implode(', ', array_fill(0, count($insCols), '?'));
        $stmt = $pdo->prepare("INSERT INTO \"RiwayatPelatihan\" ({$quotedCols}) VALUES ({$placeholders})");
        $stmt->execute(array_map(fn($c) => $rowMap[$c], $insCols));

        return redirect()->route('impor-data-talenta', ['sheet' => 'riwayatpelatihan'])
            ->with('success', "Riwayat Pelatihan untuk {$empName} ({$nrp}) berhasil ditambahkan.");
    }

    public function destroyTrainingHistory(string $nik, ?int $id = null)
    {
        $this->ensureSuperAdmin();
        $pdo = DB::connection()->getPdo();
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM "RiwayatPelatihan" WHERE "NRP" = ? AND "No." = ?');
            $stmt->execute([$nik, (string) $id]);
            $msg = "Data Riwayat Pelatihan berhasil dihapus.";
        } else {
            $stmt = $pdo->prepare('DELETE FROM "RiwayatPelatihan" WHERE "NRP" = ?');
            $stmt->execute([$nik]);
            $msg = "Seluruh Riwayat Pelatihan untuk NRP {$nik} berhasil direset.";
        }
        return redirect()->route('impor-data-talenta', ['sheet' => 'riwayatpelatihan'])->with('success', $msg);
    }

    public function storeCertification(Request $request)
    {
        $this->ensureSuperAdmin();
        $validated = $request->validate([
            'edit_rowid' => 'nullable|integer',
            'edit_no' => 'nullable|string|max:50',
            'nik' => 'required|string',
            'name' => 'required|string|max:255',
            'issuer' => 'nullable|string|max:255',
            'obtained_date' => 'required|string|max:50',
            'valid_until' => 'nullable|string|max:50',
            'documentation' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
        ]);

        $nrp = trim((string) $validated['nik']);
        $karyawan = DB::table('Profile')->where('NRP', $nrp)->first();
        if (!$karyawan) {
            $karyawan = DB::table('karyawan')->where('NRP', $nrp)->first();
        }
        if (!$karyawan) {
            return redirect()->back()->with('error', "Karyawan dengan NRP {$nrp} tidak ditemukan.");
        }

        $docUrl = '-';
        if ($request->hasFile('documentation')) {
            $file = $request->file('documentation');
            $filename = time() . '_' . preg_replace('/[^A-Za-z0-9_\.-]/', '_', $file->getClientOriginalName());
            $driveUrl = app(\App\Services\GoogleSheetsSyncService::class)->uploadFileToDrive($file, $filename);
            if (!empty($driveUrl)) {
                $docUrl = $driveUrl;
            } else {
                $dest = public_path('uploads/certifications');
                if (!is_dir($dest)) {
                    @mkdir($dest, 0755, true);
                }
                $file->move($dest, $filename);
                $docUrl = '/uploads/certifications/' . $filename;
            }
        }

        $fmtDate = function ($d) {
            $d = trim((string) $d);
            if ($d === '' || $d === '-') return '-';
            try {
                return \Carbon\Carbon::parse($d)->format('d F Y');
            } catch (\Throwable $e) {
                return $d;
            }
        };
        $obtainedFormatted = $fmtDate($validated['obtained_date']);
        $validFormatted = !empty($validated['valid_until']) ? $fmtDate($validated['valid_until']) : '-';

        $pdo = DB::connection()->getPdo();
        $editRowId = !empty($validated['edit_rowid']) ? (int) $validated['edit_rowid'] : null;
        $editNo = trim((string) $request->input('edit_no', ''));
        $empName = $karyawan->{'Nama Lengkap'} ?? '-';
        $issuerVal = trim((string) ($validated['issuer'] ?? '-')) ?: '-';

        if ($editRowId !== null) {
            if ($docUrl !== '-') {
                $stmt = $pdo->prepare('UPDATE "Sertifikasi" SET "NRP" = ?, "Nama Lengkap" = ?, "Divisi" = ?, "Departemen" = ?, "Seksi" = ?, "Jabatan" = ?, "Nama Sertifikasi" = ?, "Lembaga Penyelenggara" = ?, "Diperoleh" = ?, "Tanggal Berakhir" = ?, "Bukti Sertifikat URL" = ? WHERE rowid = ?');
                $stmt->execute([$nrp, $empName, $karyawan->Divisi ?? '-', $karyawan->Departemen ?? '-', $karyawan->Seksi ?? '-', $karyawan->Jabatan ?? '-', $validated['name'], $issuerVal, $obtainedFormatted, $validFormatted, $docUrl, $editRowId]);
            } else {
                $stmt = $pdo->prepare('UPDATE "Sertifikasi" SET "NRP" = ?, "Nama Lengkap" = ?, "Divisi" = ?, "Departemen" = ?, "Seksi" = ?, "Jabatan" = ?, "Nama Sertifikasi" = ?, "Lembaga Penyelenggara" = ?, "Diperoleh" = ?, "Tanggal Berakhir" = ? WHERE rowid = ?');
                $stmt->execute([$nrp, $empName, $karyawan->Divisi ?? '-', $karyawan->Departemen ?? '-', $karyawan->Seksi ?? '-', $karyawan->Jabatan ?? '-', $validated['name'], $issuerVal, $obtainedFormatted, $validFormatted, $editRowId]);
            }
            return redirect()->route('impor-data-talenta', ['sheet' => 'sertifikasi'])
                ->with('success', "Sertifikasi {$validated['name']} untuk {$empName} ({$nrp}) berhasil diperbarui.");
        }

        if ($editNo !== '') {
            if ($docUrl !== '-') {
                $stmt = $pdo->prepare('UPDATE "Sertifikasi" SET "NRP" = ?, "Nama Lengkap" = ?, "Nama Sertifikasi" = ?, "Lembaga Penyelenggara" = ?, "Diperoleh" = ?, "Tanggal Berakhir" = ?, "Bukti Sertifikat URL" = ? WHERE "No." = ?');
                $stmt->execute([$nrp, $empName, $validated['name'], $issuerVal, $obtainedFormatted, $validFormatted, $docUrl, $editNo]);
            } else {
                $stmt = $pdo->prepare('UPDATE "Sertifikasi" SET "NRP" = ?, "Nama Lengkap" = ?, "Nama Sertifikasi" = ?, "Lembaga Penyelenggara" = ?, "Diperoleh" = ?, "Tanggal Berakhir" = ? WHERE "No." = ?');
                $stmt->execute([$nrp, $empName, $validated['name'], $issuerVal, $obtainedFormatted, $validFormatted, $editNo]);
            }
            return redirect()->route('impor-data-talenta', ['sheet' => 'sertifikasi'])
                ->with('success', "Sertifikasi {$validated['name']} untuk {$empName} ({$nrp}) berhasil diperbarui.");
        }

        $maxNo = (int) (DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "Sertifikasi"')->m ?? 0);
        $stmt = $pdo->prepare('INSERT INTO "Sertifikasi" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Nama Sertifikasi", "Lembaga Penyelenggara", "Diperoleh", "Tanggal Berakhir", "Bukti Sertifikat URL") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            (string) ($maxNo + 1),
            $nrp,
            $empName,
            $karyawan->Divisi ?? '-',
            $karyawan->Departemen ?? '-',
            $karyawan->Seksi ?? '-',
            $karyawan->Jabatan ?? '-',
            $validated['name'],
            $issuerVal,
            $obtainedFormatted,
            $validFormatted,
            $docUrl,
        ]);

        return redirect()->route('impor-data-talenta', ['sheet' => 'sertifikasi'])
            ->with('success', "Sertifikasi {$validated['name']} untuk {$karyawan->{'Nama Lengkap'}} ({$nrp}) berhasil ditambahkan.");
    }

    public function updateCertification(Request $request, int $id)
    {
        $this->ensureSuperAdmin();
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'obtained_date' => 'nullable|string|max:100',
            'valid_until' => 'nullable|string|max:100',
            'issuer' => 'nullable|string|max:255',
        ]);

        $fmtDate = function ($d) {
            $d = trim((string) $d);
            if ($d === '' || $d === '-') return '-';
            try {
                return \Carbon\Carbon::parse($d)->format('d F Y');
            } catch (\Throwable $e) {
                return $d;
            }
        };
        $obtainedFormatted = !empty($validated['obtained_date']) ? $fmtDate($validated['obtained_date']) : '-';
        $validFormatted = !empty($validated['valid_until']) ? $fmtDate($validated['valid_until']) : '-';
        $issuerVal = trim((string) ($validated['issuer'] ?? '-')) ?: '-';

        $pdo = DB::connection()->getPdo();
        $stmt = $pdo->prepare('UPDATE "Sertifikasi" SET "Nama Sertifikasi" = ?, "Lembaga Penyelenggara" = ?, "Diperoleh" = ?, "Tanggal Berakhir" = ? WHERE "No." = ?');
        $stmt->execute([$validated['name'], $issuerVal, $obtainedFormatted, $validFormatted, (string) $id]);

        return redirect()->route('impor-data-talenta', ['sheet' => 'sertifikasi'])
            ->with('success', 'Data sertifikasi berhasil diperbarui.');
    }

    public function destroyCertification(int $id)
    {
        $this->ensureSuperAdmin();
        $pdo = DB::connection()->getPdo();
        $stmt = $pdo->prepare('DELETE FROM "Sertifikasi" WHERE "No." = ?');
        $stmt->execute([(string) $id]);

        return redirect()->route('impor-data-talenta', ['sheet' => 'sertifikasi'])
            ->with('success', 'Data sertifikasi berhasil dihapus.');
    }

    public function destroySheetData(string $sheet)
    {
        $this->ensureSuperAdmin();

        DB::transaction(function () use ($sheet) {
            switch ($sheet) {
                case 'riwayatkarier':
                    CareerHistory::query()->delete();
                    break;
                case 'performance':
                    PerformanceAppraisal::query()->delete();
                    Employee::query()->update([
                        'performance_current' => null,
                        'performance_fy24' => null,
                        'performance_fy25' => null,
                        'performance_fy26' => null,
                    ]);
                    break;
                case 'potass':
                    TalentAssessment::query()->delete();
                    Employee::query()->update([
                        'potass_current' => null,
                        'potass_score_last' => null,
                        'potass_score_prev' => null,
                    ]);
                    break;
                case 'flyingrisk':
                    Employee::query()->update([
                        'flying_risk' => null,
                        'flying_risk_score' => null,
                        'flying_risk_reason' => null,
                        'flying_risk_interpretation' => null,
                    ]);
                    break;
                case 'proyeksikarir':
                    CareerPlan::query()->delete();
                    Employee::query()->update([
                        'next_possible_position' => null,
                        'career_projection' => null,
                        'readiness_level' => null,
                        'retirement_year' => null,
                        'recommended_career_path' => null,
                    ]);
                    break;
                case 'rencanajob':
                    JobClassPlan::query()->delete();
                    break;
                case 'statussuksesi':
                    SuccessionPosition::query()->delete();
                    SuccessionCandidate::query()->delete();
                    break;
                case 'developmentgap':
                    CompetencyGap::query()->delete();
                    break;
                case 'idp':
                    IdpActionPlan::query()->delete();
                    break;
                case 'reviewpengembangan':
                    DevelopmentReview::query()->delete();
                    break;
                case 'riwayatpelatihan':
                    TrainingHistory::query()->delete();
                    break;
                case 'sertifikasi':
                    Certification::query()->delete();
                    break;
            }
        });

        return redirect()->route('impor-data-talenta', ['sheet' => $sheet])
            ->with('success', 'Seluruh data pada sheet ini berhasil dihapus.');
    }

    public function saveSystemSettings(Request $request)
    {
        if (!Auth::check() || !Auth::user()->isSuperAdmin()) {
            abort(403, 'Akses khusus Super Admin.');
        }

        $validated = $request->validate([
            'db_mode' => 'required|in:sqlite,google_sheets',
            'spreadsheet_id' => 'nullable|string|max:500',
            'drive_folder_id' => 'nullable|string|max:500',
            'apps_script_url' => 'nullable|string|max:500',
        ]);

        // Ekstrak ID otomatis jika user menempelkan link lengkap Google Sheets / Drive
        $rawSheet = trim((string) ($validated['spreadsheet_id'] ?? ''));
        if (preg_match('/\/spreadsheets\/d\/([a-zA-Z0-9_-]+)/', $rawSheet, $m)) {
            $rawSheet = $m[1];
        }
        $validated['spreadsheet_id'] = $rawSheet;

        $rawDrive = trim((string) ($validated['drive_folder_id'] ?? ''));
        if (preg_match('/\/folders\/([a-zA-Z0-9_-]+)/', $rawDrive, $m)) {
            $rawDrive = $m[1];
        }
        $validated['drive_folder_id'] = $rawDrive;
        $validated['apps_script_url'] = trim((string) ($validated['apps_script_url'] ?? ''));

        $dir = storage_path('app');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        file_put_contents(
            storage_path('app/system_settings.json'),
            json_encode($validated, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );

        return redirect()->back()->with('success', 'Pengaturan Sistem berhasil disimpan dan langsung aktif.');
    }

    public function syncAllToGoogleSheets()
    {
        if (!Auth::check() || !Auth::user()->isSuperAdmin()) {
            abort(403, 'Akses khusus Super Admin.');
        }
        $res = app(\App\Services\GoogleSheetsSyncService::class)->syncAllSheets();
        return redirect()->back()->with($res['success'] ? 'success' : 'error', $res['message']);
    }

    /**
     * Hapus Seluruh Data Karyawan (Super Admin Only)
     * Menghapus seluruh data master karyawan beserta seluruh data 5 sheet mentah dan seluruh modul terkait (Data Karyawan, IDP, Suksesi, dll.)
     */
    public function destroyAllEmployees(Request $request)
    {
        $this->ensureSuperAdmin();

        $totalEmployees = DB::table('Profile')->count();

        if ($totalEmployees === 0) {
            return redirect()->route('impor-data-talenta')
                ->with('warning', 'Tidak ada data karyawan yang tersimpan untuk dihapus.');
        }

        try {
            DB::transaction(function () {
                // 1. Bersihkan file dokumentasi pelatihan & sertifikasi jika tersimpan di disk lokal
                $trainings = TrainingHistory::whereNotNull('documentation')->get();
                foreach ($trainings as $tr) {
                    if ($tr->documentation && !str_starts_with($tr->documentation, 'http') && file_exists(public_path($tr->documentation))) {
                        @unlink(public_path($tr->documentation));
                    }
                }

                $certs = Certification::whereNotNull('documentation')->get();
                foreach ($certs as $cert) {
                    if ($cert->documentation && !str_starts_with($cert->documentation, 'http') && file_exists(public_path($cert->documentation))) {
                        @unlink(public_path($cert->documentation));
                    }
                }

                // Bersihkan custom avatars jika ada di public/uploads/avatars
                $customAvatars = Employee::where('avatar', 'like', '/uploads/avatars/%')->pluck('avatar');
                foreach ($customAvatars as $avatarPath) {
                    if (file_exists(public_path($avatarPath))) {
                        @unlink(public_path($avatarPath));
                    }
                }

                // 2. Hapus seluruh data tabel anak secara berurutan agar bersih dan aman dari foreign key constraint
                PerformanceAppraisal::query()->delete();
                CareerHistory::query()->delete();
                TalentAssessment::query()->delete();
                KeyStrength::query()->delete();
                CareerPlan::query()->delete();
                JobClassPlan::query()->delete();
                SuccessionCandidate::query()->delete();
                SuccessionPosition::query()->delete();
                CompetencyGap::query()->delete();
                IdpActionPlan::query()->delete();
                DevelopmentReview::query()->delete();
                TrainingHistory::query()->delete();
                Certification::query()->delete();

                // 3. Hapus seluruh data master Employee
                Employee::query()->delete();
            });

            return redirect()->route('impor-data-talenta')
                ->with('success', "Seluruh data karyawan ({$totalEmployees} orang) beserta seluruh data mentah dan modul terkait berhasil dihapus dari sistem.");
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('impor-data-talenta')
                ->with('error', 'Gagal menghapus seluruh data karyawan: ' . $e->getMessage());
        }
    }

    public function storeStrength(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'nik' => 'required|string|max:50',
            'orig_no' => 'nullable|string|max:50',
            'strength_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'validation_source' => 'nullable|string|max:255',
            'doc_url' => 'nullable|string|max:500',
        ]);

        $nrp = trim($validated['nik']);
        $karyawan = DB::table('Profile')->where('NRP', $nrp)->first();
        if (!$karyawan) {
            return redirect()->back()->with('error', "Karyawan dengan NRP {$nrp} tidak ditemukan di Profile.");
        }

        $pdo = DB::connection()->getPdo();
        $origNo = trim((string) ($validated['orig_no'] ?? ''));
        $descVal = trim((string) ($validated['description'] ?? '-')) ?: '-';
        $srcVal = trim((string) ($validated['validation_source'] ?? '-')) ?: '-';
        $docVal = trim((string) ($validated['doc_url'] ?? '-')) ?: '-';

        if ($origNo !== '') {
            $stmt = $pdo->prepare('UPDATE "KekuatanUtama" SET "Nama Lengkap" = ?, "Divisi" = ?, "Departemen" = ?, "Seksi" = ?, "Nama Kekuatan" = ?, "Deskripsi Singkat" = ?, "Sumber Validasi" = ?, "Dokumentasi URL" = ? WHERE "NRP" = ? AND "No." = ?');
            $stmt->execute([
                $karyawan->{'Nama Lengkap'} ?? '-',
                $karyawan->Divisi ?? '-',
                $karyawan->Departemen ?? '-',
                $karyawan->Seksi ?? '-',
                trim($validated['strength_name']),
                $descVal,
                $srcVal,
                $docVal,
                $nrp,
                $origNo,
            ]);
            return redirect()->route('impor-data-talenta', ['sheet' => 'strength'])
                ->with('success', 'Data Strength berhasil diperbarui.');
        }

        $maxNo = (int) (DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "KekuatanUtama"')->m ?? 0);
        $stmt = $pdo->prepare('INSERT INTO "KekuatanUtama" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Nama Kekuatan", "Deskripsi Singkat", "Sumber Validasi", "Dokumentasi URL") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            (string) ($maxNo + 1),
            $nrp,
            $karyawan->{'Nama Lengkap'} ?? '-',
            $karyawan->Divisi ?? '-',
            $karyawan->Departemen ?? '-',
            $karyawan->Seksi ?? '-',
            trim($validated['strength_name']),
            $descVal,
            $srcVal,
            $docVal,
        ]);

        return redirect()->route('impor-data-talenta', ['sheet' => 'strength'])
            ->with('success', 'Data Strength berhasil ditambahkan.');
    }

    public function destroyStrength(string $nik, ?int $id = null)
    {
        $this->ensureSuperAdmin();

        $pdo = DB::connection()->getPdo();
        if ($id !== null) {
            $stmt = $pdo->prepare('DELETE FROM "KekuatanUtama" WHERE "NRP" = ? AND "No." = ?');
            $stmt->execute([$nik, (string) $id]);
            $msg = 'Baris data Strength berhasil dihapus.';
        } else {
            $stmt = $pdo->prepare('DELETE FROM "KekuatanUtama" WHERE "NRP" = ?');
            $stmt->execute([$nik]);
            $msg = "Data Strength untuk NRP {$nik} berhasil dihapus.";
        }

        return redirect()->route('impor-data-talenta', ['sheet' => 'strength'])
            ->with('success', $msg);
    }

    private function ensureSuperAdmin(): void
    {
        if (!Auth::check() || (!Auth::user()->isSuperAdmin() && !Auth::user()->isHrAdmin())) {
            abort(403, 'Akses terbatas untuk Administrator.');
        }
    }
}
