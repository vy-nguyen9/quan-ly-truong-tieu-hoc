document.addEventListener("DOMContentLoaded", function () {
    const selectLop = document.getElementById('selectLop');
    const groupHocKy = document.getElementsByName('btnHocKy');
    const selectDotNhap = document.getElementById('selectDotNhap');

    const pageType = document.getElementById('pageType').value;
    // const baseUrl = document.getElementById('baseUrlCurrent')?.value || '../../';
    const ajaxGradeUrl = '../ajax_grade.php';
    const bangDiemCard = document.getElementById('bangDiemCard');
    const thead = document.querySelector('#gradeTable thead');
    const tbody = document.getElementById('gradeListBody');

    const btnLuuDiem = document.getElementById('btnLuuDiem');
    const btnExport = document.getElementById('btnExport');
    const importExcel = document.getElementById('importExcel');
    const btnImportTrigger = document.querySelector('button[onclick*="importExcel"]');

    let currentLop = selectLop.value;
    let currentMon = '';
    let currentMonName = '';
    let dsHocSinh = [];
    let daChotLop = false;
    let hinhThucMonHienTai = '';

    let suggestionPool = {};
    let criteriaMeta = [];
    let isLoadingSuggestions = false;
    let alertAutoHideTimer = null;

    function getAlertBox() {
        let box = document.getElementById('gradeAlertBox');
        if (!box && bangDiemCard && bangDiemCard.parentNode) {
            box = document.createElement('div');
            box.id = 'gradeAlertBox';
            box.className = 'd-none mb-4';
            bangDiemCard.parentNode.insertBefore(box, bangDiemCard);
        }
        return box;
    }

    function showAlert(type, message, autoHideMs = 0, detailItems = []) {
        const alertBox = getAlertBox();
        if (!alertBox) return;
        if (alertAutoHideTimer) {
            clearTimeout(alertAutoHideTimer);
            alertAutoHideTimer = null;
        }

        const alertCls = {
            danger: 'alert-danger',
            warning: 'alert-warning',
            success: 'alert-success',
            info: 'alert-info'
        }[type] || 'alert-info';

        let detailHtml = '';
        if (Array.isArray(detailItems) && detailItems.length > 0) {
            const lis = detailItems.map(item => `<li>${escapeHtml(item)}</li>`).join('');
            detailHtml = `<ul class="mb-0 mt-2 ps-3 small" style="max-height: 170px; overflow-y: auto;">${lis}</ul>`;
        }

        alertBox.className = `alert ${alertCls} alert-dismissible fade show rounded-3 shadow-sm mb-4`;
        alertBox.innerHTML = `
            <div class="fw-bold">${escapeHtml(message)}</div>
            ${detailHtml}
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="alert" aria-label="Đóng"></button>
        `;
        alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

        if (autoHideMs > 0) {
            alertAutoHideTimer = setTimeout(() => hideAlert(), autoHideMs);
        }
    }

    function hideAlert() {
        const alertBox = document.getElementById('gradeAlertBox');
        if (!alertBox) return;
        alertBox.className = 'd-none mb-4';
        alertBox.innerHTML = '';
    }

    function autoResizeTextarea(el) {
        if (!el) return;
        el.style.height = 'auto';
        const minH = el.classList.contains('pcnl-crit-input') ? 36 : 38;
        el.style.height = Math.max(el.scrollHeight, minH) + 'px';
    }

    function bindAutoResizeToContainer(container) {
        if (!container) return;
        container.querySelectorAll('textarea.input-nx, textarea.pcnl-crit-input').forEach(ta => {
            autoResizeTextarea(ta);
            if (!ta.dataset.resizeBound) {
                ta.dataset.resizeBound = '1';
                ta.addEventListener('input', () => autoResizeTextarea(ta));
                ta.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        ta.blur();
                    }
                });
            }
        });
    }

    window.addEventListener('resize', () => {
        document.querySelectorAll('textarea.input-nx, textarea.pcnl-crit-input').forEach(autoResizeTextarea);
    });

    const isPcnlPage = () => (pageType === 'quality' || pageType === 'ability');
    const isCommentOnlySubjectPage = () => (pageType === 'subject' && !canNhapDiem());

    function isStudentLocked(hsId) {
        if (daChotLop) return true;
        const hsObj = dsHocSinh.find(item => String(item.ma_hs) === String(hsId));
        return hsObj ? Number(hsObj.da_chot) === 1 : false;
    }

    function getCriteriaList() {
        if (criteriaMeta && criteriaMeta.length > 0) return criteriaMeta;
        if (pageType === 'quality') {
            return [
                { ma_pcnl: 'PC01', ten_pcnl: 'Yêu nước' },
                { ma_pcnl: 'PC02', ten_pcnl: 'Nhân ái' },
                { ma_pcnl: 'PC03', ten_pcnl: 'Chăm chỉ' },
                { ma_pcnl: 'PC04', ten_pcnl: 'Trung thực' }
            ];
        }
        return [
            { ma_pcnl: 'NL01', ten_pcnl: 'Tự chủ và tự học' },
            { ma_pcnl: 'NL02', ten_pcnl: 'Giao tiếp và hợp tác' },
            { ma_pcnl: 'NL03', ten_pcnl: 'Giải quyết vấn đề và sáng tạo' },
            { ma_pcnl: 'NL04', ten_pcnl: 'Năng lực ngôn ngữ' },
            { ma_pcnl: 'NL05', ten_pcnl: 'Năng lực tính toán' },
            { ma_pcnl: 'NL06', ten_pcnl: 'Năng lực khoa học' },
            { ma_pcnl: 'NL07', ten_pcnl: 'Năng lực công nghệ - tin học' },
            { ma_pcnl: 'NL08', ten_pcnl: 'Năng lực thẩm mĩ' },
            { ma_pcnl: 'NL09', ten_pcnl: 'Năng lực thể chất' }
        ];
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[m]);
    }

    // Khởi tạo module Gợi ý & Kho nhận xét (grade_suggestion.js)
    const sugMod = window.GradeSuggestionModule;
    if (sugMod) {
        sugMod.init({
            pageType,
            tbody,
            isPcnlPage,
            isCommentOnlySubjectPage,
            isStudentLocked,
            getCriteriaList,
            getDsHocSinh: () => dsHocSinh,
            getSuggestionPool: () => suggestionPool,
            getCurrentMon: () => currentMon,
            getCurrentMonName: () => currentMonName,
            autoResizeTextarea,
            showAlert
        });
    }

    function formatRoundedScore(rawVal) {
        if (rawVal === undefined || rawVal === null) return '';
        let s = String(rawVal).trim().replace(/,/g, '.');
        if (!s || s === '.') return '';

        if (/^\d{2,}$/.test(s)) {
            if (s === '10' || /^100+$/.test(s)) {
                s = '10';
            } else {
                s = s[0] + '.' + s.slice(1);
            }
        }

        let num = parseFloat(s);
        if (isNaN(num)) return '';
        if (num < 0) num = 0;
        if (num > 10) num = 10;

        return String(Math.round(num));
    }

    function updateLockBannerAndControls() {
        const cardBody = bangDiemCard.querySelector('.card-body');
        if (!cardBody) return;

        let lockBanner = document.getElementById('hocBaLockedBanner');
        if (!lockBanner) {
            lockBanner = document.createElement('div');
            lockBanner.id = 'hocBaLockedBanner';
            lockBanner.className = 'px-3 py-2 small fw-semibold border-bottom d-none';
            lockBanner.style.backgroundColor = 'var(--status-warning-bg)';
            lockBanner.style.color = 'var(--status-warning)';
            cardBody.insertBefore(lockBanner, cardBody.firstChild);
        }

        const lockedCount = dsHocSinh.filter(hs => Number(hs.da_chot) === 1).length;
        const allLocked = dsHocSinh.length > 0 && lockedCount === dsHocSinh.length;

        if (allLocked) {
            lockBanner.textContent = 'Học bạ của lớp này đã được ký chốt. Dữ liệu điểm và nhận xét đã bị khóa, không thể nhập hoặc chỉnh sửa.';
            lockBanner.classList.remove('d-none');
            if (btnLuuDiem) btnLuuDiem.classList.add('d-none');
            if (btnImportTrigger) btnImportTrigger.classList.add('d-none');
        } else if (lockedCount > 0) {
            lockBanner.textContent = `Có ${lockedCount}/${dsHocSinh.length} học sinh đã ký chốt học bạ. Các dòng đã chốt đã được khóa chỉnh sửa.`;
            lockBanner.classList.remove('d-none');
            if (btnLuuDiem) btnLuuDiem.classList.remove('d-none');
            if (btnImportTrigger) btnImportTrigger.classList.remove('d-none');
        } else {
            lockBanner.classList.add('d-none');
            if (btnLuuDiem) btnLuuDiem.classList.remove('d-none');
            if (btnImportTrigger) btnImportTrigger.classList.remove('d-none');
        }
    }

    function updateStepperLinks() {
        if (!currentLop) return;
        const hk = document.querySelector('input[name="btnHocKy"]:checked').value;
        const dot = selectDotNhap.value;
        const queryParams = `?lop=${currentLop}&hk=${hk}&dot=${dot}`;

        const selectedOpt = selectLop.options[selectLop.selectedIndex];
        const isChuNhiem = selectedOpt && selectedOpt.getAttribute('data-cn') === '1';

        document.getElementById('step-subject').href = 'grade_subject.php' + queryParams;

        ['step-quality', 'step-ability', 'step-reward'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                if (isChuNhiem) {
                    el.href = id.replace('step-', 'grade_') + '.php' + queryParams;
                    el.classList.remove('locked');
                } else {
                    el.removeAttribute('href');
                    el.classList.add('locked');
                }
            }
        });
    }

    selectLop.addEventListener('change', function () {
        hideAlert();
        currentLop = this.value;
        updateStepperLinks();
        if (pageType === 'subject') loadMonHocTabs();
        else loadDanhSach();
    });

    groupHocKy.forEach(btn => btn.addEventListener('change', () => { hideAlert(); updateStepperLinks(); loadDanhSach(); }));
    selectDotNhap.addEventListener('change', () => { hideAlert(); updateStepperLinks(); loadDanhSach(); });

    if (currentLop) {
        updateStepperLinks();
        if (pageType === 'subject') loadMonHocTabs();
        else loadDanhSach();
    }

    function loadMonHocTabs() {
        const monHocTabs = document.getElementById('monHocTabs');
        const monHocCard = document.getElementById('monHocCard');
        if (!monHocTabs) return;

        monHocCard.classList.remove('d-none');
        monHocTabs.innerHTML = '<li class="nav-item"><span class="nav-link py-3 text-muted">Đang tải...</span></li>';

        const hk = document.querySelector('input[name="btnHocKy"]:checked').value;
        const formData = new FormData();
        formData.append('action', 'get_subjects');
        formData.append('lopData', currentLop);
        formData.append('namHoc', document.getElementById('namHocCurrent').value);
        formData.append('hocKy', hk);

        fetch(ajaxGradeUrl, { method: 'POST', body: formData })
            .then(async res => {
                const text = await res.text();
                try {
                    return JSON.parse(text);
                } catch (e) {
                    throw new Error(`HTTP ${res.status}: ${text.replace(/<[^>]*>/g, '').trim().substring(0, 180)}`);
                }
            })
            .then(res => {
                monHocTabs.innerHTML = '';
                if (res.status === 'success' && res.data.length > 0) {
                    res.data.forEach((mon, idx) => {
                        const li = document.createElement('li');
                        li.className = 'nav-item';
                        li.innerHTML = `<a class="nav-link ${idx === 0 ? 'active' : ''}" data-mon="${mon.ma_mon}">${mon.ten_mon}</a>`;
                        monHocTabs.appendChild(li);

                        li.querySelector('a').addEventListener('click', function () {
                            hideAlert();
                            document.querySelectorAll('.custom-tabs .nav-link').forEach(a => a.classList.remove('active'));
                            this.classList.add('active');
                            currentMon = this.getAttribute('data-mon');
                            currentMonName = mon.ten_mon;
                            hinhThucMonHienTai = mon.hinh_thuc_danh_gia;
                            loadDanhSach();
                        });
                    });
                    currentMon = res.data[0].ma_mon;
                    currentMonName = res.data[0].ten_mon;
                    hinhThucMonHienTai = res.data[0].hinh_thuc_danh_gia;
                    loadDanhSach();
                } else {
                    monHocTabs.innerHTML = `<li class="nav-item"><span class="nav-link py-3 text-danger">${res.message || 'Không có môn học'}</span></li>`;
                    bangDiemCard.classList.add('d-none');
                }
            }).catch(err => {
                console.error(err);
                monHocTabs.innerHTML = `<li class="nav-item"><span class="nav-link py-3 text-danger">Lỗi: ${err.message}</span></li>`;
            });
    }

    function loadDanhSach() {
        if (!currentLop) return;
        if (pageType === 'subject' && !currentMon) return;

        if (sugMod) sugMod.hideAll();
        bangDiemCard.classList.remove('d-none');
        tbody.innerHTML = '<tr><td colspan="25" class="text-center py-4 text-muted">Đang tải dữ liệu...</td></tr>';
        isLoadingSuggestions = true;

        const hk = document.querySelector('input[name="btnHocKy"]:checked').value;
        const formData = new FormData();
        formData.append('action', 'get_students_grade');
        formData.append('lopData', currentLop);
        formData.append('namHoc', document.getElementById('namHocCurrent').value);
        formData.append('hocKy', hk);
        formData.append('pageType', pageType);
        if (pageType === 'subject') formData.append('maMon', currentMon);

        fetch(ajaxGradeUrl, { method: 'POST', body: formData })
            .then(async res => {
                const text = await res.text();
                try {
                    return JSON.parse(text);
                } catch (e) {
                    throw new Error(`HTTP ${res.status}: ${text.replace(/<[^>]*>/g, '').trim().substring(0, 220)}`);
                }
            })
            .then(res => {
                isLoadingSuggestions = false;
                if (res.status === 'success') {
                    dsHocSinh = res.data;
                    daChotLop = Boolean(res.da_chot_lop);
                    suggestionPool = res.suggestions || {};
                    if (res.criteria) criteriaMeta = res.criteria;
                    updateLockBannerAndControls();
                    renderTable();
                } else {
                    tbody.innerHTML = `<tr><td colspan="25" class="text-center text-danger py-4">${res.message}</td></tr>`;
                }
            }).catch(err => {
                isLoadingSuggestions = false;
                console.error(err);
                tbody.innerHTML = `<tr><td colspan="25" class="text-center text-danger py-4">${err.message}</td></tr>`;
            });
    }

    function createSelectHtml(type, currentValue, hsId, colIndex, dataField, isLocked = false) {
        const val = currentValue ? currentValue.toUpperCase() : '';
        const listId = `datalist_${type}_${hsId}_${colIndex}`;
        const opts = (type === 'subject') ? '<option value="T"><option value="H"><option value="C">' : '<option value="T"><option value="Đ"><option value="C">';
        const disabledAttr = isLocked ? 'disabled readonly' : '';
        return `
            <input list="${listId}" type="text" maxlength="1" data-hs="${hsId}" data-field="${dataField}" class="custom-select-grade fw-bold grade-text-color val-input" value="${val}" ${disabledAttr}>
            <datalist id="${listId}">${opts}</datalist>
        `;
    }

    function normalizeSingleGradeChar(rawChar, type) {
        const ch = String(rawChar || '').trim().toUpperCase();
        if (!ch) return '';
        if (type === 'subject') {
            if (ch === '1' || ch === 'T') return 'T';
            if (ch === '2' || ch === 'H') return 'H';
            if (ch === '3' || ch === 'C') return 'C';
            return '';
        } else {
            if (ch === '1' || ch === 'T') return 'T';
            if (ch === '2' || ch === 'D' || ch === 'Đ') return 'Đ';
            if (ch === '3' || ch === 'C') return 'C';
            return '';
        }
    }

    function attachKeydownEvents() {
        document.querySelectorAll('.custom-select-grade').forEach(input => {
            if (input.disabled) return;

            const triggerGradeCheck = () => {
                if (!sugMod) return;
                const field = input.getAttribute('data-field') || '';
                const hsId = input.getAttribute('data-hs');

                if (isPcnlPage()) {
                    const parts = field.split('_');
                    if (parts.length === 2) {
                        const stage = (parts[0] === 'gk') ? 'giua_ky' : 'cuoi_ky';
                        sugMod.handleSingleCriterionChanged(hsId, stage, parts[1]);
                    }
                } else if (isCommentOnlySubjectPage()) {
                    if (field === 'muc_dat_gk' || field === 'muc_dat_ck') {
                        sugMod.handleSubjectGradeChanged(hsId, field);
                    }
                }
            };

            input.addEventListener('keydown', function (e) {
                if (e.ctrlKey || e.metaKey || e.altKey) return;
                const key = e.key.toUpperCase();
                if (key === 'ARROWDOWN' || key === 'ARROWUP' || key === 'ENTER' || key === 'TAB') return;
                e.preventDefault();

                if (key === 'BACKSPACE' || key === 'DELETE') {
                    this.value = '';
                } else {
                    const mapped = normalizeSingleGradeChar(key, pageType);
                    if (mapped !== '') {
                        this.value = mapped;
                    }
                }
                triggerGradeCheck();
            });

            input.addEventListener('input', function () {
                const raw = this.value.trim();
                if (raw === '') {
                    triggerGradeCheck();
                    return;
                }
                const lastChar = raw.slice(-1);
                this.value = normalizeSingleGradeChar(lastChar, pageType);
                triggerGradeCheck();
            });

            input.addEventListener('change', triggerGradeCheck);
        });

        document.querySelectorAll('.input-diem-so').forEach(input => {
            if (input.disabled) return;

            input.addEventListener('keydown', function (e) {
                if (e.ctrlKey || e.metaKey || e.altKey) return;
                const navKeys = ['Backspace', 'Delete', 'Tab', 'ArrowLeft', 'ArrowRight', 'Home', 'End'];
                if (navKeys.includes(e.key)) return;

                if (e.key === 'Enter') {
                    e.preventDefault();
                    this.value = formatRoundedScore(this.value);
                    this.blur();
                    return;
                }

                if (/^[0-9]$/.test(e.key)) return;

                if (e.key === '.' || e.key === ',') {
                    const selStart = this.selectionStart ?? 0;
                    const selEnd = this.selectionEnd ?? 0;
                    const remaining = this.value.slice(0, selStart) + this.value.slice(selEnd);
                    if (!remaining.includes('.') && !remaining.includes(',')) return;
                }

                e.preventDefault();
            });

            input.addEventListener('input', function () {
                let cleaned = this.value.replace(/[^0-9.,]/g, '');
                let hasSep = false;
                let result = '';
                for (const ch of cleaned) {
                    if (ch === '.' || ch === ',') {
                        if (!hasSep) {
                            result += ch;
                            hasSep = true;
                        }
                    } else {
                        result += ch;
                    }
                }
                if (this.value !== result) this.value = result;
            });

            input.addEventListener('blur', function () {
                this.value = formatRoundedScore(this.value);
            });
        });
    }

    function canNhapDiem() {
        if (!currentLop || !hinhThucMonHienTai) return false;
        const khoi = parseInt(currentLop.split('_')[0]);
        const ht = String(hinhThucMonHienTai).trim();
        if (ht === 'diem_va_chu' || ht === 'Điểm số & Nhận xét') return true;
        if (ht === 'diem_va_chu_tu_k3' && khoi >= 3) return true;
        if (ht === 'diem_va_chu_tu_k4' && khoi >= 4) return true;
        return false;
    }

    function renderTable() {
        let dot = selectDotNhap.value;
        const hk = document.querySelector('input[name="btnHocKy"]:checked').value;
        const romanHk = (hk === 'HK1') ? 'I' : 'II';

        if (pageType === 'subject') {
            const hasDiem = canNhapDiem();

            thead.innerHTML = `
                <tr>
                    <th rowspan="2" width="5%">STT</th>
                    <th rowspan="2" width="25%">Họ và tên</th>
                    ${(dot === 'all' || dot === 'giua_ky') ? `<th colspan="2">Giữa học kỳ</th>` : ''}
                    ${(dot === 'all' || dot === 'cuoi_ky') ? `<th colspan="${hasDiem ? 3 : 2}">Cuối học kỳ ${romanHk}</th>` : ''}
                </tr>
                <tr>
                    ${(dot === 'all' || dot === 'giua_ky') ? '<th>Mức đạt được</th><th style="min-width: 280px;">Nhận xét GK</th>' : ''}
                    ${(dot === 'all' || dot === 'cuoi_ky') ? `<th>Mức đạt được</th>${hasDiem ? '<th>Điểm KTĐK</th>' : ''}<th style="min-width: 280px;">Nhận xét</th>` : ''}
                </tr>
            `;
            tbody.innerHTML = '';
            if (dsHocSinh.length === 0) {
                tbody.innerHTML = '<tr><td colspan="10" class="text-center text-muted py-4">Lớp chưa có học sinh.</td></tr>';
                return;
            }

            dsHocSinh.forEach((hs, idx) => {
                const isLocked = isStudentLocked(hs.ma_hs);
                const disabledAttr = isLocked ? 'disabled readonly' : '';
                const tr = document.createElement('tr');
                if (isLocked) tr.style.opacity = '0.82';

                let lockedBadge = isLocked ? `<span class="ms-1 small fw-semibold text-secondary">(Đã chốt)</span>` : '';

                let html = `
                    <td class="fw-bold align-middle">${idx + 1}</td>
                    <td class="text-start align-middle">
                        <div class="fw-bold student-name">${hs.ho} ${hs.ten}${lockedBadge}</div>
                        <div style="font-size: 0.75rem;" class="text-muted">${hs.ma_hs}</div>
                    </td>
                `;
                if (dot === 'all' || dot === 'giua_ky') {
                    html += `
                        <td class="align-middle">${createSelectHtml('subject', hs.muc_dat_gk, hs.ma_hs, 'gk1', 'muc_dat_gk', isLocked)}</td>
                        <td class="align-middle"><textarea rows="1" data-hs="${hs.ma_hs}" data-field="nx_gk" class="input-nx val-input" ${disabledAttr}>${escapeHtml(hs.nx_gk || '')}</textarea></td>
                    `;
                }
                if (dot === 'all' || dot === 'cuoi_ky') {
                    let val_diem_ck = formatRoundedScore(hs.diem_ck);
                    html += `
                        <td class="align-middle">${createSelectHtml('subject', hs.muc_dat_ck, hs.ma_hs, 'ck2', 'muc_dat_ck', isLocked)}</td>
                        ${hasDiem ? `<td class="align-middle"><input type="text" inputmode="decimal" maxlength="5" data-hs="${hs.ma_hs}" data-field="diem_ck" class="fw-bold grade-text-color val-input input-diem-so" value="${val_diem_ck}" ${disabledAttr}></td>` : ''}
                        <td class="align-middle"><textarea rows="1" data-hs="${hs.ma_hs}" data-field="nx_ck" class="input-nx val-input" ${disabledAttr}>${escapeHtml(hs.nx_ck || '')}</textarea></td>
                    `;
                }
                tr.innerHTML = html;
                tbody.appendChild(tr);
            });
        }
        else if (pageType === 'quality' || pageType === 'ability') {
            const criteria = getCriteriaList();
            const colCount = criteria.length;
            let thCols = criteria.map(c => `<th style="min-width: 90px;">${escapeHtml(c.ten_pcnl)}</th>`).join('');

            thead.innerHTML = `
                <tr>
                    <th rowspan="2" style="width: 50px;">STT</th>
                    <th rowspan="2" style="min-width: 185px;">Họ và tên</th>
                    ${(dot === 'all' || dot === 'giua_ky') ? `<th colspan="${colCount + 1}">Giữa học kỳ</th>` : ''}
                    ${(dot === 'all' || dot === 'cuoi_ky') ? `<th colspan="${colCount + 1}">Cuối học kỳ ${romanHk}</th>` : ''}
                </tr>
                <tr>
                    ${(dot === 'all' || dot === 'giua_ky') ? thCols + '<th style="min-width: 340px;">Nhận xét GK</th>' : ''}
                    ${(dot === 'all' || dot === 'cuoi_ky') ? thCols + '<th style="min-width: 340px;">Nhận xét</th>' : ''}
                </tr>
            `;
            tbody.innerHTML = '';
            if (dsHocSinh.length === 0) {
                tbody.innerHTML = '<tr><td colspan="25" class="text-center text-muted py-4">Lớp chưa có học sinh.</td></tr>';
                return;
            }

            dsHocSinh.forEach((hs, idx) => {
                const isLocked = isStudentLocked(hs.ma_hs);
                const tr = document.createElement('tr');
                if (isLocked) tr.style.opacity = '0.82';

                let lockedBadge = isLocked ? `<span class="ms-1 small fw-semibold text-secondary">(Đã chốt)</span>` : '';

                let html = `
                    <td class="fw-bold align-middle">${idx + 1}</td>
                    <td class="text-start align-middle" style="min-width: 185px;">
                        <div class="fw-bold student-name">${hs.ho} ${hs.ten}${lockedBadge}</div>
                        <div style="font-size: 0.75rem;" class="text-muted">${hs.ma_hs}</div>
                    </td>
                `;
                if (dot === 'all' || dot === 'giua_ky') {
                    let hiddenInputsGk = '';
                    criteria.forEach((c, i) => {
                        const fieldGrade = `gk_${c.ma_pcnl}`;
                        const fieldNx = `nx_gk_${c.ma_pcnl}`;
                        html += `<td class="align-middle">${createSelectHtml(pageType, hs[fieldGrade], hs.ma_hs, 'gk_' + i, fieldGrade, isLocked)}</td>`;
                        hiddenInputsGk += `<input type="hidden" data-hs="${hs.ma_hs}" data-field="${fieldNx}" class="val-input hidden-pcnl-nx" value="${escapeHtml(hs[fieldNx] || '')}">`;
                    });
                    html += `
                        <td class="align-middle" style="min-width: 340px;">
                            <div class="pcnl-nx-wrap">
                                <div tabindex="0" data-hs="${hs.ma_hs}" data-summary="giua_ky" class="pcnl-summary-box pcnl-summary-trigger"></div>
                            </div>
                            ${hiddenInputsGk}
                        </td>
                    `;
                }
                if (dot === 'all' || dot === 'cuoi_ky') {
                    let hiddenInputsCk = '';
                    criteria.forEach((c, i) => {
                        const fieldGrade = `ck_${c.ma_pcnl}`;
                        const fieldNx = `nx_ck_${c.ma_pcnl}`;
                        html += `<td class="align-middle">${createSelectHtml(pageType, hs[fieldGrade], hs.ma_hs, 'ck_' + i, fieldGrade, isLocked)}</td>`;
                        hiddenInputsCk += `<input type="hidden" data-hs="${hs.ma_hs}" data-field="${fieldNx}" class="val-input hidden-pcnl-nx" value="${escapeHtml(hs[fieldNx] || '')}">`;
                    });
                    html += `
                        <td class="align-middle" style="min-width: 340px;">
                            <div class="pcnl-nx-wrap">
                                <div tabindex="0" data-hs="${hs.ma_hs}" data-summary="cuoi_ky" class="pcnl-summary-box pcnl-summary-trigger"></div>
                            </div>
                            ${hiddenInputsCk}
                        </td>
                    `;
                }
                tr.innerHTML = html;
                tbody.appendChild(tr);
            });
        }
        attachKeydownEvents();
        if (sugMod) {
            sugMod.attachPcnlSuggestionEvents();
            sugMod.attachSubjectSuggestionEvents();
        }
        bindAutoResizeToContainer(tbody);
    }

    // ==========================================
    // CHUẨN HÓA & EXPORT / IMPORT EXCEL & LƯU ĐIỂM (GIỮ NGUYÊN LOGIC CŨ)
    // ==========================================
    function normalizeMucDatImport(rawVal, type) {
        if (rawVal === undefined || rawVal === null) return '';
        let s = String(rawVal).trim().toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd')
            .replace(/\s+/g, ' ');
        if (!s) return '';

        if (type === 'subject') {
            if (['1', 't', 'tot'].includes(s)) return 'T';
            if (['2', 'h', 'd', 'dat', 'hoan thanh'].includes(s)) return 'H';
            if (['3', 'c', 'can co gang', 'ccg'].includes(s)) return 'C';
            return '';
        } else {
            if (['1', 't', 'tot'].includes(s)) return 'T';
            if (['2', 'd', 'dat'].includes(s)) return 'Đ';
            if (['3', 'c', 'can co gang', 'ccg'].includes(s)) return 'C';
            return '';
        }
    }

    function normalizeDiemImport(rawVal) {
        return formatRoundedScore(rawVal);
    }

    function parseBulletComments(rawText, criteriaCount) {
        if (rawText === undefined || rawText === null) return [];
        const text = String(rawText).trim();
        if (!text) return [];

        let lines = text.split(/\r?\n/).map(l => l.trim()).filter(l => l !== '');
        if (lines.length === 1 && /\s+-\s+/.test(lines[0])) {
            lines = lines[0].split(/\s+(?=-\s*)/).map(l => l.trim()).filter(Boolean);
        }
        return lines.slice(0, criteriaCount).map(l => l.replace(/^[-•–—]\s*/, '').trim());
    }

    btnExport.addEventListener('click', function () {
        hideAlert();
        if (typeof XLSX === 'undefined' || dsHocSinh.length === 0) {
            showAlert('warning', 'Không có dữ liệu để xuất hoặc chưa tải thư viện Excel!');
            return;
        }

        let dot = selectDotNhap.value;
        let tenLop = selectLop.options[selectLop.selectedIndex].text.trim();
        let tenHK = document.querySelector('input[name="btnHocKy"]:checked').nextElementSibling.innerText.trim();
        let dotName = selectDotNhap.options[selectDotNhap.selectedIndex].text.trim();
        let matName = pageType === 'subject' ? "Môn học & HĐGD" : (pageType === 'quality' ? "Phẩm chất chủ yếu" : "Năng lực cốt lõi");
        let monName = pageType === 'subject' ? document.querySelector('.custom-tabs .nav-link.active').innerText.trim() : "";

        let excelData = [
            ["TRƯỜNG:", "TRƯỜNG TIỂU HỌC", "", "", "", "", ""],
            ["LỚP:", tenLop, "HỌC KỲ:", tenHK, "ĐỢT:", dotName, ""],
            ["MẶT ĐÁNH GIÁ:", matName, pageType === 'subject' ? "MÔN:" : "", pageType === 'subject' ? monName : "", "", "", ""],
            ["BẢNG ĐIỂM", "", "", "", "", "", ""]
        ];

        let headers = ["STT", "Mã HS", "Họ", "Tên"];
        const criteria = isPcnlPage() ? getCriteriaList() : [];

        if (pageType === 'subject') {
            if (dot === 'all' || dot === 'giua_ky') headers.push("Mức đạt GK", "Nhận xét GK");
            if (dot === 'all' || dot === 'cuoi_ky') headers.push("Mức đạt CK", "Điểm CK", "Nhận xét CK");
        } else {
            if (dot === 'all' || dot === 'giua_ky') {
                criteria.forEach(c => headers.push(`GK_${c.ten_pcnl}`));
                headers.push("Nhận xét GK");
            }
            if (dot === 'all' || dot === 'cuoi_ky') {
                criteria.forEach(c => headers.push(`CK_${c.ten_pcnl}`));
                headers.push("Nhận xét CK");
            }
        }
        excelData.push(headers);

        const rows = tbody.querySelectorAll('tr');
        rows.forEach((tr, index) => {
            let hsID = dsHocSinh[index].ma_hs;
            let ho = dsHocSinh[index].ho;
            let ten = dsHocSinh[index].ten;
            let rowData = [index + 1, hsID, ho, ten];

            if (pageType === 'subject') {
                tr.querySelectorAll('.val-input').forEach(inp => rowData.push(inp.value));
            } else {
                const buildBulletBlock = (prefix) => {
                    const lines = [];
                    criteria.forEach(c => {
                        const nxInp = tr.querySelector(`.val-input[data-field="nx_${prefix}_${c.ma_pcnl}"]`);
                        const val = nxInp ? nxInp.value.trim() : '';
                        if (val !== '') lines.push(`- ${val}`);
                    });
                    return lines.join('\n');
                };

                if (dot === 'all' || dot === 'giua_ky') {
                    criteria.forEach(c => {
                        const mdInp = tr.querySelector(`.val-input[data-field="gk_${c.ma_pcnl}"]`);
                        rowData.push(mdInp ? mdInp.value : '');
                    });
                    rowData.push(buildBulletBlock('gk'));
                }
                if (dot === 'all' || dot === 'cuoi_ky') {
                    criteria.forEach(c => {
                        const mdInp = tr.querySelector(`.val-input[data-field="ck_${c.ma_pcnl}"]`);
                        rowData.push(mdInp ? mdInp.value : '');
                    });
                    rowData.push(buildBulletBlock('ck'));
                }
            }
            excelData.push(rowData);
        });

        const ws = XLSX.utils.aoa_to_sheet(excelData);
        ws['!cols'] = [{ wpx: 40 }, { wpx: 95 }, { wpx: 120 }, { wpx: 70 }];
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, "BangDiem");
        XLSX.writeFile(wb, `BangDiem_${tenLop.replace(/\s+/g, '_')}_${matName.replace(/\s+/g, '')}.xlsx`);
    });

    // ==========================================
    // NHẬP DỮ LIỆU TỪ EXCEL
    // ==========================================
    if (importExcel) {
        importExcel.addEventListener('change', function (e) {
            hideAlert();
            const file = e.target.files[0];
            if (!file) return;

            if (typeof XLSX === 'undefined') {
                showAlert('danger', 'Chưa tải được thư viện đọc file Excel!');
                this.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function (evt) {
                try {
                    const data = new Uint8Array(evt.target.result);
                    const workbook = XLSX.read(data, { type: 'array' });
                    const sheet = workbook.Sheets[workbook.SheetNames[0]];
                    const rows = XLSX.utils.sheet_to_json(sheet, { header: 1, defval: '' });

                    let headerIdx = rows.findIndex(r =>
                        r.some(cell => String(cell).trim().toLowerCase() === 'mã hs')
                    );
                    if (headerIdx === -1) {
                        showAlert('danger', 'File Excel không đúng định dạng (không tìm thấy cột "Mã HS")!');
                        return;
                    }

                    const headers = rows[headerIdx].map(h => String(h).trim());
                    const idxMaHs = headers.findIndex(h => h.toLowerCase() === 'mã hs');
                    const dot = selectDotNhap.value;
                    const criteria = isPcnlPage() ? getCriteriaList() : [];
                    const importList = [];

                    for (let i = headerIdx + 1; i < rows.length; i++) {
                        const r = rows[i];
                        const maHs = String(r[idxMaHs] ?? '').trim();
                        if (!maHs || isStudentLocked(maHs)) continue;

                        const item = { ma_hs: maHs };
                        if (pageType === 'subject') {
                            const idxMdGk = headers.indexOf('Mức đạt GK');
                            const idxNxGk = headers.indexOf('Nhận xét GK');
                            const idxMdCk = headers.indexOf('Mức đạt CK');
                            const idxDiemCk = headers.indexOf('Điểm CK');
                            const idxNxCk = headers.indexOf('Nhận xét CK');

                            if (idxMdGk !== -1) item.muc_dat_gk = normalizeMucDatImport(r[idxMdGk], 'subject');
                            if (idxNxGk !== -1) item.nx_gk = String(r[idxNxGk] ?? '').trim();
                            if (idxMdCk !== -1) item.muc_dat_ck = normalizeMucDatImport(r[idxMdCk], 'subject');
                            if (idxDiemCk !== -1) item.diem_ck = normalizeDiemImport(r[idxDiemCk]);
                            if (idxNxCk !== -1) item.nx_ck = String(r[idxNxCk] ?? '').trim();
                        } else {
                            if (dot === 'all' || dot === 'giua_ky') {
                                criteria.forEach(c => {
                                    const colIdx = headers.indexOf(`GK_${c.ten_pcnl}`);
                                    if (colIdx !== -1) item[`gk_${c.ma_pcnl}`] = normalizeMucDatImport(r[colIdx], pageType);
                                });
                                const idxNxGk = headers.indexOf('Nhận xét GK');
                                if (idxNxGk !== -1) {
                                    const comments = parseBulletComments(r[idxNxGk], criteria.length);
                                    criteria.forEach((c, idx) => {
                                        if (comments[idx] !== undefined) item[`nx_gk_${c.ma_pcnl}`] = comments[idx];
                                    });
                                }
                            }
                            if (dot === 'all' || dot === 'cuoi_ky') {
                                criteria.forEach(c => {
                                    const colIdx = headers.indexOf(`CK_${c.ten_pcnl}`);
                                    if (colIdx !== -1) item[`ck_${c.ma_pcnl}`] = normalizeMucDatImport(r[colIdx], pageType);
                                });
                                const idxNxCk = headers.indexOf('Nhận xét CK');
                                if (idxNxCk !== -1) {
                                    const comments = parseBulletComments(r[idxNxCk], criteria.length);
                                    criteria.forEach((c, idx) => {
                                        if (comments[idx] !== undefined) item[`nx_ck_${c.ma_pcnl}`] = comments[idx];
                                    });
                                }
                            }
                        }
                        importList.push(item);
                    }

                    if (importList.length === 0) {
                        showAlert('warning', 'Không có dữ liệu hợp lệ để nhập từ file Excel.');
                        return;
                    }

                    const hk = document.querySelector('input[name="btnHocKy"]:checked').value;
                    const formData = new FormData();
                    formData.append('action', 'import_excel');
                    formData.append('lopData', currentLop);
                    formData.append('namHoc', document.getElementById('namHocCurrent').value);
                    formData.append('hocKy', hk);
                    formData.append('pageType', pageType);
                    if (pageType === 'subject') formData.append('maMon', currentMon);
                    formData.append('importData', JSON.stringify(importList));

                    fetch(ajaxGradeUrl, { method: 'POST', body: formData })
                        .then(res => res.json())
                        .then(res => {
                            if (res.status === 'success') {
                                showAlert('success', res.message || 'Nhập dữ liệu từ Excel thành công!', 4000);
                                loadDanhSach();
                            } else {
                                showAlert('danger', res.message || 'Lỗi khi nhập dữ liệu Excel!');
                            }
                        })
                        .catch(err => showAlert('danger', 'Lỗi kết nối khi nhập Excel: ' + err.message));
                } catch (err) {
                    showAlert('danger', 'Không thể đọc file Excel: ' + err.message);
                }
            };
            reader.readAsArrayBuffer(file);
            this.value = '';
        });
    }

    // ==========================================
    // LƯU ĐIỂM / ĐÁNH GIÁ VÀO CSDL
    // ==========================================
    if (btnLuuDiem) {
        btnLuuDiem.addEventListener('click', function () {
            hideAlert();
            if (!currentLop || dsHocSinh.length === 0) {
                showAlert('warning', 'Không có dữ liệu học sinh để lưu!');
                return;
            }
            if (pageType === 'subject' && !currentMon) {
                showAlert('warning', 'Vui lòng chọn môn học trước khi lưu!');
                return;
            }

            const dot = selectDotNhap.value;
            const saveData = [];

            tbody.querySelectorAll('tr').forEach((tr, index) => {
                const hs = dsHocSinh[index];
                if (!hs || isStudentLocked(hs.ma_hs)) return;

                // Giữ lại dữ liệu cũ của đợt đang bị ẩn (nếu giáo viên đang lọc riêng GK hoặc CK)
                const rowObj = { ...hs };
                delete rowObj.ho;
                delete rowObj.ten;
                delete rowObj.da_chot;

                tr.querySelectorAll('.val-input').forEach(inp => {
                    const field = inp.getAttribute('data-field');
                    if (field) {
                        rowObj[field] = inp.value.trim();
                    }
                });

                saveData.push(rowObj);
            });

            if (saveData.length === 0) {
                showAlert('warning', 'Tất cả học sinh trong danh sách đã được ký chốt, không có dữ liệu mới để lưu!');
                return;
            }

            const origHtml = btnLuuDiem.innerHTML;
            btnLuuDiem.disabled = true;
            btnLuuDiem.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Đang lưu...';

            const hk = document.querySelector('input[name="btnHocKy"]:checked').value;
            const formData = new FormData();
            formData.append('action', 'save_grades');
            formData.append('lopData', currentLop);
            formData.append('namHoc', document.getElementById('namHocCurrent').value);
            formData.append('hocKy', hk);
            formData.append('pageType', pageType);
            if (pageType === 'subject') formData.append('maMon', currentMon);
            formData.append('saveData', JSON.stringify(saveData));

            fetch(ajaxGradeUrl, { method: 'POST', body: formData })
                .then(async res => {
                    const text = await res.text();
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        throw new Error(`HTTP ${res.status}: ${text.replace(/<[^>]*>/g, '').trim().substring(0, 220)}`);
                    }
                })
                .then(res => {
                    if (res.status === 'success') {
                        if (res.suggestions) suggestionPool = res.suggestions;
                        showAlert('success', res.message || 'Lưu dữ liệu thành công!', 4000);
                        // Cập nhật lại bộ nhớ tạm dsHocSinh để đổi đợt nhập không bị mất dữ liệu vừa lưu
                        saveData.forEach(saved => {
                            const target = dsHocSinh.find(item => String(item.ma_hs) === String(saved.ma_hs));
                            if (target) Object.assign(target, saved);
                        });
                    } else {
                        showAlert('danger', res.message || 'Lưu dữ liệu thất bại!');
                    }
                })
                .catch(err => {
                    console.error(err);
                    showAlert('danger', 'Lỗi khi lưu dữ liệu: ' + err.message);
                })
                .finally(() => {
                    btnLuuDiem.disabled = false;
                    btnLuuDiem.innerHTML = origHtml;
                });
        });
    }
});