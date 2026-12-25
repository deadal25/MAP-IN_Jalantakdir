<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\TalentAssessment;

class TalentCalculatorService
{
    /**
     * Daftar Standar Jabatan / Posisi resmi untuk POTASS (C2 & C6)
     */
    public static function getPositionStandards(): array
    {
        return [
            'ADMIN',
            'OPERATOR',
            'OPERATOR SENIOR',
            'LINEKEEPER (BANSER/TANOKO)',
            'DEPUTY LEADER',
            'LEADER',
            'FOREMAN',
            'DEPUTY SECTION HEAD',
            'SECTION HEAD',
            'DEPUTY DEPT HEAD',
            'MANAGER',
            'DEPUTY DIVISION HEAD',
            'DIVISION HEAD',
            'JUNIOR TECHNICIAN',
            'TECHNICIAN',
            'SENIOR TECHNICIAN',
            'JUNIOR STAFF',
            'STAFF',
            'SENIOR STAFF',
            'JUNIOR DESIGNER',
            'DESIGNER',
            'GOL 4 NON KASIE',
        ];
    }

    /**
     * Pemetaan Standar Klasifikasi Jabatan (KJ) & Pilihan Sub Golongan (Grade)
     */
    public static function getJobClassMap(): array
    {
        return [
            'KJ01' => ['start' => 'IA', 'end' => 'IIA', 'grades' => ['IA', 'IIA']],
            'KJ02' => ['start' => 'IE', 'end' => 'IIE', 'grades' => ['IE', 'IIE']],
            'KJ03' => ['start' => 'IIB', 'end' => 'IIIB', 'grades' => ['IIB', 'IIIB']],
            'KJ04' => ['start' => 'IIE', 'end' => 'IIID', 'grades' => ['IIE', 'IIID']],
            'KJ05' => ['start' => 'IIIB', 'end' => 'IIIF', 'grades' => ['IIIB', 'IIIF']],
            'KJ06' => ['start' => 'IIIE', 'end' => 'IVB', 'grades' => ['IIIE', 'IVB']],
            'KJ07' => ['start' => 'IVA', 'end' => 'IVD', 'grades' => ['IVA', 'IVD']],
            'KJ08' => ['start' => 'IVE', 'end' => 'IVF', 'grades' => ['IVE', 'IVF']],
            'KJ09' => ['start' => 'VA', 'end' => 'VB', 'grades' => ['VA', 'VB']],
            'KJ10' => ['start' => 'VC', 'end' => 'VD', 'grades' => ['VC', 'VD']],
            'KJ11' => ['start' => 'VIA', 'end' => 'VIB', 'grades' => ['VIA', 'VIB']],
            'KJ12' => ['start' => 'VIC', 'end' => 'VID', 'grades' => ['VIC', 'VID']],
            'KJ13' => ['start' => 'VIIA', 'end' => 'VIIB', 'grades' => ['VIIA', 'VIIB']],
            'KJ14' => ['start' => 'VIIC', 'end' => 'VIID', 'grades' => ['VIIC', 'VIID']],
            'KJ15' => ['start' => 'VIIE', 'end' => 'VIIF', 'grades' => ['VIIE', 'VIIF']],
        ];
    }

    /**
     * Daftar Nama Job Class (KJ 1 s/d KJ 14)
     */
    public static function getJobClassList(): array
    {
        return array_keys(self::getJobClassMap());
    }

    /**
     * Daftar Semua Sub Golongan
     */
    public static function getAllSubGolList(): array
    {
        return [
            '1 A', '1 E',
            '2 A', '2 B', '2 E',
            '3 B', '3 D', '3 E', '3 F',
            '4 A', '4 B', '4 D', '4 E', '4 F',
            '5 A', '5 B', '5 C', '5 D',
            '6 A', '6 B', '6 C', '6 D',
            '7 A', '7 B', '7 C', '7 D',
        ];
    }

    /**
     * Map performance rating to points based on C1.xlsx / RUMUS HAV
     * S / IST: 8
     * AS / BS+: 7
     * A / BS: 6
     * B+: 5
     * B: 4
     * C+: 3
     * C: 2
     * K / D / E: 1
     * - / 0: 0
     */
    public static function ratingToPoints(?string $rating): int
    {
        if (!$rating) return 0;
        $r = strtoupper(trim($rating));

        return match ($r) {
            'S' => 8,
            'AS' => 7,
            'A' => 6,
            'B+' => 5,
            'B' => 4,
            '-' => 0,
            'C' => 2,
            'K' => 1,
            'IST', 'A+' => 8,
            'BS+' => 7,
            'BS' => 6,
            'C+' => 3,
            'D', 'E' => 1,
            default => 0,
        };
    }

