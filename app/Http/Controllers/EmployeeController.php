<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\CareerHistory;
use App\Models\JobClassPlan;
use App\Models\SuccessionPosition;
use App\Models\KeyStrength;
use App\Models\TalentAssessment;
use App\Models\SuccessionCandidate;
use App\Models\CompetencyGap;
use App\Models\IdpActionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Services\EmployeeExcelService;
use App\Services\TalentCalculatorService;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EmployeeController extends Controller
{
    private function applyDivisionHeadScope($query)
    {
        if (Auth::check() && Auth::user()->isDivisionHead()) {
            $dept = trim((string)(Auth::user()->department ?? ''));
            $div = trim((string)(Auth::user()->division ?? ''));
            if ($dept !== '') {
                $query->whereRaw('LOWER(TRIM(department)) = ?', [strtolower($dept)]);
            } elseif ($div !== '') {
                $query->where('department', 'like', "%{$div}%");
            } else {
                $query->whereRaw('1 = 0');
            }
        }
        return $query;
    }

    /**
     * Display executive dashboard overview (Dashboard Karyawan).
     */
    public function index(Request $request)
    {
        $baseQuery = \Illuminate\Support\Facades\DB::table('karyawan');

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isDivisionHead()) {
            $div = \Illuminate\Support\Facades\Auth::user()->division;
            if (!empty($div)) {
                $baseQuery->where('Divisi', $div);
            }
        }

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'talent_pool' => (clone $baseQuery)->where('Status Talent Pool', 'YA')->count(),
            'high_risk' => (clone $baseQuery)->whereIn('Kategori Flyingrisk', ['HIGH', 'High Risk'])->count(),
            'medium_risk' => (clone $baseQuery)->whereIn('Kategori Flyingrisk', ['MEDIUM', 'MODERATE', 'Moderate Risk'])->count(),
        ];

        // Hitung distribusi seluruh karyawan di 16 HAV Box
        $havBoxCounts = array_fill(1, 16, 0);
        $allHav = (clone $baseQuery)->select('Posisi HAV 16 Box')->get();
        foreach ($allHav as $row) {
            $pos = $row->{'Posisi HAV 16 Box'} ?? '';
            if (!empty($pos)) {
                $boxNum = (int) str_replace('Box ', '', $pos);
                if ($boxNum >= 1 && $boxNum <= 16) {
                    $havBoxCounts[$boxNum]++;
                }
            }
        }
        $havMatrixMap = TalentCalculatorService::getHavMatrixMap();

        $stats['potential_candidate'] = $havBoxCounts[4] ?? 0;
        $stats['future_star'] = ($havBoxCounts[2] ?? 0) + ($havBoxCounts[3] ?? 0);
        $stats['star'] = $havBoxCounts[1] ?? 0;

        // 5 Karyawan terbaru untuk pratinjau ringkas di MAP-IN_Jalantakdir
        $recentEmployees = (clone $baseQuery)->orderByDesc('rowid')->take(5)->get()->map(function ($p) {
            $snap = $this->computeLiveHavSnapshot((string)($p->NRP ?? ''), $p);
            return (object) [
                'id' => $p->NRP ?? $p->{'No.'} ?? 0,
                'nik' => $p->NRP ?? '-',
                'name' => $p->{'Nama Lengkap'} ?? '-',
                'division' => $p->Divisi ?? '-',
                'department' => $p->Departemen ?? '-',
                'section' => $p->Seksi ?? '-',
                'position' => $p->Jabatan ?? '-',
                'current_job_class' => $p->{'Job Class'} ?? '-',
                'current_grade' => $p->Grade ?? '-',
                'grade' => $p->Grade ?? '-',
                'education' => $p->Pendidikan ?? '-',
                'age' => $p->Usia ?? '-',
                'tenure_years' => $p->{'Masa Kerja'} ?? '-',
                'grade_since' => $p->{'Grade Sejak'} ?? '-',
                'position_since' => $p->{'Jabatan Sejak'} ?? '-',
                'photo_url' => $p->{'Foto URL'} ?? null,
                'performance_current' => $snap['performance_current'],
                'potass_score_last' => $snap['potass_score_last'],
                'potass_current' => $snap['potass_current'],
                'talent_pool_status' => $snap['talent_pool_status'],
                'flying_risk' => $p->{'Kategori Flyingrisk'} ?? '-',
                'flying_risk_badge_class' => match(true) {
                    str_contains(strtolower((string)($p->{'Kategori Flyingrisk'} ?? '')), 'high') => 'badge-red',
                    str_contains(strtolower((string)($p->{'Kategori Flyingrisk'} ?? '')), 'moderate'),
                    str_contains(strtolower((string)($p->{'Kategori Flyingrisk'} ?? '')), 'medium') => 'badge-orange',
                    str_contains(strtolower((string)($p->{'Kategori Flyingrisk'} ?? '')), 'low') => 'badge-green',
                    default => 'badge-blue',
                },
                'flying_risk_formatted' => $p->{'Kategori Flyingrisk'} ?? '-',
                'hav_box_current' => $snap['hav_box_current'],
                'hav_box_category' => $snap['hav_box_category'],
            ];
        });

        // Recalculate dashboard stats & HAV box counts from live C1 & C6
        $allEmpsForStats = (clone $baseQuery)->get();
        $havBoxCounts = array_fill(1, 16, 0);
        $tpCount = 0;
        foreach ($allEmpsForStats as $empRow) {
            $snap = $this->computeLiveHavSnapshot((string)($empRow->NRP ?? ''), $empRow);
            if ($snap['talent_pool_status'] === 'YA') {
                $tpCount++;
            }
            if ($snap['box_number'] >= 1 && $snap['box_number'] <= 16) {
                $havBoxCounts[$snap['box_number']]++;
            }
        }
        $stats['talent_pool'] = $tpCount;
        $stats['potential_candidate'] = ($havBoxCounts[4] ?? 0) + ($havBoxCounts[5] ?? 0) + ($havBoxCounts[6] ?? 0) + ($havBoxCounts[7] ?? 0) + ($havBoxCounts[8] ?? 0) + ($havBoxCounts[9] ?? 0);
        $stats['future_star'] = ($havBoxCounts[2] ?? 0) + ($havBoxCounts[3] ?? 0);
        $stats['star'] = $havBoxCounts[1] ?? 0;

        return view('karyawan.index', compact('stats', 'havBoxCounts', 'havMatrixMap', 'recentEmployees'));
    }

    private function computeLiveHavSnapshot(string $nrp, object $p): array
    {
        $perfRow = \Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nrp)->first();
        $p24 = $perfRow->{'2024'} ?? ($p->{'2024'} ?? '-');
        $p25 = $perfRow->{'2025'} ?? ($p->{'2025'} ?? '-');
        $p26 = $perfRow->{'2026'} ?? ($p->{'2026'} ?? '-');

        $latestPerf = '-';
        foreach ([$p26, $p25, $p24] as $r) {
            if (!empty($r) && $r !== '-') {
                $latestPerf = $r;
                break;
            }
        }

        $ptsMap = ['S' => 3.0, 'AS' => 2.5, 'A' => 2.0, 'B+' => 1.5, 'B' => 1.0, 'C' => 0.5, 'K' => 0.0];
        $totalPts = ($ptsMap[strtoupper(trim((string)$p24))] ?? 0)
                  + ($ptsMap[strtoupper(trim((string)$p25))] ?? 0)
                  + ($ptsMap[strtoupper(trim((string)$p26))] ?? 0);
        $perfCol = $totalPts >= 7.5 ? 'C3' : ($totalPts >= 5.5 ? 'C2' : ($totalPts >= 3.0 ? 'C1' : 'C0'));

        $potassRows = \Illuminate\Support\Facades\DB::table('Potass')->where('NRP', $nrp)->get()->sortBy(function ($r) {
            $ts = strtotime((string)($r->{'Tanggal / Periode Asesmen'} ?? ''));
            return $ts ?: 0;
        })->values();

        $potassLast = $potassRows->isNotEmpty() ? $potassRows->last() : null;
        $potassScoreStr = $potassLast ? (string)($potassLast->{'Skor POTASS (%)'} ?? '-') : (string)($p->{'Skor POTASS (%)'} ?? '-');
        $potassScoreNum = (float) preg_replace('/[^0-9.]/', '', $potassScoreStr);
        $potassCat = $potassLast ? (string)($potassLast->Kategori ?? '-') : (string)($p->{'Kategori Potass'} ?? '-');
        $potassRow = $potassScoreNum >= 80 ? 'R3' : ($potassScoreNum >= 60 ? 'R2' : ($potassScoreNum >= 50 ? 'R1' : 'R0'));

        $hav = TalentCalculatorService::calculateHavBox($potassRow, $perfCol);
        $boxNum = (int)($hav['box_number'] ?? 0);
        $boxStr = $boxNum > 0 ? ('Box ' . $boxNum) : '-';
        $boxCat = $hav['category'] ?? '-';
        $tp = $hav['talent_pool'] ?? 'TIDAK';

        // Sync to karyawan & HAV16Box
        try {
            $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
            $stmtK = $pdo->prepare('UPDATE "karyawan" SET "Performance Terakhir" = ?, "Skor POTASS (%)" = ?, "Potass Terakhir" = ?, "Posisi HAV 16 Box" = ?, "Label / Kategori Box" = ?, "Status Talent Pool" = ? WHERE "NRP" = ?');
            $stmtK->execute([
                $latestPerf,
                $potassScoreStr,
                $potassScoreStr !== '-' ? ($potassScoreStr . ' (' . $potassCat . ')') : '-',
                $boxStr,
                $boxCat,
                $tp,
                $nrp,
            ]);

            $havExists = \Illuminate\Support\Facades\DB::table('HAV16Box')->where('NRP', $nrp)->exists();
            if ($havExists) {
                $stmtH = $pdo->prepare('UPDATE "HAV16Box" SET "Performance Terakhir" = ?, "Potass Terakhir" = ?, "Status Talent Pool" = ?, "Posisi HAV 16 Box" = ?, "Label / Kategori Box" = ? WHERE "NRP" = ?');
                $stmtH->execute([$latestPerf, $potassScoreStr, $tp, $boxStr, $boxCat, $nrp]);
            } else {
                $nextNo = \Illuminate\Support\Facades\DB::table('HAV16Box')->count() + 1;
                $stmtH = $pdo->prepare('INSERT INTO "HAV16Box" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Performance Terakhir", "Potass Terakhir", "Status Talent Pool", "Posisi HAV 16 Box", "Label / Kategori Box") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmtH->execute([
                    (string)$nextNo,
                    $nrp,
                    $p->{'Nama Lengkap'} ?? '-',
                    $p->Divisi ?? '-',
                    $p->Departemen ?? '-',
                    $p->Seksi ?? '-',
                    $p->Jabatan ?? '-',
                    $latestPerf,
                    $potassScoreStr,
                    $tp,
                    $boxStr,
                    $boxCat,
                ]);
            }
        } catch (\Throwable $e) {
            // ignore sync errors on read
        }

        return [
            'performance_current' => $latestPerf,
            'potass_score_last' => $potassScoreStr,
            'potass_current' => $potassScoreStr !== '-' ? ($potassScoreStr . ' (' . $potassCat . ')') : '-',
            'talent_pool_status' => $tp,
            'hav_box_current' => $boxStr,
            'hav_box_category' => $boxCat,
            'box_number' => $boxNum,
        ];
    }

    /**
     * Display the Master Employee Data page (Data Karyawan) with Search, Filters, and CRUD Modals.
     */
    public function dataKaryawan(Request $request)
    {
        $query = \Illuminate\Support\Facades\DB::table('karyawan');

        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isDivisionHead()) {
            $div = \Illuminate\Support\Facades\Auth::user()->division;
            if (!empty($div)) {
                $query->where('Divisi', $div);
            }
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('NRP', 'like', "%{$search}%")
                  ->orWhere('Nama Lengkap', 'like', "%{$search}%")
                  ->orWhere('Jabatan', 'like', "%{$search}%")
                  ->orWhere('Departemen', 'like', "%{$search}%");
            });
        }

        if ($dept = $request->input('department')) {
            $query->where('Departemen', $dept);
        }

        if ($havBox = $request->input('hav_box')) {
            $query->where('Posisi HAV 16 Box', $havBox);
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $paginator = $query->paginate($perPage)->withQueryString();
        $paginator->getCollection()->transform(function ($p) {
            $snap = $this->computeLiveHavSnapshot((string)($p->NRP ?? ''), $p);
            return (object) [
                'id' => $p->NRP ?? $p->{'No.'} ?? 0,
                'nik' => $p->NRP ?? '-',
                'name' => $p->{'Nama Lengkap'} ?? '-',
                'division' => $p->Divisi ?? '-',
                'department' => $p->Departemen ?? '-',
                'section' => $p->Seksi ?? '-',
                'position' => $p->Jabatan ?? '-',
                'current_job_class' => $p->{'Job Class'} ?? '-',
                'current_grade' => $p->Grade ?? '-',
                'grade' => $p->Grade ?? '-',
                'education' => $p->Pendidikan ?? '-',
                'age' => $p->Usia ?? '-',
                'tenure_years' => $p->{'Masa Kerja'} ?? '-',
                'grade_since' => $p->{'Grade Sejak'} ?? '-',
                'position_since' => $p->{'Jabatan Sejak'} ?? '-',
                'photo_url' => $p->{'Foto URL'} ?? null,
                'performance_current' => $snap['performance_current'],
                'potass_score_last' => $snap['potass_score_last'],
                'potass_current' => $snap['potass_current'],
                'talent_pool_status' => $snap['talent_pool_status'],
                'flying_risk' => $p->{'Kategori Flyingrisk'} ?? '-',
                'flying_risk_badge_class' => match(true) {
                    str_contains(strtolower((string)($p->{'Kategori Flyingrisk'} ?? '')), 'high') => 'badge-red',
                    str_contains(strtolower((string)($p->{'Kategori Flyingrisk'} ?? '')), 'moderate'),
                    str_contains(strtolower((string)($p->{'Kategori Flyingrisk'} ?? '')), 'medium') => 'badge-orange',
                    str_contains(strtolower((string)($p->{'Kategori Flyingrisk'} ?? '')), 'low') => 'badge-green',
                    default => 'badge-blue',
                },
                'flying_risk_formatted' => $p->{'Kategori Flyingrisk'} ?? '-',
                'hav_box_current' => $snap['hav_box_current'],
                'hav_box_category' => $snap['hav_box_category'],
            ];
        });
        $employees = $paginator;

        $departments = \Illuminate\Support\Facades\DB::table('karyawan')
            ->select('Departemen')
            ->distinct()
            ->whereNotNull('Departemen')
            ->pluck('Departemen');

        $stats = [
            'total' => \Illuminate\Support\Facades\DB::table('karyawan')->count(),
            'talent_pool' => \Illuminate\Support\Facades\DB::table('karyawan')->where('Status Talent Pool', 'YA')->count(),
            'high_risk' => \Illuminate\Support\Facades\DB::table('karyawan')->whereIn('Kategori Flyingrisk', ['HIGH', 'High Risk'])->count(),
            'medium_risk' => \Illuminate\Support\Facades\DB::table('karyawan')->whereIn('Kategori Flyingrisk', ['MEDIUM', 'MODERATE', 'Moderate Risk'])->count(),
        ];

        $havBoxCounts = array_fill(1, 16, 0);
        foreach (\Illuminate\Support\Facades\DB::table('karyawan')->select('Posisi HAV 16 Box')->get() as $row) {
            $pos = $row->{'Posisi HAV 16 Box'} ?? '';
            if (!empty($pos)) {
                $boxNum = (int) str_replace('Box ', '', $pos);
                if ($boxNum >= 1 && $boxNum <= 16) {
                    $havBoxCounts[$boxNum]++;
                }
            }
        }

        $stats['potential_candidate'] = $havBoxCounts[4] ?? 0;
        $stats['future_star'] = ($havBoxCounts[2] ?? 0) + ($havBoxCounts[3] ?? 0);
        $stats['star'] = $havBoxCounts[1] ?? 0;

        return view('karyawan.data-karyawan', compact('employees', 'departments', 'stats', 'havBoxCounts'));
    }

    /**
     * Handle NIK search submission from sidebar or search form.
     */
    public function search(Request $request)
    {
        $nik = trim($request->input('nik', ''));
        $currentTab = $request->input('tab', 'profil-individu');

        if (empty($nik)) {
            return redirect()->back()->with('error', 'Masukkan NRP untuk melakukan pencarian.');
        }

        // Exact NIK match
        $employee = Employee::where('nik', $nik)->first();

        // If not found by exact NIK, check partial NIK or Name
        if (!$employee) {
            $employee = Employee::where('nik', 'like', "%{$nik}%")
                ->orWhere('name', 'like', "%{$nik}%")
                ->first();
        }

        if (!$employee) {
            return redirect()->back()->with('error', "Karyawan dengan NRP \"{$nik}\" tidak ditemukan.");
        }

        return redirect()->route('karyawan.show', ['nik' => $employee->nik, 'tab' => $currentTab]);
    }

    /**
     * API for live NIK autocomplete / suggestion dropdown in sidebar.
     */
    public function apiSearch(Request $request)
    {
        $query = trim($request->input('query', ''));

        if (strlen($query) === 0) {
            $employees = Employee::select('id', 'nik', 'name', 'position', 'department', 'avatar')
                ->limit(6)
                ->get();
        } else {
            $employees = Employee::select('id', 'nik', 'name', 'position', 'department', 'avatar')
                ->where('nik', 'like', "%{$query}%")
                ->orWhere('name', 'like', "%{$query}%")
                ->limit(6)
                ->get();
        }

        return response()->json($employees);
    }

    /**
     * Display the specified employee profile with the active tab.
     */
    public function show(string $nik, string $tab = 'profil-individu')
    {
        // Redirect legacy tab route slugs to new official slugs
        if ($tab === 'career-plan') {
            return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'individual-careerplan']);
        }
        if ($tab === 'idp') {
            return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'individual-developmentplan']);
        }

        $validTabs = [
            'profil-individu',
            'riwayat-karir',
            'talent-snapshot',
            'individual-careerplan',
            'career-plan',
            'status-suksesi',
            'development-gap',
            'individual-developmentplan',
            'idp',
            'review-pengembangan',
            'riwayat-pelatihan',
        ];

        if (!in_array($tab, $validTabs)) {
            $tab = 'profil-individu';
        }

        $row = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first()
            ?? \Illuminate\Support\Facades\DB::table('Profile')->where('NRP', $nik)->first();

        if (!$row) {
            abort(404, 'Data karyawan dengan NRP ' . $nik . ' tidak ditemukan.');
        }

        $employee = (object) [
            'id' => $row->NRP ?? 0,
            'nik' => $row->NRP ?? '-',
            'nrp' => $row->NRP ?? '-',
            'name' => $row->{'Nama Lengkap'} ?? '-',
            'division' => $row->Divisi ?? '-',
            'department' => $row->Departemen ?? '-',
            'section' => $row->Seksi ?? '-',
            'position' => $row->Jabatan ?? '-',
            'education' => $row->Pendidikan ?? '-',
            'current_job_class' => $row->{'Job Class'} ?? '-',
            'current_grade' => $row->Grade ?? '-',
            'age' => $row->Usia ?? '-',
            'tenure_years' => $row->{'Masa Kerja'} ?? '-',
            'grade_since' => $row->{'Grade Sejak'} ?? '-',
            'position_since' => $row->{'Jabatan Sejak'} ?? '-',
            'photo_url' => $row->{'Foto URL'} ?? null,
            'avatar' => (function () use ($row) {
                $raw = trim((string) ($row->{'Foto URL'} ?? ''));
                if ($raw === '' || $raw === '-') {
                    return '/images/avatar-budi.png';
                }
                if (preg_match('#drive\.google\.com/file/d/([a-zA-Z0-9_-]+)#', $raw, $m) || preg_match('#drive\.google\.com/open\?id=([a-zA-Z0-9_-]+)#', $raw, $m)) {
                    return 'https://drive.google.com/thumbnail?id=' . $m[1] . '&sz=w400';
                }
                return $raw;
            })(),
            'talent_pool_status' => (function () use ($nik, $row) {
                $p24 = \Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nik)->value('2024') ?? ($row->{'2024'} ?? '-');
                $p25 = \Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nik)->value('2025') ?? ($row->{'2025'} ?? '-');
                $p26 = \Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nik)->value('2026') ?? ($row->{'2026'} ?? '-');
                $ptsMap = ['S' => 3.0, 'AS' => 2.5, 'A' => 2.0, 'B+' => 1.5, 'B' => 1.0, 'C' => 0.5, 'K' => 0.0];
                $totalPts = ($ptsMap[strtoupper(trim((string)$p24))] ?? 0) + ($ptsMap[strtoupper(trim((string)$p25))] ?? 0) + ($ptsMap[strtoupper(trim((string)$p26))] ?? 0);
                $perfCol = $totalPts >= 7.5 ? 'C3' : ($totalPts >= 5.5 ? 'C2' : ($totalPts >= 3.0 ? 'C1' : 'C0'));
                $potassRows = \Illuminate\Support\Facades\DB::table('Potass')->where('NRP', $nik)->get()->sortBy(function ($r) {
                    $ts = strtotime((string)($r->{'Tanggal / Periode Asesmen'} ?? ''));
                    return $ts ?: 0;
                })->values();
                $potassScore = $potassRows->isNotEmpty()
                    ? (float) preg_replace('/[^0-9.]/', '', (string)($potassRows->last()->{'Skor POTASS (%)'} ?? '0'))
                    : (float) preg_replace('/[^0-9.]/', '', (string)($row->{'Skor POTASS (%)'} ?? '0'));
                $potassRow = $potassScore >= 80 ? 'R3' : ($potassScore >= 60 ? 'R2' : ($potassScore >= 50 ? 'R1' : 'R0'));
                $hav = TalentCalculatorService::calculateHavBox($potassRow, $perfCol);
                return $hav['talent_pool'] ?? ($row->{'Status Talent Pool'} ?? 'TIDAK');
            })(),
            'hav_box_current' => (function () use ($nik, $row) {
                $p24 = \Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nik)->value('2024') ?? ($row->{'2024'} ?? '-');
                $p25 = \Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nik)->value('2025') ?? ($row->{'2025'} ?? '-');
                $p26 = \Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nik)->value('2026') ?? ($row->{'2026'} ?? '-');
                $ptsMap = ['S' => 3.0, 'AS' => 2.5, 'A' => 2.0, 'B+' => 1.5, 'B' => 1.0, 'C' => 0.5, 'K' => 0.0];
                $totalPts = ($ptsMap[strtoupper(trim((string)$p24))] ?? 0) + ($ptsMap[strtoupper(trim((string)$p25))] ?? 0) + ($ptsMap[strtoupper(trim((string)$p26))] ?? 0);
                $perfCol = $totalPts >= 7.5 ? 'C3' : ($totalPts >= 5.5 ? 'C2' : ($totalPts >= 3.0 ? 'C1' : 'C0'));
                $potassRows = \Illuminate\Support\Facades\DB::table('Potass')->where('NRP', $nik)->get()->sortBy(function ($r) {
                    $ts = strtotime((string)($r->{'Tanggal / Periode Asesmen'} ?? ''));
                    return $ts ?: 0;
                })->values();
                $potassScore = $potassRows->isNotEmpty()
                    ? (float) preg_replace('/[^0-9.]/', '', (string)($potassRows->last()->{'Skor POTASS (%)'} ?? '0'))
                    : (float) preg_replace('/[^0-9.]/', '', (string)($row->{'Skor POTASS (%)'} ?? '0'));
                $potassRow = $potassScore >= 80 ? 'R3' : ($potassScore >= 60 ? 'R2' : ($potassScore >= 50 ? 'R1' : 'R0'));
                $hav = TalentCalculatorService::calculateHavBox($potassRow, $perfCol);
                return 'Box ' . ($hav['box_number'] ?? ($hav['box'] ?? 0));
            })(),
            'hav_box_category' => (function () use ($nik, $row) {
                $p24 = \Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nik)->value('2024') ?? ($row->{'2024'} ?? '-');
                $p25 = \Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nik)->value('2025') ?? ($row->{'2025'} ?? '-');
                $p26 = \Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nik)->value('2026') ?? ($row->{'2026'} ?? '-');
                $ptsMap = ['S' => 3.0, 'AS' => 2.5, 'A' => 2.0, 'B+' => 1.5, 'B' => 1.0, 'C' => 0.5, 'K' => 0.0];
                $totalPts = ($ptsMap[strtoupper(trim((string)$p24))] ?? 0) + ($ptsMap[strtoupper(trim((string)$p25))] ?? 0) + ($ptsMap[strtoupper(trim((string)$p26))] ?? 0);
                $perfCol = $totalPts >= 7.5 ? 'C3' : ($totalPts >= 5.5 ? 'C2' : ($totalPts >= 3.0 ? 'C1' : 'C0'));
                $potassRows = \Illuminate\Support\Facades\DB::table('Potass')->where('NRP', $nik)->get()->sortBy(function ($r) {
                    $ts = strtotime((string)($r->{'Tanggal / Periode Asesmen'} ?? ''));
                    return $ts ?: 0;
                })->values();
                $potassScore = $potassRows->isNotEmpty()
                    ? (float) preg_replace('/[^0-9.]/', '', (string)($potassRows->last()->{'Skor POTASS (%)'} ?? '0'))
                    : (float) preg_replace('/[^0-9.]/', '', (string)($row->{'Skor POTASS (%)'} ?? '0'));
                $potassRow = $potassScore >= 80 ? 'R3' : ($potassScore >= 60 ? 'R2' : ($potassScore >= 50 ? 'R1' : 'R0'));
                $hav = TalentCalculatorService::calculateHavBox($potassRow, $perfCol);
                return $hav['category'] ?? '-';
            })(),
            'flying_risk' => \Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nik)->value('Kategori') ?? ($row->{'Kategori Flyingrisk'} ?? '-'),
            'flying_risk_score' => (int) (\Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nik)->value('SkorTotal') ?? 0),
            'flying_risk_career_growth_pts' => (function () use ($nik) {
                $v = strtolower((string) \Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nik)->value('Careergrowthpotential'));
                if (preg_match('/\((\d+)\)/', $v, $m)) return (int) $m[1];
                if (str_contains($v, 'no clear')) return 2;
                if (str_contains($v, 'some opportunities') || str_contains($v, 'limited')) return 1;
                if (str_contains($v, 'clear')) return 0;
                return 1;
            })(),
            'flying_risk_job_market_pts' => (function () use ($nik) {
                $v = strtolower((string) \Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nik)->value('Jobmarketdemand'));
                if (preg_match('/\((\d+)\)/', $v, $m)) return (int) $m[1];
                if (str_contains($v, 'high')) return 2;
                if (str_contains($v, 'moderate')) return 1;
                if (str_contains($v, 'low')) return 0;
                return 1;
            })(),
            'flying_risk_compensation_pts' => (function () use ($nik) {
                $v = strtolower((string) \Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nik)->value('CompensationCompetitiveness'));
                if (preg_match('/\((\d+)\)/', $v, $m)) return (int) $m[1];
                if (str_contains($v, 'below')) return 2;
                if (str_contains($v, 'at industry')) return 1;
                if (str_contains($v, 'above')) return 0;
                return 1;
            })(),
            'flying_risk_career_growth' => \Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nik)->value('Careergrowthpotential') ?? 'Some opportunities, but limited',
            'career_growth_potential' => \Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nik)->value('Careergrowthpotential') ?? 'Some opportunities, but limited',
            'flying_risk_job_market' => \Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nik)->value('Jobmarketdemand') ?? 'Moderate demand',
            'job_market_demand' => \Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nik)->value('Jobmarketdemand') ?? 'Moderate demand',
            'flying_risk_compensation' => \Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nik)->value('CompensationCompetitiveness') ?? 'At industry standard',
            'compensation_competitiveness' => \Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nik)->value('CompensationCompetitiveness') ?? 'At industry standard',
            'flying_risk_interpretation' => \Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nik)->value('Alasan') ?? '-',
            'flying_risk_reason' => \Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nik)->value('Alasan') ?? '-',
            'flying_risk_badge_class' => 'badge-blue',
            'flying_risk_formatted' => \Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nik)->value('Kategori') ?? ($row->{'Kategori Flyingrisk'} ?? '-'),
            'next_possible_position' => $row->{'Kemungkinan Jabatan Berikutnya'} ?? '-',
            'career_projection' => $row->{'Proyeksi Puncak Karir'} ?? '-',
            'recommended_career_path' => $row->{'Jalur Karir yang Direkomendasikan'} ?? '-',
            'readiness_level' => $row->Kesiapan ?? '-',
            'idp_readiness_desc' => '-',
            'idp_primary_goal' => '-',
            'retirement_year' => '-',
            'career_path_choice' => $row->{'Jalur Karir yang Direkomendasikan'} ?? '-',
            'target_position_title' => $row->{'Target Jabatan'} ?? '-',
            'target_job_class_grade' => trim(($row->{'Job Class Rencana'} ?? '-') . ' / ' . ($row->{'Grade Rencana'} ?? '-')),
            'target_timeframe' => $row->{'Dibutuhkan Pada'} ?? '-',
            'target_position_gap' => $row->{'Target Jabatan'} ?? '-',
            'target_department_gap' => $row->{'Target Departemen'} ?? '-',
            'gap_method' => 'Perbandingan : Posisi Saat Ini vs Posisi Target',
            'follow_up_recommendations' => $row->{'Daftar Rekomendasi Tindak Lanjut'} ?? '-',
            'review_recommendations' => $row->{'Daftar Rekomendasi Tindak Lanjut'} ?? '-',
            'atasan_feedback' => $row->{'Catatan Umpan Balik (Feedback)'} ?? '-',
            'atasan_name' => $row->{'Nama Reviewer / Atasan'} ?? '-',
            'atasan_position' => $row->{'Jabatan Reviewer'} ?? '-',
            'atasan_date' => $row->{'Tanggal Pengisian Feedback'} ?? '-',
            // hav_box_current dihitung otomatis dari C1 & C6 di atas
            'hav_box_category' => $row->{'Label / Kategori Box'} ?? '-',
            'performance_current' => $row->{'Performance Terakhir'} ?? '-',
            'perf_2023' => $row->{'2023'} ?? '-',
            'perf_2024' => (\Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nik)->value('2024')) ?? ($row->{'2024'} ?? '-'),
            'perf_2025' => (\Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nik)->value('2025')) ?? ($row->{'2025'} ?? '-'),
            'perf_2026' => (\Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nik)->value('2026')) ?? ($row->{'2026'} ?? '-'),
            'performance_notes' => (\Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nik)->value('Catatan')) ?? ($row->{'Catatan Performance'} ?? null),
            'potass_current' => $row->{'Potass Terakhir'} ?? '-',
            'potass_score_last' => (function () use ($nik, $row) {
                $rows = \Illuminate\Support\Facades\DB::table('Potass')->where('NRP', $nik)->get()->sortBy(function ($r) {
                    $ts = strtotime((string)($r->{'Tanggal / Periode Asesmen'} ?? ''));
                    return $ts ?: 0;
                })->values();
                if ($rows->isNotEmpty()) {
                    return trim((string)($rows->last()->{'Skor POTASS (%)'} ?? '-'));
                }
                return $row->{'Skor POTASS (%)'} ?? '-';
            })(),
            'potass_notes' => $row->{'Catatan Potass'} ?? null,
            'potass_period_prev' => (function () use ($nik) {
                $rows = \Illuminate\Support\Facades\DB::table('Potass')->where('NRP', $nik)->get()->sortBy(function ($r) {
                    $ts = strtotime((string)($r->{'Tanggal / Periode Asesmen'} ?? ''));
                    return $ts ?: 0;
                })->values();
                if ($rows->count() < 2) return '-';
                $val = trim((string)($rows[$rows->count() - 2]->{'Tanggal / Periode Asesmen'} ?? '-'));
                $ts = strtotime($val);
                return $ts ? date('M-Y', $ts) : $val;
            })(),
            'potass_period_last' => (function () use ($nik, $row) {
                $rows = \Illuminate\Support\Facades\DB::table('Potass')->where('NRP', $nik)->get()->sortBy(function ($r) {
                    $ts = strtotime((string)($r->{'Tanggal / Periode Asesmen'} ?? ''));
                    return $ts ?: 0;
                })->values();
                $val = $rows->isNotEmpty()
                    ? trim((string)($rows->last()->{'Tanggal / Periode Asesmen'} ?? '-'))
                    : trim((string)($row->{'Tanggal / Periode Asesmen'} ?? '-'));
                if ($val === '' || $val === '-') return '-';
                $ts = strtotime($val);
                return $ts ? date('M-Y', $ts) : $val;
            })(),
            'potass_score_prev' => (function () use ($nik) {
                $rows = \Illuminate\Support\Facades\DB::table('Potass')->where('NRP', $nik)->get()->sortBy(function ($r) {
                    $ts = strtotime((string)($r->{'Tanggal / Periode Asesmen'} ?? ''));
                    return $ts ?: 0;
                })->values();
                return $rows->count() >= 2 ? ($rows[$rows->count() - 2]->{'Skor POTASS (%)'} ?? '-') : '-';
            })(),
            'potass_category_prev' => (function () use ($nik) {
                $rows = \Illuminate\Support\Facades\DB::table('Potass')->where('NRP', $nik)->get()->sortBy(function ($r) {
                    $ts = strtotime((string)($r->{'Tanggal / Periode Asesmen'} ?? ''));
                    return $ts ?: 0;
                })->values();
                return $rows->count() >= 2 ? ($rows[$rows->count() - 2]->Kategori ?? '-') : '-';
            })(),
            'potass_category_last' => $row->{'Kategori Potass'} ?? '-',
            'hav_column_prev' => (function () use ($nik) {
                $rows = \Illuminate\Support\Facades\DB::table('Potass')->where('NRP', $nik)->get()->sortBy(function ($r) {
                    $ts = strtotime((string)($r->{'Tanggal / Periode Asesmen'} ?? ''));
                    return $ts ?: 0;
                })->values();
                return $rows->count() >= 2 ? ($rows[$rows->count() - 2]->{'Kolom HAV'} ?? '-') : '-';
            })(),
            'hav_column_last' => $row->{'Kolom HAV'} ?? '-',
            'potass_assessor' => $row->{'Assessor / Penilai'} ?? '-',
            'potass_assessor_prev' => (function () use ($nik) {
                $rows = \Illuminate\Support\Facades\DB::table('Potass')->where('NRP', $nik)->get()->sortBy(function ($r) {
                    $ts = strtotime((string)($r->{'Tanggal / Periode Asesmen'} ?? ''));
                    return $ts ?: 0;
                })->values();
                return $rows->count() >= 2 ? ($rows[$rows->count() - 2]->{'Assessor / Penilai'} ?? '-') : '-';
            })(),
            'potass_assessor_last' => (function () use ($nik, $row) {
                $rows = \Illuminate\Support\Facades\DB::table('Potass')->where('NRP', $nik)->get()->sortBy(function ($r) {
                    $ts = strtotime((string)($r->{'Tanggal / Periode Asesmen'} ?? ''));
                    return $ts ?: 0;
                })->values();
                if ($rows->isNotEmpty()) {
                    return trim((string)($rows->last()->{'Assessor / Penilai'} ?? '-'));
                }
                return $row->{'Assessor / Penilai'} ?? '-';
            })(),
            'potass_standard' => $row->{'Standar Jabatan'} ?? '-',
            'potass_position_prev' => (function () use ($nik) {
                $rows = \Illuminate\Support\Facades\DB::table('Potass')->where('NRP', $nik)->get()->sortBy(function ($r) {
                    $ts = strtotime((string)($r->{'Tanggal / Periode Asesmen'} ?? ''));
                    return $ts ?: 0;
                })->values();
                return $rows->count() >= 2 ? ($rows[$rows->count() - 2]->{'Standar Jabatan'} ?? '-') : '-';
            })(),
            'potass_position_last' => (function () use ($nik, $row) {
                $rows = \Illuminate\Support\Facades\DB::table('Potass')->where('NRP', $nik)->get()->sortBy(function ($r) {
                    $ts = strtotime((string)($r->{'Tanggal / Periode Asesmen'} ?? ''));
                    return $ts ?: 0;
                })->values();
                if ($rows->isNotEmpty()) {
                    return trim((string)($rows->last()->{'Standar Jabatan'} ?? '-'));
                }
                return $row->{'Standar Jabatan'} ?? '-';
            })(),
            'careerHistories' => \Illuminate\Support\Facades\DB::table('RiwayatKarir')
                ->where('NRP', $nik)
                ->orderByRaw('CAST("No." AS INTEGER) ASC')
                ->get()
                ->map(function ($ch, $idx) {
                    return (object) [
                        'id' => $ch->{'No.'} ?? ($idx + 1),
                        'order_no' => $ch->{'No.'} ?? ($idx + 1),
                        'effective_date' => $ch->{'Tanggal Efektif'} ?? '-',
                        'division' => $ch->Divisi ?? '-',
                        'department_section' => trim(($ch->Departemen ?? '') . ' / ' . ($ch->Seksi ?? ''), ' /') ?: '-',
                        'position' => $ch->Jabatan ?? '-',
                        'job_class' => $ch->{'Job Class'} ?? '-',
                        'grade' => $ch->Grade ?? '-',
                        'job_class_grade' => trim(($ch->{'Job Class'} ?? '') . ' / ' . ($ch->Grade ?? ''), ' /') ?: '-',
                        'change_type' => $ch->{'Jenis Perubahan'} ?? 'Reguler',
                        'notes' => $ch->Keterangan ?? '-',
                    ];
                }),
            'talentAssessments' => \Illuminate\Support\Facades\DB::table('Potass')
                ->where('NRP', $nik)
                ->get()
                ->sortByDesc(function ($ta) {
                    $ts = strtotime((string)($ta->{'Tanggal / Periode Asesmen'} ?? ''));
                    return $ts ?: 0;
                })
                ->values()
                ->map(function ($ta, $idx) {
                    $rawDate = trim((string)($ta->{'Tanggal / Periode Asesmen'} ?? '-'));
                    $ts = strtotime($rawDate);
                    $fmtDate = $ts ? date('M-Y', $ts) : $rawDate;
                    return (object) [
                        'id' => $ta->{'No.'} ?? ($idx + 1),
                        'assessment_date' => $fmtDate,
                        'position_standard' => $ta->{'Standar Jabatan'} ?? '-',
                        'potass_score' => $ta->{'Skor POTASS (%)'} ?? '-',
                        'category' => $ta->Kategori ?? 'Average',
                        'assessor' => $ta->{'Assessor / Penilai'} ?? '-',
                        'b1_vision_business' => (float)($ta->{'Vision & Bus. Sense (15%)'} ?? 4.0),
                        'b2_customer_focus' => (float)($ta->{'Cust. Focus (15%)'} ?? 4.0),
                        'b3_interpersonal_skill' => (float)($ta->{'Interpers. Skill (10%)'} ?? 4.0),
                        'b4_analysis_judgment' => (float)($ta->{'Analysis & Judgment (10%)'} ?? 3.0),
                        'b5_planning_driving' => (float)($ta->{'Plan. & Drvg Act. (10%)'} ?? 3.0),
                        'b6_leading_motivating' => (float)($ta->{'Leading & Motivating (15%)'} ?? 4.0),
                        'b7_teamwork' => (float)($ta->{'Teamwork (10%)'} ?? 4.0),
                        'b8_drive_courage_integrity' => (float)($ta->{'Drive, Courg & Integ. (15%)'} ?? 4.0),
                    ];
                }),
            'keyStrengths' => \Illuminate\Support\Facades\DB::table('KekuatanUtama')
                ->where('NRP', $nik)
                ->orderByRaw('CAST("No." AS INTEGER) ASC')
                ->get()
                ->map(function ($ks, $idx) {
                    $doc = $ks->{'Dokumentasi URL'} ?? '';
                    $docClean = ($doc !== '-' && $doc !== '') ? $doc : null;
                    $ext = $docClean ? strtolower(pathinfo($docClean, PATHINFO_EXTENSION)) : '';
                    return (object) [
                        'id' => $ks->{'No.'} ?? ($idx + 1),
                        'order_no' => $idx + 1,
                        'strength' => $ks->{'Nama Kekuatan'} ?? '-',
                        'strength_name' => $ks->{'Nama Kekuatan'} ?? '-',
                        'short_description' => $ks->{'Deskripsi Singkat'} ?? '-',
                        'description' => $ks->{'Deskripsi Singkat'} ?? '-',
                        'source' => $ks->{'Sumber Validasi'} ?? '-',
                        'validation_source' => $ks->{'Sumber Validasi'} ?? '-',
                        'documentation' => $docClean,
                        'documentation_url' => $doc ?: '-',
                        'is_image' => in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']),
                        'is_pdf' => $ext === 'pdf',
                    ];
                }),
            'careerPlan' => (function () use ($nik) {
                $pk = \Illuminate\Support\Facades\DB::table('ProyeksiKarir')->where('NRP', $nik)->first();
                if (!$pk) return null;
                return (object) [
                    'interested_area' => $pk->{'Area yang Diminati Karyawan'} ?? '-',
                    'recommended_career_path' => $pk->{'Jalur Karir yang Direkomendasikan'} ?? '-',
                    'next_possible_position' => $pk->{'Kemungkinan Jabatan Berikutnya'} ?? '-',
                    'next_possible_department' => $pk->{'Departemen Berikutnya'} ?? '-',
                    'career_projection' => $pk->{'Proyeksi Puncak Karir'} ?? '-',
                    'notes' => $pk->{'Catatan Arah Karir'} ?? '-',
                ];
            })(),
            'next_possible_position' => (\Illuminate\Support\Facades\DB::table('ProyeksiKarir')->where('NRP', $nik)->value('Kemungkinan Jabatan Berikutnya')) ?? '-',
            'career_projection' => (\Illuminate\Support\Facades\DB::table('ProyeksiKarir')->where('NRP', $nik)->value('Proyeksi Puncak Karir')) ?? '-',
            'recommended_career_path' => (\Illuminate\Support\Facades\DB::table('ProyeksiKarir')->where('NRP', $nik)->value('Jalur Karir yang Direkomendasikan')) ?? '-',
            'jobClassPlans' => \Illuminate\Support\Facades\DB::table('RencanaJob')
                ->where('NRP', $nik)
                ->orderByRaw('CAST("No." AS INTEGER) ASC')
                ->get()
                ->map(function ($r, $idx) {
                    return (object) [
                        'id' => $r->{'No.'} ?? ($idx + 1),
                        'order_no' => $r->{'No.'} ?? ($idx + 1),
                        'plan_year' => $r->{'Tahun Rencana'} ?? '-',
                        'projected_age' => $r->{'Usia (Proyeksi)'} ?? '-',
                        'job_class' => $r->{'Job Class Rencana'} ?? '-',
                        'grade' => $r->{'Grade Rencana'} ?? '-',
                        'change_type' => $r->{'Jenis Perubahan'} ?? '-',
                        'target_position' => $r->{'Target Jabatan'} ?? '-',
                        'target_department' => $r->{'Target Departemen'} ?? '-',
                        'notes' => $r->Keterangan ?? '-',
                    ];
                }),
            'successionPositions' => \Illuminate\Support\Facades\DB::table('PosisiSuksesi')
                ->where('NRP', $nik)
                ->orderByRaw('CAST("No." AS INTEGER) ASC')
                ->get()
                ->map(function ($sp, $idx) {
                    return (object) [
                        'id' => $sp->{'No.'} ?? ($idx + 1),
                        'order_no' => $sp->{'No.'} ?? ($idx + 1),
                        'target_position' => $sp->{'Jabatan yang Disiapkan untuk Suksesi'} ?? '-',
                        'division' => $sp->Divisi ?? '-',
                        'department' => $sp->Departemen ?? '-',
                        'section' => $sp->Seksi ?? '-',
                        'position_level' => $sp->{'Level Jabatan'} ?? '-',
                        'reason' => $sp->{'Alasan Disiapkan untuk Suksesi'} ?? '-',
                        'needed_at' => $sp->{'Dibutuhkan Pada'} ?? '-',
                        'readiness' => $sp->Kesiapan ?? '-',
                        'is_active' => strtolower(trim((string)($sp->{'Status Aktif'} ?? 'aktif'))) === 'aktif',
                    ];
                }),
            'successionCandidates' => \Illuminate\Support\Facades\DB::table('CalonPengganti')
                ->where('NRP KARYAWAN YANG MAU DIGANTI', $nik)
                ->orderByRaw('CAST("No." AS INTEGER) ASC')
                ->get()
                ->map(function ($sc, $idx) {
                    return (object) [
                        'id' => $sc->{'No.'} ?? ($idx + 1),
                        'order_no' => $sc->{'No.'} ?? ($idx + 1),
                        'candidate_nrp' => $sc->NRP ?? '-',
                        'candidate_name' => $sc->{'Nama Kandidat'} ?? '-',
                        'division' => $sc->Divisi ?? '-',
                        'current_department' => $sc->Departemen ?? '-',
                        'section' => $sc->Seksi ?? '-',
                        'current_position' => $sc->{'Jabatan Saat Ini'} ?? '-',
                        'readiness' => $sc->Kesiapan ?? '-',
                        'needed_at' => $sc->{'Kapan Dibutuhkan'} ?? '-',
                        'ranking' => $sc->{'Peringkat Suksesor'} ?? ($idx + 1),
                        'notes' => $sc->Catatan ?? '-',
                    ];
                }),
            'competencyGaps' => collect()
                ->merge(
                    \Illuminate\Support\Facades\DB::table('DetailGapManajerial')->where('NRP', $nik)->get()->map(function ($g, $idx) {
                        return (object) [
                            'id' => $g->{'No.'} ?? ($idx + 1),
                            'order_no' => (int) ($g->{'No.'} ?? ($idx + 1)),
                            'competency_type' => 'Manajerial',
                            'competency' => $g->Kompetensi ?? ($g->LevelSebelumnya ?? '-'),
                            'period' => '-',
                            'previous_level' => is_numeric(trim((string) ($g->LevelSebelumnya ?? ''))) ? (int) trim((string) $g->LevelSebelumnya) : 0,
                            'previous_desc' => $g->{'Deskripsi Singkat(1)'} ?? '-',
                            'current_level' => (int) ($g->LevelSaatIni ?? 0),
                            'current_desc' => $g->{'Deskripsi Singkat(2)'} ?? '-',
                            'standard_level' => (int) ($g->TargetLevel ?? 0),
                            'standard_desc' => $g->{'Deskripsi Singkat(3)'} ?? '-',
                            'gap' => (int) ($g->Gap ?? 0),
                            'gap_severity' => $g->{'Tingkat Gap'} ?? 'Sedang',
                            'expected_improvement' => $g->Harapan ?? '-',
                        ];
                    })
                )
                ->merge(
                    \Illuminate\Support\Facades\DB::table('DetailGapTechnical')->where('NRP', $nik)->get()->map(function ($g, $idx) {
                        return (object) [
                            'id' => $g->{'No.'} ?? ($idx + 1),
                            'order_no' => (int) ($g->{'No.'} ?? ($idx + 1)),
                            'competency_type' => 'Technical',
                            'competency' => $g->Kompetensi ?? ($g->LevelSebelumnya ?? '-'),
                            'period' => '-',
                            'previous_level' => is_numeric(trim((string) ($g->LevelSebelumnya ?? ''))) ? (int) trim((string) $g->LevelSebelumnya) : 0,
                            'previous_desc' => $g->{'Deskripsi Singkat(1)'} ?? '-',
                            'current_level' => (int) ($g->LevelSaatIni ?? 0),
                            'current_desc' => $g->{'Deskripsi Singkat(2)'} ?? '-',
                            'standard_level' => (int) ($g->TargetLevel ?? 0),
                            'standard_desc' => $g->{'Deskripsi Singkat(3)'} ?? '-',
                            'gap' => (int) ($g->Gap ?? 0),
                            'gap_severity' => $g->{'Tingkat Gap'} ?? 'Sedang',
                            'expected_improvement' => $g->Harapan ?? '-',
                        ];
                    })
                ),
            'idpActionPlans' => collect()
                ->merge(
                    \Illuminate\Support\Facades\DB::table('RencanaPengembanganManajerial')->where('NRP', $nik)->get()->map(function ($plan, $idx) {
                        $rawProg = str_replace('%', '', trim((string) ($plan->Progres ?? '0')));
                        return (object) [
                            'id' => $plan->{'No.'} ?? ($idx + 1),
                            'order_no' => (int) ($plan->{'No.'} ?? ($idx + 1)),
                            'competency_type' => 'Manajerial',
                            'competency' => $plan->{'Kompetensi yang Dikembangkan'} ?? '-',
                            'specific_goal' => $plan->{'Tujuan Spesifik (Target)'} ?? '-',
                            'development_methods' => $plan->{'Metode Pengembangan'} ?? '-',
                            'activity_program' => $plan->{'Aktivitas / Program'} ?? '-',
                            'pic_supporter' => $plan->{'PIC / Pendukung'} ?? '-',
                            'start_date' => $plan->Mulai ?? '-',
                            'end_date' => $plan->Selesai ?? '-',
                            'success_indicator' => $plan->{'Indikator Keberhasilan'} ?? '-',
                            'status' => $plan->Status ?? 'On Progress',
                            'progress_percent' => is_numeric($rawProg) ? (int) round((float) $rawProg) : 0,
                        ];
                    })
                )
                ->merge(
                    \Illuminate\Support\Facades\DB::table('RencanaPengembanganTechnical')->where('NRP', $nik)->get()->map(function ($plan, $idx) {
                        $rawProg = str_replace('%', '', trim((string) ($plan->Progres ?? '0')));
                        return (object) [
                            'id' => $plan->{'No.'} ?? ($idx + 1),
                            'order_no' => (int) ($plan->{'No.'} ?? ($idx + 1)),
                            'competency_type' => 'Technical',
                            'competency' => $plan->{'Kompetensi yang Dikembangkan'} ?? '-',
                            'specific_goal' => $plan->{'Tujuan Spesifik (Target)'} ?? '-',
                            'development_methods' => $plan->{'Metode Pengembangan'} ?? '-',
                            'activity_program' => $plan->{'Aktivitas / Program'} ?? '-',
                            'pic_supporter' => $plan->{'PIC / Pendukung'} ?? '-',
                            'start_date' => $plan->Mulai ?? '-',
                            'end_date' => $plan->Selesai ?? '-',
                            'success_indicator' => $plan->{'Indikator Keberhasilan'} ?? '-',
                            'status' => $plan->Status ?? 'On Progress',
                            'progress_percent' => is_numeric($rawProg) ? (int) round((float) $rawProg) : 0,
                        ];
                    })
                ),
            'developmentReviews' => (function () use ($nik) {
                $revMan = \Illuminate\Support\Facades\DB::table('ReviewPengembanganManajerial')->where('NRP', $nik)->get();
                $revTech = \Illuminate\Support\Facades\DB::table('ReviewPengembanganTechnical')->where('NRP', $nik)->get();
                if ($revMan->isNotEmpty() || $revTech->isNotEmpty()) {
                    $mapRow = function ($r, $idx, $type) {
                        $prev = is_numeric(trim((string) ($r->{'Level Sebelumnya'} ?? ''))) ? (int) trim((string) $r->{'Level Sebelumnya'}) : 0;
                        $curr = (int) ($r->{'Level Saat Ini'} ?? 0);
                        $tgt = (int) ($r->{'Level Target'} ?? 0);
                        $imp = $curr - $tgt;
                        return (object) [
                            'id' => $r->{'No.'} ?? ($idx + 1),
                            'competency_type' => $type,
                            'competency' => $r->Kompetensi ?? ($r->{'Kompetensi Manajerial'} ?? ($r->{'Kompetensi Technical'} ?? ($r->{'Kompetensi yang Dikembangkan'} ?? '-'))),
                            'period' => $r->{'Periode Review'} ?? '-',
                            'previous_level' => $prev,
                            'previous_desc' => $r->{'Deskripsi (1)'} ?? '-',
                            'current_level' => $curr,
                            'current_desc' => $r->{'Deskripsi (2)'} ?? '-',
                            'target_level' => $tgt,
                            'target_desc' => $r->{'Deskripsi (3)'} ?? '-',
                            'improvement' => $imp,
                            'growth' => $imp,
                            'status' => $imp > 0 ? 'Meningkat' : ($imp === 0 ? 'Stabil' : 'Belum Meningkat'),
                            'reviewer_notes' => $r->{'Catatan Reviewer'} ?? '-',
                        ];
                    };
                    $revAll = collect()
                        ->merge($revMan->map(fn($r, $i) => $mapRow($r, $i, 'Manajerial')))
                        ->merge($revTech->map(fn($r, $i) => $mapRow($r, $i, 'Technical')));

                    // Pastikan data dari DetailGapManajerial / DetailGapTechnical yang belum ada di tabel Review tetap tampil
                    $existingKeys = $revAll->map(fn($r) => strtolower(trim($r->competency_type . '|' . $r->competency)))->all();
                    $gapMan = \Illuminate\Support\Facades\DB::table('DetailGapManajerial')->where('NRP', $nik)->get()->map(function ($g, $idx) {
                        $rawPrev = trim((string) ($g->LevelSebelumnya ?? ''));
                        $prev = is_numeric($rawPrev) ? (int) $rawPrev : 0;
                        $curr = (int) ($g->LevelSaatIni ?? 0);
                        $tgt = (int) ($g->TargetLevel ?? 0);
                        $imp = $curr - $tgt;
                        return (object) [
                            'id' => $g->{'No.'} ?? ($idx + 1),
                            'competency_type' => 'Manajerial',
                            'competency' => $g->Kompetensi ?? ($g->LevelSebelumnya ?? '-'),
                            'period' => '-',
                            'previous_level' => $prev,
                            'previous_desc' => $g->{'Deskripsi Singkat(1)'} ?? '-',
                            'current_level' => $curr,
                            'current_desc' => $g->{'Deskripsi Singkat(2)'} ?? '-',
                            'target_level' => $tgt,
                            'target_desc' => $g->{'Deskripsi Singkat(3)'} ?? '-',
                            'improvement' => $imp,
                            'growth' => $imp,
                            'status' => $imp > 0 ? 'Meningkat' : ($imp === 0 ? 'Stabil' : 'Belum Meningkat'),
                            'reviewer_notes' => $g->Harapan ?? '-',
                        ];
                    });
                    $gapTech = \Illuminate\Support\Facades\DB::table('DetailGapTechnical')->where('NRP', $nik)->get()->map(function ($g, $idx) {
                        $rawPrev = trim((string) ($g->LevelSebelumnya ?? ''));
                        $prev = is_numeric($rawPrev) ? (int) $rawPrev : 0;
                        $curr = (int) ($g->LevelSaatIni ?? 0);
                        $tgt = (int) ($g->TargetLevel ?? 0);
                        $imp = $curr - $tgt;
                        return (object) [
                            'id' => $g->{'No.'} ?? ($idx + 1),
                            'competency_type' => 'Technical',
                            'competency' => $g->Kompetensi ?? ($g->LevelSebelumnya ?? '-'),
                            'period' => '-',
                            'previous_level' => $prev,
                            'previous_desc' => $g->{'Deskripsi Singkat(1)'} ?? '-',
                            'current_level' => $curr,
                            'current_desc' => $g->{'Deskripsi Singkat(2)'} ?? '-',
                            'target_level' => $tgt,
                            'target_desc' => $g->{'Deskripsi Singkat(3)'} ?? '-',
                            'improvement' => $imp,
                            'growth' => $imp,
                            'status' => $imp > 0 ? 'Meningkat' : ($imp === 0 ? 'Stabil' : 'Belum Meningkat'),
                            'reviewer_notes' => $g->Harapan ?? '-',
                        ];
                    });
                    foreach ($gapMan->merge($gapTech) as $gRow) {
                        $key = strtolower(trim($gRow->competency_type . '|' . $gRow->competency));
                        if (!in_array($key, $existingKeys)) {
                            $revAll->push($gRow);
                        }
                    }
                    return $revAll;
                }
                return collect()
                    ->merge(
                        \Illuminate\Support\Facades\DB::table('DetailGapManajerial')->where('NRP', $nik)->get()->map(function ($g, $idx) {
                            $rawPrev = trim((string) ($g->LevelSebelumnya ?? ''));
                            $prev = is_numeric($rawPrev) ? (int) $rawPrev : 0;
                            $curr = (int) ($g->LevelSaatIni ?? 0);
                            $tgt = (int) ($g->TargetLevel ?? 0);
                            $imp = $curr - $tgt;
                            return (object) [
                                'id' => $g->{'No.'} ?? ($idx + 1),
                                'competency_type' => 'Manajerial',
                                'competency' => $g->Kompetensi ?? ($g->LevelSebelumnya ?? '-'),
                                'period' => '-',
                                'previous_level' => $prev,
                                'current_level' => $curr,
                                'target_level' => $tgt,
                                'improvement' => $imp,
                                'growth' => $imp,
                                'status' => $imp > 0 ? 'Meningkat' : ($imp === 0 ? 'Stabil' : 'Belum Meningkat'),
                                'reviewer_notes' => $g->Harapan ?? '-',
                            ];
                        })
                    )
                    ->merge(
                        \Illuminate\Support\Facades\DB::table('DetailGapTechnical')->where('NRP', $nik)->get()->map(function ($g, $idx) {
                            $rawPrev = trim((string) ($g->LevelSebelumnya ?? ''));
                            $prev = is_numeric($rawPrev) ? (int) $rawPrev : 0;
                            $curr = (int) ($g->LevelSaatIni ?? 0);
                            $tgt = (int) ($g->TargetLevel ?? 0);
                            $imp = $curr - $tgt;
                            return (object) [
                                'id' => $g->{'No.'} ?? ($idx + 1),
                                'competency_type' => 'Technical',
                                'competency' => $g->Kompetensi ?? ($g->LevelSebelumnya ?? '-'),
                                'period' => '-',
                                'previous_level' => $prev,
                                'current_level' => $curr,
                                'target_level' => $tgt,
                                'improvement' => $imp,
                                'growth' => $imp,
                                'status' => $imp > 0 ? 'Meningkat' : ($imp === 0 ? 'Stabil' : 'Belum Meningkat'),
                                'reviewer_notes' => $g->Harapan ?? '-',
                            ];
                        })
                    );
            })(),
            'trainingHistories' => \Illuminate\Support\Facades\DB::table('RiwayatPelatihan')->where('NRP', $nik)->get()->map(function ($th, $idx) {
                $tMulai = $th->TanggalMulai ?? '-';
                $yr = preg_match('/(\d{4})/', (string) $tMulai, $m) ? (int) $m[1] : (int) date('Y');
                $doc = $th->{'Bukti Dokumentasi URL'} ?? null;
                if ($doc === '-') {
                    $doc = null;
                }
                return (object) [
                    'id' => $th->{'No.'} ?? ($idx + 1),
                    'order_no' => (int) ($th->{'No.'} ?? ($idx + 1)),
                    'training_date' => $tMulai,
                    'start_date' => $tMulai,
                    'end_date' => $th->TanggalSelesai ?? '-',
                    'year' => $yr,
                    'training_name' => $th->{'Nama Pelatihan'} ?? '-',
                    'category' => $th->Kategori ?? 'Functional',
                    'training_type' => $th->{'Jenis Pelatihan'} ?? 'Classroom',
                    'organizer' => $th->Penyelenggara ?? '-',
                    'duration_hours' => $th->{'Durasi(Jam)'} ?? 8,
                    'notes' => $th->Catatan ?? '-',
                    'documentation_url' => $doc ?? '-',
                    'documentation' => $doc,
                    'is_image' => $doc ? (bool) preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $doc) : false,
                    'is_pdf' => $doc ? (bool) preg_match('/\.pdf$/i', $doc) : false,
                ];
            }),
            'certifications' => \Illuminate\Support\Facades\DB::table('Sertifikasi')->where('NRP', $nik)->get()->map(function ($cert, $idx) {
                $doc = $cert->{'Bukti Sertifikat URL'} ?? null;
                if ($doc === '-') {
                    $doc = null;
                }
                return (object) [
                    'id' => $cert->{'No.'} ?? ($idx + 1),
                    'order_no' => (int) ($cert->{'No.'} ?? ($idx + 1)),
                    'name' => $cert->{'Nama Sertifikasi'} ?? '-',
                    'issuer' => $cert->{'Lembaga Penyelenggara'} ?? '-',
                    'obtained_date' => $cert->Diperoleh ?? '-',
                    'obtained_date_iso' => ($cert->Diperoleh && $cert->Diperoleh !== '-' && strtotime($cert->Diperoleh)) ? date('Y-m-d', strtotime($cert->Diperoleh)) : '',
                    'valid_until' => $cert->{'Tanggal Berakhir'} ?? '-',
                    'valid_until_iso' => ($cert->{'Tanggal Berakhir'} && $cert->{'Tanggal Berakhir'} !== '-' && strtotime($cert->{'Tanggal Berakhir'})) ? date('Y-m-d', strtotime($cert->{'Tanggal Berakhir'})) : '',
                    'is_active' => true,
                    'documentation' => $doc,
                    'is_image' => $doc ? (bool) preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $doc) : false,
                    'is_pdf' => $doc ? (bool) preg_match('/\.pdf$/i', $doc) : false,
                ];
            }),
            'performanceAppraisals' => collect(),
            'review_feedback_text' => (function () use ($nik) {
                $fbRows = \Illuminate\Support\Facades\DB::table('FeedbackAtasan')
                    ->where('NRP Karyawan yang Dikomentari', $nik)
                    ->get();
                if ($fbRows->isEmpty()) {
                    return null;
                }
                return json_encode($fbRows->map(function ($fb) {
                    return [
                        'text' => $fb->{'Catatan Umpan Balik (Feedback)'} ?? '',
                        'reviewer_name' => $fb->{'Nama Reviewer / Atasan'} ?? 'Atasan Langsung',
                        'reviewer_title' => $fb->{'Jabatan Reviewer'} ?? 'Department Head',
                        'date' => $fb->{'Tanggal Pengisian Feedback'} ?? '-',
                    ];
                })->values()->all());
            })(),
            'review_reviewer_name' => \Illuminate\Support\Facades\DB::table('FeedbackAtasan')->where('NRP Karyawan yang Dikomentari', $nik)->value('Nama Reviewer / Atasan'),
            'review_reviewer_title' => \Illuminate\Support\Facades\DB::table('FeedbackAtasan')->where('NRP Karyawan yang Dikomentari', $nik)->value('Jabatan Reviewer'),
            'review_date' => \Illuminate\Support\Facades\DB::table('FeedbackAtasan')->where('NRP Karyawan yang Dikomentari', $nik)->value('Tanggal Pengisian Feedback'),
            'review_recommendations' => \Illuminate\Support\Facades\DB::table('RekomendasiTindakLanjut')
                ->where('NRP', $nik)
                ->pluck('Daftar Rekomendasi Tindak Lanjut')
                ->filter()
                ->implode("\n"),
        ];

        // Calculate specific stats for tabs
        $allGaps = $employee->competencyGaps;
        $totalGapCount = $allGaps->count();
        $rendahGapCount = $allGaps->filter(fn($g) => strtolower($g->gap_severity) === 'rendah')->count();
        $sedangGapCount = $allGaps->filter(fn($g) => strtolower($g->gap_severity) === 'sedang')->count();
        $tinggiGapCount = $allGaps->filter(fn($g) => strtolower($g->gap_severity) === 'tinggi')->count();

        $gapSummary = [
            'rendah' => $rendahGapCount,
            'sedang' => $sedangGapCount,
            'tinggi' => $tinggiGapCount,
            'total'  => $totalGapCount,
            'pct_rendah' => $totalGapCount > 0 ? round(($rendahGapCount / $totalGapCount) * 100, 1) : 0,
            'pct_sedang' => $totalGapCount > 0 ? round(($sedangGapCount / $totalGapCount) * 100, 1) : 0,
            'pct_tinggi' => $totalGapCount > 0 ? round(($tinggiGapCount / $totalGapCount) * 100, 1) : 0,
            'tinggi_manajerial' => $allGaps->filter(fn($g) => (empty($g->competency_type) || strtolower($g->competency_type) === 'manajerial') && strtolower($g->gap_severity) === 'tinggi')->count(),
            'tinggi_technical' => $allGaps->filter(fn($g) => strtolower($g->competency_type) === 'technical' && strtolower($g->gap_severity) === 'tinggi')->count(),
        ];

        // Dynamic Training Summary (Connected to database records)
        $allTrainings = $employee->trainingHistories;
        $totalPelatihan = $allTrainings->count();
        $totalJam = (float)$allTrainings->sum('duration_hours');

        $extractYear = function ($val) {
            if (preg_match('/\b(20\d{2}|19\d{2})\b/', (string) $val, $m)) {
                return (int) $m[1];
            }
            return null;
        };

        $getTrainingYearSpan = function ($t) use ($extractYear) {
            $sy = $extractYear($t->start_date ?? '') ?? $extractYear($t->training_date ?? '') ?? ($t->year ? (int) $t->year : null);
            $ey = $extractYear($t->end_date ?? '') ?? $sy;
            if (!$sy && !$ey) return [];
            if (!$sy) $sy = $ey;
            if (!$ey) $ey = $sy;
            return range(min($sy, $ey), max($sy, $ey));
        };

        $allYears = $allTrainings->flatMap($getTrainingYearSpan)->unique()->sortDesc()->values();
        $maxTrainingYear = $allYears->max();
        $latestYear = $maxTrainingYear ? (int)$maxTrainingYear : (int)date('Y');

        $thisYearTrainings = $allTrainings->filter(function ($t) use ($latestYear, $getTrainingYearSpan) {
            return in_array($latestYear, $getTrainingYearSpan($t), true);
        });

        $tahunIniCount = $thisYearTrainings->count();
        $tahunIniJam = (float)$thisYearTrainings->sum('duration_hours');

        $totalSertifikasi = $employee->certifications->where('is_active', true)->count();

        $trainingSummary = [
            'current_year'          => $latestYear,
            'current_year_fy'       => 'FY' . substr((string)$latestYear, -2),
            'total_pelatihan'       => $totalPelatihan,
            'total_jam'             => (fmod($totalJam, 1) === 0.0) ? (int)$totalJam : $totalJam,
            'tahun_ini_count'       => $tahunIniCount,
            'tahun_ini_jam'         => (fmod($tahunIniJam, 1) === 0.0) ? (int)$tahunIniJam : $tahunIniJam,
            'tahun_ini_total_count' => $thisYearTrainings->count(),
            'sertifikasi'           => $totalSertifikasi,
        ];

        $trainingYears = $allYears;

        return view('karyawan.show', compact('employee', 'tab', 'gapSummary', 'trainingSummary', 'trainingYears'));
    }

    /**
     * Store new Career History record.
     */
    public function storeCareerHistory(Request $request, string $nik)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404);
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'effective_date' => 'required|string|max:50',
            'division' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'section' => 'nullable|string|max:255',
            'department_section' => 'nullable|string|max:255',
            'position' => 'required|string|max:255',
            'job_class' => 'required_without:job_class_grade|nullable|string|max:50',
            'grade' => 'required_without:job_class_grade|nullable|string|max:50',
            'job_class_grade' => 'nullable|string|max:50',
            'change_type' => 'required|string|max:100',
            'notes' => 'nullable|string',
        ]);

        if (!empty($validated['job_class_grade']) && (empty($validated['job_class']) || empty($validated['grade']))) {
            $parts = explode('/', $validated['job_class_grade']);
            $validated['job_class'] = trim($parts[0] ?? '');
            $validated['grade'] = trim($parts[1] ?? '');
        }

        $divisi = trim((string)($validated['division'] ?? ($karyawan->Divisi ?? '-')));
        if (!empty($validated['department'])) {
            $dept = trim($validated['department']);
            $seksi = trim((string)($validated['section'] ?? $dept));
        } else {
            $deptParts = explode('/', (string)($validated['department_section'] ?? ''), 2);
            $dept = trim($deptParts[0] ?? ($karyawan->Departemen ?? '-'));
            $seksi = trim($deptParts[1] ?? ($deptParts[0] ?? ($karyawan->Seksi ?? '-')));
        }

        $nextNo = \Illuminate\Support\Facades\DB::table('RiwayatKarir')->count() + 1;
        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('INSERT INTO "RiwayatKarir" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Job Class", "Grade", "Tanggal Efektif", "Jenis Perubahan", "Keterangan") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            (string)$nextNo,
            $nik,
            $karyawan->{'Nama Lengkap'} ?? '-',
            $divisi ?: '-',
            $dept ?: '-',
            $seksi ?: '-',
            $validated['position'],
            $validated['job_class'] ?? '-',
            $validated['grade'] ?? '-',
            $validated['effective_date'],
            $validated['change_type'],
            $validated['notes'] ?? '-',
        ]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'riwayat-karir'])
            ->with('success', 'Riwayat karir berhasil ditambahkan.');
    }

    /**
     * Update Career History record.
     */
    public function updateCareerHistory(Request $request, string $nik, int $id)
    {
        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'effective_date' => 'required|string|max:50',
            'division' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'section' => 'nullable|string|max:255',
            'department_section' => 'nullable|string|max:255',
            'position' => 'required|string|max:255',
            'job_class' => 'required_without:job_class_grade|nullable|string|max:50',
            'grade' => 'required_without:job_class_grade|nullable|string|max:50',
            'job_class_grade' => 'nullable|string|max:50',
            'change_type' => 'required|string|max:100',
            'notes' => 'nullable|string',
        ]);

        if (!empty($validated['job_class_grade']) && (empty($validated['job_class']) || empty($validated['grade']))) {
            $parts = explode('/', $validated['job_class_grade']);
            $validated['job_class'] = trim($parts[0] ?? '');
            $validated['grade'] = trim($parts[1] ?? '');
        }

        $divisi = trim((string)($validated['division'] ?? '-'));
        if (!empty($validated['department'])) {
            $dept = trim($validated['department']);
            $seksi = trim((string)($validated['section'] ?? $dept));
        } else {
            $deptParts = explode('/', (string)($validated['department_section'] ?? ''), 2);
            $dept = trim($deptParts[0] ?? '-');
            $seksi = trim($deptParts[1] ?? ($deptParts[0] ?? '-'));
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('UPDATE "RiwayatKarir" SET "Tanggal Efektif" = ?, "Divisi" = ?, "Departemen" = ?, "Seksi" = ?, "Jabatan" = ?, "Job Class" = ?, "Grade" = ?, "Jenis Perubahan" = ?, "Keterangan" = ? WHERE "NRP" = ? AND "No." = ?');
        $stmt->execute([
            $validated['effective_date'],
            $divisi ?: '-',
            $dept ?: '-',
            $seksi ?: '-',
            $validated['position'],
            $validated['job_class'] ?? '-',
            $validated['grade'] ?? '-',
            $validated['change_type'],
            $validated['notes'] ?? '-',
            $nik,
            (string)$id,
        ]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'riwayat-karir'])
            ->with('success', 'Data riwayat karir berhasil diperbarui.');
    }

    /**
     * Delete Career History record.
     */
    public function destroyCareerHistory(string $nik, int $id)
    {
        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('DELETE FROM "RiwayatKarir" WHERE "NRP" = ? AND "No." = ?');
        $stmt->execute([$nik, (string)$id]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'riwayat-karir'])
            ->with('success', 'Data riwayat karir berhasil dihapus.');
    }

    /**
     * Update Talent Snapshot (POTASS score, Flying Risk, etc.)
     */
    public function updateTalentSnapshot(Request $request, string $nik)
    {
        $employee = Employee::where('nik', $nik)->firstOrFail();

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'potass_current' => 'required|string|max:50',
            'performance_current' => 'required|string|max:20',
            'flying_risk' => 'required|string|in:LOW,MEDIUM,MODERATE,HIGH,Low Risk,Moderate Risk,High Risk',
            'flying_risk_reason' => 'nullable|string|max:255',
            'talent_pool_status' => 'required|string|in:YA,TIDAK',
        ]);

        $employee->update($validated);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'talent-snapshot'])
            ->with('success', 'Data Talent Snapshot berhasil diperbarui.');
    }

    /**
     * C1. Update Performance 3 Tahun Terakhir (Dynamic Years / Legacy Batch Update)
     */
    public function updateTalentPerformance(Request $request, string $nik)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404);
        }

        $notes = $request->input('performance_notes', $karyawan->{'Catatan Performance'} ?? '-');
        $yearRatings = [];

        if ($request->has('years') && is_array($request->input('years'))) {
            $years = $request->input('years');
            $ratings = $request->input('ratings', []);
            foreach ($years as $idx => $yearVal) {
                $yr = (string) (int) $yearVal;
                $rtg = strtoupper(trim((string) ($ratings[$idx] ?? '-')));
                $yearRatings[$yr] = $rtg !== '' ? $rtg : '-';
            }
        } else {
            if ($request->has('performance_fy24')) $yearRatings['2024'] = strtoupper(trim((string) $request->input('performance_fy24')));
            if ($request->has('performance_fy25')) $yearRatings['2025'] = strtoupper(trim((string) $request->input('performance_fy25')));
            if ($request->has('performance_fy26')) $yearRatings['2026'] = strtoupper(trim((string) $request->input('performance_fy26')));
        }

        $latestYear = 0;
        $latestRating = $request->input('performance_current', $karyawan->{'Performance Terakhir'} ?? '-');
        foreach ($yearRatings as $yr => $rtg) {
            if ((int)$yr >= $latestYear && $rtg !== '' && $rtg !== '-') {
                $latestYear = (int)$yr;
                $latestRating = $rtg;
            }
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();

        // Update karyawan
        $setClauses = ['"Catatan Performance" = ?', '"Performance Terakhir" = ?'];
        $params = [$notes ?? '-', $latestRating ?: '-'];
        foreach ($yearRatings as $yr => $rtg) {
            $setClauses[] = '"' . $yr . '" = ?';
            $params[] = $rtg;
        }
        $params[] = $nik;
        $stmtK = $pdo->prepare('UPDATE "karyawan" SET ' . implode(', ', $setClauses) . ' WHERE "NRP" = ?');
        $stmtK->execute($params);

        // Update Performance table if row exists
        $perfExists = \Illuminate\Support\Facades\DB::table('Performance')->where('NRP', $nik)->exists();
        if ($perfExists) {
            $perfClauses = ['"Catatan" = ?'];
            $perfParams = [$notes ?? '-'];
            foreach ($yearRatings as $yr => $rtg) {
                $perfClauses[] = '"' . $yr . '" = ?';
                $perfParams[] = $rtg;
            }
            $perfParams[] = $nik;
            $stmtP = $pdo->prepare('UPDATE "Performance" SET ' . implode(', ', $perfClauses) . ' WHERE "NRP" = ?');
            $stmtP->execute($perfParams);
        }

        $tab = $request->input('tab', 'talent-snapshot');

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => $tab])
            ->with('success', 'Data Performance 3 Tahun Terakhir berhasil diperbarui.');
    }

    /**
     * Simpan atau perbarui nilai Performance Appraisal per tahun secara fleksibel (misal tahun 2027, 2028, dst.)
     */
    public function storeOrUpdatePerformance(Request $request, string $nik)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404);
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'year' => 'required|integer|min:2000|max:2099',
            'rating' => 'required|string|max:20',
            'notes' => 'nullable|string',
            'tab' => 'nullable|string',
        ]);

        $year = (int) $validated['year'];
        $rating = strtoupper(trim($validated['rating']));
        $notes = $validated['notes'] ?? null;

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $colsInfo = \Illuminate\Support\Facades\DB::select('PRAGMA table_info("Performance")');
        $colNames = collect($colsInfo)->pluck('name')->all();
        if (!in_array((string) $year, $colNames, true)) {
            $pdo->exec('ALTER TABLE "Performance" ADD COLUMN "' . $year . '" TEXT DEFAULT "-"');
        }

        $existsStmt = $pdo->prepare('SELECT COUNT(*) FROM "Performance" WHERE "NRP" = ?');
        $existsStmt->execute([$nik]);
        $exists = ((int) $existsStmt->fetchColumn()) > 0;

        if ($exists) {
            if ($notes !== null && in_array('Catatan', $colNames, true)) {
                $stmt = $pdo->prepare('UPDATE "Performance" SET "' . $year . '" = ?, "Catatan" = ? WHERE "NRP" = ?');
                $stmt->execute([$rating, $notes, $nik]);
            } else {
                $stmt = $pdo->prepare('UPDATE "Performance" SET "' . $year . '" = ? WHERE "NRP" = ?');
                $stmt->execute([$rating, $nik]);
            }
        } else {
            $stmt = $pdo->prepare('INSERT INTO "Performance" ("NRP", "Nama Lengkap", "Divisi", "Departemen", "Jabatan", "' . $year . '", "Catatan") VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $nik,
                $karyawan->{'Nama Lengkap'} ?? '-',
                $karyawan->Divisi ?? '-',
                $karyawan->Departemen ?? '-',
                $karyawan->Jabatan ?? '-',
                $rating,
                $notes ?? '-',
            ]);
        }

        $tab = $request->input('tab', 'talent-snapshot');

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => $tab])
            ->with('success', "Data Performance Tahun {$year} (Rating: {$rating}) berhasil disimpan.");
    }





    /**
     * Hapus record performance appraisal tahun tertentu
     */
    public function destroyPerformance(Request $request, string $nik, int $id)
    {
        $employee = Employee::where('nik', $nik)->firstOrFail();
        $record = $employee->performanceAppraisals()->findOrFail($id);
        $deletedYear = $record->year;
        $record->delete();

        // Update performance_current ke tahun terbaru yang masih ada
        $latestRecord = $employee->performanceAppraisals()->orderBy('year', 'desc')->first();
        if ($latestRecord) {
            $employee->performance_current = $latestRecord->rating;
            $employee->save();
        }

        // Otomatis sinkronisasi C1 & C3
        TalentCalculatorService::syncEmployeeTalentSnapshot($employee);

        $tab = $request->input('tab', 'talent-snapshot');

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => $tab])
            ->with('success', "Data Performance Tahun {$deletedYear} berhasil dihapus.");
    }

    /**
     * C2. Update Potential Assessment (POTASS)
     */
    public function updateTalentPotass(Request $request, string $nik)
    {
        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'potass_score_prev' => 'required|string|max:50',
            'potass_period_prev' => 'nullable|string|max:50',
            'potass_position_prev' => 'required|string|max:100',
            'potass_category_prev' => 'required|string|max:50',
            'potass_assessor_prev' => 'required|string|max:100',

            'potass_score_last' => 'required|string|max:50',
            'potass_period_last' => 'nullable|string|max:50',
            'potass_position_last' => 'required|string|max:100',
            'potass_category_last' => 'required|string|max:50',
            'potass_assessor_last' => 'required|string|max:100',
        ]);

        $calcCat = function (string $scoreStr): string {
            $num = (float) preg_replace('/[^0-9.]/', '', $scoreStr);
            if ($num >= 80) return 'High';
            if ($num < 50) return 'Below Average';
            return 'Average';
        };

        $catPrev = $calcCat($validated['potass_score_prev']);
        $catLast = $calcCat($validated['potass_score_last']);
        $potassCurrent = $validated['potass_score_last'] . ' (' . $catLast . ')';

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('UPDATE "karyawan" SET "Tanggal / Periode Asesmen" = ?, "Standar Jabatan" = ?, "Assessor / Penilai" = ?, "Skor POTASS (%)" = ?, "Kategori Potass" = ?, "Potass Terakhir" = ? WHERE "NRP" = ?');
        $stmt->execute([
            $validated['potass_period_last'] ?? '-',
            $validated['potass_position_last'],
            $validated['potass_assessor_last'],
            $validated['potass_score_last'],
            $catLast,
            $potassCurrent,
            $nik,
        ]);

        // Sinkronisasi ke tabel Potass (C6) untuk baris terakhir & sebelumnya
        $potassRows = \Illuminate\Support\Facades\DB::table('Potass')->where('NRP', $nik)->get()->sortBy(function ($r) {
            $ts = strtotime((string)($r->{'Tanggal / Periode Asesmen'} ?? ''));
            return $ts ?: 0;
        })->values();

        if ($potassRows->isNotEmpty()) {
            $lastRow = $potassRows->last();
            $stmtLast = $pdo->prepare('UPDATE "Potass" SET "Tanggal / Periode Asesmen" = ?, "Standar Jabatan" = ?, "Assessor / Penilai" = ?, "Skor POTASS (%)" = ?, "Kategori" = ? WHERE "NRP" = ? AND "No." = ?');
            $stmtLast->execute([
                $validated['potass_period_last'] ?? $lastRow->{'Tanggal / Periode Asesmen'},
                $validated['potass_position_last'],
                $validated['potass_assessor_last'],
                $validated['potass_score_last'],
                $catLast,
                $nik,
                (string)$lastRow->{'No.'},
            ]);
        }

        if ($potassRows->count() >= 2) {
            $prevRow = $potassRows[$potassRows->count() - 2];
            $stmtPrev = $pdo->prepare('UPDATE "Potass" SET "Tanggal / Periode Asesmen" = ?, "Standar Jabatan" = ?, "Assessor / Penilai" = ?, "Skor POTASS (%)" = ?, "Kategori" = ? WHERE "NRP" = ? AND "No." = ?');
            $stmtPrev->execute([
                $validated['potass_period_prev'] ?? $prevRow->{'Tanggal / Periode Asesmen'},
                $validated['potass_position_prev'],
                $validated['potass_assessor_prev'],
                $validated['potass_score_prev'],
                $catPrev,
                $nik,
                (string)$prevRow->{'No.'},
            ]);
        }

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'talent-snapshot'])
            ->with('success', 'Data Potential Assessment POTASS (C2) berhasil diperbarui.');
    }

    /**
     * C3. Update HAV 16 Box & Talent Pool
     */
    public function updateTalentHavBox(Request $request, string $nik)
    {
        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'hav_box_current' => 'required|string|max:50',
            'hav_box_category' => 'required|string|max:150',
            'talent_pool_status' => 'required|string|in:YA,TIDAK',
        ]);

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('UPDATE "karyawan" SET "Posisi HAV 16 Box" = ?, "Label / Kategori Box" = ?, "Status Talent Pool" = ? WHERE "NRP" = ?');
        $stmt->execute([
            $validated['hav_box_current'],
            $validated['hav_box_category'],
            $validated['talent_pool_status'],
            $nik,
        ]);

        // Sinkronisasi ke tabel HAV16Box jika ada barisnya
        $havExists = \Illuminate\Support\Facades\DB::table('HAV16Box')->where('NRP', $nik)->exists();
        if ($havExists) {
            $stmtH = $pdo->prepare('UPDATE "HAV16Box" SET "Posisi HAV 16 Box" = ?, "Label / Kategori Box" = ?, "Status Talent Pool" = ? WHERE "NRP" = ?');
            $stmtH->execute([
                $validated['hav_box_current'],
                $validated['hav_box_category'],
                $validated['talent_pool_status'],
                $nik,
            ]);
        }

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'talent-snapshot'])
            ->with('success', 'Data HAV 16 Box & Status Talent Pool (C3) berhasil diperbarui.');
    }

    /**
     * C4. Store Key Strength
     */
    public function storeKeyStrength(Request $request, string $nik)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404);
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'strength' => 'required|string|max:255',
            'short_description' => 'required|string',
            'source' => 'required|string|max:255',
            'documentation' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf|max:10240',
        ]);

        $docVal = '-';
        if ($request->hasFile('documentation')) {
            $file = $request->file('documentation');
            $cleanNik = preg_replace('/[^a-zA-Z0-9_-]/', '', $nik);
            $filename = 'c4_' . $cleanNik . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $destPath = public_path('uploads/key_strengths');
            $this->safeMoveUploadedFile($file, $destPath, $filename);
            $docVal = '/uploads/key_strengths/' . $filename;
        }

        $nextNo = \Illuminate\Support\Facades\DB::table('KekuatanUtama')->count() + 1;
        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('INSERT INTO "KekuatanUtama" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Nama Kekuatan", "Deskripsi Singkat", "Sumber Validasi", "Dokumentasi URL") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            (string)$nextNo,
            $nik,
            $karyawan->{'Nama Lengkap'} ?? '-',
            $karyawan->Divisi ?? '-',
            $karyawan->Departemen ?? '-',
            $karyawan->Seksi ?? '-',
            $karyawan->Jabatan ?? '-',
            $validated['strength'],
            $validated['short_description'],
            $validated['source'],
            $docVal,
        ]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'talent-snapshot'])
            ->with('success', 'Data Kekuatan Utama (C4) berhasil ditambahkan.');
    }

    /**
     * C4. Update Key Strength
     */
    public function updateKeyStrength(Request $request, string $nik, int $id)
    {
        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'strength' => 'required|string|max:255',
            'short_description' => 'required|string',
            'source' => 'required|string|max:255',
            'documentation' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf|max:10240',
            'remove_documentation' => 'nullable|boolean',
        ]);

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmtSel = $pdo->prepare('SELECT "Dokumentasi URL" FROM "KekuatanUtama" WHERE "NRP" = ? AND "No." = ? LIMIT 1');
        $stmtSel->execute([$nik, (string)$id]);
        $existing = $stmtSel->fetch(\PDO::FETCH_OBJ);
        $docVal = $existing->{'Dokumentasi URL'} ?? '-';

        if ($request->boolean('remove_documentation')) {
            if ($docVal && $docVal !== '-' && file_exists(public_path($docVal))) {
                @unlink(public_path($docVal));
            }
            $docVal = '-';
        } elseif ($request->hasFile('documentation')) {
            if ($docVal && $docVal !== '-' && file_exists(public_path($docVal))) {
                @unlink(public_path($docVal));
            }
            $file = $request->file('documentation');
            $cleanNik = preg_replace('/[^a-zA-Z0-9_-]/', '', $nik);
            $filename = 'c4_' . $cleanNik . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $destPath = public_path('uploads/key_strengths');
            $this->safeMoveUploadedFile($file, $destPath, $filename);
            $docVal = '/uploads/key_strengths/' . $filename;
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('UPDATE "KekuatanUtama" SET "Nama Kekuatan" = ?, "Deskripsi Singkat" = ?, "Sumber Validasi" = ?, "Dokumentasi URL" = ? WHERE "NRP" = ? AND "No." = ?');
        $stmt->execute([
            $validated['strength'],
            $validated['short_description'],
            $validated['source'],
            $docVal ?: '-',
            $nik,
            (string)$id,
        ]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'talent-snapshot'])
            ->with('success', 'Data Kekuatan Utama (C4) berhasil diperbarui.');
    }

    /**
     * C4. Destroy Key Strength
     */
    public function destroyKeyStrength(string $nik, int $id)
    {
        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('DELETE FROM "KekuatanUtama" WHERE "NRP" = ? AND "No." = ?');
        $stmt->execute([$nik, (string) $id]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'talent-snapshot'])
            ->with('success', 'Data Kekuatan Utama (C4) berhasil dihapus.');
    }

    /**
     * C5. Update Flying Risk Assessment berdasarkan C5flyrisk.png
     */
    public function updateTalentFlyingRisk(Request $request, string $nik)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404);
        }

        $growth = $request->input('flying_risk_career_growth', 'Some opportunities, but limited');
        $market = $request->input('flying_risk_job_market', 'Moderate demand');
        $comp = $request->input('flying_risk_compensation', 'At industry standard');

        $calc = TalentCalculatorService::calculateFlyingRisk($growth, $market, $comp);

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $exists = \Illuminate\Support\Facades\DB::table('Flyingrisk')->where('NRP', $nik)->exists();
        if ($exists) {
            $stmt = $pdo->prepare('UPDATE "Flyingrisk" SET "Careergrowthpotential" = ?, "Jobmarketdemand" = ?, "CompensationCompetitiveness" = ?, "SkorTotal" = ?, "Kategori" = ?, "Alasan" = ? WHERE "NRP" = ?');
            $stmt->execute([
                $calc['career_growth'],
                $calc['job_market'],
                $calc['compensation'],
                (string) $calc['total_score'],
                $calc['risk_level'],
                $calc['interpretation'],
                $nik,
            ]);
        } else {
            $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "Flyingrisk"')->m ?? 0);
            $stmt = $pdo->prepare('INSERT INTO "Flyingrisk" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Careergrowthpotential", "Jobmarketdemand", "CompensationCompetitiveness", "SkorTotal", "Kategori", "Alasan") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                (string) ($maxNo + 1),
                $nik,
                $karyawan->{'Nama Lengkap'} ?? '-',
                $karyawan->Divisi ?? '-',
                $karyawan->Departemen ?? '-',
                $karyawan->Seksi ?? '-',
                $karyawan->Jabatan ?? '-',
                $calc['career_growth'],
                $calc['job_market'],
                $calc['compensation'],
                (string) $calc['total_score'],
                $calc['risk_level'],
                $calc['interpretation'],
            ]);
        }

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'talent-snapshot'])
            ->with('success', 'Data Flying Risk Assessment (C5) berhasil diperbarui (' . $calc['risk_level'] . ' - Skor: ' . $calc['total_score'] . '/6).');
    }

    /**
     * C6. Store Talent Assessment (Riwayat POTASS & 8 Behavior Competencies)
     * Otomatis sinkronisasi ke C2 (POTASS) dan C3 (HAV 16 Box)
     */
    public function storeTalentAssessment(Request $request, string $nik)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404);
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'assessment_date' => 'required|string|max:50',
            'position_standard' => 'required|string|max:100',
            'assessor' => 'required|string|max:100',
            'b1_vision_business' => 'nullable|numeric|min:1|max:5',
            'b2_customer_focus' => 'nullable|numeric|min:1|max:5',
            'b3_interpersonal_skill' => 'nullable|numeric|min:1|max:5',
            'b4_analysis_judgment' => 'nullable|numeric|min:1|max:5',
            'b5_planning_driving' => 'nullable|numeric|min:1|max:5',
            'b6_leading_motivating' => 'nullable|numeric|min:1|max:5',
            'b7_teamwork' => 'nullable|numeric|min:1|max:5',
            'b8_drive_courage_integrity' => 'nullable|numeric|min:1|max:5',
            'potass_score' => 'nullable|string|max:50',
            'category' => 'nullable|string|max:50',
        ]);

        $comp = TalentCalculatorService::calculateBehaviorCompetency($validated);
        $pctStr = round($comp['percentage']) . '%';
        $nextNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "Potass"')->m ?? 0) + 1;
        $tsDate = strtotime($validated['assessment_date']);
        $formattedC6Date = $tsDate ? date('d-F-Y', $tsDate) : $validated['assessment_date'];

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('INSERT INTO "Potass" ("No.", "NRP", "Nama Lengkap", "Departemen", "Seksi", "Jabatan", "Tanggal / Periode Asesmen", "Standar Jabatan", "Assessor / Penilai", "Vision & Bus. Sense (15%)", "Cust. Focus (15%)", "Interpers. Skill (10%)", "Analysis & Judgment (10%)", "Plan. & Drvg Act. (10%)", "Leading & Motivating (15%)", "Teamwork (10%)", "Drive, Courg & Integ. (15%)", "Skor Tertimbang", "Skor POTASS (%)", "Kolom HAV", "Kategori", "Catatan") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            (string)$nextNo,
            $nik,
            $karyawan->{'Nama Lengkap'} ?? '-',
            $karyawan->Departemen ?? '-',
            $karyawan->Seksi ?? '-',
            $karyawan->Jabatan ?? '-',
            $formattedC6Date,
            $validated['position_standard'],
            $validated['assessor'],
            (string)$comp['scores']['b1'],
            (string)$comp['scores']['b2'],
            (string)$comp['scores']['b3'],
            (string)$comp['scores']['b4'],
            (string)$comp['scores']['b5'],
            (string)$comp['scores']['b6'],
            (string)$comp['scores']['b7'],
            (string)$comp['scores']['b8'],
            (string)$comp['weighted_score'],
            $pctStr,
            (string)$comp['kolom_hav'],
            (string)$comp['category'],
            '-',
        ]);

        TalentCalculatorService::syncPotassToGapAndReview($nik);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'talent-snapshot'])
            ->with('success', 'Data Riwayat POTASS Assessment (C6) berhasil ditambahkan.');
    }

    /**
     * C6. Update Talent Assessment (Riwayat POTASS & 8 Behavior Competencies)
     */
    public function updateTalentAssessment(Request $request, string $nik, int $id)
    {
        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'assessment_date' => 'required|string|max:50',
            'position_standard' => 'required|string|max:100',
            'assessor' => 'required|string|max:100',
            'b1_vision_business' => 'nullable|numeric|min:1|max:5',
            'b2_customer_focus' => 'nullable|numeric|min:1|max:5',
            'b3_interpersonal_skill' => 'nullable|numeric|min:1|max:5',
            'b4_analysis_judgment' => 'nullable|numeric|min:1|max:5',
            'b5_planning_driving' => 'nullable|numeric|min:1|max:5',
            'b6_leading_motivating' => 'nullable|numeric|min:1|max:5',
            'b7_teamwork' => 'nullable|numeric|min:1|max:5',
            'b8_drive_courage_integrity' => 'nullable|numeric|min:1|max:5',
            'potass_score' => 'nullable|string|max:50',
            'category' => 'nullable|string|max:50',
        ]);

        $comp = TalentCalculatorService::calculateBehaviorCompetency($validated);
        $pctStr = round($comp['percentage']) . '%';
        $tsDate = strtotime($validated['assessment_date']);
        $formattedC6Date = $tsDate ? date('d-F-Y', $tsDate) : $validated['assessment_date'];

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('UPDATE "Potass" SET "Tanggal / Periode Asesmen" = ?, "Standar Jabatan" = ?, "Assessor / Penilai" = ?, "Vision & Bus. Sense (15%)" = ?, "Cust. Focus (15%)" = ?, "Interpers. Skill (10%)" = ?, "Analysis & Judgment (10%)" = ?, "Plan. & Drvg Act. (10%)" = ?, "Leading & Motivating (15%)" = ?, "Teamwork (10%)" = ?, "Drive, Courg & Integ. (15%)" = ?, "Skor Tertimbang" = ?, "Skor POTASS (%)" = ?, "Kolom HAV" = ?, "Kategori" = ? WHERE "NRP" = ? AND "No." = ?');
        $stmt->execute([
            $formattedC6Date,
            $validated['position_standard'],
            $validated['assessor'],
            (string)$comp['scores']['b1'],
            (string)$comp['scores']['b2'],
            (string)$comp['scores']['b3'],
            (string)$comp['scores']['b4'],
            (string)$comp['scores']['b5'],
            (string)$comp['scores']['b6'],
            (string)$comp['scores']['b7'],
            (string)$comp['scores']['b8'],
            (string)$comp['weighted_score'],
            $pctStr,
            (string)$comp['kolom_hav'],
            (string)$comp['category'],
            $nik,
            (string)$id,
        ]);

        TalentCalculatorService::syncPotassToGapAndReview($nik);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'talent-snapshot'])
            ->with('success', 'Data Riwayat POTASS Assessment (C6) berhasil diperbarui.');
    }

    /**
     * C6. Destroy Talent Assessment (Riwayat POTASS)
     */
    public function destroyTalentAssessment(string $nik, int $id)
    {
        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('DELETE FROM "Potass" WHERE "No." = ? AND "NRP" = ?');
        $stmt->execute([(string) $id, $nik]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'talent-snapshot'])
            ->with('success', 'Data Riwayat POTASS Assessment (C6) berhasil dihapus.');
    }

    /**
     * Update Individual Career Plan (Arah Karir)
     */
    public function updateCareerPlan(Request $request, string $nik)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        $request->validate([
            'interested_area' => 'nullable|string|max:255',
            'recommended_career_path' => 'nullable|string|max:100',
            'next_possible_position' => 'nullable|string|max:255',
            'next_possible_department' => 'nullable|string|max:255',
            'career_projection' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $existing = \Illuminate\Support\Facades\DB::selectOne('SELECT "No." FROM "ProyeksiKarir" WHERE "NRP" = ? LIMIT 1', [$nik]);

        $interestedArea = trim((string) ($request->input('interested_area') ?? '-')) ?: '-';
        $recommendedPath = trim((string) ($request->input('recommended_career_path') ?? '-')) ?: '-';
        $nextPos = trim((string) ($request->input('next_possible_position') ?? '-')) ?: '-';
        $nextDept = trim((string) ($request->input('next_possible_department') ?? '-')) ?: '-';
        $projection = trim((string) ($request->input('career_projection') ?? '-')) ?: '-';
        $notes = trim((string) ($request->input('notes') ?? '-')) ?: '-';

        if ($existing) {
            $stmt = $pdo->prepare('UPDATE "ProyeksiKarir" SET "Area yang Diminati Karyawan" = ?, "Jalur Karir yang Direkomendasikan" = ?, "Kemungkinan Jabatan Berikutnya" = ?, "Departemen Berikutnya" = ?, "Proyeksi Puncak Karir" = ?, "Catatan Arah Karir" = ? WHERE "NRP" = ?');
            $stmt->execute([
                $interestedArea,
                $recommendedPath,
                $nextPos,
                $nextDept,
                $projection,
                $notes,
                $nik,
            ]);
        } else {
            $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "ProyeksiKarir"')->m ?? 0);
            $stmt = $pdo->prepare('INSERT INTO "ProyeksiKarir" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Jabatan", "Area yang Diminati Karyawan", "Jalur Karir yang Direkomendasikan", "Kemungkinan Jabatan Berikutnya", "Departemen Berikutnya", "Proyeksi Puncak Karir", "Catatan Arah Karir") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                (string) ($maxNo + 1),
                $nik,
                $karyawan->{'Nama Lengkap'} ?? '-',
                $karyawan->Divisi ?? '-',
                $karyawan->Departemen ?? '-',
                $karyawan->Jabatan ?? '-',
                $interestedArea,
                $recommendedPath,
                $nextPos,
                $nextDept,
                $projection,
                $notes,
            ]);
        }

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'individual-careerplan'])
            ->with('success', 'Informasi Arah Karir (D1) berhasil diperbarui.');
    }

    /**
     * Store new Job Class Plan.
     */
    public function storeJobClassPlan(Request $request, string $nik)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'plan_year' => 'required|string|max:10',
            'projected_age' => 'required|integer',
            'job_class' => 'required|string|max:20',
            'grade' => 'required|string|max:20',
            'change_type' => 'required|string|max:100',
            'target_position' => 'nullable|string|max:255',
            'target_department' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "RencanaJob"')->m ?? 0);

        $stmt = $pdo->prepare('INSERT INTO "RencanaJob" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Tahun Rencana", "Usia (Proyeksi)", "Job Class Rencana", "Grade Rencana", "Jenis Perubahan", "Target Jabatan", "Target Departemen", "Keterangan") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            (string) ($maxNo + 1),
            $nik,
            $karyawan->{'Nama Lengkap'} ?? '-',
            $karyawan->Divisi ?? '-',
            $karyawan->Departemen ?? '-',
            $validated['plan_year'],
            (string) $validated['projected_age'],
            $validated['job_class'],
            $validated['grade'],
            $validated['change_type'],
            trim((string) ($validated['target_position'] ?? '-')) ?: '-',
            trim((string) ($validated['target_department'] ?? '-')) ?: '-',
            trim((string) ($validated['notes'] ?? '-')) ?: '-',
        ]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'individual-careerplan'])
            ->with('success', 'Rencana Job Class & Grade (D2) berhasil ditambahkan.');
    }

    /**
     * Update Job Class Plan.
     */
    public function updateJobClassPlan(Request $request, string $nik, int $id)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'plan_year' => 'required|string|max:10',
            'projected_age' => 'required|integer',
            'job_class' => 'required|string|max:20',
            'grade' => 'required|string|max:20',
            'change_type' => 'required|string|max:100',
            'target_position' => 'nullable|string|max:255',
            'target_department' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('UPDATE "RencanaJob" SET "Tahun Rencana" = ?, "Usia (Proyeksi)" = ?, "Job Class Rencana" = ?, "Grade Rencana" = ?, "Jenis Perubahan" = ?, "Target Jabatan" = ?, "Target Departemen" = ?, "Keterangan" = ? WHERE "NRP" = ? AND "No." = ?');
        $stmt->execute([
            $validated['plan_year'],
            (string) $validated['projected_age'],
            $validated['job_class'],
            $validated['grade'],
            $validated['change_type'],
            trim((string) ($validated['target_position'] ?? '-')) ?: '-',
            trim((string) ($validated['target_department'] ?? '-')) ?: '-',
            trim((string) ($validated['notes'] ?? '-')) ?: '-',
            $nik,
            (string) $id,
        ]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'individual-careerplan'])
            ->with('success', 'Rencana Job Class & Grade (D2) berhasil diperbarui.');
    }

    /**
     * Delete Job Class Plan.
     */
    public function destroyJobClassPlan(string $nik, int $id)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('DELETE FROM "RencanaJob" WHERE "NRP" = ? AND "No." = ?');
        $stmt->execute([$nik, (string) $id]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'individual-careerplan'])
            ->with('success', 'Rencana Job Class & Grade (D2) berhasil dihapus.');
    }

    /**
     * Store new Succession Position (E1).
     */
    public function storeSuccessionPosition(Request $request, string $nik)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'target_position' => 'required|string|max:255',
            'division' => 'nullable|string|max:255',
            'department' => 'required|string|max:255',
            'section' => 'nullable|string|max:255',
            'position_level' => 'required|string|max:100',
            'reason' => 'nullable|string',
            'needed_at' => 'required|string|max:50',
            'is_active' => 'nullable|boolean',
        ]);

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "PosisiSuksesi"')->m ?? 0);
        $statusAktif = (!$request->has('is_active') || (bool) $request->input('is_active')) ? 'Aktif' : 'Tidak Aktif';

        $stmt = $pdo->prepare('INSERT INTO "PosisiSuksesi" ("No.", "NRP", "Nama Lengkap", "Jabatan yang Disiapkan untuk Suksesi", "Divisi", "Departemen", "Seksi", "Level Jabatan", "Alasan Disiapkan untuk Suksesi", "Dibutuhkan Pada", "Status Aktif") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            (string) ($maxNo + 1),
            $nik,
            $karyawan->{'Nama Lengkap'} ?? '-',
            $validated['target_position'],
            trim((string) ($validated['division'] ?? ($karyawan->Divisi ?? '-'))) ?: '-',
            trim((string) ($validated['department'] ?? ($karyawan->Departemen ?? '-'))) ?: '-',
            trim((string) ($validated['section'] ?? ($karyawan->Seksi ?? '-'))) ?: '-',
            $validated['position_level'],
            trim((string) ($validated['reason'] ?? '-')) ?: '-',
            $validated['needed_at'],
            $statusAktif,
        ]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'status-suksesi'])
            ->with('success', 'Posisi jabatan suksesi (E1) berhasil ditambahkan.');
    }

    /**
     * Update Succession Position (E1).
     */
    public function updateSuccessionPosition(Request $request, string $nik, int $id)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'target_position' => 'required|string|max:255',
            'division' => 'nullable|string|max:255',
            'department' => 'required|string|max:255',
            'section' => 'nullable|string|max:255',
            'position_level' => 'required|string|max:100',
            'reason' => 'nullable|string',
            'needed_at' => 'required|string|max:50',
            'is_active' => 'nullable|boolean',
        ]);

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $statusAktif = (!$request->has('is_active') || (bool) $request->input('is_active')) ? 'Aktif' : 'Tidak Aktif';

        $stmt = $pdo->prepare('UPDATE "PosisiSuksesi" SET "Jabatan yang Disiapkan untuk Suksesi" = ?, "Divisi" = ?, "Departemen" = ?, "Seksi" = ?, "Level Jabatan" = ?, "Alasan Disiapkan untuk Suksesi" = ?, "Dibutuhkan Pada" = ?, "Status Aktif" = ? WHERE "NRP" = ? AND "No." = ?');
        $stmt->execute([
            $validated['target_position'],
            trim((string) ($validated['division'] ?? '-')) ?: '-',
            trim((string) ($validated['department'] ?? '-')) ?: '-',
            trim((string) ($validated['section'] ?? '-')) ?: '-',
            $validated['position_level'],
            trim((string) ($validated['reason'] ?? '-')) ?: '-',
            $validated['needed_at'],
            $statusAktif,
            $nik,
            (string) $id,
        ]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'status-suksesi'])
            ->with('success', 'Posisi jabatan suksesi (E1) berhasil diperbarui.');
    }

    /**
     * Delete Succession Position (E1).
     */
    public function destroySuccessionPosition(string $nik, int $id)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('DELETE FROM "PosisiSuksesi" WHERE "NRP" = ? AND "No." = ?');
        $stmt->execute([$nik, (string) $id]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'status-suksesi'])
            ->with('success', 'Posisi jabatan suksesi (E1) berhasil dihapus.');
    }

    /**
     * Store new Succession Candidate (E2).
     */
    public function storeSuccessionCandidate(Request $request, string $nik)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'candidate_nrp' => 'nullable|string|max:50',
            'candidate_name' => 'required|string|max:255',
            'division' => 'nullable|string|max:255',
            'current_department' => 'required|string|max:255',
            'section' => 'nullable|string|max:255',
            'current_position' => 'required|string|max:255',
            'readiness' => 'required|string|max:50',
            'needed_at' => 'required|string|max:50',
            'ranking' => 'required|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "CalonPengganti"')->m ?? 0);

        $stmt = $pdo->prepare('INSERT INTO "CalonPengganti" ("No.", "NRP", "Nama Kandidat", "Divisi", "Departemen", "Seksi", "Jabatan Saat Ini", "Kesiapan", "Kapan Dibutuhkan", "Peringkat Suksesor", "Catatan", "NRP KARYAWAN YANG MAU DIGANTI", "NAMA") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            (string) ($maxNo + 1),
            trim((string) ($validated['candidate_nrp'] ?? '-')) ?: '-',
            $validated['candidate_name'],
            trim((string) ($validated['division'] ?? '-')) ?: '-',
            trim((string) ($validated['current_department'] ?? '-')) ?: '-',
            trim((string) ($validated['section'] ?? '-')) ?: '-',
            $validated['current_position'],
            $validated['readiness'],
            $validated['needed_at'],
            (string) $validated['ranking'],
            trim((string) ($validated['notes'] ?? '-')) ?: '-',
            $nik,
            $karyawan->{'Nama Lengkap'} ?? '-',
        ]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'status-suksesi'])
            ->with('success', 'Calon pengganti suksesi (E2) berhasil ditambahkan.');
    }

    /**
     * Update Succession Candidate (E2).
     */
    public function updateSuccessionCandidate(Request $request, string $nik, int $id)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'candidate_nrp' => 'nullable|string|max:50',
            'candidate_name' => 'required|string|max:255',
            'division' => 'nullable|string|max:255',
            'current_department' => 'required|string|max:255',
            'section' => 'nullable|string|max:255',
            'current_position' => 'required|string|max:255',
            'readiness' => 'required|string|max:50',
            'needed_at' => 'required|string|max:50',
            'ranking' => 'required|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('UPDATE "CalonPengganti" SET "NRP" = ?, "Nama Kandidat" = ?, "Divisi" = ?, "Departemen" = ?, "Seksi" = ?, "Jabatan Saat Ini" = ?, "Kesiapan" = ?, "Kapan Dibutuhkan" = ?, "Peringkat Suksesor" = ?, "Catatan" = ? WHERE "NRP KARYAWAN YANG MAU DIGANTI" = ? AND "No." = ?');
        $stmt->execute([
            trim((string) ($validated['candidate_nrp'] ?? '-')) ?: '-',
            $validated['candidate_name'],
            trim((string) ($validated['division'] ?? '-')) ?: '-',
            trim((string) ($validated['current_department'] ?? '-')) ?: '-',
            trim((string) ($validated['section'] ?? '-')) ?: '-',
            $validated['current_position'],
            $validated['readiness'],
            $validated['needed_at'],
            (string) $validated['ranking'],
            trim((string) ($validated['notes'] ?? '-')) ?: '-',
            $nik,
            (string) $id,
        ]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'status-suksesi'])
            ->with('success', 'Data calon pengganti suksesi (E2) berhasil diperbarui.');
    }

    /**
     * Delete Succession Candidate (E2).
     */
    public function destroySuccessionCandidate(string $nik, int $id)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('DELETE FROM "CalonPengganti" WHERE "NRP KARYAWAN YANG MAU DIGANTI" = ? AND "No." = ?');
        $stmt->execute([$nik, (string) $id]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'status-suksesi'])
            ->with('success', 'Calon pengganti suksesi (E2) berhasil dihapus.');
    }

    /**
     * Development Gap: Update Target Position & Method
     */
    public function updateDevelopmentGapTarget(Request $request, string $nik)
    {
        $employee = Employee::where('nik', $nik)->firstOrFail();

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'target_position_gap' => 'required|string|max:255',
            'target_department_gap' => 'required|string|max:255',
            'gap_method' => 'required|string|max:255',
        ]);

        $employee->update($validated);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'development-gap'])
            ->with('success', 'Informasi Target Posisi & Metode Gap berhasil diperbarui.');
    }

    /**
     * Development Gap: Store Competency Gap
     */
    public function storeCompetencyGap(Request $request, string $nik)
    {
        $employee = Employee::where('nik', $nik)->firstOrFail();

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'competency' => 'required|string|max:255',
            'competency_type' => 'nullable|string|in:Manajerial,Technical',
            'current_level' => 'required|integer|min:1|max:5',
            'current_desc' => 'nullable|string|max:255',
            'standard_level' => 'required|integer|min:1|max:5',
            'standard_desc' => 'nullable|string|max:255',
            'expected_improvement' => 'nullable|string',
        ]);

        if (empty($validated['competency_type'])) {
            $validated['competency_type'] = 'Manajerial';
        }

        $gap = max(0, $validated['standard_level'] - $validated['current_level']);
        $validated['gap'] = $gap;
        $validated['gap_severity'] = $gap >= 2 ? 'Tinggi' : ($gap === 1 ? 'Sedang' : 'Rendah');

        $maxOrder = $employee->competencyGaps()->max('order_no') ?? 0;
        $validated['order_no'] = $maxOrder + 1;

        $employee->competencyGaps()->create($validated);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'development-gap'])
            ->with('success', 'Gap kompetensi baru berhasil ditambahkan.');
    }

    /**
     * Development Gap: Update Competency Gap
     */
    public function updateCompetencyGap(Request $request, string $nik, int $id)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'competency' => 'required|string|max:255',
            'competency_type' => 'nullable|string|in:Manajerial,Technical',
            'current_level' => 'required|integer|min:1|max:5',
            'current_desc' => 'nullable|string|max:255',
            'standard_level' => 'required|integer|min:1|max:5',
            'standard_desc' => 'nullable|string|max:255',
            'expected_improvement' => 'nullable|string',
        ]);

        $compType = ($validated['competency_type'] ?? 'Manajerial') === 'Technical' ? 'Technical' : 'Manajerial';
        $targetTable = $compType === 'Technical' ? 'DetailGapTechnical' : 'DetailGapManajerial';

        $curr = (int) $validated['current_level'];
        $target = (int) $validated['standard_level'];
        $gap = $target - $curr;
        $sev = abs($gap) >= 2 ? 'Tinggi' : (abs($gap) === 1 ? 'Sedang' : 'Rendah');

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare("UPDATE \"{$targetTable}\" SET \"Kompetensi\" = ?, \"LevelSaatIni\" = ?, \"Deskripsi Singkat(2)\" = ?, \"TargetLevel\" = ?, \"Deskripsi Singkat(3)\" = ?, \"Gap\" = ?, \"Tingkat Gap\" = ?, \"Harapan\" = ? WHERE \"NRP\" = ? AND \"No.\" = ?");
        $stmt->execute([
            $validated['competency'],
            (string) $curr,
            trim((string) ($validated['current_desc'] ?? '-')) ?: '-',
            (string) $target,
            trim((string) ($validated['standard_desc'] ?? '-')) ?: '-',
            (string) $gap,
            $sev,
            trim((string) ($validated['expected_improvement'] ?? '-')) ?: '-',
            $nik,
            (string) $id,
        ]);

        $revTable = ($validated['competency_type'] ?? 'Manajerial') === 'Technical' ? 'ReviewPengembanganTechnical' : 'ReviewPengembanganManajerial';
        $revCompCol = ($validated['competency_type'] ?? 'Manajerial') === 'Technical' ? 'Kompetensi Technical' : 'Kompetensi Manajerial';
        $expImp = trim((string) ($validated['expected_improvement'] ?? '-')) ?: '-';
        $currDescSync = trim((string) ($validated['current_desc'] ?? '-')) ?: '-';
        $stdDescSync = trim((string) ($validated['standard_desc'] ?? '-')) ?: '-';
        $pdo->prepare("UPDATE \"{$revTable}\" SET \"Deskripsi (2)\" = ?, \"Deskripsi (3)\" = ?, \"Catatan Reviewer\" = ? WHERE \"NRP\" = ? AND LOWER(TRIM(\"{$revCompCol}\")) = LOWER(TRIM(?))")
            ->execute([$currDescSync, $stdDescSync, $expImp, $nik, $validated['competency']]);

        if ($compType === 'Manajerial') {
            TalentCalculatorService::syncGapToPotass($nik, $validated['competency'], $curr);
        }

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'development-gap'])
            ->with('success', 'Data gap kompetensi berhasil diperbarui.');
    }

    /**
     * Development Gap: Delete Competency Gap
     */
    public function destroyCompetencyGap(string $nik, int $id)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();

        // 1. Cek di DetailGapManajerial dan ReviewPengembanganManajerial
        $stmtSel = $pdo->prepare('SELECT "Kompetensi" FROM "DetailGapManajerial" WHERE "NRP" = ? AND "No." = ? LIMIT 1');
        $stmtSel->execute([$nik, (string) $id]);
        $deletedManComp = $stmtSel->fetchColumn();

        $revManCols = collect(\Illuminate\Support\Facades\DB::select('PRAGMA table_info("ReviewPengembanganManajerial")'))->pluck('name')->all();
        $revManCompCol = collect(['Kompetensi Manajerial', 'Kompetensi', 'Kompetensi yang Dikembangkan'])->first(fn($c) => in_array($c, $revManCols, true));
        if (!$deletedManComp && $revManCompCol) {
            $stmtRevSel = $pdo->prepare("SELECT \"{$revManCompCol}\" FROM \"ReviewPengembanganManajerial\" WHERE \"NRP\" = ? AND \"No.\" = ? LIMIT 1");
            $stmtRevSel->execute([$nik, (string) $id]);
            $deletedManComp = $stmtRevSel->fetchColumn();
        }

        $stmtMan = $pdo->prepare('DELETE FROM "DetailGapManajerial" WHERE "NRP" = ? AND "No." = ?');
        $stmtMan->execute([$nik, (string) $id]);
        $deletedAnyMan = $stmtMan->rowCount() > 0;

        if ($deletedManComp) {
            $stmtManByName = $pdo->prepare('DELETE FROM "DetailGapManajerial" WHERE "NRP" = ? AND LOWER(TRIM("Kompetensi")) = LOWER(TRIM(?))');
            $stmtManByName->execute([$nik, (string) $deletedManComp]);
            if ($stmtManByName->rowCount() > 0) {
                $deletedAnyMan = true;
            }
            if ($revManCompCol) {
                $stmtRevDel = $pdo->prepare("DELETE FROM \"ReviewPengembanganManajerial\" WHERE \"NRP\" = ? AND LOWER(TRIM(\"{$revManCompCol}\")) = LOWER(TRIM(?))");
                $stmtRevDel->execute([$nik, (string) $deletedManComp]);
                if ($stmtRevDel->rowCount() > 0) {
                    $deletedAnyMan = true;
                }
            }
        }
        $pdo->prepare('DELETE FROM "ReviewPengembanganManajerial" WHERE "NRP" = ? AND "No." = ?')->execute([$nik, (string) $id]);

        if ($deletedAnyMan && $deletedManComp) {
            TalentCalculatorService::syncGapToPotass($nik, (string) $deletedManComp, 0);
        }

        // 2. Cek di DetailGapTechnical dan ReviewPengembanganTechnical
        $stmtTech = $pdo->prepare('DELETE FROM "DetailGapTechnical" WHERE "NRP" = ? AND "No." = ?');
        $stmtTech->execute([$nik, (string) $id]);
        $pdo->prepare('DELETE FROM "ReviewPengembanganTechnical" WHERE "NRP" = ? AND "No." = ?')->execute([$nik, (string) $id]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'development-gap'])
            ->with('success', 'Data gap kompetensi berhasil dihapus.');
    }

    /**
     * IDP: Update Readiness Summary
     */
    public function updateIdpSummary(Request $request, string $nik)
    {
        $employee = Employee::where('nik', $nik)->firstOrFail();

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'readiness_level' => 'required|string|max:20',
            'idp_readiness_desc' => 'required|string|max:100',
            'retirement_year' => 'nullable|string|max:20',
            'idp_primary_goal' => 'nullable|string',
        ]);

        $employee->update($validated);

        $msg = ($validated['readiness_level'] === '-' || empty($validated['readiness_level']))
            ? 'Ringkasan Kesiapan & Fokus IDP berhasil dihapus/direset.'
            : 'Ringkasan Kesiapan & Fokus IDP berhasil diperbarui.';

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'individual-developmentplan'])
            ->with('success', $msg);
    }

    /**
     * Sinkronisasi dua arah antara IDP Action Plans dan Development Reviews.
     * Memastikan jumlah dan daftar kompetensi di IDP dan Review Pengembangan selalu sama persis
     * (1 baris Review per 1 Kompetensi unik di IDP).
     */
    private function syncIdpAndReviews(Employee $employee): void
    {
        $idpPlans = $employee->idpActionPlans()->get();
        $reviews = $employee->developmentReviews()->get();

        // Jika IDP kosong tetapi ada Review, buatkan IDP dari Review
        if ($idpPlans->isEmpty() && $reviews->isNotEmpty()) {
            foreach ($reviews as $rev) {
                $isDone = ($rev->status === 'Meningkat' || (int)$rev->current_level >= (int)$rev->target_level);
                $employee->idpActionPlans()->create([
                    'order_no' => $rev->order_no ?? 1,
                    'competency' => $rev->competency,
                    'competency_type' => $rev->competency_type ?: 'Manajerial',
                    'specific_goal' => 'Pengembangan kompetensi ' . $rev->competency,
                    'development_methods' => 'Training, On the Job',
                    'activity_program' => 'Pelatihan dan implementasi ' . $rev->competency,
                    'pic_supporter' => 'Atasan Langsung',
                    'start_date' => 'Jun 2026',
                    'end_date' => 'Mei 2027',
                    'success_indicator' => 'Tingkat kompetensi ' . $rev->competency . ' mencapai target.',
                    'status' => $isDone ? 'Selesai' : 'On Progress',
                    'progress_percent' => $isDone ? 100 : 70,
                ]);
            }
            return;
        }

        // Kelompokkan IDP berdasarkan nama kompetensi unik (case-insensitive)
        $idpGroupedByComp = [];
        foreach ($idpPlans as $p) {
            $key = strtolower(trim($p->competency));
            if (!isset($idpGroupedByComp[$key])) {
                $idpGroupedByComp[$key] = collect();
            }
            $idpGroupedByComp[$key]->push($p);
        }

        // 1. Bersihkan Review: hapus kompetensi yang tidak ada di IDP, dan hapus duplikat review untuk kompetensi yang sama
        $reviewCompMap = [];
        foreach ($reviews as $rev) {
            $key = strtolower(trim($rev->competency));
            if (!isset($idpGroupedByComp[$key])) {
                $rev->delete();
            } elseif (isset($reviewCompMap[$key])) {
                // Duplikat untuk kompetensi yang sama -> hapus baris duplikat
                $rev->delete();
            } else {
                $reviewCompMap[$key] = $rev;
            }
        }

        // 2. Tambah Review untuk setiap kompetensi unik IDP yang belum ada di Review
        $currentMaxReviewOrder = $employee->developmentReviews()->max('order_no') ?? 0;
        foreach ($idpGroupedByComp as $key => $plansForComp) {
            $firstPlan = $plansForComp->first();
            if (!isset($reviewCompMap[$key])) {
                $currentMaxReviewOrder++;
                $isDone = $plansForComp->every(function($plan) {
                    return in_array(strtolower(trim($plan->status ?? '')), ['selesai', 'completed', 'done']) || (int)($plan->progress_percent ?? 0) >= 100;
                });
                
                $gap = $employee->competencyGaps()->whereRaw('LOWER(competency) = ?', [$key])->first();
                $prevLevel = $gap ? (int)$gap->current_level : 3;
                $targetLevel = $gap ? (int)$gap->standard_level : 5;
                $avgProg = (int) round($plansForComp->avg('progress_percent') ?? 0);
                $currLevel = $isDone ? $targetLevel : ($prevLevel + ($avgProg >= 60 ? 1 : 0));
                $currLevel = min($targetLevel, $currLevel);
                $growth = $currLevel - $prevLevel;
                $status = $growth > 0 ? 'Meningkat' : ($growth === 0 ? 'Stabil' : 'Belum Meningkat');

                $newRev = $employee->developmentReviews()->create([
                    'order_no' => $currentMaxReviewOrder,
                    'period' => 'Juni 2026 – Mei 2027',
                    'competency' => $firstPlan->competency,
                    'competency_type' => $firstPlan->competency_type ?: 'Manajerial',
                    'previous_level' => $prevLevel,
                    'current_level' => $currLevel,
                    'target_level' => $targetLevel,
                    'growth' => $growth,
                    'status' => $status,
                    'reviewer_notes' => 'Tersinkronisasi otomatis dari rencana aksi IDP.',
                ]);
                $reviewCompMap[$key] = $newRev;
            } else {
                // Pastikan competency_type sama jika ada perbedaan
                $existingRev = $reviewCompMap[$key];
                if (!empty($firstPlan->competency_type) && $existingRev->competency_type !== $firstPlan->competency_type) {
                    $existingRev->update(['competency_type' => $firstPlan->competency_type]);
                }
            }
        }
    }

    /**
     * Format date input from HTML datepicker (YYYY-MM-DD) to IDP table format (e.g. Jun 2026 or 15 Jun 2026)
     */
    private function formatIdpDate(?string $dateStr): ?string
    {
        if (empty($dateStr)) return null;
        $dateStr = trim($dateStr);
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $dateStr, $m)) {
            $y = $m[1];
            $mo = (int)$m[2];
            $d = (int)$m[3];
            $months = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
                9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
            ];
            $moName = $months[$mo] ?? 'Jan';
            return $d === 1 ? "{$moName} {$y}" : "{$d} {$moName} {$y}";
        }
        return $dateStr;
    }

    /**
     * IDP: Store Action Plan
     */
    public function storeIdpActionPlan(Request $request, string $nik)
    {
        $profile = \Illuminate\Support\Facades\DB::table('Profile')->where('NRP', $nik)->first();
        if (!$profile) {
            abort(404);
        }

        $pics = $request->input('pic_supporter');
        if (is_array($pics)) {
            $pics = implode(', ', array_filter(array_map('trim', $pics)));
        } else {
            $pics = trim((string)$pics);
        }
        $request->merge(['pic_supporter' => $pics]);

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'competency' => 'required|string|max:255',
            'competency_type' => 'nullable|string|max:50',
            'specific_goal' => 'nullable|string',
            'development_methods' => 'nullable|string|max:255',
            'activity_program' => 'nullable|string',
            'pic_supporter' => 'nullable|string|max:255',
            'start_date' => 'nullable|string|max:50',
            'end_date' => 'nullable|string|max:50',
            'success_indicator' => 'nullable|string',
            'success_indicator_custom' => 'nullable|string',
            'status' => 'nullable|string|max:50',
            'progress_percent' => 'nullable|integer|min:0|max:100',
        ]);

        if ($request->input('success_indicator') === 'custom' && $request->filled('success_indicator_custom')) {
            $validated['success_indicator'] = $request->input('success_indicator_custom');
        }

        $compType = !empty($validated['competency_type']) ? $validated['competency_type'] : 'Manajerial';
        $targetTable = strtolower($compType) === 'technical' ? 'RencanaPengembanganTechnical' : 'RencanaPengembanganManajerial';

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

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne("SELECT MAX(CAST(\"No.\" AS INTEGER)) as m FROM \"{$targetTable}\"")->m ?? 0);
        $stmt = $pdo->prepare("INSERT INTO \"{$targetTable}\" (\"No.\", \"NRP\", \"Nama Lengkap\", \"Divisi\", \"Departemen\", \"Seksi\", \"Jabatan\", \"Kompetensi yang Dikembangkan\", \"Tujuan Spesifik (Target)\", \"Metode Pengembangan\", \"Aktivitas / Program\", \"PIC / Pendukung\", \"Mulai\", \"Selesai\", \"Indikator Keberhasilan\", \"Progres\", \"Status\") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            (string) ($maxNo + 1),
            $nik,
            $profile->{'Nama Lengkap'} ?? '-',
            $profile->Divisi ?? '-',
            $profile->Departemen ?? '-',
            $profile->Seksi ?? '-',
            $profile->Jabatan ?? '-',
            $validated['competency'],
            $validated['specific_goal'] ?? '-',
            $validated['development_methods'] ?: '-',
            $validated['activity_program'] ?: '-',
            $validated['pic_supporter'] ?: '-',
            $startVal,
            $endVal,
            $validated['success_indicator'] ?: '-',
            $progVal . '%',
            $statusVal,
        ]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'individual-developmentplan'])
            ->with('success', 'Rencana Aksi IDP berhasil ditambahkan dan disinkronkan ke Review Pengembangan.');
    }

    /**
     * IDP: Update Action Plan
     */
    public function updateIdpActionPlan(Request $request, string $nik, int $id)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404);
        }

        $pics = $request->input('pic_supporter');
        if (is_array($pics)) {
            $pics = implode(', ', array_filter(array_map('trim', $pics)));
        } else {
            $pics = trim((string)$pics);
        }

        if (empty($pics)) {
            return redirect()->back()->with('error', 'Silakan pilih minimal satu PIC / Pendukung.')->withInput();
        }

        $request->merge(['pic_supporter' => $pics]);

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'competency' => 'required|string|max:255',
            'competency_type' => 'nullable|string|max:50',
            'specific_goal' => 'nullable|string',
            'development_methods' => 'nullable|string|max:255',
            'activity_program' => 'nullable|string',
            'pic_supporter' => 'nullable|string|max:255',
            'start_date' => 'nullable|string|max:50',
            'end_date' => 'nullable|string|max:50',
            'success_indicator' => 'nullable|string',
            'success_indicator_custom' => 'nullable|string',
            'status' => 'nullable|string|max:50',
            'progress_percent' => 'nullable|integer|min:0|max:100',
        ]);

        if ($request->input('success_indicator') === 'custom' && $request->filled('success_indicator_custom')) {
            $validated['success_indicator'] = $request->input('success_indicator_custom');
        }
        unset($validated['success_indicator_custom']);

        $validated['start_date'] = !empty($validated['start_date']) ? date('d F Y', strtotime($validated['start_date'])) : '-';
        $validated['end_date'] = !empty($validated['end_date']) ? date('d F Y', strtotime($validated['end_date'])) : '-';
        $validated['progress_percent'] = isset($validated['progress_percent']) ? (int) $validated['progress_percent'] : 0;
        $validated['status'] = ($validated['status'] ?? null) ?: ($validated['progress_percent'] >= 100 ? 'Completed' : ($validated['progress_percent'] > 0 ? 'On Progress' : 'Not Started'));

        if (empty($validated['competency_type'])) {
            $validated['competency_type'] = 'Manajerial';
        }

        $isTechnical = str_contains(strtolower($validated['competency_type']), 'technical') || str_contains(strtolower($validated['competency_type']), 'teknikal');
        $targetTable = $isTechnical ? 'RencanaPengembanganTechnical' : 'RencanaPengembanganManajerial';

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare("UPDATE \"{$targetTable}\" SET \"Kompetensi yang Dikembangkan\" = ?, \"Tujuan Spesifik (Target)\" = ?, \"Metode Pengembangan\" = ?, \"Aktivitas / Program\" = ?, \"PIC / Pendukung\" = ?, \"Mulai\" = ?, \"Selesai\" = ?, \"Indikator Keberhasilan\" = ?, \"Progres\" = ?, \"Status\" = ? WHERE \"NRP\" = ? AND \"No.\" = ?");
        $stmt->execute([
            $validated['competency'],
            $validated['specific_goal'] ?? '-',
            $validated['development_methods'],
            $validated['activity_program'],
            $validated['pic_supporter'],
            $validated['start_date'],
            $validated['end_date'],
            $validated['success_indicator'] ?? '-',
            $validated['progress_percent'] . '%',
            $validated['status'],
            $nik,
            (string) $id,
        ]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'individual-developmentplan'])
            ->with('success', 'Rencana Aksi IDP berhasil diperbarui.');
    }

    /**
     * IDP: Delete Action Plan
     */
    public function destroyIdpActionPlan(string $nik, int $id)
    {
        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $pdo->prepare('DELETE FROM "RencanaPengembanganManajerial" WHERE "No." = ? AND "NRP" = ?')->execute([(string) $id, $nik]);
        $pdo->prepare('DELETE FROM "RencanaPengembanganTechnical" WHERE "No." = ? AND "NRP" = ?')->execute([(string) $id, $nik]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'individual-developmentplan'])
            ->with('success', "Rencana Aksi IDP berhasil dihapus.");
    }

    /**
     * Riwayat Pelatihan - Store Training History
     */
    public function storeTrainingHistory(Request $request, string $nik)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('Profile')->where('NRP', $nik)->first();
        if (!$karyawan) {
            $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        }
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'training_name' => 'required|string|max:255',
            'start_date' => 'nullable|string|max:50',
            'end_date' => 'nullable|string|max:50',
            'training_date' => 'nullable|string|max:100',
            'category' => 'required|string|max:50',
            'training_type' => 'required|string|max:50',
            'organizer' => 'nullable|string|max:255',
            'duration_hours' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
            'documentation' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf|max:10240',
        ]);

        $docPath = '-';
        if ($request->hasFile('documentation')) {
            $file = $request->file('documentation');
            $cleanNik = preg_replace('/[^a-zA-Z0-9_-]/', '', $nik);
            $filename = 'tr_' . $cleanNik . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $docPath = $this->uploadToDriveOrLocal($file, 'uploads/training_histories', $filename);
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
        $startFormatted = $fmtDate($validated['start_date'] ?? '');
        $endFormatted = !empty($validated['end_date']) ? $fmtDate($validated['end_date']) : $startFormatted;

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $rpCols = collect(\Illuminate\Support\Facades\DB::select('PRAGMA table_info("RiwayatPelatihan")'))->pluck('name')->all();
        $colStart = in_array('Tanggal Mulai', $rpCols) ? 'Tanggal Mulai' : 'TanggalMulai';
        $colEnd = in_array('Tanggal Selesai', $rpCols) ? 'Tanggal Selesai' : 'TanggalSelesai';
        $colDur = in_array('Durasi( Jam)', $rpCols) ? 'Durasi( Jam)' : (in_array('Durasi(Jam)', $rpCols) ? 'Durasi(Jam)' : 'Durasi (Jam)');
        $colDoc = in_array('Bukti Dokumentasi URL', $rpCols) ? 'Bukti Dokumentasi URL' : 'BuktiDokumentasiURL';

        $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "RiwayatPelatihan"')->m ?? 0);
        $rowMap = [
            'No.' => (string) ($maxNo + 1),
            'NRP' => $nik,
            'Nama Lengkap' => $karyawan->{'Nama Lengkap'} ?? '-',
            'Nama Pelatihan' => $validated['training_name'],
            'Kategori' => $validated['category'],
            'Jenis Pelatihan' => $validated['training_type'],
            'Penyelenggara' => trim((string) ($validated['organizer'] ?? '-')) ?: '-',
            $colStart => $startFormatted,
            $colEnd => $endFormatted,
            $colDur => (string) $validated['duration_hours'],
            'Catatan' => trim((string) ($validated['notes'] ?? '-')) ?: '-',
            $colDoc => $docPath,
        ];
        $insCols = array_values(array_intersect(array_keys($rowMap), $rpCols));
        $quotedCols = implode(', ', array_map(fn($c) => "\"{$c}\"", $insCols));
        $placeholders = implode(', ', array_fill(0, count($insCols), '?'));
        $stmt = $pdo->prepare("INSERT INTO \"RiwayatPelatihan\" ({$quotedCols}) VALUES ({$placeholders})");
        $stmt->execute(array_map(fn($c) => $rowMap[$c], $insCols));

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'riwayat-pelatihan'])
            ->with('success', 'Riwayat pelatihan berhasil ditambahkan.');
    }

    /**
     * Riwayat Pelatihan - Update Training History
     */
    public function updateTrainingHistory(Request $request, string $nik, int $id)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('Profile')->where('NRP', $nik)->first();
        if (!$karyawan) {
            $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        }
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'training_name' => 'required|string|max:255',
            'start_date' => 'nullable|string|max:50',
            'end_date' => 'nullable|string|max:50',
            'training_date' => 'nullable|string|max:100',
            'category' => 'required|string|max:50',
            'training_type' => 'required|string|max:50',
            'organizer' => 'nullable|string|max:255',
            'duration_hours' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
            'documentation' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf|max:10240',
            'remove_documentation' => 'nullable|boolean',
        ]);

        $docPath = null;
        if ($request->boolean('remove_documentation')) {
            $docPath = '-';
        } elseif ($request->hasFile('documentation')) {
            $file = $request->file('documentation');
            $cleanNik = preg_replace('/[^a-zA-Z0-9_-]/', '', $nik);
            $filename = 'tr_' . $cleanNik . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $docPath = $this->uploadToDriveOrLocal($file, 'uploads/training_histories', $filename);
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
        $startFormatted = $fmtDate($validated['start_date'] ?? '');
        $endFormatted = !empty($validated['end_date']) ? $fmtDate($validated['end_date']) : $startFormatted;

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $rpCols = collect(\Illuminate\Support\Facades\DB::select('PRAGMA table_info("RiwayatPelatihan")'))->pluck('name')->all();
        $colStart = in_array('Tanggal Mulai', $rpCols) ? 'Tanggal Mulai' : 'TanggalMulai';
        $colEnd = in_array('Tanggal Selesai', $rpCols) ? 'Tanggal Selesai' : 'TanggalSelesai';
        $colDur = in_array('Durasi( Jam)', $rpCols) ? 'Durasi( Jam)' : (in_array('Durasi(Jam)', $rpCols) ? 'Durasi(Jam)' : 'Durasi (Jam)');
        $colDoc = in_array('Bukti Dokumentasi URL', $rpCols) ? 'Bukti Dokumentasi URL' : 'BuktiDokumentasiURL';

        $rowMap = [
            'Nama Pelatihan' => $validated['training_name'],
            'Kategori' => $validated['category'],
            'Jenis Pelatihan' => $validated['training_type'],
            'Penyelenggara' => trim((string) ($validated['organizer'] ?? '-')) ?: '-',
            $colStart => $startFormatted,
            $colEnd => $endFormatted,
            $colDur => (string) $validated['duration_hours'],
            'Catatan' => trim((string) ($validated['notes'] ?? '-')) ?: '-',
        ];
        if ($docPath !== null) {
            $rowMap[$colDoc] = $docPath;
        }
        $updCols = array_values(array_intersect(array_keys($rowMap), $rpCols));
        $setClause = implode(', ', array_map(fn($c) => "\"{$c}\" = ?", $updCols));
        $stmt = $pdo->prepare("UPDATE \"RiwayatPelatihan\" SET {$setClause} WHERE \"NRP\" = ? AND \"No.\" = ?");
        $params = array_map(fn($c) => $rowMap[$c], $updCols);
        $params[] = $nik;
        $params[] = (string) $id;
        $stmt->execute($params);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'riwayat-pelatihan'])
            ->with('success', 'Data riwayat pelatihan berhasil diperbarui.');
    }

    /**
     * Riwayat Pelatihan - Destroy Training History
     */
    public function destroyTrainingHistory(string $nik, int $id)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('DELETE FROM "RiwayatPelatihan" WHERE "NRP" = ? AND "No." = ?');
        $stmt->execute([$nik, (string) $id]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'riwayat-pelatihan'])
            ->with('success', 'Data riwayat pelatihan berhasil dihapus.');
    }

    /**
     * Riwayat Pelatihan (Bagian C) - Store Certification
     */
    public function storeCertification(Request $request, string $nik)
    {
        $profile = \Illuminate\Support\Facades\DB::table('Profile')->where('NRP', $nik)->first();
        if (!$profile) {
            abort(404);
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'issuer' => 'nullable|string|max:255',
            'obtained_date' => 'required|string|max:100',
            'valid_until' => 'nullable|string|max:100',
            'documentation' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf|max:10240',
        ], [
            'name.required' => 'Nama sertifikasi wajib diisi.',
            'obtained_date.required' => 'Tanggal diperoleh wajib diisi.',
            'documentation.file' => 'Dokumen bukti sertifikasi harus berupa berkas file.',
            'documentation.mimes' => 'Format berkas dokumen sertifikasi harus berupa PDF, PNG, JPG, JPEG, atau WEBP.',
            'documentation.max' => 'Ukuran berkas dokumen sertifikasi maksimal 10 MB.',
        ]);

        $obtainedVal = '-';
        if (!empty($validated['obtained_date'])) {
            $ts = strtotime($validated['obtained_date']);
            $obtainedVal = $ts ? date('d F Y', $ts) : $validated['obtained_date'];
        }

        $validUntilVal = '-';
        if (!empty($validated['valid_until'])) {
            $ts = strtotime($validated['valid_until']);
            $validUntilVal = $ts ? date('d F Y', $ts) : $validated['valid_until'];
        }

        $docVal = '-';
        if ($request->hasFile('documentation')) {
            $file = $request->file('documentation');
            $cleanNik = preg_replace('/[^a-zA-Z0-9_-]/', '', $nik);
            $filename = 'cert_' . $cleanNik . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $docVal = $this->uploadToDriveOrLocal($file, 'uploads/certifications', $filename);
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "Sertifikasi"')->m ?? 0);
        $stmt = $pdo->prepare('INSERT INTO "Sertifikasi" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Nama Sertifikasi", "Lembaga Penyelenggara", "Diperoleh", "Tanggal Berakhir", "Bukti Sertifikat URL") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            (string) ($maxNo + 1),
            $nik,
            $profile->{'Nama Lengkap'} ?? '-',
            $profile->Divisi ?? '-',
            $profile->Departemen ?? '-',
            $profile->Seksi ?? '-',
            $profile->Jabatan ?? '-',
            $validated['name'],
            $validated['issuer'] ?? '-',
            $obtainedVal,
            $validUntilVal,
            $docVal,
        ]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'riwayat-pelatihan'])
            ->with('success', 'Data sertifikasi berhasil ditambahkan.');
    }

    /**
     * Riwayat Pelatihan (Bagian C) - Update Certification
     */
    public function updateCertification(Request $request, string $nik, int $id)
    {
        $profile = \Illuminate\Support\Facades\DB::table('Profile')->where('NRP', $nik)->first();
        if (!$profile) {
            abort(404);
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'issuer' => 'nullable|string|max:255',
            'obtained_date' => 'required|string|max:100',
            'valid_until' => 'nullable|string|max:100',
            'documentation' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,pdf|max:10240',
        ], [
            'name.required' => 'Nama sertifikasi wajib diisi.',
            'obtained_date.required' => 'Tanggal diperoleh wajib diisi.',
            'documentation.file' => 'Dokumen bukti sertifikasi harus berupa berkas file.',
            'documentation.mimes' => 'Format berkas dokumen sertifikasi harus berupa PDF, PNG, JPG, JPEG, atau WEBP.',
            'documentation.max' => 'Ukuran berkas dokumen sertifikasi maksimal 10 MB.',
        ]);

        $obtainedVal = '-';
        if (!empty($validated['obtained_date'])) {
            $ts = strtotime($validated['obtained_date']);
            $obtainedVal = $ts ? date('d F Y', $ts) : $validated['obtained_date'];
        }

        $validUntilVal = '-';
        if (!empty($validated['valid_until'])) {
            $ts = strtotime($validated['valid_until']);
            $validUntilVal = $ts ? date('d F Y', $ts) : $validated['valid_until'];
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        if ($request->hasFile('documentation')) {
            $file = $request->file('documentation');
            $cleanNik = preg_replace('/[^a-zA-Z0-9_-]/', '', $nik);
            $filename = 'cert_' . $cleanNik . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $docVal = $this->uploadToDriveOrLocal($file, 'uploads/certifications', $filename);

            $stmt = $pdo->prepare('UPDATE "Sertifikasi" SET "Nama Sertifikasi" = ?, "Lembaga Penyelenggara" = ?, "Diperoleh" = ?, "Tanggal Berakhir" = ?, "Bukti Sertifikat URL" = ? WHERE "No." = ? AND "NRP" = ?');
            $stmt->execute([
                $validated['name'],
                $validated['issuer'] ?? '-',
                $obtainedVal,
                $validUntilVal,
                $docVal,
                (string) $id,
                $nik,
            ]);
        } else {
            $stmt = $pdo->prepare('UPDATE "Sertifikasi" SET "Nama Sertifikasi" = ?, "Lembaga Penyelenggara" = ?, "Diperoleh" = ?, "Tanggal Berakhir" = ? WHERE "No." = ? AND "NRP" = ?');
            $stmt->execute([
                $validated['name'],
                $validated['issuer'] ?? '-',
                $obtainedVal,
                $validUntilVal,
                (string) $id,
                $nik,
            ]);
        }

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'riwayat-pelatihan'])
            ->with('success', 'Data sertifikasi berhasil diperbarui.');
    }

    /**
     * Riwayat Pelatihan (Bagian C) - Destroy Certification
     */
    public function destroyCertification(string $nik, int $id)
    {
        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare('DELETE FROM "Sertifikasi" WHERE "No." = ? AND "NRP" = ?');
        $stmt->execute([(string) $id, $nik]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'riwayat-pelatihan'])
            ->with('success', 'Data sertifikasi berhasil dihapus.');
    }

    /**
     * Store Review Hasil Pengembangan (Manajerial / Technical)
     */
    public function storeDevelopmentReview(Request $request, string $nik)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('Profile')->where('NRP', $nik)->first();
        if (!$karyawan) {
            $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        }
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'competency' => 'required|string|max:255',
            'competency_type' => 'nullable|string|in:Manajerial,Technical',
            'previous_level' => 'required|integer|min:0|max:10',
            'previous_desc' => 'nullable|string',
            'current_level' => 'required|integer|min:0|max:10',
            'current_desc' => 'nullable|string',
            'target_level' => 'required|integer|min:0|max:10',
            'target_desc' => 'nullable|string',
            'status' => 'nullable|string|max:50',
            'reviewer_notes' => 'nullable|string',
        ]);

        $compType = ($validated['competency_type'] ?? 'Manajerial') === 'Technical' ? 'Technical' : 'Manajerial';
        $targetTable = $compType === 'Technical' ? 'DetailGapTechnical' : 'DetailGapManajerial';

        $prev = (int) $validated['previous_level'];
        $curr = (int) $validated['current_level'];
        $target = (int) $validated['target_level'];
        $prevDesc = trim((string) ($validated['previous_desc'] ?? '-')) ?: '-';
        $currDesc = trim((string) ($validated['current_desc'] ?? '-')) ?: '-';
        $targetDesc = trim((string) ($validated['target_desc'] ?? '-')) ?: '-';
        $gap = $target - $curr;
        $sev = abs($gap) >= 2 ? 'Tinggi' : (abs($gap) === 1 ? 'Sedang' : 'Rendah');

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne("SELECT MAX(CAST(\"No.\" AS INTEGER)) as m FROM \"{$targetTable}\"")->m ?? 0);

        $stmt = $pdo->prepare("INSERT INTO \"{$targetTable}\" (\"No.\", \"NRP\", \"Nama Lengkap\", \"Divisi\", \"Departemen\", \"Seksi\", \"Jabatan\", \"Kompetensi\", \"LevelSebelumnya\", \"Deskripsi Singkat(1)\", \"LevelSaatIni\", \"Deskripsi Singkat(2)\", \"TargetLevel\", \"Deskripsi Singkat(3)\", \"Gap\", \"Tingkat Gap\", \"Harapan\") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            (string) ($maxNo + 1),
            $nik,
            $karyawan->{'Nama Lengkap'} ?? '-',
            $karyawan->Divisi ?? '-',
            $karyawan->Departemen ?? '-',
            $karyawan->Seksi ?? '-',
            $karyawan->Jabatan ?? '-',
            $validated['competency'],
            (string) $prev,
            $prevDesc,
            (string) $curr,
            $currDesc,
            (string) $target,
            $targetDesc,
            (string) $gap,
            $sev,
            trim((string) ($validated['reviewer_notes'] ?? '-')) ?: '-',
        ]);

        // Sinkronkan juga ke ReviewPengembanganManajerial / ReviewPengembanganTechnical
        try {
            $revTable = $compType === 'Technical' ? 'ReviewPengembanganTechnical' : 'ReviewPengembanganManajerial';
            $revCols = collect(\Illuminate\Support\Facades\DB::select("PRAGMA table_info(\"{$revTable}\")"))->pluck('name')->all();
            $growth = $curr - $target;
            $statusVal = $growth > 0 ? 'Meningkat' : ($growth === 0 ? 'Stabil' : 'Belum Meningkat');
            $revMaxNo = (int) (\Illuminate\Support\Facades\DB::selectOne("SELECT MAX(CAST(\"No.\" AS INTEGER)) as m FROM \"{$revTable}\"")->m ?? 0);
            $compCol = collect(['Kompetensi', 'Kompetensi Manajerial', 'Kompetensi Technical', 'Kompetensi yang Dikembangkan'])->first(fn($c) => in_array($c, $revCols));
            $rowMap = [
                'No.' => (string) ($revMaxNo + 1),
                'NRP' => $nik,
                'Nama Lengkap' => $karyawan->{'Nama Lengkap'} ?? '-',
                'Divisi' => $karyawan->Divisi ?? '-',
                'Departemen' => $karyawan->Departemen ?? '-',
                'Seksi' => $karyawan->Seksi ?? '-',
                'Jabatan' => $karyawan->Jabatan ?? '-',
                'Level Sebelumnya' => (string) $prev,
                'Deskripsi (1)' => $prevDesc,
                'Level Saat Ini' => (string) $curr,
                'Deskripsi (2)' => $currDesc,
                'Level Target' => (string) $target,
                'Deskripsi (3)' => $targetDesc,
                'Peningkatan' => $growth > 0 ? ('+' . $growth) : (string) $growth,
                'Status' => $statusVal,
                'Catatan Reviewer' => trim((string) ($validated['reviewer_notes'] ?? '-')) ?: '-',
            ];
            if ($compCol) {
                $rowMap[$compCol] = $validated['competency'];
            }
            $insertCols = array_values(array_intersect(array_keys($rowMap), $revCols));
            if (!empty($insertCols)) {
                $quotedCols = implode(', ', array_map(fn($c) => "\"{$c}\"", $insertCols));
                $placeholders = implode(', ', array_fill(0, count($insertCols), '?'));
                $revStmt = $pdo->prepare("INSERT INTO \"{$revTable}\" ({$quotedCols}) VALUES ({$placeholders})");
                $revStmt->execute(array_map(fn($c) => $rowMap[$c], $insertCols));
            }
        } catch (\Throwable $e) {
            // Abaikan jika struktur kolom berbeda
        }

        if ($compType === 'Manajerial') {
            TalentCalculatorService::syncGapToPotass($nik, $validated['competency'], $curr, $prev);
        }

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'review-pengembangan'])
            ->with('success', "Review kompetensi {$validated['competency']} berhasil ditambahkan.");
    }

    /**
     * Update Review Hasil Pengembangan (Manajerial / Technical)
     */
    public function updateDevelopmentReview(Request $request, string $nik, int $id)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'competency' => 'required|string|max:255',
            'competency_type' => 'nullable|string|in:Manajerial,Technical',
            'period' => 'nullable|string|max:100',
            'previous_level' => 'required|integer|min:0|max:10',
            'previous_desc' => 'nullable|string',
            'current_level' => 'required|integer|min:0|max:10',
            'current_desc' => 'nullable|string',
            'target_level' => 'required|integer|min:0|max:10',
            'target_desc' => 'nullable|string',
            'status' => 'nullable|string|max:50',
            'reviewer_notes' => 'nullable|string',
        ]);

        $compType = ($validated['competency_type'] ?? 'Manajerial') === 'Technical' ? 'Technical' : 'Manajerial';
        $targetTable = $compType === 'Technical' ? 'DetailGapTechnical' : 'DetailGapManajerial';

        $prev = (int) $validated['previous_level'];
        $curr = (int) $validated['current_level'];
        $target = (int) $validated['target_level'];
        $prevDesc = trim((string) ($validated['previous_desc'] ?? '-')) ?: '-';
        $currDesc = trim((string) ($validated['current_desc'] ?? '-')) ?: '-';
        $targetDesc = trim((string) ($validated['target_desc'] ?? '-')) ?: '-';
        $newGapVal = $target - $curr;
        $sev = abs($newGapVal) >= 2 ? 'Tinggi' : (abs($newGapVal) === 1 ? 'Sedang' : 'Rendah');

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $stmt = $pdo->prepare("UPDATE \"{$targetTable}\" SET \"Kompetensi\" = ?, \"LevelSebelumnya\" = ?, \"Deskripsi Singkat(1)\" = ?, \"LevelSaatIni\" = ?, \"Deskripsi Singkat(2)\" = ?, \"TargetLevel\" = ?, \"Deskripsi Singkat(3)\" = ?, \"Gap\" = ?, \"Tingkat Gap\" = ?, \"Harapan\" = ? WHERE \"NRP\" = ? AND \"No.\" = ?");
        $stmt->execute([
            $validated['competency'],
            (string) $prev,
            $prevDesc,
            (string) $curr,
            $currDesc,
            (string) $target,
            $targetDesc,
            (string) $newGapVal,
            $sev,
            trim((string) ($validated['reviewer_notes'] ?? '-')) ?: '-',
            $nik,
            (string) $id,
        ]);

        // Sinkronkan juga ke ReviewPengembanganManajerial / ReviewPengembanganTechnical
        try {
            $revTable = $compType === 'Technical' ? 'ReviewPengembanganTechnical' : 'ReviewPengembanganManajerial';
            $revCols = collect(\Illuminate\Support\Facades\DB::select("PRAGMA table_info(\"{$revTable}\")"))->pluck('name')->all();
            $growth = $curr - $target;
            $statusVal = $growth > 0 ? 'Meningkat' : ($growth === 0 ? 'Stabil' : 'Belum Meningkat');
            $compCol = collect(['Kompetensi', 'Kompetensi Manajerial', 'Kompetensi Technical', 'Kompetensi yang Dikembangkan'])->first(fn($c) => in_array($c, $revCols));
            if ($compCol) {
                $revStmt = $pdo->prepare("UPDATE \"{$revTable}\" SET \"{$compCol}\" = ?, \"Level Sebelumnya\" = ?, \"Deskripsi (1)\" = ?, \"Level Saat Ini\" = ?, \"Deskripsi (2)\" = ?, \"Level Target\" = ?, \"Deskripsi (3)\" = ?, \"Peningkatan\" = ?, \"Status\" = ?, \"Catatan Reviewer\" = ? WHERE \"NRP\" = ? AND \"No.\" = ?");
                $revStmt->execute([
                    $validated['competency'],
                    (string) $prev,
                    $prevDesc,
                    (string) $curr,
                    $currDesc,
                    (string) $target,
                    $targetDesc,
                    $growth > 0 ? ('+' . $growth) : (string) $growth,
                    $statusVal,
                    trim((string) ($validated['reviewer_notes'] ?? '-')) ?: '-',
                    $nik,
                    (string) $id,
                ]);
                if ($revStmt->rowCount() === 0) {
                    $revMaxNo = (int) (\Illuminate\Support\Facades\DB::selectOne("SELECT MAX(CAST(\"No.\" AS INTEGER)) as m FROM \"{$revTable}\"")->m ?? 0);
                    $rowMap = [
                        'No.' => (string) ($revMaxNo + 1),
                        'NRP' => $nik,
                        'Nama Lengkap' => $karyawan->{'Nama Lengkap'} ?? '-',
                        'Divisi' => $karyawan->Divisi ?? '-',
                        'Departemen' => $karyawan->Departemen ?? '-',
                        'Seksi' => $karyawan->Seksi ?? '-',
                        'Jabatan' => $karyawan->Jabatan ?? '-',
                        $compCol => $validated['competency'],
                        'Level Sebelumnya' => (string) $prev,
                        'Deskripsi (1)' => $prevDesc,
                        'Level Saat Ini' => (string) $curr,
                        'Deskripsi (2)' => $currDesc,
                        'Level Target' => (string) $target,
                        'Deskripsi (3)' => $targetDesc,
                        'Peningkatan' => $growth > 0 ? ('+' . $growth) : (string) $growth,
                        'Status' => $statusVal,
                        'Catatan Reviewer' => trim((string) ($validated['reviewer_notes'] ?? '-')) ?: '-',
                    ];
                    $insertCols = array_values(array_intersect(array_keys($rowMap), $revCols));
                    if (!empty($insertCols)) {
                        $quotedCols = implode(', ', array_map(fn($c) => "\"{$c}\"", $insertCols));
                        $placeholders = implode(', ', array_fill(0, count($insertCols), '?'));
                        $insStmt = $pdo->prepare("INSERT INTO \"{$revTable}\" ({$quotedCols}) VALUES ({$placeholders})");
                        $insStmt->execute(array_map(fn($c) => $rowMap[$c], $insertCols));
                    }
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika struktur kolom berbeda
        }

        if ($compType === 'Manajerial') {
            TalentCalculatorService::syncGapToPotass($nik, $validated['competency'], $curr, $prev);
        }

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'review-pengembangan'])
            ->with('success', 'Review kompetensi berhasil diperbarui.');
    }

    /**
     * Delete Review Hasil Pengembangan
     */
    public function destroyDevelopmentReview(string $nik, int $id)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404, 'Karyawan tidak ditemukan.');
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();

        // 1. Cek di DetailGapManajerial dan ReviewPengembanganManajerial
        $stmtSel = $pdo->prepare('SELECT "Kompetensi" FROM "DetailGapManajerial" WHERE "NRP" = ? AND "No." = ? LIMIT 1');
        $stmtSel->execute([$nik, (string) $id]);
        $deletedManComp = $stmtSel->fetchColumn();

        $revManCols = collect(\Illuminate\Support\Facades\DB::select('PRAGMA table_info("ReviewPengembanganManajerial")'))->pluck('name')->all();
        $revManCompCol = collect(['Kompetensi Manajerial', 'Kompetensi', 'Kompetensi yang Dikembangkan'])->first(fn($c) => in_array($c, $revManCols, true));
        if (!$deletedManComp && $revManCompCol) {
            $stmtRevSel = $pdo->prepare("SELECT \"{$revManCompCol}\" FROM \"ReviewPengembanganManajerial\" WHERE \"NRP\" = ? AND \"No.\" = ? LIMIT 1");
            $stmtRevSel->execute([$nik, (string) $id]);
            $deletedManComp = $stmtRevSel->fetchColumn();
        }

        $stmtMan = $pdo->prepare('DELETE FROM "DetailGapManajerial" WHERE "NRP" = ? AND "No." = ?');
        $stmtMan->execute([$nik, (string) $id]);
        $deletedAnyMan = $stmtMan->rowCount() > 0;

        if ($deletedManComp) {
            $stmtManByName = $pdo->prepare('DELETE FROM "DetailGapManajerial" WHERE "NRP" = ? AND LOWER(TRIM("Kompetensi")) = LOWER(TRIM(?))');
            $stmtManByName->execute([$nik, (string) $deletedManComp]);
            if ($stmtManByName->rowCount() > 0) {
                $deletedAnyMan = true;
            }
            if ($revManCompCol) {
                $stmtRevDel = $pdo->prepare("DELETE FROM \"ReviewPengembanganManajerial\" WHERE \"NRP\" = ? AND LOWER(TRIM(\"{$revManCompCol}\")) = LOWER(TRIM(?))");
                $stmtRevDel->execute([$nik, (string) $deletedManComp]);
                if ($stmtRevDel->rowCount() > 0) {
                    $deletedAnyMan = true;
                }
            }
        }
        $pdo->prepare('DELETE FROM "ReviewPengembanganManajerial" WHERE "NRP" = ? AND "No." = ?')->execute([$nik, (string) $id]);

        if ($deletedAnyMan && $deletedManComp) {
            TalentCalculatorService::syncGapToPotass($nik, (string) $deletedManComp, 0);
        }

        // 2. Cek di DetailGapTechnical dan ReviewPengembanganTechnical
        $stmtTech = $pdo->prepare('DELETE FROM "DetailGapTechnical" WHERE "NRP" = ? AND "No." = ?');
        $stmtTech->execute([$nik, (string) $id]);
        $pdo->prepare('DELETE FROM "ReviewPengembanganTechnical" WHERE "NRP" = ? AND "No." = ?')->execute([$nik, (string) $id]);

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'review-pengembangan'])
            ->with('success', 'Review kompetensi berhasil dihapus.');
    }

    /**
     * Update Feedback Atasan Langsung & Rekomendasi Tindak Lanjut
     */
    public function updateReviewFeedback(Request $request, string $nik)
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404);
        }

        // Helper untuk memparsing daftar feedback (bisa 1 atau banyak komentar)
        $getFeedbackList = function($emp) {
            $decoded = json_decode($emp->review_feedback_text ?? '', true);
            if (is_array($decoded) && !empty($decoded) && isset($decoded[0]['text'])) {
                return $decoded;
            }
            if (!empty($emp->review_feedback_text)) {
                return [
                    [
                        'text' => $emp->review_feedback_text,
                        'reviewer_name' => $emp->review_reviewer_name ?: 'Andi Wijaya',
                        'reviewer_title' => $emp->review_reviewer_title ?: 'Engineering Division Head',
                        'date' => $emp->review_date ?: '20 Mei 2027',
                    ]
                ];
            }
            return [
                [
                    'text' => 'Budi Santosoo menunjukkan perkembangan yang baik selama periode ini. Terlihat peningkatan dalam kepemimpinan, komunikasi, dan kemampuan eksekusi. Fokus selanjutnya adalah memperkuat kemampuan analisis strategis dan pengambilan keputusan berbasis data untuk siap menempati posisi Engineering Manager saat penugasan berikutnya.',
                    'reviewer_name' => 'Andi Wijaya',
                    'reviewer_title' => 'Engineering Division Head',
                    'date' => '20 Mei 2027',
                ]
            ];
        };

        // Helper untuk memformat tanggal YYYY-MM-DD menjadi format teks Indonesia (contoh: 20 Mei 2027)
        $formatDateIndo = function($val) {
            if (empty($val)) return date('d F Y');
            $val = trim($val);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
                $months = [
                    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                    '04' => 'April', '05' => 'Mei', '06' => 'Juni',
                    '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
                    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
                ];
                $parts = explode('-', $val);
                $d = ltrim($parts[2], '0');
                $m = $parts[1];
                $y = $parts[0];
                return $d . ' ' . ($months[$m] ?? $m) . ' ' . $y;
            }
            return $val;
        };

        // 1. Aksi Khusus Bagian D (Feedback) -> tabel FeedbackAtasan
        if ($request->filled('feedback_action')) {
            $action = $request->input('feedback_action');
            $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
            $rows = \Illuminate\Support\Facades\DB::table('FeedbackAtasan')
                ->where('NRP Karyawan yang Dikomentari', $nik)
                ->get()
                ->values();

            if ($action === 'add_new') {
                $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "FeedbackAtasan"')->m ?? 0);
                $stmt = $pdo->prepare('INSERT INTO "FeedbackAtasan" ("No.", "NRP Karyawan yang Dikomentari", "Nama Karyawan yang Dikomentari", "Catatan Umpan Balik (Feedback)", "Nama Reviewer / Atasan", "Jabatan Reviewer", "Tanggal Pengisian Feedback") VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    (string) ($maxNo + 1),
                    $nik,
                    $karyawan->{'Nama Lengkap'} ?? '-',
                    $request->input('review_feedback_text', ''),
                    $request->input('review_reviewer_name', 'Atasan Langsung'),
                    $request->input('review_reviewer_title', 'Department Head'),
                    $formatDateIndo($request->input('review_date', date('Y-m-d'))),
                ]);

                return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'review-pengembangan'])
                    ->with('success', 'Komentar feedback baru berhasil ditambahkan.');
            }

            if ($action === 'delete_item') {
                $idx = (int) $request->input('feedback_index', 0);
                if (isset($rows[$idx])) {
                    $noVal = $rows[$idx]->{'No.'};
                    $stmt = $pdo->prepare('DELETE FROM "FeedbackAtasan" WHERE "NRP Karyawan yang Dikomentari" = ? AND "No." = ?');
                    $stmt->execute([$nik, $noVal]);
                }

                return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'review-pengembangan'])
                    ->with('success', 'Komentar feedback berhasil dihapus.');
            }

            if ($action === 'update_item') {
                $idx = (int) $request->input('feedback_index', 0);
                $text = $request->input('review_feedback_text', '');
                $revName = $request->input('review_reviewer_name', 'Atasan Langsung');
                $revTitle = $request->input('review_reviewer_title', 'Department Head');
                $revDate = $formatDateIndo($request->input('review_date', date('Y-m-d')));

                if (isset($rows[$idx])) {
                    $noVal = $rows[$idx]->{'No.'};
                    $stmt = $pdo->prepare('UPDATE "FeedbackAtasan" SET "Catatan Umpan Balik (Feedback)" = ?, "Nama Reviewer / Atasan" = ?, "Jabatan Reviewer" = ?, "Tanggal Pengisian Feedback" = ? WHERE "NRP Karyawan yang Dikomentari" = ? AND "No." = ?');
                    $stmt->execute([$text, $revName, $revTitle, $revDate, $nik, $noVal]);
                } else {
                    $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "FeedbackAtasan"')->m ?? 0);
                    $stmt = $pdo->prepare('INSERT INTO "FeedbackAtasan" ("No.", "NRP Karyawan yang Dikomentari", "Nama Karyawan yang Dikomentari", "Catatan Umpan Balik (Feedback)", "Nama Reviewer / Atasan", "Jabatan Reviewer", "Tanggal Pengisian Feedback") VALUES (?, ?, ?, ?, ?, ?, ?)');
                    $stmt->execute([(string) ($maxNo + 1), $nik, $karyawan->{'Nama Lengkap'} ?? '-', $text, $revName, $revTitle, $revDate]);
                }

                return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'review-pengembangan'])
                    ->with('success', 'Komentar feedback berhasil diperbarui.');
            }
        }

        // 2. Aksi Khusus Bagian E (Rekomendasi Tindak Lanjut)
        if ($request->filled('recommendation_action')) {
            $recAction = $request->input('recommendation_action');
            $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();

            if ($recAction === 'delete_item') {
                $delIdx = $request->input('delete_recommendation_index');
                $rows = \Illuminate\Support\Facades\DB::table('RekomendasiTindakLanjut')
                    ->where('NRP', $nik)
                    ->get()
                    ->values();

                if ($delIdx !== null && $delIdx !== '' && isset($rows[(int)$delIdx])) {
                    $noVal = $rows[(int)$delIdx]->{'No.'};
                    $stmt = $pdo->prepare('DELETE FROM "RekomendasiTindakLanjut" WHERE "NRP" = ? AND "No." = ?');
                    $stmt->execute([$nik, $noVal]);
                    return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'review-pengembangan'])
                        ->with('success', 'Poin rekomendasi tindak lanjut terpilih berhasil dihapus.');
                } else {
                    $stmt = $pdo->prepare('DELETE FROM "RekomendasiTindakLanjut" WHERE "NRP" = ?');
                    $stmt->execute([$nik]);
                    return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'review-pengembangan'])
                        ->with('success', 'Seluruh rekomendasi tindak lanjut berhasil dihapus.');
                }
            }

            if ($recAction === 'update_all') {
                $editIdx = $request->input('edit_recommendation_index');
                if ($editIdx !== null && $editIdx !== '') {
                    $rows = \Illuminate\Support\Facades\DB::table('RekomendasiTindakLanjut')
                        ->where('NRP', $nik)
                        ->get()
                        ->values();
                    if (isset($rows[(int)$editIdx])) {
                        $noVal = $rows[(int)$editIdx]->{'No.'};
                        $newText = trim((string) $request->input('review_recommendations', ''));
                        $stmtUpd = $pdo->prepare('UPDATE "RekomendasiTindakLanjut" SET "Daftar Rekomendasi Tindak Lanjut" = ? WHERE "NRP" = ? AND "No." = ?');
                        $stmtUpd->execute([$newText, $nik, $noVal]);
                        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'review-pengembangan'])
                            ->with('success', 'Poin rekomendasi tindak lanjut berhasil diperbarui.');
                    }
                }

                $lines = array_values(array_filter(array_map('trim', explode("\n", (string) $request->input('review_recommendations', '')))));
                $stmtDel = $pdo->prepare('DELETE FROM "RekomendasiTindakLanjut" WHERE "NRP" = ?');
                $stmtDel->execute([$nik]);

                $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "RekomendasiTindakLanjut"')->m ?? 0);
                $stmtIns = $pdo->prepare('INSERT INTO "RekomendasiTindakLanjut" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Daftar Rekomendasi Tindak Lanjut") VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                foreach ($lines as $line) {
                    $maxNo++;
                    $stmtIns->execute([
                        (string) $maxNo,
                        $nik,
                        $karyawan->{'Nama Lengkap'} ?? '-',
                        $karyawan->Divisi ?? '-',
                        $karyawan->Departemen ?? '-',
                        $karyawan->Seksi ?? '-',
                        $karyawan->Jabatan ?? '-',
                        $line,
                    ]);
                }

                return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'review-pengembangan'])
                    ->with('success', 'Daftar rekomendasi tindak lanjut berhasil diperbarui.');
            }
        }

        // Tambah rekomendasi tindak lanjut baru jika ada input item baru dari mode Tambah
        if ($request->filled('new_recommendation_item')) {
            $newItem = trim($request->input('new_recommendation_item'));
            $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
            $maxNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "RekomendasiTindakLanjut"')->m ?? 0);
            $stmt = $pdo->prepare('INSERT INTO "RekomendasiTindakLanjut" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Daftar Rekomendasi Tindak Lanjut") VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                (string) ($maxNo + 1),
                $nik,
                $karyawan->{'Nama Lengkap'} ?? '-',
                $karyawan->Divisi ?? '-',
                $karyawan->Departemen ?? '-',
                $karyawan->Seksi ?? '-',
                $karyawan->Jabatan ?? '-',
                $newItem,
            ]);

            return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'review-pengembangan'])
                ->with('success', 'Rekomendasi tindak lanjut baru berhasil ditambahkan.');
        }

        // Update default jika ada request generik
        $updateData = [];
        foreach (['review_feedback_text', 'review_reviewer_name', 'review_reviewer_title', 'review_date', 'review_recommendations'] as $field) {
            if ($request->has($field)) {
                if ($field === 'review_date') {
                    $updateData[$field] = $formatDateIndo($request->input($field));
                } else {
                    $updateData[$field] = $request->input($field);
                }
            }
        }

        if (!empty($updateData)) {
            $employee->update($updateData);
        }

        return redirect()->route('karyawan.show', ['nik' => $nik, 'tab' => 'review-pengembangan'])
            ->with('success', 'Data berhasil diperbarui.');
    }

    /**
     * Export data to CSV format.
     */
    public function export(string $nik, string $type): StreamedResponse
    {
        $karyawan = \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nik)->first();
        if (!$karyawan) {
            abort(404);
        }

        if ($type === 'riwayat-karir') {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Riwayat Karir');

            $cols = ['No', 'Tanggal Efektif', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Job Class', 'Grade', 'Jenis Perubahan', 'Keterangan'];
            $sheet->fromArray($cols, null, 'A1');

            $headerStyle = [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B2545']],
                'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            ];
            $sheet->getStyle('A1:J1')->applyFromArray($headerStyle);

            $rows = \Illuminate\Support\Facades\DB::table('RiwayatKarir')
                ->where('NRP', $nik)
                ->orderByRaw('CAST("No." AS INTEGER) ASC')
                ->get();

            $rowNum = 2;
            foreach ($rows as $idx => $row) {
                $sheet->fromArray([
                    $idx + 1,
                    $row->{'Tanggal Efektif'} ?? '-',
                    $row->Divisi ?? '-',
                    $row->Departemen ?? '-',
                    $row->Seksi ?? '-',
                    $row->Jabatan ?? '-',
                    $row->{'Job Class'} ?? '-',
                    $row->Grade ?? '-',
                    $row->{'Jenis Perubahan'} ?? '-',
                    $row->Keterangan ?? '-',
                ], null, 'A' . $rowNum);
                $rowNum++;
            }

            foreach (range('A', 'J') as $colLetter) {
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }

            $xlsxFilename = "riwayat-karir_{$nik}_" . date('Ymd_His') . ".xlsx";
            return response()->streamDownload(function () use ($spreadsheet) {
                $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
                $writer->save('php://output');
            }, $xlsxFilename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }

        $filename = "{$type}_{$nik}_" . date('Ymd_His') . ".csv";

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($nik, $type) {
            $handle = fopen('php://output', 'w');
            // Write BOM for Excel UTF-8 compatibility
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            switch ($type) {
                case 'riwayat-karir':
                    fputcsv($handle, ['No', 'Tanggal Efektif', 'Divisi', 'Departemen', 'Seksi', 'Jabatan', 'Job Class', 'Grade', 'Jenis Perubahan', 'Keterangan']);
                    $rows = \Illuminate\Support\Facades\DB::table('RiwayatKarir')
                        ->where('NRP', $nik)
                        ->orderByRaw('CAST("No." AS INTEGER) ASC')
                        ->get();
                    foreach ($rows as $idx => $row) {
                        fputcsv($handle, [
                            $idx + 1,
                            $row->{'Tanggal Efektif'} ?? '-',
                            $row->Divisi ?? '-',
                            $row->Departemen ?? '-',
                            $row->Seksi ?? '-',
                            $row->Jabatan ?? '-',
                            $row->{'Job Class'} ?? '-',
                            $row->Grade ?? '-',
                            $row->{'Jenis Perubahan'} ?? '-',
                            $row->Keterangan ?? '-',
                        ]);
                    }
                    break;

                case 'riwayat-pelatihan':
                    fputcsv($handle, ['No', 'Tanggal', 'Nama Pelatihan', 'Kategori', 'Jenis Pelatihan', 'Penyelenggara', 'Durasi (Jam)', 'Dokumentasi', 'Catatan']);
                    foreach ($employee->trainingHistories()->orderBy('order_no')->get() as $idx => $row) {
                        fputcsv($handle, [
                            $idx + 1,
                            $row->training_date,
                            $row->training_name,
                            $row->category,
                            $row->training_type,
                            $row->organizer,
                            $row->duration_hours,
                            $row->documentation ? url($row->documentation) : '-',
                            $row->notes ?? '-',
                        ]);
                    }
                    break;

                case 'development-gap':
                    fputcsv($handle, ['No', 'Kategori', 'Kompetensi', 'Level Saat Ini', 'Deskripsi Level Saat Ini', 'Target Level', 'Deskripsi Target Level', 'Gap', 'Tingkat Gap', 'Peningkatan yang Diharapkan']);
                    foreach ($employee->competencyGaps()->orderBy('order_no')->get() as $idx => $row) {
                        fputcsv($handle, [
                            $idx + 1,
                            $row->competency_type ?: 'Manajerial',
                            $row->competency,
                            $row->current_level,
                            $row->current_desc,
                            $row->standard_level,
                            $row->standard_desc,
                            $row->gap,
                            $row->gap_severity,
                            $row->expected_improvement,
                        ]);
                    }
                    break;

                case 'status-suksesi':
                    fputcsv($handle, ['Tipe', 'Nama / Jabatan', 'Departemen', 'Level / Posisi Saat Ini', 'Kesiapan', 'Dibutuhkan Pada', 'Peringkat / Alasan']);
                    foreach ($employee->successionPositions as $pos) {
                        fputcsv($handle, ['Posisi Suksesi', $pos->target_position, $pos->department, $pos->position_level, $pos->readiness ?? '-', $pos->needed_at, $pos->reason]);
                    }
                    foreach ($employee->successionCandidates as $cand) {
                        fputcsv($handle, ['Calon Pengganti', $cand->candidate_name, $cand->current_department, $cand->current_position, $cand->readiness, $cand->needed_at, 'Peringkat ' . $cand->ranking]);
                    }
                    break;

                case 'review-pengembangan':
                    fputcsv($handle, ['No', 'Kategori', 'Periode', 'Kompetensi', 'Level Sebelumnya', 'Level Terkini', 'Level Target', 'Peningkatan', 'Status', 'Catatan Reviewer']);
                    foreach ($employee->developmentReviews()->orderBy('order_no')->get() as $idx => $row) {
                        fputcsv($handle, [
                            $idx + 1,
                            $row->competency_type ?: 'Manajerial',
                            $row->period,
                            $row->competency,
                            $row->previous_level,
                            $row->current_level,
                            $row->target_level,
                            $row->growth > 0 ? '+' . $row->growth : '0',
                            $row->status,
                            $row->reviewer_notes,
                        ]);
                    }
                    break;

                case 'idp':
                case 'individual-developmentplan':
                    fputcsv($handle, ['No', 'Kategori', 'Kompetensi yang Dikembangkan', 'Metode Pengembangan', 'Aktivitas / Program', 'PIC / Pendukung', 'Mulai', 'Selesai', 'Indikator Keberhasilan', 'Status', 'Progres (%)']);
                    foreach ($employee->idpActionPlans()->orderBy('order_no')->get() as $idx => $row) {
                        fputcsv($handle, [
                            $idx + 1,
                            $row->competency_type ?: 'Manajerial',
                            $row->competency,
                            $row->development_methods,
                            $row->activity_program,
                            $row->pic_supporter,
                            $row->start_date,
                            $row->end_date,
                            $row->success_indicator,
                            $row->status,
                            $row->progress_percent . '%',
                        ]);
                    }
                    break;

                default:
                    fputcsv($handle, ['Karyawan', 'NRP', 'Departemen', 'Jabatan']);
                    fputcsv($handle, [$employee->name, $employee->nik, $employee->department, $employee->position]);
                    break;
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Store new Employee (Super Admin & HR Admin: Mendukung input modular: Profil Wajib, Performa C1, POTASS C6, Flying Risk C5, Arah Karir)
     */
    public function storeEmployee(Request $request)
    {
        // Authorization check
        if (!Auth::check() || (!Auth::user()->isSuperAdmin() && !Auth::user()->isHrAdmin())) {
            return redirect()->back()->with('error', 'Hanya Super Admin dan HR Admin yang memiliki hak akses untuk menambah karyawan baru.');
        }

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            // 1. Data Profil Pokok (Wajib diisi pertama)
            'nik' => 'required|string|max:50|unique:employees,nik',
            'name' => 'required|string|max:255',
            'position' => 'required|string|max:255',
            'department' => 'required|string|max:255',
            'section' => 'nullable|string|max:255',
            'age' => 'required|integer|min:18|max:65',
            'tenure_years' => 'required|integer|min:0',
            'education' => 'nullable|string|max:255',
            'current_job_class' => 'required|string|max:20',
            'current_grade' => 'required|string|max:20',
            'grade_since' => 'nullable|string|max:50',
            'position_since' => 'nullable|string|max:50',

            // 2. Modul Opsional: Performa (C1)
            'perf_2023' => 'nullable|string|max:10',
            'perf_2024' => 'nullable|string|max:10',
            'perf_2025' => 'nullable|string|max:10',

            // 3. Modul Opsional: POTASS (C6) - 8 Kompetensi Perilaku
            'b1_vision_business' => 'nullable|numeric|min:1|max:5',
            'b2_customer_focus' => 'nullable|numeric|min:1|max:5',
            'b3_interpersonal_skill' => 'nullable|numeric|min:1|max:5',
            'b4_analysis_judgment' => 'nullable|numeric|min:1|max:5',
            'b5_planning_driving' => 'nullable|numeric|min:1|max:5',
            'b6_leading_motivating' => 'nullable|numeric|min:1|max:5',
            'b7_teamwork' => 'nullable|numeric|min:1|max:5',
            'b8_drive_courage_integrity' => 'nullable|numeric|min:1|max:5',

            // 4. Modul Opsional: Flying Risk (C5)
            'flying_risk_career_growth' => 'nullable|string|max:255',
            'flying_risk_job_market' => 'nullable|string|max:255',
            'flying_risk_compensation' => 'nullable|string|max:255',

            // 5. Modul Opsional: Informasi Arah Karir & Proyeksi
            'next_possible_position' => 'nullable|string|max:255',
            'career_projection' => 'nullable|string|max:255',
            'readiness_level' => 'nullable|string|max:255',
            'retirement_year' => 'nullable|string|max:50',
            'next_possible_department' => 'nullable|string|max:255',
            'recommended_career_path' => 'nullable|string|max:255',
        ]);

        $validated['education'] = $validated['education'] ?: 'S1';
        $validated['avatar'] = '/images/avatar-budi.png';
        $validated['performance_current'] = $request->input('perf_2025') ?: ($request->input('perf_2024') ?: 'A');
        $validated['performance_fy26'] = $validated['performance_current'];
        $validated['potass_current'] = '100%';
        $validated['potass_score_last'] = '100%';
        $validated['hav_box_current'] = 'Box 15';
        $validated['hav_box_category'] = 'STAR';
        $validated['talent_pool_status'] = 'YA';
        $validated['flying_risk'] = 'Moderate Risk';
        $validated['flying_risk_reason'] = 'Career Progression';

        // Proyeksi Karir Default jika belum diisi
        $posisiSelanjutnya = $validated['next_possible_position'] ?: ($validated['position'] . ' Manager');
        $proyeksiKarir = $validated['career_projection'] ?: ($validated['department'] . ' Division Head');
        $kesiapan = $validated['readiness_level'] ?: 'Siap dalam 1-2 Tahun';
        $pensiun = $validated['retirement_year'] ?: (string)(date('Y') + (55 - (int)$validated['age']));
        $jalurKarir = $request->input('recommended_career_path') ?: 'Managerial';

        $validated['next_possible_position'] = $posisiSelanjutnya;
        $validated['career_projection'] = $proyeksiKarir;
        $validated['readiness_level'] = $kesiapan;
        $validated['retirement_year'] = $pensiun;
        $validated['recommended_career_path'] = $jalurKarir;
        $validated['profile_notes'] = 'Profil karyawan baru berhasil didaftarkan secara manual oleh Super Admin.';

        $employee = Employee::create($validated);

        // 1. Hubungkan Riwayat Karir awal
        $effectiveDate = $employee->position_since ?: ($employee->grade_since ?: date('M Y'));
        $deptSection = $employee->department . ($employee->section ? ' / ' . $employee->section : '');
        $employee->careerHistories()->create([
            'order_no' => 1,
            'effective_date' => $effectiveDate,
            'department_section' => $deptSection,
            'position' => $employee->position,
            'job_class_grade' => $employee->current_job_class . ' / ' . $employee->current_grade,
            'change_type' => 'Penempatan Awal',
            'notes' => 'Penempatan posisi awal karyawan saat didaftarkan.',
        ]);

        // 2. Simpan Career Plan (Informasi Arah Karir)
        $kemungkinanDept = $request->input('next_possible_department') ?: $employee->department;
        $employee->careerPlan()->create([
            'interested_area' => $employee->department,
            'recommended_career_path' => $jalurKarir,
            'next_possible_position' => $posisiSelanjutnya,
            'next_possible_department' => $kemungkinanDept,
            'career_projection' => $proyeksiKarir,
            'notes' => 'Profil arah karir didaftarkan oleh Super Admin.',
        ]);

        // 3. Simpan Kinerja 3 Tahun (C1) jika diisi
        $perfYears = [
            2023 => $request->input('perf_2023'),
            2024 => $request->input('perf_2024'),
            2025 => $request->input('perf_2025'),
        ];
        foreach ($perfYears as $yr => $rat) {
            if (!empty($rat)) {
                $employee->performanceAppraisals()->create([
                    'year' => $yr,
                    'rating' => strtoupper(trim($rat)),
                    'notes' => "Penilaian kinerja tahun {$yr} diinput saat pendaftaran manual.",
                ]);
            }
        }
        if (empty(array_filter($perfYears))) {
            $employee->performanceAppraisals()->create([
                'year' => 2025,
                'rating' => 'A',
                'notes' => 'Penilaian kinerja awal saat pendaftaran karyawan baru.',
            ]);
        }

        // 4. Simpan Asesmen Potensi C6 jika 8 kompetensi diisi
        if ($request->filled('b1_vision_business') || $request->filled('b2_customer_focus')) {
            $bScores = [
                'b1_vision_business' => (float)$request->input('b1_vision_business', 4.0),
                'b2_customer_focus' => (float)$request->input('b2_customer_focus', 4.0),
                'b3_interpersonal_skill' => (float)$request->input('b3_interpersonal_skill', 4.0),
                'b4_analysis_judgment' => (float)$request->input('b4_analysis_judgment', 3.0),
                'b5_planning_driving' => (float)$request->input('b5_planning_driving', 3.0),
                'b6_leading_motivating' => (float)$request->input('b6_leading_motivating', 4.0),
                'b7_teamwork' => (float)$request->input('b7_teamwork', 4.0),
                'b8_drive_courage_integrity' => (float)$request->input('b8_drive_courage_integrity', 4.0),
            ];
            $comp = \App\Services\TalentCalculatorService::calculateBehaviorCompetency($bScores);

            $employee->talentAssessments()->create([
                'b1_vision_business' => $bScores['b1_vision_business'],
                'b2_customer_focus' => $bScores['b2_customer_focus'],
                'b3_interpersonal_skill' => $bScores['b3_interpersonal_skill'],
                'b4_analysis_judgment' => $bScores['b4_analysis_judgment'],
                'b5_planning_driving' => $bScores['b5_planning_driving'],
                'b6_leading_motivating' => $bScores['b6_leading_motivating'],
                'b7_teamwork' => $bScores['b7_teamwork'],
                'b8_drive_courage_integrity' => $bScores['b8_drive_courage_integrity'],
                'weighted_score' => $comp['weighted_score'],
                'score_percentage' => $comp['percentage'],
                'kolom_hav' => $comp['kolom_hav'],
                'category' => $comp['category'],
                'potass_score' => round($comp['percentage']) . '%',
                'position_standard' => $employee->position,
                'assessment_date' => 'Aug-26',
                'assessor' => 'Tim Asesor Internal MAP-IN',
            ]);

            $employee->potass_current = round($comp['percentage']) . '% (' . $comp['category'] . ')';
            $employee->potass_score_last = round($comp['percentage']) . '%';
            $employee->potass_category_last = $comp['category'];
            $employee->save();
        }

        // 5. Simpan Flying Risk (C5) jika faktor diisi
        if ($request->filled('flying_risk_career_growth') || $request->filled('flying_risk_job_market') || $request->filled('flying_risk_compensation')) {
            $risk = \App\Services\TalentCalculatorService::calculateFlyingRisk(
                $request->input('flying_risk_career_growth'),
                $request->input('flying_risk_job_market'),
                $request->input('flying_risk_compensation')
            );
            $employee->update([
                'flying_risk' => $risk['risk_level'],
                'flying_risk_score' => $risk['total_score'],
                'flying_risk_career_growth' => $risk['career_growth'],
                'flying_risk_career_growth_pts' => $risk['career_growth_pts'],
                'flying_risk_job_market' => $risk['job_market'],
                'flying_risk_job_market_pts' => $risk['job_market_pts'],
                'flying_risk_compensation' => $risk['compensation'],
                'flying_risk_compensation_pts' => $risk['compensation_pts'],
                'flying_risk_reason' => $risk['interpretation'],
                'flying_risk_interpretation' => $risk['interpretation'],
            ]);
        }

        // 6. Hitung & Sinkronkan Talent Snapshot C1 + C6 -> HAV 16-Box & Talent Pool
        \App\Services\TalentCalculatorService::syncEmployeeTalentSnapshot($employee);

        return redirect()->route('karyawan.show', ['nik' => $employee->nik, 'tab' => 'profil-individu'])
            ->with('success', "Karyawan baru {$employee->name} (NRP: {$employee->nik}) berhasil ditambahkan dan terhubung dengan seluruh kalkulasi sistem.");
    }

    /**
     * Update existing Employee data pokok (Super Admin & HR Admin)
     */
    public function updateEmployee(Request $request, string $nik)
    {
        if (!Auth::check() || (!Auth::user()->isSuperAdmin() && !Auth::user()->isHrAdmin())) {
            return redirect()->back()->with('error', 'Hanya Super Admin dan HR Admin yang memiliki hak akses untuk mengedit data karyawan.');
        }

        $employee = Employee::where('nik', $nik)->firstOrFail();

        if ($request->has('progress_percent')) {
            $rawProg = str_replace('%', '', trim((string) $request->input('progress_percent')));
            $request->merge(['progress_percent' => $rawProg === '' ? 0 : (int) $rawProg]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'position' => 'required|string|max:255',
            'department' => 'required|string|max:255',
            'section' => 'nullable|string|max:255',
            'age' => 'required|integer|min:18|max:65',
            'tenure_years' => 'required|integer|min:0',
            'education' => 'required|string|max:255',
            'current_job_class' => 'required|string|max:20',
            'current_grade' => 'required|string|max:20',
            'grade_since' => 'nullable|string|max:50',
            'position_since' => 'nullable|string|max:50',
            'avatar_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        if ($request->filled('cropped_avatar')) {
            $base64Data = $request->input('cropped_avatar');
            if (preg_match('/^data:image\/(\w+);base64,/', $base64Data, $typeMatches)) {
                $rawImage = base64_decode(substr($base64Data, strpos($base64Data, ',') + 1));
                if ($rawImage !== false) {
                    $ext = strtolower($typeMatches[1]) === 'jpeg' ? 'jpg' : strtolower($typeMatches[1]);
                    $cleanNik = preg_replace('/[^a-zA-Z0-9_-]/', '', $employee->nik);
                    $filename = 'avatar_' . $cleanNik . '_' . time() . '.' . $ext;
                    $destPath = public_path('uploads/avatars');
                    if (!file_exists($destPath)) {
                        mkdir($destPath, 0755, true);
                    }
                    file_put_contents($destPath . '/' . $filename, $rawImage);
                    $validated['avatar'] = '/uploads/avatars/' . $filename;
                }
            }
        } elseif ($request->hasFile('avatar_file')) {
            $file = $request->file('avatar_file');
            $cleanNik = preg_replace('/[^a-zA-Z0-9_-]/', '', $employee->nik);
            $filename = 'avatar_' . $cleanNik . '_' . time() . '.' . $file->getClientOriginalExtension();
            $destPath = public_path('uploads/avatars');
            $this->safeMoveUploadedFile($file, $destPath, $filename);
            $validated['avatar'] = '/uploads/avatars/' . $filename;
        }

        $employee->update($validated);

        return redirect()->back()->with('success', "Data karyawan {$employee->name} berhasil diperbarui oleh Super Admin.");
    }

    /**
     * Super Admin: Delete Employee
     */
    public function destroyEmployee(string $nik)
    {
        if (!Auth::check() || !Auth::user()->isSuperAdmin()) {
            return redirect()->back()->with('error', 'Hanya Super Admin yang memiliki hak akses untuk menghapus karyawan.');
        }

        $employee = Employee::where('nik', $nik)->firstOrFail();
        $name = $employee->name;
        $employee->delete();

        return redirect()->route('data-karyawan')
            ->with('success', "Karyawan {$name} (NRP: {$nik}) berhasil dihapus dari sistem oleh Super Admin.");
    }

    /**
     * Download Excel Template (.xlsx) for Employee Import
     */
    public function downloadExcelTemplate(Request $request, EmployeeExcelService $excelService)
    {
        $sheetKey = $request->query('sheet', 'all');
        $lang = strtolower($request->query('lang', 'en')) === 'id' ? 'id' : 'en';
        $spreadsheet = $excelService->generateTemplate($sheetKey, $lang);

        $sheetLabel = $sheetKey === 'all' ? 'All_Sheets' : ucfirst(preg_replace('/[^a-zA-Z0-9_-]/', '', $sheetKey));
        $langLabel = strtoupper($lang);
        $filename = "MAP-IN_Template_{$sheetLabel}_{$langLabel}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Pratinjau / Review file Excel sebelum diimpor (Super Admin & HR Admin AJAX JSON)
     */
    public function previewExcel(Request $request, EmployeeExcelService $excelService)
    {
        if (!Auth::check() || (!Auth::user()->isSuperAdmin() && !Auth::user()->isHrAdmin())) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Super Admin dan HR Admin yang memiliki hak akses untuk meninjau data impor Excel.',
            ], 403);
        }

        $request->validate([
            'excel_file' => 'required|file|max:10240',
        ], [
            'excel_file.required' => 'Silakan pilih file Excel (.xlsx, .xls) atau .csv yang ingin ditinjau.',
            'excel_file.max' => 'Ukuran file maksimal yang diperbolehkan adalah 10 MB.',
        ]);

        $file = $request->file('excel_file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['xlsx', 'xls', 'csv', 'txt'])) {
            return response()->json([
                'success' => false,
                'message' => 'Format file yang didukung adalah .xlsx, .xls, atau .csv.',
            ], 422);
        }

        $targetSheet = $request->input('target_sheet');

        $previewResult = $excelService->previewExcel($file, $targetSheet);

        return response()->json($previewResult);
    }

    /**
     * Import Employees from Excel (.xlsx, .xls, .csv atau temp_file_id) (Super Admin & HR Admin)
     */
    public function importExcel(Request $request, EmployeeExcelService $excelService)
    {
        if (!Auth::check() || (!Auth::user()->isSuperAdmin() && !Auth::user()->isHrAdmin())) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Hanya Super Admin dan HR Admin yang memiliki hak akses untuk mengimpor data karyawan.'], 403);
            }
            return redirect()->back()->with('error', 'Hanya Super Admin dan HR Admin yang memiliki hak akses untuk mengimpor data karyawan.');
        }

        // Cek apakah menggunakan temp_file_id dari pratinjau atau upload langsung
        $fileOrTempId = null;
        if ($request->filled('temp_file_id')) {
            $fileOrTempId = $request->input('temp_file_id');
        } elseif ($request->hasFile('excel_file')) {
            $request->validate([
                'excel_file' => 'required|file|max:10240',
            ], [
                'excel_file.required' => 'Silakan pilih file Excel (.xlsx, .xls) atau .csv yang ingin diimpor.',
                'excel_file.max' => 'Ukuran file maksimal yang diperbolehkan adalah 10 MB.',
            ]);
            $file = $request->file('excel_file');
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, ['xlsx', 'xls', 'csv', 'txt'])) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Format file yang didukung adalah .xlsx, .xls, atau .csv.'], 422);
                }
                return redirect()->back()->with('error', 'Format file yang didukung adalah .xlsx, .xls, atau .csv.');
            }
            $fileOrTempId = $file;
        } else {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Silakan pilih file Excel atau selesaikan pratinjau terlebih dahulu.'], 422);
            }
            return redirect()->back()->with('error', 'Silakan pilih file Excel yang ingin diimpor.');
        }

        $updateExisting = $request->boolean('update_existing', true);
        $targetSheet = $request->input('target_sheet');

        $result = $excelService->importEmployees($fileOrTempId, $updateExisting, $targetSheet);

        if (!empty($result['success'])) {
            app(\App\Services\GoogleSheetsSyncService::class)->syncIfEnabled();
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result);
        }

        if (!$result['success']) {
            return redirect()->back()->with('error', $result['message']);
        }

        $redirect = redirect()->route('data-karyawan')->with('success', $result['message']);

        if (!empty($result['errors'])) {
            $errorSummary = implode('; ', array_slice($result['errors'], 0, 4));
            if (count($result['errors']) > 4) {
                $errorSummary .= ' (dan ' . (count($result['errors']) - 4) . ' baris lainnya)';
            }
            $redirect->with('warning', 'Catatan baris impor: ' . $errorSummary);
        }

        return $redirect;
    }

    /**
     * Export All Registered Employees to Excel (.xlsx)
     */
    public function exportAllExcel(EmployeeExcelService $excelService)
    {
        $spreadsheet = $excelService->exportAllEmployees();
        $filename = 'MAP-IN_Data_Karyawan_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Update Employee Avatar / Photo (Super Admin & HR Admin)
     */
    public function updateAvatar(Request $request, string $nik)
    {
        if (!Auth::check() || (!Auth::user()->isSuperAdmin() && !Auth::user()->isHrAdmin())) {
            return redirect()->back()->with('error', 'Anda harus login sebagai Super Admin atau HR Admin untuk mengubah foto profil.');
        }

        $profile = \Illuminate\Support\Facades\DB::table('Profile')->where('NRP', $nik)->first();
        if (!$profile) {
            abort(404);
        }
        $empName = $profile->{'Nama Lengkap'} ?? $nik;

        $request->validate([
            'avatar_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'preset_avatar' => 'nullable|string',
        ]);

        $syncService = app(\App\Services\GoogleSheetsSyncService::class);
        $newFotoUrl = null;

        if ($request->filled('cropped_avatar')) {
            $base64Data = $request->input('cropped_avatar');
            if (preg_match('/^data:image\/(\w+);base64,/', $base64Data, $typeMatches)) {
                $rawImage = base64_decode(substr($base64Data, strpos($base64Data, ',') + 1));
                if ($rawImage !== false) {
                    $rawExt = strtolower($typeMatches[1]);
                    $ext = $rawExt === 'jpeg' ? 'jpg' : $rawExt;
                    $mimeType = 'image/' . ($rawExt === 'jpg' ? 'jpeg' : $rawExt);
                    $cleanNik = preg_replace('/[^a-zA-Z0-9_-]/', '', $nik);
                    $filename = 'avatar_' . $cleanNik . '_' . time() . '.' . $ext;

                    $driveUrl = $syncService->uploadRawToDrive($rawImage, $filename, $mimeType);
                    if (!empty($driveUrl)) {
                        $newFotoUrl = $driveUrl;
                    } else {
                        $destPath = public_path('uploads/avatars');
                        if (!file_exists($destPath)) {
                            @mkdir($destPath, 0755, true);
                        }
                        if (@file_put_contents($destPath . '/' . $filename, $rawImage) !== false) {
                            $newFotoUrl = '/uploads/avatars/' . $filename;
                        } elseif ($syncService->lastError) {
                            return redirect()->back()->with('error', 'Upload foto ke Google Drive gagal: ' . $syncService->lastError);
                        }
                    }
                }
            }
        }

        if ($newFotoUrl === null && $request->hasFile('avatar_file')) {
            $file = $request->file('avatar_file');
            $cleanNik = preg_replace('/[^a-zA-Z0-9_-]/', '', $nik);
            $filename = 'avatar_' . $cleanNik . '_' . time() . '.' . $file->getClientOriginalExtension();
            $uploadedUrl = $this->uploadToDriveOrLocal($file, 'uploads/avatars', $filename);
            if ($uploadedUrl !== '-') {
                $newFotoUrl = $uploadedUrl;
            }
        }

        if ($newFotoUrl === null && $request->filled('preset_avatar')) {
            $newFotoUrl = $request->input('preset_avatar');
        }

        if ($newFotoUrl !== null) {
            $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
            $stmt = $pdo->prepare('UPDATE "Profile" SET "Foto URL" = ? WHERE "NRP" = ?');
            $stmt->execute([$newFotoUrl, $nik]);

            $hasKaryawan = \Illuminate\Support\Facades\DB::selectOne("SELECT name FROM sqlite_master WHERE type='table' AND name = 'karyawan'");
            if ($hasKaryawan) {
                $stmtK = $pdo->prepare('UPDATE "karyawan" SET "Foto URL" = ? WHERE "NRP" = ?');
                $stmtK->execute([$newFotoUrl, $nik]);
            }

            $roleText = Auth::user()->role_name;
            return redirect()->back()->with('success', "Foto profil {$empName} berhasil diperbarui oleh {$roleText} dan disimpan ke Google Drive / Profile.");
        }

        return redirect()->back()->with('error', 'Silakan pilih file foto atau salah satu foto preset.');
    }

    /**
     * Windows NTFS-compatible upload file move helper (bypasses Symfony is_writable check)
     */
    protected function safeMoveUploadedFile(\Illuminate\Http\UploadedFile $file, string $destPath, string $filename): bool
    {
        if (!file_exists($destPath)) {
            @mkdir($destPath, 0755, true);
        }
        $targetPath = $destPath . DIRECTORY_SEPARATOR . $filename;
        $src = $file->getRealPath() ?: $file->getPathname();
        if ($src && (file_exists($src) || is_uploaded_file($src))) {
            if (@move_uploaded_file($src, $targetPath) || @copy($src, $targetPath)) {
                return true;
            }
        }
        try {
            $file->move($destPath, $filename);
            return true;
        } catch (\Throwable $e) {
            return file_exists($targetPath);
        }
    }

    /**
     * Upload file to Google Drive via Apps Script first, falling back to local public/uploads.
     */
    protected function uploadToDriveOrLocal(\Illuminate\Http\UploadedFile $file, string $subDir, string $filename): string
    {
        $syncService = app(\App\Services\GoogleSheetsSyncService::class);
        $driveUrl = $syncService->uploadFileToDrive($file, $filename);
        if (!empty($driveUrl)) {
            return $driveUrl;
        }
        $moved = $this->safeMoveUploadedFile($file, public_path($subDir), $filename);
        if ($moved) {
            return '/' . trim($subDir, '/') . '/' . $filename;
        }
        if ($syncService->lastError) {
            session()->flash('warning', 'Upload ke Google Drive gagal: ' . $syncService->lastError);
        }
        return '-';
    }
}


