document.addEventListener('DOMContentLoaded', function () {
    const popover = document.getElementById('pcnlPopover');
    const popBody = document.getElementById('popBodyList');
    const suggestCache = {};
    let activeCell = null;

    // 1. Tự động chuẩn hóa phím tắt nhập điểm: 1 -> T, 2 -> Đ, 3 -> C và nhảy sang ô tiếp theo
    const gradeInputs = Array.from(document.querySelectorAll('.pcnl-grade-input'));
    gradeInputs.forEach((input, index) => {
        updateGradeColor(input);

        input.addEventListener('input', function () {
            let val = this.value.trim().toUpperCase();
            if (val === '1') val = 'T';
            else if (val === '2' || val === 'D') val = 'Đ';
            else if (val === '3') val = 'C';
            else if (!['T', 'Đ', 'C'].includes(val)) val = '';

            this.value = val;
            updateGradeColor(this);

            // Đồng bộ mức đạt sang input ẩn nhận xét tương ứng trên cùng hàng
            const row = this.closest('tr');
            const dot = this.dataset.dot;
            const pc = this.dataset.pc;
            const hiddenNx = row.querySelector(`.cell-nhan-xet[data-dot="${dot}"] .hidden-nx-val[data-pc="${pc}"]`);
            if (hiddenNx) hiddenNx.dataset.mucDat = val;

            // Tự nhảy sang ô điểm tiếp theo nếu đã nhập hợp lệ
            if (val !== '' && gradeInputs[index + 1]) {
                gradeInputs[index + 1].focus();
                gradeInputs[index + 1].select();
            }
        });
    });

    function updateGradeColor(input) {
        input.classList.remove('val-T', 'val-Đ', 'val-C');
        if (input.value) input.classList.add('val-' + input.value);
    }

    // 2. Gọi Ajax lấy câu nhận xét mẫu từ CSDL theo (ma_pcnl, muc_dat)
    async function fetchSuggestions(maPcnl, mucDat) {
        if (!mucDat) return [];
        const key = `${maPcnl}_${mucDat}`;
        if (suggestCache[key]) return suggestCache[key];

        try {
            const res = await fetch(`ajax_pcnl.php?action=suggest&ma_pcnl=${encodeURIComponent(maPcnl)}&muc_dat=${encodeURIComponent(mucDat)}`);
            const data = await res.json();
            suggestCache[key] = data.suggestions || [];
            return suggestCache[key];
        } catch (err) {
            console.error('Lỗi tải gợi ý:', err);
            return [];
        }
    }

    // 3. Mở Popover khi click vào ô Nhận xét
    document.querySelectorAll('.cell-nhan-xet').forEach(cell => {
        cell.addEventListener('click', function (e) {
            e.stopPropagation();
            activeCell = this;

            document.getElementById('popHsName').innerText = this.dataset.ten;
            document.getElementById('popDotLabel').innerText = this.dataset.dot === 'giua_ky' ? 'Giữa học kỳ' : 'Cuối học kỳ';

            popBody.innerHTML = '';
            const hiddenInputs = this.querySelectorAll('.hidden-nx-val');

            hiddenInputs.forEach((hInput, idx) => {
                const maPc = hInput.dataset.pc;
                const tenPc = hInput.dataset.tenPc;
                const mucDat = hInput.dataset.mucDat || '';
                const currentVal = hInput.value;

                const itemDiv = document.createElement('div');
                itemDiv.className = 'pcnl-item-row';
                itemDiv.innerHTML = `
                    <div class="pcnl-item-top">
                        <span class="pcnl-item-title">
                            ${idx + 1}. ${tenPc} (${maPc})
                            <span class="pcnl-grade-pill" data-val="${mucDat}">${mucDat || 'Chưa đánh giá'}</span>
                        </span>
                        <a class="pcnl-suggest-link" data-pc="${maPc}" data-md="${mucDat}">✨ Chọn câu mẫu</a>
                    </div>
                    <input type="text" class="pcnl-item-input" data-pc="${maPc}" 
                           value="${currentVal.replace(/"/g, '&quot;')}" 
                           placeholder="Nhập nhận xét cho ${tenPc.toLowerCase()}...">
                `;
                popBody.appendChild(itemDiv);
            });

            // Đồng bộ 2 chiều khi gõ chữ
            popBody.querySelectorAll('.pcnl-item-input').forEach(inp => {
                inp.addEventListener('input', function () {
                    const pc = this.dataset.pc;
                    const targetHidden = activeCell.querySelector(`.hidden-nx-val[data-pc="${pc}"]`);
                    if (targetHidden) targetHidden.value = this.value;
                    updateCellSummary(activeCell);
                });
            });

            // Sự kiện click "✨ Chọn câu mẫu" trên từng dòng
            popBody.querySelectorAll('.pcnl-suggest-link').forEach(link => {
                link.addEventListener('click', async function (e) {
                    e.stopPropagation();
                    document.querySelectorAll('.pcnl-mini-dropdown').forEach(el => el.remove());

                    const maPc = this.dataset.pc;
                    const mucDat = this.dataset.md;
                    const rowDiv = this.closest('.pcnl-item-row');
                    const inputEl = rowDiv.querySelector('.pcnl-item-input');

                    if (!mucDat) {
                        alert('Vui lòng nhập mức đạt (T, Đ, C) ở cột bên trái trước!');
                        return;
                    }

                    const list = await fetchSuggestions(maPc, mucDat);
                    const drop = document.createElement('div');
                    drop.className = 'pcnl-mini-dropdown';

                    if (list.length === 0) {
                        drop.innerHTML = `<div class="pcnl-mini-option" style="color:#94a3b8;">Chưa có nhận xét mẫu cho mức ${mucDat}</div>`;
                    } else {
                        list.forEach(text => {
                            const opt = document.createElement('div');
                            opt.className = 'pcnl-mini-option';
                            opt.innerText = text;
                            opt.addEventListener('click', function () {
                                inputEl.value = text;
                                inputEl.dispatchEvent(new Event('input'));
                                drop.remove();
                            });
                            drop.appendChild(opt);
                        });
                    }
                    rowDiv.appendChild(drop);
                });
            });

            // Định vị Popover thông minh
            popover.style.display = 'block';
            const rect = this.getBoundingClientRect();
            const popHeight = popover.offsetHeight;
            let topPos = window.scrollY + rect.bottom + 5;
            if (rect.bottom + popHeight > window.innerHeight) {
                topPos = window.scrollY + rect.top - popHeight - 5;
            }
            popover.style.top = Math.max(10, topPos) + 'px';
            popover.style.left = Math.max(10, window.scrollX + rect.right - 480) + 'px';

            const firstInput = popBody.querySelector('.pcnl-item-input');
            if (firstInput) firstInput.focus();
        });
    });

    // 4. Nút "✨ Điền gợi ý tất cả"
    document.getElementById('btnAutoSuggestAll').addEventListener('click', async function () {
        if (!activeCell) return;
        this.innerText = '⏳ Đang điền...';
        this.disabled = true;

        const rows = popBody.querySelectorAll('.pcnl-item-row');
        for (const row of rows) {
            const inputEl = row.querySelector('.pcnl-item-input');
            const linkEl = row.querySelector('.pcnl-suggest-link');
            const maPc = linkEl.dataset.pc;
            const mucDat = linkEl.dataset.md;

            if (inputEl.value.trim() === '' && mucDat) {
                const list = await fetchSuggestions(maPc, mucDat);
                if (list.length > 0) {
                    inputEl.value = list[0];
                    inputEl.dispatchEvent(new Event('input'));
                }
            }
        }

        this.innerText = '✨ Điền gợi ý tất cả';
        this.disabled = false;
    });

    // 5. Cập nhật tóm tắt trên bảng chính
    function updateCellSummary(cell) {
        const inputs = cell.querySelectorAll('.hidden-nx-val');
        const badge = cell.querySelector('.nx-badge-count');
        const summary = cell.querySelector('.nx-summary-input');
        let filled = [];

        inputs.forEach(inp => {
            if (inp.value.trim() !== '') {
                filled.push(`${inp.dataset.pc}: ${inp.value.trim()}`);
            }
        });

        summary.value = filled.join(' | ');
        badge.innerText = `${filled.length}/${inputs.length}`;
        badge.classList.toggle('is-full', filled.length === inputs.length && inputs.length > 0);
    }

    // 6. Đóng Popover
    document.getElementById('btnClosePopover').addEventListener('click', () => popover.style.display = 'none');
    document.addEventListener('keydown', e => { if (e.key === 'Escape') popover.style.display = 'none'; });
    document.addEventListener('click', e => {
        document.querySelectorAll('.pcnl-mini-dropdown').forEach(el => el.remove());
        if (!popover.contains(e.target) && (!activeCell || !activeCell.contains(e.target))) {
            popover.style.display = 'none';
        }
    });

    // 7. Lưu dữ liệu qua Ajax khi bấm nút Lưu
    const formPcnl = document.getElementById('formDanhGiaPcnl');
    if (formPcnl) {
        formPcnl.addEventListener('submit', async function (e) {
            e.preventDefault();
            const btnSave = document.getElementById('btnSavePcnl');
            const oldHtml = btnSave.innerHTML;
            btnSave.innerHTML = '⏳ Đang lưu...';
            btnSave.disabled = true;

            try {
                const formData = new FormData(this);
                formData.append('action', 'save');
                const res = await fetch('ajax_pcnl.php', { method: 'POST', body: formData });
                const data = await res.json();
                alert(data.message || (data.success ? 'Đã lưu thành công!' : 'Có lỗi xảy ra!'));
            } catch (err) {
                alert('Lỗi kết nối máy chủ khi lưu dữ liệu!');
            } finally {
                btnSave.innerHTML = oldHtml;
                btnSave.disabled = false;
            }
        });
    }
});