    /**
     * Calculate Baris HAV (Row) from Total Score of 3 years performance
     * Total >= 21 : R3 (Far Above Target)
     * Total >= 16 : R2 (Above Target)
     * Total >= 12 : R1 (Meet Target)
     * Total >= 1  : R0 (Below & Far Below Target)
     */
    public static function calculateBarisHav(int $totalScore): array
    {
        if ($totalScore >= 21) {
            return ['code' => 'R3', 'label' => 'Far Above Target', 'min' => 21];
        } elseif ($totalScore >= 16) {
            return ['code' => 'R2', 'label' => 'Above Target', 'min' => 16];
        } elseif ($totalScore >= 12) {
            return ['code' => 'R1', 'label' => 'Meet Target', 'min' => 12];
        } else {
            return ['code' => 'R0', 'label' => 'Below & Far Below Target', 'min' => 1];
        }
    }

    /**
     * Calculate Behavior Competency Scoring (8 inputs) based on C6.xlsx
     * Weights:
     * 1. Vision & Bus Sense: 15% (0.15)
     * 2. Cust. Focus: 15% (0.15)
     * 3. Interpers. Skill: 10% (0.10)
     * 4. Analysis & Judgment: 10% (0.10)
     * 5. Plan. & Drvg Act.: 10% (0.10)
     * 6. Leading & Motivating: 15% (0.15)
     * 7. Teamwork: 10% (0.10)
     * 8. Drive, Courg & Integrity: 15% (0.15)
     */
    public static function calculateBehaviorCompetency(array $scores): array
    {
        $b1 = (float)($scores['b1_vision_business'] ?? 4.0);
        $b2 = (float)($scores['b2_customer_focus'] ?? 4.0);
        $b3 = (float)($scores['b3_interpersonal_skill'] ?? 4.0);
        $b4 = (float)($scores['b4_analysis_judgment'] ?? 3.0);
        $b5 = (float)($scores['b5_planning_driving'] ?? 3.0);
        $b6 = (float)($scores['b6_leading_motivating'] ?? 4.0);
        $b7 = (float)($scores['b7_teamwork'] ?? 4.0);
        $b8 = (float)($scores['b8_drive_courage_integrity'] ?? 4.0);

        $weighted = ($b1 * 0.15) + ($b2 * 0.15) + ($b3 * 0.10) + ($b4 * 0.10) 
                  + ($b5 * 0.10) + ($b6 * 0.15) + ($b7 * 0.10) + ($b8 * 0.15);

        $percentage = ($weighted / 5.0) * 100.0;

        // Kolom HAV: >=71% -> C3, >=61% -> C2, >=50% -> C1, <50% -> C0
        if ($percentage >= 71.0) {
            $kolom = 'C3';
            $kolomLabel = '≥ 71%';
            $category = 'High';
        } elseif ($percentage >= 61.0) {
            $kolom = 'C2';
            $kolomLabel = '61% - 70%';
            $category = 'Average';
        } elseif ($percentage >= 50.0) {
            $kolom = 'C1';
            $kolomLabel = '51% - 60%';
            $category = 'Average';
        } else {
            $kolom = 'C0';
            $kolomLabel = '< 50%';
            $category = 'Below Average';
        }

        return [
            'scores' => [
                'b1' => $b1, 'b2' => $b2, 'b3' => $b3, 'b4' => $b4,
                'b5' => $b5, 'b6' => $b6, 'b7' => $b7, 'b8' => $b8,
            ],
            'weighted_score' => round($weighted, 2),
            'percentage' => round($percentage, 1),
            'kolom_hav' => $kolom,
            'kolom_label' => $kolomLabel,
            'category' => $category,
        ];
    }

