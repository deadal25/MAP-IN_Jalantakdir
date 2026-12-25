@extends('layouts.app', ['title' => 'MAP-IN - Import Talent Data'])

@section('content')
<div class="directory-container">
    
    {{-- Top Overview Header (Sesuai Desain Halaman Data Karyawan) --}}
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:12px;">
        <div>
            <h1 style="font-size:22px; font-weight:800; color:#0b2545; margin:0;">Import Talent Data</h1>
        </div>

        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                {{-- Tombol Tambah Manual (Membuka modal tambah untuk sheet aktif) --}}
                <button type="button" class="btn btn-primary" onclick="openTambahModalForActiveSheet()" id="btn-tambah-manual-raw" style="display:flex; align-items:center; gap:6px; background:#0b233e; padding:8px 14px; font-weight:600; font-size:12px;" title="Add data for active sheet">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span id="btn-top-tambah-label">Add Manual</span>
                </button>

                {{-- Download Active Sheet Template --}}
                <a href="{{ route('karyawan.excel.template', ['sheet' => $activeSheet, 'lang' => 'id']) }}" id="btn-top-download-template" class="btn btn-outline tpl-download-link" data-tpl-sheet="{{ $activeSheet }}" style="display:flex; align-items:center; gap:6px; padding:8px 12px; font-weight:600; font-size:12px; text-decoration:none; background:#eff6ff; color:#1d4ed8; border:1px solid #93c5fd;" title="Download Excel template for the active sheet only">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    <span id="btn-top-template-label">Download Template</span>
                </a>

                {{-- Download All Sheets Template (Only shown on Profile sheet) --}}
                <a href="{{ route('karyawan.excel.template', ['sheet' => 'all', 'lang' => 'id']) }}" id="btn-top-download-all-template" class="btn btn-outline tpl-download-link" data-tpl-sheet="all" style="display:{{ $activeSheet === 'profile' ? 'flex' : 'none' }}; align-items:center; gap:6px; padding:8px 12px; font-weight:700; font-size:12px; text-decoration:none; background:#ecfdf5; color:#047857; border:1px solid #6ee7b7;" title="Download complete multi-sheet Excel template (All Sheets)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    <span>Download All Sheets</span>
                </a>

                {{-- Tombol Ekspor Excel --}}
                <a href="{{ route('karyawan.excel.export-all') }}" class="btn btn-outline" style="display:flex; align-items:center; gap:6px; padding:8px 12px; font-weight:600; font-size:12px; text-decoration:none; background:#ffffff; color:#334155; border:1px solid #cbd5e1;" title="Export all talent data to official Excel workbook">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    Export Excel
                </a>

                @if(Auth::user()->isSuperAdmin())
                    {{-- Tombol Hapus Semua Data / Per Sheet (Khusus Super Admin) --}}
                    <button type="button" class="btn" onclick="handleDeleteAllOrSheetData()" id="btn-hapus-semua-data" style="display:flex; align-items:center; gap:6px; background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:8px 13px; font-weight:600; font-size:12px; border-radius:4px; cursor:pointer;" title="Delete data">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                        <span id="btn-hapus-semua-label">Delete All Data</span>
                    </button>
                @endif
            @else
                <span class="role-badge-topbar hr" style="padding:6px 12px; font-size:11px;">Viewer Mode</span>
            @endif
        </div>
    </div>

    {{-- Dotted Dropzone Card --}}
    <div id="raw-excel-dropzone" class="dashboard-card" style="border: 2px dashed #94a3b8; padding: 16px 20px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; gap: 16px; cursor: pointer; transition: all 0.2s;" onclick="triggerDirectExcelImport()" ondragover="handleDragOver(event)" ondragleave="handleDragLeave(event)" ondrop="handleDropFile(event)">
        <div style="display:flex; align-items:center; gap:16px;">
            <div style="background:#ede9fe; color:#7c3aed; width:42px; height:42px; border-radius:8px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
            </div>
            <div>
                <div style="font-weight:700; color:#1e293b; font-size:13.5px;">Drag &amp; drop Excel file here</div>
            </div>
        </div>
        <span class="btn btn-outline" style="font-size:11.5px; padding:6px 14px; font-weight:700; color:#2563eb; border-color:#bfdbfe; background:#eff6ff; flex-shrink:0;">Choose File</span>
    </div>

    {{-- Hidden file input for direct drop/click --}}
    <input type="file" id="raw-direct-excel-input" accept=".xlsx,.xls,.csv" style="display:none;" onchange="handleDirectFileSelect(this)">

    @if($profiles->isEmpty())
    <div style="background:#fef2f2; border:1px solid #fecaca; border-left:4px solid #dc2626; border-radius:6px; padding:12px 16px; margin-bottom:16px; display:flex; align-items:center; gap:10px; color:#991b1b; font-size:12.5px;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
        <div><strong>Employee Profile Data is Empty:</strong> You must import or add data in the <strong>Profile</strong> sheet first. Other sheets cannot be imported until Profile data is available.</div>
    </div>
    @endif

    {{-- Filter Pencarian Bar (Identik dengan Desain Data Karyawan) --}}
    <div class="dashboard-card" style="margin-bottom:20px; padding:16px 20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:10px; flex:1; flex-wrap:wrap;">
                {{-- Input Pencarian NRP / Nama --}}
                <div style="position:relative; flex:1; min-width:240px; max-width:380px;">
                    <input 
                        type="text" 
                        id="raw-search-input" 
                        placeholder="Search by NRP or Employee Name..." 
                        style="width:100%; height:36px; padding:0 36px 0 12px; border:1px solid #cbd5e1; border-radius:4px; font-size:12.5px; outline:none;"
                        oninput="handleSearchFilter(this.value)"
                    >
                    <button type="button" style="position:absolute; right:6px; top:6px; background:transparent; border:none; color:#475569; cursor:pointer;" title="Cari">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    </button>
                </div>

                {{-- Filter Departemen --}}
                <select id="raw-dept-select" style="height:36px; padding:0 12px; border:1px solid #cbd5e1; border-radius:4px; font-size:12px; color:#1e293b; background:#fff; cursor:pointer;" onchange="handleDeptFilter(this.value)">
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept }}">{{ $dept }}</option>
                    @endforeach
                </select>

                {{-- Tampilkan per Halaman --}}
                <div style="display:flex; align-items:center; gap:6px;">
                    <span style="font-size:12px; color:#64748b; white-space:nowrap;">Show:</span>
                    <select id="raw-per-page-select" style="height:36px; padding:0 10px; border:1px solid #cbd5e1; border-radius:4px; font-size:12px; color:#1e293b; background:#fff; cursor:pointer;" onchange="changePerPage(this.value)" title="Jumlah data per halaman">
                        <option value="10">10 / Page</option>
                        <option value="25">25 / Page</option>
                        <option value="50">50 / Page</option>
                        <option value="100">100 / Page</option>
                        <option value="999999">All / Page</option>
                    </select>
                </div>
            </div>

            <div style="display:flex; align-items:center; gap:8px;">
                <button type="button" id="btn-reset-raw-filter" class="btn btn-outline" style="height:36px; display:none; align-items:center; gap:4px; color:#dc2626; border-color:#fca5a5; font-size:12px;" onclick="resetRawFilters()">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    Reset Filter
                </button>
                <div style="display:flex; align-items:center; gap:6px; background:#f8fafc; padding:6px 12px; border-radius:4px; border:1px solid #e2e8f0; font-size:12px; color:#64748b;">
                    <strong id="raw-sheet-name-label" style="color:#0b233e; font-weight:700;">Profile</strong>
                </div>
            </div>
        </div>



        {{-- Active Filter Tags --}}
        <div id="raw-active-filter-tags" style="display:none; align-items:center; gap:8px; margin-top:12px; padding-top:12px; border-top:1px dashed #e2e8f0; flex-wrap:wrap;">
            <span style="font-size:11.5px; font-weight:700; color:#475569;">Active Filters:</span>
            <span id="tag-search" style="display:none; background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:11px; font-weight:600; padding:2px 8px; border-radius:12px;"></span>
            <span id="tag-dept" style="display:none; background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:11px; font-weight:600; padding:2px 8px; border-radius:12px;"></span>
            <a href="javascript:void(0)" onclick="resetRawFilters()" style="font-size:11px; color:#dc2626; text-decoration:underline; font-weight:600; margin-left:4px;">
                Clear All Filters
            </a>
        </div>
    </div>

    {{-- Main Table Card Container (Desain Identik dengan Data Karyawan) --}}
    <div class="dashboard-card" style="padding: 18px 20px;">
        
        {{-- ======================================================== --}}
        {{-- TABLES PER SHEET (Menggunakan class .table-custom)       --}}
        {{-- ======================================================== --}}
        
        {{-- SHEET 1: PROFILE TABLE --}}
        <div id="sheet-table-profile" class="raw-sheet-section {{ $activeSheet === 'profile' ? 'active' : '' }}">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                <div>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;">Employee Master Profile Data</div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table-custom" style="min-width:1550px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:4%;">NO</th>
                            <th class="text-center" style="width:7%;">NRP</th>
                            <th style="width:15%;">Nama Lengkap</th>
                            <th style="width:11%;">Divisi</th>
                            <th style="width:13%;">Departemen</th>
                            <th style="width:10%;">Seksi</th>
                            <th style="width:13%;">Jabatan</th>
                            <th class="text-center" style="width:11%; min-width:135px;">Pendidikan</th>
                            <th class="text-center" style="width:7%;">Job Class</th>
                            <th class="text-center" style="width:7%;">Grade</th>
                            <th class="text-center" style="width:5%;">Usia</th>
                            <th class="text-center" style="width:7%;">Masa Kerja</th>
                            <th class="text-center" style="width:8%;">Grade Sejak</th>
                            <th class="text-center" style="width:8%;">Jabatan Sejak</th>
                            <th class="text-center" style="width:8%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-profile">
                        @forelse($profiles as $row)
                            <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name']) }}" data-dept="{{ $row['department'] }}">
                                <td class="text-center raw-col-no" style="font-weight:600; color:#64748b;">{{ $row['no'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3; font-size:12px;">{{ $row['nik'] }}</td>
                                <td>
                                    <div style="font-weight:700; color:#0f172a; font-size:13px;">{{ $row['name'] }}</div>
                                </td>
                                <td style="font-size:12px; color:#334155;">{{ $row['division'] ?? '-' }}</td>
                                <td>
                                    <div style="font-weight:600; color:#1e293b; font-size:12.5px;">{{ $row['department'] }}</div>
                                </td>
                                <td>{{ $row['section'] ?: '-' }}</td>
                                <td>{{ $row['position'] ?: '-' }}</td>
                                <td class="text-center">{{ $row['education'] ?: '-' }}</td>
                                <td class="text-center font-bold" style="color:#0056b3;">{{ $row['current_job_class'] ?: '-' }}</td>
                                <td class="text-center font-semibold">{{ $row['current_grade'] ?: '-' }}</td>
                                <td class="text-center">{{ $row['age'] }} Th</td>
                                <td class="text-center">{{ $row['tenure_years'] }} Th</td>
                                <td class="text-center" style="font-size:11.5px;">{{ $row['grade_since'] ?: '-' }}</td>
                                <td class="text-center" style="font-size:11.5px;">{{ $row['position_since'] ?: '-' }}</td>
                                <td class="text-center">
                                    <div style="display:flex; align-items:center; justify-content:center; gap:5px;">
                                        <a href="{{ route('karyawan.show', ['nik' => $row['nik']]) }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;" title="View Full Profile">
                                            View
                                        </a>
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button"
                                                onclick="openEditProfileModal(this)"
                                                data-nik="{{ $row['nik'] }}"
                                                data-name="{{ $row['name'] }}"
                                                data-division="{{ $row['division'] ?? '' }}"
                                                data-department="{{ $row['department'] ?? '' }}"
                                                data-section="{{ $row['section'] ?? '' }}"
                                                data-position="{{ $row['position'] ?? '' }}"
                                                data-education="{{ $row['education'] ?? 'S1' }}"
                                                data-jobclass="{{ $row['job_class'] ?? ($row['current_job_class'] ?? '') }}"
                                                data-grade="{{ $row['grade'] ?? ($row['current_grade'] ?? '') }}"
                                                data-age="{{ $row['age'] ?? '' }}"
                                                data-tenure="{{ $row['tenure'] ?? ($row['tenure_years'] ?? '') }}"
                                                data-gradesince="{{ $row['grade_since'] ?? '' }}"
                                                data-positionsince="{{ $row['position_since'] ?? '' }}"
                                                class="btn btn-outline" style="padding:4px 8px; font-size:11.5px;">Edit</button>
                                        @endif
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button" 
                                                class="btn btn-outline btn-delete-raw" 
                                                onclick="confirmDeleteRow('profile', '{{ $row['nik'] }}', '{{ addslashes($row['name']) }}')"
                                                style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" 
                                                data-sheet="profile"
                                                data-nik="{{ $row['nik'] }}"
                                                data-name="{{ $row['name'] }}"
                                                title="Hapus Karyawan">
                                                <svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="14" class="text-center text-muted" style="padding:36px 20px;">Belum ada data profil karyawan terdaftar.</td></tr>
                        @endforelse
                        <tr class="raw-empty-row" style="display:none;">
                            <td colspan="14" class="text-center text-muted" style="padding: 36px 20px;">
                                <div style="display:flex; flex-direction:column; align-items:center; gap:8px;">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                    <span style="font-weight:600; color:#475569;">No matching rows found for your search / filter criteria.</span>
                                    <button type="button" onclick="resetRawFilters()" class="btn btn-outline" style="font-size:12px; margin-top:4px;">Reset Search Filter</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>



        {{-- SHEET 2: PERFORMANCE TABLE --}}
        <div id="sheet-table-performance" class="raw-sheet-section {{ $activeSheet === 'performance' ? 'active' : '' }}">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                <div>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;">Employee Performance Appraisal Data</div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table-custom" style="min-width:1150px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:4%;">NO</th>
                            <th class="text-center" style="width:8%;">NRP</th>
                            <th style="width:16%;">Nama Lengkap</th>
                            <th style="width:10%;">Divisi</th>
                            <th style="width:14%;">Departemen</th>
                            <th style="width:14%;">Jabatan</th>
                            <th class="text-center" style="width:7%;">2023</th>
                            <th class="text-center" style="width:7%;">2024</th>
                            <th class="text-center" style="width:7%;">2025</th>
                            <th class="text-center" style="width:7%;">2026</th>
                            <th class="text-center" style="width:8%;">Total Skor</th>
                            <th class="text-center" style="width:11%;">Baris HAV</th>
                            <th class="text-center" style="width:8%;">Rating Terkini</th>
                            <th class="text-center" style="width:8%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-performance">
                        @forelse($performances as $row)
                            <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name']) }}" data-dept="{{ $row['department'] }}">
                                <td class="text-center raw-col-no" style="font-weight:600; color:#64748b;">{{ $row['no'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3; font-size:12px;">{{ $row['nik'] }}</td>
                                <td>
                                    <div style="font-weight:700; color:#0f172a; font-size:13px;">{{ $row['name'] }}</div>
                                </td>
                                <td style="font-size:12px; color:#334155;">{{ $row['division'] ?? '-' }}</td>
                                <td>
                                    <div style="font-weight:600; color:#1e293b; font-size:12.5px;">{{ $row['department'] }}</div>
                                </td>
                                <td>{{ $row['position'] }}</td>
                                <td class="text-center font-bold">{{ $row['p2023'] }}</td>
                                <td class="text-center font-bold">{{ $row['p2024'] }}</td>
                                <td class="text-center font-bold">{{ $row['p2025'] }}</td>
                                <td class="text-center font-bold">{{ $row['p2026'] ?? '-' }}</td>
                                <td class="text-center font-bold" style="color:#0056b3;">{{ $row['total_points'] }}</td>
                                <td class="text-center">
                                    <span class="badge-table-green">{{ $row['baris_hav'] }}</span>
                                </td>
                                <td class="text-center font-bold">{{ $row['performance_current'] }}</td>
                                <td class="text-center">
                                    <div style="display:flex; align-items:center; justify-content:center; gap:5px;">
                                        <a href="{{ route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'talent-snapshot']) }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;" title="View Snapshot">
                                            View
                                        </a>
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button"
                                                onclick="openEditPerformanceModal(this)"
                                                data-rowid="{{ $row['rowid'] ?? '' }}"
                                                data-no="{{ $row['no'] ?? '' }}"
                                                data-nik="{{ $row['nik'] }}"
                                                data-years="{{ json_encode(['2023' => $row['p2023'] ?? '-', '2024' => $row['p2024'] ?? '-', '2025' => $row['p2025'] ?? '-', '2026' => $row['p2026'] ?? '-']) }}"
                                                class="btn btn-outline" style="padding:4px 8px; font-size:11.5px;">Edit</button>
                                        @endif
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button" 
                                                class="btn btn-outline btn-delete-raw" 
                                                onclick="confirmDeleteRow('performance', '{{ $row['nik'] }}', '{{ addslashes($row['name']) }}')"
                                                style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" 
                                                data-sheet="performance"
                                                data-nik="{{ $row['nik'] }}"
                                                data-name="{{ $row['name'] }}"
                                                title="Reset Performance">
                                                <svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="12" class="text-center text-muted" style="padding:36px 20px;">Belum ada data performance terdaftar.</td></tr>
                        @endforelse
                        <tr class="raw-empty-row" style="display:none;">
                            <td colspan="12" class="text-center text-muted" style="padding: 36px 20px;">
                                <div style="display:flex; flex-direction:column; align-items:center; gap:8px;">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                    <span style="font-weight:600; color:#475569;">No matching rows found for your search / filter criteria.</span>
                                    <button type="button" onclick="resetRawFilters()" class="btn btn-outline" style="font-size:12px; margin-top:4px;">Reset Search Filter</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>



        {{-- SHEET 3: POTASS TABLE --}}
        <div id="sheet-table-potass" class="raw-sheet-section {{ $activeSheet === 'potass' ? 'active' : '' }}">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                <div>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;">Asesmen Potensi Talenta</div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table-custom" style="min-width:1550px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:4%;">NO</th>
                            <th class="text-center" style="width:7%;">NRP</th>
                            <th style="width:15%;">Nama Lengkap</th>
                            <th style="width:11%;">Divisi</th>
                            <th style="width:13%;">Departemen</th>
                            <th style="width:10%;">Seksi</th>
                            <th style="white-space:nowrap;">Tanggal / Periode Asesmen</th>
                            <th style="white-space:nowrap;">Standar Jabatan</th>
                            <th style="white-space:nowrap;">Assessor / Penilai</th>
                            <th class="text-center" style="white-space:nowrap; line-height:1.25;">Vision &amp;<br>Bus Sense</th>
                            <th class="text-center" style="white-space:nowrap; line-height:1.25;">Cust.<br>Focus</th>
                            <th class="text-center" style="white-space:nowrap; line-height:1.25;">Interpers.<br>Skill</th>
                            <th class="text-center" style="white-space:nowrap; line-height:1.25;">Analysis &amp;<br>Judgment</th>
                            <th class="text-center" style="white-space:nowrap; line-height:1.25;">Plan. &amp;<br>Drvg Act.</th>
                            <th class="text-center" style="white-space:nowrap; line-height:1.25;">Leading &amp;<br>Motivating</th>
                            <th class="text-center" style="white-space:nowrap; line-height:1.25;">Teamwork</th>
                            <th class="text-center" style="white-space:nowrap; line-height:1.25;">Drive, Courg<br>&amp; Integrity</th>
                            <th class="text-center" style="width:8%;">POTASS %</th>
                            <th class="text-center" style="width:10%;">Kolom HAV</th>
                            <th class="text-center" style="width:7%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-potass">
                        @forelse($potasses as $row)
                            <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name']) }}" data-dept="{{ $row['department'] }}">
                                <td class="text-center raw-col-no" style="font-weight:600; color:#64748b;">{{ $row['no'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3; font-size:12px;">{{ $row['nik'] }}</td>
                                <td>
                                    <div style="font-weight:700; color:#0f172a; font-size:13px;">{{ $row['name'] }}</div>
                                </td>
                                <td style="font-size:12px; color:#334155;">{{ $row['division'] ?? '-' }}</td>
                                <td style="font-size:12px; color:#334155;">{{ $row['department'] ?? '-' }}</td>
                                <td style="font-size:12px; color:#334155;">{{ $row['section'] ?? '-' }}</td>
                                <td style="font-size:12px; color:#334155;">{{ $row['assessment_date'] ?? '-' }}</td>
                                <td style="font-size:12px; color:#334155;">{{ $row['position_standard'] ?? '-' }}</td>
                                <td style="font-size:12px; color:#334155;">{{ $row['assessor'] ?? '-' }}</td>
                                <td class="text-center">{{ $row['b1'] }}</td>
                                <td class="text-center">{{ $row['b2'] }}</td>
                                <td class="text-center">{{ $row['b3'] }}</td>
                                <td class="text-center">{{ $row['b4'] }}</td>
                                <td class="text-center">{{ $row['b5'] }}</td>
                                <td class="text-center">{{ $row['b6'] }}</td>
                                <td class="text-center">{{ $row['b7'] }}</td>
                                <td class="text-center">{{ $row['b8'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3;">{{ $row['score_pct'] }}</td>
                                <td class="text-center">
                                    <span class="badge-table-green">{{ $row['kolom_hav'] }}</span>
                                </td>
                                <td class="text-center">
                                    <div style="display:flex; align-items:center; justify-content:center; gap:5px;">
                                        <a href="{{ route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'talent-snapshot']) }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;" title="View Snapshot">
                                            View
                                        </a>
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button"
                                                onclick="openEditPotassModal(this)"
                                                data-no="{{ !empty($row['id']) ? $row['id'] : ($row['no'] ?? '') }}"
                                                data-nik="{{ $row['nik'] }}"
                                                data-date="{{ $row['assessment_date'] ?? '' }}"
                                                data-position="{{ $row['position_standard'] ?? '' }}"
                                                data-assessor="{{ $row['assessor'] ?? '' }}"
                                                data-b1="{{ $row['b1'] ?? 4 }}"
                                                data-b2="{{ $row['b2'] ?? 4 }}"
                                                data-b3="{{ $row['b3'] ?? 4 }}"
                                                data-b4="{{ $row['b4'] ?? 4 }}"
                                                data-b5="{{ $row['b5'] ?? 4 }}"
                                                data-b6="{{ $row['b6'] ?? 4 }}"
                                                data-b7="{{ $row['b7'] ?? 4 }}"
                                                data-b8="{{ $row['b8'] ?? 4 }}"
                                                class="btn btn-outline" style="padding:4px 8px; font-size:11.5px;">Edit</button>
                                        @endif
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button" 
                                                class="btn btn-outline btn-delete-raw" 
                                                onclick="confirmDeleteRow('potass', '{{ $row['nik'] }}', '{{ addslashes($row['name']) }}', '{{ $row['no'] ?? '' }}')"
                                                style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" 
                                                data-sheet="potass"
                                                data-nik="{{ $row['nik'] }}"
                                                data-name="{{ $row['name'] }}"
                                                title="Reset Potass">
                                                <svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="15" class="text-center text-muted" style="padding:36px 20px;">Belum ada data potass terdaftar.</td></tr>
                        @endforelse
                        <tr class="raw-empty-row" style="display:none;">
                            <td colspan="15" class="text-center text-muted" style="padding: 36px 20px;">
                                <div style="display:flex; flex-direction:column; align-items:center; gap:8px;">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                    <span style="font-weight:600; color:#475569;">No matching rows found for your search / filter criteria.</span>
                                    <button type="button" onclick="resetRawFilters()" class="btn btn-outline" style="font-size:12px; margin-top:4px;">Reset Search Filter</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>



        {{-- SHEET 3B: STRENGTH TABLE --}}
        <div id="sheet-table-strength" class="raw-sheet-section {{ $activeSheet === 'strength' ? 'active' : '' }}">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                <div>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;">Kekuatan Utama Karyawan (Strength)</div>
                    <div style="font-size:11px; color:#64748b;">Data kekuatan utama karyawan yang terhubung dengan profil &amp; talent snapshot (C4).</div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table-custom" style="min-width:1250px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:4%;">NO</th>
                            <th class="text-center" style="width:7%;">NRP</th>
                            <th style="width:15%; white-space:nowrap;">Nama Lengkap</th>
                            <th style="width:10%;">Divisi</th>
                            <th style="width:12%;">Departemen</th>
                            <th style="width:10%;">Seksi</th>
                            <th style="width:14%;">Nama Kekuatan</th>
                            <th style="width:18%;">Deskripsi Singkat</th>
                            <th style="width:10%;">Sumber Validasi</th>
                            <th style="width:10%;">Dokumentasi URL</th>
                            <th class="text-center" style="width:7%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-strength">
                        @forelse($strengths as $row)
                            <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name']) }}" data-dept="{{ $row['department'] }}">
                                <td class="text-center raw-col-no" style="font-weight:600; color:#64748b;">{{ $row['no'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3; font-size:12px;">{{ $row['nik'] }}</td>
                                <td><div style="font-weight:700; color:#0f172a; font-size:13px;">{{ $row['name'] }}</div></td>
                                <td style="font-size:12px; color:#334155;">{{ $row['division'] ?? '-' }}</td>
                                <td style="font-size:12px; color:#334155;">{{ $row['department'] ?? '-' }}</td>
                                <td style="font-size:12px; color:#334155;">{{ $row['section'] ?? '-' }}</td>
                                <td style="font-weight:600; color:#0f172a;">{{ $row['strength_name'] ?? '-' }}</td>
                                <td style="font-size:12px; color:#334155;">{{ $row['description'] ?? '-' }}</td>
                                <td style="font-size:12px; color:#334155;">{{ $row['validation_source'] ?? '-' }}</td>
                                <td style="font-size:12px; color:#334155;">{{ $row['doc_url'] ?? '-' }}</td>
                                <td class="text-center">
                                    <div style="display:flex; align-items:center; justify-content:center; gap:5px;">
                                        <a href="{{ route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'talent-snapshot']) }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;">View</a>
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button"
                                                onclick="openEditStrengthModal(this)"
                                                data-no="{{ !empty($row['id']) ? $row['id'] : $row['no'] }}"
                                                data-nik="{{ $row['nik'] }}"
                                                data-strength="{{ $row['strength_name'] ?? '' }}"
                                                data-desc="{{ $row['description'] ?? '' }}"
                                                data-source="{{ $row['validation_source'] ?? '' }}"
                                                data-doc="{{ $row['doc_url'] ?? '' }}"
                                                class="btn btn-outline" style="padding:4px 8px; font-size:11.5px;">Edit</button>
                                            <button type="button" class="btn btn-outline btn-delete-raw" onclick="confirmDeleteRow('strength', '{{ $row['nik'] }}', '{{ addslashes($row['name']) }}', '{{ $row['no'] }}')" style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" title="Delete"><svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center text-muted" style="padding:28px;">Belum ada data Strength.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- SHEET 4: FLYING RISK TABLE --}}
        <div id="sheet-table-flyingrisk" class="raw-sheet-section {{ $activeSheet === 'flyingrisk' ? 'active' : '' }}">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                <div>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;">Tingkat Risiko Turn-over</div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table-custom" style="min-width:1150px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:4%;">NO</th>
                            <th class="text-center" style="width:7%;">NRP</th>
                            <th style="width:16%; white-space:nowrap;">Nama Lengkap</th>
                            <th style="width:10%;">Divisi</th>
                            <th style="width:12%;">Departemen</th>
                            <th style="width:10%;">Seksi</th>
                            <th style="width:13%;">Career Growth Potential</th>
                            <th style="width:13%;">Job Market Demand</th>
                            <th style="width:13%;">Compensation Competitiveness</th>
                            <th class="text-center" style="width:7%;">Skor Total</th>
                            <th class="text-center" style="width:9%;">Kategori</th>
                            <th style="width:14%;">Alasan</th>
                            <th class="text-center" style="width:8%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-flyingrisk">
                        @forelse($flyingRisks as $row)
                            <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name']) }}" data-dept="{{ $row['department'] }}">
                                <td class="text-center raw-col-no" style="font-weight:600; color:#64748b;">{{ $row['no'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3; font-size:12px;">{{ $row['nik'] }}</td>
                                <td>
                                    <div style="font-weight:700; color:#0f172a; font-size:13px;">{{ $row['name'] }}</div>
                                </td>
                                <td style="font-size:12px; color:#334155;">{{ $row['division'] ?? '-' }}</td>
                                <td>
                                    <div style="font-weight:600; color:#1e293b; font-size:12.5px;">{{ $row['department'] }}</div>
                                </td>
                                <td style="font-size:12px; color:#334155;">{{ $row['section'] ?? '-' }}</td>
                                <td>{{ $row['growth_label'] }}</td>
                                <td>{{ $row['market_label'] }}</td>
                                <td>{{ $row['comp_label'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3;">{{ $row['total_score'] }}</td>
                                <td class="text-center">
                                    @if($row['risk_level'] === 'High Risk')
                                        <span class="badge-red" style="font-size:11px; padding:2px 8px;">High Risk</span>
                                    @elseif($row['risk_level'] === 'Moderate Risk')
                                        <span class="badge-orange" style="font-size:11px; padding:2px 8px;">Moderate Risk</span>
                                    @else
                                        <span class="badge-green" style="font-size:11px; padding:2px 8px;">Low Risk</span>
                                    @endif
                                </td>
                                <td style="font-size:12px; color:#334155;">{{ $row['reason'] ?? '-' }}</td>
                                </td>
                                <td class="text-center">
                                    <div style="display:flex; align-items:center; justify-content:center; gap:5px;">
                                        <a href="{{ route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'talent-snapshot']) }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;" title="View Snapshot">
                                            View
                                        </a>
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button"
                                                onclick="openEditFlyingRiskModal(this)"
                                                data-rowid="{{ $row['rowid'] ?? '' }}"
                                                data-no="{{ $row['no'] ?? '' }}"
                                                data-nik="{{ $row['nik'] }}"
                                                data-growth="{{ $row['growth_label'] ?? '' }}"
                                                data-market="{{ $row['market_label'] ?? '' }}"
                                                data-comp="{{ $row['comp_label'] ?? '' }}"
                                                class="btn btn-outline" style="padding:4px 8px; font-size:11.5px;">Edit</button>
                                        @endif
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button" 
                                                class="btn btn-outline btn-delete-raw" 
                                                onclick="confirmDeleteRow('flyingrisk', '{{ $row['nik'] }}', '{{ addslashes($row['name']) }}', '{{ $row['rowid'] ?? '' }}')"
                                                style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" 
                                                data-sheet="flyingrisk"
                                                data-nik="{{ $row['nik'] }}"
                                                data-name="{{ $row['name'] }}"
                                                title="Reset Flying Risk">
                                                <svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="text-center text-muted" style="padding:36px 20px;">Belum ada data flying risk terdaftar.</td></tr>
                        @endforelse
                        <tr class="raw-empty-row" style="display:none;">
                            <td colspan="10" class="text-center text-muted" style="padding: 36px 20px;">
                                <div style="display:flex; flex-direction:column; align-items:center; gap:8px;">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                    <span style="font-weight:600; color:#475569;">No matching rows found for your search / filter criteria.</span>
                                    <button type="button" onclick="resetRawFilters()" class="btn btn-outline" style="font-size:12px; margin-top:4px;">Reset Search Filter</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>



        {{-- SHEET 5: PROYEKSI KARIR TABLE --}}
        <div id="sheet-table-proyeksikarir" class="raw-sheet-section {{ $activeSheet === 'proyeksikarir' ? 'active' : '' }}">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                <div>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;">Rencana Suksesi &amp; Arah Karir</div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table-custom" style="min-width:1280px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:4%;">NO</th>
                            <th class="text-center" style="width:7%;">NRP</th>
                            <th style="min-width:130px; white-space:nowrap;">Nama Lengkap</th>
                            <th style="width:9%;">Divisi</th>
                            <th style="width:11%;">Departemen</th>
                            <th style="width:12%;">Jabatan</th>
                            <th style="min-width:140px; white-space:nowrap;">Area yang<br>Diminati Karyawan</th>
                            <th style="min-width:155px; white-space:nowrap;">Jalur Karir yang<br>Direkomendasikan</th>
                            <th style="min-width:150px; white-space:nowrap;">Kemungkinan<br>Jabatan Berikutnya</th>
                            <th style="min-width:130px; white-space:nowrap;">Departemen<br>Berikutnya</th>
                            <th style="min-width:125px; white-space:nowrap;">Proyeksi<br>Puncak Karir</th>
                            <th style="min-width:135px; white-space:nowrap;">Catatan<br>Arah Karir</th>
                            <th class="text-center" style="width:9%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-proyeksikarir">
                        @forelse($proyeksiKarirs as $row)
                            <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name']) }}" data-dept="{{ $row['department'] }}">
                                <td class="text-center raw-col-no" style="font-weight:600; color:#64748b;">{{ $row['no'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3; font-size:12px;">{{ $row['nik'] }}</td>
                                <td>
                                    <div style="font-weight:700; color:#0f172a; font-size:13px;">{{ $row['name'] }}</div>
                                </td>
                                <td style="font-size:12px; color:#334155;">{{ $row['division'] ?? '-' }}</td>
                                <td>
                                    <div style="font-weight:600; color:#1e293b; font-size:12.5px;">{{ $row['department'] }}</div>
                                </td>
                                <td><div style="font-weight:600; color:#1e293b; font-size:12px;">{{ $row['position'] }}</div></td>
                                <td style="font-size:12px;">{{ $row['interested_area'] ?? '-' }}</td>
                                <td class="text-center">
                                    <span style="background:#eff6ff; color:#1d4ed8; padding:3px 9px; border-radius:12px; font-size:11px; font-weight:700; border:1px solid #bfdbfe; display:inline-block; white-space:nowrap;">
                                        {{ $row['recommended_career_path'] ?? '-' }}
                                    </span>
                                </td>
                                <td><span style="color:#0056b3; font-weight:700; font-size:12px;">{{ $row['next_possible_position'] ?? '-' }}</span></td>
                                <td style="font-size:12px;">{{ $row['next_possible_department'] ?? '-' }}</td>
                                <td><span style="color:#0b233e; font-weight:700; font-size:12px;">{{ $row['career_projection'] ?? '-' }}</span></td>
                                <td style="font-size:12px; color:#475569;">{{ $row['notes'] ?? '-' }}</td>
                                <td class="text-center">
                                    <div style="display:flex; align-items:center; justify-content:center; gap:5px;">
                                        <a href="{{ !empty($row['nik']) ? route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'individual-careerplan']) : '#' }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;" title="View Career Plan">
                                            View
                                        </a>
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button"
                                                onclick="openEditProyeksiKarirModal(this)"
                                                data-rowid="{{ $row['rowid'] ?? '' }}"
                                                data-no="{{ $row['no'] ?? '' }}"
                                                data-nik="{{ $row['nik'] }}"
                                                data-area="{{ $row['interested_area'] ?? '' }}"
                                                data-path="{{ $row['recommended_career_path'] ?? '' }}"
                                                data-nextpos="{{ $row['next_possible_position'] ?? '' }}"
                                                data-nextdept="{{ $row['next_possible_department'] ?? '' }}"
                                                data-peak="{{ $row['career_projection'] ?? '' }}"
                                                data-notes="{{ $row['notes'] ?? '' }}"
                                                class="btn btn-outline" style="padding:4px 8px; font-size:11.5px;">Edit</button>
                                        @endif
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button" 
                                                class="btn btn-outline btn-delete-raw" 
                                                onclick="confirmDeleteRow('proyeksikarir', '{{ $row['nik'] }}', '{{ addslashes($row['name']) }}', '{{ $row['no'] ?? '' }}')"
                                                style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" 
                                                data-sheet="proyeksikarir"
                                                data-nik="{{ $row['nik'] }}"
                                                data-name="{{ $row['name'] }}"
                                                title="Reset Proyeksi">
                                                <svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="13" class="text-center text-muted" style="padding:36px 20px;">Belum ada data proyeksi karir terdaftar.</td></tr>
                        @endforelse
                        <tr class="raw-empty-row" style="display:none;">
                            <td colspan="13" class="text-center text-muted" style="padding: 36px 20px;">
                                <div style="display:flex; flex-direction:column; align-items:center; gap:8px;">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                    <span style="font-weight:600; color:#475569;">No matching rows found for your search / filter criteria.</span>
                                    <button type="button" onclick="resetRawFilters()" class="btn btn-outline" style="font-size:12px; margin-top:4px;">Reset Search Filter</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>



        {{-- SHEET 6: RENCANA JOB CLASS & GRADE (ICP D2) TABLE --}}
        <div id="sheet-table-rencanajob" class="raw-sheet-section {{ $activeSheet === 'rencanajob' ? 'active' : '' }}">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                <div>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;">Rencana Job Class &amp; Grade</div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table-custom" style="min-width:1550px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:4%;">NO</th>
                            <th class="text-center" style="width:7%;">NRP</th>
                            <th style="min-width:130px; white-space:nowrap;">Nama Lengkap</th>
                            <th style="width:9%;">Divisi</th>
                            <th style="width:11%;">Departemen</th>
                            <th class="text-center" style="min-width:110px; white-space:nowrap;">Tahun Rencana</th>
                            <th class="text-center" style="min-width:115px; white-space:nowrap;">Usia (Proyeksi)</th>
                            <th class="text-center" style="min-width:120px; white-space:nowrap;">Job Class Rencana</th>
                            <th class="text-center" style="min-width:110px; white-space:nowrap;">Grade Rencana</th>
                            <th class="text-center" style="min-width:120px; white-space:nowrap;">Jenis Perubahan</th>
                            <th style="min-width:130px; white-space:nowrap;">Target Jabatan</th>
                            <th style="min-width:165px; white-space:nowrap;">Target Departemen / Fungsi</th>
                            <th>Keterangan</th>
                            <th class="text-center" style="width:8%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-rencanajob">
                        @forelse($rencanajobs as $row)
                            <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name']) }}" data-dept="{{ $row['department'] }}">
                                <td class="text-center raw-col-no" style="font-weight:600; color:#64748b;">{{ $row['no'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3; font-size:12px;">{{ $row['nik'] }}</td>
                                <td>
                                    <div style="font-weight:700; color:#0f172a; font-size:13px;">{{ $row['name'] }}</div>
                                </td>
                                <td style="font-size:12px; color:#334155;">{{ $row['division'] ?? '-' }}</td>
                                <td>
                                    <div style="font-weight:600; color:#1e293b; font-size:12.5px;">{{ $row['department'] }}</div>
                                </td>
                                <td class="text-center font-bold" style="color:#0b2545;">{{ $row['plan_year'] }}</td>
                                <td class="text-center">{{ $row['projected_age'] }}</td>
                                <td class="text-center font-semibold" style="color:#0056b3;">{{ $row['job_class'] }}</td>
                                <td class="text-center font-semibold">{{ $row['grade'] }}</td>
                                <td class="text-center">
                                    @if($row['change_type'] === 'Saat Ini')
                                        <span class="badge-table-green">Current</span>
                                    @elseif($row['change_type'] === 'Promosi')
                                        <span class="badge-table-blue">Promosi</span>
                                    @elseif($row['change_type'] === 'Pensiun')
                                        <span class="badge-table-gray">Pensiun</span>
                                    @else
                                        <span class="badge-table-green">Kenaikan Pangkat Reguler</span>
                                    @endif
                                </td>
                                <td style="font-weight:600;">{{ $row['target_position'] }}</td>
                                <td>{{ $row['target_department'] }}</td>
                                <td style="font-size:11.5px; color:#475569;">{{ $row['notes'] }}</td>
                                <td class="text-center">
                                    <div style="display:flex; align-items:center; justify-content:center; gap:5px;">
                                        <a href="{{ !empty($row['nik']) ? route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'individual-careerplan']) : '#' }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;" title="View Career Plan">
                                            View
                                        </a>
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button"
                                                onclick="openEditRencanaJobModal(this)"
                                                data-no="{{ $row['no'] ?? '' }}"
                                                data-nik="{{ $row['nik'] }}"
                                                data-year="{{ $row['plan_year'] ?? '' }}"
                                                data-age="{{ $row['projected_age'] ?? '' }}"
                                                data-jc="{{ $row['job_class'] ?? '' }}"
                                                data-grade="{{ $row['grade'] ?? '' }}"
                                                data-change="{{ $row['change_type'] ?? '' }}"
                                                data-targetpos="{{ $row['target_position'] ?? '' }}"
                                                data-targetdept="{{ $row['target_department'] ?? '' }}"
                                                data-notes="{{ $row['notes'] ?? '' }}"
                                                class="btn btn-outline" style="padding:4px 8px; font-size:11.5px;">Edit</button>
                                        @endif
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button" 
                                                class="btn btn-outline btn-delete-raw" 
                                                onclick="confirmDeleteRow('rencanajob', '{{ $row['nik'] }}', '{{ addslashes($row['name']) }}', '{{ $row['rowid'] ?? '' }}')"
                                                style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" 
                                                data-sheet="rencanajob"
                                                data-nik="{{ $row['nik'] }}"
                                                data-name="{{ $row['name'] }}"
                                                title="Reset Rencana Job Class">
                                                <svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="13" class="text-center text-muted" style="padding:36px 20px;">Belum ada data rencana job class terdaftar.</td></tr>
                        @endforelse
                        <tr class="raw-empty-row" style="display:none;">
                            <td colspan="13" class="text-center text-muted" style="padding: 36px 20px;">
                                <div style="display:flex; flex-direction:column; align-items:center; gap:8px;">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                    <span style="font-weight:600; color:#475569;">No matching rows found for your search / filter criteria.</span>
                                    <button type="button" onclick="resetRawFilters()" class="btn btn-outline" style="font-size:12px; margin-top:4px;">Reset Search Filter</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>



        {{-- SHEET 7: INDIVIDUAL DEVELOPMENT PLAN (IDP) TABLE --}}
        <div id="sheet-table-idp" class="raw-sheet-section {{ $activeSheet === 'idp' ? 'active' : '' }}">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                <div>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;">Individual Development Plan</div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table-custom" style="min-width:1700px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:3%;">NO</th>
                            <th class="text-center" style="width:6%;">NRP</th>
                            <th style="width:12%;">Nama Lengkap</th>
                            <th class="text-center" style="width:8%;">Tipe</th>
                            <th style="width:14%;">Kompetensi yang Dikembangkan</th>
                            <th style="width:10%;">Metode</th>
                            <th style="width:14%;">Aktivitas / Program</th>
                            <th style="width:9%;">PIC</th>
                            <th class="text-center" style="width:6%;">Mulai</th>
                            <th class="text-center" style="width:6%;">Selesai</th>
                            <th class="text-center" style="width:6%;">Progres</th>
                            <th style="width:14%;">Indikator Keberhasilan</th>
                            <th class="text-center" style="width:7%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-idp">
                        @forelse($idpPlans as $row)
                            <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name']) }}" data-dept="{{ $row['department'] }}">
                                <td class="text-center raw-col-no" style="font-weight:600; color:#64748b;">{{ $row['no'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3; font-size:12px;">{{ $row['nik'] }}</td>
                                <td>
                                    <div style="font-weight:700; color:#0f172a; font-size:13px;">{{ $row['name'] }}</div>
                                </td>
                                <td class="text-center">
                                    @if(strtolower($row['competency_type']) === 'technical')
                                        <span class="badge-table-blue">Technical</span>
                                    @else
                                        <span class="badge-table-green">Manajerial</span>
                                    @endif
                                </td>
                                <td style="font-weight:700; color:#0f172a;">{{ $row['competency'] }}</td>
                                <td>
                                    <span style="font-size:11px; font-weight:600; background:#f1f5f9; padding:2px 8px; border-radius:4px; display:inline-block;">{{ $row['development_methods'] }}</span>
                                </td>
                                <td style="font-size:11.5px; color:#1e293b; font-weight:600;">{{ $row['activity_program'] }}</td>
                                <td style="font-size:11px; color:#475569;">{{ $row['pic_supporter'] }}</td>
                                <td class="text-center font-semibold" style="font-size:11.5px;">{{ $row['start_date'] }}</td>
                                <td class="text-center font-semibold" style="font-size:11.5px;">{{ $row['end_date'] }}</td>
                                <td class="text-center font-bold" style="font-size:12px; color:{{ $row['progress_percent'] >= 100 ? '#15803d' : '#2563eb' }};">
                                    {{ $row['progress_percent'] }}%
                                </td>
                                <td style="font-size:11.5px; color:#334155;">{{ $row['success_indicator'] ?? '-' }}</td>
                                <td class="text-center">
                                    <div style="display:flex; align-items:center; justify-content:center; gap:5px;">
                                        <a href="{{ route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'individual-developmentplan']) }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;" title="View IDP">
                                            View
                                        </a>
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button"
                                                class="btn btn-outline"
                                                style="padding:4px 8px; font-size:11.5px;"
                                                onclick="openEditIdpModal(this)"
                                                data-no="{{ !empty($row['id']) ? $row['id'] : $row['no'] }}"
                                                data-nik="{{ $row['nik'] }}"
                                                data-type="{{ $row['competency_type'] }}"
                                                data-competency="{{ $row['competency'] }}"
                                                data-methods="{{ $row['development_methods'] }}"
                                                data-pic="{{ $row['pic_supporter'] }}"
                                                data-activity="{{ $row['activity_program'] }}"
                                                data-start="{{ $row['start_date'] }}"
                                                data-end="{{ $row['end_date'] }}"
                                                data-progress="{{ $row['progress_percent'] }}"
                                                data-indicator="{{ $row['success_indicator'] ?? '' }}">Edit</button>
                                        @endif
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button" 
                                                class="btn btn-outline btn-delete-raw" 
                                                onclick="confirmDeleteRow('idp', '{{ $row['nik'] }}', '{{ addslashes($row['name']) }}', '{{ $row['id'] ?? $row['no'] }}')"
                                                style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" 
                                                data-sheet="idp"
                                                data-nik="{{ $row['nik'] }}"
                                                data-name="{{ $row['name'] }}"
                                                title="Reset Data IDP">
                                                <svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="15" class="text-center text-muted" style="padding:36px 20px;">No IDP action plan data registered yet.</td></tr>
                        @endforelse
                        <tr class="raw-empty-row" style="display:none;">
                            <td colspan="15" class="text-center text-muted" style="padding: 36px 20px;">
                                <div style="display:flex; flex-direction:column; align-items:center; gap:8px;">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                    <span style="font-weight:600; color:#475569;">No matching rows found for your search / filter criteria.</span>
                                    <button type="button" onclick="resetRawFilters()" class="btn btn-outline" style="font-size:12px; margin-top:4px;">Reset Search Filter</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- SHEET 8: RIWAYAT KARIER --}}
        <div id="sheet-table-riwayatkarier" class="raw-sheet-section {{ $activeSheet === 'riwayatkarier' ? 'active' : '' }}" style="display:none;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                <div>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;">Employee Career History</div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table-custom" style="min-width:1050px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:4%;">NO</th>
                            <th class="text-center" style="width:8%;">NRP</th>
                            <th style="width:14%;">Nama Lengkap</th>
                            <th style="width:10%;">Divisi</th>
                            <th style="width:11%;">Departemen</th>
                            <th style="width:10%;">Seksi</th>
                            <th style="width:13%;">Jabatan</th>
                            <th class="text-center" style="width:7%;">Job Class</th>
                            <th class="text-center" style="width:6%;">Grade</th>
                            <th class="text-center" style="width:10%;">Tanggal Efektif</th>
                            <th class="text-center" style="width:10%;">Jenis Perubahan</th>
                            <th class="text-center" style="width:8%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-riwayatkarier">
                        @forelse($careerHistories as $row)
                            <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name']) }}" data-dept="{{ $row['department'] }}">
                                <td class="text-center raw-col-no">{{ $row['no'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3;">{{ $row['nik'] }}</td>
                                <td style="font-weight:700;">{{ $row['name'] }}</td>
                                <td style="font-size:12px; color:#334155;">{{ $row['division'] ?? '-' }}</td>
                                @php
                                    $dsParts = explode('/', (string)($row['department_section'] ?? ''), 2);
                                    $dsDept = trim($dsParts[0] ?? '') ?: ($row['department'] ?? '-');
                                    $dsSeksi = isset($dsParts[1]) && trim($dsParts[1]) !== '' ? trim($dsParts[1]) : ($row['section'] ?? '-');
                                @endphp
                                <td>{{ $dsDept }}</td>
                                <td>{{ $dsSeksi }}</td>
                                <td>{{ $row['position'] }}</td>
                                @php
                                    $jcParts = explode('/', (string)($row['job_class_grade'] ?? ''), 2);
                                    $jcVal = trim($jcParts[0] ?? '') ?: '-';
                                    $grVal = isset($jcParts[1]) && trim($jcParts[1]) !== '' ? trim($jcParts[1]) : ($row['current_grade'] ?? '-');
                                @endphp
                                <td class="text-center font-semibold">{{ $jcVal }}</td>
                                <td class="text-center font-bold" style="color:#2563eb;">{{ $grVal }}</td>
                                <td class="text-center">{{ $row['effective_date'] }}</td>
                                <td class="text-center">{{ $row['change_type'] }}</td>
                                <td class="text-center">
                                    <div style="display:flex; justify-content:center; gap:5px;">
                                        <a href="{{ route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'riwayat-karir']) }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;">View</a>
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button"
                                                onclick="openEditCareerModal(this)"
                                                data-no="{{ $row['no'] ?? ($row['order_no'] ?? '') }}"
                                                data-nik="{{ $row['nik'] }}"
                                                data-division="{{ $row['division'] ?? '' }}"
                                                data-department="{{ $row['department'] ?? '' }}"
                                                data-section="{{ $row['section'] ?? '' }}"
                                                data-position="{{ $row['position'] ?? '' }}"
                                                data-jcgrade="{{ $jcVal }} / {{ $grVal }}"
                                                data-effectivedate="{{ $row['effective_date'] ?? '' }}"
                                                data-changetype="{{ $row['change_type'] ?? 'Promosi' }}"
                                                class="btn btn-outline" style="padding:4px 8px; font-size:11.5px;">Edit</button>
                                        @endif
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button" class="btn btn-outline btn-delete-raw" onclick="confirmDeleteRow('riwayatkarier', '{{ $row['nik'] }}', '{{ addslashes($row['name']) }}', '{{ $row['no'] ?? ($row['order_no'] ?? '') }}')" style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" title="Delete"><svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="12" class="text-center text-muted" style="padding:36px 20px;">No career history data registered yet.</td></tr>
                        @endforelse
                        <tr class="raw-empty-row" style="display:none;"><td colspan="12" class="text-center text-muted" style="padding:24px;">No matching data found.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- SHEET 9: STATUS SUKSESI --}}
        <div id="sheet-table-statussuksesi" class="raw-sheet-section {{ $activeSheet === 'statussuksesi' ? 'active' : '' }}" style="display:none;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                <div>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;">Succession Status</div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table-custom" style="min-width:1050px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:4%;">NO</th>
                            <th class="text-center" style="width:6%;">NRP</th>
                            <th style="width:12%;">NAMA</th>
                            <th style="width:16%;">Jabatan yang Disiapkan untuk Suksesi</th>
                            <th style="width:8%;">Divisi</th>
                            <th style="width:10%;">Departemen</th>
                            <th style="width:8%;">Seksi</th>
                            <th class="text-center" style="width:9%;">Level Jabatan</th>
                            <th style="width:12%;">Alasan Disiapkan untuk Suksesi</th>
                            <th class="text-center" style="width:8%;">Dibutuhkan Pada</th>
                            <th class="text-center" style="width:7%;">Status Aktif</th>
                            <th class="text-center" style="width:8%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-statussuksesi">
                        @forelse($successionPositions as $row)
                            <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name']) }}" data-dept="{{ $row['department'] }}">
                                <td class="text-center raw-col-no">{{ $row['no'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3;">{{ $row['nik'] }}</td>
                                <td style="font-weight:700;">{{ $row['name'] }}</td>
                                <td style="font-weight:600;">{{ $row['target_position'] }}</td>
                                <td>{{ $row['division'] ?? '-' }}</td>
                                <td>{{ $row['target_department'] }}</td>
                                <td>{{ $row['section'] ?? '-' }}</td>
                                <td class="text-center">{{ $row['position_level'] }}</td>
                                <td style="font-size:11.5px;">{{ $row['reason'] ?? '-' }}</td>
                                <td class="text-center">{{ $row['needed_at'] }}</td>
                                <td class="text-center"><span class="badge-table-green">Aktif</span></td>
                                <td class="text-center">
                                    <div style="display:flex; justify-content:center; gap:5px;">
                                        <a href="{{ route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'status-suksesi']) }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;">View</a>
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button" class="btn btn-outline" onclick="openEditSuccessionModal({{ $row['id'] ?? 'null' }}, @js($row['nik']), @js($row['target_position']), @js($row['division'] ?? ''), @js($row['target_department']), @js($row['section'] ?? ''), @js($row['position_level']), @js($row['needed_at'] ?? ''), @js($row['readiness'] ?? '3–5 Tahun'), @js($row['is_active'] ?? true), @js($row['reason'] ?? ''))" style="padding:4px 8px; font-size:11.5px;">Edit</button>
                                        @endif
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button" class="btn btn-outline btn-delete-raw" onclick="confirmDeleteRow('statussuksesi', '{{ $row['nik'] }}', '{{ addslashes($row['name']) }}', '{{ $row['id'] ?? $row['no'] ?? '' }}')" style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" title="Delete"><svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="12" class="text-center text-muted" style="padding:36px 20px;">No succession status data registered yet.</td></tr>
                        @endforelse
                        <tr class="raw-empty-row" style="display:none;"><td colspan="12" class="text-center text-muted" style="padding:24px;">No matching data found.</td></tr>
                    </tbody>
                </table>
            </div>

            <div style="margin-top:20px; border-top:2px solid #e2e8f0; padding-top:16px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                    <div>
                        <div style="font-size:13px; font-weight:800; color:#0f172a;">Prospective Replacement</div>
                    </div>
                    @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                        <button type="button" class="btn btn-primary" onclick="openTambahModal('calonsuksesi')" style="background:#0b233e; font-size:11.5px; padding:6px 12px; font-weight:700;">+ Add Prospective Replacement</button>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table-custom" style="min-width:1750px;">
                        <thead>
                            <tr>
                                <th class="text-center" style="width:4%;">NO</th>
                                <th class="text-center" style="width:6%;">NRP</th>
                                <th style="width:12%;">Nama Kandidat</th>
                                <th style="width:8%;">Divisi</th>
                                <th style="width:10%;">Departemen</th>
                                <th style="width:8%;">Seksi</th>
                                <th style="width:12%;">Jabatan Saat Ini</th>
                                <th class="text-center" style="width:8%;">Kesiapan</th>
                                <th class="text-center" style="width:8%;">Kapan Dibutuhkan</th>
                                <th class="text-center" style="width:6%;">Peringkat Suksesor</th>
                                <th style="width:12%;">Catatan</th>
                                <th class="text-center" style="width:11%; min-width:170px; white-space:nowrap;">NRP KARYAWAN<br>YANG MAU DIGANTI</th>
                                <th style="width:12%;">NAMA</th>
                                <th class="text-center" style="width:8%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-calonsuksesi">
                            @forelse($successionCandidates as $row)
                                <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name'] . ' ' . $row['candidate_name']) }}" data-dept="{{ $row['department'] }}">
                                    <td class="text-center">{{ $row['no'] }}</td>
                                    <td class="text-center font-bold" style="color:#0056b3;">{{ $row['nrp'] ?? '-' }}</td>
                                    <td style="font-weight:700; color:#0f172a;">{{ $row['candidate_name'] }}</td>
                                    <td>{{ $row['division'] ?? '-' }}</td>
                                    <td>{{ $row['current_department'] }}</td>
                                    <td>{{ $row['section'] ?? '-' }}</td>
                                    <td>{{ $row['current_position'] }}</td>
                                    <td class="text-center">{{ $row['readiness'] }}</td>
                                    <td class="text-center">{{ $row['needed_at'] }}</td>
                                    <td class="text-center font-bold">{{ $row['ranking'] }}</td>
                                    <td style="font-size:11.5px;">{{ $row['notes'] }}</td>
                                    <td class="text-center font-bold" style="color:#0056b3;">{{ $row['nik'] }}</td>
                                    <td style="font-weight:700;">{{ $row['name'] }}</td>
                                    <td class="text-center">
                                        <div style="display:flex; justify-content:center; gap:5px;">
                                            <a href="{{ route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'status-suksesi']) }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;">View</a>
                                            @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                                <button type="button" class="btn btn-outline" onclick="openEditCandidateModal({{ $row['id'] }}, @js($row['nik']), @js($row['candidate_name']), @js($row['ranking']), @js($row['division'] ?? ''), @js($row['current_department']), @js($row['section'] ?? ''), @js($row['current_position']), @js($row['readiness'] ?? '1–2 Tahun'), @js($row['needed_at'] ?? ''), @js($row['notes'] ?? ''), @js($row['candidate_nik'] ?? $row['nrp'] ?? ''))" style="padding:4px 8px; font-size:11.5px;">Edit</button>
                                                <form method="POST" action="{{ route('impor-data-talenta.calon-suksesi.destroy', $row['id']) }}" onsubmit="return confirm('Delete this succession candidate?')" style="margin:0; display:inline-flex;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline" style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" title="Delete"><svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="11" class="text-center text-muted" style="padding:28px 20px;">No succession candidate data registered yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- SHEET 10: DEVELOPMENT GAP --}}
        <div id="sheet-table-developmentgap" class="raw-sheet-section {{ $activeSheet === 'developmentgap' ? 'active' : '' }}" style="display:none;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                <div>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;">Competency Development Gap</div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table-custom" style="min-width:1050px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:4%;">NO</th>
                            <th class="text-center" style="width:8%;">NRP</th>
                            <th style="width:15%;">Nama Lengkap</th>
                            <th class="text-center" style="width:9%;">Tipe</th>
                            <th style="width:16%;">Kompetensi</th>
                            <th class="text-center" style="width:6%;">Sebelumnya</th>
                            <th style="width:12%;">Deskripsi</th>
                            <th class="text-center" style="width:6%;">Saat Ini</th>
                            <th style="width:12%;">Deskripsi</th>
                            <th class="text-center" style="width:6%;">Target</th>
                            <th style="width:12%;">Deskripsi</th>
                            <th class="text-center" style="width:8%;">Gap</th>
                            <th class="text-center" style="width:10%;">Tingkat Gap</th>
                            <th style="width:10%;">Harapan</th>
                            <th class="text-center" style="width:8%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-developmentgap">
                        @forelse($competencyGaps as $row)
                            <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name']) }}" data-dept="{{ $row['department'] }}">
                                <td class="text-center raw-col-no">{{ $row['no'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3;">{{ $row['nik'] }}</td>
                                <td style="font-weight:700;">{{ $row['name'] }}</td>
                                <td class="text-center">
                                    @if(strtolower($row['competency_type'] ?? '') === 'technical')
                                        <span class="badge-table-blue">Technical</span>
                                    @else
                                        <span class="badge-table-green">Manajerial</span>
                                    @endif
                                </td>
                                <td style="font-weight:600;">{{ $row['competency'] }}</td>
                                <td class="text-center">{{ $row['previous_level'] ?? '-' }}</td>
                                <td style="font-size:11.5px; color:#475569;">{{ $row['previous_desc'] ?? '-' }}</td>
                                <td class="text-center">{{ $row['current_level'] }}</td>
                                <td style="font-size:11.5px; color:#475569;">{{ $row['current_desc'] ?? '-' }}</td>
                                <td class="text-center">{{ $row['standard_level'] }}</td>
                                <td style="font-size:11.5px; color:#475569;">{{ $row['standard_desc'] ?? '-' }}</td>
                                <td class="text-center font-bold">{{ $row['gap'] }}</td>
                                <td class="text-center">{{ $row['gap_severity'] }}</td>
                                <td>{{ $row['expected_improvement'] }}</td>
                                <td class="text-center">
                                    <div style="display:flex; justify-content:center; gap:5px;">
                                        <a href="{{ route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'development-gap']) }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;">View</a>
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button"
                                                class="btn btn-outline"
                                                style="padding:4px 8px; font-size:11.5px;"
                                                onclick="openEditDevgapModal(this)"
                                                data-no="{{ !empty($row['id']) ? $row['id'] : $row['no'] }}"
                                                data-nik="{{ $row['nik'] }}"
                                                data-type="{{ $row['competency_type'] ?? 'Manajerial' }}"
                                                data-competency="{{ $row['competency'] }}"
                                                data-prev="{{ $row['previous_level'] ?? 0 }}"
                                                data-prev-desc="{{ $row['previous_desc'] ?? '' }}"
                                                data-curr="{{ $row['current_level'] ?? 0 }}"
                                                data-curr-desc="{{ $row['current_desc'] ?? '' }}"
                                                data-target="{{ $row['standard_level'] ?? 0 }}"
                                                data-target-desc="{{ $row['standard_desc'] ?? '' }}"
                                                data-gap="{{ $row['gap'] ?? 0 }}"
                                                data-severity="{{ $row['gap_severity'] ?? '' }}"
                                                data-expected="{{ $row['expected_improvement'] ?? '' }}">Edit</button>
                                        @endif
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button" class="btn btn-outline btn-delete-raw" onclick="confirmDeleteRow('developmentgap', '{{ $row['nik'] }}', '{{ addslashes($row['name']) }}', '{{ $row['id'] ?? '' }}')" style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" title="Delete"><svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="12" class="text-center text-muted" style="padding:36px 20px;">No development gap data registered yet.</td></tr>
                        @endforelse
                        <tr class="raw-empty-row" style="display:none;"><td colspan="12" class="text-center text-muted" style="padding:24px;">No matching data found.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- SHEET 13: SERTIFIKASI --}}
        <div id="sheet-table-sertifikasi" class="raw-sheet-section {{ $activeSheet === 'sertifikasi' ? 'active' : '' }}" style="display:none;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                <div>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;">Employee Certifications</div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table-custom" style="min-width:900px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:4%; white-space:nowrap;">NO</th>
                            <th class="text-center" style="width:9%; white-space:nowrap;">NRP</th>
                            <th style="width:18%; white-space:nowrap;">Nama Lengkap</th>
                            <th style="width:20%; white-space:nowrap;">Nama Sertifikasi</th>
                            <th style="width:15%; white-space:nowrap;">Lembaga Penyelenggara</th>
                            <th class="text-center" style="width:11%; white-space:nowrap;">Diperoleh</th>
                            <th class="text-center" style="width:11%; white-space:nowrap;">Tanggal Berakhir</th>
                            <th class="text-center" style="width:10%; white-space:nowrap;">Bukti Sertifikat</th>
                            <th class="text-center" style="width:8%; white-space:nowrap;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-sertifikasi">
                        @forelse($certifications as $row)
                            <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name']) }}" data-dept="{{ $row['department'] }}">
                                <td class="text-center raw-col-no">{{ $row['no'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3;">{{ $row['nik'] }}</td>
                                <td style="font-weight:700;">{{ $row['name'] }}</td>
                                <td style="font-weight:600; color:#0f172a;">{{ $row['cert_name'] }}</td>
                                <td>{{ $row['issuer'] }}</td>
                                <td class="text-center">{{ $row['obtained_date'] }}</td>
                                <td class="text-center">{{ $row['valid_until'] ?? '-' }}</td>
                                <td style="font-size:11.5px;">
                                    @if(!empty($row['certificate_url']) && $row['certificate_url'] !== '-')
                                        <a href="{{ str_starts_with($row['certificate_url'], 'http') ? $row['certificate_url'] : asset($row['certificate_url']) }}" target="_blank" style="color:#0284c7; text-decoration:underline;">Lihat</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div style="display:flex; justify-content:center; gap:5px;">
                                        <a href="{{ route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'riwayat-pelatihan']) }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;">View</a>
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button" class="btn btn-outline"
                                                onclick="openEditCertModal(this)"
                                                data-rowid="{{ $row['rowid'] ?? '' }}"
                                                data-no="{{ $row['id'] ?? '' }}"
                                                data-nik="{{ $row['nik'] }}"
                                                data-cname="{{ $row['cert_name'] ?? '' }}"
                                                data-issuer="{{ ($row['issuer'] ?? '-') === '-' ? '' : $row['issuer'] }}"
                                                data-obtained="{{ (!empty($row['obtained_date']) && $row['obtained_date'] !== '-') ? (function($d){ try { return \Carbon\Carbon::parse($d)->format('Y-m-d'); } catch (\Throwable $e) { return ''; } })($row['obtained_date']) : '' }}"
                                                data-valid="{{ (!empty($row['valid_until']) && $row['valid_until'] !== '-') ? (function($d){ try { return \Carbon\Carbon::parse($d)->format('Y-m-d'); } catch (\Throwable $e) { return ''; } })($row['valid_until']) : '' }}"
                                                style="padding:4px 8px; font-size:11.5px;">Edit</button>
                                            <form method="POST" action="{{ route('impor-data-talenta.sertifikasi.destroy', $row['id']) }}" onsubmit="return confirm('Hapus sertifikasi ini?')" style="margin:0; display:inline-flex;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline" style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" title="Delete"><svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted" style="padding:36px 20px;">No certification data registered yet.</td></tr>
                        @endforelse
                        <tr class="raw-empty-row" style="display:none;"><td colspan="9" class="text-center text-muted" style="padding:24px;">No matching data found.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- SHEET 11: REVIEW PENGEMBANGAN --}}
        <div id="sheet-table-reviewpengembangan" class="raw-sheet-section {{ $activeSheet === 'reviewpengembangan' ? 'active' : '' }}" style="display:none;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                <div>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;">Development Review Results</div>
                </div>
                @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                    <button type="button" class="btn btn-primary" onclick="openTambahModal('reviewpengembangan')" style="background:#0b233e; font-size:11.5px; padding:6px 12px; font-weight:700;">+ Add Development Review</button>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table-custom" style="min-width:1100px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:4%;">NO</th>
                            <th class="text-center" style="width:8%;">NRP</th>
                            <th style="width:15%;">Nama Lengkap</th>
                            <th style="width:13%;">Periode</th>
                            <th style="width:18%;">Kompetensi</th>
                            <th class="text-center" style="width:6%;">Sebelumnya</th>
                            <th style="width:12%;">Deskripsi</th>
                            <th class="text-center" style="width:6%;">Saat Ini</th>
                            <th style="width:12%;">Deskripsi</th>
                            <th class="text-center" style="width:6%;">Target</th>
                            <th style="width:12%;">Deskripsi</th>
                            <th class="text-center" style="width:6%;">Peningkatan</th>
                            <th class="text-center" style="width:7%;">Status</th>
                            <th class="text-center" style="width:8%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-reviewpengembangan">
                        @forelse($developmentReviews as $row)
                            <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name']) }}" data-dept="{{ $row['department'] }}">
                                <td class="text-center raw-col-no">{{ $row['no'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3;">{{ $row['nik'] }}</td>
                                <td style="font-weight:700;">{{ $row['name'] }}</td>
                                <td>{{ $row['period'] }}</td>
                                <td style="font-weight:600;">{{ $row['competency'] }}</td>
                                <td class="text-center">{{ $row['previous_level'] }}</td>
                                <td class="text-center">{{ $row['current_level'] }}</td>
                                <td class="text-center">{{ $row['target_level'] }}</td>
                                <td class="text-center font-bold">{{ $row['growth'] }}</td>
                                <td class="text-center">{{ $row['status'] }}</td>
                                <td class="text-center">
                                    <div style="display:flex; justify-content:center; gap:5px;">
                                        <a href="{{ route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'review-pengembangan']) }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;">View</a>
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <a href="{{ route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'review-pengembangan']) }}" class="btn btn-outline" style="padding:4px 8px; font-size:11.5px;">Edit</a>
                                        @endif
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button" class="btn btn-outline btn-delete-raw" onclick="confirmDeleteRow('reviewpengembangan', '{{ $row['nik'] }}', '{{ addslashes($row['name']) }}')" style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" title="Delete"><svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="text-center text-muted" style="padding:36px 20px;">No development review data registered yet.</td></tr>
                        @endforelse
                        <tr class="raw-empty-row" style="display:none;"><td colspan="11" class="text-center text-muted" style="padding:24px;">No matching data found.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- SHEET 12: RIWAYAT PELATIHAN --}}
        <div id="sheet-table-riwayatpelatihan" class="raw-sheet-section {{ $activeSheet === 'riwayatpelatihan' ? 'active' : '' }}" style="display:none;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                <div>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;">Employee Training History</div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table-custom" style="min-width:1300px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:4%; white-space:nowrap;">No.</th>
                            <th class="text-center" style="width:7%; white-space:nowrap;">NRP</th>
                            <th style="width:13%; white-space:nowrap;">Nama Lengkap</th>
                            <th style="width:15%; white-space:nowrap;">Nama Pelatihan</th>
                            <th class="text-center" style="width:9%; white-space:nowrap;">Kategori</th>
                            <th class="text-center" style="width:9%; white-space:nowrap;">Jenis Pelatihan</th>
                            <th style="width:10%; white-space:nowrap;">Penyelenggara</th>
                            <th class="text-center" style="width:8%; white-space:nowrap;">Tanggal Mulai</th>
                            <th class="text-center" style="width:8%; white-space:nowrap;">Tanggal Selesai</th>
                            <th class="text-center" style="width:6%; white-space:nowrap;">Durasi( Jam)</th>
                            <th style="width:10%; white-space:nowrap;">Catatan</th>
                            <th class="text-center" style="width:9%; white-space:nowrap;">Dokumentasi</th>
                            <th class="text-center" style="width:8%; white-space:nowrap;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-riwayatpelatihan">
                        @forelse($trainingHistories as $row)
                            <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name']) }}" data-dept="{{ $row['department'] }}">
                                <td class="text-center raw-col-no">{{ $row['no'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3;">{{ $row['nik'] }}</td>
                                <td style="font-weight:700;">{{ $row['name'] }}</td>
                                <td style="font-weight:600;">{{ $row['training_name'] }}</td>
                                <td class="text-center">{{ $row['category'] }}</td>
                                <td class="text-center">{{ $row['training_type'] }}</td>
                                <td>{{ $row['organizer'] }}</td>
                                <td class="text-center">{{ $row['start_date'] ?? ($row['training_date'] ?? '-') }}</td>
                                <td class="text-center">{{ $row['end_date'] ?? '-' }}</td>
                                <td class="text-center">{{ $row['duration_hours'] }}</td>
                                <td style="font-size:11.5px; color:#475569;">{{ $row['notes'] ?? '-' }}</td>
                                <td style="font-size:11.5px;">
                                    @if(!empty($row['documentation_url']) && $row['documentation_url'] !== '-')
                                        <a href="{{ $row['documentation_url'] }}" target="_blank" style="color:#0284c7; text-decoration:underline;">Lihat</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div style="display:flex; justify-content:center; gap:5px;">
                                        <a href="{{ route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'riwayat-pelatihan']) }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;">View</a>
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button"
                                                onclick="openEditTrainingModal(this)"
                                                data-no="{{ $row['no'] ?? $row['id'] ?? '' }}"
                                                data-nik="{{ $row['nik'] }}"
                                                data-tname="{{ $row['training_name'] ?? '' }}"
                                                data-cat="{{ $row['category'] ?? '' }}"
                                                data-type="{{ $row['training_type'] ?? '' }}"
                                                data-org="{{ $row['organizer'] ?? '' }}"
                                                data-start="{{ (!empty($row['start_date']) && $row['start_date'] !== '-') ? (function($d){ try { return \Carbon\Carbon::parse($d)->format('Y-m-d'); } catch (\Throwable $e) { return ''; } })($row['start_date']) : '' }}"
                                                data-end="{{ (!empty($row['end_date']) && $row['end_date'] !== '-') ? (function($d){ try { return \Carbon\Carbon::parse($d)->format('Y-m-d'); } catch (\Throwable $e) { return ''; } })($row['end_date']) : '' }}"
                                                data-dur="{{ $row['duration_hours'] ?? '' }}"
                                                data-notes="{{ $row['notes'] ?? '' }}"
                                                class="btn btn-outline" style="padding:4px 8px; font-size:11.5px;">Edit</button>
                                        @endif
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button" class="btn btn-outline btn-delete-raw" onclick="confirmDeleteRow('riwayatpelatihan', '{{ $row['nik'] }}', '{{ addslashes($row['name']) }}', '{{ $row['no'] ?? $row['id'] ?? '' }}')" style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" title="Delete"><svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="13" class="text-center text-muted" style="padding:36px 20px;">No training history data registered yet.</td></tr>
                        @endforelse
                        <tr class="raw-empty-row" style="display:none;"><td colspan="13" class="text-center text-muted" style="padding:24px;">No matching data found.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- SHEET 13: SERTIFIKASI --}}
        <div id="sheet-table-sertifikasi" class="raw-sheet-section {{ $activeSheet === 'sertifikasi' ? 'active' : '' }}" style="display:none;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px;">
                <div>
                    <div style="font-size:13px; font-weight:800; color:#0f172a;">Employee Certifications</div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table-custom" style="min-width:900px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:4%; white-space:nowrap;">NO</th>
                            <th class="text-center" style="width:9%; white-space:nowrap;">NRP</th>
                            <th style="width:18%; white-space:nowrap;">Nama Lengkap</th>
                            <th style="width:20%; white-space:nowrap;">Nama Sertifikasi</th>
                            <th style="width:15%; white-space:nowrap;">Lembaga Penyelenggara</th>
                            <th class="text-center" style="width:11%; white-space:nowrap;">Diperoleh</th>
                            <th class="text-center" style="width:11%; white-space:nowrap;">Tanggal Berakhir</th>
                            <th class="text-center" style="width:10%; white-space:nowrap;">Bukti Sertifikat</th>
                            <th class="text-center" style="width:8%; white-space:nowrap;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-sertifikasi">
                        @forelse($certifications as $row)
                            <tr class="raw-row" data-nrp="{{ $row['nik'] }}" data-name="{{ strtolower($row['name']) }}" data-dept="{{ $row['department'] }}">
                                <td class="text-center raw-col-no">{{ $row['no'] }}</td>
                                <td class="text-center font-bold" style="color:#0056b3;">{{ $row['nik'] }}</td>
                                <td style="font-weight:700;">{{ $row['name'] }}</td>
                                <td style="font-weight:600; color:#0f172a;">{{ $row['cert_name'] }}</td>
                                <td>{{ $row['issuer'] }}</td>
                                <td class="text-center">{{ $row['obtained_date'] }}</td>
                                <td class="text-center">{{ $row['valid_until'] ?? '-' }}</td>
                                <td style="font-size:11.5px;">
                                    @if(!empty($row['certificate_url']) && $row['certificate_url'] !== '-')
                                        <a href="{{ str_starts_with($row['certificate_url'], 'http') ? $row['certificate_url'] : asset($row['certificate_url']) }}" target="_blank" style="color:#0284c7; text-decoration:underline;">Lihat</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div style="display:flex; justify-content:center; gap:5px;">
                                        <a href="{{ route('karyawan.show', ['nik' => $row['nik'], 'tab' => 'riwayat-pelatihan']) }}" class="btn btn-primary" style="padding:4px 8px; font-size:11.5px;">View</a>
                                        @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                                            <button type="button" class="btn btn-outline"
                                                onclick="openEditCertModal(this)"
                                                data-rowid="{{ $row['rowid'] ?? '' }}"
                                                data-no="{{ $row['id'] ?? '' }}"
                                                data-nik="{{ $row['nik'] }}"
                                                data-cname="{{ $row['cert_name'] ?? '' }}"
                                                data-issuer="{{ ($row['issuer'] ?? '-') === '-' ? '' : $row['issuer'] }}"
                                                data-obtained="{{ (!empty($row['obtained_date']) && $row['obtained_date'] !== '-') ? (function($d){ try { return \Carbon\Carbon::parse($d)->format('Y-m-d'); } catch (\Throwable $e) { return ''; } })($row['obtained_date']) : '' }}"
                                                data-valid="{{ (!empty($row['valid_until']) && $row['valid_until'] !== '-') ? (function($d){ try { return \Carbon\Carbon::parse($d)->format('Y-m-d'); } catch (\Throwable $e) { return ''; } })($row['valid_until']) : '' }}"
                                                style="padding:4px 8px; font-size:11.5px;">Edit</button>
                                            <form method="POST" action="{{ route('impor-data-talenta.sertifikasi.destroy', $row['id']) }}" onsubmit="return confirm('Hapus sertifikasi ini?')" style="margin:0; display:inline-flex;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline" style="padding:4px 7px; font-size:11px; color:#dc2626; border-color:#fca5a5;" title="Delete"><svg style="pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted" style="padding:36px 20px;">No certification data registered yet.</td></tr>
                        @endforelse
                        <tr class="raw-empty-row" style="display:none;"><td colspan="9" class="text-center text-muted" style="padding:24px;">No matching data found.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Custom Compact Pagination --}}
        <nav class="custom-pagination" role="navigation" aria-label="Navigasi Halaman" style="margin-top:16px; padding-top:16px; border-top:1px solid #e2e8f0;">
            <div class="pagination-info">
                Showing <span class="font-bold" id="raw-from-count">1</span> to <span class="font-bold" id="raw-to-count">10</span> of <span class="font-bold" id="raw-total-count">0</span> rows
            </div>

            <div class="pagination-buttons">
                <button type="button" class="pagination-btn disabled" onclick="goToPage(currentPage - 1)" id="btn-page-prev" title="Halaman Sebelumnya">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
                    <span>Previous</span>
                </button>
                <div class="pagination-numbers" id="raw-page-numbers-container">
                    <span class="pagination-page-item active">1</span>
                </div>
                <button type="button" class="pagination-btn" onclick="goToPage(currentPage + 1)" id="btn-page-next" title="Halaman Selanjutnya">
                    <span>Next</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
                </button>
            </div>
        </nav>

    </div>

</div>

{{-- MODAL TAMBAH DATA MENTAH --}}
@if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
<div class="modal-backdrop" id="modal-tambah-data-mentah" style="display: none;">
    <div class="modal-card" style="max-width: 650px; max-height: 90vh; overflow-y: auto;">
        <div class="modal-header">
            <h3 class="modal-title" id="modal-tambah-title">Add New Talent Data</h3>
            <button type="button" class="modal-close-btn" data-modal-close onclick="closeModal('modal-tambah-data-mentah')" style="background:transparent; border:none; font-size:22px; color:#94a3b8; cursor:pointer; line-height:1;">&times;</button>
        </div>

        <div class="modal-body" style="padding: 20px 24px;">
            <div style="margin-bottom: 18px;">
                <label class="form-label" style="font-weight:700; font-size:12px; color:#475569; margin-bottom:8px; display:block;">Select Sheet Module:</label>
                <div class="modal-sheet-tabs-pills" style="display:flex; gap:6px; flex-wrap:wrap;">
                    <button type="button" class="modal-tab-pill-btn active" id="modal-tab-pill-profile" onclick="switchTambahFormSheet('profile')">
                        1. Profile
                    </button>
                    <button type="button" class="modal-tab-pill-btn" id="modal-tab-pill-performance" onclick="switchTambahFormSheet('performance')">
                        2. Performance (C1)
                    </button>
                    <button type="button" class="modal-tab-pill-btn" id="modal-tab-pill-potass" onclick="switchTambahFormSheet('potass')">
                        3. Potass (C6)
                    </button>
                    <button type="button" class="modal-tab-pill-btn" id="modal-tab-pill-flyingrisk" onclick="switchTambahFormSheet('flyingrisk')">
                        4. Flying Risk (C5)
                    </button>
                    <button type="button" class="modal-tab-pill-btn" id="modal-tab-pill-proyeksikarir" onclick="switchTambahFormSheet('proyeksikarir')">
                        5. Proyeksi Karir
                    </button>
                    <button type="button" class="modal-tab-pill-btn" id="modal-tab-pill-rencanajob" onclick="switchTambahFormSheet('rencanajob')">
                        6. Rencana Job Class
                    </button>
                    <button type="button" class="modal-tab-pill-btn" id="modal-tab-pill-idp" onclick="switchTambahFormSheet('idp')">
                        7. IDP Plan
                    </button>
                    <button type="button" class="modal-tab-pill-btn" id="modal-tab-pill-riwayatkarier" onclick="switchTambahFormSheet('riwayatkarier')">
                        8. Riwayat Karier
                    </button>
                    <button type="button" class="modal-tab-pill-btn" id="modal-tab-pill-statussuksesi" onclick="switchTambahFormSheet('statussuksesi')">
                        9. Status Suksesi
                    </button>
                    <button type="button" class="modal-tab-pill-btn" id="modal-tab-pill-calonsuksesi" onclick="switchTambahFormSheet('calonsuksesi')">
                        9b. Succession Candidates
                    </button>
                    <button type="button" class="modal-tab-pill-btn" id="modal-tab-pill-developmentgap" onclick="switchTambahFormSheet('developmentgap')">
                        10. Development Gap
                    </button>
                    <button type="button" class="modal-tab-pill-btn" id="modal-tab-pill-reviewpengembangan" onclick="switchTambahFormSheet('reviewpengembangan')">
                        11. Review Pengembangan
                    </button>
                    <button type="button" class="modal-tab-pill-btn" id="modal-tab-pill-riwayatpelatihan" onclick="switchTambahFormSheet('riwayatpelatihan')">
                        12. Riwayat Pelatihan
                    </button>
                    <button type="button" class="modal-tab-pill-btn" id="modal-tab-pill-sertifikasi" onclick="switchTambahFormSheet('sertifikasi')">
                        13. Sertifikat
                    </button>
                </div>
            </div>

            {{-- 1. Form Tambah Profile --}}
            <form id="form-tambah-profile" class="raw-tambah-subform" action="{{ route('impor-data-talenta.profile.store') }}" method="POST">
                @csrf
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">NRP <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="nik" class="form-control" placeholder="Contoh: 96 / 012349" required maxlength="50">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: SATRIYANTO" required>
                    </div>
                </div>
                <div class="form-row" style="grid-template-columns: repeat(3, 1fr); gap:10px;">
                    <div class="form-group">
                        <label class="form-label">Divisi <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="division" id="prof-form-division" class="form-control" placeholder="Contoh: QUALITY ASSURANCE" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="department" id="prof-form-department" class="form-control" placeholder="PROD 4 / Manufacturing" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Seksi</label>
                        <input type="text" name="section" id="prof-form-section" class="form-control" placeholder="Contoh: PROD 4">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Jabatan <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="position" class="form-control" placeholder="SECTION HEAD" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pendidikan</label>
                        <input type="text" name="education" class="form-control" placeholder="Contoh: S1 / D3 TEKNIK MESIN">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Job Class <span style="color:#ef4444;">*</span></label>
                        <select name="current_job_class" id="prof-form-jobclass" class="form-control select-jobclass" required>
                            <option value="">-- Pilih Job Class --</option>
                            @foreach(\App\Services\TalentCalculatorService::getJobClassList() as $kj)
                                <option value="{{ $kj }}">{{ $kj }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Grade Saat Ini <span style="color:#ef4444;">*</span></label>
                        <select name="current_grade" id="prof-form-grade" class="form-control select-grade" required>
                            <option value="">-- Pilih Grade --</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Usia <span style="color:#ef4444;">*</span></label>
                        <input type="number" name="age" class="form-control" placeholder="49" min="18" max="100" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Masa Kerja (Tahun) <span style="color:#ef4444;">*</span></label>
                        <input type="number" name="tenure_years" class="form-control" placeholder="30" min="0" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Grade Sejak</label>
                        <input type="text" name="grade_since" id="prof-form-grade-since" class="form-control" placeholder="Contoh: 01-Juli 2023 / April 2026">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jabatan Sejak</label>
                        <input type="text" name="position_since" id="prof-form-position-since" class="form-control" placeholder="Contoh: 01-Juli 2023 / April 2023">
                    </div>
                </div>
                <div class="modal-footer" style="padding-top:14px; margin-top:16px;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah-data-mentah')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Simpan Profil Karyawan</button>
                </div>
            </form>

            {{-- 2. Form Tambah Performance --}}
            <form id="form-tambah-performance" class="raw-tambah-subform" action="{{ route('impor-data-talenta.performance.store') }}" method="POST" style="display:none;">
                @csrf
                <input type="hidden" name="edit_rowid" id="performance-form-edit-rowid" value="">
                <input type="hidden" name="edit_no" id="performance-form-edit-no" value="">
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Pilih Karyawan <span style="color:#ef4444;">*</span></label>
                    <select name="nik" class="form-control" required>
                        <option value="">-- Pilih NRP / Nama Karyawan --</option>
                        @foreach($profiles as $prof)
                            <option value="{{ $prof['nik'] }}">{{ $prof['nik'] }} - {{ $prof['name'] }} ({{ $prof['department'] ?? '-' }})</option>
                        @endforeach
                    </select>
                </div>
                @php
                    $perfCols = \Illuminate\Support\Facades\DB::select('PRAGMA table_info("Performance")');
                    $perfYearCols = collect($perfCols)
                        ->pluck('name')
                        ->filter(fn($c) => preg_match('/^\d{4}$/', (string) $c))
                        ->map(fn($c) => (int) $c)
                        ->sort()
                        ->values();
                    $latest3PerfYears = $perfYearCols->count() >= 3
                        ? $perfYearCols->slice(-3)->values()
                        : collect([2024, 2025, 2026]);
                @endphp
                <div class="form-row">
                    @foreach($latest3PerfYears as $yr)
                        <div class="form-group">
                            <label class="form-label">Tahun {{ $yr }}</label>
                            <select name="p{{ $yr }}" class="form-control">
                                <option value="">- Kosong -</option>
                                <option value="AS">AS</option>
                                <option value="S">S</option>
                                <option value="A">A</option>
                                <option value="B+">B+</option>
                                <option value="B">B</option>
                                <option value="C">C</option>
                            </select>
                        </div>
                    @endforeach
                </div>
                <div class="modal-footer" style="padding-top:14px; margin-top:16px;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah-data-mentah')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Simpan Performance</button>
                </div>
            </form>

            {{-- 3b. Form Tambah Strength --}}
            <form id="form-tambah-strength" class="raw-tambah-subform" action="{{ route('impor-data-talenta.strength.store') }}" method="POST" style="display:none;">
                @csrf
                <input type="hidden" name="orig_no" id="strength-form-orig-no" value="">
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Pilih Karyawan <span style="color:#ef4444;">*</span></label>
                    <select name="nik" id="strength-add-nik" class="form-control" required onchange="(function(sel){
                        var opt = sel.options[sel.selectedIndex];
                        document.getElementById('strength-add-divisi').value = opt ? (opt.getAttribute('data-div') || '') : '';
                        document.getElementById('strength-add-dept').value = opt ? (opt.getAttribute('data-dept') || '') : '';
                        document.getElementById('strength-add-seksi').value = opt ? (opt.getAttribute('data-sec') || '') : '';
                    })(this)">
                        <option value="">-- Pilih NRP / Nama Karyawan --</option>
                        @foreach($profiles as $prof)
                            <option value="{{ $prof['nik'] }}" data-div="{{ $prof['division'] ?? '-' }}" data-dept="{{ $prof['department'] ?? '-' }}" data-sec="{{ $prof['section'] ?? '-' }}">{{ $prof['nik'] }} - {{ $prof['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row" style="grid-template-columns: repeat(3, 1fr); gap:10px; margin-bottom:12px;">
                    <div class="form-group">
                        <label class="form-label">Divisi</label>
                        <input type="text" id="strength-add-divisi" class="form-control" readonly style="background:#f8fafc;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen</label>
                        <input type="text" id="strength-add-dept" class="form-control" readonly style="background:#f8fafc;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Seksi</label>
                        <input type="text" id="strength-add-seksi" class="form-control" readonly style="background:#f8fafc;">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Nama Kekuatan <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="strength_name" class="form-control" placeholder="Contoh: Ketelitian dan Kontrol Kualitas" required>
                </div>
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Deskripsi Singkat</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Deskripsi singkat kekuatan karyawan..."></textarea>
                </div>
                <div class="form-row" style="grid-template-columns: repeat(2, 1fr); gap:10px; margin-bottom:12px;">
                    <div class="form-group">
                        <label class="form-label">Sumber Validasi</label>
                        <input type="text" name="validation_source" class="form-control" placeholder="Contoh: Penilaian Atasan / Asesmen">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Dokumentasi URL</label>
                        <input type="text" name="doc_url" class="form-control" placeholder="https://... (opsional)">
                    </div>
                </div>
                <div class="modal-footer modal-footer-standard">
                    <button type="button" class="btn-modal-action btn-modal-cancel" data-modal-close>Batal</button>
                    <button type="submit" class="btn-modal-action btn-modal-submit">Simpan Strength</button>
                </div>
            </form>

            {{-- 3. Form Tambah Potass --}}
            <form id="form-tambah-potass" class="raw-tambah-subform" action="{{ route('impor-data-talenta.potass.store') }}" method="POST" style="display:none;">
                @csrf
                <input type="hidden" name="edit_no" id="potass-form-edit-no" value="">
                <input type="hidden" name="orig_date" id="potass-form-orig-date" value="">
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Pilih Karyawan <span style="color:#ef4444;">*</span></label>
                    <select name="nik" class="form-control" required onchange="(function(sel){
                        var opt = sel.options[sel.selectedIndex];
                        var frm = sel.closest('form');
                        if (!frm) return;
                        var d = frm.querySelector('.auto-divisi'); if (d) d.value = opt ? (opt.getAttribute('data-div') || '') : '';
                        var dp = frm.querySelector('.auto-dept'); if (dp) dp.value = opt ? (opt.getAttribute('data-dept') || '') : '';
                        var s = frm.querySelector('.auto-seksi'); if (s) s.value = opt ? (opt.getAttribute('data-sec') || '') : '';
                    })(this)">
                        <option value="">-- Pilih NRP / Nama Karyawan --</option>
                        @foreach($profiles as $prof)
                            <option value="{{ $prof['nik'] }}" data-div="{{ $prof['division'] ?? '-' }}" data-dept="{{ $prof['department'] ?? '-' }}" data-sec="{{ $prof['section'] ?? '-' }}">{{ $prof['nik'] }} - {{ $prof['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row" style="grid-template-columns: repeat(2, 1fr); gap:10px; margin-bottom:12px;">
                    <div class="form-group">
                        <label class="form-label">Divisi</label>
                        <input type="text" class="form-control auto-divisi" readonly style="background:#f8fafc;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen</label>
                        <input type="text" class="form-control auto-dept" readonly style="background:#f8fafc;">
                    </div>
                </div>
                <div class="form-row" style="grid-template-columns: repeat(3, 1fr); gap:10px; margin-bottom:12px;">
                    <div class="form-group">
                        <label class="form-label">Tanggal / Periode Asesmen</label>
                        <input type="date" name="assessment_date" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Standar Jabatan</label>
                        <input type="text" name="position_standard" class="form-control" placeholder="Contoh: Section Head">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Assessor / Penilai</label>
                        <input type="text" name="assessor" class="form-control" placeholder="Contoh: HR Development">
                    </div>
                </div>
                @php
                    $potassLabels = [
                        1 => 'Vision & Bus Sense',
                        2 => 'Cust. Focus',
                        3 => 'Interpers. Skill',
                        4 => 'Analysis & Judgment',
                        5 => 'Plan. & Drvg Act.',
                        6 => 'Leading & Motivating',
                        7 => 'Teamwork',
                        8 => 'Drive, Courg & Integrity',
                    ];
                @endphp
                <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:10px;">
                    @for($b=1; $b<=8; $b++)
                        <div class="form-group">
                            <label class="form-label" style="font-size:11px;">{{ $potassLabels[$b] }}</label>
                            <input type="number" name="b{{ $b }}" class="form-control" value="4" min="1" max="5" step="0.1" required>
                        </div>
                    @endfor
                </div>
                <div class="modal-footer" style="padding-top:14px; margin-top:16px;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah-data-mentah')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Simpan Potass</button>
                </div>
            </form>

            {{-- 4. Form Add Flying Risk --}}
            <form id="form-tambah-flyingrisk" class="raw-tambah-subform" action="{{ route('impor-data-talenta.flying-risk.store') }}" method="POST" style="display:none;">
                @csrf
                <input type="hidden" name="edit_rowid" id="flyingrisk-form-edit-rowid" value="">
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Pilih Karyawan <span style="color:#ef4444;">*</span></label>
                    <select name="nik" class="form-control" required onchange="(function(sel){
                        var opt = sel.options[sel.selectedIndex];
                        var frm = sel.closest('form');
                        if (!frm) return;
                        var d = frm.querySelector('.auto-divisi'); if (d) d.value = opt ? (opt.getAttribute('data-div') || '') : '';
                        var dp = frm.querySelector('.auto-dept'); if (dp) dp.value = opt ? (opt.getAttribute('data-dept') || '') : '';
                        var s = frm.querySelector('.auto-seksi'); if (s) s.value = opt ? (opt.getAttribute('data-sec') || '') : '';
                    })(this)">
                        <option value="">-- Pilih NRP / Nama Karyawan --</option>
                        @foreach($profiles as $prof)
                            <option value="{{ $prof['nik'] }}" data-div="{{ $prof['division'] ?? '-' }}" data-dept="{{ $prof['department'] ?? '-' }}" data-sec="{{ $prof['section'] ?? '-' }}">{{ $prof['nik'] }} - {{ $prof['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Career Growth Potential</label>
                        <select name="career_growth_pts" class="form-control" required>
                            <option value="2">No clear advancement path (2 Poin)</option>
                            <option value="1" selected>Some opportunities, but limited (1 Poin)</option>
                            <option value="0">Clear advancement opportunities (0 Poin)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Job Market Demand for Role</label>
                        <select name="job_market_pts" class="form-control" required>
                            <option value="2">High demand for similar roles in industry (2 Poin)</option>
                            <option value="1" selected>Moderate demand (1 Poin)</option>
                            <option value="0">Low demand (0 Poin)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Compensation Competitiveness</label>
                        <select name="compensation_pts" class="form-control" required>
                            <option value="2">Below industry standard (2 Poin)</option>
                            <option value="1" selected>At industry standard (1 Poin)</option>
                            <option value="0">Above industry standard (0 Poin)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer" style="padding-top:14px; margin-top:16px;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah-data-mentah')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Simpan Flying Risk</button>
                </div>
            </form>

            {{-- 5. Form Add Career Projection --}}
            <form id="form-tambah-proyeksikarir" class="raw-tambah-subform" action="{{ route('impor-data-talenta.proyeksi-karir.store') }}" method="POST" style="display:none;">
                @csrf
                <input type="hidden" name="edit_rowid" id="proyeksikarir-form-edit-rowid" value="">
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Pilih Karyawan <span style="color:#ef4444;">*</span></label>
                    <select name="nik" class="form-control" required onchange="(function(sel){
                        var opt = sel.options[sel.selectedIndex];
                        var frm = sel.closest('form');
                        if (!frm) return;
                        var d = frm.querySelector('.auto-divisi'); if (d) d.value = opt ? (opt.getAttribute('data-div') || '') : '';
                        var dp = frm.querySelector('.auto-dept'); if (dp) dp.value = opt ? (opt.getAttribute('data-dept') || '') : '';
                        var s = frm.querySelector('.auto-seksi'); if (s) s.value = opt ? (opt.getAttribute('data-sec') || '') : '';
                        var j = frm.querySelector('.auto-jabatan'); if (j) j.value = opt ? (opt.getAttribute('data-pos') || '') : '';
                    })(this)">
                        <option value="">-- Pilih NRP / Nama Karyawan --</option>
                        @foreach($profiles as $prof)
                            <option value="{{ $prof['nik'] }}" data-div="{{ $prof['division'] ?? '-' }}" data-dept="{{ $prof['department'] ?? '-' }}" data-sec="{{ $prof['section'] ?? '-' }}" data-pos="{{ $prof['position'] ?? '-' }}">{{ $prof['nik'] }} - {{ $prof['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row" style="grid-template-columns: repeat(4, 1fr); gap:10px; margin-bottom:12px;">
                    <div class="form-group">
                        <label class="form-label">Divisi</label>
                        <input type="text" class="form-control auto-divisi" readonly style="background:#f8fafc;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen</label>
                        <input type="text" class="form-control auto-dept" readonly style="background:#f8fafc;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Seksi</label>
                        <input type="text" class="form-control auto-seksi" readonly style="background:#f8fafc;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jabatan</label>
                        <input type="text" class="form-control auto-jabatan" readonly style="background:#f8fafc;">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Area yang Diminati Karyawan</label>
                    <input type="text" name="interested_area" class="form-control" placeholder="Contoh: Sistem manajemen mutu, pengendalian kualitas proses">
                </div>
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Jalur Karir yang Direkomendasikan</label>
                    <input type="text" name="recommended_career_path" class="form-control" placeholder="Contoh: Struktural: Section Head -> Dept Head QA -> Manager Quality">
                </div>
                <div class="form-row" style="grid-template-columns: repeat(2, 1fr); gap:10px; margin-bottom:12px;">
                    <div class="form-group">
                        <label class="form-label">Kemungkinan Jabatan Berikutnya</label>
                        <input type="text" name="next_possible_position" class="form-control" placeholder="Contoh: Dept Head Quality Assurance">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen Berikutnya</label>
                        <input type="text" name="next_possible_department" class="form-control" placeholder="Contoh: Quality Control / Quality System">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Proyeksi Puncak Karir</label>
                    <input type="text" name="career_projection" class="form-control" placeholder="Contoh: Manager Quality">
                </div>
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Catatan Arah Karir</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Catatan arah karir karyawan..."></textarea>
                </div>
                <div class="modal-footer" style="padding-top:14px; margin-top:16px;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah-data-mentah')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Simpan Proyeksi Karir</button>
                </div>
            </form>

            {{-- 6. Form Add Job Class Plan --}}
            <form id="form-tambah-rencanajob" class="raw-tambah-subform" action="{{ route('impor-data-talenta.rencana-job.store') }}" method="POST" style="display:none;">
                @csrf
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Pilih Karyawan <span style="color:#ef4444;">*</span></label>
                    <select name="nik" class="form-control" required onchange="(function(sel){
                        var opt = sel.options[sel.selectedIndex];
                        var frm = sel.closest('form');
                        if (!frm) return;
                        var d = frm.querySelector('.auto-divisi'); if (d) d.value = opt ? (opt.getAttribute('data-div') || '') : '';
                        var dp = frm.querySelector('.auto-dept'); if (dp) dp.value = opt ? (opt.getAttribute('data-dept') || '') : '';
                        var s = frm.querySelector('.auto-seksi'); if (s) s.value = opt ? (opt.getAttribute('data-sec') || '') : '';
                    })(this)">
                        <option value="">-- Pilih NRP / Nama Karyawan --</option>
                        @foreach($profiles as $prof)
                            <option value="{{ $prof['nik'] }}" data-div="{{ $prof['division'] ?? '-' }}" data-dept="{{ $prof['department'] ?? '-' }}" data-sec="{{ $prof['section'] ?? '-' }}">{{ $prof['nik'] }} - {{ $prof['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tahun Rencana <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="plan_year" class="form-control" placeholder="2027" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Usia Proyeksi</label>
                        <input type="number" name="projected_age" class="form-control" placeholder="38" min="18" max="65">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Job Class <span style="color:#ef4444;">*</span></label>
                        <input type="hidden" name="edit_no" value="">
                        <select name="job_class" class="form-control" required onchange="updateRencanaJobGrades(this.value)">
                            <option value="">-- Pilih Job Class --</option>
                            @foreach(\App\Services\TalentCalculatorService::getJobClassMap() as $jcKey => $jcInfo)
                                <option value="{{ $jcKey }}">{{ $jcKey }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Grade Rencana <span style="color:#ef4444;">*</span></label>
                        <select name="grade" class="form-control" required>
                            <option value="">-- Pilih Grade Rencana --</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Jenis Perubahan <span style="color:#ef4444;">*</span></label>
                        <select name="change_type" class="form-control" required>
                            <option value="Kenaikan Pangkat Reguler">Kenaikan Pangkat Reguler</option>
                            <option value="Promosi">Promosi</option>
                            <option value="Saat Ini">Current</option>
                            <option value="Pensiun">Pensiun</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Target Position</label>
                        <input type="text" name="target_position" class="form-control" placeholder="Engineering Manager">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Target Departemen</label>
                    <input type="text" name="target_department" class="form-control" placeholder="Manufacturing Engineering">
                </div>
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Keterangan</label>
                    <input type="text" name="notes" class="form-control" placeholder="Promosi ke posisi Managerial">
                </div>
                <div class="modal-footer" style="padding-top:14px; margin-top:16px;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah-data-mentah')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Simpan Rencana Job</button>
                </div>
            </form>

            {{-- 7. Form Tambah IDP Action Plan --}}
            <form id="form-tambah-idp" class="raw-tambah-subform" action="{{ route('impor-data-talenta.idp.store') }}" method="POST" style="display:none;">
                @csrf
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Pilih Karyawan <span style="color:#ef4444;">*</span></label>
                    <select name="nik" class="form-control" required onchange="(function(sel){
                        var opt = sel.options[sel.selectedIndex];
                        var frm = sel.closest('form');
                        if (!frm) return;
                        var d = frm.querySelector('.auto-divisi'); if (d) d.value = opt ? (opt.getAttribute('data-div') || '') : '';
                        var dp = frm.querySelector('.auto-dept'); if (dp) dp.value = opt ? (opt.getAttribute('data-dept') || '') : '';
                        var s = frm.querySelector('.auto-seksi'); if (s) s.value = opt ? (opt.getAttribute('data-sec') || '') : '';
                    })(this)">
                        <option value="">-- Pilih NRP / Nama Karyawan --</option>
                        @foreach($profiles as $prof)
                            <option value="{{ $prof['nik'] }}" data-div="{{ $prof['division'] ?? '-' }}" data-dept="{{ $prof['department'] ?? '-' }}" data-sec="{{ $prof['section'] ?? '-' }}">{{ $prof['nik'] }} - {{ $prof['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tipe Kompetensi <span style="color:#ef4444;">*</span></label>
                        <select name="competency_type" class="form-control" required>
                            <option value="Manajerial">Manajerial</option>
                            <option value="Technical">Technical</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kompetensi yang Dikembangkan <span style="color:#ef4444;">*</span></label>
                        <select id="idp-competency-select" class="form-control" required onchange="toggleIdpCompetencyOther(this)">
                            <option value="">-- Pilih Kompetensi --</option>
                            <option value="Vision & Bus Sense">Vision & Bus Sense</option>
                            <option value="Cust. Focus">Cust. Focus</option>
                            <option value="Interpers. Skill">Interpers. Skill</option>
                            <option value="Analysis & Judgment">Analysis & Judgment</option>
                            <option value="Plan. & Drvg Act.">Plan. & Drvg Act.</option>
                            <option value="Leading & Motivating">Leading & Motivating</option>
                            <option value="Teamwork">Teamwork</option>
                            <option value="Drive, Courg & Integrity">Drive, Courg & Integrity</option>
                            <option value="__other__">Lainnya (Ketik Manual)</option>
                        </select>
                        <input type="text" id="idp-competency-other" class="form-control" placeholder="Ketik nama kompetensi..." style="display:none; margin-top:6px;" oninput="document.getElementById('idp-competency-value').value = this.value">
                    <input type="hidden" name="edit_no" value="">
                    <input type="hidden" name="competency" id="idp-competency-value" value="">
                    </div>
                    <script>
                    function toggleIdpCompetencyOther(sel) {
                        var other = document.getElementById('idp-competency-other');
                        var hidden = document.getElementById('idp-competency-value');
                        if (sel.value === '__other__') {
                            other.style.display = 'block';
                            other.required = true;
                            hidden.value = other.value;
                            other.focus();
                        } else {
                            other.style.display = 'none';
                            other.required = false;
                            other.value = '';
                            hidden.value = sel.value;
                        }
                    }

                    function toIsoDateIdp(str) {
                        if (!str || str === '-') return '';
                        if (/^\d{4}-\d{2}-\d{2}$/.test(str.trim())) return str.trim();
                        var months = {january:'01',february:'02',march:'03',april:'04',may:'05',june:'06',july:'07',august:'08',september:'09',october:'10',november:'11',december:'12',jan:'01',feb:'02',mar:'03',apr:'04',jun:'06',jul:'07',aug:'08',sep:'09',oct:'10',nov:'11',dec:'12',des:'12',agu:'08',okt:'10',mei:'05'};
                        var m = str.trim().match(/^(\d{1,2})[-\s]([a-zA-Z]+)[-\s](\d{4})$/);
                        if (m) {
                            var mm = months[m[2].toLowerCase()] || '01';
                            return m[3] + '-' + mm + '-' + m[1].padStart(2, '0');
                        }
                        return '';
                    }

                    function openEditIdpModal(btn) {
                        openModal('modal-tambah-data-mentah');
                        switchTambahFormSheet('idp');

                        var modal = document.getElementById('modal-tambah-data-mentah');
                        var title = modal ? modal.querySelector('.modal-title') : null;
                        if (title) title.textContent = 'Edit Talent Data: Sheet Individual Development';

                        var form = document.getElementById('form-tambah-idp');
                        if (!form) return;

                        form.querySelector('[name="edit_no"]').value = btn.getAttribute('data-no') || '';
                        form.querySelector('[name="nik"]').value = (btn.getAttribute('data-nik') || '').trim();
                        form.querySelector('[name="competency_type"]').value = (btn.getAttribute('data-type') || 'Manajerial').trim();
                        form.querySelector('[name="development_methods"]').value = (btn.getAttribute('data-methods') || '').replace(/^-$/, '');
                        form.querySelector('[name="pic_supporter"]').value = (btn.getAttribute('data-pic') || '').replace(/^-$/, '');
                        form.querySelector('[name="activity_program"]').value = (btn.getAttribute('data-activity') || '').replace(/^-$/, '');
                        form.querySelector('[name="start_date"]').value = toIsoDateIdp(btn.getAttribute('data-start'));
                        form.querySelector('[name="end_date"]').value = toIsoDateIdp(btn.getAttribute('data-end'));
                        form.querySelector('[name="progress_percent"]').value = btn.getAttribute('data-progress') || '0';
                        form.querySelector('[name="success_indicator"]').value = (btn.getAttribute('data-indicator') || '').replace(/^-$/, '');

                        var compVal = (btn.getAttribute('data-competency') || '').trim();
                        var sel = document.getElementById('idp-competency-select');
                        var other = document.getElementById('idp-competency-other');
                        var hidden = document.getElementById('idp-competency-value');
                        var matched = false;
                        for (var i = 0; i < sel.options.length; i++) {
                            if (sel.options[i].value === compVal) {
                                sel.value = compVal;
                                matched = true;
                                break;
                            }
                        }
                        if (matched) {
                            other.style.display = 'none';
                            other.required = false;
                            other.value = '';
                            hidden.value = compVal;
                        } else {
                            sel.value = '__other__';
                            other.style.display = 'block';
                            other.required = true;
                            other.value = compVal;
                            hidden.value = compVal;
                        }

                        var submitBtn = form.querySelector('button[type="submit"]');
                        if (submitBtn) submitBtn.textContent = 'Perbarui Rencana IDP';
                    }
                    </script>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Metode Pengembangan</label>
                        <input type="text" name="development_methods" class="form-control" placeholder="Training & Project Assignment">
                    </div>
                    <div class="form-group">
                        <label class="form-label">PIC / Pendukung</label>
                        <input type="text" name="pic_supporter" class="form-control" placeholder="Division Head / HRD">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Aktivitas / Program</label>
                    <input type="text" name="activity_program" class="form-control" placeholder="Strategic Management Masterclass">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Mulai</label>
                        <input type="date" name="start_date" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Selesai</label>
                        <input type="date" name="end_date" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Progres (%)</label>
                        <input type="number" name="progress_percent" class="form-control" value="0" min="0" max="100">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Indikator Keberhasilan</label>
                    <textarea name="success_indicator" class="form-control" rows="2" placeholder="Contoh: Mampu memimpin tim lintas fungsi dan mencapai target..."></textarea>
                </div>
                <div class="modal-footer" style="padding-top:14px; margin-top:16px;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah-data-mentah')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Simpan Rencana IDP</button>
                </div>
            </form>

            {{-- 8. Form Tambah Riwayat Karier --}}
            <form id="form-tambah-riwayatkarier" class="raw-tambah-subform" action="{{ route('impor-data-talenta.riwayat-karier.store') }}" method="POST" style="display:none;">
                @csrf
                <input type="hidden" name="record_no" id="karir-form-record-no" value="">
                <div class="form-row">
                    <div class="form-group" style="flex:1.5;">
                        <label class="form-label">Employee (Profile Required) <span style="color:#ef4444;">*</span></label>
                        <select name="nik" id="karir-form-nik" class="form-control" required>
                            <option value="">-- Select Employee --</option>
                            @foreach($profiles as $prof)
                                <option value="{{ $prof['nik'] }}">{{ $prof['nik'] }} - {{ $prof['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal Efektif <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="effective_date" class="form-control" placeholder="Apr 2026" required>
                    </div>
                </div>
                <div class="form-row" style="grid-template-columns: repeat(3, 1fr); gap:10px;">
                    <div class="form-group">
                        <label class="form-label">Divisi <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="division" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="department" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Seksi <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="section" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Jabatan <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="position" class="form-control" required>
                    </div>
                </div>
                <div class="form-row" style="grid-template-columns: repeat(3, 1fr); gap:10px;">
                    <div class="form-group">
                        <label class="form-label">Job Class <span style="color:#ef4444;">*</span></label>
                        <select name="job_class" id="raw-karir-jobclass" class="form-control select-jobclass" required>
                            <option value="">-- Pilih Job Class --</option>
                            @foreach(\App\Services\TalentCalculatorService::getJobClassList() as $kj)
                                <option value="{{ $kj }}">{{ $kj }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Grade <span style="color:#ef4444;">*</span></label>
                        <select name="grade" id="raw-karir-grade" class="form-control select-grade" required>
                            <option value="">-- Pilih Grade --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jenis Perubahan <span style="color:#ef4444;">*</span></label>
                        <select name="change_type" class="form-control" required>
                            <option value="Promosi">Promosi</option>
                            <option value="Kenaikan Pangkat Reguler">Kenaikan Pangkat Reguler</option>
                            <option value="Rotasi">Rotasi</option>
                            <option value="Mutasi">Mutasi</option>
                            <option value="Penempatan Awal">Penempatan Awal</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer" style="padding-top:14px; margin-top:16px;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah-data-mentah')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Simpan Riwayat Karier</button>
                </div>
            </form>

            {{-- 9. Form Tambah Status Suksesi --}}
            <form id="form-tambah-statussuksesi" class="raw-tambah-subform" action="{{ route('impor-data-talenta.status-suksesi.store') }}" method="POST" style="display:none;">
                @csrf
                <input type="hidden" name="id" value="">
                <div class="form-group">
                    <label class="form-label">Karyawan (Profile Wajib) <span style="color:#ef4444;">*</span></label>
                    <select name="nik" class="form-control" required onchange="(function(sel){
                        var opt = sel.options[sel.selectedIndex];
                        var frm = sel.closest('form');
                        if (!frm) return;
                        var d = frm.querySelector('[name=division]'); if (d) d.value = opt ? (opt.getAttribute('data-div') || '') : '';
                        var dp = frm.querySelector('[name=department]'); if (dp) dp.value = opt ? (opt.getAttribute('data-dept') || '') : '';
                        var s = frm.querySelector('[name=section]'); if (s) s.value = opt ? (opt.getAttribute('data-sec') || '') : '';
                    })(this)">
                        <option value="">-- Pilih Karyawan --</option>
                        @foreach($profiles as $prof)
                            <option value="{{ $prof['nik'] }}" data-div="{{ $prof['division'] ?? '-' }}" data-dept="{{ $prof['department'] ?? '-' }}" data-sec="{{ $prof['section'] ?? '-' }}">{{ $prof['nik'] }} - {{ $prof['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Jabatan yang Disiapkan <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="target_position" class="form-control" placeholder="Contoh: Plant Manager" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Divisi</label>
                        <input type="text" name="division" class="form-control" placeholder="Contoh: Manufacturing" readonly style="background:#f8fafc;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="department" class="form-control" placeholder="Contoh: Operations" readonly style="background:#f8fafc;" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Seksi</label>
                        <input type="text" name="section" class="form-control" placeholder="Contoh: Production Planning" readonly style="background:#f8fafc;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Level Jabatan <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="position_level" class="form-control" placeholder="Contoh: Manager" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Dibutuhkan Pada <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="needed_at" class="form-control" placeholder="Contoh: Jul 2028" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status Aktif</label>
                        <select name="is_active" class="form-control">
                            <option value="1" selected>Aktif</option>
                            <option value="0">Tidak Aktif</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Alasan Disiapkan untuk Suksesi</label>
                    <textarea name="reason" class="form-control" rows="2" placeholder="Jelaskan alasan strategis penyiapan posisi ini"></textarea>
                </div>
                <div class="modal-footer" style="padding-top:14px; margin-top:16px;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah-data-mentah')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Posisi Suksesi (E1)</button>
                </div>
            </form>

            {{-- 9b. Form Tambah Succession Candidate --}}
            <form id="form-tambah-calonsuksesi" class="modal-sheet-subform" action="{{ route('impor-data-talenta.calon-suksesi.store') }}" method="POST" style="display:none;">
                @csrf
                <input type="hidden" name="id" value="">
                <div class="form-group">
                    <label class="form-label">Karyawan (Profile Wajib) <span style="color:#dc2626;">*</span></label>
                    <select name="nik" class="form-control" required>
                        <option value="">-- Pilih Karyawan --</option>
                        @foreach($profiles as $p)
                            <option value="{{ $p['nik'] }}">{{ $p['nik'] }} - {{ $p['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">NRP Kandidat</label>
                        <input type="text" name="candidate_nrp" class="form-control" placeholder="Contoh: 123 (opsional)">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Kandidat <span style="color:#dc2626;">*</span></label>
                        <input type="text" name="candidate_name" class="form-control" required placeholder="Contoh: Andi Pratama">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Divisi</label>
                        <input type="text" name="division" class="form-control" placeholder="Contoh: Manufacturing">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen <span style="color:#dc2626;">*</span></label>
                        <input type="text" name="current_department" class="form-control" required placeholder="Contoh: CAPACITY & PROD PLAN CONTROL">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Seksi</label>
                        <input type="text" name="section" class="form-control" placeholder="Contoh: Production Planning">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jabatan Saat Ini <span style="color:#dc2626;">*</span></label>
                        <input type="text" name="current_position" class="form-control" required placeholder="Contoh: Supervisor Production Planning">
                    </div>
                </div>
                <div class="form-row" style="grid-template-columns: repeat(3, 1fr); gap:10px;">
                    <div class="form-group">
                        <label class="form-label">Kesiapan <span style="color:#dc2626;">*</span></label>
                        <select name="readiness" class="form-control" required>
                            <option value="Siap Sekarang">Siap Sekarang</option>
                            <option value="Siap 1-2 Tahun" selected>Siap 1-2 Tahun</option>
                            <option value="Siap 3-5 Tahun">Siap 3-5 Tahun</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kapan Dibutuhkan <span style="color:#dc2626;">*</span></label>
                        <input type="text" name="needed_at" class="form-control" required placeholder="Contoh: Jul 2030">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Peringkat Suksesor <span style="color:#dc2626;">*</span></label>
                        <input type="number" name="ranking" class="form-control" value="1" min="1" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea>
                </div>
                <div class="modal-footer" style="padding:14px 0 0; margin-top:16px; border-top:1px solid #e2e8f0;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah-data-mentah')">Batal</button>
                    <button type="submit" class="btn btn-primary" style="background:#0b233e;">Simpan Calon Pengganti (E2)</button>
                </div>
            </form>

            {{-- 10. Form Tambah Development Gap --}}
            <form id="form-tambah-developmentgap" class="raw-tambah-subform" action="{{ route('impor-data-talenta.development-gap.store') }}" method="POST" style="display:none;">
                @csrf
                <input type="hidden" name="edit_no" value="">
                <div class="form-group">
                    <label class="form-label">Karyawan (Profile Wajib) <span style="color:#ef4444;">*</span></label>
                    <select name="nik" class="form-control" required>
                        <option value="">-- Pilih Karyawan --</option>
                        @foreach($profiles as $prof)
                            <option value="{{ $prof['nik'] }}">{{ $prof['nik'] }} - {{ $prof['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tipe <span style="color:#ef4444;">*</span></label>
                        <select name="competency_type" class="form-control" required>
                            <option value="Manajerial">Manajerial</option>
                            <option value="Technical">Technical</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kompetensi <span style="color:#ef4444;">*</span></label>
                        <select id="devgap-competency-select" class="form-control" required onchange="toggleDevgapCompOther(this)">
                            <option value="">-- Pilih Kompetensi --</option>
                            <option value="Vision & Bus Sense">Vision &amp; Bus Sense</option>
                            <option value="Cust. Focus">Cust. Focus</option>
                            <option value="Interpers. Skill">Interpers. Skill</option>
                            <option value="Analysis & Judgment">Analysis &amp; Judgment</option>
                            <option value="Plan. & Drvg Act.">Plan. &amp; Drvg Act.</option>
                            <option value="Leading & Motivating">Leading &amp; Motivating</option>
                            <option value="Teamwork">Teamwork</option>
                            <option value="Drive, Courg & Integrity">Drive, Courg &amp; Integrity</option>
                            <option value="__other__">Lainnya (Ketik Manual)</option>
                        </select>
                        <input type="text" id="devgap-competency-other" class="form-control" placeholder="Ketik nama kompetensi..." style="display:none; margin-top:6px;" oninput="document.getElementById('devgap-competency-value').value = this.value">
                        <input type="hidden" name="competency" id="devgap-competency-value" value="">
                    </div>
                    <script>
                    function toggleDevgapCompOther(sel) {
                        var other = document.getElementById('devgap-competency-other');
                        var hidden = document.getElementById('devgap-competency-value');
                        if (sel.value === '__other__') {
                            other.style.display = 'block';
                            other.required = true;
                            hidden.value = other.value;
                            other.focus();
                        } else {
                            other.style.display = 'none';
                            other.required = false;
                            other.value = '';
                            hidden.value = sel.value;
                        }
                    }

                    function openEditDevgapModal(btn) {
                        openModal('modal-tambah-data-mentah');
                        switchTambahFormSheet('developmentgap');

                        var modal = document.getElementById('modal-tambah-data-mentah');
                        var title = modal ? modal.querySelector('.modal-title') : null;
                        if (title) title.textContent = 'Edit Talent Data: Sheet Development Gap';

                        var form = document.getElementById('form-tambah-developmentgap');
                        if (!form) return;

                        form.querySelector('[name="edit_no"]').value = btn.getAttribute('data-no') || '';
                        form.querySelector('[name="nik"]').value = (btn.getAttribute('data-nik') || '').trim();
                        form.querySelector('[name="competency_type"]').value = (btn.getAttribute('data-type') || 'Manajerial').trim();
                        if (form.querySelector('[name="previous_level"]')) form.querySelector('[name="previous_level"]').value = btn.getAttribute('data-prev') || '0';
                        if (form.querySelector('[name="previous_desc"]')) form.querySelector('[name="previous_desc"]').value = (btn.getAttribute('data-prev-desc') || '').replace(/^-$/, '');
                        if (form.querySelector('[name="current_level"]')) form.querySelector('[name="current_level"]').value = btn.getAttribute('data-curr') || '0';
                        if (form.querySelector('[name="current_desc"]')) form.querySelector('[name="current_desc"]').value = (btn.getAttribute('data-curr-desc') || '').replace(/^-$/, '');
                        if (form.querySelector('[name="standard_level"]')) form.querySelector('[name="standard_level"]').value = btn.getAttribute('data-target') || '0';
                        if (form.querySelector('[name="standard_desc"]')) form.querySelector('[name="standard_desc"]').value = (btn.getAttribute('data-target-desc') || '').replace(/^-$/, '');
                        if (form.querySelector('[name="gap"]')) form.querySelector('[name="gap"]').value = btn.getAttribute('data-gap') || '';
                        if (form.querySelector('[name="gap_severity"]')) form.querySelector('[name="gap_severity"]').value = btn.getAttribute('data-severity') || 'Sedang';
                        if (form.querySelector('[name="expected_improvement"]')) form.querySelector('[name="expected_improvement"]').value = (btn.getAttribute('data-expected') || '').replace(/^-$/, '');

                        var compVal = (btn.getAttribute('data-competency') || '').trim();
                        var sel = document.getElementById('devgap-competency-select');
                        var other = document.getElementById('devgap-competency-other');
                        var hidden = document.getElementById('devgap-competency-value');
                        var matched = false;
                        for (var i = 0; i < sel.options.length; i++) {
                            if (sel.options[i].value === compVal) {
                                sel.value = compVal;
                                matched = true;
                                break;
                            }
                        }
                        if (matched) {
                            other.style.display = 'none';
                            other.required = false;
                            other.value = '';
                            hidden.value = compVal;
                        } else {
                            sel.value = '__other__';
                            other.style.display = 'block';
                            other.required = true;
                            other.value = compVal;
                            hidden.value = compVal;
                        }

                        var submitBtn = form.querySelector('button[type="submit"]');
                        if (submitBtn) submitBtn.textContent = 'Perbarui Development Gap';
                    }
                    </script>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Sebelumnya (0-5)</label>
                        <input type="number" name="previous_level" class="form-control" min="0" max="5" value="0">
                    </div>
                    <div class="form-group" style="flex:2;">
                        <label class="form-label">Deskripsi Sebelumnya</label>
                        <input type="text" name="previous_desc" class="form-control" placeholder="Deskripsi singkat level sebelumnya">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Saat Ini (0-5) <span style="color:#ef4444;">*</span></label>
                        <input type="number" name="current_level" class="form-control" min="0" max="5" value="3" required oninput="calcDevGapForm(this.closest('form'))">
                    </div>
                    <div class="form-group" style="flex:2;">
                        <label class="form-label">Deskripsi Saat Ini</label>
                        <input type="text" name="current_desc" class="form-control" placeholder="Deskripsi singkat level saat ini">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Target (0-5) <span style="color:#ef4444;">*</span></label>
                        <input type="number" name="standard_level" class="form-control" min="0" max="5" value="4" required oninput="calcDevGapForm(this.closest('form'))">
                    </div>
                    <div class="form-group" style="flex:2;">
                        <label class="form-label">Deskripsi Target</label>
                        <input type="text" name="standard_desc" class="form-control" placeholder="Deskripsi singkat level target">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Gap (Target - Saat Ini)</label>
                        <input type="number" name="gap" class="form-control" value="1" readonly style="background:#f8fafc;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tingkat Gap</label>
                        <input type="text" name="gap_severity" class="form-control" value="Sedang" readonly style="background:#f8fafc;">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Harapan (Peningkatan yang Diharapkan)</label>
                    <textarea name="expected_improvement" class="form-control" rows="2" placeholder="Jelaskan peningkatan yang diharapkan"></textarea>
                </div>
                <div class="modal-footer" style="padding-top:14px; margin-top:16px;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah-data-mentah')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Development Gap</button>
                </div>
            </form>

            {{-- 11. Form Tambah Review Pengembangan --}}
            <form id="form-tambah-reviewpengembangan" class="raw-tambah-subform" action="{{ route('impor-data-talenta.review-pengembangan.store') }}" method="POST" style="display:none;">
                @csrf
                <div class="form-row">
                    <div class="form-group" style="flex:1.5;">
                        <label class="form-label">Employee (Profile Required) <span style="color:#ef4444;">*</span></label>
                        <select name="nik" id="karir-form-nik" class="form-control" required>
                            <option value="">-- Select Employee --</option>
                            @foreach($profiles as $prof)
                                <option value="{{ $prof['nik'] }}">{{ $prof['nik'] }} - {{ $prof['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Periode <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="period" class="form-control" value="Juni 2026 – Mei 2027" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kompetensi <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="competency" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Level Sebelumnya</label>
                        <input type="number" name="previous_level" class="form-control" min="0" max="5" value="2" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Level Saat Ini</label>
                        <input type="number" name="current_level" class="form-control" min="0" max="5" value="3" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Target Level</label>
                        <input type="number" name="target_level" class="form-control" min="0" max="5" value="4" required>
                    </div>
                </div>
                <div class="modal-footer" style="padding-top:14px; margin-top:16px;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah-data-mentah')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Simpan Review Pengembangan</button>
                </div>
            </form>

            {{-- 12. Form Tambah Riwayat Pelatihan --}}
            <form id="form-tambah-riwayatpelatihan" class="raw-tambah-subform" action="{{ route('impor-data-talenta.riwayat-pelatihan.store') }}" method="POST" enctype="multipart/form-data" style="display:none;">
                @csrf
                <input type="hidden" name="edit_no" value="">
                <div class="form-group">
                    <label class="form-label">Karyawan (Profile Wajib) <span style="color:#ef4444;">*</span></label>
                    <select name="nik" class="form-control" required>
                        <option value="">-- Pilih Karyawan --</option>
                        @foreach($profiles as $prof)
                            <option value="{{ $prof['nik'] }}">{{ $prof['nik'] }} - {{ $prof['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Pelatihan <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="training_name" class="form-control" placeholder="Contoh: Leadership Development Program" required>
                </div>
                <div class="form-row" style="grid-template-columns: repeat(3, 1fr); gap:10px;">
                    <div class="form-group">
                        <label class="form-label">Kategori</label>
                        <select name="category" class="form-control">
                            <option value="Manajerial">Manajerial</option>
                            <option value="Technical">Technical</option>
                            <option value="Functional">Functional</option>
                            <option value="Mandatory">Mandatory</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jenis Pelatihan</label>
                        <select name="training_type" class="form-control">
                            <option value="Offline">Offline</option>
                            <option value="Online">Online</option>
                            <option value="Seminar">Seminar</option>
                            <option value="Workshop">Workshop</option>
                            <option value="Classroom">Classroom</option>
                            <option value="On the Job">On the Job</option>
                            <option value="E-Learning">E-Learning</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Penyelenggara</label>
                        <input type="text" name="organizer" class="form-control" placeholder="Contoh: HR Learning & Dev">
                    </div>
                </div>
                <div class="form-row" style="grid-template-columns: repeat(3, 1fr); gap:10px;">
                    <div class="form-group">
                        <label class="form-label">Tanggal Mulai <span style="color:#ef4444;">*</span></label>
                        <input type="date" name="start_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal Selesai</label>
                        <input type="date" name="end_date" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Durasi( Jam)</label>
                        <input type="number" name="duration_hours" class="form-control" min="0" step="0.5" placeholder="Contoh: 16">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Catatan tambahan (opsional)"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Bukti Dokumentasi URL <span style="color:#64748b; font-weight:400;">(Opsional)</span></label>
                    <input type="file" name="documentation_file" class="form-control" accept="image/*,.pdf">
                </div>
                <div class="modal-footer" style="padding-top:14px; margin-top:16px;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah-data-mentah')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Riwayat Pelatihan</button>
                </div>
            </form>

            {{-- 13. Form Add Certification --}}
            <form id="form-tambah-sertifikasi" class="tambah-sheet-form" action="{{ route('impor-data-talenta.sertifikasi.store') }}" method="POST" enctype="multipart/form-data" style="display:none;">
                @csrf
                <input type="hidden" name="edit_rowid" id="sertifikasi-form-edit-rowid" value="">
                <input type="hidden" name="edit_no" value="">
                <div class="form-group">
                    <label class="form-label">Karyawan (Profile Wajib) <span style="color:#ef4444;">*</span></label>
                    <select name="nik" class="form-control" required>
                        <option value="">-- Pilih Karyawan --</option>
                        @foreach($profiles as $prof)
                            <option value="{{ $prof['nik'] }}">{{ $prof['nik'] }} - {{ $prof['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nama Sertifikasi <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Internal Auditor IATF 16949" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Lembaga Penyelenggara</label>
                        <input type="text" name="issuer" class="form-control" placeholder="Contoh: Lembaga Sertifikasi Profesi">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Diperoleh <span style="color:#ef4444;">*</span></label>
                        <input type="date" name="obtained_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal Berakhir</label>
                        <input type="date" name="valid_until" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Bukti Sertifikat <span style="color:#64748b; font-weight:400;">(Opsional)</span></label>
                    <input type="file" name="documentation" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp">
                </div>
                <div class="modal-footer" style="padding-top:14px; margin-top:16px;">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah-data-mentah')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Sertifikasi</button>
                </div>
            </form>

        </div>
    </div>
</div>

{{-- MODAL HAPUS BARIS DATA MENTAH --}}
<div class="modal-backdrop" id="modal-hapus-raw-confirm" style="display: none;">
    <div class="modal-card" style="max-width: 480px;">
        <div class="modal-header">
            <h3 class="modal-title" id="del-raw-title">Delete Raw Data</h3>
            <button type="button" class="modal-close" onclick="closeModal('modal-hapus-raw-confirm')">&times;</button>
        </div>
        <form id="form-delete-raw" method="POST">
            @csrf
            @method('DELETE')
            <div class="modal-body" style="padding: 20px 24px;">
                <div style="display:flex; gap:16px; align-items:flex-start;">
                    <div style="background:#fee2e2; color:#dc2626; width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                    </div>
                    <div>
                        <div id="del-raw-heading" style="font-weight:700; font-size:15px; color:#0f172a; margin-bottom:6px;">Confirm Delete Data</div>
                        <div id="del-raw-desc" style="font-size:12.5px; color:#475569; line-height:1.5;">Are you sure you want to delete this data?</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="padding:14px 24px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-hapus-raw-confirm')">Cancel</button>
                <button type="submit" class="btn btn-danger" id="del-raw-confirm-btn" style="background:#dc2626; border-color:#dc2626; color:#fff;">Hapus Data</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL HAPUS SEMUA DATA KARYAWAN --}}
<div class="modal-backdrop" id="modal-hapus-semua-karyawan" style="display: none;">
    <div class="modal-card" style="max-width: 520px;">
        <div class="modal-header">
            <h3 class="modal-title" style="color:#dc2626; font-weight:800;">Delete All Employee Data</h3>
            <button type="button" class="modal-close" onclick="closeModal('modal-hapus-semua-karyawan')">&times;</button>
        </div>
        <form action="{{ route('impor-data-talenta.destroy-all') }}" method="POST">
            @csrf
            <div class="modal-body" style="padding: 20px 24px;">
                <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:12px 14px; margin-bottom:14px; font-size:12px; color:#991b1b; line-height:1.5;">
                    <strong>PERINGATAN KRITIS:</strong> Tindakan ini akan menghapus <strong>seluruh data master karyawan</strong> beserta seluruh data sheet mentah (Profile, Performance, Potass, Flying Risk, Proyeksi Karir, Rencana Job Class, IDP). Tindakan ini <strong>TIDAK DAPAT DIBATALKAN</strong>.
                </div>
                <label style="display:flex; align-items:flex-start; gap:8px; cursor:pointer; font-size:12px; color:#1e293b;">
                    <input type="checkbox" id="check-confirm-delete-all" onchange="toggleBtnDeleteAll(this.checked)" style="margin-top:2px;">
                    <span>Saya memahami konsekuensinya dan menyetujui penghapusan seluruh data karyawan secara permanen.</span>
                </label>
            </div>
            <div class="modal-footer" style="padding:14px 24px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-hapus-semua-karyawan')">Cancel</button>
                <button type="submit" class="btn btn-danger" id="btn-submit-delete-all" disabled style="opacity:0.5; background:#dc2626; border-color:#dc2626; color:#fff;">Hapus Seluruh Data</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- JAVASCRIPT CONTROLLERS --}}
<script>
let currentActiveSheet = @json($activeSheet);
let currentPage = 1;
let perPage = 10;
let searchQuery = '';
let selectedDept = '';

const sheetActionLabels = {
    'profile': 'Add Profile Data',
    'performance': 'Add Performance',
    'potass': 'Add Potass',
    'strength': 'Add Strength',
    'flyingrisk': 'Add Flying Risk',
    'proyeksikarir': 'Add Career Projection',
    'rencanajob': 'Add Job Class Plan',
    'idp': 'Add IDP Action Plan'
};

const sheetDisplayNames = {
    'profile': 'Profile',
    'riwayatkarier': 'Career History',
    'performance': 'Performance',
    'potass': 'Potass',
    'strength': 'Strength',
    'flyingrisk': 'Flying Risk',
    'proyeksikarir': 'Career Projection',
    'rencanajob': 'Job Class Plan',
    'statussuksesi': 'Succession Status',
    'developmentgap': 'Development Gap',
    'idp': 'Individual Development',
    'reviewpengembangan': 'Development Review',
    'riwayatpelatihan': 'Training History',
    'sertifikasi': 'Certifications'
};

let currentTemplateLang = 'id';

function updateAllTemplateLinks() {
    currentTemplateLang = 'id';
    const baseTplUrl = "{{ route('karyawan.excel.template') }}";
    document.querySelectorAll('.tpl-download-link, .sidebar-tpl-link').forEach(el => {
        const s = el.getAttribute('data-tpl-sheet') || 'all';
        el.href = baseTplUrl + '?sheet=' + encodeURIComponent(s) + '&lang=' + encodeURIComponent(currentTemplateLang);
    });
}
window.updateAllTemplateLinks = updateAllTemplateLinks;

function setTemplateLang(lang) {
    currentTemplateLang = (lang === 'id') ? 'id' : 'en';
    localStorage.setItem('mapin_template_lang', currentTemplateLang);
    updateAllTemplateLinks();
}
window.setTemplateLang = setTemplateLang;

function runInit() {
    updateAllTemplateLinks();
    initSheetView();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', runInit);
} else {
    runInit();
}

function initSheetView() {
    switchSheetTab(currentActiveSheet, false);
}

// 1. Switch Sheet Tabs
function switchSheetTab(sheetKey, pushState = true) {
    currentActiveSheet = sheetKey;
    currentPage = 1;

    const tabs = ['profile', 'riwayatkarier', 'performance', 'potass', 'strength', 'flyingrisk', 'proyeksikarir', 'rencanajob', 'statussuksesi', 'developmentgap', 'idp', 'reviewpengembangan', 'riwayatpelatihan', 'sertifikasi'];
    tabs.forEach(t => {
        const sec = document.getElementById('sheet-table-' + t);
        const sideItem = document.getElementById('sidebar-sheet-' + t);

        if (t === sheetKey) {
            if (sec) {
                sec.classList.add('active');
                sec.style.display = 'block';
            }
            if (sideItem) sideItem.classList.add('active');
        } else {
            if (sec) {
                sec.classList.remove('active');
                sec.style.display = 'none';
            }
            if (sideItem) sideItem.classList.remove('active');
        }
    });

    const lbl = document.getElementById('raw-sheet-name-label');
    if (lbl) lbl.textContent = sheetDisplayNames[sheetKey] || sheetKey;

    const topActionLbl = document.getElementById('btn-top-tambah-label');
    if (topActionLbl) topActionLbl.textContent = 'Add ' + (sheetDisplayNames[sheetKey] || 'Data');

    const topTplBtn = document.getElementById('btn-top-download-template');
    const topTplLbl = document.getElementById('btn-top-template-label');
    const topAllBtn = document.getElementById('btn-top-download-all-template');
    if (typeof syncImportModalTargetSheet === 'function') {
        syncImportModalTargetSheet(sheetKey);
    }
    if (topTplBtn) {
        topTplBtn.setAttribute('data-tpl-sheet', sheetKey);
        updateAllTemplateLinks();
    }
    if (topTplLbl) {
        topTplLbl.textContent = 'Download ' + (sheetDisplayNames[sheetKey] || 'Sheet') + ' Template';
    }
    if (topAllBtn) {
        topAllBtn.style.display = (sheetKey === 'profile') ? 'flex' : 'none';
    }

    const delLbl = document.getElementById('btn-hapus-semua-label');
    if (delLbl) {
        delLbl.textContent = (sheetKey === 'profile') ? 'Delete All Data' : ('Delete ' + (sheetDisplayNames[sheetKey] || 'Data'));
    }

    if (pushState && window.history.pushState) {
        const newUrl = new URL(window.location);
        newUrl.searchParams.set('sheet', sheetKey);
        window.history.pushState({}, '', newUrl);
    }

    renderTablePagination();
}
window.switchSheetTab = switchSheetTab;

// 2. Search & Dept filtering
function handleSearchFilter(val) {
    searchQuery = val.trim().toLowerCase();
    currentPage = 1;
    updateActiveFilterTags();
    renderTablePagination();
}

function handleDeptFilter(val) {
    selectedDept = val.trim().toLowerCase();
    currentPage = 1;
    updateActiveFilterTags();
    renderTablePagination();
}

function changePerPage(val) {
    perPage = parseInt(val) || 10;
    currentPage = 1;
    renderTablePagination();
}

function resetRawFilters() {
    const sInput = document.getElementById('raw-search-input');
    if (sInput) sInput.value = '';
    const dSelect = document.getElementById('raw-dept-select');
    if (dSelect) dSelect.value = '';
    searchQuery = '';
    selectedDept = '';
    currentPage = 1;
    updateActiveFilterTags();
    renderTablePagination();
}

function updateActiveFilterTags() {
    const tagBar = document.getElementById('raw-active-filter-tags');
    const resetBtn = document.getElementById('btn-reset-raw-filter');
    const tagSearch = document.getElementById('tag-search');
    const tagDept = document.getElementById('tag-dept');

    let hasFilter = false;
    if (searchQuery) {
        hasFilter = true;
        if (tagSearch) {
            tagSearch.textContent = 'Cari: "' + searchQuery + '"';
            tagSearch.style.display = 'inline-block';
        }
    } else if (tagSearch) {
        tagSearch.style.display = 'none';
    }

    if (selectedDept) {
        hasFilter = true;
        if (tagDept) {
            tagDept.textContent = 'Departemen: ' + selectedDept.toUpperCase();
            tagDept.style.display = 'inline-block';
        }
    } else if (tagDept) {
        tagDept.style.display = 'none';
    }

    if (tagBar) tagBar.style.display = hasFilter ? 'flex' : 'none';
    if (resetBtn) resetBtn.style.display = hasFilter ? 'inline-flex' : 'none';
}

// 3. Render Pagination per Sheet Table
function renderTablePagination() {
    const sec = document.getElementById('sheet-table-' + currentActiveSheet);
    if (!sec) return;

    const tbody = sec.querySelector('tbody');
    if (!tbody) return;

    const rows = Array.from(tbody.querySelectorAll('tr.raw-row'));
    const emptyRow = tbody.querySelector('tr.raw-empty-row');

    let visibleRows = [];
    rows.forEach(r => {
        const nrp = (r.getAttribute('data-nrp') || '').toLowerCase();
        const name = (r.getAttribute('data-name') || '').toLowerCase();
        const dept = (r.getAttribute('data-dept') || '').toLowerCase();

        const matchSearch = !searchQuery || nrp.includes(searchQuery) || name.includes(searchQuery);
        const matchDept = !selectedDept || dept === selectedDept;

        if (matchSearch && matchDept) {
            visibleRows.push(r);
        } else {
            r.style.display = 'none';
        }
    });

    const total = visibleRows.length;
    if (total === 0) {
        if (emptyRow) emptyRow.style.display = '';
        updatePaginationUI(0, 0, 0, 1);
        return;
    }

    if (emptyRow) emptyRow.style.display = 'none';

    const totalPages = Math.ceil(total / perPage) || 1;
    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;

    const startIdx = (currentPage - 1) * perPage;
    const endIdx = startIdx + perPage;

    visibleRows.forEach((r, idx) => {
        if (idx >= startIdx && idx < endIdx) {
            r.style.display = '';
            const noCol = r.querySelector('.raw-col-no');
            if (noCol) noCol.textContent = idx + 1;
        } else {
            r.style.display = 'none';
        }
    });

    updatePaginationUI(total, startIdx + 1, Math.min(endIdx, total), totalPages);
}

function updatePaginationUI(total, from, to, totalPages) {
    const lblTotal = document.getElementById('raw-total-count');
    const lblFrom = document.getElementById('raw-from-count');
    const lblTo = document.getElementById('raw-to-count');
    const btnPrev = document.getElementById('btn-page-prev');
    const btnNext = document.getElementById('btn-page-next');
    const container = document.getElementById('raw-page-numbers-container');

    if (lblTotal) lblTotal.textContent = total;
    if (lblFrom) lblFrom.textContent = from;
    if (lblTo) lblTo.textContent = to;

    if (btnPrev) {
        if (currentPage <= 1) btnPrev.classList.add('disabled');
        else btnPrev.classList.remove('disabled');
    }
    if (btnNext) {
        if (currentPage >= totalPages) btnNext.classList.add('disabled');
        else btnNext.classList.remove('disabled');
    }

    if (container) {
        container.innerHTML = '';
        for (let p = 1; p <= totalPages; p++) {
            if (totalPages > 7 && Math.abs(p - currentPage) > 2 && p !== 1 && p !== totalPages) {
                if (p === 2 || p === totalPages - 1) {
                    const dots = document.createElement('span');
                    dots.className = 'pagination-page-item disabled';
                    dots.textContent = '...';
                    container.appendChild(dots);
                }
                continue;
            }
            const item = document.createElement('span');
            item.className = 'pagination-page-item' + (p === currentPage ? ' active' : '');
            item.textContent = p;
            item.onclick = () => goToPage(p);
            container.appendChild(item);
        }
    }
}

function goToPage(p) {
    currentPage = p;
    renderTablePagination();
}

// 4. Modals & Actions
function openTambahModalForActiveSheet() {
    openTambahModal(currentActiveSheet);
}
window.openTambahModalForActiveSheet = openTambahModalForActiveSheet;

const rencanaJobClassMap = @json(\App\Services\TalentCalculatorService::getJobClassMap());

function updateRencanaJobGrades(jc, selectedGrade = '') {
    const form = document.getElementById('form-tambah-rencanajob');
    if (!form) return;
    const gradeSelect = form.querySelector('[name="grade"]');
    if (!gradeSelect) return;

    gradeSelect.innerHTML = '<option value="">-- Pilih Grade Rencana --</option>';
    const info = rencanaJobClassMap[jc];
    if (info && Array.isArray(info.grades)) {
        info.grades.forEach(g => {
            const opt = document.createElement('option');
            opt.value = g;
            opt.textContent = g;
            gradeSelect.appendChild(opt);
        });
    }

    if (selectedGrade && selectedGrade !== '-') {
        const exists = Array.from(gradeSelect.options).some(o => o.value === selectedGrade);
        if (!exists) {
            const opt = document.createElement('option');
            opt.value = selectedGrade;
            opt.textContent = selectedGrade;
            gradeSelect.appendChild(opt);
        }
        gradeSelect.value = selectedGrade;
    }
}

function openEditRencanaJobModal(btn) {
    if (typeof openTambahModal === 'function') {
        openTambahModal('rencanajob');
    }
    const modalTitle = document.getElementById('modal-tambah-title');
    if (modalTitle) {
        modalTitle.textContent = 'Edit Talent Data: Sheet Job Class Plan';
    }
    const form = document.getElementById('form-tambah-rencanajob');
    if (!form) return;

    const nikSelect = form.querySelector('[name="nik"]');
    if (nikSelect) {
        nikSelect.value = btn.getAttribute('data-nik') || '';
        nikSelect.dispatchEvent(new Event('change'));
    }

    const editNoInput = form.querySelector('[name="edit_no"]');
    if (editNoInput) {
        editNoInput.value = btn.getAttribute('data-no') || '';
    }

    const setVal = (name, attr) => {
        const el = form.querySelector('[name="' + name + '"]');
        if (el) {
            const v = btn.getAttribute(attr) || '';
            const clean = (v === '-') ? '' : v;
            if (el.tagName === 'SELECT' && clean !== '') {
                const exists = Array.from(el.options).some(o => o.value === clean);
                if (!exists) {
                    const opt = document.createElement('option');
                    opt.value = clean;
                    opt.textContent = clean;
                    el.appendChild(opt);
                }
            }
            el.value = clean;
        }
    };

    setVal('plan_year', 'data-year');
    setVal('projected_age', 'data-age');
    setVal('job_class', 'data-jc');
    const jcVal = (btn.getAttribute('data-jc') || '').trim();
    const gradeVal = (btn.getAttribute('data-grade') || '').trim();
    updateRencanaJobGrades(jcVal === '-' ? '' : jcVal, gradeVal === '-' ? '' : gradeVal);
    setVal('change_type', 'data-change');
    setVal('target_position', 'data-targetpos');
    setVal('target_department', 'data-targetdept');
    setVal('notes', 'data-notes');
}

function openEditProyeksiKarirModal(btn) {
    if (typeof openTambahModal === 'function') {
        openTambahModal('proyeksikarir');
    }
    const modalTitle = document.getElementById('modal-tambah-title');
    if (modalTitle) {
        modalTitle.textContent = 'Edit Talent Data: Sheet Career Projection';
    }
    const form = document.getElementById('form-tambah-proyeksikarir');
    if (!form) return;

    const editRowIdEl = document.getElementById('proyeksikarir-form-edit-rowid');
    if (editRowIdEl) editRowIdEl.value = btn.getAttribute('data-rowid') || '';

    const nikSelect = form.querySelector('[name="nik"]');
    if (nikSelect) {
        nikSelect.value = btn.getAttribute('data-nik') || '';
        nikSelect.dispatchEvent(new Event('change'));
    }

    const setVal = (name, attr) => {
        const el = form.querySelector('[name="' + name + '"]');
        if (el) {
            const v = btn.getAttribute(attr) || '';
            el.value = (v === '-') ? '' : v;
        }
    };

    setVal('interested_area', 'data-area');
    setVal('recommended_career_path', 'data-path');
    setVal('next_possible_position', 'data-nextpos');
    setVal('next_possible_department', 'data-nextdept');
    setVal('career_projection', 'data-peak');
    setVal('notes', 'data-notes');

    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.textContent = 'Perbarui Proyeksi Karir';
}
window.openEditProyeksiKarirModal = openEditProyeksiKarirModal;

function openEditFlyingRiskModal(btn) {
    if (typeof openTambahModal === 'function') {
        openTambahModal('flyingrisk');
    }
    const modalTitle = document.getElementById('modal-tambah-title');
    if (modalTitle) {
        modalTitle.textContent = 'Edit Talent Data: Sheet Flying Risk';
    }
    const form = document.getElementById('form-tambah-flyingrisk');
    if (!form) return;

    const editRowIdEl = document.getElementById('flyingrisk-form-edit-rowid');
    if (editRowIdEl) editRowIdEl.value = btn.getAttribute('data-rowid') || '';

    const nikSelect = form.querySelector('[name="nik"]');
    if (nikSelect) {
        nikSelect.value = btn.getAttribute('data-nik') || '';
        nikSelect.dispatchEvent(new Event('change'));
    }

    const parsePts = (val, highKw, midKw, lowKw) => {
        const v = (val || '').toLowerCase().trim();
        if (['0', '1', '2'].includes(v)) return v;
        const m = v.match(/\((\d+)\)/);
        if (m) return m[1];
        if (highKw && v.includes(highKw)) return '2';
        if (midKw && v.includes(midKw)) return '1';
        if (lowKw && v.includes(lowKw)) return '0';
        return '1';
    };

    const gIn = form.querySelector('[name="career_growth_pts"], [name="growth_pts"]');
    if (gIn) gIn.value = parsePts(btn.getAttribute('data-growth'), 'no clear', 'some opportunities', 'clear');

    const mIn = form.querySelector('[name="job_market_pts"], [name="market_pts"]');
    if (mIn) mIn.value = parsePts(btn.getAttribute('data-market'), 'high', 'moderate', 'low');

    const cIn = form.querySelector('[name="compensation_pts"], [name="comp_pts"]');
    if (cIn) cIn.value = parsePts(btn.getAttribute('data-comp'), 'below', 'at industry', 'above');

    const dateIn = form.querySelector('[name="assessment_date"]');
    if (dateIn && !dateIn.value) dateIn.value = new Date().toISOString().slice(0, 10);

    const posIn = form.querySelector('[name="position_standard"]');
    if (posIn && !posIn.value) posIn.value = btn.getAttribute('data-position') || 'Section Head';

    const assIn = form.querySelector('[name="assessor"]');
    if (assIn && !assIn.value) assIn.value = 'HR Development';

    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.textContent = 'Perbarui Flying Risk';
}
window.openEditFlyingRiskModal = openEditFlyingRiskModal;

function openEditStrengthModal(btn) {
    if (typeof openTambahModal === 'function') {
        openTambahModal('strength');
    }
    const modalTitle = document.getElementById('modal-tambah-title');
    if (modalTitle) {
        modalTitle.textContent = 'Edit Talent Data: Sheet Strength';
    }
    const form = document.getElementById('form-tambah-strength');
    if (!form) return;

    const origNo = document.getElementById('strength-form-orig-no');
    if (origNo) origNo.value = btn.getAttribute('data-no') || '';

    const nikSelect = form.querySelector('[name="nik"]');
    if (nikSelect) {
        nikSelect.value = btn.getAttribute('data-nik') || '';
        nikSelect.dispatchEvent(new Event('change'));
    }

    const sName = form.querySelector('[name="strength_name"]');
    if (sName) {
        const v = btn.getAttribute('data-strength') || '';
        sName.value = (v === '-') ? '' : v;
    }
    const sDesc = form.querySelector('[name="description"]');
    if (sDesc) {
        const v = btn.getAttribute('data-desc') || '';
        sDesc.value = (v === '-') ? '' : v;
    }
    const sSrc = form.querySelector('[name="validation_source"]');
    if (sSrc) {
        const v = btn.getAttribute('data-source') || '';
        sSrc.value = (v === '-') ? '' : v;
    }
    const sDoc = form.querySelector('[name="doc_url"]');
    if (sDoc) {
        const v = btn.getAttribute('data-doc') || '';
        sDoc.value = (v === '-') ? '' : v;
    }
}
window.openEditStrengthModal = openEditStrengthModal;

function openTambahModal(sheetKey) {
    const frm = document.getElementById('form-tambah-' + sheetKey) || document.querySelector('#modal-tambah-data-mentah form');
    if (frm) frm.reset();
    if (sheetKey === 'performance') {
        const editRowIdEl = document.getElementById('performance-form-edit-rowid');
        if (editRowIdEl) editRowIdEl.value = '';
        const editNoEl = document.getElementById('performance-form-edit-no');
        if (editNoEl) editNoEl.value = '';
        const submitBtn = frm ? frm.querySelector('button[type="submit"]') : null;
        if (submitBtn) submitBtn.textContent = 'Simpan Performance';
    }
    if (sheetKey === 'flyingrisk') {
        const editRowIdEl = document.getElementById('flyingrisk-form-edit-rowid');
        if (editRowIdEl) editRowIdEl.value = '';
        const submitBtn = frm ? frm.querySelector('button[type="submit"]') : null;
        if (submitBtn) submitBtn.textContent = 'Simpan Flying Risk';
    }
    if (sheetKey === 'proyeksikarir') {
        const editRowIdEl = document.getElementById('proyeksikarir-form-edit-rowid');
        if (editRowIdEl) editRowIdEl.value = '';
        const submitBtn = frm ? frm.querySelector('button[type="submit"]') : null;
        if (submitBtn) submitBtn.textContent = 'Simpan Proyeksi Karir';
    }
    if (sheetKey === 'sertifikasi') {
        const editRowIdEl = document.getElementById('sertifikasi-form-edit-rowid');
        if (editRowIdEl) editRowIdEl.value = '';
        const editNoEl = frm ? frm.querySelector('[name="edit_no"]') : null;
        if (editNoEl) editNoEl.value = '';
        const submitBtn = frm ? frm.querySelector('button[type="submit"]') : null;
        if (submitBtn) submitBtn.textContent = 'Simpan Sertifikasi';
    }
    const titleEl = document.querySelector('#modal-tambah-data-mentah .modal-title, #modal-tambah-data-mentah h3, #modal-tambah-data-mentah h4');
    if (titleEl && sheetKey === 'profile') {
        titleEl.textContent = 'Add New Talent Data: Sheet Profile';
    }
    switchTambahFormSheet(sheetKey);
    openModal('modal-tambah-data-mentah');
}
window.openTambahModal = openTambahModal;

function switchTambahFormSheet(sheetKey) {
    const forms = ['profile', 'riwayatkarier', 'performance', 'potass', 'strength', 'flyingrisk', 'proyeksikarir', 'rencanajob', 'statussuksesi', 'calonsuksesi', 'developmentgap', 'idp', 'reviewpengembangan', 'riwayatpelatihan', 'sertifikasi'];
    forms.forEach(f => {
        const frm = document.getElementById('form-tambah-' + f);
        const pill = document.getElementById('modal-tab-pill-' + f);
        if (frm) {
            frm.style.display = (f === sheetKey) ? 'block' : 'none';
        }
        if (pill) {
            if (f === sheetKey) pill.classList.add('active');
            else pill.classList.remove('active');
        }
    });

    const modalTitle = document.getElementById('modal-tambah-title');
    if (modalTitle) {
        const displayTitleKey = (sheetKey === 'calonsuksesi') ? 'calonpengganti' : (sheetDisplayNames[sheetKey] || sheetKey);
        modalTitle.textContent = `Add New Talent Data: Sheet ${displayTitleKey}`;
    }
}
window.switchTambahFormSheet = switchTambahFormSheet;

function confirmDeleteRow(sheetKey, nik, nama, recordNo = '') {
    const form = document.getElementById('form-delete-raw');
    const title = document.getElementById('del-raw-title');
    const heading = document.getElementById('del-raw-heading');
    const desc = document.getElementById('del-raw-desc');
    const confirmBtn = document.getElementById('del-raw-confirm-btn');

    const deleteUrls = {
        'profile': "{{ url('impor-data-talenta/profile') }}/" + encodeURIComponent(nik),
        'riwayatkarier': "{{ url('impor-data-talenta/riwayat-karier') }}/" + encodeURIComponent(nik) + (recordNo ? '/' + encodeURIComponent(recordNo) : ''),
        'performance': "{{ url('impor-data-talenta/performance') }}/" + encodeURIComponent(nik),
        'potass': "{{ url('impor-data-talenta/potass') }}/" + encodeURIComponent(nik) + (recordNo ? '/' + encodeURIComponent(recordNo) : ''),
        'strength': "{{ url('impor-data-talenta/strength') }}/" + encodeURIComponent(nik) + (recordNo ? '/' + encodeURIComponent(recordNo) : ''),
        'flyingrisk': "{{ url('impor-data-talenta/flying-risk') }}/" + encodeURIComponent(nik) + (recordNo ? '/' + encodeURIComponent(recordNo) : ''),
        'proyeksikarir': "{{ url('impor-data-talenta/proyeksi-karir') }}/" + (nik ? encodeURIComponent(nik) : '0') + (recordNo ? '/' + encodeURIComponent(recordNo) : ''),
        'rencanajob': "{{ url('impor-data-talenta/rencana-job') }}/" + encodeURIComponent(nik) + (recordNo ? '/' + encodeURIComponent(recordNo) : ''),
        'statussuksesi': "{{ url('impor-data-talenta/status-suksesi') }}/" + encodeURIComponent(nik) + (recordNo ? '/' + encodeURIComponent(recordNo) : ''),
        'developmentgap': "{{ url('impor-data-talenta/development-gap') }}/" + encodeURIComponent(nik) + (recordNo ? '/' + encodeURIComponent(recordNo) : ''),
        'idp': "{{ url('impor-data-talenta/idp') }}/" + encodeURIComponent(nik) + (recordNo ? '/' + encodeURIComponent(recordNo) : ''),
        'reviewpengembangan': "{{ url('impor-data-talenta/review-pengembangan') }}/" + encodeURIComponent(nik),
        'riwayatpelatihan': "{{ url('impor-data-talenta/riwayat-pelatihan') }}/" + encodeURIComponent(nik) + (recordNo ? '/' + encodeURIComponent(recordNo) : ''),
    };

    if (form) form.action = deleteUrls[sheetKey] || '#';

    if (sheetKey === 'profile') {
        if (title) title.textContent = 'Hapus Profil Karyawan Permanen';
        if (heading) heading.textContent = `Hapus Karyawan ${nama}?`;
        if (desc) desc.innerHTML = `Anda akan menghapus data profil karyawan <strong>${nama}</strong> (NRP: <strong>${nik}</strong>) beserta seluruh data talenta, karir, dan asesmen secara permanen dari sistem. Tindakan ini tidak dapat dibatalkan.`;
        if (confirmBtn) confirmBtn.textContent = 'Hapus Karyawan Permanen';
    } else {
        const sheetLabel = sheetDisplayNames[sheetKey] || sheetKey;
        if (title) title.textContent = `Reset Data Sheet ${sheetLabel}`;
        if (heading) heading.textContent = `Reset Data ${sheetLabel}?`;
        if (desc) desc.innerHTML = `Anda akan mereset data pada sheet <strong>${sheetLabel}</strong> untuk karyawan <strong>${nama}</strong> (NRP: <strong>${nik}</strong>). Profil pokok karyawan tetap tersimpan aman di database.`;
        if (confirmBtn) confirmBtn.textContent = `Reset Data ${sheetLabel}`;
    }

    openModal('modal-hapus-raw-confirm');
}
window.confirmDeleteRow = confirmDeleteRow;

function openModalHapusSemuaKaryawan() {
    const chk = document.getElementById('check-confirm-delete-all');
    if (chk) chk.checked = false;
    toggleBtnDeleteAll(false);
    openModal('modal-hapus-semua-karyawan');
}
window.openModalHapusSemuaKaryawan = openModalHapusSemuaKaryawan;

function toggleBtnDeleteAll(isChecked) {
    const btn = document.getElementById('btn-submit-delete-all');
    if (btn) {
        btn.disabled = !isChecked;
        btn.style.opacity = isChecked ? '1' : '0.5';
    }
}
window.toggleBtnDeleteAll = toggleBtnDeleteAll;

// Drag & Drop Direct Upload handlers
function triggerDirectExcelImport() {
    if (typeof openModal === 'function') {
        openModal('modal-import-excel');
    }
    const input = document.getElementById('input-excel-file') || document.getElementById('raw-direct-excel-input');
    if (input) input.click();
}
window.triggerDirectExcelImport = triggerDirectExcelImport;

function handleDragOver(e) {
    e.preventDefault();
    e.stopPropagation();
    const dz = document.getElementById('raw-excel-dropzone');
    if (dz) {
        dz.style.borderColor = '#059669';
        dz.style.background = '#f0fdf4';
    }
}
window.handleDragOver = handleDragOver;

function handleDragLeave(e) {
    e.preventDefault();
    e.stopPropagation();
    const dz = document.getElementById('raw-excel-dropzone');
    if (dz) {
        dz.style.borderColor = '#94a3b8';
        dz.style.background = '#ffffff';
    }
}
window.handleDragLeave = handleDragLeave;

function openEditPotassModal(btn) {
    if (typeof openTambahModal === 'function') {
        openTambahModal('potass');
    }
    const titleEl = document.querySelector('#modal-tambah-data-mentah .modal-title, #modal-tambah-data-mentah h3, #modal-tambah-data-mentah h4');
    if (titleEl) {
        titleEl.textContent = 'Edit Talent Data: Sheet Potass';
    }
    const form = document.getElementById('form-tambah-potass');
    if (!form) return;
    const setVal = (name, val) => {
        const el = form.querySelector('[name="' + name + '"]');
        if (el) el.value = val ?? '';
    };
    setVal('edit_no', btn.dataset.no || '');
    setVal('orig_date', btn.dataset.date || '');
    setVal('nik', (btn.dataset.nik || '').trim());
    const nikEl = form.querySelector('[name="nik"]');
    if (nikEl) nikEl.dispatchEvent(new Event('change'));
    let rawDate = (btn.dataset.date || '').trim();
    if (rawDate && !/^\d{4}-\d{2}-\d{2}$/.test(rawDate)) {
        const parsed = new Date(rawDate);
        if (!isNaN(parsed.getTime())) {
            const yyyy = parsed.getFullYear();
            const mm = String(parsed.getMonth() + 1).padStart(2, '0');
            const dd = String(parsed.getDate()).padStart(2, '0');
            rawDate = `${yyyy}-${mm}-${dd}`;
        }
    }
    setVal('assessment_date', rawDate);
    setVal('position_standard', btn.dataset.position);
    setVal('assessor', btn.dataset.assessor);
    for (let i = 1; i <= 8; i++) {
        setVal('b' + i, btn.dataset['b' + i] || 4);
    }
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.textContent = 'Perbarui Potass';
}

function openEditPerformanceModal(btn) {
    if (typeof openTambahModal === 'function') {
        openTambahModal('performance');
    }
    const titleEl = document.querySelector('#modal-tambah-data-mentah .modal-title, #modal-tambah-data-mentah h3, #modal-tambah-data-mentah h4');
    if (titleEl) {
        titleEl.textContent = 'Edit Talent Data: Sheet Performance';
    }
    const form = document.getElementById('form-tambah-performance');
    if (!form) return;
    const editRowIdEl = document.getElementById('performance-form-edit-rowid');
    if (editRowIdEl) editRowIdEl.value = btn.dataset.rowid || '';
    const editNoEl = document.getElementById('performance-form-edit-no');
    if (editNoEl) editNoEl.value = btn.dataset.no || '';
    const nikEl = form.querySelector('[name="nik"]');
    if (nikEl) nikEl.value = btn.dataset.nik || '';
    let years = {};
    try { years = JSON.parse(btn.dataset.years || '{}'); } catch (e) {}
    form.querySelectorAll('select[name^="p"]').forEach(sel => {
        const yr = sel.name.replace(/^p/, '');
        const val = (years[yr] && years[yr] !== '-') ? years[yr] : '';
        sel.value = val;
    });
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.textContent = 'Perbarui Performance';
}

function openEditCareerModal(btn) {
    if (typeof openTambahModal === 'function') {
        openTambahModal('riwayatkarier');
    }
    const titleEl = document.querySelector('#modal-tambah-data-mentah .modal-title, #modal-tambah-data-mentah h3, #modal-tambah-data-mentah h4');
    if (titleEl) {
        titleEl.textContent = 'Edit Talent Data: Sheet Career History';
    }
    const form = document.getElementById('form-tambah-riwayatkarier');
    if (!form) return;
    const setVal = (name, val) => {
        const el = form.querySelector('[name="' + name + '"]');
        if (el) el.value = val || '';
    };
    setVal('record_no', btn.dataset.no || '');
    setVal('edit_no', btn.dataset.no || '');
    setVal('orig_date', btn.dataset.date || '');
    setVal('nik', (btn.dataset.nik || '').trim());
    const nikEl = form.querySelector('[name="nik"]');
    if (nikEl) nikEl.dispatchEvent(new Event('change'));
    setVal('effective_date', btn.dataset.effectivedate);
    setVal('division', btn.dataset.division);
    setVal('department', btn.dataset.department);
    setVal('section', btn.dataset.section);
    setVal('position', btn.dataset.position);
    const jcParts = (btn.dataset.jcgrade || '').split('/');
    let jcVal = (jcParts[0] || '').trim().toUpperCase();
    const mJc = jcVal.match(/^(?:JC|KJ)\s*(\d+)/i);
    if (mJc) jcVal = 'KJ' + mJc[1].padStart(2, '0');
    setVal('job_class', jcVal);
    const jcEl = document.getElementById('raw-karir-jobclass');
    if (jcEl) jcEl.dispatchEvent(new Event('change'));
    const grVal = (jcParts[1] || '').trim();
    const grEl = document.getElementById('raw-karir-grade');
    if (grEl && grVal) {
        const hasOpt = Array.from(grEl.options).some(o => o.value === grVal);
        if (!hasOpt) {
            const opt = document.createElement('option');
            opt.value = grVal;
            opt.textContent = grVal;
            grEl.appendChild(opt);
        }
        grEl.value = grVal;
    }
    setVal('change_type', btn.dataset.changetype || 'Promosi');
}

function openEditProfileModal(btn) {
    if (typeof openTambahModal === 'function') {
        openTambahModal('profile');
    }
    const titleEl = document.querySelector('#modal-tambah-data-mentah .modal-title, #modal-tambah-data-mentah h3, #modal-tambah-data-mentah h4');
    if (titleEl) {
        titleEl.textContent = 'Edit Talent Data: Sheet Profile';
    }
    const form = document.querySelector('#modal-tambah-data-mentah form');
    if (!form) return;
    const setVal = (name, val) => {
        const el = form.querySelector('[name="' + name + '"]');
        if (el) el.value = val || '';
    };
    setVal('record_no', btn.dataset.no || '');
    setVal('edit_no', btn.dataset.no || '');
    setVal('orig_date', btn.dataset.date || '');
    setVal('nik', (btn.dataset.nik || '').trim());
    const nikEl = form.querySelector('[name="nik"]');
    if (nikEl) nikEl.dispatchEvent(new Event('change'));
    setVal('name', btn.dataset.name);
    setVal('division', btn.dataset.division);
    setVal('department', btn.dataset.department);
    setVal('section', btn.dataset.section);
    setVal('position', btn.dataset.position);
    setVal('education', btn.dataset.education || '');
    let jcVal = (btn.dataset.jobclass || '').trim().toUpperCase();
    const mJc = jcVal.match(/^(?:JC|KJ)\s*(\d+)/i);
    if (mJc) jcVal = 'KJ' + mJc[1].padStart(2, '0');
    setVal('current_job_class', jcVal);
    const jcEl = document.getElementById('prof-form-jobclass');
    if (jcEl) jcEl.dispatchEvent(new Event('change'));
    const grVal = (btn.dataset.grade || '').trim();
    const grEl = document.getElementById('prof-form-grade');
    if (grEl && grVal) {
        const hasOpt = Array.from(grEl.options).some(o => o.value === grVal);
        if (!hasOpt) {
            const opt = document.createElement('option');
            opt.value = grVal;
            opt.textContent = grVal;
            grEl.appendChild(opt);
        }
        grEl.value = grVal;
    }
    setVal('age', btn.dataset.age);
    setVal('tenure_years', btn.dataset.tenure);
    setVal('grade_since', btn.dataset.gradesince);
    setVal('position_since', btn.dataset.positionsince);
}

function syncImportModalTargetSheet(sheetKey) {
    const sheetOptionMap = {
        'profile': 'Profile',
        'riwayatkarier': 'CareerHistory',
        'performance': 'Performance',
        'potass': 'Potass',
        'strength': 'strength',
        'flyingrisk': 'Flyingrisk',
        'proyeksikarir': 'CareerProjection',
        'rencanajob': 'JobClassPlan',
        'statussuksesi': 'SuccessionStatus',
        'developmentgap': 'DevelopmentGap',
        'idp': 'IDPManagerial',
        'reviewpengembangan': 'DevelopmentReview',
        'riwayatpelatihan': 'TrainingHistory',
        'sertifikasi': 'Certifications',
    };
    const optVal = sheetOptionMap[sheetKey] || 'Profile';
    const sel = document.getElementById('select-target-sheet-name');
    const lbl = document.getElementById('label-specific-sheet-radio');
    if (sel) sel.value = optVal;
    if (lbl) lbl.textContent = 'Upload Specific Sheet (' + optVal + ')';

    const radioAll = document.querySelector('input[name="import_target_sheet_radio"][value="all"]');
    const radioSpec = document.querySelector('input[name="import_target_sheet_radio"][value="specific"]');
    if (sheetKey && sheetKey !== 'profile') {
        if (radioSpec) radioSpec.checked = true;
        if (typeof toggleTargetSheetSelect === 'function') toggleTargetSheetSelect('specific');
    } else {
        if (radioAll) radioAll.checked = true;
        if (typeof toggleTargetSheetSelect === 'function') toggleTargetSheetSelect('all');
    }
}
window.syncImportModalTargetSheet = syncImportModalTargetSheet;

function handleDropFile(e) {
    e.preventDefault();
    e.stopPropagation();
    handleDragLeave(e);
    if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
        const file = e.dataTransfer.files[0];
        const input = document.getElementById('input-excel-file');
        if (input && typeof handleExcelFileSelected === 'function') {
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            input.files = dataTransfer.files;
            syncImportModalTargetSheet(currentActiveSheet);
            openModal('modal-import-excel');
            handleExcelFileSelected(input);
        }
    }
}
window.handleDropFile = handleDropFile;

function handleDirectFileSelect(input) {
    if (input && input.files && input.files[0]) {
        const modalInput = document.getElementById('input-excel-file');
        if (modalInput && typeof handleExcelFileSelected === 'function') {
            modalInput.files = input.files;
            syncImportModalTargetSheet(currentActiveSheet);
            openModal('modal-import-excel');
            handleExcelFileSelected(modalInput);
        }
    }
}
window.handleDirectFileSelect = handleDirectFileSelect;
</script>

<style>
.modal-sheet-tabs-pills {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}
.modal-tab-pill-btn {
    padding: 6px 12px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #475569;
    border-radius: 6px;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}
.modal-tab-pill-btn:hover {
    background: #e2e8f0;
    color: #0f172a;
}
.modal-tab-pill-btn.active {
    background: #0b233e !important;
    color: #ffffff !important;
    border-color: #0b233e !important;
}
</style>

{{-- Sisipkan modal Excel Impor dan CRUD lengkap --}}
@include('components.employee-crud-modals')
{{-- Modal Edit Sertifikasi --}}
<div id="modal-edit-sertifikasi-raw" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:3000; align-items:center; justify-content:center; padding:16px;" onclick="if(event.target===this) this.style.display='none'">
    <div style="background:#fff; width:100%; max-width:440px; border-radius:10px; box-shadow:0 20px 45px rgba(0,0,0,0.22); overflow:hidden; border:1px solid #e2e8f0;">
        <div style="background:#0b233e; color:#fff; padding:14px 18px; display:flex; align-items:center; justify-content:space-between;">
            <div style="font-size:14px; font-weight:700;">Edit Certification</div>
            <button type="button" onclick="document.getElementById('modal-edit-sertifikasi-raw').style.display='none'" style="background:transparent; border:none; color:#cbd5e1; font-size:20px; cursor:pointer; line-height:1;">&times;</button>
        </div>
        <form id="form-edit-sertifikasi-raw" method="POST" action="">
            @csrf
            @method('PUT')
            <div style="padding:18px; display:flex; flex-direction:column; gap:12px;">
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px;">Nama Sertifikasi</label>
                    <input type="text" name="name" id="edit-cert-raw-name" required class="form-control" style="width:100%; font-size:12.5px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px;">Diperoleh (Tanggal / Rentang Waktu)</label>
                    <input type="text" name="obtained_date" id="edit-cert-raw-date" placeholder="Contoh: 10 - 14 Nov 2026 atau Mar 2025" class="form-control" style="width:100%; font-size:12.5px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px;">Tanggal Berakhir</label>
                    <input type="text" name="valid_until" id="edit-cert-raw-valid" placeholder="Contoh: Nov 2029 atau Seumur Hidup" class="form-control" style="width:100%; font-size:12.5px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px;">Penyelenggara</label>
                    <input type="text" name="issuer" id="edit-cert-raw-issuer" placeholder="Contoh: TÜV SÜD Indonesia" class="form-control" style="width:100%; font-size:12.5px;">
                </div>
            </div>
            <div style="padding:12px 18px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" onclick="document.getElementById('modal-edit-sertifikasi-raw').style.display='none'" class="btn btn-outline" style="font-size:12px;">Cancel</button>
                <button type="submit" class="btn btn-primary" style="background:#0b233e; font-size:12px;">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditCertModal(btn) {
    if (typeof openTambahModal === 'function') {
        openTambahModal('sertifikasi');
    }
    const modalTitle = document.getElementById('modal-tambah-title');
    if (modalTitle) {
        modalTitle.textContent = 'Edit Talent Data: Sheet Certifications';
    }
    const form = document.getElementById('form-tambah-sertifikasi');
    if (!form) return;

    const setVal = (name, attr) => {
        const el = form.querySelector('[name="' + name + '"]');
        if (el) el.value = (btn.getAttribute(attr) || '').trim();
    };
    setVal('edit_rowid', 'data-rowid');
    setVal('edit_no', 'data-no');
    setVal('nik', 'data-nik');
    setVal('name', 'data-cname');
    setVal('issuer', 'data-issuer');
    setVal('obtained_date', 'data-obtained');
    setVal('valid_until', 'data-valid');
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.textContent = 'Perbarui Sertifikasi';
}
function handleDeleteAllOrSheetData() {
    if (currentActiveSheet === 'profile') {
        if (typeof openModalHapusSemuaKaryawan === 'function') {
            openModalHapusSemuaKaryawan();
        }
        return;
    }
    const label = sheetDisplayNames[currentActiveSheet] || currentActiveSheet;
    if (!confirm('Are you sure you want to delete all data in ' + label + '?')) {
        return;
    }
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = "{{ url('/impor-data-talenta/destroy-sheet') }}/" + encodeURIComponent(currentActiveSheet);
    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = "{{ csrf_token() }}";
    form.appendChild(csrf);
    document.body.appendChild(form);
    form.submit();
}
window.handleDeleteAllOrSheetData = handleDeleteAllOrSheetData;

window.openEditCertModal = openEditCertModal;

function openEditSuccessionModal(id, nik, targetPosition, division, department, section, positionLevel, neededAt, readiness, isActive, reason) {
    openTambahModal('statussuksesi');
    const form = document.getElementById('form-tambah-statussuksesi');
    if (!form) return;
    form.querySelector('input[name="id"]').value = id || '';
    form.querySelector('select[name="nik"]').value = nik || '';
    form.querySelector('input[name="target_position"]').value = targetPosition || '';
    const divInput = form.querySelector('input[name="division"]');
    if (divInput) divInput.value = (division && division !== '-') ? division : '';
    form.querySelector('input[name="department"]').value = department || '';
    const secInput = form.querySelector('input[name="section"]');
    if (secInput) secInput.value = (section && section !== '-') ? section : '';
    form.querySelector('input[name="position_level"]').value = positionLevel || '';
    form.querySelector('input[name="needed_at"]').value = neededAt || '';
    const readinessSel = form.querySelector('select[name="readiness"]');
    if (readinessSel) readinessSel.value = readiness || '3–5 Tahun';
    const activeSel = form.querySelector('select[name="is_active"]');
    if (activeSel) activeSel.value = (isActive === false || isActive === 0 || isActive === '0') ? '0' : '1';
    form.querySelector('textarea[name="reason"]').value = reason || '';
    const titleEl = document.getElementById('modal-tambah-title');
    if (titleEl) titleEl.textContent = 'Edit Status Suksesi (E1)';
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.textContent = 'Perbarui Posisi Suksesi (E1)';
}
window.openEditSuccessionModal = openEditSuccessionModal;

function calcDevGapForm(form) {
    if (!form) return;
    const currEl = form.querySelector('[name="current_level"]');
    const targetEl = form.querySelector('[name="standard_level"]');
    const gapEl = form.querySelector('[name="gap"]');
    const sevEl = form.querySelector('[name="gap_severity"]');
    if (!currEl || !targetEl || !gapEl || !sevEl) return;

    const curr = parseInt(currEl.value || '0', 10);
    const target = parseInt(targetEl.value || '0', 10);
    const gap = target - curr;
    gapEl.value = gap;

    const absGap = Math.abs(gap);
    sevEl.value = absGap >= 2 ? 'Tinggi' : (absGap === 1 ? 'Sedang' : 'Rendah');
}

function openEditTrainingModal(btn) {
    if (typeof openTambahModal === 'function') {
        openTambahModal('riwayatpelatihan');
    }
    const modalTitle = document.getElementById('modal-tambah-title');
    if (modalTitle) {
        modalTitle.textContent = 'Edit Talent Data: Sheet Training History';
    }
    const form = document.getElementById('form-tambah-riwayatpelatihan');
    if (!form) return;

    const editNoEl = form.querySelector('[name="edit_no"]');
    if (editNoEl) editNoEl.value = btn.getAttribute('data-no') || '';

    const nikSel = form.querySelector('[name="nik"]');
    if (nikSel) nikSel.value = btn.getAttribute('data-nik') || '';

    const setVal = (name, attr) => {
        const el = form.querySelector('[name="' + name + '"]');
        if (!el) return;
        const v = btn.getAttribute(attr) || '';
        const clean = (v === '-') ? '' : v;
        if (el.tagName === 'SELECT' && clean !== '') {
            const exists = Array.from(el.options).some(o => o.value === clean);
            if (!exists) {
                const opt = document.createElement('option');
                opt.value = clean;
                opt.textContent = clean;
                el.appendChild(opt);
            }
        }
        el.value = clean;
    };

    setVal('training_name', 'data-tname');
    setVal('category', 'data-cat');
    setVal('training_type', 'data-type');
    setVal('organizer', 'data-org');
    setVal('start_date', 'data-start');
    setVal('end_date', 'data-end');
    setVal('duration_hours', 'data-dur');
    setVal('notes', 'data-notes');
}

function openEditCandidateModal(id, nik, candidateName, ranking, division, currentDepartment, section, currentPosition, readiness, neededAt, notes, candidateNrp = '') {
    openTambahModal('calonsuksesi');
    const form = document.getElementById('form-tambah-calonsuksesi');
    if (!form) return;
    form.querySelector('input[name="id"]').value = id || '';
    form.querySelector('select[name="nik"]').value = nik || '';
    const candNrpInput = form.querySelector('input[name="candidate_nrp"]');
    if (candNrpInput) candNrpInput.value = (candidateNrp && candidateNrp !== '-') ? candidateNrp : '';
    form.querySelector('input[name="candidate_name"]').value = candidateName || '';
    form.querySelector('input[name="ranking"]').value = ranking || 1;
    const divInput = form.querySelector('input[name="division"]');
    if (divInput) divInput.value = (division && division !== '-') ? division : '';
    form.querySelector('input[name="current_department"]').value = currentDepartment || '';
    const secInput = form.querySelector('input[name="section"]');
    if (secInput) secInput.value = (section && section !== '-') ? section : '';
    form.querySelector('input[name="current_position"]').value = currentPosition || '';
    const readinessSel = form.querySelector('select[name="readiness"]');
    if (readinessSel) {
        let rVal = (readiness || 'Siap 1-2 Tahun').trim();
        if (rVal === '1–2 Tahun' || rVal === '1-2 Tahun') rVal = 'Siap 1-2 Tahun';
        if (rVal === '3–5 Tahun' || rVal === '3-5 Tahun') rVal = 'Siap 3-5 Tahun';
        readinessSel.value = rVal;
    }
    form.querySelector('input[name="needed_at"]').value = neededAt || '';
    const notesEl = form.querySelector('textarea[name="notes"]');
    if (notesEl) notesEl.value = notes || '';
    const titleEl = document.getElementById('modal-tambah-title');
    if (titleEl) titleEl.textContent = 'Edit Calon Pengganti (E2)';
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.textContent = 'Perbarui Calon Pengganti (E2)';
}
window.openEditCandidateModal = openEditCandidateModal;
</script>
@endsection
