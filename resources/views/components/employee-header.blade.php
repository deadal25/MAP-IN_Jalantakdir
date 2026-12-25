<div class="employee-header-card">
    {{-- Left: Avatar & Basic Information --}}
    <div class="emp-profile-left">
        <div class="emp-avatar-wrapper">
            <img src="{{ asset($employee->avatar ?: 'images/avatar-budi.png') }}" alt="{{ $employee->name }}" class="emp-avatar-img">
            @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->isHrAdmin()))
                <button type="button" class="btn-change-avatar" onclick="openModal('modal-ubah-foto')" title="Ubah Foto Profil (Super Admin & HR Admin)">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                        <circle cx="12" cy="13" r="4"></circle>
                    </svg>
                </button>
            @endif
        </div>

        <div class="emp-main-info">
            <div class="emp-name-row">
                <h1 class="emp-name notranslate">{{ $employee->name }}</h1>
                @if(Auth::check() && Auth::user()->isSuperAdmin())
                    <button 
                        type="button" 
                        class="btn-edit-karyawan-mini" 
                        title="Edit Data Karyawan (Super Admin)"
                        data-nik="{{ $employee->nik }}"
                        data-name="{{ $employee->name }}"
                        data-position="{{ $employee->position }}"
                        data-department="{{ $employee->department }}"
                        data-section="{{ $employee->section }}"
                        data-education="{{ $employee->education }}"
                        data-age="{{ $employee->age }}"
                        data-tenure="{{ $employee->tenure_years }}"
                        data-jobclass="{{ $employee->current_job_class }}"
                        data-grade="{{ $employee->current_grade }}"
                        data-grade-since="{{ $employee->grade_since }}"
                        data-position-since="{{ $employee->position_since }}"
                    >
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                    </button>
                @endif
            </div>
            <div class="emp-title notranslate">{{ $employee->position }}</div>
            <div class="emp-section notranslate">{{ $employee->division ?: $employee->section }}</div>

            <div class="emp-specs-row">
                <div class="spec-item spec-item-first">
                    <span class="spec-label">NRP</span>
                    <span class="spec-val notranslate">{{ $employee->nik }}</span>
                </div>
                <div class="spec-item">
                    <span class="spec-label">Usia</span>
                    <span class="spec-val">{{ $employee->age }} Tahun</span>
                </div>
                <div class="spec-item">
                    <span class="spec-label">Masa Kerja</span>
                    <span class="spec-val">{{ $employee->tenure_years }} Tahun</span>
                </div>
                <div class="spec-item spec-item-pendidikan">
                    <span class="spec-label">Pendidikan</span>
                    <span class="spec-val notranslate" title="{{ $employee->education }}">{{ $employee->education }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Center: Job Class & Tenure Info --}}
    <div class="emp-jobclass-center">
        <div>
            <div class="jobclass-title">Job Class & Grade Saat Ini</div>
            <div class="jobclass-code notranslate">{{ $employee->current_job_class }} / {{ $employee->current_grade }}</div>
            <div class="jobclass-since-block">
                <div class="jobclass-title">Sejak</div>
                <div class="jobclass-subval notranslate">{{ $employee->grade_since ?? 'April 2026' }}</div>
            </div>
        </div>
        <div class="jobclass-divider-line"></div>
        <div>
            <div class="jobclass-title">Menjabat Sejak</div>
            <div class="jobclass-code-sub notranslate">{{ $employee->position_since ?? 'April 2023' }}</div>
        </div>
    </div>

    {{-- Right: Ringkasan Profil Card --}}
    @php
        $latestPerf = method_exists($employee, 'getLatestPerformance') ? $employee->getLatestPerformance() : [];
        $perfLabel = !empty($latestPerf['label']) ? $latestPerf['label'] : 'FY26';
        $perfRating = !empty($latestPerf['rating']) && $latestPerf['rating'] !== '-' ? $latestPerf['rating'] : ($employee->performance_current ?: '-');
    @endphp
    <div class="emp-ringkasan-box notranslate" id="emp-ringkasan-box">
        <div class="ringkasan-header" onclick="toggleRingkasanMobile()" title="Click to toggle profile summary">
            <div style="display:flex; align-items:center; gap:8px;">
                <span>Profile Summary</span>
                <span class="ringkasan-mobile-chips">
                    <span class="badge-green" style="font-size:10px; padding:1px 5px;">{{ $perfRating }}</span>
                    <span class="badge-green" style="font-size:10px; padding:1px 5px;">{{ $employee->potass_current }}</span>
                </span>
            </div>
            <div class="ringkasan-expand-btn">
                <svg class="ringkasan-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </div>
        </div>
        <div class="ringkasan-content-collapsible">
            <div class="ringkasan-list">
                <div class="ringkasan-item">
                    <span class="ringkasan-label">
                        <svg width="14" height="14" viewBox="0 0 24 24" style="flex-shrink:0;">
                            <circle cx="12" cy="12" r="11" fill="#0b2545"/>
                            <path d="M12 6.5v11M6.5 12h11" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round"/>
                        </svg>
                        Latest Performance ({{ $perfLabel }})
                    </span>
                    <span class="badge-green">{{ $perfRating }}</span>
                </div>

                <div class="ringkasan-item">
                    <span class="ringkasan-label">
                        <svg width="14" height="14" viewBox="0 0 24 24" style="flex-shrink:0;">
                            <circle cx="12" cy="12" r="11" fill="#0b2545"/>
                            <path d="M12 6.5v11M6.5 12h11" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round"/>
                        </svg>
                        Latest POTASS
                    </span>
                    <span class="badge-green">{{ $employee->potass_current }}</span>
                </div>

                @php
                    $havHeader = method_exists($employee, 'getHavBoxDetails')
                        ? $employee->getHavBoxDetails()
                        : (function () use ($employee) {
                            $bNum = (int) str_replace('Box ', '', $employee->hav_box_current ?? '0');
                            $bInfo = $bNum > 0 ? \App\Services\TalentCalculatorService::getBoxInfoByNumber($bNum) : null;
                            $bCat = (!empty($employee->hav_box_category) && $employee->hav_box_category !== '-') ? $employee->hav_box_category : ($bInfo['name'] ?? '-');
                            return [
                                'box_number' => $bNum ?: '-',
                                'box_label' => $employee->hav_box_current ?? '-',
                                'category' => $bCat,
                                'talent_pool' => $employee->talent_pool_status ?? ($bInfo['talent_pool'] ?? '-'),
                                'badge_class' => ($employee->talent_pool_status ?? ($bInfo['talent_pool'] ?? '')) === 'YA' ? 'badge-green' : 'badge-blue',
                                'color' => $bInfo['color'] ?? '#e2e8f0',
                                'textColor' => $bInfo['textColor'] ?? '#1e293b',
                            ];
                        })();
                @endphp
                <div class="ringkasan-item">
                    <span class="ringkasan-label">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="#0b2545" style="flex-shrink:0;">
                            <rect x="2.5" y="2.5" width="8.5" height="8.5" rx="1.5" fill="#0b2545"/>
                            <rect x="13" y="2.5" width="8.5" height="8.5" rx="1.5" fill="#0b2545"/>
                            <rect x="2.5" y="13" width="8.5" height="8.5" rx="1.5" fill="#0b2545"/>
                            <rect x="13" y="13" width="8.5" height="8.5" rx="1.5" fill="#0b2545"/>
                        </svg>
                        HAV 16 Box
                    </span>
                    <span style="display:inline-block; width:fit-content; flex:0 0 auto; background:{{ $havHeader['color'] ?? '#e2e8f0' }}; color:{{ $havHeader['textColor'] ?? '#1e293b' }}; padding:2px 8px; border-radius:4px; font-weight:700; font-size:11.5px; line-height:1.3;">{{ $havHeader['category'] ?? $havHeader['box_label'] }}</span>
                </div>

                <div class="ringkasan-item">
                    <span class="ringkasan-label">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="#0b2545" style="flex-shrink:0;">
                            <circle cx="12" cy="8" r="5.5" fill="#0b2545"/>
                            <path d="M8.5 12.5L6 22l6-3 6 3-2.5-9.5" fill="#0b2545"/>
                        </svg>
                        Talent Pool
                    </span>
                    <span class="{{ ($havHeader['talent_pool'] ?? '') === 'YA' ? 'badge-green' : (($havHeader['talent_pool'] ?? '') === 'TIDAK' ? 'badge-red' : 'ringkasan-val') }}">{{ $havHeader['talent_pool'] }}</span>
                </div>

                <div class="ringkasan-item">
                    <span class="ringkasan-label">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="#0b2545" style="flex-shrink:0;">
                            <polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26" fill="#0b2545"/>
                        </svg>
                        Flying Risk
                    </span>
                    @php
                        $frText = strtolower((string)($employee->flying_risk_formatted ?? ''));
                        $frClass = str_contains($frText, 'high') ? 'badge-red' : ((str_contains($frText, 'moderate') || str_contains($frText, 'medium')) ? 'badge-orange' : (str_contains($frText, 'low') ? 'badge-green' : ($employee->flying_risk_badge_class ?? 'badge-blue')));
                    @endphp
                    <span class="{{ $frClass }}" style="text-transform:none !important;">
                        {{ $employee->flying_risk_formatted }}
                    </span>
                </div>

                <div class="ringkasan-item">
                    <span class="ringkasan-label">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0b2545" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                            <line x1="7" y1="17" x2="17" y2="7"/>
                            <polyline points="7 7 17 7 17 17"/>
                        </svg>
                        Next Possible Position
                    </span>
                    <span class="ringkasan-val" title="{{ $employee->next_possible_position }}">{{ $employee->next_possible_position }}</span>
                </div>

                <div class="ringkasan-item">
                    <span class="ringkasan-label">
                        <svg width="14" height="14" viewBox="0 0 24 24" style="flex-shrink:0;">
                            <path d="M7 10V7a5 5 0 0 1 10 0v3" stroke="#0b2545" stroke-width="2.6" fill="none" stroke-linecap="round"/>
                            <rect x="4" y="10" width="16" height="12" rx="2.5" fill="#0b2545"/>
                        </svg>
                        Career Peak Projection
                    </span>
                    <span class="ringkasan-val" title="{{ $employee->career_projection }}">{{ $employee->career_projection }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
