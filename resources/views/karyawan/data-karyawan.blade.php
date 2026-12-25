@extends('layouts.app', ['title' => 'MAP-IN - Employee Data'])

@section('content')
<div class="directory-container">
    {{-- Top Overview Header --}}
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:12px;">
        <div>
            <h1 style="font-size:22px; font-weight:800; color:#0b2545; margin:0;">Employee Data</h1>
            <p style="font-size:12.5px; color:#64748b; margin-top:2px;">Manage all employee data, manual entry, Excel file import, and talent profile monitoring.</p>
        </div>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            @if(Auth::check() && Auth::user()->isSuperAdmin())
                {{-- Tombol Manual --}}
                <button type="button" class="btn btn-primary" onclick="openModal('modal-tambah-karyawan')" id="btn-tambah-karyawan" style="display:flex; align-items:center; gap:6px; background:#0b233e; padding:8px 14px; font-weight:600; font-size:12px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    Tambah Manual
                </button>

                {{-- Tombol Impor Excel --}}
                <button type="button" class="btn" onclick="openModal('modal-import-excel')" id="btn-import-excel" style="display:flex; align-items:center; gap:6px; background:#059669; color:#fff; padding:8px 14px; font-weight:600; font-size:12px; border:none; border-radius:4px; cursor:pointer;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line><line x1="10" y1="9" x2="8" y2="9"></line></svg>
                    Import Excel
                </button>

                {{-- Tombol Ekspor Excel --}}
                <a href="{{ route('karyawan.excel.export-all') }}" class="btn btn-outline" style="display:flex; align-items:center; gap:6px; padding:8px 12px; font-weight:600; font-size:12px; text-decoration:none; background:#ffffff; color:#334155; border:1px solid #cbd5e1;" title="Ekspor Seluruh Data Karyawan ke File Excel">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    Ekspor Excel
                </a>
            @elseif(Auth::check() && Auth::user()->isHrAdmin())
                <span class="role-badge-topbar hr" style="padding:6px 12px; font-size:11px;">HR Admin Mode</span>
            @endif
        </div>
    </div>

    {{-- 5 Stat Metric Cards --}}
    <div style="display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 16px; margin-bottom: 24px;">
        <div class="stat-card-single">
            <div class="stat-icon-wrapper" style="background:#eff6ff; color:#1d4ed8;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            </div>
            <div class="stat-content">
                <span class="stat-title">Total Employees</span>
                <span class="stat-number">{{ $stats['total'] }}</span>
                <span style="font-size:10.5px; color:#64748b;">Registered Employees</span>
            </div>
        </div>

        <div class="stat-card-single">
            <div class="stat-icon-wrapper" style="background:#f0fdf4; color:#16a34a;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
            </div>
            <div class="stat-content">
                <span class="stat-title">Talent Pool</span>
                <span class="stat-number">{{ $stats['talent_pool'] }}</span>
                <span style="font-size:10.5px; color:#16a34a; font-weight:600;">Top Candidates</span>
            </div>
        </div>

        <div class="stat-card-single">
            <div class="stat-icon-wrapper" style="background:#fefce8; color:#ca8a04;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><polyline points="17 11 19 13 23 9"></polyline></svg>
            </div>
            <div class="stat-content">
                <span class="stat-title">Potential Candidate</span>
                <span class="stat-number">{{ $stats['potential_candidate'] }}</span>
                <span style="font-size:10.5px; color:#ca8a04; font-weight:600;">HAV Matrix Category</span>
            </div>
        </div>

        <div class="stat-card-single">
            <div class="stat-icon-wrapper" style="background:#eef2ff; color:#4f46e5;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline><polyline points="17 6 23 6 23 12"></polyline></svg>
            </div>
            <div class="stat-content">
                <span class="stat-title">Future Star</span>
                <span class="stat-number">{{ $stats['future_star'] }}</span>
                <span style="font-size:10.5px; color:#4f46e5; font-weight:600;">HAV Matrix Category</span>
            </div>
        </div>

        <div class="stat-card-single">
            <div class="stat-icon-wrapper" style="background:#ecfdf5; color:#059669;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2,9.27 8.91,8.26 12 2"></polygon></svg>
            </div>
            <div class="stat-content">
                <span class="stat-title">Star</span>
                <span class="stat-number">{{ $stats['star'] }}</span>
                <span style="font-size:10.5px; color:#059669; font-weight:600;">Top Talent Category</span>
            </div>
        </div>
    </div>

    {{-- Filter Pencarian Bar --}}
    <div class="dashboard-card" style="margin-bottom:20px; padding:16px 20px;">
        <form action="{{ route('data-karyawan') }}" method="GET" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:10px; flex:1; flex-wrap:wrap;">
                {{-- Input Pencarian NRP / Nama --}}
                <div style="position:relative; flex:1; min-width:240px; max-width:380px;">
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ request('search') }}" 
                        placeholder="Cari berdasarkan NRP atau Nama Karyawan..." 
                        style="width:100%; height:36px; padding:0 36px 0 12px; border:1px solid #cbd5e1; border-radius:4px; font-size:12.5px; outline:none;"
                    >
                    <button type="submit" style="position:absolute; right:6px; top:6px; background:transparent; border:none; color:#475569; cursor:pointer;" title="Cari">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    </button>
                </div>

                {{-- Filter Departemen --}}
                <select name="department" style="height:36px; padding:0 12px; border:1px solid #cbd5e1; border-radius:4px; font-size:12px; color:#1e293b; background:#fff;" onchange="this.form.submit()">
                    <option value="">Semua Departemen</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept }}" {{ request('department') === $dept ? 'selected' : '' }}>{{ $dept }}</option>
                    @endforeach
                </select>

                {{-- Filter 16 HAV Box --}}
                <select name="hav_box" style="height:36px; padding:0 12px; border:1px solid #cbd5e1; border-radius:4px; font-size:12px; color:#1e293b; background:#fff;" onchange="this.form.submit()">
                    <option value="">Semua HAV Box (1–16)</option>
                    @for($b = 1; $b <= 16; $b++)
                        @php $bInfo = \App\Services\TalentCalculatorService::getBoxInfoByNumber($b); @endphp
                        <option value="Box {{ $b }}" {{ request('hav_box') === 'Box ' . $b || request('hav_box') == $b ? 'selected' : '' }}>
                            Box {{ $b }} – {{ $bInfo['name'] }} ({{ $havBoxCounts[$b] ?? 0 }})
                        </option>
                    @endfor
                </select>

                {{-- Filter Talent Pool --}}
                <select name="talent_pool" style="height:36px; padding:0 10px; border:1px solid #cbd5e1; border-radius:4px; font-size:12px; color:#1e293b; background:#fff;" onchange="this.form.submit()">
                    <option value="">Talent Pool (Semua)</option>
                    <option value="YA" {{ request('talent_pool') === 'YA' ? 'selected' : '' }}>Talent Pool: YA</option>
                    <option value="TIDAK" {{ request('talent_pool') === 'TIDAK' ? 'selected' : '' }}>Talent Pool: TIDAK</option>
                </select>

                {{-- Filter Flying Risk --}}
                <select name="flying_risk" style="height:36px; padding:0 10px; border:1px solid #cbd5e1; border-radius:4px; font-size:12px; color:#1e293b; background:#fff;" onchange="this.form.submit()">
                    <option value="">Flying Risk (Semua)</option>
                    <option value="LOW" {{ in_array(request('flying_risk'), ['LOW', 'Low Risk']) ? 'selected' : '' }}>Low Risk</option>
                    <option value="MODERATE" {{ in_array(request('flying_risk'), ['MODERATE', 'MEDIUM', 'Moderate Risk']) ? 'selected' : '' }}>Moderate Risk</option>
                    <option value="HIGH" {{ in_array(request('flying_risk'), ['HIGH', 'High Risk']) ? 'selected' : '' }}>High Risk</option>
                </select>

                {{-- Tampilkan per Halaman --}}
                <div style="display:flex; align-items:center; gap:6px;">
                    <span style="font-size:12px; color:#64748b; white-space:nowrap;">Tampilkan:</span>
                    <select name="per_page" style="height:36px; padding:0 10px; border:1px solid #cbd5e1; border-radius:4px; font-size:12px; color:#1e293b; background:#fff; cursor:pointer;" onchange="this.form.submit()" title="Jumlah data per halaman">
                        <option value="10" {{ request('per_page', 10) == 10 ? 'selected' : '' }}>10 / Halaman</option>
                        <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25 / Halaman</option>
                        <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50 / Halaman</option>
                        <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100 / Halaman</option>
                    </select>
                </div>
            </div>

            <div style="display:flex; gap:8px;">
                @if(request('search') || request('department') || request('hav_box') || request('talent_pool') || request('flying_risk') || (request('per_page') && request('per_page') != 10))
                    <a href="{{ route('data-karyawan') }}" class="btn btn-outline" style="height:36px; display:inline-flex; align-items:center; gap:4px; color:#dc2626; border-color:#fca5a5;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                        Reset Filter
                    </a>
                @endif
                <button type="submit" class="btn btn-primary" style="height:36px;">Terapkan Filter</button>
            </div>
        </form>

        {{-- Active Filter Tags --}}
        @php
            $hasActiveFilters = request('search') || request('department') || request('hav_box') || request('talent_pool') || request('flying_risk');
        @endphp
        @if($hasActiveFilters)
            <div style="display:flex; align-items:center; gap:8px; margin-top:12px; padding-top:12px; border-top:1px dashed #e2e8f0; flex-wrap:wrap;">
                <span style="font-size:11.5px; font-weight:700; color:#475569;">Filter Aktif:</span>
                @if(request('search'))
                    <span style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:11px; font-weight:600; padding:2px 8px; border-radius:12px;">
                        Kata Kunci: "{{ request('search') }}"
                    </span>
                @endif
                @if(request('department'))
                    <span style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:11px; font-weight:600; padding:2px 8px; border-radius:12px;">
                        Departemen: {{ request('department') }}
                    </span>
                @endif
                @if(request('hav_box'))
                    <span style="background:#fef3c7; color:#92400e; border:1px solid #fde68a; font-size:11px; font-weight:700; padding:2px 8px; border-radius:12px;">
                        HAV Box: {{ request('hav_box') }}
                    </span>
                @endif
                @if(request('talent_pool'))
                    <span style="background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0; font-size:11px; font-weight:600; padding:2px 8px; border-radius:12px;">
                        Talent Pool: {{ request('talent_pool') }}
                    </span>
                @endif
                @if(request('flying_risk'))
                    @php
                        $displayRisk = match(strtoupper(request('flying_risk'))) {
                            'LOW', 'LOW RISK' => 'Low Risk',
                            'MODERATE', 'MEDIUM', 'MODERATE RISK' => 'Moderate Risk',
                            'HIGH', 'HIGH RISK' => 'High Risk',
                            default => request('flying_risk'),
                        };
                    @endphp
                    <span style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; font-size:11px; font-weight:600; padding:2px 8px; border-radius:12px;">
                        Flying Risk: {{ $displayRisk }}
                    </span>
                @endif
                <a href="{{ route('data-karyawan') }}" style="font-size:11px; color:#dc2626; text-decoration:underline; font-weight:600; margin-left:4px;">
                    Hapus Semua Filter
                </a>
            </div>
        @endif
    </div>

    {{-- Employee Table List --}}
    <div class="dashboard-card">
        <div class="table-responsive">
            <table class="table-custom" style="min-width:1350px;">
                <thead>
                    <tr>
                        <th class="text-center" style="width:4%;">NO</th>
                        <th class="text-center" style="width:8%;">NRP</th>
                        <th style="width:15%;">Nama</th>
                        <th style="width:9%;">Divisi</th>
                        <th style="width:13%;">Departemen</th>
                        <th style="width:13%;">Seksi</th>
                        <th class="text-center" style="width:10%; white-space:nowrap;">Grade Saat Ini</th>
                        <th class="text-center" style="width:10%;">Performance Terakhir</th>
                        <th class="text-center" style="width:8%;">POTASS Terakhir</th>
                        <th class="text-center" style="width:12%;">HAV 16 Box</th>
                        <th class="text-center" style="width:7%;">Talent Pool</th>
                        <th class="text-center" style="width:8%;">Flying Risk</th>
                        <th class="text-center" style="width:9%;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $emp)
                        @php
                            $latestPerf = method_exists($emp, 'getLatestPerformance') ? $emp->getLatestPerformance() : [];
                            $perfLabel = !empty($latestPerf['label']) ? $latestPerf['label'] : 'FY26';
                            $perfRating = !empty($latestPerf['rating']) && $latestPerf['rating'] !== '-' ? $latestPerf['rating'] : ($emp->performance_current ?? '-');
                            
                            $rawPotass = $emp->potass_score_last ?: $emp->potass_current;
                            $potassPercent = '-';
                            if (!empty($rawPotass)) {
                                if (preg_match('/(\d+(?:\.\d+)?%?)/', $rawPotass, $pMatches)) {
                                    $potassPercent = str_ends_with($pMatches[1], '%') ? $pMatches[1] : $pMatches[1] . '%';
                                }
                            }

                            $hav = method_exists($emp, 'getHavBoxDetails')
                                ? $emp->getHavBoxDetails()
                                : (function () use ($emp) {
                                    $bNum = (int) str_replace('Box ', '', $emp->hav_box_current ?? '0');
                                    $bInfo = $bNum > 0 ? \App\Services\TalentCalculatorService::getBoxInfoByNumber($bNum) : null;
                                    $bCat = (!empty($emp->hav_box_category) && $emp->hav_box_category !== '-') ? $emp->hav_box_category : ($bInfo['name'] ?? '-');
                                    return [
                                        'box_number' => $bNum ?: '-',
                                        'box_label' => $emp->hav_box_current ?? '-',
                                        'category' => $bCat,
                                        'talent_pool' => $emp->talent_pool_status ?? ($bInfo['talent_pool'] ?? '-'),
                                        'color' => $bInfo['color'] ?? '#e2e8f0',
                                        'textColor' => $bInfo['textColor'] ?? '#1e293b',
                                    ];
                                })();
                            $boxCategory = $hav['category'] ?? 'Unmapped';
                            $boxColor = $hav['color'] ?? '#e2e8f0';
                            $boxTextColor = $hav['textColor'] ?? '#1e293b';
                            $boxLabel = $hav['box_label'] ?? ('Box ' . ($hav['box_number'] ?? '-'));
                        @endphp
                        <tr>
                            <td class="text-center" style="font-weight:600; color:#64748b;">
                                {{ ($employees->currentPage() - 1) * $employees->perPage() + $loop->iteration }}
                            </td>
                            <td class="text-center font-bold" style="color:#0056b3; font-size:12px;">{{ $emp->nik }}</td>
                            <td>
                                <div style="font-weight:700; color:#0f172a; font-size:13px;">{{ $emp->name }}</div>
                            </td>
                            <td style="font-size:12px; color:#334155;">{{ $emp->division ?: '-' }}</td>
                            <td>
                                <div style="font-weight:600; color:#1e293b; font-size:12.5px;">{{ $emp->department }}</div>
                            </td>
                            <td style="font-size:12px; color:#334155;">{{ $emp->section ?: '-' }}</td>
                            <td class="text-center font-bold" style="font-size:12px; white-space:nowrap;">{{ $emp->current_job_class }} / {{ $emp->current_grade }}</td>
                            <td class="text-center">
                                <span class="badge-green" style="font-size:11.5px; font-weight:700; padding:2px 8px;">
                                    {{ $perfRating }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge-green" style="font-size:11.5px; font-weight:700; padding:2px 8px;">
                                    {{ $potassPercent }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span style="display:inline-block; padding:3px 9px; border-radius:12px; font-size:11px; font-weight:700; background:{{ $boxColor }}; color:{{ $boxTextColor }}; border:1px solid rgba(0,0,0,0.08); white-space:nowrap;" title="{{ $boxLabel }} - {{ $boxCategory }}">
                                    {{ $boxCategory }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if($emp->talent_pool_status === 'YA' || ($hav['talent_pool'] ?? '') === 'YA')
                                    <span class="badge-green">YA</span>
                                @else
                                    <span class="badge-red">TIDAK</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="{{ $emp->flying_risk_badge_class }}">
                                    {{ $emp->flying_risk_formatted }}
                                </span>
                            </td>
                            <td class="text-center">
                                <div style="display:flex; align-items:center; justify-content:center; gap:5px;">
                                    <a href="{{ route('karyawan.show', ['nik' => $emp->nik, 'tab' => 'profil-individu']) }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;" title="Lihat Profil">
                                        Profil
                                    </a>
                                    @if(Auth::check() && Auth::user()->isSuperAdmin())
                                        <button 
                                            type="button" 
                                            class="btn btn-outline btn-edit-karyawan" 
                                            style="padding:4px 7px; font-size:11px; color:#2563eb; border-color:#93c5fd;" 
                                            title="Edit Data Karyawan (Super Admin)"
                                            data-nik="{{ $emp->nik }}"
                                            data-name="{{ $emp->name }}"
                                            data-position="{{ $emp->position }}"
                                            data-department="{{ $emp->department }}"
                                            data-section="{{ $emp->section }}"
                                            data-education="{{ $emp->education }}"
                                            data-age="{{ $emp->age }}"
                                            data-tenure="{{ $emp->tenure_years }}"
                                            data-jobclass="{{ $emp->current_job_class }}"
                                            data-grade="{{ $emp->current_grade }}"
                                            data-grade-since="{{ $emp->grade_since }}"
                                            data-position-since="{{ $emp->position_since }}"
                                        >
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                        </button>
                                        <button 
                                            type="button" 
                                            class="btn btn-outline btn-hapus-karyawan" 
                                            style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" 
                                            title="Hapus Karyawan (Super Admin)"
                                            data-nik="{{ $emp->nik }}"
                                            data-name="{{ $emp->name }}"
                                        >
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center text-muted" style="padding: 36px 20px;">
                                <div style="display:flex; flex-direction:column; align-items:center; gap:8px;">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                    <span style="font-weight:600; color:#475569;">Tidak ada data karyawan yang cocok dengan kriteria pencarian / filter Anda.</span>
                                    <a href="{{ route('data-karyawan') }}" class="btn btn-outline" style="font-size:12px; margin-top:4px;">Reset Filter Pencarian</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Custom Compact & Attractive Pagination --}}
        {{ $employees->links('components.pagination') }}
    </div>
</div>

{{-- Super Admin Modals --}}
@include('components.employee-crud-modals')
@endsection