    /**
     * Map HAV 16-Box based on Row (R0-R3) and Column (C0-C3)
     */
    public static function getHavMatrixMap(): array
    {
        return [
            'R3' => [
                'C0' => ['box' => 13, 'name' => 'Maximal Contributor', 'talent_pool' => 'TIDAK', 'color' => '#ffc000', 'textColor' => '#ffffff'],
                'C1' => ['box' => 7,  'name' => 'Top Performers',       'talent_pool' => 'YA',    'color' => '#ffffa5', 'textColor' => '#1e293b'],
                'C2' => ['box' => 3,  'name' => 'Future Star',          'talent_pool' => 'YA',    'color' => '#9dde58', 'textColor' => '#ffffff'],
                'C3' => ['box' => 1,  'name' => 'STAR',                 'talent_pool' => 'YA',    'color' => '#00b0f0', 'textColor' => '#ffffff'],
            ],
            'R2' => [
                'C0' => ['box' => 14, 'name' => 'Contributor',         'talent_pool' => 'TIDAK', 'color' => '#ffc000', 'textColor' => '#ffffff'],
                'C1' => ['box' => 8,  'name' => 'Strong Performers',     'talent_pool' => 'YA',    'color' => '#ffffa5', 'textColor' => '#1e293b'],
                'C2' => ['box' => 4,  'name' => 'Potential Candidate',  'talent_pool' => 'YA',    'color' => '#9dde58', 'textColor' => '#ffffff'],
                'C3' => ['box' => 2,  'name' => 'Future Star',          'talent_pool' => 'YA',    'color' => '#9dde58', 'textColor' => '#ffffff'],
            ],
            'R1' => [
                'C0' => ['box' => 15, 'name' => 'Minimal Contributor', 'talent_pool' => 'TIDAK', 'color' => '#9090ef', 'textColor' => '#ffffff'],
                'C1' => ['box' => 9,  'name' => 'Career Person',        'talent_pool' => 'YA',    'color' => '#ffffa5', 'textColor' => '#1e293b'],
                'C2' => ['box' => 6,  'name' => 'Candidate',            'talent_pool' => 'YA',    'color' => '#ffffa5', 'textColor' => '#1e293b'],
                'C3' => ['box' => 5,  'name' => 'Raw Diamond',          'talent_pool' => 'YA',    'color' => '#ffffa5', 'textColor' => '#1e293b'],
            ],
            'R0' => [
                'C0' => ['box' => 16, 'name' => 'Deadwood',             'talent_pool' => 'TIDAK', 'color' => '#a505a5', 'textColor' => '#ffffff'],
                'C1' => ['box' => 12, 'name' => 'Problem Employee',     'talent_pool' => 'TIDAK', 'color' => '#9090ef', 'textColor' => '#ffffff'],
                'C2' => ['box' => 11, 'name' => 'Unfit Employee',       'talent_pool' => 'TIDAK', 'color' => '#ffc000', 'textColor' => '#ffffff'],
                'C3' => ['box' => 10, 'name' => 'Most Unfit Employee',  'talent_pool' => 'TIDAK', 'color' => '#ffc000', 'textColor' => '#ffffff'],
            ],
        ];
    }

    /**
     * Calculate HAV Box from Baris HAV and Kolom HAV
     */
    public static function calculateHavBox(string $row, string $col): array
    {
        $matrix = self::getHavMatrixMap();
        $r = in_array($row, ['R0', 'R1', 'R2', 'R3']) ? $row : 'R2';
        $c = in_array($col, ['C0', 'C1', 'C2', 'C3']) ? $col : 'C3';

        $cell = $matrix[$r][$c] ?? $matrix['R2']['C3'];

        return [
            'row' => $r,
            'col' => $c,
            'box_number' => $cell['box'],
            'box_label' => 'Box ' . $cell['box'],
            'category' => $cell['name'],
            'talent_pool' => $cell['talent_pool'],
            'color' => $cell['color'],
            'textColor' => $cell['textColor'],
        ];
    }

    /**
     * Get cell info by Box number (1-16)
     */
    public static function getBoxInfoByNumber(int $boxNumber): ?array
    {
        $matrix = self::getHavMatrixMap();
        foreach ($matrix as $rKey => $cols) {
            foreach ($cols as $cKey => $cell) {
                if ($cell['box'] === $boxNumber) {
                    $cell['row'] = $rKey;
                    $cell['col'] = $cKey;
                    $cell['box_number'] = $cell['box'];
                    $cell['box_label'] = 'Box ' . $cell['box'];
                    $cell['category'] = $cell['name'];
                    return $cell;
                }
            }
        }
        return null;
    }

    /**
     * Calculate Flying Risk based on C5flyrisk.png
     */
    public static function calculateFlyingRisk(?string $growth, ?string $market, ?string $compensation): array
    {
        // Factor 1: Career Growth Potential
        $growthPoints = match ($growth) {
            'No clear advancement path' => 2,
            'Some opportunities, but limited' => 1,
            'Clear advancement opportunities' => 0,
            default => 0,
        };

        // Factor 2: Job Market Demand for Role
        $marketPoints = match ($market) {
            'High demand for similar roles in industry' => 2,
            'Moderate demand' => 1,
            'Low demand' => 0,
            default => 1,
        };

        // Factor 3: Compensation Competitiveness
        $compPoints = match ($compensation) {
            'Below industry standard' => 2,
            'At industry standard' => 1,
            'Above industry standard' => 0,
            default => 0,
        };

        $totalScore = $growthPoints + $marketPoints + $compPoints;

        if ($totalScore <= 2) {
            $riskLevel = 'Low Risk';
            $interpretation = 'Employee is highly likely to stay. Minimal intervention needed.';
            $badgeClass = 'badge-green';
        } elseif ($totalScore <= 4) {
            $riskLevel = 'Moderate Risk';
            $interpretation = 'Employee may have some concerns but is not actively looking to leave. Engagement and career development efforts recommended.';
            $badgeClass = 'badge-orange';
        } else {
            $riskLevel = 'High Risk';
            $interpretation = 'Employee shows multiple risk factors and could leave within the next 6-12 months. Proactive retention strategies needed.';
            $badgeClass = 'badge-red';
        }

        return [
            'career_growth' => $growth ?: 'Clear advancement opportunities',
            'career_growth_pts' => $growthPoints,
            'job_market' => $market ?: 'Moderate demand',
            'job_market_pts' => $marketPoints,
            'compensation' => $compensation ?: 'Above industry standard',
            'compensation_pts' => $compPoints,
            'total_score' => $totalScore,
            'risk_level' => $riskLevel,
            'interpretation' => $interpretation,
            'badge_class' => $badgeClass,
        ];
    }

