window.GradeSuggestionModule = (function() {
    let ctx = null;

    // Biến cho Dropdown 1-click môn điểm chữ
    let subjectDropdownEl = null;
    let activeSubjectNxInput = null;

    // Biến cho Modal lịch sử nhận xét (Double-click)
    let historyBackdrop = null;
    let activeModalCallback = null;

    // Biến cho Popover PCNL (giữ nguyên hành vi cũ)
    let activePopoverInput = null;
    let popoverEl = null;

    function init(context) {
        ctx = context;
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[m]);
    }

    // =========================================================================
    // 1. BOX LỚN GIỮA MÀN HÌNH (DOUBLE-CLICK) - DÙNG CHUNG CHO MÔN CHỮ & PCNL
    // =========================================================================
    function initHistoryModal() {
        if (historyBackdrop) return;

        historyBackdrop = document.createElement('div');
        historyBackdrop.className = 'grade-history-backdrop';
        historyBackdrop.id = 'gradeHistoryBackdrop';
        historyBackdrop.innerHTML = `
            <div class="grade-history-modal" role="dialog" aria-modal="true" aria-labelledby="gradeHistModalTitle">
                <div class="grade-history-header">
                    <div>
                        <div class="grade-history-title" id="gradeHistModalTitle">Kho nhận xét của giáo viên</div>
                        <div class="grade-history-sub" id="gradeHistModalSub"></div>
                    </div>
                    <button type="button" class="btn-close shadow-none" id="btnCloseGradeHistModal" aria-label="Đóng"></button>
                </div>
                <div class="grade-history-toolbar">
                    <input type="text" class="form-control form-control-sm custom-input" id="gradeHistSearchInput" placeholder="Tìm nhanh nội dung nhận xét đã từng nhập...">
                    <span class="grade-history-count" id="gradeHistCountText"></span>
                </div>
                <div class="grade-history-body" id="gradeHistModalBody"></div>
                <div class="grade-history-footer justify-content-end">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-3 fw-semibold" id="btnCancelGradeHistModal">Đóng</button>
                </div>
            </div>
        `;
        document.body.appendChild(historyBackdrop);

        historyBackdrop.addEventListener('mousedown', function(e) {
            if (e.target === historyBackdrop) {
                closeHistoryModal();
            }
        });

        document.getElementById('btnCloseGradeHistModal')?.addEventListener('click', closeHistoryModal);
        document.getElementById('btnCancelGradeHistModal')?.addEventListener('click', closeHistoryModal);

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && historyBackdrop && historyBackdrop.style.display === 'flex') {
                e.stopPropagation();
                closeHistoryModal();
            }
        });
    }

    function closeHistoryModal() {
        if (historyBackdrop) {
            historyBackdrop.style.display = 'none';
        }
        activeModalCallback = null;
    }

    function openTeacherHistoryModal({ pageType, maMon, maPcnl, labelTitle, level, hsName, onSelect }) {
        hideSubjectSuggestionDropdown();
        initHistoryModal();
        activeModalCallback = onSelect;

        const levelNames = (pageType === 'subject')
            ? { 'T': 'Hoàn thành tốt', 'H': 'Hoàn thành', 'C': 'Chưa hoàn thành' }
            : { 'T': 'Tốt', 'Đ': 'Đạt', 'C': 'Cần cố gắng' };

        const titleEl = document.getElementById('gradeHistModalTitle');
        const subEl   = document.getElementById('gradeHistModalSub');
        const bodyEl  = document.getElementById('gradeHistModalBody');
        const searchEl = document.getElementById('gradeHistSearchInput');
        const countEl  = document.getElementById('gradeHistCountText');

        if (titleEl) {
            titleEl.innerHTML = `Nhận xét đã lưu — ${escapeHtml(labelTitle)} <span class="grade-hist-level-badge">${escapeHtml(levelNames[level] || level)}</span>`;
        }
        if (subEl) {
            subEl.textContent = `Học sinh: ${hsName}`;
        }
        if (searchEl) searchEl.value = '';
        if (countEl) countEl.textContent = '';
        if (bodyEl) {
            bodyEl.innerHTML = '<div class="text-center py-5 text-muted">Đang tải toàn bộ nhận xét của thầy/cô...</div>';
        }

        historyBackdrop.style.display = 'flex';
        setTimeout(() => searchEl && searchEl.focus(), 40);

        const formData = new FormData();
        formData.append('action', 'get_teacher_comment_history');
        formData.append('pageType', pageType);
        formData.append('mucDat', level);
        if (maMon) formData.append('maMon', maMon);
        if (maPcnl) formData.append('maPcnl', maPcnl);

        const baseUrl = document.getElementById('baseUrlCurrent')?.value || '../../';
        fetch('../ajax_grade.php', { method: 'POST', body: formData })        
        .then(res => res.json())
        .then(res => {
            if (!historyBackdrop || historyBackdrop.style.display !== 'flex') return;
            if (res.status !== 'success') {
                bodyEl.innerHTML = `<div class="text-center py-5 text-danger">${escapeHtml(res.message || 'Không thể tải danh sách nhận xét.')}</div>`;
                return;
            }

            const allItems = Array.isArray(res.data) ? res.data : [];

            const renderList = (keyword = '') => {
                const kw = keyword.trim().toLowerCase();
                const filtered = kw
                    ? allItems.filter(item => item.text.toLowerCase().includes(kw))
                    : allItems;

                if (countEl) {
                    countEl.textContent = `${filtered.length} mẫu`;
                }

                if (filtered.length === 0) {
                    bodyEl.innerHTML = `
                        <div class="text-center py-5 text-muted">
                            ${allItems.length === 0
                                ? 'Thầy/cô chưa có nhận xét nào được lưu trước đây cho mức đạt này.'
                                : 'Không tìm thấy nhận xét nào khớp với từ khóa tìm kiếm.'}
                        </div>
                    `;
                    return;
                }

                bodyEl.innerHTML = filtered.map((item, i) => `
                    <div class="grade-history-item" data-idx="${i}">
                        <div class="grade-history-item-num">${i + 1}</div>
                        <div class="grade-history-item-text">${escapeHtml(item.text)}</div>
                    </div>
                `).join('');

                bodyEl.querySelectorAll('.grade-history-item').forEach(rowEl => {
                    rowEl.addEventListener('dblclick', function(ev) {
                        ev.preventDefault();
                        ev.stopPropagation();
                        const chosen = filtered[parseInt(this.dataset.idx, 10)];
                        if (chosen && typeof activeModalCallback === 'function') {
                            activeModalCallback(chosen.text);
                        }
                        closeHistoryModal();
                    });
                });
            };

            renderList('');
            if (searchEl) {
                searchEl.oninput = () => renderList(searchEl.value);
            }
        })
        .catch(() => {
            if (bodyEl) {
                bodyEl.innerHTML = '<div class="text-center py-5 text-danger">Lỗi kết nối khi tải danh sách nhận xét.</div>';
            }
        });
    }

    // =========================================================================
    // 2. GỢI Ý NHẬN XÉT CHO CÁC MÔN ĐÁNH GIÁ BẰNG NHẬN XÉT (ĐẠO ĐỨC, MỸ THUẬT, ÂM NHẠC...)
    // =========================================================================
    function getSubjectStudentLevel(hsId, nxField) {
        const gradeField = (nxField === 'nx_gk') ? 'muc_dat_gk' : 'muc_dat_ck';
        const inp = ctx.tbody.querySelector(`input[data-hs="${hsId}"][data-field="${gradeField}"]`);
        let val = inp ? inp.value.trim().toUpperCase() : '';
        if (val === '1') val = 'T';
        else if (val === '2') val = 'H';
        else if (val === '3') val = 'C';
        return ['T', 'H', 'C'].includes(val) ? val : '';
    }

    function handleSubjectGradeChanged(hsId, gradeField) {
        if (!ctx || !ctx.isCommentOnlySubjectPage() || ctx.isStudentLocked(hsId)) return;
        const nxField = (gradeField === 'muc_dat_gk') ? 'nx_gk' : 'nx_ck';
        const nxInp = ctx.tbody.querySelector(`textarea[data-hs="${hsId}"][data-field="${nxField}"]`);
        if (!nxInp) return;

        const pool = ctx.getSuggestionPool();
        const level = getSubjectStudentLevel(hsId, nxField);
        const list = (level && Array.isArray(pool[level])) ? pool[level] : [];

        const currentText = nxInp.value.trim();
        const isManual = nxInp.dataset.manual === '1';
        const lastAuto = (nxInp.dataset.lastAuto || '').trim();

        if (!isManual && (currentText === '' || currentText === lastAuto)) {
            if (list.length > 0) {
                nxInp.value = list[0].text;
                nxInp.dataset.lastAuto = list[0].text;
                nxInp.dataset.manual = '0';
            } else if (currentText === lastAuto && lastAuto !== '') {
                nxInp.value = '';
                nxInp.dataset.lastAuto = '';
            }
            ctx.autoResizeTextarea(nxInp);
        }

        if (activeSubjectNxInput === nxInp) {
            openSubjectSuggestionDropdown(nxInp);
        }
    }

    function initSubjectSuggestionDropdown() {
        if (subjectDropdownEl) return;
        subjectDropdownEl = document.createElement('div');
        subjectDropdownEl.className = 'subject-nx-dropdown';
        subjectDropdownEl.id = 'subjectNxDropdown';
        document.body.appendChild(subjectDropdownEl);

        document.addEventListener('mousedown', function(e) {
            if (!subjectDropdownEl || subjectDropdownEl.style.display === 'none') return;
            if (subjectDropdownEl.contains(e.target)) return;
            if (activeSubjectNxInput && activeSubjectNxInput.contains(e.target)) return;
            hideSubjectSuggestionDropdown();
        });

        window.addEventListener('resize', positionSubjectSuggestionDropdown);
        window.addEventListener('scroll', positionSubjectSuggestionDropdown, true);
    }

    function positionSubjectSuggestionDropdown() {
        if (!subjectDropdownEl || !activeSubjectNxInput || subjectDropdownEl.style.display === 'none') return;
        const rect = activeSubjectNxInput.getBoundingClientRect();
        const width = Math.max(rect.width, 320);
        subjectDropdownEl.style.width = `${width}px`;

        let left = rect.left;
        if (left + width > window.innerWidth - 12) {
            left = Math.max(12, window.innerWidth - width - 12);
        }

        const dropHeight = subjectDropdownEl.offsetHeight || 200;
        let top = rect.bottom + 3;
        if (top + dropHeight > window.innerHeight - 12 && rect.top - dropHeight - 3 > 12) {
            top = rect.top - dropHeight - 3;
        }

        subjectDropdownEl.style.left = `${left}px`;
        subjectDropdownEl.style.top = `${top}px`;
    }

    function hideSubjectSuggestionDropdown() {
        if (subjectDropdownEl) subjectDropdownEl.style.display = 'none';
        activeSubjectNxInput = null;
    }

    function openSubjectSuggestionDropdown(textareaEl) {
        if (!ctx || !ctx.isCommentOnlySubjectPage()) return;
        const hsId = textareaEl.dataset.hs;
        if (ctx.isStudentLocked(hsId)) return;

        const nxField = textareaEl.dataset.field;
        const level = getSubjectStudentLevel(hsId, nxField);
        if (!level) {
            hideSubjectSuggestionDropdown();
            return;
        }

        const pool = ctx.getSuggestionPool();
        const samples = Array.isArray(pool[level]) ? pool[level] : [];
        if (samples.length === 0) {
            hideSubjectSuggestionDropdown();
            return;
        }

        initSubjectSuggestionDropdown();
        activeSubjectNxInput = textareaEl;

        subjectDropdownEl.innerHTML = `
         <div class="subject-nx-dropdown-head">
             <span>Gợi ý nhanh (mức ${level})</span>
         </div>
     ` + samples.map((s, idx) => `
            <button type="button" class="pcnl-sample-opt" data-idx="${idx}">
                <span>${escapeHtml(s.text)}</span>
            </button>
        `).join('');

        subjectDropdownEl.querySelectorAll('.pcnl-sample-opt').forEach(btn => {
            btn.addEventListener('mousedown', function(ev) {
                ev.preventDefault();
                ev.stopPropagation();
                const picked = samples[parseInt(this.dataset.idx, 10)];
                if (picked && activeSubjectNxInput) {
                    activeSubjectNxInput.value = picked.text;
                    activeSubjectNxInput.dataset.manual = '1';
                    activeSubjectNxInput.dataset.lastAuto = '';
                    ctx.autoResizeTextarea(activeSubjectNxInput);
                }
                hideSubjectSuggestionDropdown();
            });
        });

        subjectDropdownEl.style.display = 'block';
        positionSubjectSuggestionDropdown();
    }

    function openSubjectHistoryForTextarea(textareaEl) {
        if (!ctx || !ctx.isCommentOnlySubjectPage()) return;
        const hsId = textareaEl.dataset.hs;
        if (ctx.isStudentLocked(hsId)) return;

        const nxField = textareaEl.dataset.field;
        const level = getSubjectStudentLevel(hsId, nxField);
        if (!level) {
            ctx.showAlert('warning', 'Vui lòng nhập Mức đạt được (T, H hoặc C) cho học sinh trước khi mở kho nhận xét!', 3500);
            return;
        }

        const hsObj = ctx.getDsHocSinh().find(item => String(item.ma_hs) === String(hsId));
        const hsName = hsObj ? `${hsObj.ho} ${hsObj.ten}` : hsId;

        openTeacherHistoryModal({
            pageType: 'subject',
            maMon: ctx.getCurrentMon(),
            labelTitle: ctx.getCurrentMonName() || 'Môn học',
            level,
            hsName,
            onSelect: (chosenText) => {
                textareaEl.value = chosenText;
                textareaEl.dataset.manual = '1';
                textareaEl.dataset.lastAuto = '';
                ctx.autoResizeTextarea(textareaEl);
                textareaEl.focus();
            }
        });
    }

    function attachSubjectSuggestionEvents() {
        if (!ctx || ctx.pageType !== 'subject') return;
        hideSubjectSuggestionDropdown();

        const isCommentOnly = ctx.isCommentOnlySubjectPage();

        ctx.tbody.querySelectorAll('textarea.input-nx').forEach(ta => {
            ta.dataset.manual = ta.value.trim() !== '' ? '1' : '0';
            ta.dataset.lastAuto = '';

            if (!isCommentOnly) return;
            const hsId = ta.dataset.hs;
            if (ctx.isStudentLocked(hsId)) return;

            ta.addEventListener('input', function() {
                this.dataset.manual = this.value.trim() === '' ? '0' : '1';
                if (this.value.trim() === '') this.dataset.lastAuto = '';
            });

            // Click 1 lần mở dropdown gợi ý như cũ
            ta.addEventListener('click', function(e) {
                e.stopPropagation();
                openSubjectSuggestionDropdown(this);
            });

            ta.addEventListener('focus', function() {
                openSubjectSuggestionDropdown(this);
            });

            // Double-click mở box lớn giữa màn hình chứa toàn bộ nhận xét của giáo viên
            ta.addEventListener('dblclick', function(e) {
                e.preventDefault();
                e.stopPropagation();
                openSubjectHistoryForTextarea(this);
            });

            ta.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    hideSubjectSuggestionDropdown();
                }
            });
        });

        if (isCommentOnly) {
            ctx.getDsHocSinh().forEach(hs => {
                if (!ctx.isStudentLocked(hs.ma_hs)) {
                    handleSubjectGradeChanged(hs.ma_hs, 'muc_dat_gk');
                    handleSubjectGradeChanged(hs.ma_hs, 'muc_dat_ck');
                }
            });
        }
    }

    // =========================================================================
    // 3. POPOVER PHẨM CHẤT & NĂNG LỰC (GIỮ NGUYÊN CŨ + DOUBLE-CLICK MỞ BOX LỚN)
    // =========================================================================
    function initSuggestionPopover() {
        if (!ctx || !ctx.isPcnlPage() || popoverEl) return;

        popoverEl = document.createElement('div');
        popoverEl.className = 'pcnl-suggestion-popover';
        popoverEl.id = 'pcnlSuggestionPopover';
        document.body.appendChild(popoverEl);

        document.addEventListener('mousedown', function(e) {
            if (historyBackdrop && historyBackdrop.style.display === 'flex') return;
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
        const inp = ctx.tbody.querySelector(`input[data-hs="${hsId}"][data-field="${fieldName}"]`);
        let val = '';
        if (inp) {
            val = inp.value.trim().toUpperCase();
        } else {
            const hsObj = ctx.getDsHocSinh().find(item => String(item.ma_hs) === String(hsId));
            val = hsObj && hsObj[fieldName] ? String(hsObj[fieldName]).trim().toUpperCase() : '';
        }
        if (val === '1') val = 'T';
        else if (val === '2' || val === 'D') val = 'Đ';
        else if (val === '3') val = 'C';
        return ['T', 'Đ', 'C'].includes(val) ? val : '';
    }

    function updatePcnlCellColors(hsId, stage) {
        if (!ctx || !ctx.isPcnlPage()) return;
        const prefix = (stage === 'giua_ky') ? 'gk' : 'ck';
        const criteria = ctx.getCriteriaList();

        criteria.forEach(c => {
            const levelInp = ctx.tbody.querySelector(`input[data-hs="${hsId}"][data-field="${prefix}_${c.ma_pcnl}"]`);
            const nxInp = ctx.tbody.querySelector(`input[data-hs="${hsId}"][data-field="nx_${prefix}_${c.ma_pcnl}"]`);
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

    function updateRowSummaryDisplay(hsId, stage) {
        const prefix = (stage === 'giua_ky') ? 'gk' : 'ck';
        const summaryBox = ctx.tbody.querySelector(`.pcnl-summary-trigger[data-hs="${hsId}"][data-summary="${stage}"]`);

        if (summaryBox) {
            const criteria = ctx.getCriteriaList();
            const filledLines = [];
            criteria.forEach(c => {
                const hiddenInp = ctx.tbody.querySelector(`input[data-hs="${hsId}"][data-field="nx_${prefix}_${c.ma_pcnl}"]`);
                if (hiddenInp && hiddenInp.value.trim() !== '') {
                    filledLines.push(`<div class="pcnl-summary-line">- ${escapeHtml(hiddenInp.value.trim())}</div>`);
                }
            });
            summaryBox.innerHTML = filledLines.join('');
        }

        updatePcnlCellColors(hsId, stage);
    }

    function handleSingleCriterionChanged(hsId, stage, maPcnl) {
        if (!ctx || !ctx.isPcnlPage() || ctx.isStudentLocked(hsId)) return;
        const prefix = (stage === 'giua_ky') ? 'gk' : 'ck';
        const hiddenInp = ctx.tbody.querySelector(`input[data-hs="${hsId}"][data-field="nx_${prefix}_${maPcnl}"]`);
        if (!hiddenInp) return;

        const pool = ctx.getSuggestionPool();
        const level = getStudentCriteriaLevel(hsId, stage, maPcnl);
        const list = (level && pool[maPcnl] && pool[maPcnl][level]) ? pool[maPcnl][level] : [];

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
        const popWidth = popoverEl.offsetWidth || 520;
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

    function openSampleDropdownForRow(rowDiv, hsId, stage) {
        if (!popoverEl || ctx.isStudentLocked(hsId)) return;
        popoverEl.querySelectorAll('.pcnl-sample-dropdown').forEach(d => d.remove());

        const code = rowDiv.dataset.code;
        const level = getStudentCriteriaLevel(hsId, stage, code);
        const targetInput = rowDiv.querySelector('.pcnl-crit-input');

        if (!level) return;

        const pool = ctx.getSuggestionPool();
        const samples = (pool[code] && pool[code][level]) ? pool[code][level] : [];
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
                    ctx.autoResizeTextarea(targetInput);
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
        if (ctx.isStudentLocked(hsId)) {
            hideSuggestionPopover();
            return;
        }

        const stage = summaryInput.dataset.summary;
        const prefix = (stage === 'giua_ky') ? 'gk' : 'ck';
        const stageLabel = (stage === 'giua_ky') ? 'Giữa học kỳ' : 'Cuối học kỳ';
        const hsObj = ctx.getDsHocSinh().find(item => String(item.ma_hs) === String(hsId));
        const hsName = hsObj ? `${hsObj.ho} ${hsObj.ten}` : hsId;
        const criteria = ctx.getCriteriaList();
        const levelLabels = { 'T': 'Tốt', 'Đ': 'Đạt', 'C': 'Cần cố gắng' };

        let rowsHtml = criteria.map((c, idx) => {
            const level = getStudentCriteriaLevel(hsId, stage, c.ma_pcnl);
            const hiddenInp = ctx.tbody.querySelector(`input[data-hs="${hsId}"][data-field="nx_${prefix}_${c.ma_pcnl}"]`);
            const val = hiddenInp ? hiddenInp.value : '';
            const levelText = level ? `<span class="pcnl-level-text">- ${levelLabels[level]}</span>` : '';

            return `
                <div class="pcnl-crit-row" data-code="${c.ma_pcnl}" data-name="${escapeHtml(c.ten_pcnl)}">
                    <div class="pcnl-crit-top">
                        <span class="pcnl-crit-label">
                            <span>${idx + 1}. ${escapeHtml(c.ten_pcnl)}</span>
                            ${levelText}
                        </span>
                    </div>
                    <textarea rows="1" class="pcnl-crit-input" data-code="${c.ma_pcnl}">${escapeHtml(val)}</textarea>
                </div>
            `;
        }).join('');

        popoverEl.innerHTML = `
            <div class="pcnl-sug-header">
                <div class="pcnl-sug-title">
                    ${escapeHtml(hsName)} <span class="badge bg-secondary ms-1">${stageLabel}</span>
                </div>
                <button type="button" class="pcnl-btn-autofill" id="btnPopoverAutoFill">
                    Điền gợi ý tất cả
                </button>
            </div>
            <div class="pcnl-sug-body">${rowsHtml}</div>
            <div class="pcnl-sug-footer justify-content-end">
             <button type="button" class="btn btn-sm btn-navy-bright px-3 py-1 fw-semibold" id="btnPopoverDone">Xong</button>
         </div>
        `;

        popoverEl.querySelectorAll('.pcnl-crit-input').forEach(inp => {
            const rowDiv = inp.closest('.pcnl-crit-row');
            ctx.autoResizeTextarea(inp);

            inp.addEventListener('focus', function() {
                openSampleDropdownForRow(rowDiv, hsId, stage);
            });

            inp.addEventListener('click', function(e) {
                e.stopPropagation();
                openSampleDropdownForRow(rowDiv, hsId, stage);
            });

            // Double-click vào ô nhận xét của tiêu chí PCNL để mở box lớn giữa màn hình
            inp.addEventListener('dblclick', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const code = rowDiv.dataset.code;
                const critName = rowDiv.dataset.name || code;
                const level = getStudentCriteriaLevel(hsId, stage, code);
                if (!level) {
                    ctx.showAlert('warning', `Vui lòng chọn mức đạt (T, Đ hoặc C) cho "${critName}" trước khi mở kho nhận xét!`, 3500);
                    return;
                }
                popoverEl.querySelectorAll('.pcnl-sample-dropdown').forEach(d => d.remove());
                openTeacherHistoryModal({
                    pageType: ctx.pageType,
                    maPcnl: code,
                    labelTitle: critName,
                    level,
                    hsName,
                    onSelect: (chosenText) => {
                        inp.value = chosenText;
                        ctx.autoResizeTextarea(inp);
                        inp.dispatchEvent(new Event('input'));
                        inp.focus();
                    }
                });
            });

            inp.addEventListener('input', function() {
                ctx.autoResizeTextarea(this);
                const code = this.dataset.code;
                const hiddenInp = ctx.tbody.querySelector(`input[data-hs="${hsId}"][data-field="nx_${prefix}_${code}"]`);
                if (hiddenInp) {
                    hiddenInp.value = this.value;
                    hiddenInp.dataset.manual = this.value.trim() === '' ? '0' : '1';
                    if (this.value.trim() === '') hiddenInp.dataset.lastAuto = '';
                }
                updateRowSummaryDisplay(hsId, stage);
                positionSuggestionPopover();
            });

            inp.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    const openDrop = popoverEl.querySelector('.pcnl-sample-dropdown');
                    if (openDrop) openDrop.remove();
                    else hideSuggestionPopover();
                } else if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                }
            });
        });

        const btnAutoFill = popoverEl.querySelector('#btnPopoverAutoFill');
        if (btnAutoFill) {
            btnAutoFill.addEventListener('click', function() {
                const pool = ctx.getSuggestionPool();
                popoverEl.querySelectorAll('.pcnl-crit-input').forEach(inp => {
                    const code = inp.dataset.code;
                    const level = getStudentCriteriaLevel(hsId, stage, code);
                    if (inp.value.trim() === '' && level && pool[code] && pool[code][level]?.length > 0) {
                        inp.value = pool[code][level][0].text;
                        ctx.autoResizeTextarea(inp);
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
        if (!ctx || !ctx.isPcnlPage()) return;
        const hsId = summaryInput.dataset.hs;
        if (ctx.isStudentLocked(hsId)) return;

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
        if (!ctx || !ctx.isPcnlPage()) return;
        initSuggestionPopover();

        ctx.tbody.querySelectorAll('.hidden-pcnl-nx').forEach(hInp => {
            hInp.dataset.manual = hInp.value.trim() !== '' ? '1' : '0';
            hInp.dataset.lastAuto = '';
        });

        ctx.tbody.querySelectorAll('.pcnl-summary-trigger').forEach(sumInp => {
            const hsId = sumInp.dataset.hs;
            if (ctx.isStudentLocked(hsId)) {
                sumInp.style.pointerEvents = 'none';
                sumInp.style.opacity = '0.75';
                return;
            }
            sumInp.addEventListener('click', function() {
                showSuggestionPopover(this);
            });
            sumInp.addEventListener('focus', function() {
                showSuggestionPopover(this);
            });
        });

        const criteria = ctx.getCriteriaList();
        ctx.getDsHocSinh().forEach(hs => {
            ['giua_ky', 'cuoi_ky'].forEach(stage => {
                if (!ctx.isStudentLocked(hs.ma_hs)) {
                    criteria.forEach(c => handleSingleCriterionChanged(hs.ma_hs, stage, c.ma_pcnl));
                }
                updateRowSummaryDisplay(hs.ma_hs, stage);
            });
        });
    }

    function hideAll() {
        hideSuggestionPopover();
        hideSubjectSuggestionDropdown();
    }

    return {
        init,
        hideAll,
        handleSubjectGradeChanged,
        attachSubjectSuggestionEvents,
        handleSingleCriterionChanged,
        attachPcnlSuggestionEvents,
        updateRowSummaryDisplay
    };
})();