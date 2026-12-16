document.addEventListener("DOMContentLoaded", function () {
    const selectLop = document.getElementById('selectLop');
    const groupHocKy = document.getElementsByName('btnHocKy');
    const selectDotNhap = document.getElementById('selectDotNhap');

    const pageType = document.getElementById('pageType').value;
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
    let currentSchoolName = 'TRƯỜNG TIỂU HỌC';
    let dsMonHoc = [];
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
            detailHtml = `<ul class="mb-0 mt-2 ps-3 small" style="max-height: 240px; overflow-y: auto;">${lis}</ul>`;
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

    // =========================================================================
    // CẬP NHẬT TRẠNG THÁI MÀU CẢNH BÁO CHO CÁC Ô NHẬP ĐIỂM / MỨC ĐẠT & NHẬN XÉT
    // =========================================================================
    function applyCellStateClass(el, state) {
        if (!el) return;
        el.classList.remove('pcnl-state-empty', 'pcnl-state-no-nx', 'pcnl-state-complete');
        if (state) el.classList.add(state);
    }

    function updateRowVisualStates(tr) {
        if (!tr) return;

        if (pageType === 'subject') {
            const inpMdGk = tr.querySelector('input[data-field="muc_dat_gk"]');
            const txtNxGk = tr.querySelector('textarea[data-field="nx_gk"]');
            if (inpMdGk) {
                const hasMdGk = inpMdGk.value.trim() !== '';
                const hasNxGk = txtNxGk ? txtNxGk.value.trim() !== '' : false;
                if (!hasMdGk) {
                    applyCellStateClass(inpMdGk, 'pcnl-state-empty');
                    applyCellStateClass(txtNxGk, 'pcnl-state-complete');
                } else if (!hasNxGk) {
                    applyCellStateClass(inpMdGk, 'pcnl-state-no-nx');
                    applyCellStateClass(txtNxGk, 'pcnl-state-no-nx');
                } else {
                    applyCellStateClass(inpMdGk, 'pcnl-state-complete');
                    applyCellStateClass(txtNxGk, 'pcnl-state-complete');
                }
            }

            const inpMdCk = tr.querySelector('input[data-field="muc_dat_ck"]');
            const inpDiemCk = tr.querySelector('input[data-field="diem_ck"]');
            const txtNxCk = tr.querySelector('textarea[data-field="nx_ck"]');

            if (inpMdCk || inpDiemCk) {
                const hasMdCk = inpMdCk ? inpMdCk.value.trim() !== '' : true;
                const hasDiemCk = inpDiemCk ? inpDiemCk.value.trim() !== '' : true;
                const hasNxCk = txtNxCk ? txtNxCk.value.trim() !== '' : false;

                if (inpMdCk) {
                    if (!hasMdCk) applyCellStateClass(inpMdCk, 'pcnl-state-empty');
                    else if (!hasNxCk) applyCellStateClass(inpMdCk, 'pcnl-state-no-nx');
                    else applyCellStateClass(inpMdCk, 'pcnl-state-complete');
                }

                if (inpDiemCk) {
                    if (!hasDiemCk) applyCellStateClass(inpDiemCk, 'pcnl-state-empty');
                    else if (!hasNxCk) applyCellStateClass(inpDiemCk, 'pcnl-state-no-nx');
                    else applyCellStateClass(inpDiemCk, 'pcnl-state-complete');
                }

                const hasAnyCkScore = (inpMdCk && inpMdCk.value.trim() !== '') || (inpDiemCk && inpDiemCk.value.trim() !== '');
                if (txtNxCk) {
                    if (hasAnyCkScore && !hasNxCk) applyCellStateClass(txtNxCk, 'pcnl-state-no-nx');
                    else applyCellStateClass(txtNxCk, 'pcnl-state-complete');
                }
            }
        } else if (isPcnlPage()) {
            const criteria = getCriteriaList();
            ['gk', 'ck'].forEach(prefix => {
                const stageName = prefix === 'gk' ? 'giua_ky' : 'cuoi_ky';
                const summaryBox = tr.querySelector(`.pcnl-summary-box[data-summary="${stageName}"]`);
                let hasAnyGrade = false;
                let hasMissingNx = false;

                criteria.forEach(c => {
                    const gradeInp = tr.querySelector(`input[data-field="${prefix}_${c.ma_pcnl}"]`);
                    const nxHidden = tr.querySelector(`input[data-field="nx_${prefix}_${c.ma_pcnl}"]`);
                    if (!gradeInp) return;

                    const hasGrade = gradeInp.value.trim() !== '';
                    const hasNx = nxHidden ? nxHidden.value.trim() !== '' : false;

                    if (!hasGrade) {
                        applyCellStateClass(gradeInp, 'pcnl-state-empty');
                    } else {
                        hasAnyGrade = true;
                        if (!hasNx) {
                            applyCellStateClass(gradeInp, 'pcnl-state-no-nx');
                            hasMissingNx = true;
                        } else {
                            applyCellStateClass(gradeInp, 'pcnl-state-complete');
                        }
                    }
                });

                if (summaryBox) {
                    if (hasAnyGrade && hasMissingNx) applyCellStateClass(summaryBox, 'pcnl-state-no-nx');
                    else applyCellStateClass(summaryBox, 'pcnl-state-complete');
                }
            });
        }
    }

    function updateAllVisualStates() {
        if (!tbody) return;
        tbody.querySelectorAll('tr').forEach(updateRowVisualStates);
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[m]);
    }

    function normalizeCompareText(str) {
        return String(str ?? '')
            .trim()
            .replace(/\s+/g, ' ')
            .toLowerCase();
    }

    function checkSubjectCanScore(hinhThuc, lopVal) {
        if (!lopVal || !hinhThuc) return false;
        const khoi = parseInt(String(lopVal).split('_')[0], 10);
        const ht = String(hinhThuc).trim();
        if (ht === 'diem_va_chu' || ht === 'Điểm số & Nhận xét') return true;
        if (ht === 'diem_va_chu_tu_k3' && khoi >= 3) return true;
        if (ht === 'diem_va_chu_tu_k4' && khoi >= 4) return true;
        return false;
    }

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

    groupHocKy.forEach(btn => btn.addEventListener('change', () => {
        hideAlert();
        updateStepperLinks();
        if (pageType === 'subject') loadMonHocTabs();
        else loadDanhSach();
    }));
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
                dsMonHoc = (res.status === 'success' && Array.isArray(res.data)) ? res.data : [];
                if (dsMonHoc.length > 0) {
                    const keepIdx = dsMonHoc.findIndex(m => String(m.ma_mon) === String(currentMon));
                    const activeIdx = keepIdx !== -1 ? keepIdx : 0;

                    dsMonHoc.forEach((mon, idx) => {
                        const li = document.createElement('li');
                        li.className = 'nav-item';
                        li.innerHTML = `<a class="nav-link ${idx === activeIdx ? 'active' : ''}" data-mon="${mon.ma_mon}">${mon.ten_mon}</a>`;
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
                    currentMon = dsMonHoc[activeIdx].ma_mon;
                    currentMonName = dsMonHoc[activeIdx].ten_mon;
                    hinhThucMonHienTai = dsMonHoc[activeIdx].hinh_thuc_danh_gia;
                    loadDanhSach();
                } else {
                    currentMon = '';
                    currentMonName = '';
                    hinhThucMonHienTai = '';
                    monHocTabs.innerHTML = `<li class="nav-item"><span class="nav-link py-3 text-danger">${res.message || 'Không có môn học'}</span></li>`;
                    bangDiemCard.classList.add('d-none');
                }
            }).catch(err => {
                console.error(err);
                monHocTabs.innerHTML = `<li class="nav-item"><span class="nav-link py-3 text-danger">Lỗi: ${err.message}</span></li>`;
            });
    }

    function loadDanhSach(keepCurrentAlert = false) {
        if (!currentLop) return;
        if (pageType === 'subject' && !currentMon) return;

        if (!keepCurrentAlert) hideAlert();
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
                    if (res.ten_truong) currentSchoolName = res.ten_truong;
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
                const tr = input.closest('tr');
                if (tr) updateRowVisualStates(tr);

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
                    updateRowVisualStates(this.closest('tr'));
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
                updateRowVisualStates(this.closest('tr'));
            });

            input.addEventListener('blur', function () {
                this.value = formatRoundedScore(this.value);
                updateRowVisualStates(this.closest('tr'));
            });
        });

        document.querySelectorAll('textarea.input-nx').forEach(ta => {
            ta.addEventListener('input', function () {
                updateRowVisualStates(this.closest('tr'));
            });
            ta.addEventListener('change', function () {
                updateRowVisualStates(this.closest('tr'));
            });
        });
    }

    function canNhapDiem() {
        return checkSubjectCanScore(hinhThucMonHienTai, currentLop);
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
        updateAllVisualStates();
    }

    // =========================================================================
    // KIỂM TRA & CHUẨN HÓA KHI IMPORT EXCEL:
    // - Ô đúng: chuẩn hóa và đưa vào dữ liệu import bình thường
    // - Ô sai: bỏ trống (value = '') và trả về mô tả lỗi cụ thể + hướng giải quyết
    // =========================================================================
    function validateAndParseMucDatImport(rawVal, type, excelRowNum, colLabel, studentName) {
        if (rawVal === undefined || rawVal === null || String(rawVal).trim() === '') {
            return { valid: true, value: '' };
        }
        const rawDisplay = String(rawVal).trim();
        const s = rawDisplay.toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd')
            .replace(/\s+/g, ' ');

        if (type === 'subject') {
            if (['1', 't', 'tot'].includes(s)) return { valid: true, value: 'T' };
            if (['2', 'h', 'd', 'dat', 'hoan thanh'].includes(s)) return { valid: true, value: 'H' };
            if (['3', 'c', 'can co gang', 'ccg'].includes(s)) return { valid: true, value: 'C' };
            return {
                valid: false,
                value: '',
                error: `Dòng ${excelRowNum} (${studentName}) - Cột "${colLabel}": Giá trị "${rawDisplay}" sai định dạng nên hệ thống đã bỏ trống ô này. Hướng giải quyết: Chỉ nhập T (hoặc 1, Tốt), H (hoặc 2, Hoàn thành), C (hoặc 3, Chưa hoàn thành).`
            };
        } else {
            if (['1', 't', 'tot'].includes(s)) return { valid: true, value: 'T' };
            if (['2', 'd', 'dat'].includes(s)) return { valid: true, value: 'Đ' };
            if (['3', 'c', 'can co gang', 'ccg'].includes(s)) return { valid: true, value: 'C' };
            const matLabel = (type === 'quality') ? 'phẩm chất' : 'năng lực';
            return {
                valid: false,
                value: '',
                error: `Dòng ${excelRowNum} (${studentName}) - Cột "${colLabel}": Giá trị "${rawDisplay}" sai định dạng mức đạt ${matLabel} nên hệ thống đã bỏ trống ô này. Hướng giải quyết: Chỉ nhập T (hoặc 1, Tốt), Đ (hoặc 2, Đạt), C (hoặc 3, Cần cố gắng).`
            };
        }
    }

    function validateAndParseDiemImport(rawVal, excelRowNum, colLabel, studentName) {
        if (rawVal === undefined || rawVal === null || String(rawVal).trim() === '') {
            return { valid: true, value: '' };
        }
        const rawDisplay = String(rawVal).trim();
        const normalized = rawDisplay.replace(/,/g, '.');

        if (!/^-?\d+(\.\d+)?$/.test(normalized)) {
            return {
                valid: false,
                value: '',
                error: `Dòng ${excelRowNum} (${studentName}) - Cột "${colLabel}": Điểm "${rawDisplay}" sai định dạng (chứa chữ hoặc ký tự không hợp lệ) nên hệ thống đã bỏ trống ô này. Hướng giải quyết: Nhập số hợp lệ từ 0 đến 10 (ví dụ: 8, 8.5, 10).`
            };
        }

        const num = parseFloat(normalized);
        if (isNaN(num) || num < 0 || num > 10) {
            return {
                valid: false,
                value: '',
                error: `Dòng ${excelRowNum} (${studentName}) - Cột "${colLabel}": Điểm "${rawDisplay}" nằm ngoài thang điểm 0–10 nên hệ thống đã bỏ trống ô này. Hướng giải quyết: Nhập lại điểm trong khoảng từ 0 đến 10 (nếu gõ thiếu dấu thập phân như 85 thì sửa thành 8.5).`
            };
        }

        return { valid: true, value: String(Math.round(num)) };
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

    function buildExpectedExcelHeaders(dot, criteria) {
        const expected = ["STT", "Mã HS", "Họ", "Tên"];
        if (pageType === 'subject') {
            if (dot === 'all' || dot === 'giua_ky') expected.push("Mức đạt GK", "Nhận xét GK");
            if (dot === 'all' || dot === 'cuoi_ky') {
                expected.push("Mức đạt CK");
                if (canNhapDiem()) expected.push("Điểm CK");
                expected.push("Nhận xét CK");
            }
        } else {
            if (dot === 'all' || dot === 'giua_ky') {
                criteria.forEach(c => expected.push(`GK_${c.ten_pcnl}`));
                expected.push("Nhận xét GK");
            }
            if (dot === 'all' || dot === 'cuoi_ky') {
                criteria.forEach(c => expected.push(`CK_${c.ten_pcnl}`));
                expected.push("Nhận xét CK");
            }
        }
        return expected;
    }

    btnExport.addEventListener('click', function () {
        hideAlert();
        if (typeof XLSX === 'undefined' || dsHocSinh.length === 0) {
            showAlert('warning', 'Không có dữ liệu để xuất hoặc chưa tải thư viện Excel!');
            return;
        }

        let dot = selectDotNhap.value;
        let tenTruong = (currentSchoolName || 'TRƯỜNG TIỂU HỌC').trim().toUpperCase();
        let tenLop = selectLop.options[selectLop.selectedIndex].text.trim();
        let tenHK = document.querySelector('input[name="btnHocKy"]:checked').nextElementSibling.innerText.trim();
        let dotName = selectDotNhap.options[selectDotNhap.selectedIndex].text.trim();
        let matName = pageType === 'subject' ? "Môn học & HĐGD" : (pageType === 'quality' ? "Phẩm chất chủ yếu" : "Năng lực cốt lõi");
        let monName = pageType === 'subject' ? (document.querySelector('.custom-tabs .nav-link.active')?.innerText.trim() || currentMonName) : "";

        const criteria = isPcnlPage() ? getCriteriaList() : [];
        let headers = buildExpectedExcelHeaders(dot, criteria);
        const totalCols = headers.length;
        const lastColIdx = Math.max(totalCols - 1, 6);

        const padRow = (arr) => {
            const out = arr.slice();
            while (out.length <= lastColIdx) out.push("");
            return out;
        };

        let excelData = [
            padRow([tenTruong]),
            padRow([tenLop, "", "HỌC KỲ:", tenHK, "ĐỢT:", dotName]),
            padRow(["MẶT ĐÁNH GIÁ:", matName, pageType === 'subject' ? "MÔN:" : "", pageType === 'subject' ? monName : ""]),
            padRow(["BẢNG ĐIỂM"]),
            headers
        ];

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

        const merges = [
            { s: { r: 0, c: 0 }, e: { r: 0, c: lastColIdx } },
            { s: { r: 1, c: 0 }, e: { r: 1, c: 1 } },
            { s: { r: 3, c: 0 }, e: { r: 3, c: lastColIdx } }
        ];
        if (pageType === 'subject') {
            if (lastColIdx >= 3) {
                merges.push({ s: { r: 2, c: 3 }, e: { r: 2, c: lastColIdx } });
            }
        } else {
            if (lastColIdx >= 1) {
                merges.push({ s: { r: 2, c: 1 }, e: { r: 2, c: lastColIdx } });
            }
        }
        ws['!merges'] = merges;

        const colsWidth = [
            { wch: 16 },
            { wch: 16 },
            { wch: 22 },
            { wch: 16 }
        ];
        for (let c = 4; c < totalCols; c++) {
            const hLabel = String(headers[c] || '');
            if (hLabel.toLowerCase().includes('nhận xét')) {
                colsWidth.push({ wch: 36 });
            } else {
                colsWidth.push({ wch: Math.max(15, hLabel.length + 4) });
            }
        }
        ws['!cols'] = colsWidth;

        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, "BangDiem");
        const safeMonSuffix = (pageType === 'subject' && monName) ? `_${monName.replace(/\s+/g, '_')}` : '';
        XLSX.writeFile(wb, `BangDiem_${tenLop.replace(/\s+/g, '_')}_${matName.replace(/\s+/g, '')}${safeMonSuffix}.xlsx`);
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
                showAlert('danger', 'Chưa tải được thư viện đọc file Excel! Hướng giải quyết: Kiểm tra kết nối mạng và tải lại trang.');
                this.value = '';
                return;
            }

            if (!currentLop || dsHocSinh.length === 0) {
                showAlert('warning', 'Vui lòng chọn lớp có danh sách học sinh trước khi nhập dữ liệu!');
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
                        showAlert(
                            'danger',
                            'File Excel không đúng định dạng biểu mẫu (không tìm thấy cột "Mã HS")!',
                            0,
                            ['Hướng giải quyết: Nhấn nút "Xuất dữ liệu" / "Xuất Excel" trên hệ thống để tải file mẫu chuẩn, điền điểm vào file đó rồi nhập lại.']
                        );
                        return;
                    }

                    const metaErrors = [];
                    const expectedTruong = normalizeCompareText(currentSchoolName || 'TRƯỜNG TIỂU HỌC');
                    const expectedLop = normalizeCompareText(selectLop.options[selectLop.selectedIndex]?.text || '');
                    const expectedHK = normalizeCompareText(document.querySelector('input[name="btnHocKy"]:checked')?.nextElementSibling?.innerText || '');
                    const expectedDot = normalizeCompareText(selectDotNhap.options[selectDotNhap.selectedIndex]?.text || '');
                    const expectedMat = normalizeCompareText(
                        pageType === 'subject' ? "Môn học & HĐGD" : (pageType === 'quality' ? "Phẩm chất chủ yếu" : "Năng lực cốt lõi")
                    );

                    const row0 = rows[0] || [];
                    const row1 = rows[1] || [];
                    const row2 = rows[2] || [];

                    const fileTruong = String(row0[0] ?? '').trim();
                    const fileLop = String(row1[0] ?? '').trim();

                    if (normalizeCompareText(fileTruong) !== expectedTruong) {
                        metaErrors.push(`Tên trường trong file ("${fileTruong}") không khớp với trường hiện tại ("${currentSchoolName}"). Hướng giải quyết: Dùng đúng file Excel được xuất từ trường "${currentSchoolName}".`);
                    }
                    if (normalizeCompareText(fileLop) !== expectedLop) {
                        metaErrors.push(`Lớp trong file ("${fileLop}") không khớp với lớp đang chọn ("${selectLop.options[selectLop.selectedIndex]?.text.trim()}"). Hướng giải quyết: Chọn đúng lớp trên bộ lọc hoặc chọn đúng file Excel của lớp này.`);
                    }
                    if (normalizeCompareText(row1[2]) !== 'học kỳ:' || normalizeCompareText(row1[3]) !== expectedHK) {
                        metaErrors.push(`Học kỳ trong file ("${String(row1[3] ?? '').trim()}") không khớp với học kỳ đang chọn ("${document.querySelector('input[name="btnHocKy"]:checked')?.nextElementSibling?.innerText.trim()}"). Hướng giải quyết: Chuyển bộ lọc sang đúng Học kỳ của file Excel.`);
                    }
                    if (normalizeCompareText(row1[4]) !== 'đợt:' || normalizeCompareText(row1[5]) !== expectedDot) {
                        metaErrors.push(`Đợt nhập điểm trong file ("${String(row1[5] ?? '').trim()}") không khớp với đợt đang chọn ("${selectDotNhap.options[selectDotNhap.selectedIndex]?.text.trim()}"). Hướng giải quyết: Chọn đúng Đợt nhập điểm trên bộ lọc khớp với ô F2 của file.`);
                    }
                    if (normalizeCompareText(row2[0]) !== 'mặt đánh giá:' || normalizeCompareText(row2[1]) !== expectedMat) {
                        metaErrors.push(`Mặt đánh giá trong file ("${String(row2[1] ?? '').trim()}") không khớp với trang hiện tại. Hướng giải quyết: Chuyển sang đúng mục đánh giá tương ứng trên thanh luồng nhập điểm.`);
                    }

                    let targetMonCode = currentMon;
                    let targetMonName = currentMonName;
                    let targetMonHinhThuc = hinhThucMonHienTai;

                    if (pageType === 'subject') {
                        if (normalizeCompareText(row2[2]) !== 'môn:') {
                            metaErrors.push('Thiếu nhãn "MÔN:" tại ô C3 trong file Excel. Hướng giải quyết: Không chỉnh sửa 4 dòng tiêu đề đầu tiên của file mẫu.');
                        } else {
                            const fileMonRaw = String(row2[3] ?? '').trim();
                            if (!fileMonRaw) {
                                metaErrors.push('Ô tên môn (D3) trong file Excel đang bị để trống. Hướng giải quyết: Điền đúng tên môn học hoặc xuất lại file mẫu từ hệ thống.');
                            } else {
                                const matchedMon = dsMonHoc.find(m => normalizeCompareText(m.ten_mon) === normalizeCompareText(fileMonRaw));
                                if (!matchedMon) {
                                    metaErrors.push(`Môn "${fileMonRaw}" không thuộc danh sách môn học bạn được phân công giảng dạy ở lớp và học kỳ này. Hướng giải quyết: Kiểm tra lại tên môn tại ô D3 hoặc chọn đúng lớp được phân công.`);
                                } else {
                                    targetMonCode = matchedMon.ma_mon;
                                    targetMonName = matchedMon.ten_mon;
                                    targetMonHinhThuc = matchedMon.hinh_thuc_danh_gia;
                                }
                            }
                        }
                    }

                    if (metaErrors.length > 0) {
                        showAlert('danger', 'Không thể nhập dữ liệu do thông tin tiêu đề file Excel không khớp:', 0, metaErrors);
                        return;
                    }

                    const dot = selectDotNhap.value;
                    const criteria = isPcnlPage() ? getCriteriaList() : [];
                    const rawHeaders = rows[headerIdx].map(h => String(h).trim());
                    while (rawHeaders.length > 0 && rawHeaders[rawHeaders.length - 1] === '') {
                        rawHeaders.pop();
                    }

                    const expectedHeaders = buildExpectedExcelHeaders(dot, criteria);
                    if (pageType === 'subject') {
                        const targetCanScore = checkSubjectCanScore(targetMonHinhThuc, currentLop);
                        const fileHasScoreCol = rawHeaders.some(h => normalizeCompareText(h) === 'điểm ck');

                        if (fileHasScoreCol && !targetCanScore) {
                            showAlert(
                                'danger',
                                `Môn "${targetMonName}" chỉ đánh giá bằng nhận xét (không có điểm số), không khớp với file Excel đang có cột "Điểm CK"!`,
                                0,
                                [`Hướng giải quyết: Xuất lại file mẫu mới của môn "${targetMonName}" và không tự thêm cột "Điểm CK".`]
                            );
                            return;
                        }
                        if (!fileHasScoreCol && targetCanScore && (dot === 'all' || dot === 'cuoi_ky')) {
                            showAlert(
                                'danger',
                                `Môn "${targetMonName}" bắt buộc có cột "Điểm CK" ở cuối kỳ, không khớp với file Excel chỉ có nhận xét!`,
                                0,
                                [`Hướng giải quyết: Xuất lại file mẫu của môn "${targetMonName}" để có đầy đủ cột "Điểm CK".`]
                            );
                            return;
                        }
                    }

                    const headerMismatch =
                        rawHeaders.length !== expectedHeaders.length ||
                        expectedHeaders.some((expCol, idx) => normalizeCompareText(rawHeaders[idx]) !== normalizeCompareText(expCol));

                    if (headerMismatch) {
                        showAlert(
                            'danger',
                            'Cấu trúc các cột tiêu đề trong file Excel đã bị thay đổi so với mẫu xuất ra!',
                            0,
                            [
                                `Cột chuẩn yêu cầu: ${expectedHeaders.join(' | ')}`,
                                `Cột trong file của bạn: ${rawHeaders.join(' | ')}`,
                                'Hướng giải quyết: Giữ nguyên tên và thứ tự các cột tiêu đề như file mẫu xuất từ hệ thống.'
                            ]
                        );
                        return;
                    }

                    const idxMaHs = rawHeaders.findIndex(h => h.toLowerCase() === 'mã hs');
                    const idxHo = rawHeaders.findIndex(h => h.toLowerCase() === 'họ');
                    const idxTen = rawHeaders.findIndex(h => h.toLowerCase() === 'tên');

                    const studentMap = new Map();
                    dsHocSinh.forEach(hs => {
                        studentMap.set(String(hs.ma_hs).trim(), {
                            ma_hs: String(hs.ma_hs).trim(),
                            ho: String(hs.ho ?? '').trim(),
                            ten: String(hs.ten ?? '').trim()
                        });
                    });

                    const seenIds = new Set();
                    const identityErrors = [];
                    const lockedStudentWarnings = [];
                    const cellFormatWarnings = [];
                    const importList = [];

                    for (let i = headerIdx + 1; i < rows.length; i++) {
                        const r = rows[i];
                        const isCompletelyEmpty = r.every(cell => String(cell ?? '').trim() === '');
                        if (isCompletelyEmpty) continue;

                        const excelRowNum = i + 1;
                        const maHs = String(r[idxMaHs] ?? '').trim();
                        const ho = String(r[idxHo] ?? '').trim();
                        const ten = String(r[idxTen] ?? '').trim();
                        const fullNameDisplay = `${ho} ${ten}`.trim() || 'Chưa rõ tên';

                        if (!maHs) {
                            identityErrors.push(`Dòng ${excelRowNum}: Thiếu Mã HS. Hướng giải quyết: Điền đúng Mã HS của học sinh theo danh sách lớp.`);
                            continue;
                        }

                        const dbStudent = studentMap.get(maHs);
                        if (!dbStudent) {
                            identityErrors.push(`Dòng ${excelRowNum}: Mã HS "${maHs}" không thuộc danh sách lớp này. Hướng giải quyết: Kiểm tra lại Mã HS hoặc xóa dòng thừa không thuộc lớp.`);
                            continue;
                        }

                        if (seenIds.has(maHs)) {
                            identityErrors.push(`Dòng ${excelRowNum}: Bị trùng lặp Mã HS "${maHs}" (${fullNameDisplay}). Hướng giải quyết: Xóa dòng bị trùng, mỗi học sinh chỉ xuất hiện 1 dòng.`);
                            continue;
                        }
                        seenIds.add(maHs);

                        if (
                            normalizeCompareText(ho) !== normalizeCompareText(dbStudent.ho) ||
                            normalizeCompareText(ten) !== normalizeCompareText(dbStudent.ten)
                        ) {
                            identityErrors.push(
                                `Dòng ${excelRowNum}: Mã HS "${maHs}" trên hệ thống là "${dbStudent.ho} ${dbStudent.ten}", không khớp với "${fullNameDisplay}". Hướng giải quyết: Sửa lại Họ và Tên cho đúng với Mã HS "${maHs}".`
                            );
                            continue;
                        }

                        // Học sinh đã ký chốt học bạ: ghi nhận để thông báo rõ ràng và không import dòng này
                        if (isStudentLocked(maHs)) {
                            lockedStudentWarnings.push(
                                `Dòng ${excelRowNum}: Học sinh ${dbStudent.ho} ${dbStudent.ten} (Mã HS: ${maHs}) đã được ký chốt học bạ nên không thể import.`
                            );
                            continue;
                        }

                        // Các ô đúng -> giữ giá trị chuẩn hóa; các ô sai -> bỏ trống ('') và ghi cảnh báo
                        const item = { ma_hs: maHs, ho: ho, ten: ten };

                        if (pageType === 'subject') {
                            const idxMdGk = rawHeaders.indexOf('Mức đạt GK');
                            const idxNxGk = rawHeaders.indexOf('Nhận xét GK');
                            const idxMdCk = rawHeaders.indexOf('Mức đạt CK');
                            const idxDiemCk = rawHeaders.indexOf('Điểm CK');
                            const idxNxCk = rawHeaders.indexOf('Nhận xét CK');

                            if (idxMdGk !== -1) {
                                const resMdGk = validateAndParseMucDatImport(r[idxMdGk], 'subject', excelRowNum, 'Mức đạt GK', fullNameDisplay);
                                if (!resMdGk.valid) cellFormatWarnings.push(resMdGk.error);
                                item.muc_dat_gk = resMdGk.value;
                            }
                            if (idxNxGk !== -1) item.nx_gk = String(r[idxNxGk] ?? '').trim();

                            if (idxMdCk !== -1) {
                                const resMdCk = validateAndParseMucDatImport(r[idxMdCk], 'subject', excelRowNum, 'Mức đạt CK', fullNameDisplay);
                                if (!resMdCk.valid) cellFormatWarnings.push(resMdCk.error);
                                item.muc_dat_ck = resMdCk.value;
                            }
                            if (idxDiemCk !== -1) {
                                const resDiemCk = validateAndParseDiemImport(r[idxDiemCk], excelRowNum, 'Điểm CK', fullNameDisplay);
                                if (!resDiemCk.valid) cellFormatWarnings.push(resDiemCk.error);
                                item.diem_ck = resDiemCk.value;
                            }
                            if (idxNxCk !== -1) item.nx_ck = String(r[idxNxCk] ?? '').trim();
                        } else {
                            if (dot === 'all' || dot === 'giua_ky') {
                                criteria.forEach(c => {
                                    const colLabel = `GK_${c.ten_pcnl}`;
                                    const colIdx = rawHeaders.indexOf(colLabel);
                                    if (colIdx !== -1) {
                                        const resMd = validateAndParseMucDatImport(r[colIdx], pageType, excelRowNum, colLabel, fullNameDisplay);
                                        if (!resMd.valid) cellFormatWarnings.push(resMd.error);
                                        item[`gk_${c.ma_pcnl}`] = resMd.value;
                                    }
                                });
                                const idxNxGk = rawHeaders.indexOf('Nhận xét GK');
                                if (idxNxGk !== -1) {
                                    const comments = parseBulletComments(r[idxNxGk], criteria.length);
                                    criteria.forEach((c, idx) => {
                                        if (comments[idx] !== undefined) item[`nx_gk_${c.ma_pcnl}`] = comments[idx];
                                    });
                                }
                            }
                            if (dot === 'all' || dot === 'cuoi_ky') {
                                criteria.forEach(c => {
                                    const colLabel = `CK_${c.ten_pcnl}`;
                                    const colIdx = rawHeaders.indexOf(colLabel);
                                    if (colIdx !== -1) {
                                        const resMd = validateAndParseMucDatImport(r[colIdx], pageType, excelRowNum, colLabel, fullNameDisplay);
                                        if (!resMd.valid) cellFormatWarnings.push(resMd.error);
                                        item[`ck_${c.ma_pcnl}`] = resMd.value;
                                    }
                                });
                                const idxNxCk = rawHeaders.indexOf('Nhận xét CK');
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

                    if (identityErrors.length > 0) {
                        showAlert(
                            'danger',
                            'Phát hiện sai lệch Mã HS / Họ tên học sinh trong file Excel, vui lòng sửa lại trước khi nhập:',
                            0,
                            identityErrors.slice(0, 15)
                        );
                        return;
                    }

                    // Nếu TẤT CẢ học sinh trong file đều đã ký chốt học bạ -> báo lỗi đỏ rõ ràng, không import
                    if (importList.length === 0) {
                        if (lockedStudentWarnings.length > 0) {
                            const details = [
                                ...lockedStudentWarnings,
                                'Hướng giải quyết: Học bạ của các học sinh trên đã được ký chốt khóa sổ. Nếu cần điều chỉnh điểm/nhận xét, vui lòng liên hệ Ban Giám hiệu hoặc Quản trị viên để mở khóa chốt học bạ trước khi nhập lại.'
                            ];
                            showAlert(
                                'danger',
                                `Không thể nhập dữ liệu! Toàn bộ ${lockedStudentWarnings.length} học sinh trong file Excel đều đã được ký chốt học bạ:`,
                                0,
                                details
                            );
                        } else {
                            showAlert(
                                'warning',
                                'File Excel không có dòng dữ liệu học sinh nào để nhập!',
                                0,
                                ['Hướng giải quyết: Kiểm tra lại file Excel và đảm bảo có ít nhất 1 dòng dữ liệu học sinh bên dưới dòng tiêu đề.']
                            );
                        }
                        return;
                    }

                    const hk = document.querySelector('input[name="btnHocKy"]:checked').value;
                    const formData = new FormData();
                    formData.append('action', 'import_excel');
                    formData.append('lopData', currentLop);
                    formData.append('namHoc', document.getElementById('namHocCurrent').value);
                    formData.append('hocKy', hk);
                    formData.append('pageType', pageType);
                    formData.append('dotImport', dot);
                    if (pageType === 'subject') {
                        formData.append('maMon', targetMonCode);
                        formData.append('hasScoreColumn', rawHeaders.some(h => normalizeCompareText(h) === 'điểm ck') ? '1' : '0');
                    }
                    formData.append('importData', JSON.stringify(importList));

                    fetch(ajaxGradeUrl, { method: 'POST', body: formData })
                        .then(res => res.json())
                        .then(res => {
                            if (res.status === 'success') {
                                const switchedSubject = (pageType === 'subject' && String(targetMonCode) !== String(currentMon));
                                if (switchedSubject) {
                                    currentMon = targetMonCode;
                                    currentMonName = targetMonName;
                                    hinhThucMonHienTai = targetMonHinhThuc;
                                    document.querySelectorAll('.custom-tabs .nav-link').forEach(a => {
                                        a.classList.toggle('active', String(a.getAttribute('data-mon')) === String(targetMonCode));
                                    });
                                }

                                // Gộp danh sách học sinh bị chốt từ phía server (phòng trường hợp vừa có người chốt trong lúc đang mở trang)
                                const allLockedWarnings = [...lockedStudentWarnings];
                                if (Array.isArray(res.skipped_locked_students)) {
                                    res.skipped_locked_students.forEach(st => {
                                        const tag = `(Mã HS: ${st.ma_hs})`;
                                        if (!allLockedWarnings.some(w => w.includes(tag))) {
                                            allLockedWarnings.push(
                                                `Học sinh ${st.ho_ten} (Mã HS: ${st.ma_hs}) đã được ký chốt học bạ nên không thể import.`
                                            );
                                        }
                                    });
                                }

                                const importedCount = Number(res.imported_count ?? importList.length);
                                const prefixSubject = switchedSubject ? `cho môn "${targetMonName}" ` : '';

                                // Trường hợp có học sinh đã ký chốt HOẶC có ô sai định dạng -> KHÔNG báo xanh thành công, báo cảnh báo chi tiết
                                if (allLockedWarnings.length > 0 || cellFormatWarnings.length > 0) {
                                    const combinedDetails = [];

                                    if (allLockedWarnings.length > 0) {
                                        combinedDetails.push(...allLockedWarnings);
                                        combinedDetails.push('Đối với học sinh đã được ký chốt: Không cần nhập lại cho các em đã chốt; nếu bắt buộc phải sửa điểm, hãy liên hệ Quản trị viên để mở chốt học bạ.');
                                    }

                                    if (cellFormatWarnings.length > 0) {
                                        const displayFmt = cellFormatWarnings.slice(0, 15);
                                        combinedDetails.push(...displayFmt);
                                        if (cellFormatWarnings.length > 15) {
                                            combinedDetails.push(`... và còn ${cellFormatWarnings.length - 15} ô sai định dạng khác đã được bỏ trống.`);
                                        }
                                    }

                                    let headline = `Đã nhập dữ liệu ${prefixSubject}cho ${importedCount} học sinh chưa ký chốt`;
                                    if (allLockedWarnings.length > 0 && cellFormatWarnings.length > 0) {
                                        headline += `, NHƯNG có ${allLockedWarnings.length} học sinh đã ký chốt học bạ không thể import và ${cellFormatWarnings.length} ô sai định dạng bị bỏ trống:`;
                                    } else if (allLockedWarnings.length > 0) {
                                        headline += `, NHƯNG có ${allLockedWarnings.length} học sinh đã ký chốt học bạ nên KHÔNG import được:`;
                                    } else {
                                        headline += `, nhưng có ${cellFormatWarnings.length} ô sai định dạng đã bị bỏ trống (vui lòng nhập bổ sung trên bảng hoặc sửa file Excel):`;
                                    }

                                    showAlert('warning', headline, 0, combinedDetails);
                                    loadDanhSach(true);
                                } else {
                                    const okMsg = switchedSubject
                                        ? `Nhập dữ liệu cho môn "${targetMonName}" (${importedCount} học sinh) thành công!`
                                        : (res.message || `Nhập dữ liệu từ Excel (${importedCount} học sinh) thành công!`);
                                    showAlert('success', okMsg, 4000);
                                    loadDanhSach(true);
                                }
                            } else {
                                showAlert('danger', res.message || 'Lỗi khi nhập dữ liệu Excel!', 0, res.errors || []);
                            }
                        })
                        .catch(err => showAlert('danger', 'Lỗi kết nối khi nhập Excel: ' + err.message));
                } catch (err) {
                    showAlert('danger', 'Không thể đọc file Excel: ' + err.message + '. Hướng giải quyết: Kiểm tra file có bị hỏng hoặc đang mở bởi phần mềm khác không.');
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

    // =========================================================================
    // CHỨC NĂNG XEM TRƯỚC & IN SỔ ĐÁNH GIÁ KHỔ A4 NGANG CHUẨN HÀNH CHÍNH
    // =========================================================================
    const btnPrintGrade = document.getElementById('btnPrintGrade');

    function ensureGradePrintDom() {
        if (!document.getElementById('gradeDirectPrintMount')) {
            const mount = document.createElement('div');
            mount.id = 'gradeDirectPrintMount';
            document.body.appendChild(mount);
        }

        if (!document.getElementById('gradePrintPreviewModal')) {
            const modalWrap = document.createElement('div');
            modalWrap.innerHTML = `
                <div class="modal fade" id="gradePrintPreviewModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-xl modal-dialog-scrollable">
                        <div class="modal-content rounded-4 border-0 shadow">
                            <div class="modal-header bg-light border-bottom">
                                <h6 class="modal-title fw-bold text-navy-dark mb-0">
                                    Xem trước bản in (Khổ A4 ngang - Chuẩn hành chính)
                                </h6>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-navy-bright btn-icon-action" id="btnConfirmGradePrint" title="In / Lưu PDF" aria-label="In / Lưu PDF">
                                        <i class="fa-solid fa-print"></i>
                                    </button>
                                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Đóng"></button>
                                </div>
                            </div>
                            <div class="modal-body p-0 grade-print-preview-backdrop">
                                <div id="gradePrintPreviewContent"></div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(modalWrap.firstElementChild);

            document.getElementById('btnConfirmGradePrint')?.addEventListener('click', () => {
                window.print();
            });
        }
    }

    function buildGradePrintSheetHtml() {
        const dot = selectDotNhap.value;
        const hk = document.querySelector('input[name="btnHocKy"]:checked')?.value || 'HK1';
        const romanHk = (hk === 'HK1') ? 'I' : 'II';
        const tenTruong = (currentSchoolName || 'TRƯỜNG TIỂU HỌC').trim().toUpperCase();
        const tenLop = selectLop.options[selectLop.selectedIndex]?.text.trim() || '';
        const namHoc = document.getElementById('namHocCurrent')?.value || '';
        const dotText = selectDotNhap.options[selectDotNhap.selectedIndex]?.text.replace(/--/g, '').trim() || 'Tất cả';

        let docTitle = 'BẢNG TỔNG HỢP ĐÁNH GIÁ MÔN HỌC VÀ HOẠT ĐỘNG GIÁO DỤC';
        let metaLine = `Năm học: ${escapeHtml(namHoc)} &nbsp;|&nbsp; ${escapeHtml(tenLop)} &nbsp;|&nbsp; Học kỳ ${romanHk} &nbsp;|&nbsp; Đợt: ${escapeHtml(dotText)}`;
        let roleLeftTitle = 'GIÁO VIÊN BỘ MÔN';

        if (pageType === 'subject') {
            const monLabel = document.querySelector('.custom-tabs .nav-link.active')?.innerText.trim() || currentMonName;
            metaLine += ` &nbsp;|&nbsp; Môn: <strong>${escapeHtml(monLabel)}</strong>`;
        } else if (pageType === 'quality') {
            docTitle = 'BẢNG TỔNG HỢP ĐÁNH GIÁ PHẨM CHẤT CHỦ YẾU CỦA HỌC SINH';
            roleLeftTitle = 'GIÁO VIÊN CHỦ NHIỆM';
        } else if (pageType === 'ability') {
            docTitle = 'BẢNG TỔNG HỢP ĐÁNH GIÁ NĂNG LỰC CỐT LÕI CỦA HỌC SINH';
            roleLeftTitle = 'GIÁO VIÊN CHỦ NHIỆM';
        }

        const rows = Array.from(tbody.querySelectorAll('tr'));
        let colgroupHtml = '';
        let theadHtml = '';
        let tbodyHtml = '';
        let isDenseTable = false;

        if (pageType === 'subject') {
            const hasDiem = canNhapDiem();
            const showGk = (dot === 'all' || dot === 'giua_ky');
            const showCk = (dot === 'all' || dot === 'cuoi_ky');

            // Cân chỉnh tỷ lệ phần trăm vừa khít chiều ngang A4 (100%)
            let cols = ['4%', '18%'];
            if (showGk && showCk) {
                if (hasDiem) cols.push('7%', '28%', '7%', '7%', '29%');
                else cols.push('8%', '31%', '8%', '31%');
            } else if (showGk) {
                cols.push('12%', '66%');
            } else if (showCk) {
                if (hasDiem) cols.push('11%', '11%', '56%');
                else cols.push('13%', '65%');
            }
            colgroupHtml = `<colgroup>${cols.map(w => `<col style="width: ${w};">`).join('')}</colgroup>`;

            theadHtml = `
                <tr>
                    <th rowspan="2">STT</th>
                    <th rowspan="2">Họ và tên</th>
                    ${showGk ? `<th colspan="2">Giữa học kỳ ${romanHk}</th>` : ''}
                    ${showCk ? `<th colspan="${hasDiem ? 3 : 2}">Cuối học kỳ ${romanHk}</th>` : ''}
                </tr>
                <tr>
                    ${showGk ? '<th>Mức đạt</th><th>Nhận xét giữa kỳ</th>' : ''}
                    ${showCk ? `<th>Mức đạt</th>${hasDiem ? '<th>Điểm KTĐK</th>' : ''}<th>Nhận xét cuối kỳ</th>` : ''}
                </tr>
            `;

            tbodyHtml = rows.map((tr, idx) => {
                const hs = dsHocSinh[idx];
                if (!hs) return '';
                const mdGk = tr.querySelector('[data-field="muc_dat_gk"]')?.value.trim() || '';
                const nxGk = tr.querySelector('[data-field="nx_gk"]')?.value.trim() || '';
                const mdCk = tr.querySelector('[data-field="muc_dat_ck"]')?.value.trim() || '';
                const diemCk = tr.querySelector('[data-field="diem_ck"]')?.value.trim() || '';
                const nxCk = tr.querySelector('[data-field="nx_ck"]')?.value.trim() || '';

                return `
                    <tr>
                        <td class="col-center">${idx + 1}</td>
                        <td class="col-left">${escapeHtml(hs.ho + ' ' + hs.ten)}</td>
                        ${showGk ? `<td class="col-center"><strong>${escapeHtml(mdGk)}</strong></td><td class="col-comment">${escapeHtml(nxGk)}</td>` : ''}
                        ${showCk ? `<td class="col-center"><strong>${escapeHtml(mdCk)}</strong></td>${hasDiem ? `<td class="col-center"><strong>${escapeHtml(diemCk)}</strong></td>` : ''}<td class="col-comment">${escapeHtml(nxCk)}</td>` : ''}
                    </tr>
                `;
            }).join('');
        } else {
            const criteria = getCriteriaList();
            const showGk = (dot === 'all' || dot === 'giua_ky');
            const showCk = (dot === 'all' || dot === 'cuoi_ky');
            const stageCount = (showGk ? 1 : 0) + (showCk ? 1 : 0);
            const totalDataCols = stageCount * (criteria.length + 1);
            isDenseTable = (totalDataCols >= 12);

            const sttW = 3.5;
            const nameW = isDenseTable ? 13.5 : 16.5;
            const remainW = 100 - sttW - nameW;
            const perStageW = remainW / stageCount;
            const nxW = isDenseTable ? (perStageW * 0.42) : (perStageW * 0.46);
            const critW = (perStageW - nxW) / criteria.length;

            let cols = [`${sttW}%`, `${nameW}%`];
            for (let s = 0; s < stageCount; s++) {
                criteria.forEach(() => cols.push(`${critW.toFixed(2)}%`));
                cols.push(`${nxW.toFixed(2)}%`);
            }
            colgroupHtml = `<colgroup>${cols.map(w => `<col style="width: ${w};">`).join('')}</colgroup>`;

            const critHeaders = criteria.map(c => `<th>${escapeHtml(c.ten_pcnl)}</th>`).join('');
            theadHtml = `
                <tr>
                    <th rowspan="2">STT</th>
                    <th rowspan="2">Họ và tên</th>
                    ${showGk ? `<th colspan="${criteria.length + 1}">Giữa học kỳ ${romanHk}</th>` : ''}
                    ${showCk ? `<th colspan="${criteria.length + 1}">Cuối học kỳ ${romanHk}</th>` : ''}
                </tr>
                <tr>
                    ${showGk ? `${critHeaders}<th>Nhận xét giữa kỳ</th>` : ''}
                    ${showCk ? `${critHeaders}<th>Nhận xét cuối kỳ</th>` : ''}
                </tr>
            `;

            tbodyHtml = rows.map((tr, idx) => {
                const hs = dsHocSinh[idx];
                if (!hs) return '';

                const buildStageCells = (prefix) => {
                    let cells = '';
                    const bulletLines = [];
                    criteria.forEach(c => {
                        const mdVal = tr.querySelector(`[data-field="${prefix}_${c.ma_pcnl}"]`)?.value.trim() || '';
                        const nxVal = tr.querySelector(`[data-field="nx_${prefix}_${c.ma_pcnl}"]`)?.value.trim() || '';
                        cells += `<td class="col-center"><strong>${escapeHtml(mdVal)}</strong></td>`;
                        if (nxVal) bulletLines.push(`- ${nxVal}`);
                    });
                    cells += `<td class="col-comment">${escapeHtml(bulletLines.join('\n'))}</td>`;
                    return cells;
                };

                return `
                    <tr>
                        <td class="col-center">${idx + 1}</td>
                        <td class="col-left">${escapeHtml(hs.ho + ' ' + hs.ten)}</td>
                        ${showGk ? buildStageCells('gk') : ''}
                        ${showCk ? buildStageCells('ck') : ''}
                    </tr>
                `;
            }).join('');
        }

        return `
            <div class="a4-grade-landscape-sheet">
                <div class="grade-doc-header">
                    <div class="grade-doc-header-left">
                        <div>..................................................</div>
                        <div class="fw-bold grade-doc-line-sub">${escapeHtml(tenTruong)}</div>
                    </div>
                    <div class="grade-doc-header-right">
                        <div class="fw-bold">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
                        <div class="fw-bold grade-doc-line-sub">Độc lập - Tự do - Hạnh phúc</div>
                    </div>
                </div>

                <div class="grade-doc-title">${docTitle}</div>
                <div class="grade-doc-meta">${metaLine}</div>

                <table class="grade-print-table ${isDenseTable ? 'is-dense-cols' : ''}">
                    ${colgroupHtml}
                    <thead>${theadHtml}</thead>
                    <tbody>${tbodyHtml}</tbody>
                </table>

                <div class="grade-doc-signatures">
                    <div class="grade-sign-box">
                        <div style="height: 18px;"></div>
                        <div class="fw-bold">${roleLeftTitle}</div>
                        <div class="fst-italic">(Ký và ghi rõ họ tên)</div>
                    </div>
                    <div class="grade-sign-box">
                        <div class="fst-italic">................, ngày ...... tháng ...... năm 20....</div>
                        <div class="fw-bold">HIỆU TRƯỞNG</div>
                        <div class="fst-italic">(Ký và đóng dấu)</div>
                    </div>
                </div>
            </div>
        `;
    }

    if (btnPrintGrade) {
        btnPrintGrade.addEventListener('click', function () {
            hideAlert();
            if (!currentLop || dsHocSinh.length === 0) {
                showAlert('warning', 'Chưa có danh sách học sinh để in!');
                return;
            }
            if (pageType === 'subject' && !currentMon) {
                showAlert('warning', 'Vui lòng chọn môn học trước khi in!');
                return;
            }

            ensureGradePrintDom();
            const sheetHtml = buildGradePrintSheetHtml();

            const previewEl = document.getElementById('gradePrintPreviewContent');
            const directMountEl = document.getElementById('gradeDirectPrintMount');
            if (previewEl) previewEl.innerHTML = sheetHtml;
            if (directMountEl) directMountEl.innerHTML = sheetHtml;

            const modalEl = document.getElementById('gradePrintPreviewModal');
            if (modalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            } else {
                window.print();
            }
        });
    }
});

