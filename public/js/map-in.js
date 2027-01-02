// MAP-IN Interactive Features & Charts

document.addEventListener('DOMContentLoaded', () => {
    // 1. Live NIK Search Autocomplete in Sidebar
    const searchInput = document.getElementById('sidebar-nik-search');
    const suggestionsBox = document.getElementById('search-suggestions');

    if (searchInput && suggestionsBox) {
        let debounceTimer;

        searchInput.addEventListener('input', (e) => {
            clearTimeout(debounceTimer);
            const query = e.target.value.trim();

            debounceTimer = setTimeout(() => {
                fetch(`/api/karyawan/search?query=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.length > 0) {
                            suggestionsBox.innerHTML = data.map(emp => `
                                <div class="search-suggestion-item" data-nik="${emp.nik}">
                                    <img src="${emp.avatar || '/images/avatar-budi.png'}" alt="${emp.name}" class="sugg-avatar">
                                    <div class="sugg-info">
                                        <div class="sugg-nik">NRP: ${emp.nik}</div>
                                        <div class="sugg-name">${emp.name}</div>
                                        <div class="sugg-dept">${emp.position}</div>
                                    </div>
                                </div>
                            `).join('');
                            suggestionsBox.style.display = 'block';

                            // Bind clicks
                            suggestionsBox.querySelectorAll('.search-suggestion-item').forEach(item => {
                                item.addEventListener('click', () => {
                                    const nik = item.getAttribute('data-nik');
                                    // Get current tab from URL if present
                                    const currentUrl = window.location.pathname;
                                    const parts = currentUrl.split('/');
                                    const tab = (parts.length >= 4) ? parts[3] : 'profil-individu';
                                    window.location.href = `/karyawan/${nik}/${tab}`;
                                });
                            });
                        } else {
                            suggestionsBox.innerHTML = `
                                <div style="padding: 10px; font-size: 11.5px; color: #64748b; text-align: center;">
                                    Tidak ditemukan karyawan dengan NRP / Nama "${query}"
                                </div>
                            `;
                            suggestionsBox.style.display = 'block';
                        }
                    })
                    .catch(() => {
                        suggestionsBox.style.display = 'none';
                    });
            }, 250);
        });

        // Close suggestion box when clicking outside
        document.addEventListener('click', (e) => {
            if (!searchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
                suggestionsBox.style.display = 'none';
            }
        });

        // Show suggestions on focus if query exists
        searchInput.addEventListener('focus', () => {
            if (searchInput.value.trim().length > 0) {
                searchInput.dispatchEvent(new Event('input'));
            }
        });
    }

    // 2. Client-side Filter for Training History Table
    const searchTrainingInput = document.getElementById('table-search-training');
    const filterYear = document.getElementById('filter-year');
    const filterCategory = document.getElementById('filter-category');
    const filterType = document.getElementById('filter-type');
    const trainingTable = document.getElementById('training-table-body');
    const trainingCountInfo = document.getElementById('training-table-count-info');

    if (trainingTable && (searchTrainingInput || filterYear || filterCategory || filterType)) {
        const sectionSummary = document.getElementById('section-ringkasan-pelatihan');

        const getRowYears = (r) => {
            const rawYears = (r.getAttribute('data-years') || r.getAttribute('data-year') || '').trim();
            return rawYears.split(',').map(s => parseInt(s.trim(), 10)).filter(n => !isNaN(n));
        };

        // Dynamically detect all years from table rows in Bagian B
        const rowsForYears = trainingTable.querySelectorAll('tr:not(.empty-filter-row)');
        const detectedYears = [];
        rowsForYears.forEach(r => {
            getRowYears(r).forEach(y => {
                if (!detectedYears.includes(y)) {
                    detectedYears.push(y);
                }
            });
        });
        detectedYears.sort((a, b) => b - a); // descending order: e.g. [2027, 2026, 2025, ...]

        // Ensure filterYear dropdown in Bagian B automatically contains all years from the table in order
        if (filterYear && detectedYears.length > 0) {
            const existingYearValues = Array.from(filterYear.options).map(o => o.value);
            detectedYears.forEach(y => {
                const strY = String(y);
                if (!existingYearValues.includes(strY)) {
                    const opt = document.createElement('option');
                    opt.value = strY;
                    opt.textContent = strY;

                    // Insert in descending order after 'all' option
                    let inserted = false;
                    for (let i = 1; i < filterYear.options.length; i++) {
                        const existingVal = parseInt(filterYear.options[i].value, 10);
                        if (!isNaN(existingVal) && y > existingVal) {
                            filterYear.insertBefore(opt, filterYear.options[i]);
                            inserted = true;
                            break;
                        }
                    }
                    if (!inserted) {
                        filterYear.appendChild(opt);
                    }
                }
            });
        }

        // The latest year is the maximum year found in the table, or sectionSummary data-attribute, or current year
        const latestDetectedYear = detectedYears.length > 0 ? detectedYears[0] : null;
        const defaultCurrentYear = latestDetectedYear
            ? String(latestDetectedYear)
            : (sectionSummary ? (sectionSummary.getAttribute('data-current-year') || '2026') : '2026');
        const defaultCurrentYearFy = 'FY' + defaultCurrentYear.slice(-2);

        const statTotalPelatihan = document.getElementById('stat-total-pelatihan');
        const statTotalJam = document.getElementById('stat-total-jam');
        const statTahunIniTitle = document.getElementById('stat-tahun-ini-title');
        const statTahunIniCount = document.getElementById('stat-tahun-ini-count');
        const statTahunIniSub = document.getElementById('stat-tahun-ini-sub');
        const statTahunIniJamTitle = document.getElementById('stat-tahun-ini-jam-title');
        const statTahunIniJam = document.getElementById('stat-tahun-ini-jam');

        const filterRows = () => {
            const query = searchTrainingInput ? searchTrainingInput.value.toLowerCase().trim() : '';
            const yr = filterYear ? filterYear.value : 'all';
            const cat = filterCategory ? filterCategory.value : 'all';
            const type = filterType ? filterType.value : 'all';

            const rows = trainingTable.querySelectorAll('tr:not(.empty-filter-row)');
            let visibleCount = 0;
            let visibleDuration = 0;
            let totalRowsCount = 0;

            const targetYear = (yr === 'all') ? String(defaultCurrentYear) : String(yr);
            const targetFy = (yr === 'all') ? defaultCurrentYearFy : ('FY' + String(yr).slice(-2));

            let targetYearDocCount = 0;
            let targetYearDocHours = 0;

            rows.forEach(row => {
                // Skip if it's the server-side empty message row
                if (row.querySelector('td[colspan]')) return;
                totalRowsCount++;

                const text = row.innerText.toLowerCase();
                const rowYearsList = getRowYears(row).map(String);
                const rowCat = (row.getAttribute('data-category') || '').trim();
                const rowType = (row.getAttribute('data-type') || '').trim();
                const rowDur = parseFloat(row.getAttribute('data-duration') || '0');

                const matchesSearch = !query || text.includes(query);
                const matchesYear = (yr === 'all' || rowYearsList.includes(String(yr)));
                const matchesCat = (cat === 'all' || rowCat === cat);
                const matchesType = (type === 'all' || rowType === type);

                if (matchesSearch && matchesYear && matchesCat && matchesType) {
                    row.style.display = '';
                    visibleCount++;
                    const dur = isNaN(rowDur) ? 0 : rowDur;
                    visibleDuration += dur;

                    if (rowYearsList.includes(String(targetYear))) {
                        targetYearDocCount++;
                        targetYearDocHours += dur;
                    }
                } else {
                    row.style.display = 'none';
                }
            });

            // Update Section A - Ringkasan Pelatihan
            if (statTotalPelatihan) {
                statTotalPelatihan.textContent = visibleCount;
            }
            if (statTotalJam) {
                const formattedTotalDur = (visibleDuration % 1 === 0) ? visibleDuration : visibleDuration.toFixed(1);
                statTotalJam.textContent = formattedTotalDur;
            }
            if (statTahunIniTitle) {
                statTahunIniTitle.textContent = (yr === 'all' || String(yr) === String(defaultCurrentYear))
                    ? `Pelatihan Tahun Ini (${defaultCurrentYearFy})`
                    : `Pelatihan (${targetFy})`;
            }
            if (statTahunIniCount) {
                statTahunIniCount.textContent = targetYearDocCount;
            }
            if (statTahunIniSub) {
                statTahunIniSub.textContent = 'Kelas / Program';
            }
            if (statTahunIniJamTitle) {
                statTahunIniJamTitle.textContent = (yr === 'all' || String(yr) === String(defaultCurrentYear))
                    ? 'Jam Pelatihan Tahun Ini'
                    : `Jam Pelatihan (${targetFy})`;
            }
            if (statTahunIniJam) {
                const formattedDocHours = (targetYearDocHours % 1 === 0) ? targetYearDocHours : targetYearDocHours.toFixed(1);
                statTahunIniJam.textContent = formattedDocHours;
            }

            // Update info text
            if (trainingCountInfo) {
                const formattedDur = (visibleDuration % 1 === 0) ? visibleDuration : visibleDuration.toFixed(1);
                if (yr === 'all' && cat === 'all' && type === 'all' && !query) {
                    trainingCountInfo.textContent = `Total ${visibleCount} pelatihan (${formattedDur} jam)`;
                } else {
                    trainingCountInfo.textContent = `Menampilkan ${visibleCount} dari ${totalRowsCount} pelatihan (${formattedDur} jam)`;
                }
            }

            // Handle empty search / filter state
            let emptyMsgRow = trainingTable.querySelector('.empty-filter-row');
            if (visibleCount === 0 && totalRowsCount > 0) {
                if (!emptyMsgRow) {
                    emptyMsgRow = document.createElement('tr');
                    emptyMsgRow.className = 'empty-filter-row';
                    emptyMsgRow.innerHTML = '<td colspan="9" class="text-center text-muted" style="padding: 24px;">Tidak ada pelatihan yang cocok dengan filter yang dipilih.</td>';
                    trainingTable.appendChild(emptyMsgRow);
                }
                emptyMsgRow.style.display = '';
            } else if (emptyMsgRow) {
                emptyMsgRow.style.display = 'none';
            }
        };

        if (searchTrainingInput) searchTrainingInput.addEventListener('input', filterRows);
        if (filterYear) filterYear.addEventListener('change', filterRows);
        if (filterCategory) filterCategory.addEventListener('change', filterRows);
        if (filterType) filterType.addEventListener('change', filterRows);
    }

    // Global Modal helper functions
    window.openModal = function(id) {
        const modal = (typeof id === 'string') ? document.getElementById(id) : id;
        if (modal) {
            modal.style.display = 'flex';
            modal.classList.add('show');
        }
    };

    window.closeModal = function(id) {
        const modal = (typeof id === 'string') ? document.getElementById(id) : id;
        if (modal) {
            modal.classList.remove('show');
            modal.style.display = 'none';
        }
    };

    // 3. Modal Dialog Triggers & Handlers
    document.querySelectorAll('[data-modal-target]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const targetId = btn.getAttribute('data-modal-target');
            const modal = document.getElementById(targetId);
            if (modal) {
                // If a modal is already open (nested modal / modal opened from inside another modal),
                // ensure the newly opened modal stacks on top with a higher z-index!
                const openModals = Array.from(document.querySelectorAll('.modal-backdrop.show'));
                if (openModals.length > 0) {
                    let maxZ = 2000;
                    openModals.forEach(m => {
                        const z = parseInt(window.getComputedStyle(m).zIndex, 10);
                        if (!isNaN(z) && z > maxZ) maxZ = z;
                    });
                    modal.style.zIndex = (maxZ + 100);
                }
                modal.style.display = 'flex';
                modal.classList.add('show');
            }
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach(btn => {
        btn.addEventListener('click', () => {
            const modal = btn.closest('.modal-backdrop');
            if (modal) {
                modal.classList.remove('show');
                modal.style.display = 'none';
                if (modal.id !== 'modal-kelola-performance') {
                    modal.style.zIndex = '';
                }
            }
        });
    });

    // Close modal when clicking on backdrop outside modal card
    document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) {
                backdrop.classList.remove('show');
                backdrop.style.display = 'none';
                if (backdrop.id !== 'modal-kelola-performance') {
                    backdrop.style.zIndex = '';
                }
            }
        });
    });

    // 4. Pre-fill Edit Career History Modal
    const selectEditKarir = document.getElementById('edit-select-karir');
    const formEditKarir = document.getElementById('form-edit-karir');
    if (selectEditKarir && formEditKarir) {
        const updateEditFields = () => {
            const opt = selectEditKarir.selectedOptions[0];
            if (!opt) return;

            const id = opt.value;
            const currentNik = window.location.pathname.split('/')[2] || '012345';
            formEditKarir.action = `/karyawan/${currentNik}/career-history/${id}`;

            // Effective date
            const rawDate = opt.getAttribute('data-date') || '';
            setMonthYearPair('edit-karir-month', 'edit-karir-year', 'edit-karir-date', rawDate);

            // Department
            const deptEl = document.getElementById('edit-dept');
            if (deptEl) deptEl.value = opt.getAttribute('data-dept') || '';

            // Position
            const editPosEl = document.getElementById('edit-pos');
            if (editPosEl) {
                const rawPos = (opt.getAttribute('data-pos') || '').trim();
                editPosEl.value = rawPos;
                if (!editPosEl.value && rawPos) {
                    let matched = false;
                    for (let i = 0; i < editPosEl.options.length; i++) {
                        if (editPosEl.options[i].value.toLowerCase() === rawPos.toLowerCase()) {
                            editPosEl.selectedIndex = i;
                            matched = true;
                            break;
                        }
                    }
                    if (!matched) {
                        const optEl = document.createElement('option');
                        optEl.value = rawPos;
                        optEl.textContent = rawPos;
                        optEl.selected = true;
                        editPosEl.appendChild(optEl);
                    }
                }
            }

            // Job Class & Grade
            const jcEl = document.getElementById('edit-karir-jobclass');
            const grEl = document.getElementById('edit-karir-grade');
            let jcVal = (opt.getAttribute('data-jobclass') || '').trim();
            let grVal = (opt.getAttribute('data-grade') || '').trim();

            if (!jcVal || !grVal) {
                const fullGrade = (opt.getAttribute('data-gradefull') || '').trim();
                if (fullGrade.includes('/')) {
                    const parts = fullGrade.split('/');
                    if (!jcVal) jcVal = parts[0].trim();
                    if (!grVal) grVal = parts[1].trim();
                }
            }

            if (jcEl) {
                let matchedJc = false;
                for (let i = 0; i < jcEl.options.length; i++) {
                    const optValNorm = jcEl.options[i].value.replace(/\s+/g, '').toUpperCase();
                    const testValNorm = jcVal.replace(/\s+/g, '').toUpperCase().replace(/^JC/i, 'KJ');
                    if (optValNorm === testValNorm || optValNorm === jcVal.replace(/\s+/g, '').toUpperCase()) {
                        jcEl.selectedIndex = i;
                        matchedJc = true;
                        break;
                    }
                }
                if (!matchedJc && jcVal) {
                    const optEl = document.createElement('option');
                    optEl.value = jcVal;
                    optEl.textContent = jcVal;
                    optEl.selected = true;
                    jcEl.appendChild(optEl);
                }

                if (typeof jcEl._updateGrades === 'function') {
                    jcEl._updateGrades(grVal);
                } else if (grEl) {
                    grEl.value = grVal;
                }
            } else if (grEl) {
                grEl.value = grVal;
            }

            // Change Type & Notes
            const typeEl = document.getElementById('edit-type');
            if (typeEl) typeEl.value = opt.getAttribute('data-type') || 'Kenaikan Pangkat Reguler';
            const notesEl = document.getElementById('edit-notes');
            if (notesEl) notesEl.value = opt.getAttribute('data-notes') || '';
        };

        selectEditKarir.addEventListener('change', updateEditFields);
        updateEditFields();
    }

    // 5. Pre-fill Delete Career History Modal
    const selectDeleteKarir = document.getElementById('delete-select-karir');
    const formDeleteKarir = document.getElementById('form-hapus-karir');
    if (selectDeleteKarir && formDeleteKarir) {
        const updateDeleteAction = () => {
            const id = selectDeleteKarir.value;
            const currentNik = window.location.pathname.split('/')[2] || '012345';
            formDeleteKarir.action = `/karyawan/${currentNik}/career-history/${id}`;
        };

        selectDeleteKarir.addEventListener('change', updateDeleteAction);
        updateDeleteAction();
    }

    // 5.1 Training History Date Range Helpers & Listeners
    const idTrainingMonths = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    const formatIndonesianDateRange = (startDateStr, endDateStr) => {
        if (!startDateStr) return '';
        const startParts = startDateStr.split('-');
        if (startParts.length < 3) return startDateStr;
        const sYear = parseInt(startParts[0], 10);
        const sMonth = parseInt(startParts[1], 10);
        const sDay = parseInt(startParts[2], 10);

        if (!endDateStr || startDateStr === endDateStr) {
            return `${sDay} ${idTrainingMonths[sMonth]} ${sYear}`;
        }

        const endParts = endDateStr.split('-');
        if (endParts.length < 3) return `${sDay} ${idTrainingMonths[sMonth]} ${sYear}`;
        const eYear = parseInt(endParts[0], 10);
        const eMonth = parseInt(endParts[1], 10);
        const eDay = parseInt(endParts[2], 10);

        if (sYear === eYear && sMonth === eMonth) {
            return `${sDay} – ${eDay} ${idTrainingMonths[sMonth]} ${sYear}`;
        } else if (sYear === eYear) {
            return `${sDay} ${idTrainingMonths[sMonth]} – ${eDay} ${idTrainingMonths[eMonth]} ${sYear}`;
        } else {
            return `${sDay} ${idTrainingMonths[sMonth]} ${sYear} – ${eDay} ${idTrainingMonths[eMonth]} ${eYear}`;
        }
    };

    const formatIndonesianSingleDate = (isoDateStr) => {
        if (!isoDateStr) return '';
        const parts = isoDateStr.split('-');
        if (parts.length < 3) return isoDateStr;
        const year = parseInt(parts[0], 10);
        const month = parseInt(parts[1], 10);
        const day = parseInt(parts[2], 10);
        if (!year || !month || !day) return isoDateStr;
        return `${day} ${idTrainingMonths[month] || month} ${year}`;
    };

    const parseIndonesianDateToIso = (dateStr) => {
        if (!dateStr) return '';
        dateStr = dateStr.trim();
        if (/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) return dateStr;
        if (/seumur hidup/i.test(dateStr) || /tanpa batas/i.test(dateStr)) return '';
        const monthsMap = {
            'jan': '01', 'januari': '01',
            'feb': '02', 'februari': '02',
            'mar': '03', 'maret': '03',
            'apr': '04', 'april': '04',
            'mei': '05', 'may': '05',
            'jun': '06', 'juni': '06',
            'jul': '07', 'juli': '07',
            'agu': '08', 'agt': '08', 'agustus': '08', 'aug': '08',
            'sep': '09', 'september': '09',
            'okt': '10', 'oktober': '10', 'oct': '10',
            'nov': '11', 'november': '11',
            'des': '12', 'desember': '12', 'dec': '12'
        };
        const m = dateStr.match(/^(\d{1,2})\s+([a-zA-Z]+)\s+(\d{4})$/);
        if (m) {
            const day = m[1].padStart(2, '0');
            const monthKey = m[2].toLowerCase();
            const month = monthsMap[monthKey];
            const year = m[3];
            if (month) return `${year}-${month}-${day}`;
        }
        return '';
    };

    const setupTrainingDateRange = (startId, endId, previewId, textId, hiddenId) => {
        const startEl = document.getElementById(startId);
        const endEl = document.getElementById(endId);
        const previewEl = document.getElementById(previewId);
        const textEl = document.getElementById(textId);
        const hiddenEl = document.getElementById(hiddenId);

        if (!startEl || !previewEl || !textEl || !hiddenEl) return;

        const updatePreview = () => {
            const startVal = startEl.value;
            const endVal = endEl ? endEl.value : '';
            if (startVal) {
                const formatted = formatIndonesianDateRange(startVal, endVal);
                textEl.textContent = formatted;
                hiddenEl.value = formatted;
                previewEl.style.display = 'block';
            } else {
                textEl.textContent = '';
                hiddenEl.value = '';
                previewEl.style.display = 'none';
            }
        };

        startEl.addEventListener('input', updatePreview);
        startEl.addEventListener('change', updatePreview);
        if (endEl) {
            endEl.addEventListener('input', updatePreview);
            endEl.addEventListener('change', updatePreview);
        }
    };

    setupTrainingDateRange('add-training-start-date', 'add-training-end-date', 'add-training-date-preview', 'add-training-date-preview-text', 'add-training-date');
    setupTrainingDateRange('edit-training-start-date', 'edit-training-end-date', 'edit-training-date-preview', 'edit-training-date-preview-text', 'edit-training-date');

    // 5.2 Pre-fill Edit Training History Modal
    const selectEditPelatihan = document.getElementById('edit-select-pelatihan');
    const formEditPelatihan = document.getElementById('form-edit-pelatihan');
    if (selectEditPelatihan && formEditPelatihan) {
        const updateEditPelatihanFields = () => {
            const opt = selectEditPelatihan.selectedOptions[0];
            const btnDelPel = document.getElementById('btn-delete-pelatihan-from-edit');
            if (!opt) {
                if (btnDelPel) btnDelPel.style.display = 'none';
                return;
            }
            if (btnDelPel) btnDelPel.style.display = 'inline-flex';

            const id = opt.value;
            const baseAction = formEditPelatihan.getAttribute('data-base-action');
            const currentNik = window.location.pathname.split('/')[2] || '012345';
            formEditPelatihan.action = baseAction ? `${baseAction}/${id}` : `/karyawan/${currentNik}/training-history/${id}`;

            const nameEl = document.getElementById('edit-training-name');
            if (nameEl) nameEl.value = opt.getAttribute('data-name') || '';

            const startEl = document.getElementById('edit-training-start-date');
            const endEl = document.getElementById('edit-training-end-date');
            const startDate = opt.getAttribute('data-start') || '';
            const endDate = opt.getAttribute('data-end') || '';
            if (startEl) startEl.value = startDate;
            if (endEl) endEl.value = endDate;

            // Trigger date preview update
            const previewEl = document.getElementById('edit-training-date-preview');
            const textEl = document.getElementById('edit-training-date-preview-text');
            const hiddenEl = document.getElementById('edit-training-date');
            const rawFormatted = opt.getAttribute('data-date') || '';
            if (startDate) {
                const formatted = formatIndonesianDateRange(startDate, endDate);
                if (textEl) textEl.textContent = formatted;
                if (hiddenEl) hiddenEl.value = formatted;
                if (previewEl) previewEl.style.display = 'block';
            } else if (rawFormatted) {
                if (textEl) textEl.textContent = rawFormatted;
                if (hiddenEl) hiddenEl.value = rawFormatted;
                if (previewEl) previewEl.style.display = 'block';
            } else {
                if (previewEl) previewEl.style.display = 'none';
            }

            const catEl = document.getElementById('edit-training-category');
            if (catEl) catEl.value = opt.getAttribute('data-cat') || 'Functional';

            const typeEl = document.getElementById('edit-training-type');
            if (typeEl) typeEl.value = opt.getAttribute('data-type') || 'Classroom';

            const orgEl = document.getElementById('edit-training-organizer');
            if (orgEl) orgEl.value = opt.getAttribute('data-org') || '';

            const durEl = document.getElementById('edit-training-duration');
            if (durEl) durEl.value = opt.getAttribute('data-dur') || '0';

            const notesEl = document.getElementById('edit-training-notes');
            if (notesEl) notesEl.value = opt.getAttribute('data-notes') || '';

            // Documentation preview & remove checkbox
            const docPath = opt.getAttribute('data-doc') || '';
            const docCurrentEl = document.getElementById('edit-training-doc-current');
            const removeWrapEl = document.getElementById('edit-training-remove-doc-wrap');
            const removeCheckbox = document.getElementById('edit-training-remove-doc');
            if (removeCheckbox) removeCheckbox.checked = false;

            if (docPath && docCurrentEl) {
                const isImg = opt.getAttribute('data-is-image') === '1';
                const isPdf = opt.getAttribute('data-is-pdf') === '1';
                let iconHtml = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>';
                if (isImg) {
                    iconHtml = `<img src="${docPath}" style="width:20px; height:20px; object-fit:cover; border-radius:3px; border:1px solid #93c5fd; display:inline-block; vertical-align:middle;">`;
                } else if (isPdf) {
                    iconHtml = '<span style="color:#dc2626; font-weight:700;">[PDF]</span>';
                }

                docCurrentEl.innerHTML = `
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
                        <span style="display:flex; align-items:center; gap:6px;">
                            ${iconHtml}
                            <span style="font-weight:600; color:#1e293b;">File terlampir saat ini</span>
                        </span>
                        <a href="${docPath}" target="_blank" rel="noopener noreferrer" style="font-weight:700; color:#2563eb; text-decoration:underline;">Lihat File &nearr;</a>
                    </div>
                `;
                docCurrentEl.style.display = 'block';
                if (removeWrapEl) removeWrapEl.style.display = 'flex';
            } else if (docCurrentEl) {
                docCurrentEl.innerHTML = '<span style="color:#94a3b8; font-style:italic;">Belum ada berkas dokumentasi yang diunggah.</span>';
                docCurrentEl.style.display = 'block';
                if (removeWrapEl) removeWrapEl.style.display = 'none';
            }
        };

        selectEditPelatihan.addEventListener('change', updateEditPelatihanFields);
        updateEditPelatihanFields();

        document.querySelectorAll('[data-modal-target="modal-edit-pelatihan"]').forEach(btn => {
            btn.addEventListener('click', updateEditPelatihanFields);
        });

        // Delete Training History from Edit Modal
        const btnDeletePelatihanFromEdit = document.getElementById('btn-delete-pelatihan-from-edit');
        if (btnDeletePelatihanFromEdit) {
            btnDeletePelatihanFromEdit.addEventListener('click', function() {
                const opt = selectEditPelatihan.selectedOptions[0];
                if (!opt) return;
                const trainingName = opt.getAttribute('data-name') || opt.textContent.trim();
                if (confirm(`Apakah Anda yakin ingin menghapus data pelatihan "${trainingName}"?`)) {
                    const formDel = document.getElementById('form-hapus-pelatihan');
                    if (formDel) {
                        const id = opt.value;
                        const baseAction = formDel.getAttribute('data-base-action');
                        const currentNik = window.location.pathname.split('/')[2] || '012345';
                        formDel.action = baseAction ? `${baseAction}/${id}` : `/karyawan/${currentNik}/training-history/${id}`;
                        formDel.submit();
                    }
                }
            });
        }
    }

    // 5.3 Pre-fill Delete Training History Modal
    const selectDeletePelatihan = document.getElementById('delete-select-pelatihan');
    const formDeletePelatihan = document.getElementById('form-hapus-pelatihan');
    if (selectDeletePelatihan && formDeletePelatihan) {
        const updateDeletePelatihanAction = () => {
            const id = selectDeletePelatihan.value;
            const baseAction = formDeletePelatihan.getAttribute('data-base-action');
            const currentNik = window.location.pathname.split('/')[2] || '012345';
            formDeletePelatihan.action = baseAction ? `${baseAction}/${id}` : `/karyawan/${currentNik}/training-history/${id}`;
        };

        selectDeletePelatihan.addEventListener('change', updateDeletePelatihanAction);
        updateDeletePelatihanAction();

        document.querySelectorAll('[data-modal-target="modal-hapus-pelatihan"]').forEach(btn => {
            btn.addEventListener('click', updateDeletePelatihanAction);
        });
    }

    // 5.4.1 Add Certification Modal Listeners & Document Validation
    const formTambahSertifikasi = document.getElementById('form-tambah-sertifikasi');
    const addCertObtained = document.getElementById('add-cert-obtained');
    const addCertObtainedPreview = document.getElementById('add-cert-obtained-preview');
    const addCertObtainedPreviewText = document.getElementById('add-cert-obtained-preview-text');
    const addCertValid = document.getElementById('add-cert-valid');
    const addCertValidPreview = document.getElementById('add-cert-valid-preview');
    const addCertValidPreviewText = document.getElementById('add-cert-valid-preview-text');
    const addCertLifetime = document.getElementById('add-cert-lifetime');
    const addCertDocFile = document.getElementById('add-cert-doc-file');
    const addCertDocError = document.getElementById('add-cert-doc-error');

    if (addCertObtained) {
        const updateAddObtainedPreview = () => {
            const val = addCertObtained.value;
            if (val && addCertObtainedPreview && addCertObtainedPreviewText) {
                addCertObtainedPreviewText.textContent = formatIndonesianSingleDate(val);
                addCertObtainedPreview.style.display = 'block';
            } else if (addCertObtainedPreview) {
                addCertObtainedPreview.style.display = 'none';
            }
        };
        addCertObtained.addEventListener('input', updateAddObtainedPreview);
        addCertObtained.addEventListener('change', updateAddObtainedPreview);
    }

    if (addCertValid) {
        const updateAddValidPreview = () => {
            if (addCertLifetime && addCertLifetime.checked) {
                if (addCertValidPreview && addCertValidPreviewText) {
                    addCertValidPreviewText.textContent = 'Seumur Hidup / Tanpa Batas Waktu';
                    addCertValidPreview.style.display = 'block';
                }
                return;
            }
            const val = addCertValid.value;
            if (val && addCertValidPreview && addCertValidPreviewText) {
                addCertValidPreviewText.textContent = formatIndonesianSingleDate(val);
                addCertValidPreview.style.display = 'block';
            } else if (addCertValidPreview) {
                addCertValidPreview.style.display = 'none';
            }
        };
        addCertValid.addEventListener('input', updateAddValidPreview);
        addCertValid.addEventListener('change', updateAddValidPreview);

        if (addCertLifetime) {
            addCertLifetime.addEventListener('change', () => {
                if (addCertLifetime.checked) {
                    addCertValid.value = '';
                    addCertValid.disabled = true;
                    if (addCertValidPreview && addCertValidPreviewText) {
                        addCertValidPreviewText.textContent = 'Seumur Hidup / Tanpa Batas Waktu';
                        addCertValidPreview.style.display = 'block';
                    }
                } else {
                    addCertValid.disabled = false;
                    updateAddValidPreview();
                }
            });
        }
    }

    // Bukti sertifikat bersifat opsional

    // 5.4.2 Pre-fill & Handlers for Edit Certification Modal
    const selectEditSertifikasi = document.getElementById('edit-select-sertifikasi');
    const formEditSertifikasi = document.getElementById('form-edit-sertifikasi');
    const editCertObtained = document.getElementById('edit-cert-obtained');
    const editCertObtainedPreview = document.getElementById('edit-cert-obtained-preview');
    const editCertObtainedPreviewText = document.getElementById('edit-cert-obtained-preview-text');
    const editCertValid = document.getElementById('edit-cert-valid');
    const editCertValidPreview = document.getElementById('edit-cert-valid-preview');
    const editCertValidPreviewText = document.getElementById('edit-cert-valid-preview-text');
    const editCertLifetime = document.getElementById('edit-cert-lifetime');
    const editCertDocFile = document.getElementById('edit-cert-doc-file');
    const editCertDocError = document.getElementById('edit-cert-doc-error');

    if (editCertObtained) {
        const updateEditObtainedPreview = () => {
            const val = editCertObtained.value;
            if (val && editCertObtainedPreview && editCertObtainedPreviewText) {
                editCertObtainedPreviewText.textContent = formatIndonesianSingleDate(val);
                editCertObtainedPreview.style.display = 'block';
            } else if (editCertObtainedPreview) {
                editCertObtainedPreview.style.display = 'none';
            }
        };
        editCertObtained.addEventListener('input', updateEditObtainedPreview);
        editCertObtained.addEventListener('change', updateEditObtainedPreview);
    }

    if (editCertValid) {
        const updateEditValidPreview = () => {
            if (editCertLifetime && editCertLifetime.checked) {
                if (editCertValidPreview && editCertValidPreviewText) {
                    editCertValidPreviewText.textContent = 'Seumur Hidup / Tanpa Batas Waktu';
                    editCertValidPreview.style.display = 'block';
                }
                return;
            }
            const val = editCertValid.value;
            if (val && editCertValidPreview && editCertValidPreviewText) {
                editCertValidPreviewText.textContent = formatIndonesianSingleDate(val);
                editCertValidPreview.style.display = 'block';
            } else if (editCertValidPreview) {
                editCertValidPreview.style.display = 'none';
            }
        };
        editCertValid.addEventListener('input', updateEditValidPreview);
        editCertValid.addEventListener('change', updateEditValidPreview);

        if (editCertLifetime) {
            editCertLifetime.addEventListener('change', () => {
                if (editCertLifetime.checked) {
                    editCertValid.value = '';
                    editCertValid.disabled = true;
                    if (editCertValidPreview && editCertValidPreviewText) {
                        editCertValidPreviewText.textContent = 'Seumur Hidup / Tanpa Batas Waktu';
                        editCertValidPreview.style.display = 'block';
                    }
                } else {
                    editCertValid.disabled = false;
                    updateEditValidPreview();
                }
            });
        }
    }

    if (selectEditSertifikasi && formEditSertifikasi) {
        const updateEditSertifikasiFields = () => {
            const opt = selectEditSertifikasi.selectedOptions[0];
            const btnDelCert = document.getElementById('btn-delete-sertifikasi-from-edit');
            if (!opt) {
                if (btnDelCert) btnDelCert.style.display = 'none';
                return;
            }
            if (btnDelCert) btnDelCert.style.display = 'inline-flex';

            const id = opt.value;
            const baseAction = formEditSertifikasi.getAttribute('data-base-action');
            const currentNik = window.location.pathname.split('/')[2] || '012345';
            formEditSertifikasi.action = baseAction ? `${baseAction}/${id}` : `/karyawan/${currentNik}/certification/${id}`;

            const nameEl = document.getElementById('edit-cert-name');
            if (nameEl) nameEl.value = opt.getAttribute('data-name') || '';

            const issuerEl = document.getElementById('edit-cert-issuer');
            if (issuerEl) issuerEl.value = opt.getAttribute('data-issuer') || '';

            // Tanggal Diperoleh
            const rawObtainedIso = opt.getAttribute('data-obtained-iso') || parseIndonesianDateToIso(opt.getAttribute('data-obtained') || '');
            if (editCertObtained) {
                editCertObtained.value = rawObtainedIso || '';
                if (rawObtainedIso && editCertObtainedPreview && editCertObtainedPreviewText) {
                    editCertObtainedPreviewText.textContent = formatIndonesianSingleDate(rawObtainedIso);
                    editCertObtainedPreview.style.display = 'block';
                } else if (editCertObtainedPreview) {
                    editCertObtainedPreview.style.display = 'none';
                }
            }

            // Masa Berlaku Hingga & Seumur Hidup
            const isLifetime = opt.getAttribute('data-is-lifetime') === '1' || (opt.getAttribute('data-valid') || '').toLowerCase().includes('seumur hidup');
            if (editCertLifetime) editCertLifetime.checked = isLifetime;

            if (editCertValid) {
                if (isLifetime) {
                    editCertValid.value = '';
                    editCertValid.disabled = true;
                    if (editCertValidPreview && editCertValidPreviewText) {
                        editCertValidPreviewText.textContent = 'Seumur Hidup / Tanpa Batas Waktu';
                        editCertValidPreview.style.display = 'block';
                    }
                } else {
                    editCertValid.disabled = false;
                    const rawValidIso = opt.getAttribute('data-valid-iso') || parseIndonesianDateToIso(opt.getAttribute('data-valid') || '');
                    editCertValid.value = rawValidIso || '';
                    if (rawValidIso && editCertValidPreview && editCertValidPreviewText) {
                        editCertValidPreviewText.textContent = formatIndonesianSingleDate(rawValidIso);
                        editCertValidPreview.style.display = 'block';
                    } else if (editCertValidPreview) {
                        editCertValidPreview.style.display = 'none';
                    }
                }
            }

            const activeEl = document.getElementById('edit-cert-active');
            if (activeEl) activeEl.checked = (opt.getAttribute('data-active') === '1');

            // Documentation preview & validation status
            const docPath = opt.getAttribute('data-doc') || '';
            const docCurrentEl = document.getElementById('edit-cert-doc-current');
            const docWarningEl = document.getElementById('edit-cert-doc-warning');
            const docRequiredBadge = document.getElementById('edit-cert-doc-required-badge');
            const docHelpEl = document.getElementById('edit-cert-doc-help');
            if (editCertDocFile) editCertDocFile.value = '';
            if (editCertDocError) editCertDocError.style.display = 'none';

            if (docPath && docCurrentEl) {
                const isImg = opt.getAttribute('data-is-image') === '1';
                const isPdf = opt.getAttribute('data-is-pdf') === '1';
                let iconHtml = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>';
                if (isImg) {
                    iconHtml = `<img src="${docPath}" style="width:20px; height:20px; object-fit:cover; border-radius:3px; border:1px solid #93c5fd; display:inline-block; vertical-align:middle;">`;
                } else if (isPdf) {
                    iconHtml = '<span style="color:#dc2626; font-weight:700;">[PDF]</span>';
                }

                docCurrentEl.innerHTML = `
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
                        <span style="display:flex; align-items:center; gap:6px;">
                            ${iconHtml}
                            <span style="font-weight:600; color:#1e293b;">Dokumen saat ini</span>
                        </span>
                        <a href="${docPath}" target="_blank" rel="noopener noreferrer" style="font-weight:700; color:#2563eb; text-decoration:underline;">Lihat Dokumen &nearr;</a>
                    </div>
                `;
                docCurrentEl.style.display = 'block';
                if (docWarningEl) docWarningEl.style.display = 'none';
                if (docRequiredBadge) docRequiredBadge.style.display = 'none';
                if (editCertDocFile) editCertDocFile.required = false;
                if (docHelpEl) docHelpEl.textContent = 'Pilih file baru jika ingin mengganti dokumen bukti sertifikasi (PDF, PNG, JPG, JPEG, WEBP - Maks. 10 MB).';
            } else {
                if (docCurrentEl) docCurrentEl.style.display = 'none';
                if (docWarningEl) docWarningEl.style.display = 'block';
                if (docRequiredBadge) docRequiredBadge.style.display = 'inline';
                if (editCertDocFile) editCertDocFile.required = false;
                if (docHelpEl) docHelpEl.textContent = 'Wajib mengunggah berkas dokumen bukti sertifikasi (PDF, PNG, JPG, JPEG, WEBP - Maks. 10 MB).';
            }
        };

        selectEditSertifikasi.addEventListener('change', updateEditSertifikasiFields);
        updateEditSertifikasiFields();

        document.querySelectorAll('[data-modal-target="modal-edit-sertifikasi"]').forEach(btn => {
            btn.addEventListener('click', updateEditSertifikasiFields);
        });

        if (editCertDocFile) {
            editCertDocFile.addEventListener('change', function () {
                if (editCertDocFile.files && editCertDocFile.files.length > 0) {
                    if (editCertDocError) editCertDocError.style.display = 'none';
                }
            });
        }

        // Bukti sertifikat bersifat opsional pada edit

        // Delete Certification from Edit Modal
        const btnDeleteSertifikasiFromEdit = document.getElementById('btn-delete-sertifikasi-from-edit');
        if (btnDeleteSertifikasiFromEdit) {
            btnDeleteSertifikasiFromEdit.addEventListener('click', function() {
                const opt = selectEditSertifikasi.selectedOptions[0];
                if (!opt) return;
                const certName = opt.getAttribute('data-name') || opt.textContent.trim();
                if (confirm(`Apakah Anda yakin ingin menghapus data sertifikasi "${certName}"?`)) {
                    const formDel = document.getElementById('form-hapus-sertifikasi');
                    if (formDel) {
                        const id = opt.value;
                        const baseAction = formDel.getAttribute('data-base-action');
                        const currentNik = window.location.pathname.split('/')[2] || '012345';
                        formDel.action = baseAction ? `${baseAction}/${id}` : `/karyawan/${currentNik}/certification/${id}`;
                        formDel.submit();
                    }
                }
            });
        }
    }

    // 5.5 Pre-fill Delete Certification Modal
    const selectDeleteSertifikasi = document.getElementById('delete-select-sertifikasi');
    const formDeleteSertifikasi = document.getElementById('form-hapus-sertifikasi');
    if (selectDeleteSertifikasi && formDeleteSertifikasi) {
        const updateDeleteSertifikasiAction = () => {
            const id = selectDeleteSertifikasi.value;
            const baseAction = formDeleteSertifikasi.getAttribute('data-base-action');
            const currentNik = window.location.pathname.split('/')[2] || '012345';
            formDeleteSertifikasi.action = baseAction ? `${baseAction}/${id}` : `/karyawan/${currentNik}/certification/${id}`;
        };

        selectDeleteSertifikasi.addEventListener('change', updateDeleteSertifikasiAction);
        updateDeleteSertifikasiAction();

        document.querySelectorAll('[data-modal-target="modal-hapus-sertifikasi"]').forEach(btn => {
            btn.addEventListener('click', updateDeleteSertifikasiAction);
        });
    }

    // 6. Sub-tab Switcher for ICP (D1 vs D2)
    const subtabs = document.querySelectorAll('[data-subtab]');
    const subtabContents = document.querySelectorAll('[data-subtab-content]');
    if (subtabs.length > 0 && subtabContents.length > 0) {
        subtabs.forEach(tabBtn => {
            tabBtn.addEventListener('click', () => {
                const target = tabBtn.getAttribute('data-subtab');

                subtabs.forEach(t => {
                    t.style.borderBottom = '3px solid transparent';
                    t.style.color = '#64748b';
                });
                tabBtn.style.borderBottom = '3px solid #0056b3';
                tabBtn.style.color = '#0b2545';

                subtabContents.forEach(c => {
                    if (c.getAttribute('data-subtab-content') === target || target === 'all') {
                        c.style.display = '';
                    } else {
                        c.style.display = 'none';
                    }
                });
            });
        });
    }

    // 7. Toggle Tampilkan Lebih Banyak (Pelatihan)
    const btnShowMore = document.getElementById('btn-show-more-trainings');
    if (btnShowMore && trainingTable) {
        btnShowMore.addEventListener('click', () => {
            alert('Semua riwayat pelatihan telah dimuat.');
        });
    }

    // 8. Topbar User Dropdown Menu
    const userMenuBtn = document.getElementById('user-menu-btn');
    const userDropdownMenu = document.getElementById('user-dropdown-menu');

    if (userMenuBtn && userDropdownMenu) {
        userMenuBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            userDropdownMenu.classList.toggle('show');
        });

        document.addEventListener('click', (e) => {
            if (!userMenuBtn.contains(e.target) && !userDropdownMenu.contains(e.target)) {
                userDropdownMenu.classList.remove('show');
            }
        });
    }

    // 9. Super Admin: Edit Karyawan Handlers
    document.querySelectorAll('.btn-edit-karyawan').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const nik = btn.getAttribute('data-nik');
            const name = btn.getAttribute('data-name') || '';
            const position = btn.getAttribute('data-position') || '';
            const department = btn.getAttribute('data-department') || '';
            const section = btn.getAttribute('data-section') || '';
            const education = btn.getAttribute('data-education') || '';
            const age = btn.getAttribute('data-age') || '';
            const tenure = btn.getAttribute('data-tenure') || '';
            const jobclass = btn.getAttribute('data-jobclass') || '';
            const grade = btn.getAttribute('data-grade') || '';
            const gradeSince = btn.getAttribute('data-grade-since') || '';
            const positionSince = btn.getAttribute('data-position-since') || '';

            const form = document.getElementById('form-edit-karyawan');
            if (form) {
                form.action = `/karyawan/${nik}`;
            }

            const nikDisplay = document.getElementById('edit-emp-nik-display');
            if (nikDisplay) nikDisplay.value = nik;

            const nameInput = document.getElementById('edit-emp-name');
            if (nameInput) nameInput.value = name;

            const posInput = document.getElementById('edit-emp-position');
            if (posInput) {
                const rawPos = (position || '').trim();
                posInput.value = rawPos;
                if (!posInput.value && rawPos) {
                    let matched = false;
                    for (let i = 0; i < posInput.options.length; i++) {
                        if (posInput.options[i].value.toLowerCase() === rawPos.toLowerCase()) {
                            posInput.selectedIndex = i;
                            matched = true;
                            break;
                        }
                    }
                    if (!matched) {
                        const optEl = document.createElement('option');
                        optEl.value = rawPos;
                        optEl.textContent = rawPos;
                        optEl.selected = true;
                        posInput.appendChild(optEl);
                    }
                }
            }

            const deptInput = document.getElementById('edit-emp-department');
            if (deptInput) deptInput.value = department;

            const secInput = document.getElementById('edit-emp-section');
            if (secInput) secInput.value = section;

            const eduInput = document.getElementById('edit-emp-education');
            if (eduInput) eduInput.value = education;

            const ageInput = document.getElementById('edit-emp-age');
            if (ageInput) ageInput.value = age;

            const tenInput = document.getElementById('edit-emp-tenure');
            if (tenInput) tenInput.value = tenure;

            const jcInput = document.getElementById('edit-emp-jobclass');
            const gradeInput = document.getElementById('edit-emp-grade');
            if (jcInput) {
                const rawJc = (jobclass || '').trim();
                jcInput.value = rawJc;
                if (!jcInput.value && rawJc) {
                    let matched = false;
                    for (let i = 0; i < jcInput.options.length; i++) {
                        const optVal = jcInput.options[i].value.replace(/\s+/g, '').toUpperCase();
                        const checkVal = rawJc.replace(/\s+/g, '').toUpperCase();
                        if (optVal === checkVal || optVal === checkVal.replace('JC', 'KJ')) {
                            jcInput.selectedIndex = i;
                            matched = true;
                            break;
                        }
                    }
                    if (!matched) {
                        const optEl = document.createElement('option');
                        optEl.value = rawJc;
                        optEl.textContent = `${rawJc} (Data Saat Ini)`;
                        optEl.selected = true;
                        jcInput.appendChild(optEl);
                    }
                }
            }

            if (gradeInput) {
                const rawGrade = (grade || '').trim();
                if (jcInput && typeof jcInput._updateGrades === 'function') {
                    jcInput._updateGrades(rawGrade);
                } else {
                    gradeInput.value = rawGrade;
                }
            }

            setMonthYearPair('edit-emp-grade-month', 'edit-emp-grade-year', 'edit-emp-grade-since', gradeSince);
            setMonthYearPair('edit-emp-pos-month', 'edit-emp-pos-year', 'edit-emp-position-since', positionSince);

            window.openModal('modal-edit-karyawan');
        });
    });

    // Helper to sync Month & Year dropdowns with a hidden string input e.g. "April 2026"
    function bindMonthYearPair(monthSelectId, yearSelectId, hiddenInputId) {
        const mEl = document.getElementById(monthSelectId);
        const yEl = document.getElementById(yearSelectId);
        const hEl = document.getElementById(hiddenInputId);
        if (!mEl || !yEl || !hEl) return;

        const updateHidden = () => {
            const m = (mEl.value || '').trim();
            const y = (yEl.value || '').trim();
            if (m && y) {
                hEl.value = `${m} ${y}`;
            } else if (y) {
                hEl.value = y;
            } else if (m) {
                hEl.value = m;
            } else {
                hEl.value = '';
            }
        };

        mEl.addEventListener('change', updateHidden);
        yEl.addEventListener('change', updateHidden);
    }

    function setMonthYearPair(monthSelectId, yearSelectId, hiddenInputId, val) {
        const mEl = document.getElementById(monthSelectId);
        const yEl = document.getElementById(yearSelectId);
        const hEl = document.getElementById(hiddenInputId);
        if (!mEl || !yEl || !hEl) return;

        hEl.value = val ? val.trim() : '';
        mEl.value = '';
        yEl.value = '';

        if (!val) return;
        const raw = val.trim();

        // 1. Match Year (4-digit or 2-digit)
        let yVal = null;
        const yMatch = raw.match(/\b(19\d\d|20\d\d)\b/);
        if (yMatch) {
            yVal = yMatch[1];
        } else {
            // Check 2-digit year (e.g. Apr-26 -> 2026, Apr-09 -> 2009, 98 -> 1998)
            const y2Match = raw.match(/(?:^|[^\d])(\d{2})(?:[^\d]|$)/);
            if (y2Match) {
                const y2 = parseInt(y2Match[1], 10);
                yVal = (y2 > 50 ? 1900 + y2 : 2000 + y2).toString();
            }
        }

        if (yVal) {
            let foundY = false;
            for (let i = 0; i < yEl.options.length; i++) {
                if (yEl.options[i].value === yVal) {
                    yEl.value = yVal;
                    foundY = true;
                    break;
                }
            }
            if (!foundY) {
                const opt = document.createElement('option');
                opt.value = yVal;
                opt.textContent = yVal;
                opt.selected = true;
                yEl.appendChild(opt);
            }
        }

        // 2. Match Month
        const months = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        const monthAliases = {
            'jan': 'Januari', 'january': 'Januari',
            'feb': 'Februari', 'february': 'Februari',
            'mar': 'Maret', 'march': 'Maret',
            'apr': 'April', 'april': 'April',
            'may': 'Mei', 'mei': 'Mei',
            'jun': 'Juni', 'june': 'Juni',
            'jul': 'Juli', 'july': 'Juli',
            'aug': 'Agustus', 'august': 'Agustus', 'agt': 'Agustus', 'agustus': 'Agustus',
            'sep': 'September', 'sept': 'September', 'september': 'September',
            'oct': 'Oktober', 'okt': 'Oktober', 'october': 'Oktober', 'oktober': 'Oktober',
            'nov': 'November', 'november': 'November',
            'dec': 'Desember', 'des': 'Desember', 'december': 'Desember', 'desember': 'Desember'
        };

        const words = raw.split(/[\s,/-]+/);
        for (const w of words) {
            const lower = w.toLowerCase();
            const foundExact = months.find(m => m.toLowerCase() === lower);
            if (foundExact) {
                mEl.value = foundExact;
                break;
            } else if (monthAliases[lower]) {
                mEl.value = monthAliases[lower];
                break;
            }
        }

        if (mEl.value && yEl.value) {
            hEl.value = `${mEl.value} ${yEl.value}`;
        }
    }

    bindMonthYearPair('add-emp-grade-month', 'add-emp-grade-year', 'add-emp-grade-since');
    bindMonthYearPair('add-emp-pos-month', 'add-emp-pos-year', 'add-emp-position-since');
    bindMonthYearPair('edit-emp-grade-month', 'edit-emp-grade-year', 'edit-emp-grade-since');
    bindMonthYearPair('edit-emp-pos-month', 'edit-emp-pos-year', 'edit-emp-position-since');
    bindMonthYearPair('add-karir-month', 'add-karir-year', 'add-karir-date');
    bindMonthYearPair('edit-karir-month', 'edit-karir-year', 'edit-karir-date');

    const formAddKarir = document.querySelector('#modal-tambah-karir form');
    if (formAddKarir) {
        formAddKarir.addEventListener('submit', () => {
            const m = document.getElementById('add-karir-month')?.value;
            const y = document.getElementById('add-karir-year')?.value;
            if (m && y) {
                document.getElementById('add-karir-date').value = `${m} ${y}`;
            }
        });
    }
    const formEditKarirSubmit = document.getElementById('form-edit-karir');
    if (formEditKarirSubmit) {
        formEditKarirSubmit.addEventListener('submit', () => {
            const m = document.getElementById('edit-karir-month')?.value;
            const y = document.getElementById('edit-karir-year')?.value;
            if (m && y) {
                document.getElementById('edit-karir-date').value = `${m} ${y}`;
            }
        });
    }

    // 9.1 Dynamic Job Class (KJ) & Sub Golongan (Grade) Chaining
    const kjSubGolMap = {
        'KJ01': ['IA', 'IIA'],
        'KJ02': ['IE', 'IIE'],
        'KJ03': ['IIB', 'IIIB'],
        'KJ04': ['IIE', 'IIID'],
        'KJ05': ['IIIB', 'IIIF'],
        'KJ06': ['IIIE', 'IVB'],
        'KJ07': ['IVA', 'IVD'],
        'KJ08': ['IVE', 'IVF'],
        'KJ09': ['VA', 'VB'],
        'KJ10': ['VC', 'VD'],
        'KJ11': ['VIA', 'VIB'],
        'KJ12': ['VIC', 'VID'],
        'KJ13': ['VIIA', 'VIIB'],
        'KJ14': ['VIIC', 'VIID'],
        'KJ15': ['VIIE', 'VIIF']
    };

    function setupKjGradePair(jcId, gradeId) {
        const jcEl = document.getElementById(jcId);
        const grEl = document.getElementById(gradeId);
        if (!jcEl || !grEl) return;

        const updateGradeOptions = (targetGradeToSelect = null) => {
            const rawJc = (jcEl.value || '').trim().toUpperCase();
            let selectedKJ = rawJc;
            const mJc = rawJc.match(/^(?:JC|KJ)\s*(\d+)/i);
            if (mJc) {
                selectedKJ = 'KJ' + mJc[1].padStart(2, '0');
            }

            const validGrades = kjSubGolMap[selectedKJ];
            const currentSelected = targetGradeToSelect !== null ? targetGradeToSelect : (grEl.value || '').trim();

            grEl.innerHTML = '';
            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = '-- Pilih Grade --';
            grEl.appendChild(defaultOpt);

            if (validGrades && validGrades.length > 0) {
                validGrades.forEach(g => {
                    const opt = document.createElement('option');
                    opt.value = g;
                    opt.textContent = g;
                    grEl.appendChild(opt);
                });

                if (currentSelected) {
                    let matched = false;
                    for (let i = 1; i < grEl.options.length; i++) {
                        const optValNorm = grEl.options[i].value.replace(/\s+/g, '').toUpperCase();
                        const checkValNorm = currentSelected.replace(/\s+/g, '').toUpperCase();
                        if (optValNorm === checkValNorm) {
                            grEl.selectedIndex = i;
                            matched = true;
                            break;
                        }
                    }
                    if (!matched && currentSelected) {
                        const legacyOpt = document.createElement('option');
                        legacyOpt.value = currentSelected;
                        legacyOpt.textContent = `${currentSelected} (Data Saat Ini)`;
                        legacyOpt.selected = true;
                        grEl.appendChild(legacyOpt);
                    }
                }
            }
        };

        jcEl.addEventListener('change', () => {
            updateGradeOptions();
        });

        jcEl._updateGrades = updateGradeOptions;

        // Initialize state
        updateGradeOptions(grEl.value);
    }

    setupKjGradePair('add-emp-jobclass', 'add-emp-grade');
    setupKjGradePair('edit-emp-jobclass', 'edit-emp-grade');
    setupKjGradePair('add-d2-jobclass', 'add-d2-grade');
    setupKjGradePair('edit-d2-class', 'edit-d2-grade');
    setupKjGradePair('add-karir-jobclass', 'add-karir-grade');
    setupKjGradePair('edit-karir-jobclass', 'edit-karir-grade');
    setupKjGradePair('prof-form-jobclass', 'prof-form-grade');
    setupKjGradePair('raw-karir-jobclass', 'raw-karir-grade');
    setupKjGradePair('add-raw-jobclass', 'add-raw-grade');
    setupKjGradePair('edit-profile-jc', 'edit-profile-grade');

    bindMonthYearPair('add-raw-grade-month', 'add-raw-grade-year', 'add-raw-grade-since');
    bindMonthYearPair('add-raw-pos-month', 'add-raw-pos-year', 'add-raw-position-since');
    bindMonthYearPair('edit-profile-grade-month', 'edit-profile-grade-year', 'edit-profile-grade-since');
    bindMonthYearPair('edit-profile-pos-month', 'edit-profile-pos-year', 'edit-profile-pos-since');

    window.setupKjGradePair = setupKjGradePair;
    window.bindMonthYearPair = bindMonthYearPair;
    window.setMonthYearPair = setMonthYearPair;

    // 9.2 Dynamic HAV 16 Box Auto-Resize with Card C4 (C3 stretches and matrix expands)
    function syncHavMatrixSize() {
        const c3Card = document.getElementById('card-c3-hav-box');
        const c4Card = document.getElementById('card-c4-strength');
        const container = document.querySelector('.hav-matrix-container');
        const gridBox = document.getElementById('hav-matrix-grid-box');
        if (!c3Card || !container || !gridBox) return;

        // On mobile / small tablet (single column stack), keep clean standard size
        if (window.innerWidth <= 992) {
            gridBox.style.width = '216px';
            gridBox.style.height = '216px';
            gridBox.style.setProperty('--hav-box-font', '18px');
            return;
        }

        // Available area inside the flex container in Card C3
        const availW = container.clientWidth || 300;
        const availH = container.clientHeight || 220;

        // Calculate maximum square that fits comfortably without overflowing
        const paddingOffset = 12;
        let targetSize = Math.floor(Math.min(availW - paddingOffset, availH - paddingOffset));
        if (targetSize < 216) targetSize = 216;

        gridBox.style.width = `${targetSize}px`;
        gridBox.style.height = `${targetSize}px`;

        // Proportionally scale cell font size for numbers 1..16
        const fontSize = Math.max(17, Math.min(36, Math.round(targetSize / 11)));
        gridBox.style.setProperty('--hav-box-font', `${fontSize}px`);
    }

    // Trigger initial calculation
    syncHavMatrixSize();
    window.addEventListener('resize', syncHavMatrixSize);

    // Watch for dynamic DOM changes (e.g., adding/editing/deleting key strengths in C4)
    if (typeof ResizeObserver !== 'undefined') {
        const havResizeObserver = new ResizeObserver(() => {
            syncHavMatrixSize();
        });
        const c4CardEl = document.getElementById('card-c4-strength');
        const c3CardEl = document.getElementById('card-c3-hav-box');
        const containerEl = document.querySelector('.hav-matrix-container');
        if (c4CardEl) havResizeObserver.observe(c4CardEl);
        if (c3CardEl) havResizeObserver.observe(c3CardEl);
        if (containerEl) havResizeObserver.observe(containerEl);
    }

    // 10. Super Admin: Hapus Karyawan Handlers
    document.querySelectorAll('.btn-hapus-karyawan').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const nik = btn.getAttribute('data-nik');
            const name = btn.getAttribute('data-name') || '';

            const form = document.getElementById('form-hapus-karyawan');
            if (form) {
                form.action = `/karyawan/${nik}`;
            }

            const nameSpan = document.getElementById('hapus-emp-name');
            if (nameSpan) nameSpan.textContent = name;

            const nikSpan = document.getElementById('hapus-emp-nik');
            if (nikSpan) nikSpan.textContent = nik;

            window.openModal('modal-hapus-karyawan');
        });
    });

    // 11. Dynamic Multi-Section Modals & Quick Action Triggers
    const getCurrentEmployeeNik = () => {
        const match = window.location.pathname.match(/\/karyawan\/([^\/]+)/);
        if (match && match[1]) return match[1];
        const nikInput = document.querySelector('input[name="nik"]');
        if (nikInput && nikInput.value) return nikInput.value;
        return '012345';
    };

    // 11.1 Section Switcher Dropdowns inside Modals
    document.querySelectorAll('.section-switcher').forEach(select => {
        select.addEventListener('change', () => {
            const val = select.value;
            const modal = select.closest('.modal-card') || select.closest('.modal-backdrop') || document;
            const subforms = modal.querySelectorAll('.dynamic-subform');
            subforms.forEach(form => {
                if (form.getAttribute('data-section') === val) {
                    form.style.display = '';
                    // Trigger change on item select if present to prefill
                    const itemSelect = form.querySelector('select[id^="select-edit-"], select[id^="select-del-"]');
                    if (itemSelect) {
                        itemSelect.dispatchEvent(new Event('change'));
                    }
                } else {
                    form.style.display = 'none';
                }
            });
        });
    });

    // 11.2 Pre-select section & type when clicking quick action buttons
    document.querySelectorAll('[data-preselect-section], [data-preselect-type]').forEach(btn => {
        btn.addEventListener('click', () => {
            const section = btn.getAttribute('data-preselect-section');
            const targetModalId = btn.getAttribute('data-modal-target');
            const targetModal = targetModalId ? document.getElementById(targetModalId) : null;
            if (targetModal) {
                if (section) {
                    const switcher = targetModal.querySelector('.section-switcher');
                    if (switcher) {
                        switcher.value = section;
                        switcher.dispatchEvent(new Event('change'));
                    }
                    if (targetModalId === 'modal-tambah-review' && typeof window.switchTambahReviewSection === 'function') {
                        window.switchTambahReviewSection(section);
                    }
                    if (targetModalId === 'modal-edit-review' && typeof window.switchEditReviewSection === 'function') {
                        window.switchEditReviewSection(section);
                    }
                }
                const preselectType = btn.getAttribute('data-preselect-type');
                if (preselectType) {
                    const typeSelect = targetModal.querySelector('#tambah-gap-type, #tambah-idp-competency-type, #tambah-review-competency-type, #edit-review-competency-type');
                    if (typeSelect) {
                        typeSelect.value = preselectType;
                        typeSelect.dispatchEvent(new Event('change'));
                    }
                    if (targetModalId === 'modal-edit-review' || targetModalId === 'modal-hapus-review' || targetModalId === 'modal-edit-idp' || targetModalId === 'modal-hapus-idp') {
                        const selectItem = targetModal.querySelector('#select-edit-review-item, #select-del-review-item, #select-edit-idp-item, #select-del-idp-item, #select-edit-idp-b-item, #select-edit-idp-c-item, #select-del-idp-b-item, #select-del-idp-c-item');
                        if (selectItem) {
                            for (let i = 0; i < selectItem.options.length; i++) {
                                const opt = selectItem.options[i];
                                const optText = opt.textContent || '';
                                const optType = opt.getAttribute('data-type') || (optText.includes('[' + preselectType + ']') ? preselectType : '');
                                if (optType.toLowerCase() === preselectType.toLowerCase()) {
                                    selectItem.selectedIndex = i;
                                    selectItem.dispatchEvent(new Event('change'));
                                    break;
                                }
                            }
                        }
                    }
                }
            }
        });
    });

    // Sync review modal section switcher when opened from top toolbar
    document.querySelectorAll('[data-modal-target="modal-tambah-review"], [data-modal-target="modal-edit-review"]').forEach(btn => {
        if (!btn.hasAttribute('data-preselect-section')) {
            btn.addEventListener('click', () => {
                const targetModalId = btn.getAttribute('data-modal-target');
                const targetModal = document.getElementById(targetModalId);
                if (targetModal) {
                    const switcher = targetModal.querySelector('.section-switcher');
                    if (switcher) {
                        const sec = switcher.value || 'B';
                        if (targetModalId === 'modal-tambah-review' && typeof window.switchTambahReviewSection === 'function') {
                            window.switchTambahReviewSection(sec);
                        }
                        if (targetModalId === 'modal-edit-review' && typeof window.switchEditReviewSection === 'function') {
                            window.switchEditReviewSection(sec);
                        }
                    }
                }
            });
        }
    });

    // 11.3 C4 Kekuatan Utama: Pre-fill Edit and Action
    const selectEditC4 = document.getElementById('select-edit-c4-item');
    const formEditC4 = document.getElementById('form-edit-c4');
    const btnDeleteC4FromEdit = document.getElementById('btn-delete-c4-from-edit');
    const formDeleteC4Direct = document.getElementById('form-delete-c4-direct');

    if (selectEditC4 && formEditC4) {
        const updateC4Edit = () => {
            const opt = selectEditC4.selectedOptions[0];
            if (!opt) {
                if (btnDeleteC4FromEdit) btnDeleteC4FromEdit.style.display = 'none';
                return;
            }
            if (btnDeleteC4FromEdit) btnDeleteC4FromEdit.style.display = 'inline-flex';
            const id = opt.value;
            const nik = getCurrentEmployeeNik();
            formEditC4.action = `/karyawan/${nik}/key-strength/${id}`;
            const strInput = document.getElementById('edit-c4-strength');
            const descInput = document.getElementById('edit-c4-desc');
            const srcInput = document.getElementById('edit-c4-source');
            if (strInput) strInput.value = opt.getAttribute('data-strength') || '';
            if (descInput) descInput.value = opt.getAttribute('data-desc') || '';
            if (srcInput) srcInput.value = opt.getAttribute('data-source') || '';

            const docWrap = document.getElementById('edit-c4-doc-current-wrap');
            const docLink = document.getElementById('edit-c4-doc-link');
            const docRemove = document.getElementById('edit-c4-remove-doc');
            const docInput = document.getElementById('edit-c4-doc');

            if (docInput) docInput.value = '';
            if (docRemove) docRemove.checked = false;

            const docPath = opt.getAttribute('data-doc');
            const docUrl = opt.getAttribute('data-doc-url');
            const docExt = (opt.getAttribute('data-doc-ext') || '').toUpperCase();

            if (docWrap && docLink) {
                if (docPath && docUrl) {
                    docWrap.style.display = 'block';
                    docLink.href = docUrl;
                    docLink.innerHTML = `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block; vertical-align:middle; margin-right:4px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg><span>Lihat File (${docExt || 'Dokumen'})</span>`;
                } else {
                    docWrap.style.display = 'none';
                    docLink.href = '#';
                }
            }
        };
        selectEditC4.addEventListener('change', updateC4Edit);
        updateC4Edit();

        if (btnDeleteC4FromEdit && formDeleteC4Direct) {
            btnDeleteC4FromEdit.addEventListener('click', function() {
                const opt = selectEditC4.selectedOptions[0];
                if (!opt) return;
                const id = opt.value;
                const strName = opt.getAttribute('data-strength') || opt.textContent.trim();
                if (confirm(`Apakah Anda yakin ingin menghapus kekuatan utama "${strName}"?`)) {
                    const nik = getCurrentEmployeeNik();
                    formDeleteC4Direct.action = `/karyawan/${nik}/key-strength/${id}`;
                    formDeleteC4Direct.submit();
                }
            });
        }
    }

    // 11.4 C4 Kekuatan Utama: Pre-fill Delete Action
    const selectDelC4 = document.getElementById('select-del-c4-item');
    const formDelC4 = document.getElementById('form-hapus-c4');
    if (selectDelC4 && formDelC4) {
        const updateC4Del = () => {
            const id = selectDelC4.value;
            const nik = getCurrentEmployeeNik();
            formDelC4.action = `/karyawan/${nik}/key-strength/${id}`;
        };
        selectDelC4.addEventListener('change', updateC4Del);
        updateC4Del();
    }

    // Helper Sync Dropdown Periode (Bulan & Tahun 2 Digit)
    function setupPeriodPicker(monthId, yearId, hiddenId) {
        const m = document.getElementById(monthId);
        const y = document.getElementById(yearId);
        const h = document.getElementById(hiddenId);
        if (m && y && h) {
            const sync = () => {
                h.value = `${m.value}-${y.value}`;
            };
            m.addEventListener('change', sync);
            y.addEventListener('change', sync);
        }
    }
    setupPeriodPicker('add-c6-month', 'add-c6-year', 'add-c6-date-val');
    setupPeriodPicker('edit-c6-month', 'edit-c6-year', 'edit-c6-date');
    setupPeriodPicker('edit-c2-prev-month', 'edit-c2-prev-year', 'edit-c2-prev-val');
    setupPeriodPicker('edit-c2-last-month', 'edit-c2-last-year', 'edit-c2-last-val');
    setupPeriodPicker('add-c2-prev-month', 'add-c2-prev-year', 'add-c2-prev-val');
    setupPeriodPicker('add-c2-last-month', 'add-c2-last-year', 'add-c2-last-val');

    // 11.5 C6 Riwayat POTASS: Pre-fill Edit and Action
    const selectEditC6 = document.getElementById('select-edit-c6-item');
    const formEditC6 = document.getElementById('form-edit-c6');
    const btnDeleteC6FromEdit = document.getElementById('btn-delete-c6-from-edit');
    const formDeleteC6Direct = document.getElementById('form-delete-c6-direct');

    if (selectEditC6 && formEditC6) {
        const updateC6Edit = () => {
            const opt = selectEditC6.selectedOptions[0];
            if (!opt) {
                if (btnDeleteC6FromEdit) btnDeleteC6FromEdit.style.display = 'none';
                return;
            }
            if (btnDeleteC6FromEdit) btnDeleteC6FromEdit.style.display = 'inline-flex';
            const id = opt.value;
            const nik = getCurrentEmployeeNik();
            formEditC6.action = `/karyawan/${nik}/talent-assessment/${id}`;
            const dateInput = document.getElementById('edit-c6-date');
            const posInput = document.getElementById('edit-c6-pos');
            const assessorInput = document.getElementById('edit-c6-assessor');
            const rawDate = (opt.getAttribute('data-date') || '').trim();
            if (dateInput) {
                let isoDate = '';
                if (/^\d{4}-\d{2}-\d{2}$/.test(rawDate)) {
                    isoDate = rawDate;
                } else {
                    const monthsMap = {jan:'01',january:'01',feb:'02',february:'02',mar:'03',march:'03',apr:'04',april:'04',may:'05',mei:'05',jun:'06',june:'06',jul:'07',july:'07',aug:'08',august:'08',agu:'08',sep:'09',september:'09',oct:'10',october:'10',okt:'10',nov:'11',november:'11',dec:'12',december:'12',des:'12'};
                    const m1 = rawDate.match(/^(\d{1,2})[-\s]([a-zA-Z]+)[-\s](\d{4})$/);
                    const m2 = rawDate.match(/^([a-zA-Z]+)[-\s](\d{2,4})$/);
                    if (m1) {
                        const mm = monthsMap[m1[2].toLowerCase()] || '01';
                        isoDate = `${m1[3]}-${mm}-${m1[1].padStart(2, '0')}`;
                    } else if (m2) {
                        const mm = monthsMap[m2[1].toLowerCase()] || '01';
                        const yr = m2[2].length === 2 ? ('20' + m2[2]) : m2[2];
                        isoDate = `${yr}-${mm}-01`;
                    }
                }
                dateInput.value = isoDate;
            }
            const mSelect = document.getElementById('edit-c6-month');
            const ySelect = document.getElementById('edit-c6-year');
            if (mSelect && ySelect && rawDate) {
                const parts = rawDate.split('-');
                if (parts.length >= 2) {
                    mSelect.value = parts[0];
                    let yr = parts[1];
                    if (yr.length === 4) yr = yr.slice(-2);
                    ySelect.value = yr;
                }
            }
            if (posInput) {
                const rawPos = (opt.getAttribute('data-pos') || '').trim();
                posInput.value = rawPos;
                if (!posInput.value && rawPos) {
                    let matched = false;
                    for (let i = 0; i < posInput.options.length; i++) {
                        if (posInput.options[i].value.toLowerCase() === rawPos.toLowerCase()) {
                            posInput.selectedIndex = i;
                            matched = true;
                            break;
                        }
                    }
                    if (!matched) {
                        const optEl = document.createElement('option');
                        optEl.value = rawPos;
                        optEl.textContent = rawPos;
                        optEl.selected = true;
                        posInput.appendChild(optEl);
                    }
                }
            }
            if (assessorInput) assessorInput.value = opt.getAttribute('data-assessor') || 'HR Development';

            for (let i = 1; i <= 8; i++) {
                const bInput = document.getElementById(`edit-c6-b${i}`);
                if (bInput) {
                    bInput.value = opt.getAttribute(`data-b${i}`) || (i === 4 || i === 5 ? '3.0' : '4.0');
                }
            }
            if (typeof window.calcEditC6 === 'function') {
                window.calcEditC6();
            }
        };
        selectEditC6.addEventListener('change', updateC6Edit);
        updateC6Edit();

        if (btnDeleteC6FromEdit && formDeleteC6Direct) {
            btnDeleteC6FromEdit.addEventListener('click', function() {
                const opt = selectEditC6.selectedOptions[0];
                if (!opt) return;
                const id = opt.value;
                const dateLabel = opt.getAttribute('data-date') || opt.textContent.trim();
                if (confirm(`Apakah Anda yakin ingin menghapus data riwayat asesmen "${dateLabel}"?`)) {
                    const nik = getCurrentEmployeeNik();
                    formDeleteC6Direct.action = `/karyawan/${nik}/talent-assessment/${id}`;
                    formDeleteC6Direct.submit();
                }
            });
        }
    }

    // 11.6 C6 Riwayat POTASS: Pre-fill Delete Action
    const selectDelC6 = document.getElementById('select-del-c6-item');
    const formDelC6 = document.getElementById('form-hapus-c6');
    if (selectDelC6 && formDelC6) {
        const updateC6Del = () => {
            const id = selectDelC6.value;
            const nik = getCurrentEmployeeNik();
            formDelC6.action = `/karyawan/${nik}/talent-assessment/${id}`;
        };
        selectDelC6.addEventListener('change', updateC6Del);
        updateC6Del();
    }

    // 11.7 D2 Job Class Plan: Pre-fill Edit and Action
    const selectEditD2 = document.getElementById('select-edit-d2-item');
    const formEditD2 = document.getElementById('form-edit-d2');
    if (selectEditD2 && formEditD2) {
        const updateD2Edit = () => {
            const opt = selectEditD2.selectedOptions[0];
            if (!opt) return;
            const id = opt.value;
            const nik = getCurrentEmployeeNik();
            formEditD2.action = `/karyawan/${nik}/job-class-plan/${id}`;
            const yrInput = document.getElementById('edit-d2-year');
            const ageInput = document.getElementById('edit-d2-age');
            const jcInput = document.getElementById('edit-d2-class');
            const grInput = document.getElementById('edit-d2-grade');
            const typeInput = document.getElementById('edit-d2-type');
            const posInput = document.getElementById('edit-d2-targetpos');
            const deptInput = document.getElementById('edit-d2-targetdept');
            const notesInput = document.getElementById('edit-d2-notes');
            if (yrInput) yrInput.value = opt.getAttribute('data-year') || '';
            if (ageInput) ageInput.value = opt.getAttribute('data-age') || '';
            const d2Class = opt.getAttribute('data-class') || '';
            const d2Grade = opt.getAttribute('data-grade') || '';
            if (jcInput) {
                jcInput.value = d2Class;
                if (typeof jcInput._updateGrades === 'function') {
                    jcInput._updateGrades(d2Grade);
                } else if (grInput) {
                    grInput.value = d2Grade;
                }
            } else if (grInput) {
                grInput.value = d2Grade;
            }
            if (typeInput) typeInput.value = opt.getAttribute('data-type') || 'Kenaikan Pangkat Reguler';
            if (posInput) posInput.value = opt.getAttribute('data-targetpos') || '';
            if (deptInput) deptInput.value = opt.getAttribute('data-targetdept') || '';
            if (notesInput) notesInput.value = opt.getAttribute('data-notes') || '';
        };
        selectEditD2.addEventListener('change', updateD2Edit);
        updateD2Edit();
    }

    // 11.8 D2 Job Class Plan: Pre-fill Delete Action
    const selectDelD2 = document.getElementById('select-del-d2-item');
    const formDelD2 = document.getElementById('form-hapus-d2');
    if (selectDelD2 && formDelD2) {
        const updateD2Del = () => {
            const id = selectDelD2.value;
            const nik = getCurrentEmployeeNik();
            formDelD2.action = `/karyawan/${nik}/job-class-plan/${id}`;
        };
        selectDelD2.addEventListener('change', updateD2Del);
        updateD2Del();
    }

    // 11.9 E1 Succession Position: Pre-fill Edit, Action and Delete from Edit
    const selectEditE1 = document.getElementById('select-edit-e1-item');
    const formEditE1 = document.getElementById('form-edit-e1');
    const btnDeleteE1FromEdit = document.getElementById('btn-delete-e1-from-edit');
    if (selectEditE1 && formEditE1) {
        const updateE1Edit = () => {
            const opt = selectEditE1.selectedOptions[0];
            if (!opt || !opt.value) {
                if (btnDeleteE1FromEdit) btnDeleteE1FromEdit.style.display = 'none';
                return;
            }
            if (btnDeleteE1FromEdit) btnDeleteE1FromEdit.style.display = 'inline-flex';
            const id = opt.value;
            const nik = getCurrentEmployeeNik();
            formEditE1.action = `/karyawan/${nik}/succession-position/${id}`;
            const targetInput = document.getElementById('edit-e1-target');
            const deptInput = document.getElementById('edit-e1-dept');
            const levelInput = document.getElementById('edit-e1-level');
            const neededInput = document.getElementById('edit-e1-needed');
            const readInput = document.getElementById('edit-e1-readiness');
            const reasonInput = document.getElementById('edit-e1-reason');
            if (targetInput) targetInput.value = opt.getAttribute('data-target') || '';
            if (deptInput) deptInput.value = opt.getAttribute('data-dept') || '';
            if (levelInput) levelInput.value = opt.getAttribute('data-level') || '';
            if (neededInput) neededInput.value = opt.getAttribute('data-needed') || '';
            if (readInput) {
                const rawRead = (opt.getAttribute('data-readiness') || '').trim();
                const normRead = rawRead
                    .replace(/–/g, '-')
                    .replace(/^1-2\s*Tahun$/i, 'Siap 1-2 Tahun')
                    .replace(/^3-5\s*Tahun$/i, 'Siap 3-5 Tahun')
                    .replace(/^>\s*5\s*Tahun$/i, 'Siap >5 Tahun')
                    .replace(/^Siap\s+1-2\s*Tahun$/i, 'Siap 1-2 Tahun')
                    .replace(/^Siap\s+3-5\s*Tahun$/i, 'Siap 3-5 Tahun')
                    .replace(/^Siap\s+>\s*5\s*Tahun$/i, 'Siap >5 Tahun');
                readInput.value = normRead || 'Siap 3-5 Tahun';
            }
            if (reasonInput) reasonInput.value = opt.getAttribute('data-reason') || '';
        };
        selectEditE1.addEventListener('change', updateE1Edit);
        updateE1Edit();

        if (btnDeleteE1FromEdit) {
            btnDeleteE1FromEdit.addEventListener('click', function() {
                const opt = selectEditE1.selectedOptions[0];
                if (!opt || !opt.value) return;
                const posName = opt.getAttribute('data-target') || opt.textContent.trim();
                if (confirm(`Apakah Anda yakin ingin menghapus data posisi suksesi "${posName}"?`)) {
                    let formDel = document.getElementById('form-hapus-e1');
                    if (!formDel) {
                        formDel = document.createElement('form');
                        formDel.method = 'POST';
                        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        formDel.innerHTML = `<input type="hidden" name="_token" value="${csrf}"><input type="hidden" name="_method" value="DELETE">`;
                        document.body.appendChild(formDel);
                    }
                    const id = opt.value;
                    const nik = getCurrentEmployeeNik();
                    formDel.action = `/karyawan/${nik}/succession-position/${id}`;
                    formDel.submit();
                }
            });
        }
    }

    // 11.10 E1 Succession Position: Pre-fill Delete Action
    const selectDelE1 = document.getElementById('select-del-e1-item');
    const formDelE1 = document.getElementById('form-hapus-e1');
    if (selectDelE1 && formDelE1) {
        const updateE1Del = () => {
            const id = selectDelE1.value;
            const nik = getCurrentEmployeeNik();
            formDelE1.action = `/karyawan/${nik}/succession-position/${id}`;
        };
        selectDelE1.addEventListener('change', updateE1Del);
        updateE1Del();
    }

    // 11.11 E2 Succession Candidate: Pre-fill Edit, Action and Delete from Edit
    const selectEditE2 = document.getElementById('select-edit-e2-item');
    const formEditE2 = document.getElementById('form-edit-e2');
    const btnDeleteE2FromEdit = document.getElementById('btn-delete-e2-from-edit');
    if (selectEditE2 && formEditE2) {
        const updateE2Edit = () => {
            const opt = selectEditE2.selectedOptions[0];
            if (!opt || !opt.value) {
                if (btnDeleteE2FromEdit) btnDeleteE2FromEdit.style.display = 'none';
                return;
            }
            if (btnDeleteE2FromEdit) btnDeleteE2FromEdit.style.display = 'inline-flex';
            const id = opt.value;
            const nik = getCurrentEmployeeNik();
            formEditE2.action = `/karyawan/${nik}/succession-candidate/${id}`;
            const nrpInput = document.getElementById('edit-e2-nrp');
            const nameInput = document.getElementById('edit-e2-name');
            const rankInput = document.getElementById('edit-e2-ranking');
            const divInput = document.getElementById('edit-e2-division');
            const deptInput = document.getElementById('edit-e2-dept');
            const secInput = document.getElementById('edit-e2-section');
            const posInput = document.getElementById('edit-e2-pos');
            const readInput = document.getElementById('edit-e2-readiness');
            const neededInput = document.getElementById('edit-e2-needed');
            const notesInput = document.getElementById('edit-e2-notes');
            if (nrpInput) {
                const rawNrp = opt.getAttribute('data-nrp') || '';
                nrpInput.value = rawNrp === '-' ? '' : rawNrp;
            }
            if (nameInput) nameInput.value = opt.getAttribute('data-name') || '';
            if (rankInput) rankInput.value = opt.getAttribute('data-ranking') || '';
            if (divInput) {
                const rawDiv = opt.getAttribute('data-division') || '';
                divInput.value = rawDiv === '-' ? '' : rawDiv;
            }
            if (deptInput) deptInput.value = opt.getAttribute('data-dept') || '';
            if (secInput) {
                const rawSec = opt.getAttribute('data-section') || '';
                secInput.value = rawSec === '-' ? '' : rawSec;
            }
            if (posInput) posInput.value = opt.getAttribute('data-pos') || '';
            if (readInput) {
                const rawRead = (opt.getAttribute('data-readiness') || '').trim();
                const normRead = rawRead
                    .replace(/–/g, '-')
                    .replace(/^1-2\s*Tahun$/i, 'Siap 1-2 Tahun')
                    .replace(/^3-5\s*Tahun$/i, 'Siap 3-5 Tahun')
                    .replace(/^>\s*5\s*Tahun$/i, 'Siap >5 Tahun')
                    .replace(/^Siap\s+1-2\s*Tahun$/i, 'Siap 1-2 Tahun')
                    .replace(/^Siap\s+3-5\s*Tahun$/i, 'Siap 3-5 Tahun')
                    .replace(/^Siap\s+>\s*5\s*Tahun$/i, 'Siap >5 Tahun');
                readInput.value = normRead || 'Siap 3-5 Tahun';
            }
            if (neededInput) neededInput.value = opt.getAttribute('data-needed') || '';
            if (notesInput) notesInput.value = opt.getAttribute('data-notes') || '';
        };
        selectEditE2.addEventListener('change', updateE2Edit);
        updateE2Edit();

        if (btnDeleteE2FromEdit) {
            btnDeleteE2FromEdit.addEventListener('click', function() {
                const opt = selectEditE2.selectedOptions[0];
                if (!opt || !opt.value) return;
                const candName = opt.getAttribute('data-name') || opt.textContent.trim();
                if (confirm(`Apakah Anda yakin ingin menghapus data calon pengganti "${candName}"?`)) {
                    let formDel = document.getElementById('form-hapus-e2');
                    if (!formDel) {
                        formDel = document.createElement('form');
                        formDel.method = 'POST';
                        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        formDel.innerHTML = `<input type="hidden" name="_token" value="${csrf}"><input type="hidden" name="_method" value="DELETE">`;
                        document.body.appendChild(formDel);
                    }
                    const id = opt.value;
                    const nik = getCurrentEmployeeNik();
                    formDel.action = `/karyawan/${nik}/succession-candidate/${id}`;
                    formDel.submit();
                }
            });
        }
    }

    // 11.12 E2 Succession Candidate: Pre-fill Delete Action
    const selectDelE2 = document.getElementById('select-del-e2-item');
    const formDelE2 = document.getElementById('form-hapus-e2');
    if (selectDelE2 && formDelE2) {
        const updateE2Del = () => {
            const id = selectDelE2.value;
            const nik = getCurrentEmployeeNik();
            formDelE2.action = `/karyawan/${nik}/succession-candidate/${id}`;
        };
        selectDelE2.addEventListener('change', updateE2Del);
        updateE2Del();
    }

    // Refresh E1 and E2 edit forms when edit modal opens
    document.querySelectorAll('[data-modal-target="modal-edit-suksesi"]').forEach(btn => {
        btn.addEventListener('click', () => {
            if (selectEditE1) selectEditE1.dispatchEvent(new Event('change'));
            if (selectEditE2) selectEditE2.dispatchEvent(new Event('change'));
        });
    });

    // 11.13 Competency Gap: Pre-fill Edit and Action (Bagian B - Manajerial)
    const selectEditGapB = document.getElementById('select-edit-gap-b-item');
    const formEditGapB = document.getElementById('form-edit-gap-b');
    if (selectEditGapB && formEditGapB) {
        const updateGapEditB = () => {
            const opt = selectEditGapB.selectedOptions[0];
            if (!opt || !opt.value) return;
            const id = opt.value;
            const nik = getCurrentEmployeeNik();
            formEditGapB.action = `/karyawan/${nik}/competency-gap/${id}`;
            const compInput = document.getElementById('edit-gap-b-comp');
            const currInput = document.getElementById('edit-gap-b-curr');
            const currDescInput = document.getElementById('edit-gap-b-currdesc');
            const stdInput = document.getElementById('edit-gap-b-std');
            const stdDescInput = document.getElementById('edit-gap-b-stddesc');
            const impInput = document.getElementById('edit-gap-b-improvement');
            if (compInput) compInput.value = opt.getAttribute('data-comp') || '';
            if (currInput) currInput.value = opt.getAttribute('data-curr') || '1';
            if (currDescInput) currDescInput.value = opt.getAttribute('data-currdesc') || '';
            if (stdInput) stdInput.value = opt.getAttribute('data-std') || '1';
            if (stdDescInput) stdDescInput.value = opt.getAttribute('data-stddesc') || '';
            if (impInput) impInput.value = opt.getAttribute('data-improvement') || '';
        };
        selectEditGapB.addEventListener('change', updateGapEditB);
        updateGapEditB();
    }

    // 11.13b Competency Gap: Pre-fill Edit and Action (Bagian C - Technical)
    const selectEditGapC = document.getElementById('select-edit-gap-c-item');
    const formEditGapC = document.getElementById('form-edit-gap-c');
    if (selectEditGapC && formEditGapC) {
        const updateGapEditC = () => {
            const opt = selectEditGapC.selectedOptions[0];
            if (!opt || !opt.value) return;
            const id = opt.value;
            const nik = getCurrentEmployeeNik();
            formEditGapC.action = `/karyawan/${nik}/competency-gap/${id}`;
            const compInput = document.getElementById('edit-gap-c-comp');
            const currInput = document.getElementById('edit-gap-c-curr');
            const currDescInput = document.getElementById('edit-gap-c-currdesc');
            const stdInput = document.getElementById('edit-gap-c-std');
            const stdDescInput = document.getElementById('edit-gap-c-stddesc');
            const impInput = document.getElementById('edit-gap-c-improvement');
            if (compInput) compInput.value = opt.getAttribute('data-comp') || '';
            if (currInput) currInput.value = opt.getAttribute('data-curr') || '1';
            if (currDescInput) currDescInput.value = opt.getAttribute('data-currdesc') || '';
            if (stdInput) stdInput.value = opt.getAttribute('data-std') || '1';
            if (stdDescInput) stdDescInput.value = opt.getAttribute('data-stddesc') || '';
            if (impInput) impInput.value = opt.getAttribute('data-improvement') || '';
        };
        selectEditGapC.addEventListener('change', updateGapEditC);
        updateGapEditC();
    }

    // 11.13c Inline Delete Buttons in Edit Modal (Kiri Bawah)
    const btnHapusGapB = document.getElementById('btn-hapus-gap-b');
    if (btnHapusGapB) {
        btnHapusGapB.addEventListener('click', () => {
            const select = document.getElementById('select-edit-gap-b-item');
            if (!select || !select.value) {
                alert('Pilih data gap kompetensi manajerial yang ingin dihapus terlebih dahulu.');
                return;
            }
            const opt = select.selectedOptions[0];
            const compName = opt ? (opt.getAttribute('data-comp') || opt.textContent.trim()) : 'data ini';
            if (confirm(`Apakah Anda yakin ingin menghapus gap kompetensi manajerial "${compName}"?`)) {
                const formDel = document.getElementById('form-inline-hapus-gap');
                if (formDel) {
                    const nik = getCurrentEmployeeNik();
                    formDel.action = `/karyawan/${nik}/competency-gap/${select.value}`;
                    formDel.submit();
                }
            }
        });
    }

    const btnHapusGapC = document.getElementById('btn-hapus-gap-c');
    if (btnHapusGapC) {
        btnHapusGapC.addEventListener('click', () => {
            const select = document.getElementById('select-edit-gap-c-item');
            if (!select || !select.value) {
                alert('Pilih data gap kompetensi technical yang ingin dihapus terlebih dahulu.');
                return;
            }
            const opt = select.selectedOptions[0];
            const compName = opt ? (opt.getAttribute('data-comp') || opt.textContent.trim()) : 'data ini';
            if (confirm(`Apakah Anda yakin ingin menghapus gap kompetensi technical "${compName}"?`)) {
                const formDel = document.getElementById('form-inline-hapus-gap');
                if (formDel) {
                    const nik = getCurrentEmployeeNik();
                    formDel.action = `/karyawan/${nik}/competency-gap/${select.value}`;
                    formDel.submit();
                }
            }
        });
    }

    // Backwards-compatible legacy gap handlers
    const selectEditGap = document.getElementById('select-edit-gap-item');
    const formEditGap = document.getElementById('form-edit-gap-detail');
    if (selectEditGap && formEditGap) {
        const updateGapEdit = () => {
            const opt = selectEditGap.selectedOptions[0];
            if (!opt) return;
            const id = opt.value;
            const nik = getCurrentEmployeeNik();
            formEditGap.action = `/karyawan/${nik}/competency-gap/${id}`;
            const compInput = document.getElementById('edit-gap-comp');
            const typeInput = document.getElementById('edit-gap-type');
            const currInput = document.getElementById('edit-gap-curr');
            const currDescInput = document.getElementById('edit-gap-currdesc');
            const stdInput = document.getElementById('edit-gap-std');
            const stdDescInput = document.getElementById('edit-gap-stddesc');
            const impInput = document.getElementById('edit-gap-improvement');
            if (compInput) compInput.value = opt.getAttribute('data-comp') || '';
            if (typeInput) typeInput.value = opt.getAttribute('data-type') || 'Manajerial';
            if (currInput) currInput.value = opt.getAttribute('data-curr') || '1';
            if (currDescInput) currDescInput.value = opt.getAttribute('data-currdesc') || '';
            if (stdInput) stdInput.value = opt.getAttribute('data-std') || '1';
            if (stdDescInput) stdDescInput.value = opt.getAttribute('data-stddesc') || '';
            if (impInput) impInput.value = opt.getAttribute('data-improvement') || '';
        };
        selectEditGap.addEventListener('change', updateGapEdit);
        updateGapEdit();
    }

    const selectDelGap = document.getElementById('select-del-gap-item');
    const formDelGap = document.getElementById('form-hapus-gap');
    if (selectDelGap && formDelGap) {
        const updateGapDel = () => {
            const id = selectDelGap.value;
            const nik = getCurrentEmployeeNik();
            formDelGap.action = `/karyawan/${nik}/competency-gap/${id}`;
        };
        selectDelGap.addEventListener('change', updateGapDel);
        updateGapDel();
    }

    // Helper: Parse display date (e.g. "Jun 2026", "15 Jun 2026", "2026-06-01") to ISO "YYYY-MM-DD" for calendar inputs
    const parseToIsoDate = (str) => {
        if (!str) return '';
        str = str.trim();
        if (/^\d{4}-\d{2}-\d{2}$/.test(str)) {
            return str;
        }
        const monthMap = {
            'jan': '01', 'januari': '01', 'january': '01',
            'feb': '02', 'februari': '02', 'february': '02',
            'mar': '03', 'maret': '03', 'march': '03',
            'apr': '04', 'april': '04',
            'mei': '05', 'may': '05',
            'jun': '06', 'juni': '06', 'june': '06',
            'jul': '07', 'juli': '07', 'july': '07',
            'agu': '08', 'ags': '08', 'agust': '08', 'agustus': '08', 'aug': '08', 'august': '08',
            'sep': '09', 'sept': '09', 'september': '09',
            'okt': '10', 'oktober': '10', 'oct': '10', 'october': '10',
            'nov': '11', 'nop': '11', 'nopember': '11', 'november': '11',
            'des': '12', 'desember': '12', 'dec': '12', 'december': '12'
        };
        const matchDayMonthYear = str.match(/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/);
        if (matchDayMonthYear) {
            const day = matchDayMonthYear[1].padStart(2, '0');
            const moName = matchDayMonthYear[2].toLowerCase();
            const year = matchDayMonthYear[3];
            const month = monthMap[moName] || '01';
            return `${year}-${month}-${day}`;
        }
        const matchMonthYear = str.match(/^([A-Za-z]+)\s+(\d{4})$/);
        if (matchMonthYear) {
            const moName = matchMonthYear[1].toLowerCase();
            const year = matchMonthYear[2];
            const month = monthMap[moName] || '01';
            return `${year}-${month}-01`;
        }
        if (/^\d{4}$/.test(str)) {
            return `${str}-01-01`;
        }
        return '';
    };

    // 11.15 IDP Action Plan: Separate Handlers for Bagian B (Manajerial) & Bagian C (Technical)
    const setupIdpEditSubform = (prefix, selectId, formId, deleteBtnId) => {
        const selectItem = document.getElementById(selectId);
        const formElement = document.getElementById(formId);
        if (!selectItem || !formElement) return;

        const updateForm = () => {
            const opt = selectItem.selectedOptions[0];
            if (!opt || !opt.value) return;
            const id = opt.value;
            const nik = getCurrentEmployeeNik();
            formElement.action = `/karyawan/${nik}/idp-action-plan/${id}`;

            const compInput = document.getElementById(`${prefix}-comp`);
            const goalInput = document.getElementById(`${prefix}-goal`);
            const methodsInput = document.getElementById(`${prefix}-methods`);
            const progInput = document.getElementById(`${prefix}-program`);
            const picInput = document.getElementById(`${prefix}-pic`);
            const statusInput = document.getElementById(`${prefix}-status`);
            const startInput = document.getElementById(`${prefix}-start`);
            const endInput = document.getElementById(`${prefix}-end`);
            const indInput = document.getElementById(`${prefix}-indicator`);
            const indCustom = document.getElementById(`${prefix}-indicator-custom`);
            const progressInput = document.getElementById(`${prefix}-progress`);

            if (compInput) compInput.value = opt.getAttribute('data-comp') || '';
            if (goalInput) goalInput.value = opt.getAttribute('data-goal') || '';

            // Development methods
            const methodVal = opt.getAttribute('data-methods') || '';
            if (methodsInput) {
                let found = false;
                for (let i = 0; i < methodsInput.options.length; i++) {
                    if (methodsInput.options[i].value.toLowerCase() === methodVal.trim().toLowerCase()) {
                        methodsInput.selectedIndex = i;
                        found = true;
                        break;
                    }
                }
                if (!found && methodVal.trim()) {
                    const newOpt = new Option(methodVal, methodVal, true, true);
                    methodsInput.add(newOpt);
                }
            }

            if (progInput) progInput.value = opt.getAttribute('data-program') || '';

            // PIC supporter checkboxes (multi-select)
            const picVal = opt.getAttribute('data-pic') || '';
            const selectedPics = picVal.split(',').map(s => s.trim().toLowerCase()).filter(Boolean);

            // Remove any previously appended custom PIC labels
            formElement.querySelectorAll('.pic-custom-item').forEach(el => el.remove());

            const picCheckboxes = formElement.querySelectorAll('input[name="pic_supporter[]"]');
            const existingValues = [];
            picCheckboxes.forEach(cb => {
                existingValues.push(cb.value.trim().toLowerCase());
                cb.checked = selectedPics.includes(cb.value.trim().toLowerCase());
            });

            // Append extra checkboxes if data-pic contains items not in the default list
            const rawPics = picVal.split(',').map(s => s.trim()).filter(Boolean);
            const picGroup = formElement.querySelector('.pic-checkbox-group');
            if (picGroup) {
                rawPics.forEach(picItem => {
                    if (!existingValues.includes(picItem.toLowerCase())) {
                        const lbl = document.createElement('label');
                        lbl.className = 'pic-custom-item';
                        lbl.style.cssText = 'display:flex; align-items:center; gap:8px; font-size:12px; color:#334155; cursor:pointer; font-weight:500; margin:0; user-select:none;';
                        lbl.innerHTML = `<input type="checkbox" name="pic_supporter[]" value="${picItem}" checked class="idp-pic-checkbox" style="width:15px; height:15px; accent-color:#0284c7; cursor:pointer;"> <span>${picItem}</span>`;
                        picGroup.appendChild(lbl);
                    }
                });
                picGroup.style.borderColor = '#cbd5e1';
            }

            const feedback = formElement.querySelector('.pic-validation-feedback');
            if (feedback) feedback.style.display = 'none';

            if (statusInput) statusInput.value = opt.getAttribute('data-status') || 'On Progress';

            // Calendar Date Inputs (converted to ISO YYYY-MM-DD for <input type="date">)
            if (startInput) startInput.value = parseToIsoDate(opt.getAttribute('data-start') || '');
            if (endInput) endInput.value = parseToIsoDate(opt.getAttribute('data-end') || '');

            // Success indicator
            const indVal = opt.getAttribute('data-indicator') || '';
            if (indInput) {
                let found = false;
                for (let i = 0; i < indInput.options.length; i++) {
                    if (indInput.options[i].value !== 'custom' && indInput.options[i].value.trim().toLowerCase() === indVal.trim().toLowerCase()) {
                        indInput.selectedIndex = i;
                        found = true;
                        break;
                    }
                }
                if (!found && indVal.trim()) {
                    indInput.value = 'custom';
                    if (indCustom) {
                        indCustom.style.display = 'block';
                        indCustom.value = indVal;
                    }
                } else {
                    if (indCustom) {
                        indCustom.style.display = 'none';
                        indCustom.value = '';
                    }
                }
            }

            // Progress percent (Direct integer number input)
            const rawProg = String(opt.getAttribute('data-progress') || '0').replace(/[^0-9]/g, '');
            if (progressInput) {
                progressInput.value = rawProg !== '' ? parseInt(rawProg, 10) : 0;
            }
        };

        selectItem.addEventListener('change', updateForm);
        updateForm();

        const btnDel = document.getElementById(deleteBtnId);
        if (btnDel) {
            btnDel.onclick = (e) => {
                e.preventDefault();
                const opt = selectItem.selectedOptions[0];
                if (!opt || !opt.value) return;
                const id = opt.value;
                const nik = getCurrentEmployeeNik();
                const comp = opt.getAttribute('data-comp') || 'rencana aksi ini';
                if (confirm(`Apakah Anda yakin ingin menghapus rencana aksi IDP "${comp}"?`)) {
                    const delForm = document.createElement('form');
                    delForm.method = 'POST';
                    delForm.action = `/karyawan/${nik}/idp-action-plan/${id}`;
                    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    const tokenInput = document.querySelector('input[name="_token"]');
                    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : (tokenInput ? tokenInput.value : '');
                    delForm.innerHTML = `<input type="hidden" name="_token" value="${csrfToken}"><input type="hidden" name="_method" value="DELETE">`;
                    document.body.appendChild(delForm);
                    delForm.submit();
                }
            };
        }
    };

    setupIdpEditSubform('edit-idp-b', 'select-edit-idp-b-item', 'form-edit-idp-b', 'btn-delete-from-edit-idp-b');
    setupIdpEditSubform('edit-idp-c', 'select-edit-idp-c-item', 'form-edit-idp-c', 'btn-delete-from-edit-idp-c');

    // Delete / Reset IDP Summary (Bagian A) directly from Edit Modal
    const btnDelSummary = document.getElementById('btn-delete-from-edit-idp-summary');
    if (btnDelSummary) {
        btnDelSummary.addEventListener('click', (e) => {
            e.preventDefault();
            if (confirm('Apakah Anda yakin ingin menghapus / mereset data Ringkasan Kesiapan & Fokus IDP (Bagian A)?')) {
                const nik = getCurrentEmployeeNik();
                const resetForm = document.createElement('form');
                resetForm.method = 'POST';
                resetForm.action = `/karyawan/${nik}/idp/summary`;
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const tokenInput = document.querySelector('input[name="_token"]');
                const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : (tokenInput ? tokenInput.value : '');
                resetForm.innerHTML = `
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <input type="hidden" name="readiness_level" value="-">
                    <input type="hidden" name="idp_readiness_desc" value="-">
                    <input type="hidden" name="retirement_year" value="-">
                    <input type="hidden" name="idp_primary_goal" value="-">
                `;
                document.body.appendChild(resetForm);
                resetForm.submit();
            }
        });
    }

    // Validation: Require at least one PIC / Pendukung checkbox checked before submitting IDP forms
    ['form-tambah-idp-b', 'form-tambah-idp-c', 'form-edit-idp-b', 'form-edit-idp-c'].forEach(fId => {
        const formEl = document.getElementById(fId);
        if (formEl) {
            formEl.addEventListener('submit', (e) => {
                const checked = formEl.querySelectorAll('input[name="pic_supporter[]"]:checked');
                const feedback = formEl.querySelector('.pic-validation-feedback');
                const group = formEl.querySelector('.pic-checkbox-group');
                if (checked.length === 0) {
                    e.preventDefault();
                    if (feedback) feedback.style.display = 'block';
                    if (group) {
                        group.style.borderColor = '#ef4444';
                        group.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    return false;
                }
                if (feedback) feedback.style.display = 'none';
            });

            formEl.addEventListener('change', (e) => {
                if (e.target && e.target.name === 'pic_supporter[]') {
                    const checked = formEl.querySelectorAll('input[name="pic_supporter[]"]:checked');
                    const feedback = formEl.querySelector('.pic-validation-feedback');
                    const group = formEl.querySelector('.pic-checkbox-group');
                    if (checked.length > 0) {
                        if (feedback) feedback.style.display = 'none';
                        if (group) group.style.borderColor = '#cbd5e1';
                    }
                }
            });
        }
    });

    // Toggle custom indicator in IDP Tambah and Edit modals
    ['tambah-idp-b', 'tambah-idp-c', 'edit-idp-b', 'edit-idp-c'].forEach(prefix => {
        const indSelect = document.getElementById(`${prefix}-indicator`);
        const indCustom = document.getElementById(`${prefix}-indicator-custom`);
        if (indSelect && indCustom) {
            indSelect.addEventListener('change', () => {
                if (indSelect.value === 'custom') {
                    indCustom.style.display = 'block';
                    indCustom.focus();
                } else {
                    indCustom.style.display = 'none';
                }
            });
        }
    });

    // Auto-fill Goal when selecting existing competency in Tambah IDP Bagian B & C
    const setupTambahGoalAutofill = (prefix, selectEditId) => {
        const compInput = document.getElementById(`${prefix}-competency`);
        const goalTextarea = document.getElementById(`${prefix}-goal`);
        const selectEdit = document.getElementById(selectEditId);
        if (compInput && goalTextarea && selectEdit) {
            compInput.addEventListener('change', () => {
                const entered = compInput.value.trim().toLowerCase();
                if (!entered) return;
                for (let i = 0; i < selectEdit.options.length; i++) {
                    const opt = selectEdit.options[i];
                    const optComp = (opt.getAttribute('data-comp') || '').trim().toLowerCase();
                    if (optComp === entered) {
                        const optGoal = opt.getAttribute('data-goal') || '';
                        if (optGoal && !goalTextarea.value.trim()) {
                            goalTextarea.value = optGoal;
                        }
                        break;
                    }
                }
            });
        }
    };
    setupTambahGoalAutofill('tambah-idp-b', 'select-edit-idp-b-item');
    setupTambahGoalAutofill('tambah-idp-c', 'select-edit-idp-c-item');

    // 11.16 IDP Action Plan: Pre-fill Delete Action for Bagian B & Bagian C
    const setupIdpDel = (selectId, formId) => {
        const selectDel = document.getElementById(selectId);
        const formDel = document.getElementById(formId);
        if (selectDel && formDel) {
            const updateDel = () => {
                const id = selectDel.value;
                const nik = getCurrentEmployeeNik();
                if (id) {
                    formDel.action = `/karyawan/${nik}/idp-action-plan/${id}`;
                }
            };
            selectDel.addEventListener('change', updateDel);
            updateDel();
        }
    };
    setupIdpDel('select-del-idp-b-item', 'form-hapus-idp-b');
    setupIdpDel('select-del-idp-c-item', 'form-hapus-idp-c');

    // 11.17 Development Review: Pre-fill Edit and Action
    const selectEditReview = document.getElementById('select-edit-review-item');
    const formEditReview = document.getElementById('form-edit-review');
    if (selectEditReview && formEditReview) {
        const updateReviewEdit = () => {
            const opt = selectEditReview.selectedOptions[0];
            if (!opt) return;
            const id = opt.value;
            const nik = getCurrentEmployeeNik();
            formEditReview.action = `/karyawan/${nik}/development-review/${id}`;
            const compInput = document.getElementById('edit-review-comp');
            const typeInput = document.getElementById('edit-review-competency-type');
            const periodInput = document.getElementById('edit-review-period');
            const prevInput = document.getElementById('edit-review-prev');
            const currInput = document.getElementById('edit-review-curr');
            const targetInput = document.getElementById('edit-review-target');
            const statusInput = document.getElementById('edit-review-status');
            const notesInput = document.getElementById('edit-review-notes');

            if (typeInput) typeInput.value = opt.getAttribute('data-type') || 'Manajerial';
            if (compInput) compInput.value = opt.getAttribute('data-comp') || '';
            if (periodInput) periodInput.value = opt.getAttribute('data-period') || '';
            if (prevInput) prevInput.value = opt.getAttribute('data-prev') || '0';
            if (currInput) currInput.value = opt.getAttribute('data-curr') || '0';
            if (targetInput) targetInput.value = opt.getAttribute('data-target') || '0';
            if (statusInput) statusInput.value = opt.getAttribute('data-status') || '';
            if (notesInput) notesInput.value = opt.getAttribute('data-notes') || '';
        };
        selectEditReview.addEventListener('change', updateReviewEdit);
        updateReviewEdit();
    }

    // 11.18 Development Review: Pre-fill Delete Action
    const selectDelReview = document.getElementById('select-del-review-item');
    const formDelReview = document.getElementById('form-hapus-review');
    if (selectDelReview && formDelReview) {
        const updateReviewDel = () => {
            const id = selectDelReview.value;
            const nik = getCurrentEmployeeNik();
            formDelReview.action = `/karyawan/${nik}/development-review/${id}`;
        };
        selectDelReview.addEventListener('change', updateReviewDel);
        updateReviewDel();
    }
});

// Global Modal Control Functions
window.openModal = function(modalId) {
    const modal = (typeof modalId === 'string') ? document.getElementById(modalId) : modalId;
    if (modal) {
        modal.style.display = 'flex';
        modal.classList.add('show');
    }
};

window.closeModal = function(modalId) {
    const modal = (typeof modalId === 'string') ? document.getElementById(modalId) : modalId;
    if (modal) {
        modal.classList.remove('show');
        modal.style.display = 'none';
    }
};

window.openEditReviewModal = function(id) {
    const modal = document.getElementById('modal-edit-review');
    const select = document.getElementById('select-edit-review-item');
    if (select) {
        select.value = id;
        select.dispatchEvent(new Event('change'));
    }
    if (modal) {
        modal.style.display = 'flex';
        modal.classList.add('show');
    }
};

window.openDeleteReviewModal = function(id) {
    const modal = document.getElementById('modal-hapus-review');
    const select = document.getElementById('select-del-review-item');
    if (select) {
        select.value = id;
        select.dispatchEvent(new Event('change'));
    }
    if (modal) {
        modal.style.display = 'flex';
        modal.classList.add('show');
    }
};

// ==========================================================================
// Interactive Avatar Cropper & Position Adjuster
// ==========================================================================
(function() {
    let cropCanvas = null;
    let cropCtx = null;
    let cropImage = null;
    let cropState = {
        x: 0,
        y: 0,
        scale: 1,
        rotation: 0,
        isDragging: false,
        dragStartX: 0,
        dragStartY: 0,
        initialScale: 1
    };

    let activeInputElem = null;
    let activeHiddenInput = null;
    let activePreviewImg = null;
    let activeContainer = null;

    function initCropper() {
        cropCanvas = document.getElementById('crop-canvas');
        if (!cropCanvas) return;
        cropCtx = cropCanvas.getContext('2d');

        const wrapper = document.getElementById('crop-canvas-wrapper');
        const zoomRange = document.getElementById('crop-zoom-range');
        const zoomText = document.getElementById('zoom-level-text');
        const btnZoomIn = document.getElementById('btn-zoom-in');
        const btnZoomOut = document.getElementById('btn-zoom-out');
        const btnRotate = document.getElementById('btn-rotate-crop');
        const btnReset = document.getElementById('btn-reset-crop');
        const btnApply = document.getElementById('btn-apply-crop');
        const btnCancel = document.getElementById('btn-cancel-crop');
        const btnClose = document.getElementById('btn-close-cropper');

        // Mouse Drag Handlers
        wrapper.addEventListener('mousedown', (e) => {
            cropState.isDragging = true;
            cropState.dragStartX = e.clientX - cropState.x;
            cropState.dragStartY = e.clientY - cropState.y;
            wrapper.style.cursor = 'grabbing';
        });

        window.addEventListener('mousemove', (e) => {
            if (!cropState.isDragging) return;
            cropState.x = e.clientX - cropState.dragStartX;
            cropState.y = e.clientY - cropState.dragStartY;
            drawCropCanvas();
        });

        window.addEventListener('mouseup', () => {
            if (cropState.isDragging) {
                cropState.isDragging = false;
                if (wrapper) wrapper.style.cursor = 'grab';
            }
        });

        // Touch Handlers for Mobile / Touchpad
        wrapper.addEventListener('touchstart', (e) => {
            if (e.touches.length === 1) {
                cropState.isDragging = true;
                cropState.dragStartX = e.touches[0].clientX - cropState.x;
                cropState.dragStartY = e.touches[0].clientY - cropState.y;
            }
        }, { passive: true });

        window.addEventListener('touchmove', (e) => {
            if (!cropState.isDragging || e.touches.length !== 1) return;
            cropState.x = e.touches[0].clientX - cropState.dragStartX;
            cropState.y = e.touches[0].clientY - cropState.dragStartY;
            drawCropCanvas();
        }, { passive: true });

        window.addEventListener('touchend', () => {
            cropState.isDragging = false;
        });

        // Mouse Wheel Zoom
        wrapper.addEventListener('wheel', (e) => {
            e.preventDefault();
            const delta = e.deltaY < 0 ? 0.08 : -0.08;
            setZoom(cropState.scale + delta);
        }, { passive: false });

        // Zoom Controls
        if (zoomRange) {
            zoomRange.addEventListener('input', (e) => {
                setZoom(parseFloat(e.target.value));
            });
        }

        if (btnZoomIn) {
            btnZoomIn.addEventListener('click', () => setZoom(cropState.scale + 0.15));
        }

        if (btnZoomOut) {
            btnZoomOut.addEventListener('click', () => setZoom(cropState.scale - 0.15));
        }

        if (btnRotate) {
            btnRotate.addEventListener('click', () => {
                cropState.rotation = (cropState.rotation + 90) % 360;
                drawCropCanvas();
            });
        }

        if (btnReset) {
            btnReset.addEventListener('click', resetCropState);
        }

        // Apply Cropped Image
        if (btnApply) {
            btnApply.addEventListener('click', applyCroppedImage);
        }

        // Cancel / Close Handlers
        const closeCropper = () => {
            window.closeModal('modal-cropper-avatar');
        };

        if (btnCancel) btnCancel.addEventListener('click', closeCropper);
        if (btnClose) btnClose.addEventListener('click', closeCropper);
    }

    function setZoom(val) {
        const min = 0.2;
        const max = 4.0;
        cropState.scale = Math.max(min, Math.min(max, val));
        const zoomRange = document.getElementById('crop-zoom-range');
        const zoomText = document.getElementById('zoom-level-text');
        if (zoomRange) zoomRange.value = cropState.scale;
        if (zoomText) zoomText.textContent = `${Math.round(cropState.scale * 100)}%`;
        drawCropCanvas();
    }

    function resetCropState() {
        if (!cropImage) return;
        cropState.x = 0;
        cropState.y = 0;
        cropState.rotation = 0;
        // Fit viewport circle (240px diameter)
        const minDim = Math.min(cropImage.width, cropImage.height);
        const fitScale = Math.max(240 / minDim, 0.5);
        cropState.initialScale = fitScale;
        setZoom(fitScale);
    }

    function drawCropCanvas() {
        if (!cropCtx || !cropImage) return;

        const cw = cropCanvas.width;
        const ch = cropCanvas.height;

        cropCtx.clearRect(0, 0, cw, ch);
        cropCtx.save();

        // Center transform
        cropCtx.translate(cw / 2 + cropState.x, ch / 2 + cropState.y);
        cropCtx.rotate((cropState.rotation * Math.PI) / 180);
        cropCtx.scale(cropState.scale, cropState.scale);

        // Draw image centered
        cropCtx.drawImage(
            cropImage,
            -cropImage.width / 2,
            -cropImage.height / 2,
            cropImage.width,
            cropImage.height
        );

        cropCtx.restore();

        // Update real-time previews
        updateLivePreviews();
    }

    function updateLivePreviews() {
        // Stencil circle is centered at (170, 170) with diameter 240, from (50, 50) to (290, 290)
        const srcX = 50;
        const srcY = 50;
        const srcSize = 240;

        // 1. Large Preview (100x100)
        const pLarge = document.getElementById('crop-preview-large');
        if (pLarge) {
            const ctxL = pLarge.getContext('2d');
            ctxL.clearRect(0, 0, 100, 100);
            ctxL.save();
            ctxL.beginPath();
            ctxL.arc(50, 50, 50, 0, Math.PI * 2);
            ctxL.clip();
            ctxL.drawImage(cropCanvas, srcX, srcY, srcSize, srcSize, 0, 0, 100, 100);
            ctxL.restore();
        }

        // 2. Small Preview (40x40)
        const pSmall = document.getElementById('crop-preview-small');
        if (pSmall) {
            const ctxS = pSmall.getContext('2d');
            ctxS.clearRect(0, 0, 40, 40);
            ctxS.save();
            ctxS.beginPath();
            ctxS.arc(20, 20, 20, 0, Math.PI * 2);
            ctxS.clip();
            ctxS.drawImage(cropCanvas, srcX, srcY, srcSize, srcSize, 0, 0, 40, 40);
            ctxS.restore();
        }
    }

    function applyCroppedImage() {
        if (!cropCanvas) return;

        // Render high-res 400x400 output canvas
        const exportCanvas = document.createElement('canvas');
        exportCanvas.width = 400;
        exportCanvas.height = 400;
        const expCtx = exportCanvas.getContext('2d');

        // Draw cropped circular area scaled up
        expCtx.drawImage(cropCanvas, 50, 50, 240, 240, 0, 0, 400, 400);

        const croppedDataUrl = exportCanvas.toDataURL('image/jpeg', 0.85);

        // Replace original multi-MB file input with compressed 400x400 JPEG so Vercel never blocks large multipart/base64 payloads
        let replacedFileInput = false;
        if (activeInputElem && typeof DataTransfer !== 'undefined') {
            try {
                const byteString = atob(croppedDataUrl.split(',')[1]);
                const ab = new ArrayBuffer(byteString.length);
                const ia = new Uint8Array(ab);
                for (let i = 0; i < byteString.length; i++) {
                    ia[i] = byteString.charCodeAt(i);
                }
                const blob = new Blob([ab], { type: 'image/jpeg' });
                const file = new File([blob], 'avatar_cropped.jpg', { type: 'image/jpeg' });
                const dt = new DataTransfer();
                dt.items.add(file);
                activeInputElem.files = dt.files;
                replacedFileInput = true;
            } catch (e) {
                replacedFileInput = false;
            }
        }

        // Populate hidden input only as fallback if DataTransfer is unavailable
        if (activeHiddenInput) {
            activeHiddenInput.value = replacedFileInput ? '' : croppedDataUrl;
        }

        // Update preview image
        if (activePreviewImg) {
            activePreviewImg.src = croppedDataUrl;
        }

        // Show container if applicable
        if (activeContainer) {
            activeContainer.style.display = 'flex';
        }

        // If from modal-ubah-foto, clear preset selection
        const presetInput = document.getElementById('input-preset-avatar');
        if (presetInput) presetInput.value = '';
        document.querySelectorAll('.preset-avatar-option').forEach(el => el.classList.remove('active'));

        window.closeModal('modal-cropper-avatar');
    }

    window.openCropperForInput = function(inputElem, hiddenSelector, previewImgSelector, containerSelector) {
        if (!inputElem.files || !inputElem.files[0]) return;

        activeInputElem = inputElem;
        activeHiddenInput = document.querySelector(hiddenSelector);
        activePreviewImg = document.querySelector(previewImgSelector);
        activeContainer = containerSelector ? document.querySelector(containerSelector) : null;

        const file = inputElem.files[0];
        const reader = new FileReader();

        reader.onload = function(e) {
            cropImage = new Image();
            cropImage.onload = function() {
                if (!cropCanvas) {
                    initCropper();
                }
                resetCropState();
                window.openModal('modal-cropper-avatar');
                drawCropCanvas();
            };
            cropImage.src = e.target.result;
        };

        reader.readAsDataURL(file);
    };

    // DOM Ready hook
    document.addEventListener('DOMContentLoaded', initCropper);
})();

// Avatar Form Trigger Handlers
window.previewTambahAvatar = function(input) {
    window.openCropperForInput(
        input,
        '#tambah-avatar-cropped-input',
        '#preview-tambah-avatar-img',
        '#preview-tambah-avatar-container'
    );
};

window.previewEditAvatar = function(input) {
    window.openCropperForInput(
        input,
        '#edit-avatar-cropped-input',
        '#preview-edit-avatar-img',
        '#preview-edit-avatar-container'
    );
};

window.handleModalAvatarChange = function(input) {
    window.openCropperForInput(
        input,
        '#modal-avatar-cropped-input',
        '#avatar-preview-display',
        null
    );
};

window.selectPresetAvatar = function(path, element) {
    const display = document.getElementById('avatar-preview-display');
    if (display) {
        display.src = path;
    }

    const presetInput = document.getElementById('input-preset-avatar');
    if (presetInput) {
        presetInput.value = path;
    }

    // Clear cropped base64 & file input
    const croppedInput = document.getElementById('modal-avatar-cropped-input');
    if (croppedInput) croppedInput.value = '';

    const fileInput = document.getElementById('modal-avatar-file-input');
    if (fileInput) {
        fileInput.value = '';
    }

    document.querySelectorAll('.preset-avatar-option').forEach(el => el.classList.remove('active'));
    if (element) {
        element.classList.add('active');
    }
};

window.prefillPerfModal = function(year, rating, notes) {
    const yearInput = document.getElementById('input-modal-perf-year');
    const ratingInput = document.getElementById('input-modal-perf-rating');
    const notesInput = document.getElementById('input-modal-perf-notes');
    if (yearInput) yearInput.value = year;
    if (ratingInput) ratingInput.value = rating;
    if (notesInput) notesInput.value = notes;
    if (yearInput) {
        yearInput.focus();
        yearInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
};

// ==========================================
// 12. TALENT SNAPSHOT FORMULAS (C1, C5, C6)
// ==========================================

// 12.1 C1: Performance 3 Tahun Terakhir (C1.xlsx)
document.addEventListener('DOMContentLoaded', () => {
    const ratingToPoints = (rating) => {
        if (!rating) return 0;
        const r = rating.trim().toUpperCase();
        if (r === 'S') return 8;
        if (r === 'AS') return 7;
        if (r === 'A') return 6;
        if (r === 'B+') return 5;
        if (r === 'B') return 4;
        if (r === '-') return 0;
        if (r === 'C') return 2;
        if (r === 'K') return 1;
        if (r === 'IST' || r === 'A+') return 8;
        if (r === 'BS+') return 7;
        if (r === 'BS') return 6;
        if (r === 'C+') return 3;
        if (r === 'D' || r === 'E') return 1;
        return 0;
    };

    const curInput = document.getElementById('input-c1-current');

    const updateC1Calc = () => {
        const ratingSelects = document.querySelectorAll('#form-edit-c1 .c1-rating-select');
        if (!ratingSelects || ratingSelects.length === 0) return;

        let total = 0;
        let lastVal = '';
        ratingSelects.forEach((sel) => {
            total += ratingToPoints(sel.value);
            lastVal = sel.value;
        });

        const elTotal = document.getElementById('c1-preview-total');
        if (elTotal) elTotal.textContent = total;

        let barisCode = 'R0';
        if (total >= 21) {
            barisCode = 'R3';
        } else if (total >= 16) {
            barisCode = 'R2';
        } else if (total >= 12) {
            barisCode = 'R1';
        }

        const elBaris = document.getElementById('c1-preview-baris');
        if (elBaris) elBaris.textContent = barisCode;

        if (curInput && lastVal) curInput.value = lastVal;
    };

    const ratingSelects = document.querySelectorAll('#form-edit-c1 .c1-rating-select');
    if (ratingSelects.length > 0) {
        ratingSelects.forEach(s => s.addEventListener('change', updateC1Calc));
        updateC1Calc();
    }

    // 12.2 C5: Flying Risk Assessment (C5flyrisk.png)
    const growthSel = document.getElementById('edit-c5-growth');
    const marketSel = document.getElementById('edit-c5-market');
    const compSel = document.getElementById('edit-c5-comp');

    const updateC5Calc = () => {
        if (!growthSel || !marketSel || !compSel) return;
        const optGrowth = growthSel.selectedOptions[0];
        const optMarket = marketSel.selectedOptions[0];
        const optComp = compSel.selectedOptions[0];

        const p1 = optGrowth ? parseInt(optGrowth.getAttribute('data-pts') || '0', 10) : 0;
        const p2 = optMarket ? parseInt(optMarket.getAttribute('data-pts') || '0', 10) : 0;
        const p3 = optComp ? parseInt(optComp.getAttribute('data-pts') || '0', 10) : 0;

        const total = p1 + p2 + p3;
        const elTotal = document.getElementById('c5-preview-total');
        if (elTotal) elTotal.textContent = total;

        let level = 'Low Risk';
        let badgeClass = 'badge-green';
        let interp = 'Employee is highly likely to stay. Minimal intervention needed.';

        if (total <= 2) {
            level = 'Low Risk';
            badgeClass = 'badge-green';
            interp = 'Employee is highly likely to stay. Minimal intervention needed.';
        } else if (total <= 4) {
            level = 'Moderate Risk';
            badgeClass = 'badge-orange';
            interp = 'Employee may have some concerns but is not actively looking to leave. Engagement and career development efforts recommended.';
        } else {
            level = 'High Risk';
            badgeClass = 'badge-red';
            interp = 'Employee shows multiple risk factors and could leave within the next 6-12 months. Proactive retention strategies needed.';
        }

        const elBadge = document.getElementById('c5-preview-badge');
        if (elBadge) {
            elBadge.className = badgeClass;
            elBadge.textContent = level;
        }

        const elInterp = document.getElementById('c5-preview-interpretation');
        if (elInterp) elInterp.textContent = interp;
    };

    if (growthSel && marketSel && compSel) {
        [growthSel, marketSel, compSel].forEach(s => s.addEventListener('change', updateC5Calc));
        updateC5Calc();
    }

    // 12.2b C5: Flying Risk Live Calculation for Add Modal
    const growthAddSel = document.getElementById('add-c5-growth');
    const marketAddSel = document.getElementById('add-c5-market');
    const compAddSel = document.getElementById('add-c5-comp');

    const updateC5AddCalc = () => {
        if (!growthAddSel || !marketAddSel || !compAddSel) return;
        const optGrowth = growthAddSel.selectedOptions[0];
        const optMarket = marketAddSel.selectedOptions[0];
        const optComp = compAddSel.selectedOptions[0];

        const p1 = optGrowth ? parseInt(optGrowth.getAttribute('data-pts') || '0', 10) : 0;
        const p2 = optMarket ? parseInt(optMarket.getAttribute('data-pts') || '0', 10) : 0;
        const p3 = optComp ? parseInt(optComp.getAttribute('data-pts') || '0', 10) : 0;

        const total = p1 + p2 + p3;
        const elTotal = document.getElementById('add-c5-preview-total');
        if (elTotal) elTotal.textContent = total;

        let level = 'Low Risk';
        let badgeClass = 'badge-green';
        let interp = 'Employee is highly likely to stay. Minimal intervention needed.';

        if (total <= 2) {
            level = 'Low Risk';
            badgeClass = 'badge-green';
            interp = 'Employee is highly likely to stay. Minimal intervention needed.';
        } else if (total <= 4) {
            level = 'Moderate Risk';
            badgeClass = 'badge-orange';
            interp = 'Employee may have some concerns but is not actively looking to leave. Engagement and career development efforts recommended.';
        } else {
            level = 'High Risk';
            badgeClass = 'badge-red';
            interp = 'Employee shows multiple risk factors and could leave within the next 6-12 months. Proactive retention strategies needed.';
        }

        const elBadge = document.getElementById('add-c5-preview-badge');
        if (elBadge) {
            elBadge.className = badgeClass;
            elBadge.textContent = level;
        }

        const elInterp = document.getElementById('add-c5-preview-interpretation');
        if (elInterp) elInterp.textContent = interp;
    };

    if (growthAddSel && marketAddSel && compAddSel) {
        [growthAddSel, marketAddSel, compAddSel].forEach(s => s.addEventListener('change', updateC5AddCalc));
        updateC5AddCalc();
    }

    // 12.3 C6: Behavior Competencies Calculator (C6.xlsx)
    const weights = [0.15, 0.15, 0.10, 0.10, 0.10, 0.15, 0.10, 0.15];

    const calcCompetencies = (prefix) => {
        const isAdd = prefix === 'add';
        const inputs = isAdd
            ? document.querySelectorAll('.c6-calc-input-add')
            : document.querySelectorAll('.c6-calc-input-edit');

        if (!inputs || inputs.length < 8) return;

        let weighted = 0;
        inputs.forEach((inp, idx) => {
            const val = parseFloat(inp.value) || 0;
            const w = weights[idx] || 0.1;
            weighted += (val * w);
        });

        const pct = (weighted / 5.0) * 100.0;

        let kolom = 'C0';
        let cat = 'Below Average';
        if (pct >= 71.0) {
            kolom = 'C3';
            cat = 'High';
        } else if (pct >= 61.0) {
            kolom = 'C2';
            cat = 'Average';
        } else if (pct >= 50.0) {
            kolom = 'C1';
            cat = 'Average';
        } else {
            kolom = 'C0';
            cat = 'Below Average';
        }

        const elWeighted = document.getElementById(`${prefix}-c6-preview-weighted`);
        const elPct = document.getElementById(`${prefix}-c6-preview-percentage`);
        const elKolom = document.getElementById(`${prefix}-c6-preview-kolom`);
        const elCat = document.getElementById(`${prefix}-c6-preview-category`);

        if (elWeighted) elWeighted.textContent = weighted.toFixed(2);
        if (elPct) elPct.textContent = `${pct.toFixed(1)}%`;
        if (elKolom) elKolom.textContent = kolom;
        if (elCat) elCat.textContent = cat;
    };

    window.calcAddC6 = () => calcCompetencies('add');
    window.calcEditC6 = () => calcCompetencies('edit');

    document.querySelectorAll('.c6-calc-input-add').forEach(inp => {
        inp.addEventListener('input', window.calcAddC6);
        inp.addEventListener('change', window.calcAddC6);
    });

    document.querySelectorAll('.c6-calc-input-edit').forEach(inp => {
        inp.addEventListener('input', window.calcEditC6);
        inp.addEventListener('change', window.calcEditC6);
    });

    // Auto-update category & talent pool when changing HAV box in edit modal
    const selHavBoxEdit = document.getElementById('select-hav-box-edit');
    const inpHavCatEdit = document.getElementById('input-hav-cat-edit');
    const selHavTpEdit = document.getElementById('select-hav-tp-edit');
    if (selHavBoxEdit) {
        selHavBoxEdit.addEventListener('change', () => {
            const opt = selHavBoxEdit.selectedOptions[0];
            if (opt) {
                if (inpHavCatEdit && opt.getAttribute('data-name')) {
                    inpHavCatEdit.value = opt.getAttribute('data-name');
                }
                if (selHavTpEdit && opt.getAttribute('data-tp')) {
                    selHavTpEdit.value = opt.getAttribute('data-tp');
                }
            }
        });
    }

    // Auto-update category & talent pool when changing HAV box in add modal
    const selHavBoxAdd = document.getElementById('select-hav-box-add');
    const inpHavCatAdd = document.getElementById('input-hav-cat-add');
    const selHavTpAdd = document.getElementById('select-hav-tp-add');
    if (selHavBoxAdd) {
        selHavBoxAdd.addEventListener('change', () => {
            const opt = selHavBoxAdd.selectedOptions[0];
            if (opt) {
                if (inpHavCatAdd && opt.getAttribute('data-name')) {
                    inpHavCatAdd.value = opt.getAttribute('data-name');
                }
                if (selHavTpAdd && opt.getAttribute('data-tp')) {
                    selHavTpAdd.value = opt.getAttribute('data-tp');
                }
            }
        });
    }

    // --------------------------------------------------------------------------
    // 13. Collapsible & Resizable Sidebar (Geser / Ciutkan Sidebar)
    // --------------------------------------------------------------------------
    const appSidebar = document.getElementById('app-sidebar');
    const sidebarToggleBtn = document.getElementById('sidebar-toggle-btn');
    const sidebarResizer = document.getElementById('sidebar-resizer');

    if (appSidebar && sidebarToggleBtn) {
        const toggleSidebar = (shouldCollapse) => {
            const isCurrentlyCollapsed = appSidebar.classList.contains('collapsed');
            const willCollapse = shouldCollapse !== undefined ? shouldCollapse : !isCurrentlyCollapsed;

            // Animate only during toggle action
            appSidebar.classList.add('is-toggling');
            setTimeout(() => {
                appSidebar.classList.remove('is-toggling');
            }, 260);

            if (willCollapse) {
                appSidebar.classList.add('collapsed');
                document.documentElement.classList.add('sidebar-is-collapsed');
                appSidebar.style.removeProperty('width');
                appSidebar.style.removeProperty('min-width');
                appSidebar.style.removeProperty('max-width');
                sidebarToggleBtn.setAttribute('title', 'Perluas Sidebar (Geser ke Kanan)');
                try { localStorage.setItem('mapin_sidebar_collapsed', 'true'); } catch (err) {}
                document.cookie = "mapin_sidebar_collapsed=true; path=/; max-age=31536000; SameSite=Lax";
            } else {
                appSidebar.classList.remove('collapsed');
                document.documentElement.classList.remove('sidebar-is-collapsed');
                try {
                    const savedWidth = localStorage.getItem('mapin_sidebar_width');
                    if (savedWidth && parseInt(savedWidth) >= 280) {
                        appSidebar.style.width = savedWidth + 'px';
                        appSidebar.style.minWidth = savedWidth + 'px';
                        appSidebar.style.maxWidth = savedWidth + 'px';
                    } else {
                        appSidebar.style.removeProperty('width');
                        appSidebar.style.removeProperty('min-width');
                        appSidebar.style.removeProperty('max-width');
                        try { localStorage.removeItem('mapin_sidebar_width'); } catch (e) {}
                    }
                    localStorage.setItem('mapin_sidebar_collapsed', 'false');
                    document.cookie = "mapin_sidebar_collapsed=false; path=/; max-age=31536000; SameSite=Lax";
                } catch (err) {}
                sidebarToggleBtn.setAttribute('title', 'Ciutkan Sidebar (Geser ke Kiri)');
            }
        };

        sidebarToggleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            toggleSidebar();
        });

        // Mobile Sidebar Toggle (Hamburger menu button & backdrop overlay)
        const mobileToggleBtn = document.getElementById('mobile-sidebar-toggle');
        const sidebarBackdrop = document.getElementById('sidebar-backdrop');

        const openMobileSidebar = () => {
            appSidebar.classList.add('mobile-open');
            if (sidebarBackdrop) sidebarBackdrop.classList.add('active');
            document.body.classList.add('mobile-sidebar-active');
        };

        const closeMobileSidebar = () => {
            appSidebar.classList.remove('mobile-open');
            if (sidebarBackdrop) sidebarBackdrop.classList.remove('active');
            document.body.classList.remove('mobile-sidebar-active');
        };

        if (mobileToggleBtn) {
            mobileToggleBtn.addEventListener('click', (e) => {
                e.preventDefault();
                if (appSidebar.classList.contains('mobile-open')) {
                    closeMobileSidebar();
                } else {
                    openMobileSidebar();
                }
            });
        }

        if (sidebarBackdrop) {
            sidebarBackdrop.addEventListener('click', closeMobileSidebar);
        }

        // Close on ESC key or when clicking nav links on mobile
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && appSidebar.classList.contains('mobile-open')) {
                closeMobileSidebar();
            }
        });

        appSidebar.querySelectorAll('.nav-item').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    closeMobileSidebar();
                }
            });
        });

        // Click search button in collapsed mode opens and focuses search input
        const searchBtnInSidebar = appSidebar.querySelector('.sidebar-search-btn, .search-btn');
        if (searchBtnInSidebar) {
            searchBtnInSidebar.addEventListener('click', (e) => {
                if (appSidebar.classList.contains('collapsed')) {
                    e.preventDefault();
                    toggleSidebar(false);
                    const inp = document.getElementById('sidebar-nik-search');
                    if (inp) setTimeout(() => inp.focus(), 250);
                }
            });
        }

        // Restore saved collapsed state or width WITHOUT page-load animations
        try {
            const savedCollapsed = localStorage.getItem('mapin_sidebar_collapsed');
            if (savedCollapsed === 'true' || (window.innerWidth <= 850 && savedCollapsed !== 'false')) {
                appSidebar.classList.add('collapsed');
                document.documentElement.classList.add('sidebar-is-collapsed');
                sidebarToggleBtn.setAttribute('title', 'Perluas Sidebar (Geser ke Kanan)');
            } else {
                appSidebar.classList.remove('collapsed');
                document.documentElement.classList.remove('sidebar-is-collapsed');
                sidebarToggleBtn.setAttribute('title', 'Ciutkan Sidebar (Geser ke Kiri)');
                const savedWidth = localStorage.getItem('mapin_sidebar_width');
                if (savedWidth && parseInt(savedWidth) >= 280) {
                    appSidebar.style.width = savedWidth + 'px';
                    appSidebar.style.minWidth = savedWidth + 'px';
                    appSidebar.style.maxWidth = savedWidth + 'px';
                } else {
                    appSidebar.style.removeProperty('width');
                    appSidebar.style.removeProperty('min-width');
                    appSidebar.style.removeProperty('max-width');
                    try { localStorage.removeItem('mapin_sidebar_width'); } catch (e) {}
                }
            }
        } catch (err) {}

        // Drag to resize sidebar width
        if (sidebarResizer) {
            let isDragging = false;
            let startClientX = 0;
            let initialWidth = 0;

            sidebarResizer.addEventListener('mousedown', (e) => {
                isDragging = true;
                startClientX = e.clientX;
                initialWidth = appSidebar.getBoundingClientRect().width;
                appSidebar.style.transition = 'none';
                sidebarResizer.classList.add('is-resizing');
                document.body.classList.add('sidebar-resizing');
                e.preventDefault();
            });

            document.addEventListener('mousemove', (e) => {
                if (!isDragging) return;
                const delta = e.clientX - startClientX;
                let newWidth = initialWidth + delta;

                if (newWidth < 120) {
                    if (!appSidebar.classList.contains('collapsed')) {
                        appSidebar.classList.add('collapsed');
                        document.documentElement.classList.add('sidebar-is-collapsed');
                        appSidebar.style.removeProperty('width');
                        appSidebar.style.removeProperty('min-width');
                        appSidebar.style.removeProperty('max-width');
                        sidebarToggleBtn.setAttribute('title', 'Perluas Sidebar (Geser ke Kanan)');
                        try { localStorage.setItem('mapin_sidebar_collapsed', 'true'); } catch (err) {}
                        document.cookie = "mapin_sidebar_collapsed=true; path=/; max-age=31536000; SameSite=Lax";
                    }
                } else {
                    if (appSidebar.classList.contains('collapsed')) {
                        appSidebar.classList.remove('collapsed');
                        document.documentElement.classList.remove('sidebar-is-collapsed');
                        sidebarToggleBtn.setAttribute('title', 'Ciutkan Sidebar (Geser ke Kiri)');
                        try { localStorage.setItem('mapin_sidebar_collapsed', 'false'); } catch (err) {}
                        document.cookie = "mapin_sidebar_collapsed=false; path=/; max-age=31536000; SameSite=Lax";
                    }
                    newWidth = Math.max(280, Math.min(newWidth, 380));
                    appSidebar.style.width = newWidth + 'px';
                    appSidebar.style.minWidth = newWidth + 'px';
                    appSidebar.style.maxWidth = newWidth + 'px';
                    try { localStorage.setItem('mapin_sidebar_width', Math.round(newWidth)); } catch (err) {}
                }
            });

            document.addEventListener('mouseup', () => {
                if (!isDragging) return;
                isDragging = false;
                sidebarResizer.classList.remove('is-resizing');
                document.body.classList.remove('sidebar-resizing');
                appSidebar.style.removeProperty('transition');
            });
        }
    }

    // Toggle Ringkasan Profil on Mobile
    window.toggleRingkasanMobile = function() {
        const box = document.getElementById('emp-ringkasan-box');
        if (box) {
            box.classList.toggle('is-expanded');
        }
    };

    window.calcAddC6();
    window.calcEditC6();
});