    /**
     * Parse period string like "Aug-26", "Aug-2026", "2026-08" into comparable integer YYYYMM (e.g. 202608)
     */
    public static function parseAssessmentPeriod(?string $period): int
    {
        if (!$period) return 0;
        $monthMap = [
            'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'mei' => 5,
            'jun' => 6, 'jul' => 7, 'aug' => 8, 'agu' => 8, 'sep' => 9, 'oct' => 10,
            'okt' => 10, 'nov' => 11, 'dec' => 12, 'des' => 12
        ];
        $trimmed = trim($period);
        if (preg_match('/^([a-zA-Z]+)-(\d+)$/', $trimmed, $m)) {
            $mStr = strtolower(substr($m[1], 0, 3));
            $month = $monthMap[$mStr] ?? 1;
            $y = (int)$m[2];
            if ($y < 100) {
                $y = 2000 + $y;
            }
            return ($y * 100) + $month;
        }
        if (preg_match('/^(\d{4})-(\d{1,2})/', $trimmed, $m)) {
            return ((int)$m[1] * 100) + (int)$m[2];
        }
        return 0;
    }

    /**
     * Synchronize and recalculate employee's Talent Snapshot:
     * - C1: Performance 3-Year points & Baris HAV
     * - C6 -> C2: Latest POTASS assessment feeds into C2 (Terakhir & Sebelumnya)
     * - C1 + C6 -> C3: Determines 16 HAV Box position & Talent Pool status
     */
    public static function syncEmployeeTalentSnapshot(Employee $employee): void
    {
        // 1. Calculate C1 Performance
        $performances = $employee->getThreeYearPerformances();
        $totalScore = 0;
        foreach ($performances as $perf) {
            $totalScore += self::ratingToPoints($perf['rating'] ?? '-');
        }
        $baris = self::calculateBarisHav($totalScore);

        // Keep performance_current attribute in sync with the latest year of C1
        $latestPerf = $performances->last();
        if ($latestPerf && !empty($latestPerf['rating']) && $latestPerf['rating'] !== '-') {
            $employee->performance_current = $latestPerf['rating'];
        }

        // 2. Connect C6 -> C2
        // Get talent assessments ordered chronologically descending (newest first)
        $assessments = $employee->talentAssessments()->get()->sort(function($a, $b) {
            $valA = self::parseAssessmentPeriod($a->assessment_date);
            $valB = self::parseAssessmentPeriod($b->assessment_date);
            if ($valA === $valB) return $b->id <=> $a->id;
            return $valB <=> $valA;
        })->values();

        $latestAssessment = $assessments->first();
        $prevAssessment = $assessments->skip(1)->first();

        $kolomCode = 'C3'; // default

        if ($latestAssessment) {
            if (!empty($latestAssessment->kolom_hav)) {
                $kolomCode = $latestAssessment->kolom_hav;
                $category = match($kolomCode) {
                    'C3' => 'High',
                    'C2', 'C1' => 'Average',
                    default => 'Below Average',
                };
            } else {
                // Determine percentage & kolom from latest assessment
                $pct = (float)($latestAssessment->score_percentage ?: str_replace('%', '', $latestAssessment->potass_score));
                if ($pct <= 0 && (float)$latestAssessment->potass_score > 0) {
                    $pct = (float)$latestAssessment->potass_score;
                }

                if ($pct >= 71.0) {
                    $kolomCode = 'C3';
                    $category = 'High';
                } elseif ($pct >= 61.0) {
                    $kolomCode = 'C2';
                    $category = 'Average';
                } elseif ($pct >= 50.0) {
                    $kolomCode = 'C1';
                    $category = 'Average';
                } else {
                    $kolomCode = 'C0';
                    $category = 'Below Average';
                }
            }

            // Sync to C2 fields in Employee
            $employee->potass_score_last = ($latestAssessment->potass_score && str_contains($latestAssessment->potass_score, '%')) 
                ? $latestAssessment->potass_score 
                : round($pct) . '%';
            $employee->potass_position_last = $latestAssessment->position_standard;
            $employee->potass_category_last = $latestAssessment->category ?: $category;
            $employee->potass_assessor_last = $latestAssessment->assessor;
            $employee->potass_period_last = $latestAssessment->assessment_date;
            $employee->potass_current = $employee->potass_score_last . ' (' . $employee->potass_category_last . ')';

            if ($prevAssessment) {
                $employee->potass_score_prev = ($prevAssessment->potass_score && str_contains($prevAssessment->potass_score, '%'))
                    ? $prevAssessment->potass_score
                    : round((float)$prevAssessment->potass_score) . '%';
                $employee->potass_position_prev = $prevAssessment->position_standard;
                $employee->potass_category_prev = $prevAssessment->category;
                $employee->potass_assessor_prev = $prevAssessment->assessor;
                $employee->potass_period_prev = $prevAssessment->assessment_date;
            }
        } elseif (!empty($employee->potass_score_last)) {
            $num = (float) str_replace('%', '', $employee->potass_score_last);
            if ($num >= 71) $kolomCode = 'C3';
            elseif ($num >= 61) $kolomCode = 'C2';
            elseif ($num >= 50) $kolomCode = 'C1';
            else $kolomCode = 'C0';
        }

        // 3. Calculate C3 HAV 16-Box from Baris (C1) and Kolom (C6)
        $havResult = self::calculateHavBox($baris['code'], $kolomCode);
        $employee->hav_box_current = $havResult['box_label'];
        $employee->hav_box_category = $havResult['category'];
        $employee->talent_pool_status = $havResult['talent_pool'];

        // 4. Calculate C5 if not populated
        if ($employee->flying_risk_score === null) {
            $risk = self::calculateFlyingRisk(
                $employee->flying_risk_career_growth,
                $employee->flying_risk_job_market,
                $employee->flying_risk_compensation
            );
            $employee->flying_risk = $risk['risk_level'];
            $employee->flying_risk_score = $risk['total_score'];
            $employee->flying_risk_career_growth = $risk['career_growth'];
            $employee->flying_risk_career_growth_pts = $risk['career_growth_pts'];
            $employee->flying_risk_job_market = $risk['job_market'];
            $employee->flying_risk_job_market_pts = $risk['job_market_pts'];
            $employee->flying_risk_compensation = $risk['compensation'];
            $employee->flying_risk_compensation_pts = $risk['compensation_pts'];
            $employee->flying_risk_reason = $risk['interpretation'];
            $employee->flying_risk_interpretation = $risk['interpretation'];
        }

        $employee->save();
    }

