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
                window.currentSchoolName = res.school_name; 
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

    // Export Excel: 7 cột chuẩn, không có cột Đi muộn, không có dòng Ngày & Tiết
    if (btnExportExcel) {
        btnExportExcel.addEventListener('click', function() {
            if (typeof XLSX === 'undefined' || currentStudentList.length === 0) return;

            const tenLop = selectLop.options[selectLop.selectedIndex].text;
            const truong = window.currentSchoolName ? window.currentSchoolName.toUpperCase() : "TRƯỜNG TIỂU HỌC";

            let excelData = [
                [truong, "", "", "", "", "", ""],
                [`DANH SÁCH ĐIỂM DANH ${tenLop.toUpperCase()}`, "", "", "", "", "", ""],
                ["", "", "", "", "", "", ""],
                ["STT", "Mã HS", "Họ và tên", "Có mặt", "K.Phép", "Có phép", "Ghi chú"]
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
                { s: { r: 0, c: 0 }, e: { r: 0, c: 6 } }, 
                { s: { r: 1, c: 0 }, e: { r: 1, c: 6 } }
            ];

            ws['!cols'] = [
                { wpx: 45 },
                { wpx: 110 },
                { wpx: 180 },
                { wpx: 70 },
                { wpx: 70 },
                { wpx: 70 },
                { wpx: 160 }
            ];
            
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "DiemDanh");
            XLSX.writeFile(wb, `Diem_Danh_${tenLop.replace(/\s+/g, '_')}.xlsx`);
        });
    }

    // Import Excel: Kiểm tra lỗi trùng 2 cột trạng thái trở lên & hiển thị chữ thường trên nền đỏ
    if (importExcel) {
        importExcel.addEventListener('change', function(e) {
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

            const studentNameMap = {};
            currentStudentList.forEach(s => {
                studentNameMap[s.ma_hs] = `${s.ho} ${s.ten}`;
            });

            const reader = new FileReader();

            reader.onload = function(evt) {
                const data = new Uint8Array(evt.target.result);
                const workbook = XLSX.read(data, { type: 'array' });
                const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                const jsonData = XLSX.utils.sheet_to_json(firstSheet, { header: 1, defval: '' });

                let headerRowIndex = -1;
                let colMap = { maHs: 1, hoTen: 2, coMat: 3, khongPhep: 4, coPhep: 5, ghiChu: 6 };

                for (let i = 0; i < jsonData.length; i++) {
                    const row = jsonData[i];
                    if (!Array.isArray(row)) continue;

                    const normalized = row.map(cell => String(cell ?? '').trim().toLowerCase());
                    const idxMaHs = normalized.findIndex(c => c === 'mã hs' || c === 'ma hs' || c === 'mã học sinh');
                    if (idxMaHs !== -1) {
                        headerRowIndex = i;
                        colMap.maHs = idxMaHs;

                        const idxHoTen  = normalized.findIndex(c => c.includes('họ') || c.includes('tên'));
                        const idxCoMat  = normalized.findIndex(c => c.includes('có mặt') || c.includes('co mat'));
                        const idxKP     = normalized.findIndex(c => c.includes('k.phép') || c.includes('không phép') || c.includes('khong phep'));
                        const idxCP     = normalized.findIndex(c => c.includes('có phép') || c.includes('co phep'));
                        const idxNote   = normalized.findIndex(c => c.includes('ghi chú') || c.includes('ghi chu'));

                        if (idxHoTen !== -1) colMap.hoTen = idxHoTen;
                        if (idxCoMat !== -1) colMap.coMat = idxCoMat;
                        if (idxKP !== -1) colMap.khongPhep = idxKP;
                        if (idxCP !== -1) colMap.coPhep = idxCP;
                        if (idxNote !== -1) colMap.ghiChu = idxNote;
                        break;
                    }
                }

                if (headerRowIndex === -1) {
                    showAlert('danger', 'Sai định dạng file Excel', 'Không tìm thấy dòng tiêu đề chứa cột <strong>"Mã HS"</strong>. Vui lòng sử dụng đúng file mẫu xuất từ hệ thống.');
                    importExcel.value = "";
                    return;
                }

                const duplicateErrors = [];
                const validRows = [];

                for (let i = headerRowIndex + 1; i < jsonData.length; i++) {
                    const row = jsonData[i];
                    if (!Array.isArray(row)) continue;

                    const hsID = String(row[colMap.maHs] ?? '').trim();
                    if (!hsID) continue;

                    const valCoMat = String(row[colMap.coMat] ?? '').trim().toLowerCase();
                    const valKP    = String(row[colMap.khongPhep] ?? '').trim().toLowerCase();
                    const valCP    = String(row[colMap.coPhep] ?? '').trim().toLowerCase();
                    const note     = String(row[colMap.ghiChu] ?? '').trim();

                    const markedCols = [];
                    if (valCoMat === 'x' || valCoMat === '1') markedCols.push({ status: 'Có mặt', label: 'Có mặt' });
                    if (valKP === 'x' || valKP === '1')       markedCols.push({ status: 'Nghỉ không phép', label: 'K.Phép' });
                    if (valCP === 'x' || valCP === '1')       markedCols.push({ status: 'Nghỉ có phép', label: 'Có phép' });

                    if (markedCols.length > 1) {
                        const hoTenExcel = String(row[colMap.hoTen] ?? '').trim() || studentNameMap[hsID] || hsID;
                        duplicateErrors.push({
                            excelRow: i + 1,
                            maHs: hsID,
                            hoTen: hoTenExcel,
                            cols: markedCols.map(m => m.label).join(' + ')
                        });
                    } else {
                        validRows.push({
                            hsID,
                            status: markedCols.length === 1 ? markedCols[0].status : '',
                            note
                        });
                    }
                }

                if (duplicateErrors.length > 0) {
                    const listHtml = duplicateErrors.map(err =>
                        `<li>Dòng <strong>${err.excelRow}</strong> – <strong>${escapeHtml(err.hoTen)}</strong> (${escapeHtml(err.maHs)}): đang đánh dấu trùng ở cột <strong>${escapeHtml(err.cols)}</strong></li>`
                    ).join('');

                    showAlert(
                        'danger',
                        `Lỗi dữ liệu file Excel: Có ${duplicateErrors.length} học sinh bị đánh dấu nhiều trạng thái cùng lúc!`,
                        `Mỗi học sinh chỉ được đánh dấu <strong>x</strong> ở duy nhất 1 cột trạng thái. Vui lòng sửa lại trong file Excel và nhập lại:<ul class="mb-0 mt-2 ps-3">${listHtml}</ul>`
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
                    }

                    const noteInput = tr.querySelector('.note-input');
                    if (noteInput) noteInput.value = item.note;

                    updatedCount++;
                });

                updateStats();

                if (updatedCount === 0) {
                    showAlert('warning', 'Không có dữ liệu khớp', 'Không tìm thấy mã học sinh nào trong file Excel khớp với danh sách lớp đang điểm danh.');
                } else {
                    showAlert(
                        'success',
                        'Nhập dữ liệu từ Excel thành công!',
                        `Đã cập nhật trạng thái cho <strong>${updatedCount}</strong> học sinh. Vui lòng kiểm tra lại và nhấn <strong>Lưu kết quả</strong> để hoàn tất.`,
                        6000
                    );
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