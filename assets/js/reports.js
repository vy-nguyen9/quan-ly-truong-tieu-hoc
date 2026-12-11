document.addEventListener('DOMContentLoaded', function () {
    const app = document.getElementById('reportApp');
    if (!app) return;

    const mode = app.dataset.mode || 'single';
    const namHoc = app.dataset.namHoc;
    const selectClass = document.getElementById('selectClass');
    const selectSubject = document.getElementById('selectSubject');
    const selectTerm = document.getElementById('selectTerm');
    const btnGoCompare = document.getElementById('btnGoCompare');
    const btnBackReports = document.getElementById('btnBackReports');

    const avesChartColors = {
        teal:    '#0D9488',
        navy:    '#1D356D',
        plum:    '#6E4A94',
        magenta: '#C23E73',
        amber:   '#D97706'
    };

    let charts = {
        subject: null,
        termCompare: null,
        subjectTrend: null,
        monthlyAbsence: null
    };

    let currentReportData = null;
    let currentTrendFilter = 'ALL';
    let currentTab = 'academic';

    let absState = { page: 1, pageSize: 10 };
    let trendState = { page: 1, pageSize: 10 };

    function syncNavigationLinks() {
        const cls = encodeURIComponent(selectClass.value || '');
        if (btnGoCompare) btnGoCompare.href = `report_compare.php?class=${cls}`;
        if (btnBackReports) btnBackReports.href = `reports.php?class=${cls}`;
    }

    const tabAcademic = document.getElementById('tab-academic');
    const tabAttendance = document.getElementById('tab-attendance');
    const sectionAcademic = document.getElementById('sectionAcademic');
    const sectionAttendance = document.getElementById('sectionAttendance');
    const subjectFilterBox = document.getElementById('subjectFilterBox');
    const termFilterBox = document.getElementById('termFilterBox');
    const thresholdFilterBox = document.getElementById('thresholdFilterBox');

    function switchTab(tabName) {
        currentTab = tabName;
        if (!tabAcademic || !tabAttendance) return;

        if (tabName === 'academic') {
            tabAcademic.classList.add('active');
            tabAttendance.classList.remove('active');
            sectionAcademic.classList.remove('d-none');
            sectionAttendance.classList.add('d-none');
            subjectFilterBox?.classList.remove('d-none');
            termFilterBox?.classList.remove('d-none');
            thresholdFilterBox?.classList.add('d-none');
        } else {
            tabAttendance.classList.add('active');
            tabAcademic.classList.remove('active');
            sectionAttendance.classList.remove('d-none');
            sectionAcademic.classList.add('d-none');
            subjectFilterBox?.classList.add('d-none');
            termFilterBox?.classList.add('d-none');
            thresholdFilterBox?.classList.remove('d-none');
        }
    }

    tabAcademic?.addEventListener('click', () => switchTab('academic'));
    tabAttendance?.addEventListener('click', () => switchTab('attendance'));

    async function loadReportData(resetSubject = false) {
        const classKey = selectClass.value;
        if (!classKey) return;

        syncNavigationLinks();
        if (resetSubject) {
            selectSubject.value = 'ALL';
        }

        const termVal = selectTerm ? selectTerm.value : 'HK1';
        document.querySelectorAll('.term-label-text').forEach(el => {
            el.textContent = termVal === 'HK1' ? 'Học kỳ 1' : 'Học kỳ 2';
        });

        const params = new URLSearchParams({
            nam_hoc: namHoc,
            class_key: classKey,
            ma_mon: selectSubject.value,
            hoc_ky: termVal
        });

        try {
            const response = await fetch(`get_report_data.php?${params.toString()}`);
            const data = await response.json();

            if (data.status !== 'success') {
                console.error(data.message);
                return;
            }

            currentReportData = data;

            if (resetSubject) {
                populateSubjectDropdown(data.subjects);
            }

            if (mode === 'single') {
                if (data.is_cn) {
                    tabAttendance?.classList.remove('d-none');
                } else {
                    tabAttendance?.classList.add('d-none');
                    if (currentTab === 'attendance') switchTab('academic');
                }
                renderSingleTermView(data);
                if (data.is_cn && data.attendance) {
                    absState.page = 1;
                    renderAttendanceView(data.attendance);
                }
            } else {
                trendState.page = 1;
                renderCompareView(data);
            }
        } catch (err) {
            console.error('Lỗi tải dữ liệu:', err);
        }
    }

    function populateSubjectDropdown(subjects) {
        const currentVal = selectSubject.value;
        selectSubject.innerHTML = '<option value="ALL">-- Tất cả --</option>';
        subjects.forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.ma_mon;
            opt.textContent = s.ten_mon;
            selectSubject.appendChild(opt);
        });
        if ([...selectSubject.options].some(o => o.value === currentVal)) {
            selectSubject.value = currentVal;
        }
    }

    // =========================================================================
    // 1. TRANG THỐNG KÊ TỪNG HỌC KỲ (reports.php)
    // =========================================================================
    function renderSingleTermView(data) {
        const totalStudents = Number(data.total_students) || 0;
        document.getElementById('kpiTotalStudents').textContent = totalStudents;
        const totalEval = data.pass_fail.pass + data.pass_fail.fail;
        const passRate = totalEval > 0 ? Math.round((data.pass_fail.pass / totalEval) * 100) : 0;
        document.getElementById('kpiPassRate').textContent = `${passRate}%`;
        document.getElementById('kpiExcellentCount').textContent = data.count_t;
        document.getElementById('kpiFailCount').textContent = data.count_c;

        const ctxSub = document.getElementById('chartSubjectBreakdown');
        if (ctxSub) {
            if (charts.subject) charts.subject.destroy();
            charts.subject = new Chart(ctxSub, {
                type: 'bar',
                data: {
                    labels: data.subject_stats.map(s => s.ten_mon),
                    datasets: [
                        {
                            label: 'Hoàn thành tốt (T)',
                            data: data.subject_stats.map(s => s.T),
                            backgroundColor: avesChartColors.teal,
                            borderRadius: 5
                        },
                        {
                            label: 'Hoàn thành (H)',
                            data: data.subject_stats.map(s => s.H),
                            backgroundColor: avesChartColors.navy,
                            borderRadius: 5
                        },
                        {
                            label: 'Chưa hoàn thành (C)',
                            data: data.subject_stats.map(s => s.C),
                            backgroundColor: avesChartColors.magenta,
                            borderRadius: 5
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { usePointStyle: true, padding: 14 } }
                    },
                    scales: {
                        x: { stacked: true, grid: { display: false } },
                        y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 } }
                    }
                }
            });
        }

        const summary = data.student_summary || null;
        let topCount = 0;
        let midCount = 0;
        let supportCount = 0;
        let supportList = [];

        if (summary && Array.isArray(summary.students)) {
            summary.students.forEach(st => {
                if (st.count_c > 0) {
                    supportCount++;
                    supportList.push(st);
                } else if (st.count_t > 0 && st.count_t >= st.count_h) {
                    topCount++;
                } else {
                    midCount++;
                }
            });
        }

        document.getElementById('tierTopCount').textContent = topCount;
        document.getElementById('tierMidCount').textContent = midCount;
        document.getElementById('tierSupportCount').textContent = supportCount;

        const denom = Math.max(1, totalStudents);
        document.getElementById('barTierTop').style.width = `${(topCount / denom) * 100}%`;
        document.getElementById('barTierMid').style.width = `${(midCount / denom) * 100}%`;
        document.getElementById('barTierSupport').style.width = `${(supportCount / denom) * 100}%`;

        const listBox = document.getElementById('supportStudentList');
        if (listBox) {
            if (supportList.length > 0) {
                listBox.innerHTML = supportList.map(st => `
                    <div class="d-flex justify-content-between align-items-center p-2 mb-2 rounded-3 border bg-body-tertiary">
                        <div>
                            <div class="fw-semibold text-navy-dark small">${escapeHtml(st.ho_ten)}</div>
                            <div class="text-muted" style="font-size: 0.76rem;">Cần hỗ trợ: ${escapeHtml((st.mon_c || []).join(', '))}</div>
                        </div>
                        <span class="fw-bold small" style="color: #C23E73;">${st.count_c} môn C</span>
                    </div>
                `).join('');
            } else {
                listBox.innerHTML = `
                    <div class="text-center py-4 px-2 rounded-3 border bg-body-tertiary">
                        <div class="fw-semibold small mb-1" style="color: #0D9488;">
                            <i class="fa-solid fa-circle-check me-1"></i>100% học sinh hoàn thành chương trình
                        </div>
                        <div class="text-muted" style="font-size: 0.78rem;">Chưa ghi nhận môn học nào ở mức Chưa hoàn thành (C) trong kỳ này.</div>
                    </div>
                `;
            }
        }
    }

    // =========================================================================
    // 2. TRANG SO SÁNH 2 HỌC KỲ (report_compare.php)
    // =========================================================================
    function renderCompareView(data) {
        document.getElementById('kpiImprovedCount').textContent = data.improved_count;
        document.getElementById('kpiDeclinedCount').textContent = data.declined_count;
        document.getElementById('kpiStableCount').textContent = data.stable_count;

        // Khối tổng hợp học sinh tiến bộ toàn diện mọi mặt
        const holisticList = data.holistic_improved || [];
        const holisticTotalEl = document.getElementById('holisticImprovedTotal');
        const holisticGridEl = document.getElementById('holisticImprovedGrid');
        if (holisticTotalEl) {
            holisticTotalEl.textContent = `${holisticList.length} học sinh`;
        }
        if (holisticGridEl) {
            if (holisticList.length === 0) {
                holisticGridEl.innerHTML = `
                    <div class="col-12 text-center text-muted small py-3">
                        Chưa ghi nhận học sinh nào có bước tiến toàn diện (tăng bậc mà không giảm ở bất kỳ mặt nào) trong phạm vi đang lọc.
                    </div>
                `;
            } else {
                holisticGridEl.innerHTML = holisticList.map(st => {
                    const preview = st.highlights.slice(0, 3).join(', ');
                    const extra = st.highlights.length > 3 ? ` (+${st.highlights.length - 3} mặt khác)` : '';
                    return `
                        <div class="col-md-6 col-xl-4">
                            <div class="d-flex justify-content-between align-items-start gap-2 p-2 px-3 rounded-3 border bg-body-tertiary h-100">
                                <div>
                                    <div class="fw-bold text-navy-dark small">${escapeHtml(st.ho_ten)}</div>
                                    <div class="text-muted" style="font-size: 0.76rem;" title="${escapeHtml(st.highlights.join(', '))}">
                                        ${escapeHtml(preview + extra)}
                                    </div>
                                </div>
                                <span class="fw-bold small text-nowrap" style="color: #0D9488;">+${st.up_count} mặt</span>
                            </div>
                        </div>
                    `;
                }).join('');
            }
        }

        // 1. Biểu đồ CỘT đối chiếu số lượng mức đạt giữa HK1 và HK2
        const ctxCmp = document.getElementById('chartTermComparison');
        if (ctxCmp) {
            if (charts.termCompare) charts.termCompare.destroy();
            charts.termCompare = new Chart(ctxCmp, {
                type: 'bar',
                data: {
                    labels: ['Hoàn thành tốt (T)', 'Hoàn thành (H)', 'Chưa hoàn thành (C)'],
                    datasets: [
                        {
                            label: 'Học kỳ 1',
                            data: [data.term_compare.HK1.T, data.term_compare.HK1.H, data.term_compare.HK1.C],
                            backgroundColor: avesChartColors.navy,
                            borderRadius: 7,
                            barPercentage: 0.55
                        },
                        {
                            label: 'Học kỳ 2',
                            data: [data.term_compare.HK2.T, data.term_compare.HK2.H, data.term_compare.HK2.C],
                            backgroundColor: avesChartColors.teal,
                            borderRadius: 7,
                            barPercentage: 0.55
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { usePointStyle: true, padding: 16 } }
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, ticks: { stepSize: 1 } }
                    }
                }
            });
        }

        // 2. Sơ đồ đường biến động theo từng môn học (HK1 -> HK2)
        const ctxTrend = document.getElementById('chartSubjectTrend');
        if (ctxTrend) {
            if (charts.subjectTrend) charts.subjectTrend.destroy();
            const subTrend = data.subject_trend_chart || [];
            charts.subjectTrend = new Chart(ctxTrend, {
                type: 'line',
                data: {
                    labels: subTrend.map(s => s.ten_mon),
                    datasets: [
                        {
                            label: 'Số lượt tiến bộ',
                            data: subTrend.map(s => s.up),
                            borderColor: avesChartColors.teal,
                            backgroundColor: 'rgba(13, 148, 136, 0.12)',
                            fill: true,
                            tension: 0.35,
                            borderWidth: 3,
                            pointBackgroundColor: avesChartColors.teal,
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointRadius: 5
                        },
                        {
                            label: 'Số lượt giảm sút',
                            data: subTrend.map(s => s.down),
                            borderColor: avesChartColors.magenta,
                            backgroundColor: 'rgba(194, 62, 115, 0.12)',
                            fill: true,
                            tension: 0.35,
                            borderWidth: 3,
                            pointBackgroundColor: avesChartColors.magenta,
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointRadius: 5
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { usePointStyle: true, padding: 14 } }
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, ticks: { stepSize: 1 } }
                    }
                }
            });
        }

        renderTrendTable(data.trends || []);
    }

    function renderTrendTable(trends) {
        const tbody = document.getElementById('tbodyStudentTrend');
        if (!tbody) return;

        const filtered = trends.filter(item => currentTrendFilter === 'ALL' || item.trend === currentTrendFilter);
        const totalItems = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / trendState.pageSize));
        if (trendState.page > totalPages) trendState.page = totalPages;

        const startIdx = (trendState.page - 1) * trendState.pageSize;
        const pageItems = filtered.slice(startIdx, startIdx + trendState.pageSize);

        if (pageItems.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">Không có học sinh biến động trong nhóm lọc này.</td></tr>';
        } else {
            tbody.innerHTML = pageItems.map((item, idx) => {
                const evalHtml = item.trend === 'UP'
                    ? '<span class="fw-bold" style="color: #0D9488;">Tiến bộ</span>'
                    : '<span class="fw-bold" style="color: #C23E73;">Giảm sút</span>';

                return `
                    <tr>
                        <td class="text-center text-muted fw-semibold">${startIdx + idx + 1}</td>
                        <td class="text-center text-muted fw-semibold">${escapeHtml(item.ma_hoc_sinh)}</td>
                        <td class="text-start fw-semibold text-navy-dark">${escapeHtml(item.ho_ten)}</td>
                        <td class="text-start">${escapeHtml(item.ten_mon)}</td>
                        <td class="text-center fw-bold text-navy-dark">${escapeHtml(item.hk1_text)}</td>
                        <td class="text-center fw-bold text-navy-dark">${escapeHtml(item.hk2_text)}</td>
                        <td class="text-center">${evalHtml}</td>
                    </tr>
                `;
            }).join('');
        }

        renderGenericPagination({
            totalItems,
            totalPages,
            currentPage: trendState.page,
            labelEl: document.getElementById('trendTotalLabel'),
            prevBtn: document.getElementById('btnTrendPrev'),
            nextBtn: document.getElementById('btnTrendNext'),
            numbersWrap: document.getElementById('trendPageNumbers'),
            onPageChange: (p) => {
                trendState.page = p;
                if (currentReportData) renderTrendTable(currentReportData.trends || []);
            }
        });
    }

    // =========================================================================
    // 3. CHUYÊN CẦN: TÍNH MỐC VƯỢT NGƯỠNG TỪNG BUỔI & KHỐI TỔNG HỢP
    // =========================================================================
    function buildAbsenceRecords(att) {
        const records = [];
        (att.students || []).forEach(st => {
            if (!st.tong_nghi || st.tong_nghi <= 0 || !Array.isArray(st.ngay_nghi)) return;

            const sortedEntries = [...st.ngay_nghi].sort((a, b) => {
                const ma = String(a).match(/^(\d{2})\/(\d{2})\/(\d{4})/);
                const mb = String(b).match(/^(\d{2})\/(\d{2})\/(\d{4})/);
                const ka = ma ? `${ma[3]}${ma[2]}${ma[1]}` : String(a);
                const kb = mb ? `${mb[3]}${mb[2]}${mb[1]}` : String(b);
                return ka.localeCompare(kb);
            });

            sortedEntries.forEach((entry, zeroIdx) => {
                const match = String(entry).match(/^(\d{2}\/\d{2}\/\d{4})\s*\(([^)]+)\)/);
                const dateStr = match ? match[1] : String(entry);
                const noteStr = match ? match[2] : '';
                const isPermitted = noteStr.toLowerCase().includes('có phép');
                const monthNum = match ? parseInt(dateStr.split('/')[1], 10) : 0;

                records.push({
                    ma_hoc_sinh: st.ma_hoc_sinh,
                    ho_ten: st.ho_ten,
                    ngay_nghi: dateStr,
                    thang: monthNum,
                    loai_nghi: isPermitted ? 'CO_PHEP' : 'KHONG_PHEP',
                    ten_loai_nghi: noteStr || (isPermitted ? 'Nghỉ có phép' : 'Nghỉ không phép'),
                    buoi_thu: zeroIdx + 1,
                    tong_nghi_hs: st.tong_nghi
                });
            });
        });

        records.sort((a, b) => {
            const pa = a.ngay_nghi.split('/').reverse().join('');
            const pb = b.ngay_nghi.split('/').reverse().join('');
            return pb.localeCompare(pa);
        });

        return records;
    }

    function renderAttendanceView(att) {
        const ctxAbs = document.getElementById('chartMonthlyAbsence');
        if (ctxAbs) {
            if (charts.monthlyAbsence) charts.monthlyAbsence.destroy();
            const labels = ['Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6', 'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'];
            charts.monthlyAbsence = new Chart(ctxAbs, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Số buổi nghỉ',
                        data: att.monthly,
                        borderColor: avesChartColors.magenta,
                        backgroundColor: 'rgba(194, 62, 115, 0.14)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 3,
                        pointBackgroundColor: avesChartColors.navy,
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1 } }
                    }
                }
            });
        }

        const inputThreshold = document.getElementById('inputAbsenceThreshold');
        const threshold = Math.max(1, parseInt(inputThreshold?.value, 10) || 3);

        const exceedStudents = (att.students || []).filter(s => s.tong_nghi >= threshold);
        const exceedCard = document.getElementById('exceedSummaryCard');
        const exceedGrid = document.getElementById('exceedStudentsGrid');

        if (exceedCard && exceedGrid) {
            if (exceedStudents.length > 0) {
                exceedCard.classList.remove('d-none');
                document.getElementById('alertExceedCount').textContent = exceedStudents.length;
                document.getElementById('alertThresholdVal').textContent = threshold;

                exceedGrid.innerHTML = exceedStudents.map(st => `
                    <div class="col-md-6 col-xl-4">
                        <div class="d-flex justify-content-between align-items-center p-2 px-3 rounded-3 border bg-body">
                            <div>
                                <div class="fw-bold text-navy-dark small">${escapeHtml(st.ho_ten)}</div>
                                <div class="text-muted" style="font-size: 0.76rem;">
                                    ${escapeHtml(st.ma_hoc_sinh)} &bull; Có phép: ${st.co_phep}, Không phép: ${st.khong_phep}
                                </div>
                            </div>
                            <span class="fw-bold small" style="color: var(--status-danger);">${st.tong_nghi} buổi</span>
                        </div>
                    </div>
                `).join('');
            } else {
                exceedCard.classList.add('d-none');
            }
        }

        const allRecords = buildAbsenceRecords(att);
        const keyword = (document.getElementById('filterAbsenceSearch')?.value || '').trim().toLowerCase();
        const typeFilter = document.getElementById('filterAbsenceType')?.value || 'ALL';
        const monthFilter = document.getElementById('filterAbsenceMonth')?.value || 'ALL';
        const onlyExceed = document.getElementById('chkOnlyExceedThreshold')?.checked || false;

        const filteredRecords = allRecords.filter(rec => {
            if (onlyExceed && rec.tong_nghi_hs < threshold) return false;
            if (typeFilter !== 'ALL' && rec.loai_nghi !== typeFilter) return false;
            if (monthFilter !== 'ALL' && String(rec.thang) !== String(monthFilter)) return false;
            if (keyword) {
                const hay = `${rec.ma_hoc_sinh} ${rec.ho_ten}`.toLowerCase();
                if (!hay.includes(keyword)) return false;
            }
            return true;
        });

        const totalItems = filteredRecords.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / absState.pageSize));
        if (absState.page > totalPages) absState.page = totalPages;

        const startIdx = (absState.page - 1) * absState.pageSize;
        const pageItems = filteredRecords.slice(startIdx, startIdx + absState.pageSize);

        const tbody = document.getElementById('tbodyAttendanceStat');
        if (!tbody) return;

        if (pageItems.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Không có dữ liệu buổi nghỉ nào phù hợp bộ lọc.</td></tr>';
        } else {
            tbody.innerHTML = pageItems.map((rec, idx) => {
                const isRowOverThreshold = rec.buoi_thu >= threshold;

                const typeHtml = rec.loai_nghi === 'CO_PHEP'
                    ? `<span class="fw-semibold" style="color: ${avesChartColors.amber};">${escapeHtml(rec.ten_loai_nghi)}</span>`
                    : `<span class="fw-semibold" style="color: ${avesChartColors.magenta};">${escapeHtml(rec.ten_loai_nghi)}</span>`;

                return `
                    <tr class="${isRowOverThreshold ? 'row-exceed-threshold' : ''}">
                        <td class="text-center text-muted fw-semibold">${startIdx + idx + 1}</td>
                        <td class="text-center text-muted fw-semibold">${escapeHtml(rec.ma_hoc_sinh)}</td>
                        <td class="text-start fw-semibold text-navy-dark">${escapeHtml(rec.ho_ten)}</td>
                        <td class="text-center fw-semibold">${escapeHtml(rec.ngay_nghi)}</td>
                        <td class="text-center">${typeHtml}</td>
                        <td class="text-center fw-bold text-navy-dark">${rec.buoi_thu}</td>
                    </tr>
                `;
            }).join('');
        }

        renderGenericPagination({
            totalItems,
            totalPages,
            currentPage: absState.page,
            labelEl: document.getElementById('absenceTotalLabel'),
            prevBtn: document.getElementById('btnAbsPrev'),
            nextBtn: document.getElementById('btnAbsNext'),
            numbersWrap: document.getElementById('absPageNumbers'),
            onPageChange: (p) => {
                absState.page = p;
                if (currentReportData?.attendance) renderAttendanceView(currentReportData.attendance);
            }
        });
    }

    function renderGenericPagination({ totalItems, totalPages, currentPage, labelEl, prevBtn, nextBtn, numbersWrap, onPageChange }) {
        if (labelEl) labelEl.textContent = `Tổng số ${totalItems} mục`;
        if (prevBtn) prevBtn.disabled = currentPage <= 1;
        if (nextBtn) nextBtn.disabled = currentPage >= totalPages;

        if (!numbersWrap) return;
        numbersWrap.innerHTML = '';

        for (let p = 1; p <= totalPages; p++) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `page-num-btn ${p === currentPage ? 'active' : ''}`;
            btn.textContent = p;
            btn.addEventListener('click', () => onPageChange(p));
            numbersWrap.appendChild(btn);
        }
    }

    // =========================================================================
    // SỰ KIỆN BỘ LỌC & PHÂN TRANG
    // =========================================================================
    selectClass?.addEventListener('change', () => loadReportData(true));
    selectSubject?.addEventListener('change', () => loadReportData(false));
    selectTerm?.addEventListener('change', () => loadReportData(false));

    document.querySelectorAll('.filter-trend-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.filter-trend-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentTrendFilter = this.dataset.trend;
            trendState.page = 1;
            if (currentReportData) renderTrendTable(currentReportData.trends || []);
        });
    });

    document.getElementById('btnTrendPrev')?.addEventListener('click', () => {
        if (trendState.page > 1) {
            trendState.page--;
            if (currentReportData) renderTrendTable(currentReportData.trends || []);
        }
    });

    document.getElementById('btnTrendNext')?.addEventListener('click', () => {
        trendState.page++;
        if (currentReportData) renderTrendTable(currentReportData.trends || []);
    });

    document.getElementById('selectTrendPageSize')?.addEventListener('change', function () {
        trendState.pageSize = parseInt(this.value, 10) || 10;
        trendState.page = 1;
        if (currentReportData) renderTrendTable(currentReportData.trends || []);
    });

    const refreshAbsenceTable = () => {
        absState.page = 1;
        if (currentReportData?.attendance) renderAttendanceView(currentReportData.attendance);
    };

    document.getElementById('btnApplyThreshold')?.addEventListener('click', refreshAbsenceTable);
    document.getElementById('chkOnlyExceedThreshold')?.addEventListener('change', refreshAbsenceTable);
    document.getElementById('filterAbsenceSearch')?.addEventListener('input', refreshAbsenceTable);
    document.getElementById('filterAbsenceType')?.addEventListener('change', refreshAbsenceTable);
    document.getElementById('filterAbsenceMonth')?.addEventListener('change', refreshAbsenceTable);

    document.getElementById('btnAbsPrev')?.addEventListener('click', () => {
        if (absState.page > 1) {
            absState.page--;
            if (currentReportData?.attendance) renderAttendanceView(currentReportData.attendance);
        }
    });

    document.getElementById('btnAbsNext')?.addEventListener('click', () => {
        absState.page++;
        if (currentReportData?.attendance) renderAttendanceView(currentReportData.attendance);
    });

    document.getElementById('selectAbsPageSize')?.addEventListener('change', function () {
        absState.pageSize = parseInt(this.value, 10) || 10;
        absState.page = 1;
        if (currentReportData?.attendance) renderAttendanceView(currentReportData.attendance);
    });

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[m]);
    }

    loadReportData(true);
});