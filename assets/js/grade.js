document.addEventListener("DOMContentLoaded", function() {
    const selectLop = document.getElementById('selectLop');
    const groupHocKy = document.getElementsByName('btnHocKy');
    const selectDotNhap = document.getElementById('selectDotNhap');
    
    const pageType = document.getElementById('pageType').value; 
    const bangDiemCard = document.getElementById('bangDiemCard');
    const thead = document.querySelector('#gradeTable thead');
    const tbody = document.getElementById('gradeListBody');

    const btnLuuDiem = document.getElementById('btnLuuDiem');
    const btnExport = document.getElementById('btnExport');
    const importExcel = document.getElementById('importExcel');

    let currentLop = selectLop.value;
    let currentMon = '';
    let dsHocSinh = [];
    let hinhThucMonHienTai = '';

    // Kho gợi ý nhận xét PCNL từ CSDL theo từng tiêu chí:
    // { "PC01": { "T": [{text, count}, ...], "Đ": [...] }, "NL01": { ... } }
    let suggestionPool = {};
    let criteriaMeta = []; // Danh sách tiêu chí từ DB: [{ma_pcnl: 'PC01', ten_pcnl: 'Yêu nước'}, ...]
    let isLoadingSuggestions = false;
    let activePopoverInput = null;
    let popoverEl = null;

    const isPcnlPage = () => (pageType === 'quality' || pageType === 'ability');

    // Lấy danh sách tiêu chí mặc định nếu backend chưa trả về criteriaMeta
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

    // =========================================================================
    // POPOVER NHẬP NHẬN XÉT CHI TIẾT TỪNG PHẨM CHẤT / NĂNG LỰC
    // =========================================================================
    function initSuggestionPopover() {
        if (!isPcnlPage() || popoverEl) return;

        popoverEl = document.createElement('div');
        popoverEl.className = 'pcnl-suggestion-popover';
        popoverEl.id = 'pcnlSuggestionPopover';
        document.body.appendChild(popoverEl);

        document.addEventListener('mousedown', function(e) {
            if (!popoverEl || popoverEl.style.display === 'none') return;
            if (popoverEl.contains(e.target)) return;
            if (activePopoverInput && activePopoverInput.contains(e.target)) return;
            hideSuggestionPopover();
        });

        window.addEventListener('resize', positionSuggestionPopover);
        window.addEventListener('scroll', positionSuggestionPopover, true);
    }

    function getStudentCriteriaLevel(hsId, stage, maPcnl) {
        const prefix = (stage === 'giua_ky') ? 'gk' : 'ck';
        const fieldName = `${prefix}_${maPcnl}`;
        const inp = tbody.querySelector(`input[data-hs="${hsId}"][data-field="${fieldName}"]`);
        let val = '';
        if (inp) {
            val = inp.value.trim().toUpperCase();
        } else {
            const hsObj = dsHocSinh.find(item => String(item.ma_hs) === String(hsId));
            val = hsObj && hsObj[fieldName] ? String(hsObj[fieldName]).trim().toUpperCase() : '';
        }
        if (val === '1') val = 'T';
        else if (val === '2' || val === 'D') val = 'Đ';
        else if (val === '3') val = 'C';
        return ['T', 'Đ', 'C'].includes(val) ? val : '';
    }

    // Cập nhật màu sắc trạng thái cho từng ô mức đạt (T/Đ/C) của học sinh
    function updatePcnlCellColors(hsId, stage) {
        if (!isPcnlPage()) return;
        const prefix = (stage === 'giua_ky') ? 'gk' : 'ck';
        const criteria = getCriteriaList();

        criteria.forEach(c => {
            const levelInp = tbody.querySelector(`input[data-hs="${hsId}"][data-field="${prefix}_${c.ma_pcnl}"]`);
            const nxInp = tbody.querySelector(`input[data-hs="${hsId}"][data-field="nx_${prefix}_${c.ma_pcnl}"]`);
            if (!levelInp) return;

            const hasLevel = levelInp.value.trim() !== '';
            const hasNx = nxInp && nxInp.value.trim() !== '';

            levelInp.classList.remove('pcnl-state-empty', 'pcnl-state-no-nx', 'pcnl-state-complete');
            if (!hasLevel) {
                levelInp.classList.add('pcnl-state-empty');
            } else if (!hasNx) {
                levelInp.classList.add('pcnl-state-no-nx');
            } else {
                levelInp.classList.add('pcnl-state-complete');
            }
        });
    }

    // Cập nhật danh sách gạch đầu dòng trên ô bảng chính & đồng bộ màu ô mức đạt
    function updateRowSummaryDisplay(hsId, stage) {
        const prefix = (stage === 'giua_ky') ? 'gk' : 'ck';
        const summaryBox = tbody.querySelector(`.pcnl-summary-trigger[data-hs="${hsId}"][data-summary="${stage}"]`);

        if (summaryBox) {
            const criteria = getCriteriaList();
            const filledLines = [];
            criteria.forEach(c => {
                const hiddenInp = tbody.querySelector(`input[data-hs="${hsId}"][data-field="nx_${prefix}_${c.ma_pcnl}"]`);
                if (hiddenInp && hiddenInp.value.trim() !== '') {
                    filledLines.push(`<div class="pcnl-summary-line">- ${escapeHtml(hiddenInp.value.trim())}</div>`);
                }
            });
            summaryBox.innerHTML = filledLines.join('');
        }

        updatePcnlCellColors(hsId, stage);
    }

    // Khi giáo viên đổi mức đạt (T/Đ/C) của 1 tiêu chí -> tự điền gợi ý top 1 nếu ô nhận xét tiêu chí đó đang trống
    function handleSingleCriterionChanged(hsId, stage, maPcnl) {
        if (!isPcnlPage()) return;
        const prefix = (stage === 'giua_ky') ? 'gk' : 'ck';
        const hiddenInp = tbody.querySelector(`input[data-hs="${hsId}"][data-field="nx_${prefix}_${maPcnl}"]`);
        if (!hiddenInp) return;

        const level = getStudentCriteriaLevel(hsId, stage, maPcnl);
        const list = (level && suggestionPool[maPcnl] && suggestionPool[maPcnl][level])
            ? suggestionPool[maPcnl][level]
            : [];

        const currentText = hiddenInp.value.trim();
        const isManual = hiddenInp.dataset.manual === '1';
        const lastAuto = (hiddenInp.dataset.lastAuto || '').trim();

        if (!isManual && (currentText === '' || currentText === lastAuto)) {
            if (list.length > 0) {
                hiddenInp.value = list[0].text;
                hiddenInp.dataset.lastAuto = list[0].text;
                hiddenInp.dataset.manual = '0';
            } else if (currentText === lastAuto && lastAuto !== '') {
                hiddenInp.value = '';
                hiddenInp.dataset.lastAuto = '';
            }
        }

        updateRowSummaryDisplay(hsId, stage);

        if (activePopoverInput && activePopoverInput.dataset.hs === String(hsId) && activePopoverInput.dataset.summary === stage) {
            renderSuggestionPopoverContent(activePopoverInput);
        }
    }

    function positionSuggestionPopover() {
        if (!popoverEl || !activePopoverInput || popoverEl.style.display === 'none') return;
        const rect = activePopoverInput.getBoundingClientRect();
        const popWidth = popoverEl.offsetWidth || 460;
        const popHeight = popoverEl.offsetHeight || 300;

        let left = rect.right - popWidth;
        if (left < 12) left = rect.left;
        if (left + popWidth > window.innerWidth - 12) {
            left = Math.max(12, window.innerWidth - popWidth - 12);
        }

        let top = rect.bottom + 6;
        if (top + popHeight > window.innerHeight - 12 && rect.top - popHeight - 6 > 12) {
            top = rect.top - popHeight - 6;
        }

        popoverEl.style.left = `${left}px`;
        popoverEl.style.top = `${top}px`;
    }

    // Hiển thị danh sách câu mẫu ngay khi click/focus vào ô input của tiêu chí
    function openSampleDropdownForRow(rowDiv, hsId, stage) {
        if (!popoverEl) return;
        popoverEl.querySelectorAll('.pcnl-sample-dropdown').forEach(d => d.remove());

        const code = rowDiv.dataset.code;
        const level = getStudentCriteriaLevel(hsId, stage, code);
        const targetInput = rowDiv.querySelector('.pcnl-crit-input');

        if (!level) return;

        const samples = (suggestionPool[code] && suggestionPool[code][level])
            ? suggestionPool[code][level]
            : [];

        if (samples.length === 0) return;

        const drop = document.createElement('div');
        drop.className = 'pcnl-sample-dropdown';
        drop.innerHTML = samples.map((s, i) => `
            <button type="button" class="pcnl-sample-opt" data-idx="${i}">
                <span>${escapeHtml(s.text)}</span>
            </button>
        `).join('');

        drop.querySelectorAll('.pcnl-sample-opt').forEach(opt => {
            opt.addEventListener('mousedown', function(ev) {
                ev.preventDefault();
                ev.stopPropagation();
                const sItem = samples[parseInt(this.dataset.idx, 10)];
                if (sItem && targetInput) {
                    targetInput.value = sItem.text;
                    targetInput.dispatchEvent(new Event('input'));
                }
                drop.remove();
            });
        });

        rowDiv.appendChild(drop);
    }

    function renderSuggestionPopoverContent(summaryInput) {
        if (!popoverEl || !summaryInput) return;

        const hsId = summaryInput.dataset.hs;
        const stage = summaryInput.dataset.summary; // 'giua_ky' | 'cuoi_ky'
        const prefix = (stage === 'giua_ky') ? 'gk' : 'ck';
        const stageLabel = (stage === 'giua_ky') ? 'Giữa học kỳ' : 'Cuối học kỳ';
        const hsObj = dsHocSinh.find(item => String(item.ma_hs) === String(hsId));
        const hsName = hsObj ? `${hsObj.ho} ${hsObj.ten}` : hsId;
        const criteria = getCriteriaList();

        const levelLabels = { 'T': 'Tốt', 'Đ': 'Đạt', 'C': 'Cần cố gắng' };

        let rowsHtml = criteria.map((c, idx) => {
            const level = getStudentCriteriaLevel(hsId, stage, c.ma_pcnl);
            const hiddenInp = tbody.querySelector(`input[data-hs="${hsId}"][data-field="nx_${prefix}_${c.ma_pcnl}"]`);
            const val = hiddenInp ? hiddenInp.value : '';
            const levelText = level ? `<span class="pcnl-level-text">- ${levelLabels[level]}</span>` : '';

            return `
                <div class="pcnl-crit-row" data-code="${c.ma_pcnl}">
                    <div class="pcnl-crit-top">
                        <span class="pcnl-crit-label">
                            <span>${idx + 1}. ${escapeHtml(c.ten_pcnl)}</span>
                            ${levelText}
                        </span>
                    </div>
                    <input type="text" class="pcnl-crit-input" data-code="${c.ma_pcnl}" value="${escapeHtml(val)}">
                </div>
            `;
        }).join('');

        popoverEl.innerHTML = `
            <div class="pcnl-sug-header">
                <div class="pcnl-sug-title">
                    ${escapeHtml(hsName)} <span class="badge bg-secondary ms-1">${stageLabel}</span>
                </div>
                <button type="button" class="pcnl-btn-autofill" id="btnPopoverAutoFill">
                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Điền gợi ý tất cả
                </button>
            </div>
            <div class="pcnl-sug-body">${rowsHtml}</div>
            <div class="pcnl-sug-footer">
                <span>Nhấn <b>Tab</b> để chuyển dòng • <b>Esc</b> để đóng</span>
                <button type="button" class="btn btn-sm btn-navy-bright px-3 py-1 fw-semibold" id="btnPopoverDone">Xong</button>
            </div>
        `;

        // Đồng bộ 2 chiều & tự bật list câu mẫu khi click/focus vào từng ô input
        popoverEl.querySelectorAll('.pcnl-crit-input').forEach(inp => {
            const rowDiv = inp.closest('.pcnl-crit-row');

            inp.addEventListener('focus', function() {
                openSampleDropdownForRow(rowDiv, hsId, stage);
            });

            inp.addEventListener('click', function(e) {
                e.stopPropagation();
                openSampleDropdownForRow(rowDiv, hsId, stage);
            });

            inp.addEventListener('input', function() {
                const code = this.dataset.code;
                const hiddenInp = tbody.querySelector(`input[data-hs="${hsId}"][data-field="nx_${prefix}_${code}"]`);
                if (hiddenInp) {
                    hiddenInp.value = this.value;
                    hiddenInp.dataset.manual = this.value.trim() === '' ? '0' : '1';
                    if (this.value.trim() === '') hiddenInp.dataset.lastAuto = '';
                }
                updateRowSummaryDisplay(hsId, stage);
            });

            inp.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    const openDrop = popoverEl.querySelector('.pcnl-sample-dropdown');
                    if (openDrop) openDrop.remove();
                    else hideSuggestionPopover();
                }
            });
        });

        // Nút "Điền gợi ý tất cả"
        const btnAutoFill = popoverEl.querySelector('#btnPopoverAutoFill');
        if (btnAutoFill) {
            btnAutoFill.addEventListener('click', function() {
                popoverEl.querySelectorAll('.pcnl-crit-input').forEach(inp => {
                    const code = inp.dataset.code;
                    const level = getStudentCriteriaLevel(hsId, stage, code);
                    if (inp.value.trim() === '' && level && suggestionPool[code] && suggestionPool[code][level]?.length > 0) {
                        inp.value = suggestionPool[code][level][0].text;
                        inp.dispatchEvent(new Event('input'));
                    }
                });
            });
        }

        const btnDone = popoverEl.querySelector('#btnPopoverDone');
        if (btnDone) btnDone.addEventListener('click', hideSuggestionPopover);

        popoverEl.addEventListener('mousedown', function(e) {
            if (!e.target.closest('.pcnl-sample-dropdown') && !e.target.closest('.pcnl-crit-input')) {
                popoverEl.querySelectorAll('.pcnl-sample-dropdown').forEach(d => d.remove());
            }
        });

        positionSuggestionPopover();
    }

    function showSuggestionPopover(summaryInput) {
        if (!isPcnlPage()) return;
        initSuggestionPopover();
        activePopoverInput = summaryInput;
        popoverEl.style.display = 'block';
        renderSuggestionPopoverContent(summaryInput);
    }

    function hideSuggestionPopover() {
        if (popoverEl) popoverEl.style.display = 'none';
        activePopoverInput = null;
    }

    function attachPcnlSuggestionEvents() {
        if (!isPcnlPage()) return;
        initSuggestionPopover();

        // Đánh dấu dữ liệu đã có sẵn từ CSDL
        tbody.querySelectorAll('.hidden-pcnl-nx').forEach(hInp => {
            hInp.dataset.manual = hInp.value.trim() !== '' ? '1' : '0';
            hInp.dataset.lastAuto = '';
        });

        tbody.querySelectorAll('.pcnl-summary-trigger').forEach(sumInp => {
            sumInp.addEventListener('click', function() {
                showSuggestionPopover(this);
            });
            sumInp.addEventListener('focus', function() {
                showSuggestionPopover(this);
            });
        });

        // Cập nhật summary ban đầu cho tất cả học sinh
        const criteria = getCriteriaList();
        dsHocSinh.forEach(hs => {
            ['giua_ky', 'cuoi_ky'].forEach(stage => {
                criteria.forEach(c => handleSingleCriterionChanged(hs.ma_hs, stage, c.ma_pcnl));
                updateRowSummaryDisplay(hs.ma_hs, stage);
            });
        });
    }

    // =========================================================================
    // ĐIỀU HƯỚNG STEPPER & TẢI DỮ LIỆU
    // =========================================================================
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
            if(el) {
                if(isChuNhiem) {
                    el.href = id.replace('step-', 'grade_') + '.php' + queryParams;
                    el.classList.remove('locked');
                } else {
                    el.removeAttribute('href');
                    el.classList.add('locked');
                }
            }
        });
    }

    selectLop.addEventListener('change', function() {
        currentLop = this.value;
        updateStepperLinks();
        if (pageType === 'subject') loadMonHocTabs();
        else loadDanhSach();
    });

    groupHocKy.forEach(btn => btn.addEventListener('change', () => { updateStepperLinks(); loadDanhSach(); }));
    selectDotNhap.addEventListener('change', () => { updateStepperLinks(); loadDanhSach(); });

    if (currentLop) {
        updateStepperLinks();
        if (pageType === 'subject') loadMonHocTabs();
        else loadDanhSach();
    }

    function loadMonHocTabs() {
        const monHocTabs = document.getElementById('monHocTabs');
        const monHocCard = document.getElementById('monHocCard');
        if(!monHocTabs) return;

        monHocCard.classList.remove('d-none');
        monHocTabs.innerHTML = '<li class="nav-item"><span class="nav-link py-3 text-muted">Đang tải...</span></li>';
        
        const hk = document.querySelector('input[name="btnHocKy"]:checked').value;
        const formData = new FormData();
        formData.append('action', 'get_subjects');
        formData.append('lopData', currentLop);
        formData.append('namHoc', document.getElementById('namHocCurrent').value);
        formData.append('hocKy', hk);

        fetch('../ajax_grade.php', { method: 'POST', body: formData })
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
            if(res.status === 'success' && res.data.length > 0) {
                res.data.forEach((mon, idx) => {
                    const li = document.createElement('li');
                    li.className = 'nav-item';
                    li.innerHTML = `<a class="nav-link ${idx === 0 ? 'active' : ''}" data-mon="${mon.ma_mon}">${mon.ten_mon}</a>`;
                    monHocTabs.appendChild(li);

                    li.querySelector('a').addEventListener('click', function() {
                        document.querySelectorAll('.custom-tabs .nav-link').forEach(a => a.classList.remove('active'));
                        this.classList.add('active');
                        currentMon = this.getAttribute('data-mon');
                        hinhThucMonHienTai = mon.hinh_thuc_danh_gia;
                        loadDanhSach();
                    });
                });
                currentMon = res.data[0].ma_mon;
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
        if(!currentLop) return;
        if(pageType === 'subject' && !currentMon) return;

        hideSuggestionPopover();
        bangDiemCard.classList.remove('d-none');
        tbody.innerHTML = '<tr><td colspan="25" class="text-center py-4"><i class="fa-solid fa-spinner fa-spin"></i> Đang tải dữ liệu...</td></tr>';
        isLoadingSuggestions = true;
        
        const hk = document.querySelector('input[name="btnHocKy"]:checked').value;
        const formData = new FormData();
        formData.append('action', 'get_students_grade');
        formData.append('lopData', currentLop);
        formData.append('namHoc', document.getElementById('namHocCurrent').value);
        formData.append('hocKy', hk);
        formData.append('pageType', pageType);
        if(pageType === 'subject') formData.append('maMon', currentMon);

        fetch('../ajax_grade.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            isLoadingSuggestions = false;
            if(res.status === 'success') {
                dsHocSinh = res.data;
                suggestionPool = res.suggestions || {};
                if (res.criteria) criteriaMeta = res.criteria;
                renderTable();
            } else {
                tbody.innerHTML = `<tr><td colspan="25" class="text-center text-danger py-4">${res.message}</td></tr>`;
            }
        }).catch(() => {
            isLoadingSuggestions = false;
            tbody.innerHTML = '<tr><td colspan="25" class="text-center text-danger py-4">Lỗi kết nối CSDL</td></tr>';
        });
    }

    function createSelectHtml(type, currentValue, hsId, colIndex, dataField) {
        const val = currentValue ? currentValue.toUpperCase() : '';
        const listId = `datalist_${type}_${hsId}_${colIndex}`; 
        const opts = (type === 'subject') ? '<option value="T"><option value="H"><option value="C">' : '<option value="T"><option value="Đ"><option value="C">';
        return `
            <input list="${listId}" type="text" maxlength="1" data-hs="${hsId}" data-field="${dataField}" oninput="this.value = this.value.toUpperCase()" class="custom-select-grade fw-bold grade-text-color val-input" value="${val}">
            <datalist id="${listId}">${opts}</datalist>
        `;
    }

    function attachKeydownEvents() {
        document.querySelectorAll('.custom-select-grade').forEach(input => {
            const triggerPcnlCheck = () => {
                if (!isPcnlPage()) return;
                const field = input.getAttribute('data-field') || ''; // VD: gk_PC01 hoặc ck_NL03
                const hsId = input.getAttribute('data-hs');
                const parts = field.split('_');
                if (parts.length === 2) {
                    const stage = (parts[0] === 'gk') ? 'giua_ky' : 'cuoi_ky';
                    handleSingleCriterionChanged(hsId, stage, parts[1]);
                }
            };

            input.addEventListener('keydown', function(e) {
                const key = e.key.toUpperCase();
                if(key === 'ARROWDOWN' || key === 'ARROWUP' || key === 'ENTER' || key === 'TAB') return;
                e.preventDefault(); 
                if (pageType === 'subject') {
                    if (key === '1' || key === 'T') this.value = 'T';
                    else if (key === '2' || key === 'H') this.value = 'H';
                    else if (key === '3' || key === 'C') this.value = 'C';
                    else if (key === 'BACKSPACE' || key === 'DELETE') this.value = '';
                } else {
                    if (key === '1' || key === 'T') this.value = 'T';
                    else if (key === '2' || key === 'D' || key === 'Đ') this.value = 'Đ';
                    else if (key === '3' || key === 'C') this.value = 'C';
                    else if (key === 'BACKSPACE' || key === 'DELETE') this.value = '';
                }
                triggerPcnlCheck();
            });

            input.addEventListener('input', triggerPcnlCheck);
            input.addEventListener('change', triggerPcnlCheck);
        });
    }

    function canNhapDiem() {
        if (!currentLop || !hinhThucMonHienTai) return false;
        const khoi = parseInt(currentLop.split('_')[0]);
        if (hinhThucMonHienTai === 'diem_va_chu') return true;
        if (hinhThucMonHienTai === 'diem_va_chu_tu_k3' && khoi >= 3) return true;
        if (hinhThucMonHienTai === 'diem_va_chu_tu_k4' && khoi >= 4) return true;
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
                    ${(dot==='all' || dot==='giua_ky') ? `<th colspan="2">Giữa học kỳ</th>` : ''}
                    ${(dot==='all' || dot==='cuoi_ky') ? `<th colspan="${hasDiem ? 3 : 2}">Cuối học kỳ ${romanHk}</th>` : ''}
                </tr>
                <tr>
                    ${(dot==='all' || dot==='giua_ky') ? '<th>Mức đạt được</th><th>Nhận xét GK</th>' : ''}
                    ${(dot==='all' || dot==='cuoi_ky') ? `<th>Mức đạt được</th>${hasDiem ? '<th>Điểm KTĐK</th>' : ''}<th>Nhận xét</th>` : ''}
                </tr>
            `;
            tbody.innerHTML = '';
            if(dsHocSinh.length === 0) {
                tbody.innerHTML = '<tr><td colspan="10" class="text-center text-muted py-4">Lớp chưa có học sinh.</td></tr>';
                return;
            }

            dsHocSinh.forEach((hs, idx) => {
                const tr = document.createElement('tr');
                let html = `
                    <td class="fw-bold align-middle">${idx + 1}</td>
                    <td class="text-start align-middle">
                        <div class="fw-bold student-name">${hs.ho} ${hs.ten}</div>
                        <div style="font-size: 0.75rem;" class="text-muted">${hs.ma_hs}</div>
                    </td>
                `;
                if (dot==='all' || dot==='giua_ky') {
                    html += `
                        <td class="align-middle">${createSelectHtml('subject', hs.muc_dat_gk, hs.ma_hs, 'gk1', 'muc_dat_gk')}</td>
                        <td class="align-middle"><input type="text" data-hs="${hs.ma_hs}" data-field="nx_gk" class="input-nx text-muted val-input" value="${escapeHtml(hs.nx_gk || '')}"></td>
                    `;
                }
                if (dot==='all' || dot==='cuoi_ky') {
                    let val_diem_ck = (hs.diem_ck !== null && hs.diem_ck !== undefined && hs.diem_ck !== '') ? Math.round(Number(hs.diem_ck)) : '';
                    html += `
                        <td class="align-middle">${createSelectHtml('subject', hs.muc_dat_ck, hs.ma_hs, 'ck2', 'muc_dat_ck')}</td>
                        ${hasDiem ? `<td class="align-middle"><input type="number" min="0" max="10" step="1" data-hs="${hs.ma_hs}" data-field="diem_ck" class="fw-bold grade-text-color val-input" value="${val_diem_ck}"></td>` : ''}
                        <td class="align-middle"><input type="text" data-hs="${hs.ma_hs}" data-field="nx_ck" class="input-nx text-muted val-input" value="${escapeHtml(hs.nx_ck || '')}"></td>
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
                    ${(dot==='all' || dot==='giua_ky') ? `<th colspan="${colCount+1}">Giữa học kỳ</th>` : ''}
                    ${(dot==='all' || dot==='cuoi_ky') ? `<th colspan="${colCount+1}">Cuối học kỳ ${romanHk}</th>` : ''}
                </tr>
                <tr>
                    ${(dot==='all' || dot==='giua_ky') ? thCols + '<th style="min-width: 300px;">Nhận xét GK</th>' : ''}
                    ${(dot==='all' || dot==='cuoi_ky') ? thCols + '<th style="min-width: 300px;">Nhận xét</th>' : ''}
                </tr>
            `;
            tbody.innerHTML = '';
            if(dsHocSinh.length === 0) {
                tbody.innerHTML = '<tr><td colspan="25" class="text-center text-muted py-4">Lớp chưa có học sinh.</td></tr>';
                return;
            }

            dsHocSinh.forEach((hs, idx) => {
                const tr = document.createElement('tr');
                let html = `
                    <td class="fw-bold align-middle">${idx + 1}</td>
                    <td class="text-start align-middle" style="min-width: 185px;">
                        <div class="fw-bold student-name">${hs.ho} ${hs.ten}</div>
                        <div style="font-size: 0.75rem;" class="text-muted">${hs.ma_hs}</div>
                    </td>
                `;
                if (dot==='all' || dot==='giua_ky') {
                    let hiddenInputsGk = '';
                    criteria.forEach((c, i) => {
                        const fieldGrade = `gk_${c.ma_pcnl}`;
                        const fieldNx = `nx_gk_${c.ma_pcnl}`;
                        html += `<td class="align-middle">${createSelectHtml(pageType, hs[fieldGrade], hs.ma_hs, 'gk_'+i, fieldGrade)}</td>`;
                        hiddenInputsGk += `<input type="hidden" data-hs="${hs.ma_hs}" data-field="${fieldNx}" class="val-input hidden-pcnl-nx" value="${escapeHtml(hs[fieldNx] || '')}">`;
                    });
                    html += `
                        <td class="align-middle" style="min-width: 300px;">
                            <div class="pcnl-nx-wrap">
                                <div tabindex="0" data-hs="${hs.ma_hs}" data-summary="giua_ky" class="pcnl-summary-box pcnl-summary-trigger"></div>
                               
                                <i class="fa-solid fa-wand-magic-sparkles pcnl-nx-badge-icon" aria-hidden="true"></i>
                            </div>
                            ${hiddenInputsGk}
                        </td>
                    `;
                }
                if (dot==='all' || dot==='cuoi_ky') {
                    let hiddenInputsCk = '';
                    criteria.forEach((c, i) => {
                        const fieldGrade = `ck_${c.ma_pcnl}`;
                        const fieldNx = `nx_ck_${c.ma_pcnl}`;
                        html += `<td class="align-middle">${createSelectHtml(pageType, hs[fieldGrade], hs.ma_hs, 'ck_'+i, fieldGrade)}</td>`;
                        hiddenInputsCk += `<input type="hidden" data-hs="${hs.ma_hs}" data-field="${fieldNx}" class="val-input hidden-pcnl-nx" value="${escapeHtml(hs[fieldNx] || '')}">`;
                    });
                    html += `
                        <td class="align-middle" style="min-width: 300px;">
                            <div class="pcnl-nx-wrap">
                                <div tabindex="0" data-hs="${hs.ma_hs}" data-summary="cuoi_ky" class="pcnl-summary-box pcnl-summary-trigger"></div>
                               
                                <i class="fa-solid fa-wand-magic-sparkles pcnl-nx-badge-icon" aria-hidden="true"></i>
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
        attachPcnlSuggestionEvents();
    }

    // ==========================================
    // HÀM CHUẨN HÓA DỮ LIỆU IMPORT EXCEL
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
        if (rawVal === undefined || rawVal === null) return '';
        let s = String(rawVal).trim().replace(/,/g, '.');
        if (!s) return '';

        // Nếu nhập liền không có dấu thập phân (VD: 95 -> 9.5, 80 -> 8.0, 100 -> 10)
        if (/^\d{2,3}$/.test(s)) {
            let intVal = parseInt(s, 10);
            if (intVal > 10 && intVal <= 100) {
                s = String(intVal / 10);
            }
        }

        let num = parseFloat(s);
        if (isNaN(num)) return '';
        if (num < 0) num = 0;
        if (num > 10) num = 10;

        // Làm tròn về bước 0.5 (VD: 9.3 -> 9.5, 9.2 -> 9, 8.75 -> 9)
        let rounded = Math.round(num * 2) / 2;
        return String(rounded);
    }

    function parseBulletComments(rawText, criteriaCount) {
        if (rawText === undefined || rawText === null) return [];
        const text = String(rawText).trim();
        if (!text) return [];

        // Tách theo từng dòng (hỗ trợ xuống dòng \n hoặc trường hợp viết liền " - ")
        let lines = text.split(/\r?\n/)
            .map(l => l.trim())
            .filter(l => l !== '');

        if (lines.length === 1 && /\s+-\s+/.test(lines[0])) {
            lines = lines[0].split(/\s+(?=-\s*)/).map(l => l.trim()).filter(Boolean);
        }

        // Loại bỏ ký tự gạch đầu dòng "- " ở đầu mỗi dòng, giữ nguyên thứ tự từ trên xuống dưới
        return lines.slice(0, criteriaCount).map(l => l.replace(/^[-•–—]\s*/, '').trim());
    }

    // ==========================================
    // 1. XUẤT EXCEL 
    // ==========================================
    btnExport.addEventListener('click', function() {
        if (typeof XLSX === 'undefined' || dsHocSinh.length === 0) {
            alert("Không có dữ liệu để xuất hoặc chưa tải thư viện Excel!");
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
            if (dot==='all' || dot==='giua_ky') headers.push("Mức đạt GK", "Nhận xét GK");
            if (dot==='all' || dot==='cuoi_ky') headers.push("Mức đạt CK", "Điểm CK", "Nhận xét CK");
        } else {
            if (dot==='all' || dot==='giua_ky') {
                criteria.forEach(c => headers.push(`GK_${c.ten_pcnl}`));
                headers.push("Nhận xét GK");
            }
            if (dot==='all' || dot==='cuoi_ky') {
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
                tr.querySelectorAll('.val-input').forEach(inp => {
                    rowData.push(inp.value);
                });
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

                if (dot==='all' || dot==='giua_ky') {
                    criteria.forEach(c => {
                        const mdInp = tr.querySelector(`.val-input[data-field="gk_${c.ma_pcnl}"]`);
                        rowData.push(mdInp ? mdInp.value : '');
                    });
                    rowData.push(buildBulletBlock('gk'));
                }
                if (dot==='all' || dot==='cuoi_ky') {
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
    // 2. IMPORT EXCEL
    // ==========================================
    importExcel.addEventListener('change', function(e) {
        if (dsHocSinh.length === 0) {
            alert("Vui lòng chọn lớp để tải danh sách học sinh trước khi import!");
            importExcel.value = "";
            return;
        }

        const file = e.target.files[0];
        const reader = new FileReader();

        reader.onload = function(e) {
            const data = new Uint8Array(e.target.result);
            const workbook = XLSX.read(data, {type: 'array'});
            const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
            const jsonData = XLSX.utils.sheet_to_json(firstSheet, {header: 1});

            let startRow = 4; 
            let headers = jsonData[startRow];
            if(!headers || headers[1] !== "Mã HS") {
                alert("File không đúng định dạng mẫu. Vui lòng Xuất Excel để lấy mẫu chuẩn.");
                return;
            }

            let dot = selectDotNhap.value;
            const criteria = isPcnlPage() ? getCriteriaList() : [];
            let importData = [];

            for (let i = startRow + 1; i < jsonData.length; i++) {
                let row = jsonData[i];
                if (!row || !row[1]) continue;

                const maHsExcel = String(row[1]).trim();
                const firstInp = tbody.querySelector(`.val-input[data-hs="${maHsExcel}"]`);
                if (!firstInp) continue;

                const targetTr = firstInp.closest('tr');
                let rowObj = { ma_hs: maHsExcel, ho: row[2], ten: row[3] };
                let colIdx = 4;

                if (pageType === 'subject') {
                    targetTr.querySelectorAll('.val-input').forEach(inp => {
                        let field = inp.getAttribute('data-field');
                        let raw = row[colIdx++];
                        if (field === 'muc_dat_gk' || field === 'muc_dat_ck') {
                            rowObj[field] = normalizeMucDatImport(raw, 'subject');
                        } else if (field === 'diem_ck') {
                            rowObj[field] = normalizeDiemImport(raw);
                        } else {
                            rowObj[field] = raw !== undefined && raw !== null ? String(raw).trim() : '';
                        }
                    });
                } else {
                    if (dot==='all' || dot==='giua_ky') {
                        criteria.forEach(c => {
                            rowObj[`gk_${c.ma_pcnl}`] = normalizeMucDatImport(row[colIdx++], pageType);
                        });
                        const gkComments = parseBulletComments(row[colIdx++], criteria.length);
                        criteria.forEach((c, idx) => {
                            rowObj[`nx_gk_${c.ma_pcnl}`] = gkComments[idx] ?? '';
                        });
                    }
                    if (dot==='all' || dot==='cuoi_ky') {
                        criteria.forEach(c => {
                            rowObj[`ck_${c.ma_pcnl}`] = normalizeMucDatImport(row[colIdx++], pageType);
                        });
                        const ckComments = parseBulletComments(row[colIdx++], criteria.length);
                        criteria.forEach((c, idx) => {
                            rowObj[`nx_ck_${c.ma_pcnl}`] = ckComments[idx] ?? '';
                        });
                    }
                }
                importData.push(rowObj);
            }

            if (importData.length === 0) {
                alert("Không tìm thấy dữ liệu học sinh hợp lệ khớp với lớp hiện tại!");
                importExcel.value = "";
                return;
            }

            const hk = document.querySelector('input[name="btnHocKy"]:checked').value;
            const formData = new FormData();
            formData.append('action', 'import_excel');
            formData.append('lopData', currentLop);
            formData.append('namHoc', document.getElementById('namHocCurrent').value);
            formData.append('hocKy', hk);
            formData.append('pageType', pageType);
            if(pageType === 'subject') formData.append('maMon', currentMon);
            formData.append('importData', JSON.stringify(importData));

            fetch('../ajax_grade.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(res => {
                alert(res.message);
                if (res.status === 'success') loadDanhSach();
            }).catch(() => {
                alert("Lỗi khi xử lý file import.");
            });
            importExcel.value = ""; 
        };
        reader.readAsArrayBuffer(file);
    });

    // ==========================================
    // 3. LƯU DỮ LIỆU
    // ==========================================
    btnLuuDiem.addEventListener('click', function() {
        if (dsHocSinh.length === 0) return;

        let saveData = [];
        const rows = tbody.querySelectorAll('tr');
        rows.forEach((tr, index) => {
            let rowObj = { ma_hs: dsHocSinh[index].ma_hs };
            let inputs = tr.querySelectorAll('.val-input');
            inputs.forEach(inp => {
                rowObj[inp.getAttribute('data-field')] = inp.value.trim();
            });
            saveData.push(rowObj);
        });

        const originalBtnText = btnLuuDiem.innerHTML;
        btnLuuDiem.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang lưu...';
        btnLuuDiem.disabled = true;

        const hk = document.querySelector('input[name="btnHocKy"]:checked').value;
        const formData = new FormData();
        formData.append('action', 'save_grades');
        formData.append('lopData', currentLop);
        formData.append('namHoc', document.getElementById('namHocCurrent').value);
        formData.append('hocKy', hk);
        formData.append('pageType', pageType);
        if(pageType === 'subject') formData.append('maMon', currentMon);
        formData.append('saveData', JSON.stringify(saveData));

        fetch('../ajax_grade.php', { method: 'POST', body: formData })
        .then(async res => {
            const text = await res.text();
            try {
                return JSON.parse(text);
            } catch (e) {
                throw new Error(`HTTP ${res.status}: ${text.substring(0, 150)}`);
            }
        })
        .then(res => {
            alert(res.message);
            if (res.status === 'success' && isPcnlPage()) {
                if (res.suggestions) suggestionPool = res.suggestions;
                tbody.querySelectorAll('.hidden-pcnl-nx').forEach(nxInp => {
                    if (nxInp.value.trim() !== '') {
                        nxInp.dataset.manual = '1';
                        nxInp.dataset.lastAuto = '';
                    }
                });
            }
            btnLuuDiem.innerHTML = originalBtnText;
            btnLuuDiem.disabled = false;
        }).catch(err => {
            console.error(err);
            alert("Lỗi kết nối khi lưu dữ liệu: " + err.message);
            btnLuuDiem.innerHTML = originalBtnText;
            btnLuuDiem.disabled = false;
        });
    });
});