    /**
     * Synchronize C2 updates to C6 (talent_assessments)
     */
    public static function syncPotassToTalentAssessments(Employee $employee, array $data): void
    {
        // Get existing assessments sorted chronologically descending
        $assessments = $employee->talentAssessments()->get()->sort(function($a, $b) {
            $valA = self::parseAssessmentPeriod($a->assessment_date);
            $valB = self::parseAssessmentPeriod($b->assessment_date);
            if ($valA === $valB) return $b->id <=> $a->id;
            return $valB <=> $valA;
        })->values();

        // 1. Sync "Terakhir" -> Updates latest assessment in C6
        $lastScore = $data['potass_score_last'] ?? '';
        $lastPct = (float)str_replace('%', '', $lastScore);
        $lastKolom = match($data['potass_category_last'] ?? 'High') {
            'High' => 'C3',
            'Average' => ($lastPct >= 61 ? 'C2' : 'C1'),
            default => 'C0',
        };

        $latestAssessment = $assessments->first();
        if ($latestAssessment) {
            $latestAssessment->update([
                'assessment_date' => $data['potass_period_last'] ?: $latestAssessment->assessment_date,
                'position_standard' => $data['potass_position_last'],
                'potass_score' => $lastScore,
                'category' => $data['potass_category_last'],
                'assessor' => $data['potass_assessor_last'],
                'score_percentage' => $lastPct,
                'kolom_hav' => $lastKolom,
            ]);
        } else {
            $employee->talentAssessments()->create([
                'assessment_date' => $data['potass_period_last'] ?: date('M-y'),
                'position_standard' => $data['potass_position_last'],
                'potass_score' => $lastScore,
                'category' => $data['potass_category_last'],
                'assessor' => $data['potass_assessor_last'],
                'score_percentage' => $lastPct,
                'kolom_hav' => $lastKolom,
                'b1_vision_business' => 4.0,
                'b2_customer_focus' => 4.0,
                'b3_interpersonal_skill' => 4.0,
                'b4_analysis_judgment' => 3.0,
                'b5_planning_driving' => 3.0,
                'b6_leading_motivating' => 4.0,
                'b7_teamwork' => 4.0,
                'b8_drive_courage_integrity' => 4.0,
                'weighted_score' => 3.8,
            ]);
        }

        // 2. Sync "Sebelumnya" -> Updates second latest assessment in C6
        if (!empty($data['potass_position_prev']) && !empty($data['potass_score_prev'])) {
            $prevScore = $data['potass_score_prev'];
            $prevPct = (float)str_replace('%', '', $prevScore);
            $prevKolom = match($data['potass_category_prev'] ?? 'Average') {
                'High' => 'C3',
                'Average' => ($prevPct >= 61 ? 'C2' : 'C1'),
                default => 'C0',
            };

            $prevAssessment = $assessments->skip(1)->first();
            if ($prevAssessment) {
                $prevAssessment->update([
                    'assessment_date' => $data['potass_period_prev'] ?: $prevAssessment->assessment_date,
                    'position_standard' => $data['potass_position_prev'],
                    'potass_score' => $prevScore,
                    'category' => $data['potass_category_prev'],
                    'assessor' => $data['potass_assessor_prev'],
                    'score_percentage' => $prevPct,
                    'kolom_hav' => $prevKolom,
                ]);
            } else {
                $employee->talentAssessments()->create([
                    'assessment_date' => $data['potass_period_prev'] ?: date('M-y', strtotime('-2 years')),
                    'position_standard' => $data['potass_position_prev'],
                    'potass_score' => $prevScore,
                    'category' => $data['potass_category_prev'],
                    'assessor' => $data['potass_assessor_prev'],
                    'score_percentage' => $prevPct,
                    'kolom_hav' => $prevKolom,
                    'b1_vision_business' => 3.5,
                    'b2_customer_focus' => 3.5,
                    'b3_interpersonal_skill' => 3.5,
                    'b4_analysis_judgment' => 3.0,
                    'b5_planning_driving' => 3.0,
                    'b6_leading_motivating' => 3.5,
                    'b7_teamwork' => 3.5,
                    'b8_drive_courage_integrity' => 3.5,
                    'weighted_score' => 3.4,
                ]);
            }
        }

        $employee->unsetRelation('talentAssessments');
    }

