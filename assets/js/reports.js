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

    const cssVars = getComputedStyle(document.documentElement);
    const brandColors = {
        primary: (cssVars.getPropertyValue('--primary') || '#1D356D').trim(),
        secondary: (cssVars.getPropertyValue('--secondary') || '#52366F').trim(),
        accent: (cssVars.getPropertyValue('--accent') || '#86396E').trim(),
        highlight: (cssVars.getPropertyValue('--highlight') || '#C23E73').trim()
    };

    let charts = {
        subject: null,
        passFail: null,
        termCompare: null,
        monthlyAbsence: null
    };

    let currentReportData = null;
    let currentTrendFilter = 'ALL';
    let currentTab = 'academic';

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
                    renderAttendanceView(data.attendance);
                }
            } else {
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
    // RENDER TRANG BÁO CÁO TỪNG HỌC KỲ (reports.php)
    // =========================================================================
    function renderSingleTermView(data) {
        document.getElementById('kpiTotalStudents').textContent = data.total_students;
        const totalEval = data.pass_fail.pass + data.pass_fail.fail;
        const passRate = totalEval > 0 ? Math.round((data.pass_fail.pass / totalEval) * 100) : 0;
        document.getElementById('kpiPassRate').textContent = `${passRate}%`;
        document.getElementById('kpiExcellentCount').textContent = data.count_t;
        document.getElementById('kpiFailCount').textContent = data.count_c;

        // Biểu đồ cột theo môn học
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
                            backgroundColor: brandColors.primary,
                            borderRadius: 6
                        },
                        {
                            label: 'Hoàn thành (H)',
                            data: data.subject_stats.map(s => s.H),
                            backgroundColor: brandColors.secondary,
                            borderRadius: 6
                        },
                        {
                            label: 'Chưa hoàn thành (C)',
                            data: data.subject_stats.map(s => s.C),
                            backgroundColor: brandColors.highlight,
                            borderRadius: 6
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { stacked: true, grid: { display: false } },
                        y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 } }
                    }
                }
            });
        }

        // Biểu đồ tròn Đạt / Chưa đạt
        const ctxPf = document.getElementById('chartPassFailRatio');
        if (ctxPf) {
            if (charts.passFail) charts.passFail.destroy();
            charts.passFail = new Chart(ctxPf, {
                type: 'doughnut',
                data: {
                    labels: ['Đạt (T + H)', 'Chưa đạt (C)'],
                    datasets: [{
                        data: [data.pass_fail.pass, data.pass_fail.fail],
                        backgroundColor: [brandColors.primary, brandColors.highlight],
                        borderWidth: 3,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });
        }

        // Cập nhật bảng ẩn tổng hợp theo môn để phục vụ xuất Excel
        const exportTbody = document.getElementById('tbodySubjectSummaryExport');
        if (exportTbody) {
            exportTbody.innerHTML = data.subject_stats.map(s => {
                const total = s.T + s.H + s.C;
                return `
                    <tr>
                        <td>${escapeHtml(s.ten_mon)}</td>
                        <td>${s.T}</td>
                        <td>${s.H}</td>
                        <td>${s.C}</td>
                        <td>${total}</td>
                    </tr>
                `;
            }).join('');
        }
    }

    // =========================================================================
    // RENDER TRANG SO SÁNH 2 HỌC KỲ (report_compare.php)
    // =========================================================================
    function renderCompareView(data) {
        document.getElementById('kpiImprovedCount').textContent = data.improved_count;
        document.getElementById('kpiDeclinedCount').textContent = data.declined_count;
        document.getElementById('kpiStableCount').textContent = data.stable_count;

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
                            backgroundColor: brandColors.primary,
                            borderRadius: 7
                        },
                        {
                            label: 'Học kỳ 2',
                            data: [data.term_compare.HK2.T, data.term_compare.HK2.H, data.term_compare.HK2.C],
                            backgroundColor: brandColors.highlight,
                            borderRadius: 7
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, ticks: { stepSize: 1 } }
                    }
                }
            });
        }

        renderTrendTable(data.trends);
    }

    function renderTrendTable(trends) {
        const tbody = document.getElementById('tbodyStudentTrend');
        if (!tbody) return;

        const filtered = trends.filter(item => currentTrendFilter === 'ALL' || item.trend === currentTrendFilter);
        if (filtered.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Không có học sinh biến động trong nhóm lọc này.</td></tr>';
            return;
        }

        tbody.innerHTML = filtered.map(item => {
            const chip = item.trend === 'UP'
                ? '<span class="status-chip chip-success">Tiến bộ</span>'
                : '<span class="status-chip chip-danger">Giảm sút</span>';

            return `
                <tr>
                    <td class="text-center text-muted fw-semibold">${escapeHtml(item.ma_hoc_sinh)}</td>
                    <td class="text-start fw-semibold text-navy-dark">${escapeHtml(item.ho_ten)}</td>
                    <td class="text-start">${escapeHtml(item.ten_mon)}</td>
                    <td class="text-center fw-semibold">${escapeHtml(item.hk1_text)}</td>
                    <td class="text-center fw-semibold">${escapeHtml(item.hk2_text)}</td>
                    <td class="text-center">${chip}</td>
                </tr>
            `;
        }).join('');
    }

    // =========================================================================
    // RENDER CHUYÊN CẦN (GVCN)
    // =========================================================================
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
                        borderColor: brandColors.highlight,
                        backgroundColor: 'rgba(194, 62, 115, 0.14)',
                        fill: true,
                        tension: 0.35,
                        pointBackgroundColor: brandColors.primary,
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
        const chkOnlyExceed = document.getElementById('chkOnlyExceedThreshold');
        const threshold = Math.max(1, parseInt(inputThreshold?.value, 10) || 3);
        const onlyExceed = chkOnlyExceed?.checked || false;

        const exceedStudents = att.students.filter(s => s.tong_nghi >= threshold);
        const alertBanner = document.getElementById('absenceAlertBanner');
        if (alertBanner) {
            if (exceedStudents.length > 0) {
                alertBanner.classList.remove('d-none');
                document.getElementById('alertExceedCount').textContent = exceedStudents.length;
                document.getElementById('alertThresholdVal').textContent = threshold;
            } else {
                alertBanner.classList.add('d-none');
            }
        }

        const displayList = onlyExceed ? exceedStudents : att.students;
        const tbody = document.getElementById('tbodyAttendanceStat');
        if (!tbody) return;

        if (displayList.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Không có học sinh nào phù hợp điều kiện lọc.</td></tr>';
            return;
        }

        tbody.innerHTML = displayList.map(st => {
            const isOver = st.tong_nghi >= threshold;
            const detail = st.ngay_nghi.length > 0 ? st.ngay_nghi.join('; ') : 'Đi học đầy đủ';
            const warnChip = isOver ? `<span class="status-chip chip-danger ms-2">Vượt ngưỡng</span>` : '';

            return `
                <tr class="${isOver ? 'row-exceed-threshold' : ''}">
                    <td class="text-center text-muted fw-semibold">${escapeHtml(st.ma_hoc_sinh)}</td>
                    <td class="text-start fw-semibold text-navy-dark">${escapeHtml(st.ho_ten)} ${warnChip}</td>
                    <td class="text-center">${st.co_phep}</td>
                    <td class="text-center">${st.khong_phep}</td>
                    <td class="text-center fw-bold text-navy-dark">${st.tong_nghi}</td>
                    <td class="text-start small text-muted">${escapeHtml(detail)}</td>
                </tr>
            `;
        }).join('');
    }

    // =========================================================================
    // XUẤT EXCEL & IN BÁO CÁO
    // =========================================================================
    document.getElementById('btnExportExcel')?.addEventListener('click', function () {
        let tableId = 'tableSubjectSummaryExport';
        if (mode === 'compare') tableId = 'tableStudentTrend';
        else if (currentTab === 'attendance') tableId = 'tableAttendanceStat';

        const table = document.getElementById(tableId);
        if (!table) return;

        const className = selectClass.options[selectClass.selectedIndex]?.text || 'Lop';
        const termSuffix = (mode === 'single' && currentTab === 'academic' && selectTerm)
            ? ` - ${selectTerm.options[selectTerm.selectedIndex].text}`
            : '';

        const htmlTable = `
            <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
            <head><meta charset="UTF-8"></head>
            <body>
                <h3>BÁO CÁO THỐNG KÊ - ${className.toUpperCase()}${termSuffix.toUpperCase()} (${namHoc})</h3>
                <table border="1" cellspacing="0" cellpadding="6">
                    ${table.innerHTML}
                </table>
            </body>
            </html>
        `;

        const blob = new Blob(['\uFEFF' + htmlTable], { type: 'application/vnd.ms-excel;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `Bao_cao_${className.replace(/\s+/g, '_')}_${namHoc}.xls`;
        link.click();
    });

    document.getElementById('btnPrintReport')?.addEventListener('click', function () {
        window.print();
    });

    // =========================================================================
    // SỰ KIỆN BỘ LỌC
    // =========================================================================
    selectClass?.addEventListener('change', () => loadReportData(true));
    selectSubject?.addEventListener('change', () => loadReportData(false));
    selectTerm?.addEventListener('change', () => loadReportData(false));

    document.querySelectorAll('.filter-trend-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.filter-trend-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentTrendFilter = this.dataset.trend;
            if (currentReportData) renderTrendTable(currentReportData.trends);
        });
    });

    document.getElementById('btnApplyThreshold')?.addEventListener('click', () => {
        if (currentReportData?.attendance) renderAttendanceView(currentReportData.attendance);
    });

    document.getElementById('chkOnlyExceedThreshold')?.addEventListener('change', () => {
        if (currentReportData?.attendance) renderAttendanceView(currentReportData.attendance);
    });

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[m]);
    }

    loadReportData(true);
});