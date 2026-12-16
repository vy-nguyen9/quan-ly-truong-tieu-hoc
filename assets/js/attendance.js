document.addEventListener("DOMContentLoaded", function() {
    const btnBatDau = document.getElementById('btnBatDau');
    const selectLop = document.getElementById('lopHoc');
    const inputNgay = document.getElementById('ngayDiemDanh');
    const selectTiet = document.getElementById('tietHoc');
    const namHoc = document.getElementById('namHoc').value;
    
    const alertBox = document.getElementById('attendanceAlertBox');
    const statsRow = document.getElementById('statsRow');
    const attendanceCard = document.getElementById('attendanceCard');
    const tbody = document.getElementById('attendanceListBody');
    const tableTitle = document.getElementById('tableTitle');
    const btnCheckAll = document.getElementById('btnCheckAll');
    const btnSave = document.getElementById('btnSaveAttendance');
    
    const statSiSo = document.getElementById('statSiSo');
    const statCoMat = document.getElementById('statCoMat');
    const statKhongPhep = document.getElementById('statKhongPhep');
    const statCoPhep = document.getElementById('statCoPhep');

    const btnExportExcel = document.getElementById('btnExportExcel');
    const importExcel = document.getElementById('importExcel');

    let currentStudentList = [];
    let loadedLopValue = '';
    let loadedLopShortName = '';
    let isReadOnly = false;
    let alertAutoHideTimer = null;

    // Thông báo Alert đồng bộ hệ thống: 1 khối có màu, bo góc nhẹ, không viền dày bên trái
    function showAlert(type, title, messageHtml, autoHideMs = 0) {
        if (!alertBox) return;
        if (alertAutoHideTimer) {
            clearTimeout(alertAutoHideTimer);
            alertAutoHideTimer = null;
        }

        const alertCls = {
            danger:  'alert-danger',
            warning: 'alert-warning',
            success: 'alert-success',
            info:    'alert-info'
        }[type] || 'alert-info';

        alertBox.className = `alert ${alertCls} alert-dismissible fade show rounded-3 shadow-sm mb-4`;
        alertBox.style.borderLeft = '';
        alertBox.innerHTML = `
            <div class="fw-bold mb-1">${title}</div>
            <div class="small">${messageHtml}</div>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="alert" aria-label="Đóng"></button>
        `;
        alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

        if (autoHideMs > 0) {
            alertAutoHideTimer = setTimeout(() => hideAlert(), autoHideMs);
        }
    }

    function hideAlert() {
        if (!alertBox) return;
        alertBox.className = 'd-none mb-4';
        alertBox.style.borderLeft = '';
        alertBox.innerHTML = '';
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

    function getShortLopName(lopData) {
        const parts = String(lopData || '').split('_');
        if (parts.length >= 3) {
            return `Lớp ${parts[0]}${parts[1]}${parts[2]}`;
        }
        return (selectLop.options[selectLop.selectedIndex]?.text || '').replace(/\s*\(Năm.*\)$/i, '').trim();
    }

    function resetLoadedSession() {
        if (currentStudentList.length === 0 && !loadedLopValue) return;
        currentStudentList = [];
        loadedLopValue = '';
        loadedLopShortName = '';
        if (btnExportExcel) btnExportExcel.disabled = true;
        if (attendanceCard) attendanceCard.classList.add('d-none');
        if (statsRow) statsRow.classList.add('d-none');
    }

    selectLop.addEventListener('change', () => { hideAlert(); resetLoadedSession(); });
    inputNgay.addEventListener('change', () => { hideAlert(); resetLoadedSession(); });
    selectTiet.addEventListener('change', () => { hideAlert(); resetLoadedSession(); });

    // Hàm kiểm tra quyền dạy dựa vào TKB
    function kiemTraTKB(lopData, ngayStr, tiet) {
        if (!window.tkbGiaoVien || window.tkbGiaoVien.length === 0) return false;
        
        const lopParts = lopData.split('_'); 
        const khoi = parseInt(lopParts[0]);
        const ma_nhom_lop = lopParts[1];
        const stt = parseInt(lopParts[2]);
        const ma_truong = lopParts[3];
        
        const dateParts = ngayStr.split('-'); 
        const dateObj = new Date(dateParts[0], dateParts[1] - 1, dateParts[2]); 
        const dayOfWeek = dateObj.getDay() === 0 ? 8 : dateObj.getDay() + 1;

        const coTiet = window.tkbGiaoVien.find(t => 
            parseInt(t.khoi) === khoi && 
            t.ma_nhom_lop === ma_nhom_lop && 
            parseInt(t.stt) === stt && 
            t.ma_truong === ma_truong &&
            parseInt(t.thu) === dayOfWeek &&
            parseInt(t.tiet) === parseInt(tiet)
        );

        return coTiet !== undefined;
    }

    // Nút Bắt đầu
    btnBatDau.addEventListener('click', function() {
        hideAlert();
        const lopData = selectLop.value;
        const ngay = inputNgay.value;
        const tiet = selectTiet.value;

        if (lopData === "") {
            showAlert('warning', 'Chưa chọn lớp học', 'Vui lòng chọn lớp cần điểm danh trước khi nhấn Bắt đầu.');
            return;
        }

        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0');
        const dd = String(today.getDate()).padStart(2, '0');
        const todayStr = `${yyyy}-${mm}-${dd}`;
        
        if (ngay > todayStr) {
            showAlert('danger', 'Ngày điểm danh không hợp lệ', 'Không thể thực hiện điểm danh cho ngày trong tương lai.');
            return;
        }

        const duocPhepDiemDanh = kiemTraTKB(lopData, ngay, tiet);
        if (!duocPhepDiemDanh) {
            const xacNhan = confirm("Bạn không được phân công dạy tiết này theo Thời khóa biểu.\nBạn chỉ có thể Xem trạng thái điểm danh.\nTiếp tục?");
            if (!xacNhan) return;
            isReadOnly = true;
            showAlert('info', 'Chế độ chỉ xem', 'Bạn không được phân công dạy tiết này theo Thời khóa biểu nên không thể chỉnh sửa dữ liệu.');
        } else {
            isReadOnly = false;
        }

        const tenLop = selectLop.options[selectLop.selectedIndex].text;
        const ttTitle = isReadOnly ? "(Chỉ Xem)" : "";
        tableTitle.innerHTML = `Danh sách học sinh (Tiết ${tiet} - Ngày ${formatDate(ngay)}) - ${tenLop} ${ttTitle}`;

        if (btnCheckAll) btnCheckAll.style.display = isReadOnly ? 'none' : 'inline-block';
        if (btnSave) btnSave.style.display = isReadOnly ? 'none' : 'inline-block';
        if (btnExportExcel) btnExportExcel.disabled = false;

        statsRow.classList.remove('d-none');
        attendanceCard.classList.remove('d-none');
        
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4"><div class="spinner-border text-primary"></div></td></tr>';

        const formData = new FormData();
        formData.append('action', 'get');
        formData.append('lopData', lopData);
        formData.append('ngay', ngay);
        formData.append('tiet', tiet);
        formData.append('namHoc', namHoc);

        fetch('ajax_attendance.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                currentStudentList = res.data;
                loadedLopValue = lopData;
                loadedLopShortName = getShortLopName(lopData);
                window.currentSchoolName = res.school_name || 'TRƯỜNG TIỂU HỌC'; 
                renderTable(currentStudentList);
                if (statSiSo) statSiSo.innerText = currentStudentList.length;
                updateStats();
            } else {
                showAlert('danger', 'Không thể tải danh sách', escapeHtml(res.message));
                tbody.innerHTML = `<tr><td colspan="5" class="text-center text-danger">${escapeHtml(res.message)}</td></tr>`;
            }
        })
        .catch(err => {
            console.error(err);
            showAlert('danger', 'Lỗi kết nối', 'Không thể kết nối tới cơ sở dữ liệu. Vui lòng thử lại.');
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Lỗi kết nối cơ sở dữ liệu!</td></tr>';
        });
    });

    // Render Bảng
    function renderTable(data, mode) {
        tbody.innerHTML = '';
        if (data.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-4">Không có học sinh trong danh sách.</td></tr>`;
            return;
        }

        data.forEach((hs, index) => {
            const tr = document.createElement('tr');
            tr.className = "align-middle"; 
            
            let htmlStatus = '';
            const statuses = [
                { val: 'Có mặt', text: 'Có mặt' },
                { val: 'Nghỉ không phép', text: 'K. Phép' },
                { val: 'Nghỉ có phép', text: 'Có phép' }
            ];

            statuses.forEach(s => {
                let checked = '';
                if (hs.trang_thai === s.val) {
                    checked = 'checked';
                } else if (mode === 'checkall' && s.val === 'Có mặt') {
                    checked = 'checked';
                }

                htmlStatus += `
                    <label class="me-2 mb-1 mb-md-0">
                        <input type="radio" name="status_${hs.ma_hs}" value="${s.val}" class="radio-status status-${hs.ma_hs}" ${checked} ${isReadOnly ? 'disabled' : ''}>
                        <span class="status-label">${s.text}</span>
                    </label>
                `;
            });

            tr.innerHTML = `
                <td class="text-center fw-bold text-muted">${index + 1}</td>
                <td class="fw-bold" style="color: inherit;">${hs.ma_hs}</td>
                <td class="fw-semibold text-start" style="color: inherit;">${hs.ho} ${hs.ten}</td>
                <td class="text-center">
                    <div class="d-flex flex-wrap justify-content-center">
                        ${htmlStatus}
                    </div>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm note-input custom-input" data-hs="${hs.ma_hs}" value="${escapeHtml(hs.ghi_chu || '')}" placeholder="Nhập ghi chú..." ${isReadOnly ? 'disabled' : ''}>
                </td>
            `;
            tbody.appendChild(tr);
        });
        
        document.querySelectorAll('.radio-status').forEach(el => {
            el.addEventListener('change', updateStats);
        });
        updateStats();
    }

    // Đánh dấu tất cả có mặt
    if (btnCheckAll) {
        btnCheckAll.addEventListener('click', function (e) {
            e.preventDefault();
            document.querySelectorAll('.radio-status[value="Có mặt"]').forEach(function (radio) {
                radio.checked = true;
            });
            updateStats();
        });
    }

    // Hàm Cập nhật Thống kê Sĩ số
    function updateStats() {
        let coMat = 0;
        let khongPhep = 0;
        let coPhep = 0;

        document.querySelectorAll('.radio-status:checked').forEach(function (radio) {
            if (radio.value === 'Có mặt') {
                coMat++;
            } else if (radio.value === 'Nghỉ không phép') {
                khongPhep++;
            } else if (radio.value === 'Nghỉ có phép') {
                coPhep++;
            }
        });

        if (statCoMat) statCoMat.innerText = coMat;
        if (statKhongPhep) statKhongPhep.innerText = khongPhep;
        if (statCoPhep) statCoPhep.innerText = coPhep;
    }

    // Lưu điểm danh
    if (btnSave) {
        btnSave.addEventListener('click', function() {
            if (currentStudentList.length === 0 || isReadOnly) return;

            const listToSave = [];
            const missingStudents = [];

            currentStudentList.forEach(hs => {
                const checkedRadio = tbody.querySelector(`input[name="status_${hs.ma_hs}"]:checked`);
                if (!checkedRadio) {
                    missingStudents.push(`${hs.ho} ${hs.ten} (${hs.ma_hs})`);
                } else {
                    const noteInput = tbody.querySelector(`.note-input[data-hs="${hs.ma_hs}"]`);
                    listToSave.push({
                        ma_hs: hs.ma_hs,
                        trang_thai: checkedRadio.value,
                        ghi_chu: noteInput ? noteInput.value : ''
                    });
                }
            });

            if (missingStudents.length > 0) {
                showAlert(
                    'warning',
                    `Chưa điểm danh đủ sĩ số (còn ${missingStudents.length} học sinh)`,
                    `Vui lòng chọn trạng thái điểm danh cho tất cả học sinh trước khi lưu: <strong>${escapeHtml(missingStudents.slice(0, 5).join(', '))}${missingStudents.length > 5 ? '...' : ''}</strong>`
                );
                return;
            }

            const formData = new FormData();
            formData.append('action', 'save');
            formData.append('lopData', selectLop.value);
            formData.append('ngay', inputNgay.value);
            formData.append('tiet', selectTiet.value);
            formData.append('namHoc', namHoc);
            formData.append('attendanceData', JSON.stringify(listToSave));

            fetch('ajax_attendance.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    showAlert('success', 'Lưu thành công', escapeHtml(res.message), 4000);
                } else {
                    showAlert('danger', 'Lỗi lưu dữ liệu', escapeHtml(res.message));
                }
            });
        });
    }

    const EXPECTED_HEADERS = ["STT", "Mã HS", "Họ và tên", "Có mặt", "K.Phép", "Có phép", "Ghi chú"];

    // Export Excel: 7 cột chuẩn, ghi thẳng Tên trường & Tên lớp (không dư chữ TRƯỜNG: / LỚP:)
    if (btnExportExcel) {
        btnExportExcel.addEventListener('click', function() {
            hideAlert();
            if (typeof XLSX === 'undefined' || currentStudentList.length === 0) {
                showAlert('warning', 'Không có dữ liệu', 'Vui lòng nhấn <strong>Bắt đầu</strong> để tải danh sách lớp trước khi xuất Excel.');
                return;
            }

            const tenLopShort = loadedLopShortName || getShortLopName(selectLop.value);
            const truong = (window.currentSchoolName || "TRƯỜNG TIỂU HỌC").trim().toUpperCase();

            let excelData = [
                [truong, "", "", "", "", "", ""],
                [tenLopShort, "", "NĂM HỌC:", namHoc, "", "", ""],
                ["DANH SÁCH ĐIỂM DANH HỌC SINH", "", "", "", "", "", ""],
                EXPECTED_HEADERS
            ];

            currentStudentList.forEach((s, i) => {
                const checkedRadio = tbody.querySelector(`input[name="status_${s.ma_hs}"]:checked`);
                let statusVal = checkedRadio ? checkedRadio.value : (s.trang_thai || '');
                const noteInput = tbody.querySelector(`.note-input[data-hs="${s.ma_hs}"]`);
                let noteVal = noteInput ? noteInput.value : (s.ghi_chu || '');

                excelData.push([
                    i + 1, 
                    s.ma_hs, 
                    `${s.ho} ${s.ten}`,
                    statusVal === 'Có mặt' ? 'x' : '',
                    statusVal === 'Nghỉ không phép' ? 'x' : '',
                    statusVal === 'Nghỉ có phép' ? 'x' : '',
                    noteVal
                ]);
            });

            const ws = XLSX.utils.aoa_to_sheet(excelData);
            
            ws['!merges'] = [
                { s: { r: 0, c: 0 }, e: { r: 0, c: 6 } }, // Tên trường: A1 -> G1
                { s: { r: 1, c: 0 }, e: { r: 1, c: 1 } }, // Tên lớp: A2:B2
                { s: { r: 1, c: 3 }, e: { r: 1, c: 6 } }, // Năm học: D2 -> G2
                { s: { r: 2, c: 0 }, e: { r: 2, c: 6 } }  // Tiêu đề DANH SÁCH ĐIỂM DANH HỌC SINH: A3 -> G3
            ];

            ws['!cols'] = [
                { wch: 12 }, // A: STT / Lớp
                { wch: 16 }, // B: Mã HS
                { wch: 26 }, // C: Họ và tên / Nhãn NĂM HỌC:
                { wch: 12 }, // D: Có mặt / Giá trị Năm học
                { wch: 12 }, // E: K.Phép
                { wch: 12 }, // F: Có phép
                { wch: 28 }  // G: Ghi chú
            ];
            
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "DiemDanh");
            XLSX.writeFile(wb, `Diem_Danh_${tenLopShort.replace(/\s+/g, '_')}.xlsx`);
        });
    }

    // Import Excel: Kiểm tra thông tin Trường/Lớp, cấu trúc cột, khớp Mã HS + Họ tên, chống trùng Mã HS & trùng trạng thái
    if (importExcel) {
        importExcel.addEventListener('change', function(e) {
            hideAlert();
            if (currentStudentList.length === 0) {
                showAlert('warning', 'Chưa mở danh sách lớp', 'Vui lòng chọn Lớp, Ngày, Tiết và nhấn <strong>Bắt đầu</strong> trước khi nhập file Excel.');
                importExcel.value = "";
                return;
            }

            if (isReadOnly) {
                showAlert('danger', 'Không có quyền chỉnh sửa', 'Bạn chỉ có quyền xem tiết học này nên không thể nhập dữ liệu điểm danh.');
                importExcel.value = "";
                return;
            }

            const file = e.target.files[0];
            if (!file) return;

            if (typeof XLSX === 'undefined') {
                showAlert('danger', 'Lỗi thư viện', 'Chưa tải được thư viện đọc file Excel!');
                importExcel.value = "";
                return;
            }

            const studentMap = new Map();
            currentStudentList.forEach(s => {
                studentMap.set(String(s.ma_hs).trim(), {
                    ma_hs: String(s.ma_hs).trim(),
                    fullName: `${s.ho} ${s.ten}`.trim()
                });
            });

            const reader = new FileReader();

            reader.onload = function(evt) {
                try {
                    const data = new Uint8Array(evt.target.result);
                    const workbook = XLSX.read(data, { type: 'array' });
                    const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                    const jsonData = XLSX.utils.sheet_to_json(firstSheet, { header: 1, defval: '' });

                    // 1. Tìm dòng tiêu đề chứa "Mã HS"
                    const headerRowIndex = jsonData.findIndex(row =>
                        Array.isArray(row) && row.some(cell => normalizeCompareText(cell) === 'mã hs')
                    );

                    if (headerRowIndex === -1) {
                        showAlert('danger', 'Sai định dạng file Excel', 'Không tìm thấy dòng tiêu đề chứa cột <strong>"Mã HS"</strong>. Vui lòng sử dụng đúng file mẫu xuất từ hệ thống.');
                        importExcel.value = "";
                        return;
                    }

                    // 2. Kiểm tra metadata cố định trong file Excel (Trường, Lớp, Năm học)
                    const metaErrors = [];
                    const expectedTruong = normalizeCompareText(window.currentSchoolName || 'TRƯỜNG TIỂU HỌC');
                    const expectedLopShort = loadedLopShortName || getShortLopName(selectLop.value);
                    const expectedLopNorm = normalizeCompareText(expectedLopShort);

                    const row0 = jsonData[0] || [];
                    const row1 = jsonData[1] || [];

                    const fileTruong = String(row0[0] ?? '').trim();
                    const fileLop = String(row1[0] ?? '').trim();

                    if (normalizeCompareText(fileTruong) !== expectedTruong) {
                        metaErrors.push(`Tên trường trong file ("${escapeHtml(fileTruong)}") không khớp với trường hiện tại ("${escapeHtml((window.currentSchoolName || 'TRƯỜNG TIỂU HỌC').trim())}").`);
                    }
                    if (normalizeCompareText(fileLop) !== expectedLopNorm) {
                        metaErrors.push(`Lớp trong file ("${escapeHtml(fileLop)}") không khớp với lớp đang điểm danh ("${escapeHtml(expectedLopShort)}").`);
                    }
                    if (normalizeCompareText(row1[2]) !== 'năm học:' || normalizeCompareText(row1[3]) !== normalizeCompareText(namHoc)) {
                        metaErrors.push(`Năm học trong file ("${escapeHtml(String(row1[3] ?? '').trim())}") không khớp với năm học hiện tại ("${escapeHtml(namHoc)}").`);
                    }

                    if (metaErrors.length > 0) {
                        const listHtml = metaErrors.map(m => `<li>${m}</li>`).join('');
                        showAlert(
                            'danger',
                            'Thông tin tiêu đề file Excel không khớp với lớp đang điểm danh:',
                            `<ul class="mb-0 mt-1 ps-3">${listHtml}</ul>`
                        );
                        importExcel.value = "";
                        return;
                    }

                    // 3. Kiểm tra cấu trúc 7 cột tiêu đề không bị thay đổi/thêm/xóa
                    const rawHeaders = jsonData[headerRowIndex].map(h => String(h ?? '').trim());
                    while (rawHeaders.length > 0 && rawHeaders[rawHeaders.length - 1] === '') {
                        rawHeaders.pop();
                    }

                    const headerMismatch =
                        rawHeaders.length !== EXPECTED_HEADERS.length ||
                        EXPECTED_HEADERS.some((expCol, idx) => normalizeCompareText(rawHeaders[idx]) !== normalizeCompareText(expCol));

                    if (headerMismatch) {
                        showAlert(
                            'danger',
                            'Cấu trúc các cột trong file Excel đã bị thay đổi so với mẫu xuất ra!',
                            `<ul class="mb-0 mt-1 ps-3">
                                <li>Cột chuẩn yêu cầu: <strong>${escapeHtml(EXPECTED_HEADERS.join(' | '))}</strong></li>
                                <li>Cột trong file của bạn: <strong>${escapeHtml(rawHeaders.join(' | '))}</strong></li>
                            </ul>`
                        );
                        importExcel.value = "";
                        return;
                    }

                    // 4. Kiểm tra từng dòng học sinh:
                    //    - Mã HS phải thuộc lớp hiện tại
                    //    - Không trùng lặp Mã HS (cho phép 2 học sinh khác nhau trùng họ tên nhưng khác Mã HS, không phụ thuộc thứ tự dòng/STT)
                    //    - Họ và tên trên dòng đó phải khớp chính xác với Mã HS
                    //    - Chỉ được đánh dấu hợp lệ ('x' hoặc '1') ở tối đa 1 cột trạng thái
                    const seenIds = new Set();
                    const rowErrors = [];
                    const validRows = [];

                    for (let i = headerRowIndex + 1; i < jsonData.length; i++) {
                        const row = jsonData[i];
                        if (!Array.isArray(row)) continue;

                        const isCompletelyEmpty = row.every(cell => String(cell ?? '').trim() === '');
                        if (isCompletelyEmpty) continue;

                        const excelRow = i + 1;
                        const hsID = String(row[1] ?? '').trim();
                        const hoTenExcel = String(row[2] ?? '').trim();
                        const valCoMat = String(row[3] ?? '').trim().toLowerCase();
                        const valKP = String(row[4] ?? '').trim().toLowerCase();
                        const valCP = String(row[5] ?? '').trim().toLowerCase();
                        const note = String(row[6] ?? '').trim();

                        if (!hsID) {
                            rowErrors.push(`Dòng <strong>${excelRow}</strong>: Thiếu Mã HS.`);
                            continue;
                        }

                        const dbStudent = studentMap.get(hsID);
                        if (!dbStudent) {
                            rowErrors.push(`Dòng <strong>${excelRow}</strong>: Mã HS <strong>${escapeHtml(hsID)}</strong> không thuộc danh sách lớp đang điểm danh.`);
                            continue;
                        }

                        if (seenIds.has(hsID)) {
                            rowErrors.push(`Dòng <strong>${excelRow}</strong>: Bị trùng lặp Mã HS <strong>${escapeHtml(hsID)}</strong> (${escapeHtml(hoTenExcel)}).`);
                            continue;
                        }
                        seenIds.add(hsID);

                        if (normalizeCompareText(hoTenExcel) !== normalizeCompareText(dbStudent.fullName)) {
                            rowErrors.push(
                                `Dòng <strong>${excelRow}</strong>: Mã HS <strong>${escapeHtml(hsID)}</strong> trên hệ thống là <strong>${escapeHtml(dbStudent.fullName)}</strong>, không khớp với <strong>${escapeHtml(hoTenExcel)}</strong> trong file.`
                            );
                            continue;
                        }

                        const invalidMarks = [];
                        if (valCoMat !== '' && valCoMat !== 'x' && valCoMat !== '1') invalidMarks.push(`Có mặt ("${escapeHtml(String(row[3]).trim())}")`);
                        if (valKP !== '' && valKP !== 'x' && valKP !== '1') invalidMarks.push(`K.Phép ("${escapeHtml(String(row[4]).trim())}")`);
                        if (valCP !== '' && valCP !== 'x' && valCP !== '1') invalidMarks.push(`Có phép ("${escapeHtml(String(row[5]).trim())}")`);

                        if (invalidMarks.length > 0) {
                            rowErrors.push(
                                `Dòng <strong>${excelRow}</strong> – <strong>${escapeHtml(dbStudent.fullName)}</strong> (${escapeHtml(hsID)}): ký hiệu điểm danh không hợp lệ tại cột ${invalidMarks.join(', ')} (chỉ nhập <strong>x</strong> hoặc để trống).`
                            );
                            continue;
                        }

                        const markedCols = [];
                        if (valCoMat === 'x' || valCoMat === '1') markedCols.push({ status: 'Có mặt', label: 'Có mặt' });
                        if (valKP === 'x' || valKP === '1')       markedCols.push({ status: 'Nghỉ không phép', label: 'K.Phép' });
                        if (valCP === 'x' || valCP === '1')       markedCols.push({ status: 'Nghỉ có phép', label: 'Có phép' });

                        if (markedCols.length > 1) {
                            rowErrors.push(
                                `Dòng <strong>${excelRow}</strong> – <strong>${escapeHtml(dbStudent.fullName)}</strong> (${escapeHtml(hsID)}): đang đánh dấu trùng ở cột <strong>${escapeHtml(markedCols.map(m => m.label).join(' + '))}</strong>.`
                            );
                        } else {
                            validRows.push({
                                hsID,
                                status: markedCols.length === 1 ? markedCols[0].status : '',
                                note
                            });
                        }
                    }

                    if (rowErrors.length > 0) {
                        const listHtml = rowErrors.slice(0, 15).map(err => `<li>${err}</li>`).join('');
                        showAlert(
                            'danger',
                            `Phát hiện ${rowErrors.length} lỗi dữ liệu trong file Excel, vui lòng sửa lại trước khi nhập:`,
                            `<ul class="mb-0 mt-2 ps-3">${listHtml}</ul>`
                        );
                        importExcel.value = "";
                        return;
                    }

                    let updatedCount = 0;
                    validRows.forEach(item => {
                        const tr = tbody.querySelector(`input[name="status_${item.hsID}"]`)?.closest('tr');
                        if (!tr) return;

                        if (item.status !== '') {
                            const radio = tr.querySelector(`input[value="${item.status}"]`);
                            if (radio) radio.checked = true;
                        } else {
                            tr.querySelectorAll('.radio-status').forEach(r => { r.checked = false; });
                        }

                        const noteInput = tr.querySelector('.note-input');
                        if (noteInput) noteInput.value = item.note;

                        updatedCount++;
                    });

                    updateStats();

                    if (updatedCount === 0) {
                        showAlert('warning', 'Không có dữ liệu hợp lệ', 'Không tìm thấy dòng học sinh nào có dữ liệu trong file Excel.');
                    } else {
                        showAlert(
                            'success',
                            'Nhập dữ liệu từ Excel thành công!',
                            `Đã cập nhật trạng thái cho <strong>${updatedCount}</strong> học sinh. Vui lòng kiểm tra lại và nhấn <strong>Lưu kết quả</strong> để hoàn tất.`,
                            6000
                        );
                    }
                } catch (err) {
                    showAlert('danger', 'Lỗi đọc file Excel', escapeHtml(err.message));
                }
                importExcel.value = ""; 
            };

            reader.readAsArrayBuffer(file);
        });
    }

    function formatDate(dateStr) {
        const parts = dateStr.split('-');
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }
});