    /**
     * Sinkronkan 8 kompetensi Manajerial dari tabel Potass (Asesmen sebelumnya & terbaru)
     * ke DetailGapManajerial dan ReviewPengembanganManajerial untuk NRP tertentu.
     */
    public static function syncPotassToGapAndReview(string $nrp): void
    {
        $nrp = trim($nrp);
        if ($nrp === '') {
            return;
        }

        $potassRows = \Illuminate\Support\Facades\DB::table('Potass')
            ->where('NRP', $nrp)
            ->get()
            ->sort(function ($a, $b) {
                $tsA = strtotime((string) ($a->{'Tanggal / Periode Asesmen'} ?? '')) ?: 0;
                $tsB = strtotime((string) ($b->{'Tanggal / Periode Asesmen'} ?? '')) ?: 0;
                if ($tsA === $tsB) {
                    return ((int) ($a->{'No.'} ?? 0)) <=> ((int) ($b->{'No.'} ?? 0));
                }
                return $tsA <=> $tsB;
            })
            ->values();

        if ($potassRows->isEmpty()) {
            return;
        }

        $latest = $potassRows->last();
        $prev = $potassRows->count() >= 2 ? $potassRows->get($potassRows->count() - 2) : null;

        $latestDateStr = (string) ($latest->{'Tanggal / Periode Asesmen'} ?? '');
        $periodYear = preg_match('/\b(20\d{2}|19\d{2})\b/', $latestDateStr, $ym) ? $ym[1] : date('Y');

        $karyawan = \Illuminate\Support\Facades\DB::table('Profile')->where('NRP', $nrp)->first()
            ?: \Illuminate\Support\Facades\DB::table('karyawan')->where('NRP', $nrp)->first();

        $compMap = [
            'Vision & Bus Sense'       => 'Vision & Bus. Sense (15%)',
            'Cust. Focus'              => 'Cust. Focus (15%)',
            'Interpers. Skill'         => 'Interpers. Skill (10%)',
            'Analysis & Judgment'      => 'Analysis & Judgment (10%)',
            'Plan. & Drvg Act.'        => 'Plan. & Drvg Act. (10%)',
            'Leading & Motivating'     => 'Leading & Motivating (15%)',
            'Teamwork'                 => 'Teamwork (10%)',
            'Drive, Courg & Integrity' => 'Drive, Courg & Integ. (15%)',
        ];

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $revCols = collect(\Illuminate\Support\Facades\DB::select('PRAGMA table_info("ReviewPengembanganManajerial")'))->pluck('name')->all();
        $revCompCol = collect(['Kompetensi', 'Kompetensi Manajerial', 'Kompetensi yang Dikembangkan'])->first(fn($c) => in_array($c, $revCols, true));

        foreach ($compMap as $compName => $potassCol) {
            $currVal = (int) round((float) ($latest->{$potassCol} ?? 0));
            $prevVal = $prev ? (int) round((float) ($prev->{$potassCol} ?? 0)) : 0;

            // 1. Sinkronkan ke DetailGapManajerial
            $existingGap = \Illuminate\Support\Facades\DB::table('DetailGapManajerial')
                ->where('NRP', $nrp)
                ->whereRaw('LOWER(TRIM("Kompetensi")) = LOWER(TRIM(?))', [$compName])
                ->first();

            if ($existingGap) {
                $targetVal = (int) ($existingGap->TargetLevel ?? max(4, $currVal));
                $gapVal = $targetVal - $currVal;
                $sev = abs($gapVal) >= 2 ? 'Tinggi' : (abs($gapVal) === 1 ? 'Sedang' : 'Rendah');
                $pdo->prepare('UPDATE "DetailGapManajerial" SET "LevelSebelumnya" = ?, "LevelSaatIni" = ?, "Gap" = ?, "Tingkat Gap" = ? WHERE "NRP" = ? AND "No." = ?')
                    ->execute([(string) $prevVal, (string) $currVal, (string) $gapVal, $sev, $nrp, (string) $existingGap->{'No.'}]);
            } else {
                $targetVal = max(4, $currVal);
                $gapVal = $targetVal - $currVal;
                $sev = abs($gapVal) >= 2 ? 'Tinggi' : (abs($gapVal) === 1 ? 'Sedang' : 'Rendah');
                $maxGapNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "DetailGapManajerial"')->m ?? 0);
                $pdo->prepare('INSERT INTO "DetailGapManajerial" ("No.", "NRP", "Nama Lengkap", "Divisi", "Departemen", "Seksi", "Jabatan", "Kompetensi", "LevelSebelumnya", "Deskripsi Singkat(1)", "LevelSaatIni", "Deskripsi Singkat(2)", "TargetLevel", "Deskripsi Singkat(3)", "Gap", "Tingkat Gap", "Harapan") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([
                        (string) ($maxGapNo + 1),
                        $nrp,
                        $karyawan->{'Nama Lengkap'} ?? ($latest->{'Nama Lengkap'} ?? '-'),
                        $karyawan->Divisi ?? '-',
                        $karyawan->Departemen ?? ($latest->Departemen ?? '-'),
                        $karyawan->Seksi ?? ($latest->Seksi ?? '-'),
                        $karyawan->Jabatan ?? ($latest->Jabatan ?? '-'),
                        $compName,
                        (string) $prevVal,
                        '-',
                        (string) $currVal,
                        '-',
                        (string) $targetVal,
                        '-',
                        (string) $gapVal,
                        $sev,
                        '-',
                    ]);
            }

            // 2. Sinkronkan ke ReviewPengembanganManajerial
            if ($revCompCol) {
                $growth = $currVal - $targetVal;
                $statusVal = $growth > 0 ? 'Meningkat' : ($growth === 0 ? 'Stabil' : 'Belum Meningkat');
                $growthStr = $growth > 0 ? ('+' . $growth) : (string) $growth;

                $existingRev = \Illuminate\Support\Facades\DB::table('ReviewPengembanganManajerial')
                    ->where('NRP', $nrp)
                    ->whereRaw("LOWER(TRIM(\"{$revCompCol}\")) = LOWER(TRIM(?))", [$compName])
                    ->first();

                if ($existingRev) {
                    $pdo->prepare('UPDATE "ReviewPengembanganManajerial" SET "Periode Review" = ?, "Level Sebelumnya" = ?, "Level Saat Ini" = ?, "Level Target" = ?, "Peningkatan" = ?, "Status" = ? WHERE "NRP" = ? AND "No." = ?')
                        ->execute([$periodYear, (string) $prevVal, (string) $currVal, (string) $targetVal, $growthStr, $statusVal, $nrp, (string) $existingRev->{'No.'}]);
                } else {
                    $revMaxNo = (int) (\Illuminate\Support\Facades\DB::selectOne('SELECT MAX(CAST("No." AS INTEGER)) as m FROM "ReviewPengembanganManajerial"')->m ?? 0);
                    $rowMap = [
                        'No.' => (string) ($revMaxNo + 1),
                        'NRP' => $nrp,
                        'Nama Lengkap' => $karyawan->{'Nama Lengkap'} ?? ($latest->{'Nama Lengkap'} ?? '-'),
                        'Divisi' => $karyawan->Divisi ?? '-',
                        'Departemen' => $karyawan->Departemen ?? ($latest->Departemen ?? '-'),
                        'Seksi' => $karyawan->Seksi ?? ($latest->Seksi ?? '-'),
                        'Jabatan' => $karyawan->Jabatan ?? ($latest->Jabatan ?? '-'),
                        $revCompCol => $compName,
                        'Periode Review' => $periodYear,
                        'Level Sebelumnya' => (string) $prevVal,
                        'Level Saat Ini' => (string) $currVal,
                        'Level Target' => (string) $targetVal,
                        'Peningkatan' => $growthStr,
                        'Status' => $statusVal,
                        'Catatan Reviewer' => '-',
                    ];
                    $insertCols = array_values(array_intersect(array_keys($rowMap), $revCols));
                    if (!empty($insertCols)) {
                        $quotedCols = implode(', ', array_map(fn($c) => "\"{$c}\"", $insertCols));
                        $placeholders = implode(', ', array_fill(0, count($insertCols), '?'));
                        $pdo->prepare("INSERT INTO \"ReviewPengembanganManajerial\" ({$quotedCols}) VALUES ({$placeholders})")
                            ->execute(array_map(fn($c) => $rowMap[$c], $insertCols));
                    }
                }
            }
        }
    }

    /**
     * Sinkronkan perubahan level kompetensi Manajerial dari Development Gap / Review Pengembangan
     * kembali ke tabel Potass (asesmen terbaru untuk Level Saat Ini, dan asesmen sebelumnya untuk Level Sebelumnya).
     */
    public static function syncGapToPotass(string $nrp, string $competency, int $currentLevel, ?int $previousLevel = null): void
    {
        $nrp = trim($nrp);
        $compClean = strtolower(trim($competency));
        if ($nrp === '' || $compClean === '') {
            return;
        }

        $aliasMap = [
            'vision & bus sense'       => 'Vision & Bus. Sense (15%)',
            'vision & business sense'  => 'Vision & Bus. Sense (15%)',
            'cust. focus'              => 'Cust. Focus (15%)',
            'customer focus'           => 'Cust. Focus (15%)',
            'interpers. skill'         => 'Interpers. Skill (10%)',
            'interpersonal skill'      => 'Interpers. Skill (10%)',
            'analysis & judgment'      => 'Analysis & Judgment (10%)',
            'analysis & judgement'     => 'Analysis & Judgment (10%)',
            'plan. & drvg act.'        => 'Plan. & Drvg Act. (10%)',
            'planning & driving action'=> 'Plan. & Drvg Act. (10%)',
            'leading & motivating'     => 'Leading & Motivating (15%)',
            'teamwork'                 => 'Teamwork (10%)',
            'drive, courg & integrity' => 'Drive, Courg & Integ. (15%)',
            'drive, courage & integrity'=> 'Drive, Courg & Integ. (15%)',
        ];

        $potassCol = $aliasMap[$compClean] ?? null;
        if (!$potassCol) {
            return;
        }

        $potassRows = \Illuminate\Support\Facades\DB::table('Potass')
            ->where('NRP', $nrp)
            ->get()
            ->sort(function ($a, $b) {
                $tsA = strtotime((string) ($a->{'Tanggal / Periode Asesmen'} ?? '')) ?: 0;
                $tsB = strtotime((string) ($b->{'Tanggal / Periode Asesmen'} ?? '')) ?: 0;
                if ($tsA === $tsB) {
                    return ((int) ($a->{'No.'} ?? 0)) <=> ((int) ($b->{'No.'} ?? 0));
                }
                return $tsA <=> $tsB;
            })
            ->values();

        if ($potassRows->isEmpty()) {
            return;
        }

        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        $recalcAndSave = function ($row, int $newVal) use ($pdo, $potassCol, $nrp) {
            $bScores = [
                'b1_vision_business' => (float) ($potassCol === 'Vision & Bus. Sense (15%)' ? $newVal : ($row->{'Vision & Bus. Sense (15%)'} ?? 4)),
                'b2_customer_focus' => (float) ($potassCol === 'Cust. Focus (15%)' ? $newVal : ($row->{'Cust. Focus (15%)'} ?? 4)),
                'b3_interpersonal_skill' => (float) ($potassCol === 'Interpers. Skill (10%)' ? $newVal : ($row->{'Interpers. Skill (10%)'} ?? 4)),
                'b4_analysis_judgment' => (float) ($potassCol === 'Analysis & Judgment (10%)' ? $newVal : ($row->{'Analysis & Judgment (10%)'} ?? 3)),
                'b5_planning_driving' => (float) ($potassCol === 'Plan. & Drvg Act. (10%)' ? $newVal : ($row->{'Plan. & Drvg Act. (10%)'} ?? 3)),
                'b6_leading_motivating' => (float) ($potassCol === 'Leading & Motivating (15%)' ? $newVal : ($row->{'Leading & Motivating (15%)'} ?? 4)),
                'b7_teamwork' => (float) ($potassCol === 'Teamwork (10%)' ? $newVal : ($row->{'Teamwork (10%)'} ?? 4)),
                'b8_drive_courage_integrity' => (float) ($potassCol === 'Drive, Courg & Integ. (15%)' ? $newVal : ($row->{'Drive, Courg & Integ. (15%)'} ?? 4)),
            ];
            $comp = self::calculateBehaviorCompetency($bScores);
            $pdo->prepare("UPDATE \"Potass\" SET \"{$potassCol}\" = ?, \"Skor Tertimbang\" = ?, \"Skor POTASS (%)\" = ?, \"Kolom HAV\" = ?, \"Kategori\" = ? WHERE \"NRP\" = ? AND \"No.\" = ?")
                ->execute([
                    (string) $newVal,
                    (string) $comp['weighted_score'],
                    round($comp['percentage']) . '%',
                    (string) $comp['kolom_hav'],
                    (string) $comp['category'],
                    $nrp,
                    (string) $row->{'No.'},
                ]);
        };

        $latest = $potassRows->last();
        $recalcAndSave($latest, max(0, min(5, $currentLevel)));

        if ($previousLevel !== null && $previousLevel >= 0 && $potassRows->count() >= 2) {
            $prev = $potassRows->get($potassRows->count() - 2);
            $recalcAndSave($prev, max(0, min(5, $previousLevel)));
        }
    }
}
