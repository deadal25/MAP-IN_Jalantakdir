@if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
{{-- Admin & HR Admin: Employee CRUD Modals --}}

{{-- 1. Modal Tambah Karyawan Baru (Manual) --}}
<div id="modal-tambah-karyawan" class="modal-backdrop">
    <div class="modal-card" style="max-width: 780px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #0b233e 0%, #173860 100%);">
            <div class="modal-title" style="display: flex; align-items: center; gap: 8px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Manual - Tambah Data Karyawan (Super Admin)</span>
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        <form action="{{ route('karyawan.store') }}" method="POST" id="form-tambah-manual">
            @csrf
            <div class="modal-body" style="max-height: 75vh; overflow-y: auto; padding: 20px 24px;">

                {{-- Alert info panduan --}}
                <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; font-size: 12.5px; color: #1e40af; display: flex; align-items: flex-start; gap: 10px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink: 0; margin-top: 2px;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                    <div>
                        <strong style="color: #1e3a8a;">Panduan Input Manual:</strong> Pilih modul data yang ingin Anda isi. <strong>Data Profil wajib dilengkapi pertama</strong> sebelum beralih ke modul Kinerja (C1), POTASS (C6), Flying Risk (C5), atau Arah Karir.
                    </div>
                </div>

                {{-- Modular Tab Navigation --}}
                <div style="display: flex; gap: 6px; border-bottom: 2px solid #e2e8f0; margin-bottom: 20px; overflow-x: auto; padding-bottom: 4px;">
                    <button type="button" id="tab-btn-profile" class="manual-tab-btn active" onclick="switchManualTab('profile')" style="background: transparent; border: none; padding: 10px 14px; font-size: 12.5px; font-weight: 700; color: #0b233e; border-bottom: 3px solid #0b233e; cursor: pointer; display: flex; align-items: center; gap: 6px; white-space: nowrap;">
                        <span style="background: #0b233e; color: #fff; width: 20px; height: 20px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 11px;">1</span>
                        <span>Profil Pokok <span style="color: #ef4444;">*</span></span>
                    </button>
                    <button type="button" id="tab-btn-performance" class="manual-tab-btn" onclick="switchManualTab('performance')" style="background: transparent; border: none; padding: 10px 14px; font-size: 12.5px; font-weight: 600; color: #64748b; border-bottom: 3px solid transparent; cursor: pointer; display: flex; align-items: center; gap: 6px; white-space: nowrap;">
                        <span style="background: #e2e8f0; color: #475569; width: 20px; height: 20px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 11px;">2</span>
                        <span>Performa (C1)</span>
                    </button>
                    <button type="button" id="tab-btn-potass" class="manual-tab-btn" onclick="switchManualTab('potass')" style="background: transparent; border: none; padding: 10px 14px; font-size: 12.5px; font-weight: 600; color: #64748b; border-bottom: 3px solid transparent; cursor: pointer; display: flex; align-items: center; gap: 6px; white-space: nowrap;">
                        <span style="background: #e2e8f0; color: #475569; width: 20px; height: 20px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 11px;">3</span>
                        <span>POTASS (C6)</span>
                    </button>
                    <button type="button" id="tab-btn-risk" class="manual-tab-btn" onclick="switchManualTab('risk')" style="background: transparent; border: none; padding: 10px 14px; font-size: 12.5px; font-weight: 600; color: #64748b; border-bottom: 3px solid transparent; cursor: pointer; display: flex; align-items: center; gap: 6px; white-space: nowrap;">
                        <span style="background: #e2e8f0; color: #475569; width: 20px; height: 20px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 11px;">4</span>
                        <span>Flying Risk (C5)</span>
                    </button>
                    <button type="button" id="tab-btn-career" class="manual-tab-btn" onclick="switchManualTab('career')" style="background: transparent; border: none; padding: 10px 14px; font-size: 12.5px; font-weight: 600; color: #64748b; border-bottom: 3px solid transparent; cursor: pointer; display: flex; align-items: center; gap: 6px; white-space: nowrap;">
                        <span style="background: #e2e8f0; color: #475569; width: 20px; height: 20px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 11px;">5</span>
                        <span>Arah Karir</span>
                    </button>
                </div>

                {{-- Warning jika mencoba loncat dari profil sebelum selesai --}}
                <div id="manual-profile-guard-alert" style="display: none; background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; padding: 10px 14px; margin-bottom: 16px; font-size: 12px; color: #991b1b; align-items: center; gap: 8px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                    <span><strong>Lengkapi Profil Terlebih Dahulu:</strong> Kolom bertanda bintang (*) pada modul Profil Pokok wajib diisi sebelum mengisi modul lain.</span>
                </div>

                {{-- ======================================================== --}}
                {{-- TAB 1: DATA PROFIL POKOK KARYAWAN (WAJIB PERTAMA)       --}}
                {{-- ======================================================== --}}
                <div id="manual-section-profile" class="manual-section">
                    <div style="font-size: 13px; font-weight: 700; color: #0b233e; margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between;">
                        <span>Informasi Pokok & Penempatan</span>
                        <span style="font-size: 11px; background: #fee2e2; color: #991b1b; padding: 3px 8px; border-radius: 4px;">Wajib Dilengkapi</span>
                    </div>

                    {{-- Row 1: NRP & Nama Karyawan --}}
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">NRP <span style="color:#ef4444;">*</span></label>
                            <input type="text" name="nik" id="manual-input-nik" class="form-control" placeholder="Contoh: 012349" required maxlength="50">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nama Karyawan <span style="color:#ef4444;">*</span></label>
                            <input type="text" name="name" id="manual-input-name" class="form-control" placeholder="Contoh: Budi Santoso" required>
                        </div>
                    </div>

                    {{-- Row 2: Jabatan & Departemen --}}
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Jabatan / Posisi <span style="color:#ef4444;">*</span></label>
                            <select name="position" id="manual-input-position" class="form-control" required>
                                <option value="">-- Pilih Jabatan / Posisi --</option>
                                @foreach(\App\Services\TalentCalculatorService::getPositionStandards() as $pos)
                                    <option value="{{ $pos }}">{{ $pos }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Departemen <span style="color:#ef4444;">*</span></label>
                            <input type="text" name="department" id="manual-input-dept" class="form-control" placeholder="Contoh: Manufacturing Engineering" required>
                        </div>
                    </div>

                    {{-- Row 3: Seksi & Usia --}}
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Seksi / Unit Kerja</label>
                            <input type="text" name="section" id="manual-input-section" class="form-control" placeholder="Contoh: Process Engineering">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Usia <span style="color:#ef4444;">*</span></label>
                            <input type="number" name="age" id="manual-input-age" class="form-control" placeholder="36" min="18" max="65" required>
                        </div>
                    </div>

                    {{-- Row 4: Masa Kerja & Pendidikan --}}
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Masa Kerja (Tahun) <span style="color:#ef4444;">*</span></label>
                            <input type="number" name="tenure_years" id="manual-input-tenure" class="form-control" placeholder="6" min="0" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Pendidikan</label>
                            <input type="text" name="education" class="form-control" placeholder="Contoh: S1 Teknik Mesin">
                        </div>
                    </div>

                    {{-- Row 5: Job Class & Grade --}}
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Job Class <span style="color:#ef4444;">*</span></label>
                            <select name="current_job_class" id="add-emp-jobclass" class="form-control select-jobclass" required>
                                <option value="">-- Pilih Job Class --</option>
                                @foreach(\App\Services\TalentCalculatorService::getJobClassList() as $kj)
                                    <option value="{{ $kj }}">{{ $kj }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Grade Saat Ini <span style="color:#ef4444;">*</span></label>
                            <select name="current_grade" id="add-emp-grade" class="form-control select-grade" required>
                                <option value="">-- Pilih Grade --</option>
                            </select>
                        </div>
                    </div>

                    {{-- Row 6: Grade Sejak & Jabatan Sejak --}}
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Grade Sejak</label>
                            <div style="display: flex; gap: 8px;">
                                <select id="add-emp-grade-month" class="form-control" style="flex: 1.2;">
                                    <option value="">-- Bulan --</option>
                                    @foreach(['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] as $m)
                                        <option value="{{ $m }}">{{ $m }}</option>
                                    @endforeach
                                </select>
                                <select id="add-emp-grade-year" class="form-control" style="flex: 1;">
                                    <option value="">-- Tahun --</option>
                                    @for($y = (int)date('Y') + 5; $y >= 1990; $y--)
                                        <option value="{{ $y }}">{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <input type="hidden" id="add-emp-grade-since" name="grade_since" value="">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Jabatan Sejak</label>
                            <div style="display: flex; gap: 8px;">
                                <select id="add-emp-pos-month" class="form-control" style="flex: 1.2;">
                                    <option value="">-- Bulan --</option>
                                    @foreach(['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] as $m)
                                        <option value="{{ $m }}">{{ $m }}</option>
                                    @endforeach
                                </select>
                                <select id="add-emp-pos-year" class="form-control" style="flex: 1;">
                                    <option value="">-- Tahun --</option>
                                    @for($y = (int)date('Y') + 5; $y >= 1990; $y--)
                                        <option value="{{ $y }}">{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <input type="hidden" id="add-emp-position-since" name="position_since" value="">
                        </div>
                    </div>

                    <div style="margin-top: 16px; text-align: right;">
                        <button type="button" class="btn btn-outline" onclick="validateProfileAndAdvance('performance')" style="color: #0b233e; border-color: #0b233e; font-weight: 700;">
                            Lanjut: Performa (C1) &rarr;
                        </button>
                    </div>
                </div>

                {{-- ======================================================== --}}
                {{-- TAB 2: DATA PERFORMA 3 TAHUN (TALENT SNAPSHOT C1)        --}}
                {{-- ======================================================== --}}
                <div id="manual-section-performance" class="manual-section" style="display: none;">
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; margin-bottom: 16px;">
                        <div style="font-size: 13px; font-weight: 700; color: #0b233e; margin-bottom: 4px;">
                            Riwayat Penilaian Kinerja 3 Tahun Terakhir (Talent Snapshot C1)
                        </div>
                        <div style="font-size: 11.5px; color: #64748b; line-height: 1.4;">
                            Data kinerja ini langsung mengkalkulasi total skor poin dan menentukan <strong>Baris HAV (R0 - R3)</strong> secara otomatis.
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Rating Tahun 2023</label>
                            <select name="perf_2023" id="perf-input-2023" class="form-control" onchange="calculateLiveBarisHav()">
                                <option value="A" selected>A (BS - 6 Poin)</option>
                                <option value="B+">B+ (5 Poin)</option>
                                <option value="B">B (4 Poin)</option>
                                <option value="C+">C+ (3 Poin)</option>
                                <option value="C">C (2 Poin)</option>
                                <option value="S">S (IST - 8 Poin)</option>
                                <option value="AS">AS (BS+ - 7 Poin)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Rating Tahun 2024</label>
                            <select name="perf_2024" id="perf-input-2024" class="form-control" onchange="calculateLiveBarisHav()">
                                <option value="A" selected>A (BS - 6 Poin)</option>
                                <option value="B+">B+ (5 Poin)</option>
                                <option value="B">B (4 Poin)</option>
                                <option value="C+">C+ (3 Poin)</option>
                                <option value="C">C (2 Poin)</option>
                                <option value="S">S (IST - 8 Poin)</option>
                                <option value="AS">AS (BS+ - 7 Poin)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Rating Tahun 2025 (Terakhir)</label>
                            <select name="perf_2025" id="perf-input-2025" class="form-control" onchange="calculateLiveBarisHav()">
                                <option value="A" selected>A (BS - 6 Poin)</option>
                                <option value="B+">B+ (5 Poin)</option>
                                <option value="B">B (4 Poin)</option>
                                <option value="C+">C+ (3 Poin)</option>
                                <option value="C">C (2 Poin)</option>
                                <option value="S">S (IST - 8 Poin)</option>
                                <option value="AS">AS (BS+ - 7 Poin)</option>
                            </select>
                        </div>
                    </div>

                    {{-- Live Calculation Card C1 --}}
                    <div style="background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border: 1px solid #86efac; border-radius: 8px; padding: 12px 16px; margin-top: 14px; display: flex; align-items: center; justify-content: space-between;">
                        <div>
                            <div style="font-size: 11px; font-weight: 700; color: #166534; text-transform: uppercase;">Kalkulasi Talent Snapshot C1</div>
                            <div style="font-size: 14px; font-weight: 800; color: #064e3b; margin-top: 2px;" id="c1-live-baris-display">
                                Baris HAV: R2 – Above Target (Total Skor: 18)
                            </div>
                        </div>
                        <span style="font-size: 11px; background: #059669; color: #fff; padding: 4px 10px; border-radius: 999px; font-weight: 700;">
                            C1 Siap Tersinkron
                        </span>
                    </div>

                    <div style="margin-top: 18px; display: flex; justify-content: space-between;">
                        <button type="button" class="btn btn-outline" onclick="switchManualTab('profile')">&larr; Kembali ke Profil</button>
                        <button type="button" class="btn btn-outline" onclick="switchManualTab('potass')" style="color: #0b233e; border-color: #0b233e; font-weight: 700;">Lanjut: POTASS (C6) &rarr;</button>
                    </div>
                </div>

                {{-- ======================================================== --}}
                {{-- TAB 3: DATA ASESMEN POTENSI (TALENT SNAPSHOT C6)         --}}
                {{-- ======================================================== --}}
                <div id="manual-section-potass" class="manual-section" style="display: none;">
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; margin-bottom: 16px;">
                        <div style="font-size: 13px; font-weight: 700; color: #0b233e; margin-bottom: 4px;">
                            8 Indikator Kompetensi Perilaku (Talent Snapshot C6)
                        </div>
                        <div style="font-size: 11.5px; color: #64748b; line-height: 1.4;">
                            Masukkan nilai skala 1.0 - 5.0 untuk masing-masing kompetensi perilaku. Sistem otomatis menghitung skor tertimbang, persentase POTASS %, dan menentukan <strong>Kolom HAV (C0 - C3)</strong>.
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px;">
                        <div class="form-group">
                            <label class="form-label" style="display:flex; justify-content:space-between;">
                                <span>Vision & Business Sense (15%)</span>
                                <span id="lbl-b1" style="font-weight:700; color:#0b233e;">4.0</span>
                            </label>
                            <input type="number" name="b1_vision_business" id="input-b1" class="form-control potass-input" min="1.0" max="5.0" step="0.1" value="4.0" oninput="calculateLivePotass()">
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="display:flex; justify-content:space-between;">
                                <span>Customer Focus (15%)</span>
                                <span id="lbl-b2" style="font-weight:700; color:#0b233e;">4.0</span>
                            </label>
                            <input type="number" name="b2_customer_focus" id="input-b2" class="form-control potass-input" min="1.0" max="5.0" step="0.1" value="4.0" oninput="calculateLivePotass()">
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="display:flex; justify-content:space-between;">
                                <span>Interpersonal Skill (10%)</span>
                                <span id="lbl-b3" style="font-weight:700; color:#0b233e;">4.0</span>
                            </label>
                            <input type="number" name="b3_interpersonal_skill" id="input-b3" class="form-control potass-input" min="1.0" max="5.0" step="0.1" value="4.0" oninput="calculateLivePotass()">
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="display:flex; justify-content:space-between;">
                                <span>Analysis & Judgment (10%)</span>
                                <span id="lbl-b4" style="font-weight:700; color:#0b233e;">3.0</span>
                            </label>
                            <input type="number" name="b4_analysis_judgment" id="input-b4" class="form-control potass-input" min="1.0" max="5.0" step="0.1" value="3.0" oninput="calculateLivePotass()">
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="display:flex; justify-content:space-between;">
                                <span>Planning & Driving Action (10%)</span>
                                <span id="lbl-b5" style="font-weight:700; color:#0b233e;">3.0</span>
                            </label>
                            <input type="number" name="b5_planning_driving" id="input-b5" class="form-control potass-input" min="1.0" max="5.0" step="0.1" value="3.0" oninput="calculateLivePotass()">
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="display:flex; justify-content:space-between;">
                                <span>Leading & Motivating (15%)</span>
                                <span id="lbl-b6" style="font-weight:700; color:#0b233e;">4.0</span>
                            </label>
                            <input type="number" name="b6_leading_motivating" id="input-b6" class="form-control potass-input" min="1.0" max="5.0" step="0.1" value="4.0" oninput="calculateLivePotass()">
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="display:flex; justify-content:space-between;">
                                <span>Teamwork (10%)</span>
                                <span id="lbl-b7" style="font-weight:700; color:#0b233e;">4.0</span>
                            </label>
                            <input type="number" name="b7_teamwork" id="input-b7" class="form-control potass-input" min="1.0" max="5.0" step="0.1" value="4.0" oninput="calculateLivePotass()">
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="display:flex; justify-content:space-between;">
                                <span>Drive, Courage & Integrity (15%)</span>
                                <span id="lbl-b8" style="font-weight:700; color:#0b233e;">4.0</span>
                            </label>
                            <input type="number" name="b8_drive_courage_integrity" id="input-b8" class="form-control potass-input" min="1.0" max="5.0" step="0.1" value="4.0" oninput="calculateLivePotass()">
                        </div>
                    </div>

                    {{-- Live Calculation Card C6 --}}
                    <div style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border: 1px solid #93c5fd; border-radius: 8px; padding: 12px 16px; margin-top: 14px; display: flex; align-items: center; justify-content: space-between;">
                        <div>
                            <div style="font-size: 11px; font-weight: 700; color: #1e40af; text-transform: uppercase;">Kalkulasi Talent Snapshot C6 &rarr; C2</div>
                            <div style="font-size: 14px; font-weight: 800; color: #1e3a8a; margin-top: 2px;" id="c6-live-display">
                                Skor: 3.70 / 5.0 | POTASS: 74.0% | Kolom HAV: C3 (High)
                            </div>
                        </div>
                        <span style="font-size: 11px; background: #2563eb; color: #fff; padding: 4px 10px; border-radius: 999px; font-weight: 700;">
                            C6 Siap Tersinkron
                        </span>
                    </div>

                    <div style="margin-top: 18px; display: flex; justify-content: space-between;">
                        <button type="button" class="btn btn-outline" onclick="switchManualTab('performance')">&larr; Kembali ke Performa</button>
                        <button type="button" class="btn btn-outline" onclick="switchManualTab('risk')" style="color: #0b233e; border-color: #0b233e; font-weight: 700;">Lanjut: Flying Risk (C5) &rarr;</button>
                    </div>
                </div>

                {{-- ======================================================== --}}
                {{-- TAB 4: DATA FLYING RISK (TALENT SNAPSHOT C5)             --}}
                {{-- ======================================================== --}}
                <div id="manual-section-risk" class="manual-section" style="display: none;">
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; margin-bottom: 16px;">
                        <div style="font-size: 13px; font-weight: 700; color: #0b233e; margin-bottom: 4px;">
                            3 Faktor Risiko Turn-over (Talent Snapshot C5)
                        </div>
                        <div style="font-size: 11.5px; color: #64748b; line-height: 1.4;">
                            Pilih kondisi riil faktor pemicu retensi. Sistem menghitung skor 0 - 6 dan menentukan kategori <strong>Low Risk, Moderate Risk, atau High Risk</strong>.
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 14px;">
                        <label class="form-label">1. Career Growth Potential (Peluang Karir)</label>
                        <select name="flying_risk_career_growth" id="risk-input-growth" class="form-control" onchange="calculateLiveRisk()">
                            <option value="Clear advancement opportunities" selected>Clear advancement opportunities (0 Poin - Rendah)</option>
                            <option value="Some opportunities, but limited">Some opportunities, but limited (1 Poin - Sedang)</option>
                            <option value="No clear advancement path">No clear advancement path (2 Poin - Tinggi)</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 14px;">
                        <label class="form-label">2. Job Market Demand (Permintaan Pasar Tenaga Kerja)</label>
                        <select name="flying_risk_job_market" id="risk-input-market" class="form-control" onchange="calculateLiveRisk()">
                            <option value="Low demand">Low demand (0 Poin - Rendah)</option>
                            <option value="Moderate demand" selected>Moderate demand (1 Poin - Sedang)</option>
                            <option value="High demand for similar roles in industry">High demand for similar roles in industry (2 Poin - Tinggi)</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 14px;">
                        <label class="form-label">3. Compensation Competitiveness (Daya Saing Kompensasi)</label>
                        <select name="flying_risk_compensation" id="risk-input-comp" class="form-control" onchange="calculateLiveRisk()">
                            <option value="Above industry standard">Above industry standard (0 Poin - Rendah)</option>
                            <option value="At industry standard" selected>At industry standard (1 Poin - Sedang)</option>
                            <option value="Below industry standard">Below industry standard (2 Poin - Tinggi)</option>
                        </select>
                    </div>

                    {{-- Live Calculation Card C5 --}}
                    <div style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border: 1px solid #fcd34d; border-radius: 8px; padding: 12px 16px; margin-top: 14px; display: flex; align-items: center; justify-content: space-between;">
                        <div>
                            <div style="font-size: 11px; font-weight: 700; color: #92400e; text-transform: uppercase;">Kalkulasi Talent Snapshot C5</div>
                            <div style="font-size: 14px; font-weight: 800; color: #78350f; margin-top: 2px;" id="c5-live-display">
                                Skor Risiko: 2 / 6 &bull; Tingkat: Moderate Risk
                            </div>
                        </div>
                        <span id="c5-live-badge" style="font-size: 11px; background: #d97706; color: #fff; padding: 4px 10px; border-radius: 999px; font-weight: 700;">
                            Moderate Risk
                        </span>
                    </div>

                    <div style="margin-top: 18px; display: flex; justify-content: space-between;">
                        <button type="button" class="btn btn-outline" onclick="switchManualTab('potass')">&larr; Kembali ke POTASS</button>
                        <button type="button" class="btn btn-outline" onclick="switchManualTab('career')" style="color: #0b233e; border-color: #0b233e; font-weight: 700;">Lanjut: Arah Karir &rarr;</button>
                    </div>
                </div>

                {{-- ======================================================== --}}
                {{-- TAB 5: INFORMASI ARAH KARIR & PROYEKSI                   --}}
                {{-- ======================================================== --}}
                <div id="manual-section-career" class="manual-section" style="display: none;">
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; margin-bottom: 16px;">
                        <div style="font-size: 13px; font-weight: 700; color: #0b233e; margin-bottom: 4px;">
                            Informasi Arah Karir & Rencana Suksesi (ICP)
                        </div>
                        <div style="font-size: 11.5px; color: #64748b; line-height: 1.4;">
                            Data ini akan terhubung langsung ke halaman Profil Individu bagian <strong>Informasi Arah Karir</strong> serta modul Individual Career Plan.
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Posisi Selanjutnya (Target Suksesi)</label>
                            <input type="text" name="next_possible_position" id="career-input-nextpos" class="form-control" placeholder="Contoh: Engineering Manager">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Proyeksi Karir (Jangka Panjang)</label>
                            <input type="text" name="career_projection" id="career-input-proj" class="form-control" placeholder="Contoh: Division Head">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Kesiapan Promosi</label>
                            <select name="readiness_level" class="form-control">
                                <option value="Siap Sekarang">Siap Sekarang (Ready Now)</option>
                                <option value="Siap dalam 1-2 Tahun" selected>Siap dalam 1-2 Tahun</option>
                                <option value="Siap dalam > 2 Tahun">Siap dalam > 2 Tahun</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tahun Pensiun</label>
                            <input type="text" name="retirement_year" class="form-control" placeholder="Contoh: 2045">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Kemungkinan Departemen / Fungsi Berikutnya</label>
                            <input type="text" name="next_possible_department" class="form-control" placeholder="Contoh: Manufacturing Division">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Jalur Karir Rekomendasi</label>
                            <input type="text" name="recommended_career_path" id="career-input-path" class="form-control" placeholder="Contoh: Managerial atau Specialist" list="career-path-suggestions">
                            <datalist id="career-path-suggestions">
                                <option value="Managerial">
                                <option value="Specialist">
                                <option value="Both (Managerial & Specialist)">
                            </datalist>
                        </div>
                    </div>

                    <div style="margin-top: 18px; display: flex; justify-content: space-between;">
                        <button type="button" class="btn btn-outline" onclick="switchManualTab('risk')">&larr; Kembali ke Flying Risk</button>
                        <span style="font-size: 12px; color: #16a34a; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            Seluruh modul siap disimpan
                        </span>
                    </div>
                </div>

                {{-- Live Combined HAV 16-Box Chip Preview --}}
                <div style="margin-top: 20px; background: #0b233e; color: #fff; border-radius: 8px; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="background: rgba(255,255,255,0.15); border-radius: 6px; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="9" y1="21" x2="9" y2="9"></line></svg>
                        </div>
                        <div>
                            <div style="font-size: 11px; text-transform: uppercase; color: #93c5fd; font-weight: 700;">Simulasi Hasil HAV 16-Box:</div>
                            <div style="font-size: 13.5px; font-weight: 700;" id="manual-live-box-text">
                                Box 2 – Future Star (Baris R2 &times; Kolom C3)
                            </div>
                        </div>
                    </div>
                    <span style="background: #22c55e; color: #fff; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;" id="manual-live-tp-badge">
                        Talent Pool: YA
                    </span>
                </div>

            </div>
            <div class="modal-footer" style="padding: 14px 24px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary" style="background: #0b233e; padding: 9px 20px; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <span>Simpan Seluruh Data Karyawan</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- 2. Modal Edit Karyawan (Super Admin) --}}
<div id="modal-edit-karyawan" class="modal-backdrop">
    <div class="modal-card" style="max-width: 620px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #0b233e 0%, #1d4ed8 100%);">
            <div class="modal-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Edit Data Karyawan (Super Admin)
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>
        <form id="form-edit-karyawan" action="" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="modal-body" style="max-height: 75vh; overflow-y: auto;">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">NRP (Nomor Registrasi Pokok)</label>
                        <input type="text" id="edit-emp-nik-display" class="form-control" readonly style="background:#f1f5f9; cursor:not-allowed;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="edit-emp-name" name="name" class="form-control" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Jabatan / Posisi <span style="color:#ef4444;">*</span></label>
                        <select id="edit-emp-position" name="position" class="form-control" required>
                            <option value="">-- Pilih Jabatan / Posisi --</option>
                            @foreach(\App\Services\TalentCalculatorService::getPositionStandards() as $pos)
                                <option value="{{ $pos }}">{{ $pos }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Departemen <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="edit-emp-department" name="department" class="form-control" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Seksi / Unit Kerja</label>
                        <input type="text" id="edit-emp-section" name="section" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pendidikan Terakhir <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="edit-emp-education" name="education" class="form-control" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Usia (Tahun) <span style="color:#ef4444;">*</span></label>
                        <input type="number" id="edit-emp-age" name="age" class="form-control" min="18" max="65" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Masa Kerja (Tahun) <span style="color:#ef4444;">*</span></label>
                        <input type="number" id="edit-emp-tenure" name="tenure_years" class="form-control" min="0" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Job Class Saat Ini <span style="color:#ef4444;">*</span></label>
                        <select id="edit-emp-jobclass" name="current_job_class" class="form-control select-jobclass" required>
                            <option value="">-- Pilih Job Class --</option>
                            @foreach(\App\Services\TalentCalculatorService::getJobClassList() as $kj)
                                <option value="{{ $kj }}">{{ $kj }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Grade Saat Ini <span style="color:#ef4444;">*</span></label>
                        <select id="edit-emp-grade" name="current_grade" class="form-control select-grade" required>
                            <option value="">-- Pilih Grade --</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Grade Sejak</label>
                        <div style="display: flex; gap: 8px;">
                            <select id="edit-emp-grade-month" class="form-control" style="flex: 1.2;">
                                <option value="">-- Pilih Bulan --</option>
                                @foreach(['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] as $m)
                                    <option value="{{ $m }}">{{ $m }}</option>
                                @endforeach
                            </select>
                            <select id="edit-emp-grade-year" class="form-control" style="flex: 1;">
                                <option value="">-- Pilih Tahun --</option>
                                @for($y = (int)date('Y') + 5; $y >= 1990; $y--)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                        <input type="hidden" id="edit-emp-grade-since" name="grade_since" value="">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Menjabat Sejak</label>
                        <div style="display: flex; gap: 8px;">
                            <select id="edit-emp-pos-month" class="form-control" style="flex: 1.2;">
                                <option value="">-- Pilih Bulan --</option>
                                @foreach(['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] as $m)
                                    <option value="{{ $m }}">{{ $m }}</option>
                                @endforeach
                            </select>
                            <select id="edit-emp-pos-year" class="form-control" style="flex: 1;">
                                <option value="">-- Pilih Tahun --</option>
                                @for($y = (int)date('Y') + 5; $y >= 1990; $y--)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                        <input type="hidden" id="edit-emp-position-since" name="position_since" value="">
                    </div>
                </div>

                <div class="form-group" style="margin-top: 10px; padding: 12px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 6px;">
                    <label class="form-label" style="font-weight: 700; margin-bottom: 4px;">
                        Ganti Foto Profil Karyawan <span style="font-size: 11px; color: #64748b; font-weight: normal;">(Opsional)</span>
                    </label>
                    <input type="file" name="avatar_file" class="form-control" accept="image/jpeg,image/png,image/webp,image/jpg" id="input-edit-avatar" onchange="previewEditAvatar(this)">
                    <input type="hidden" name="cropped_avatar" id="edit-avatar-cropped-input" value="">
                    <div id="preview-edit-avatar-container" style="display: none; margin-top: 8px; align-items: center; gap: 10px;">
                        <img id="preview-edit-avatar-img" src="" style="width: 44px; height: 44px; border-radius: 50%; object-fit: cover; border: 2px solid #2563eb;">
                        <span style="font-size: 11.5px; color: #16a34a; font-weight: 600;">Foto baru siap digunakan</span>
                    </div>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Perbarui Data Karyawan</button>
            </div>
        </form>
    </div>
</div>

{{-- 3. Modal Hapus Karyawan (Super Admin) --}}
<div id="modal-hapus-karyawan" class="modal-backdrop">
    <div class="modal-card" style="max-width: 480px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #991b1b 0%, #dc2626 100%);">
            <div class="modal-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                Konfirmasi Hapus Karyawan
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>
        <form id="form-hapus-karyawan" action="" method="POST">
            @csrf
            @method('DELETE')
            <div class="modal-body">
                <div style="display:flex; gap:16px; align-items:flex-start;">
                    <div style="background:#fee2e2; color:#dc2626; width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                    </div>
                    <div>
                        <div style="font-weight:700; font-size:14px; color:#0f172a; margin-bottom:6px;">Hapus Data Karyawan?</div>
                        <p style="font-size:12.5px; color:#475569; line-height:1.5;">
                            Anda akan menghapus data karyawan <strong id="hapus-emp-name" style="color:#0f172a;"></strong> (NRP: <span id="hapus-emp-nik" style="font-family:monospace; font-weight:700;"></span>) beserta seluruh riwayat karir, asesmen, dan data talentanya.
                        </p>
                        <p style="font-size:11.5px; color:#ef4444; margin-top:8px; font-weight:600;">
                            Perhatian: Tindakan ini tidak dapat dibatalkan.
                        </p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary" style="background:#dc2626; border-color:#dc2626;">Hapus Permanen</button>
            </div>
        </form>
    </div>
</div>

{{-- 4. Modal Impor Data Karyawan dari Excel (Super Admin) - Dengan Review / Pratinjau Interaktif --}}
<div id="modal-import-excel" class="modal-backdrop">
    <div class="modal-card" style="max-width: 860px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #064e3b 0%, #059669 100%);">
            <div class="modal-title" style="display:flex; align-items:center; gap:8px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line><line x1="10" y1="9" x2="8" y2="9"></line></svg>
                <span>Import Excel - Upload Talent Data (Super Admin)</span>
            </div>
            <button type="button" class="modal-close-btn" data-modal-close>&times;</button>
        </div>

        {{-- SCREEN 1: Upload Form & Sheet Mode Selection --}}
        <div id="import-screen-upload" style="display: block;">
            <div class="modal-body" style="max-height: 75vh; overflow-y: auto; padding: 20px 24px;">

                {{-- Template Download Callout Card --}}
                <div style="background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border: 1px solid #86efac; border-radius: 8px; padding: 14px 16px; margin-bottom: 18px; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: flex-start; gap: 10px; flex: 1; min-width: 250px;">
                        <div style="background: #059669; color: #fff; width: 34px; height: 34px; border-radius: 6px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                        </div>
                        <div>
                            <div style="font-weight: 700; color: #064e3b; font-size: 13px;">Official Excel Template (14-Sheet Talent Workbook)</div>
                            <div style="font-size: 11.5px; color: #166534; margin-top: 2px;">
                                Includes: <strong>Profile (Mandatory First)</strong>, <strong>CareerHistory</strong>, <strong>Performance</strong>, <strong>Potass</strong>, <strong>Strength</strong>, <strong>Flyingrisk</strong>, <strong>CareerProjection</strong>, <strong>JobClassPlan</strong>, <strong>SuccessionStatus</strong>, <strong>DevelopmentGap</strong>, <strong>IDPManagerial</strong>, <strong>IDPTechnical</strong>, <strong>DevelopmentReview</strong>, <strong>TrainingHistory</strong>, <strong>Certifications</strong>.
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('karyawan.excel.template') }}" class="btn btn-outline" style="background: #ffffff; color: #059669; border-color: #059669; font-weight: 700; padding: 7px 14px; font-size: 12px; display: inline-flex; align-items: center; gap: 6px; text-decoration: none;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                        Download Official Template (.xlsx)
                    </a>
                </div>

                {{-- Mode Pilihan: Multi-sheet vs Sheet Tunggal --}}
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; margin-bottom: 18px;">
                    <div style="font-size: 12.5px; font-weight: 700; color: #0f172a; margin-bottom: 8px;">
                        Select Target Sheet to Import:
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 12.5px; color: #1e293b; font-weight: 600;">
                            <input type="radio" name="import_target_sheet_radio" value="all" checked onchange="toggleTargetSheetSelect(this.value)" style="accent-color: #059669;">
                            <span>Import All Sheets in One Excel File (Multi-Sheet Workbook)</span>
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 12.5px; color: #1e293b;">
                            <input type="radio" name="import_target_sheet_radio" value="specific" onchange="toggleTargetSheetSelect(this.value)" style="accent-color: #059669;">
                            <span id="label-specific-sheet-radio">Upload Specific Sheet (Select Sheet)</span>
                        </label>
                    </div>

                    <div id="container-specific-sheet" style="display: none; margin-top: 10px; padding-left: 24px;">
                        <select id="select-target-sheet-name" class="form-control" style="max-width: 420px; font-size: 12px;">
                            <option value="Profile">Sheet Profile (Employee Master Data - Mandatory First)</option>
                            <option value="CareerHistory">Sheet CareerHistory (Career History)</option>
                            <option value="Performance">Sheet Performance (Performance Appraisal C1)</option>
                            <option value="Potass">Sheet Potass (Potential Assessment C6)</option>
                            <option value="strength">Sheet Strength (Kekuatan Utama C4)</option>
                            <option value="Flyingrisk">Sheet Flyingrisk (Turnover Risk C5)</option>
                            <option value="CareerProjection">Sheet CareerProjection (Career Direction &amp; Projection)</option>
                            <option value="JobClassPlan">Sheet JobClassPlan (Job Class &amp; Grade Plan - ICP)</option>
                            <option value="SuccessionStatus">Sheet SuccessionStatus (Succession Status &amp; Target Position)</option>
                            <option value="DevelopmentGap">Sheet DevelopmentGap (Competency Development Gap)</option>
                            <option value="IDPManagerial">Sheet IDPManagerial (IDP Managerial)</option>
                            <option value="IDPTechnical">Sheet IDPTechnical (IDP Technical)</option>
                            <option value="DevelopmentReview">Sheet DevelopmentReview (Development Review)</option>
                            <option value="TrainingHistory">Sheet TrainingHistory (Training History)</option>
                            <option value="Certifications">Sheet Certifications (Certifications)</option>
                        </select>
                    </div>
                </div>

                {{-- File Upload Drop Area --}}
                <div class="form-group" style="margin-bottom: 16px;">
                    <label class="form-label" style="font-weight: 700; font-size: 13px; color: #0f172a; margin-bottom: 6px;">
                        Select Excel / CSV File <span style="color: #ef4444;">*</span>
                    </label>
                    <div id="excel-drop-zone" style="border: 2px dashed #94a3b8; border-radius: 8px; padding: 26px 16px; text-align: center; background: #f8fafc; cursor: pointer; transition: all 0.2s;" onclick="document.getElementById('input-excel-file').click()">
                        <input type="file" id="input-excel-file" accept=".xlsx,.xls,.csv" style="display: none;" onchange="handleExcelFileSelected(this)">
                        
                        <div id="excel-upload-prompt">
                            <div style="background: #e2e8f0; width: 48px; height: 48px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: #475569; margin-bottom: 10px;">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                            </div>
                            <div style="font-weight: 700; font-size: 13.5px; color: #1e293b;">
                                Click to choose an Excel file or drag and drop here
                            </div>
                            <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">
                                File will be analyzed for <strong>data preview &amp; review</strong> before saving
                            </div>
                        </div>

                        {{-- Loading spinner state --}}
                        <div id="excel-preview-loading" style="display: none; align-items: center; justify-content: center; flex-direction: column; gap: 10px;">
                            <div style="width: 32px; height: 32px; border: 3px solid #cbd5e1; border-top-color: #059669; border-radius: 50%; animation: spin 0.8s linear infinite;"></div>
                            <div style="font-weight: 700; color: #064e3b; font-size: 13px;">Reading and verifying Excel file...</div>
                            <div style="font-size: 11.5px; color: #64748b;">Preparing preview of employees, NRP, and talent calculations</div>
                        </div>
                    </div>
                </div>

                {{-- Option: Update or Skip Existing NRP --}}
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 14px; margin-bottom: 14px;">
                    <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer; user-select: none;">
                        <input type="checkbox" id="input-update-existing" value="1" checked style="width: 17px; height: 17px; margin-top: 2px; accent-color: #059669;">
                        <div>
                            <span style="font-weight: 700; font-size: 12.5px; color: #0f172a;">Update existing records if NRP already exists (Upsert)</span>
                            <p style="font-size: 11px; color: #64748b; margin-top: 2px; line-height: 1.4;">
                                When checked, employees with matching NRP will be updated with data from Excel.
                            </p>
                        </div>
                    </label>
                </div>

            </div>
            <div class="modal-footer" style="padding: 14px 24px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end;">
                <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
            </div>
        </div>

        {{-- SCREEN 2: Pratinjau & Review Data Sebelum Impor --}}
        <div id="import-screen-review" style="display: none;">
            <div class="modal-body" style="max-height: 75vh; overflow-y: auto; padding: 20px 24px;">

                {{-- Summary Header Card --}}
                <div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; padding: 14px 18px; margin-bottom: 18px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            <span id="review-file-name" style="font-weight: 800; color: #064e3b; font-size: 14px;">Data.xlsx</span>
                            <span id="review-file-size" style="font-size: 11px; color: #64748b;">(35.2 KB)</span>
                        </div>
                        <div style="display: flex; gap: 8px; margin-top: 8px; flex-wrap: wrap;">
                            <span id="badge-total-sheets" style="background: #059669; color: #fff; font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 4px;">5 Sheet</span>
                            <span id="badge-total-nrp" style="background: #0b233e; color: #fff; font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 4px;">60 Karyawan</span>
                            <span id="badge-new-nrp" style="background: #dcfce7; color: #166534; font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 4px; border: 1px solid #86efac;">60 NRP Baru</span>
                            <span id="badge-exist-nrp" style="background: #f1f5f9; color: #475569; font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 4px;">0 Pembaruan</span>
                        </div>
                    </div>
                    <button type="button" onclick="backToUploadScreen()" class="btn btn-outline" style="font-size: 12px; padding: 6px 12px; font-weight: 700; background: #fff;">
                        &larr; Ganti File
                    </button>
                </div>

                {{-- Notice transformasi otomatis --}}
                <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 6px; padding: 10px 14px; margin-bottom: 16px; font-size: 12px; color: #1e40af; display: flex; align-items: center; gap: 8px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                    <span><strong>Review Data Mentah:</strong> Data yang diunggah akan otomatis disesuaikan sistem: <strong>Performa</strong> masuk ke C1, <strong>Potass</strong> masuk ke C6 (menghitung HAV 16-Box &amp; Talent Pool otomatis), <strong>Flying Risk</strong> masuk ke C5, dan <strong>Proyeksi Karir</strong> masuk ke Informasi Arah Karir.</span>
                </div>

                {{-- Sheet Navigation Pills --}}
                <div id="review-sheet-pills" style="display: flex; gap: 6px; border-bottom: 2px solid #e2e8f0; margin-bottom: 14px; overflow-x: auto; padding-bottom: 4px;">
                    {{-- Generated via JS --}}
                </div>

                {{-- Active Sheet Preview Table --}}
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #fff;">
                    <div style="padding: 10px 14px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                        <span id="review-active-sheet-title" style="font-weight: 700; font-size: 12.5px; color: #0b233e;">Pratinjau Data Sheet</span>
                        <span id="review-active-sheet-count" style="font-size: 11.5px; color: #64748b;">Menampilkan 8 baris teratas</span>
                    </div>
                    <div style="max-height: 280px; overflow-y: auto;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 12px; text-align: left;">
                            <thead style="background: #f1f5f9; position: sticky; top: 0; z-index: 1;">
                                <tr id="review-table-head">
                                    {{-- Headers generated dynamically --}}
                                </tr>
                            </thead>
                            <tbody id="review-table-body">
                                {{-- Rows generated dynamically --}}
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Progress Bar during Import --}}
                <div id="import-progress-container" style="display: none; margin-top: 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 12px; font-weight: 700; color: #064e3b;">
                        <span>Sedang memproses impor dan menghitung talenta...</span>
                        <span id="import-progress-pct">Menyimpan data...</span>
                    </div>
                    <div style="width: 100%; background: #e2e8f0; border-radius: 999px; height: 8px; overflow: hidden;">
                        <div style="width: 80%; background: #059669; height: 100%; animation: pulse 1s infinite alternate;"></div>
                    </div>
                </div>

            </div>

            <div class="modal-footer" style="padding: 14px 24px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <button type="button" class="btn btn-outline" onclick="backToUploadScreen()">Kembali / Batal</button>
                <button type="button" id="btn-confirm-import" onclick="executeFinalImport()" class="btn btn-primary" style="background: #059669; border-color: #059669; font-weight: 700; display: flex; align-items: center; gap: 8px; padding: 9px 20px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <span>Konfirmasi &amp; Proses Impor</span>
                </button>
            </div>
        </div>

    </div>
</div>

<style>
@keyframes spin {
    to { transform: rotate(360deg); }
}
@keyframes pulse {
    from { opacity: 0.6; }
    to { opacity: 1; }
}
.manual-tab-btn {
    transition: all 0.2s ease;
}
.manual-tab-btn:hover {
    color: #0b233e !important;
}
</style>

<script>
// ========================================================
// 1. LOGIKA MODAL TAMBAH MANUAL (MODULAR & PROFILE-FIRST)
// ========================================================

function switchManualTab(tabKey) {
    const tabs = ['profile', 'performance', 'potass', 'risk', 'career'];
    
    // Validasi ketat: Profil Wajib diisi pertama sebelum modul lain bisa diakses
    if (tabKey !== 'profile') {
        const nik = document.getElementById('manual-input-nik')?.value.trim();
        const name = document.getElementById('manual-input-name')?.value.trim();
        const pos = document.getElementById('manual-input-position')?.value.trim();
        const dept = document.getElementById('manual-input-dept')?.value.trim();
        const jc = document.getElementById('add-emp-jobclass')?.value.trim();
        const gr = document.getElementById('add-emp-grade')?.value.trim();

        if (!nik || !name || !pos || !dept || !jc || !gr) {
            const alertBox = document.getElementById('manual-profile-guard-alert');
            if (alertBox) {
                alertBox.style.display = 'flex';
                alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            return;
        }
    }

    const alertBox = document.getElementById('manual-profile-guard-alert');
    if (alertBox) alertBox.style.display = 'none';

    tabs.forEach(t => {
        const sec = document.getElementById('manual-section-' + t);
        const btn = document.getElementById('tab-btn-' + t);
        if (sec) sec.style.display = (t === tabKey ? 'block' : 'none');
        if (btn) {
            if (t === tabKey) {
                btn.style.color = '#0b233e';
                btn.style.borderBottom = '3px solid #0b233e';
                btn.style.fontWeight = '700';
            } else {
                btn.style.color = '#64748b';
                btn.style.borderBottom = '3px solid transparent';
                btn.style.fontWeight = '600';
            }
        }
    });

    calculateGlobalCombinedBox();
}

function validateProfileAndAdvance(nextTab) {
    const nik = document.getElementById('manual-input-nik')?.value.trim();
    const name = document.getElementById('manual-input-name')?.value.trim();
    const pos = document.getElementById('manual-input-position')?.value.trim();
    const dept = document.getElementById('manual-input-dept')?.value.trim();
    const age = document.getElementById('manual-input-age')?.value.trim();
    const tenure = document.getElementById('manual-input-tenure')?.value.trim();
    const jc = document.getElementById('add-emp-jobclass')?.value.trim();
    const gr = document.getElementById('add-emp-grade')?.value.trim();

    if (!nik || !name || !pos || !dept || !age || !tenure || !jc || !gr) {
        const alertBox = document.getElementById('manual-profile-guard-alert');
        if (alertBox) {
            alertBox.style.display = 'flex';
            alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        return;
    }

    // Set auto default target jabatan jika masih kosong
    const nextPosInput = document.getElementById('career-input-nextpos');
    if (nextPosInput && !nextPosInput.value) {
        nextPosInput.value = pos + ' Manager';
    }
    const projInput = document.getElementById('career-input-proj');
    if (projInput && !projInput.value) {
        projInput.value = dept + ' Division Head';
    }

    switchManualTab(nextTab);
}

// Live calculation C1 (Baris HAV)
function calculateLiveBarisHav() {
    const ratingPoints = { 'S': 8, 'AS': 7, 'A': 6, 'B+': 5, 'B': 4, 'C+': 3, 'C': 2, 'K': 1 };
    const r23 = document.getElementById('perf-input-2023')?.value || 'A';
    const r24 = document.getElementById('perf-input-2024')?.value || 'A';
    const r25 = document.getElementById('perf-input-2025')?.value || 'A';

    const pts = (ratingPoints[r23] || 6) + (ratingPoints[r24] || 6) + (ratingPoints[r25] || 6);

    let barisCode = 'R2';
    let barisLabel = 'Above Target';
    if (pts >= 21) {
        barisCode = 'R3'; barisLabel = 'Far Above Target';
    } else if (pts >= 16) {
        barisCode = 'R2'; barisLabel = 'Above Target';
    } else if (pts >= 12) {
        barisCode = 'R1'; barisLabel = 'Meet Target';
    } else {
        barisCode = 'R0'; barisLabel = 'Below Target';
    }

    const disp = document.getElementById('c1-live-baris-display');
    if (disp) {
        disp.textContent = `Baris HAV: ${barisCode} – ${barisLabel} (Total Skor: ${pts})`;
    }

    calculateGlobalCombinedBox();
    return barisCode;
}

// Live calculation C6 (POTASS Kolom HAV)
function calculateLivePotass() {
    const b1 = parseFloat(document.getElementById('input-b1')?.value) || 4.0;
    const b2 = parseFloat(document.getElementById('input-b2')?.value) || 4.0;
    const b3 = parseFloat(document.getElementById('input-b3')?.value) || 4.0;
    const b4 = parseFloat(document.getElementById('input-b4')?.value) || 3.0;
    const b5 = parseFloat(document.getElementById('input-b5')?.value) || 3.0;
    const b6 = parseFloat(document.getElementById('input-b6')?.value) || 4.0;
    const b7 = parseFloat(document.getElementById('input-b7')?.value) || 4.0;
    const b8 = parseFloat(document.getElementById('input-b8')?.value) || 4.0;

    for (let i = 1; i <= 8; i++) {
        const v = parseFloat(document.getElementById('input-b' + i)?.value) || 4.0;
        const lbl = document.getElementById('lbl-b' + i);
        if (lbl) lbl.textContent = v.toFixed(1);
    }

    const weighted = (b1 * 0.15) + (b2 * 0.15) + (b3 * 0.10) + (b4 * 0.10) +
                     (b5 * 0.10) + (b6 * 0.15) + (b7 * 0.10) + (b8 * 0.15);
    const pct = (weighted / 5.0) * 100.0;

    let kolom = 'C3';
    let cat = 'High';
    if (pct >= 71.0) {
        kolom = 'C3'; cat = 'High (≥ 71%)';
    } else if (pct >= 61.0) {
        kolom = 'C2'; cat = 'Average (61% - 70%)';
    } else if (pct >= 50.0) {
        kolom = 'C1'; cat = 'Average (50% - 60%)';
    } else {
        kolom = 'C0'; cat = 'Below Average (< 50%)';
    }

    const disp = document.getElementById('c6-live-display');
    if (disp) {
        disp.textContent = `Skor: ${weighted.toFixed(2)} / 5.0 | POTASS: ${pct.toFixed(1)}% | Kolom HAV: ${kolom} (${cat})`;
    }

    calculateGlobalCombinedBox();
    return kolom;
}

// Live calculation C5 (Flying Risk)
function calculateLiveRisk() {
    const gVal = document.getElementById('risk-input-growth')?.value || '';
    const mVal = document.getElementById('risk-input-market')?.value || '';
    const cVal = document.getElementById('risk-input-comp')?.value || '';

    let gPts = gVal === 'No clear advancement path' ? 2 : (gVal === 'Some opportunities, but limited' ? 1 : 0);
    let mPts = mVal === 'High demand for similar roles in industry' ? 2 : (mVal === 'Moderate demand' ? 1 : 0);
    let cPts = cVal === 'Below industry standard' ? 2 : (cVal === 'At industry standard' ? 1 : 0);

    const total = gPts + mPts + cPts;
    let lvl = 'Moderate Risk';
    let bg = '#d97706';

    if (total <= 2) {
        lvl = 'Low Risk'; bg = '#16a34a';
    } else if (total <= 4) {
        lvl = 'Moderate Risk'; bg = '#d97706';
    } else {
        lvl = 'High Risk'; bg = '#dc2626';
    }

    const disp = document.getElementById('c5-live-display');
    const badge = document.getElementById('c5-live-badge');
    if (disp) disp.textContent = `Skor Risiko: ${total} / 6 • Tingkat: ${lvl}`;
    if (badge) {
        badge.textContent = lvl;
        badge.style.background = bg;
    }
}

// Live combined HAV 16-Box
function calculateGlobalCombinedBox() {
    const baris = calculateLiveBarisHav();
    const kolom = calculateLivePotass();

    const boxMatrix = {
        'R3': { 'C3': { b: 1, n: 'STAR', tp: 'YA' }, 'C2': { b: 3, n: 'Future Star', tp: 'YA' }, 'C1': { b: 7, n: 'Top Performers', tp: 'YA' }, 'C0': { b: 13, n: 'Maximal Contributor', tp: 'TIDAK' } },
        'R2': { 'C3': { b: 2, n: 'Future Star', tp: 'YA' }, 'C2': { b: 4, n: 'Potential Candidate', tp: 'YA' }, 'C1': { b: 8, n: 'Strong Performers', tp: 'YA' }, 'C0': { b: 14, n: 'Contributor', tp: 'TIDAK' } },
        'R1': { 'C3': { b: 5, n: 'Raw Diamond', tp: 'YA' }, 'C2': { b: 6, n: 'Candidate', tp: 'YA' }, 'C1': { b: 9, n: 'Career Person', tp: 'YA' }, 'C0': { b: 15, n: 'Minimal Contributor', tp: 'TIDAK' } },
        'R0': { 'C3': { b: 10, n: 'Most Unfit Employee', tp: 'TIDAK' }, 'C2': { b: 11, n: 'Unfit Employee', tp: 'TIDAK' }, 'C1': { b: 12, n: 'Problem Employee', tp: 'TIDAK' }, 'C0': { b: 16, n: 'Deadwood', tp: 'TIDAK' } },
    };

    const cell = boxMatrix[baris]?.[kolom] || { b: 15, n: 'Minimal Contributor', tp: 'TIDAK' };

    const txt = document.getElementById('manual-live-box-text');
    const tpBadge = document.getElementById('manual-live-tp-badge');
    if (txt) {
        txt.textContent = `Box ${cell.b} – ${cell.n} (Baris ${baris} × Kolom ${kolom})`;
    }
    if (tpBadge) {
        tpBadge.textContent = 'Talent Pool: ' + cell.tp;
        tpBadge.style.background = cell.tp === 'YA' ? '#22c55e' : '#64748b';
    }
}


// ========================================================
// 2. LOGIKA MODAL IMPORT EXCEL (PREVIEW & REVIEW SEBELUM IMPOR)
// ========================================================

let currentPreviewData = null;
let currentActiveSheetIndex = 0;

function toggleTargetSheetSelect(val) {
    const c = document.getElementById('container-specific-sheet');
    if (c) c.style.display = (val === 'specific' ? 'block' : 'none');
}

function handleExcelFileSelected(input) {
    if (!input.files || !input.files[0]) return;

    if (typeof openModal === 'function') {
        openModal('modal-import-excel');
    }

    const file = input.files[0];
    const isSpecific = document.querySelector('input[name="import_target_sheet_radio"]:checked')?.value === 'specific';
    const targetSheet = isSpecific ? document.getElementById('select-target-sheet-name')?.value : 'all';

    // Tampilkan loading spinner
    document.getElementById('excel-upload-prompt').style.display = 'none';
    document.getElementById('excel-preview-loading').style.display = 'flex';
    document.getElementById('excel-drop-zone').style.borderColor = '#059669';
    document.getElementById('excel-drop-zone').style.background = '#f0fdf4';

    const formData = new FormData();
    formData.append('excel_file', file);
    formData.append('target_sheet', targetSheet);
    formData.append('_token', '{{ csrf_token() }}');

    fetch('{{ route("karyawan.excel.preview") }}', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        document.getElementById('excel-upload-prompt').style.display = 'block';
        document.getElementById('excel-preview-loading').style.display = 'none';

        if (!data.success) {
            alert('Gagal membaca file Excel: ' + (data.message || 'Format tidak didukung'));
            input.value = '';
            return;
        }

        currentPreviewData = data;
        renderReviewScreen(data);
    })
    .catch(err => {
        document.getElementById('excel-upload-prompt').style.display = 'block';
        document.getElementById('excel-preview-loading').style.display = 'none';
        alert('Terjadi kesalahan saat memproses pratinjau: ' + err.message);
        input.value = '';
    });
}

function renderReviewScreen(data) {
    document.getElementById('import-screen-upload').style.display = 'none';
    document.getElementById('import-screen-review').style.display = 'block';

    document.getElementById('review-file-name').textContent = data.filename;
    document.getElementById('review-file-size').textContent = `(${data.filesize})`;

    document.getElementById('badge-total-sheets').textContent = `${data.total_sheets} Sheet`;
    document.getElementById('badge-total-nrp').textContent = `${data.unique_nrp_count} Karyawan`;
    document.getElementById('badge-new-nrp').textContent = `${data.new_nrp_count} NRP Baru`;
    document.getElementById('badge-exist-nrp').textContent = `${data.existing_nrp_count} Pembaruan`;

    // Render sheet pills
    const pillsContainer = document.getElementById('review-sheet-pills');
    pillsContainer.innerHTML = '';

    data.sheets.forEach((sh, idx) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-outline';
        btn.style.cssText = `font-size: 12px; padding: 6px 12px; font-weight: 700; white-space: nowrap; ${idx === 0 ? 'background: #064e3b; color: #fff; border-color: #064e3b;' : 'background: #fff; color: #334155;'}`;
        btn.textContent = `${sh.name} (${sh.total_rows} Data)`;
        btn.onclick = () => selectReviewSheetTab(idx);
        pillsContainer.appendChild(btn);
    });

    selectReviewSheetTab(0);
}

function selectReviewSheetTab(idx) {
    if (!currentPreviewData || !currentPreviewData.sheets[idx]) return;

    currentActiveSheetIndex = idx;
    const sh = currentPreviewData.sheets[idx];

    // Update pill buttons style
    const pillButtons = document.getElementById('review-sheet-pills').children;
    for (let i = 0; i < pillButtons.length; i++) {
        if (i === idx) {
            pillButtons[i].style.background = '#064e3b';
            pillButtons[i].style.color = '#fff';
            pillButtons[i].style.borderColor = '#064e3b';
        } else {
            pillButtons[i].style.background = '#fff';
            pillButtons[i].style.color = '#334155';
            pillButtons[i].style.borderColor = '#cbd5e1';
        }
    }

    document.getElementById('review-active-sheet-title').textContent = `${sh.title} (${sh.name})`;
    document.getElementById('review-active-sheet-count').textContent = `Total: ${sh.total_rows} baris data • Pratinjau ${sh.sample_rows.length} sampel`;

    // Render Table Header
    const thead = document.getElementById('review-table-head');
    thead.innerHTML = `
        <th style="padding: 8px 12px; border-bottom: 2px solid #cbd5e1; width: 40px;">NO</th>
        <th style="padding: 8px 12px; border-bottom: 2px solid #cbd5e1; width: 90px;">NRP</th>
        <th style="padding: 8px 12px; border-bottom: 2px solid #cbd5e1;">Nama Karyawan</th>
        <th style="padding: 8px 12px; border-bottom: 2px solid #cbd5e1; width: 90px;">Status</th>
        <th style="padding: 8px 12px; border-bottom: 2px solid #cbd5e1;">Transformasi & Kalkulasi Dashboard</th>
    `;

    // Render Table Body
    const tbody = document.getElementById('review-table-body');
    tbody.innerHTML = '';

    if (sh.sample_rows.length === 0) {
        tbody.innerHTML = `<tr><td colspan="5" style="padding: 20px; text-align: center; color: #64748b;">Tidak ada data baris yang terdeteksi di sheet ini.</td></tr>`;
        return;
    }

    sh.sample_rows.forEach((r, rIdx) => {
        const tr = document.createElement('tr');
        tr.style.borderBottom = '1px solid #f1f5f9';
        if (rIdx % 2 === 1) tr.style.background = '#fafafa';

        const statusBadge = r.is_existing 
            ? `<span style="background: #e0f2fe; color: #0369a1; padding: 2px 6px; border-radius: 4px; font-size: 10.5px; font-weight: 700;">Update</span>`
            : `<span style="background: #dcfce7; color: #15803d; padding: 2px 6px; border-radius: 4px; font-size: 10.5px; font-weight: 700;">Baru</span>`;

        tr.innerHTML = `
            <td style="padding: 8px 12px; color: #64748b;">${rIdx + 1}</td>
            <td style="padding: 8px 12px; font-family: monospace; font-weight: 700; color: #0b233e;">${r.nrp}</td>
            <td style="padding: 8px 12px; font-weight: 600; color: #1e293b;">${r.name || '-'}</td>
            <td style="padding: 8px 12px;">${statusBadge}</td>
            <td style="padding: 8px 12px;">
                <span style="background: #f1f5f9; color: #0f172a; border: 1px solid #e2e8f0; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 600;">
                    ${r.preview_badge || 'Tervalidasi'}
                </span>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function backToUploadScreen() {
    document.getElementById('import-screen-upload').style.display = 'block';
    document.getElementById('import-screen-review').style.display = 'none';
    const input = document.getElementById('input-excel-file');
    if (input) input.value = '';
    currentPreviewData = null;
}

function executeFinalImport() {
    if (!currentPreviewData || !currentPreviewData.temp_file_id) {
        alert('File pratinjau tidak valid. Silakan pilih kembali file Anda.');
        return;
    }

    const btn = document.getElementById('btn-confirm-import');
    const progress = document.getElementById('import-progress-container');
    btn.disabled = true;
    btn.style.opacity = '0.7';
    if (progress) progress.style.display = 'block';

    const isSpecific = document.querySelector('input[name="import_target_sheet_radio"]:checked')?.value === 'specific';
    const targetSheet = isSpecific ? document.getElementById('select-target-sheet-name')?.value : 'all';
    const updateExisting = document.getElementById('input-update-existing')?.checked ? 1 : 0;

    const payload = new FormData();
    payload.append('temp_file_id', currentPreviewData.temp_file_id);
    payload.append('target_sheet', targetSheet);
    payload.append('update_existing', updateExisting);
    payload.append('_token', '{{ csrf_token() }}');

    fetch('{{ route("karyawan.excel.import") }}', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: payload
    })
    .then(res => res.json())
    .then(res => {
        if (!res.success) {
            alert('Gagal mengimpor data: ' + (res.message || 'Terjadi kesalahan sistem.'));
            btn.disabled = false;
            btn.style.opacity = '1';
            if (progress) progress.style.display = 'none';
            return;
        }

        // Tampilkan pesan sukses dan reload halaman
        alert(res.message);
        window.location.reload();
    })
    .catch(err => {
        alert('Terjadi kesalahan saat memproses impor: ' + err.message);
        btn.disabled = false;
        btn.style.opacity = '1';
        if (progress) progress.style.display = 'none';
    });
}

// Inisialisasi Drag & Drop Event Listeners
document.addEventListener('DOMContentLoaded', () => {
    const dropZone = document.getElementById('excel-drop-zone');
    const fileInput = document.getElementById('input-excel-file');

    if (dropZone && fileInput) {
        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropZone.style.borderColor = '#059669';
                dropZone.style.background = '#dcfce7';
                dropZone.style.transform = 'scale(1.01)';
            }, false);
        });

        ['dragleave', 'dragend'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropZone.style.borderColor = '#94a3b8';
                dropZone.style.background = '#f8fafc';
                dropZone.style.transform = 'scale(1)';
            }, false);
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropZone.style.borderColor = '#059669';
            dropZone.style.background = '#f0fdf4';
            dropZone.style.transform = 'scale(1)';

            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                handleExcelFileSelected(fileInput);
            }
        }, false);
    }
});
</script>
@endif
