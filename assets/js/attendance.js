document.addEventListener("DOMContentLoaded", function() {
    const btnBatDau = document.getElementById('btnBatDau');
    const selectLop = document.getElementById('lopHoc');
    const inputNgay = document.getElementById('ngayDiemDanh');
    const selectTiet = document.getElementById('tietHoc');
    const namHoc = document.getElementById('namHoc').value;
    
    const statsRow = document.getElementById('statsRow');
    const attendanceCard = document.getElementById('attendanceCard');
    const tbody = document.getElementById('attendanceListBody');
    const tableTitle = document.getElementById('tableTitle');
    const btnCheckAll = document.getElementById('btnCheckAll'); // Đã gọi đúng biến duy nhất
    const btnSave = document.getElementById('btnSaveAttendance');
    
    const statSiSo = document.getElementById('statSiSo');
    const statCoMat = document.getElementById('statCoMat');
    const statKhongPhep = document.getElementById('statKhongPhep');
    const statCoPhep = document.getElementById('statCoPhep');

    const btnExportExcel = document.getElementById('btnExportExcel');
    const importExcel = document.getElementById('importExcel');

    let currentStudentList = [];
    let isReadOnly = false; 

    // Hàm kiểm tra quyền dạy dựa vào TKB
    // Hàm kiểm tra quyền dạy dựa vào TKB
    function kiemTraTKB(lopData, ngayStr, tiet) {
        if (!window.tkbGiaoVien || window.tkbGiaoVien.length === 0) return false;
        
        const lopParts = lopData.split('_'); 
        const khoi = parseInt(lopParts[0]);
        const ma_nhom_lop = lopParts[1];
        const stt = parseInt(lopParts[2]);
        const ma_truong = lopParts[3];
        
        // Sửa lỗi lệch múi giờ bằng cách gắn thêm T00:00:00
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
        const lopData = selectLop.value;
        const ngay = inputNgay.value;
        const tiet = selectTiet.value;

        if (lopData === "") {
            alert("Vui lòng chọn lớp!");
            return;
        }

        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0');
        const dd = String(today.getDate()).padStart(2, '0');
        const todayStr = `${yyyy}-${mm}-${dd}`;
        
        if (ngay > todayStr) {
            alert("Không thể điểm danh cho ngày trong tương lai!");
            return;
        }

        const duocPhepDiemDanh = kiemTraTKB(lopData, ngay, tiet);
        if (!duocPhepDiemDanh) {
            const xacNhan = confirm("Bạn không được phân công dạy tiết này theo Thời khóa biểu.\nBạn chỉ có thể Xem trạng thái điểm danh.\nTiếp tục?");
            if (!xacNhan) return;
            isReadOnly = true;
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
                alert(res.message);
                tbody.innerHTML = `<tr><td colspan="5" class="text-center text-danger">${res.message}</td></tr>`;
            }
        })
        .catch(err => {
            console.error(err);
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Lỗi kết nối cơ sở dữ liệu!</td></tr>';
        });
    });

    // Render Bảng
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
                { val: 'co_mat', text: 'Có mặt' },
                { val: 'vang_kp', text: 'K. Phép' },
                { val: 'vang_cp', text: 'Có phép' },
                { val: 'di_muon', text: 'Đi muộn' }
            ];

            statuses.forEach(s => {
                let checked = '';
                // Thêm thuộc tính checked nếu hs.trang_thai bằng với s.val
                if (hs.trang_thai === s.val) {
                     checked = 'checked';
                } else if (mode === 'checkall' && s.val === 'co_mat') {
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
                    <input type="text" class="form-control form-control-sm note-input custom-input" data-hs="${hs.ma_hs}" value="${hs.ghi_chu || ''}" placeholder="Nhập ghi chú..." ${isReadOnly ? 'disabled' : ''}>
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
            // Đánh dấu check vào tất cả ô có value là 'co_mat'
            document.querySelectorAll('.radio-status[value="co_mat"]').forEach(function (radio) {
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
            if (radio.value === 'co_mat' || radio.value === 'di_muon') {
                coMat++;
            } else if (radio.value === 'vang_kp') {
                khongPhep++;
            } else if (radio.value === 'vang_cp') {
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

            // Xây dựng mảng dữ liệu lấy trực tiếp từ giao diện để lưu
            const listToSave = [];
            let hasUnchecked = false;

            currentStudentList.forEach(hs => {
                const checkedRadio = tbody.querySelector(`input[name="status_${hs.ma_hs}"]:checked`);
                if (!checkedRadio) {
                    hasUnchecked = true;
                } else {
                    const noteInput = tbody.querySelector(`.note-input[data-hs="${hs.ma_hs}"]`);
                    listToSave.push({
                        ma_hs: hs.ma_hs,
                        trang_thai: checkedRadio.value,
                        ghi_chu: noteInput ? noteInput.value : ''
                    });
                }
            });

            if (hasUnchecked) {
                alert(`Vui lòng chọn trạng thái điểm danh cho TẤT CẢ học sinh trước khi lưu!`);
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
                alert(res.message);
            });
        });
    }

    // Export Excel
    if (btnExportExcel) {
        btnExportExcel.addEventListener('click', function() {
            if (typeof XLSX === 'undefined' || currentStudentList.length === 0) return;

            const tenLop = selectLop.options[selectLop.selectedIndex].text;
            const truong = window.currentSchoolName ? window.currentSchoolName.toUpperCase() : "TRƯỜNG TIỂU HỌC";
            const ngay = inputNgay.value;
            const tiet = selectTiet.value;
            const formattedDate = formatDate(ngay);

            let excelData = [
                [truong, "", "", "", "", "", "", ""],
                [`ĐIỂM DANH ${tenLop.toUpperCase()}`, "", "", "", "", "", "", ""],
                [`Ngày: ${formattedDate} - Tiết: ${tiet}`, "", "", "", "", "", "", ""],
                ["", "", "", "", "", "", "", ""],
                ["STT", "Mã HS", "Họ và tên", "Có mặt", "K.Phép", "Có phép", "Đi muộn", "Ghi chú"]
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
                    statusVal === 'co_mat' ? 'x' : '',
                    statusVal === 'vang_kp' ? 'x' : '',
                    statusVal === 'vang_cp' ? 'x' : '',
                    statusVal === 'di_muon' ? 'x' : '',
                    noteVal
                ]);
            });

            const ws = XLSX.utils.aoa_to_sheet(excelData);
            
            ws['!merges'] = [
                { s: { r: 0, c: 0 }, e: { r: 0, c: 4 } }, 
                { s: { r: 1, c: 0 }, e: { r: 1, c: 7 } }, 
                { s: { r: 2, c: 0 }, e: { r: 2, c: 7 } }  
            ];

            ws['!cols'] = [{ wpx: 40 }, { wpx: 80 }, { wpx: 150 }, { wpx: 60 }, { wpx: 60 }, { wpx: 60 }, { wpx: 60 }, { wpx: 120 }];
            
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "DiemDanh");
            XLSX.writeFile(wb, `Diem_Danh_${tenLop.replace(/\s+/g, '_')}_Tiet${tiet}_${ngay}.xlsx`);
        });
    }

    // Import Excel
    if (importExcel) {
        importExcel.addEventListener('change', function(e) {
            if (currentStudentList.length === 0) {
                alert("Vui lòng Bắt đầu điểm danh lớp cần import trước!");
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

                let startRow = 1;
                for (let i = 0; i < jsonData.length; i++) {
                    if (jsonData[i] && (jsonData[i][1] === "Mã HS" || jsonData[i][0] === "STT")) {
                        startRow = i + 1; 
                        break;
                    }
                }

                for (let i = startRow; i < jsonData.length; i++) {
                    const row = jsonData[i];
                    if (!row || !row[1]) continue; 

                    const hsID = row[1];
                    let status = '';

                    if (row[3] === 'x' || row[3] === 'X') status = 'co_mat';
                    else if (row[4] === 'x' || row[4] === 'X') status = 'vang_kp';
                    else if (row[5] === 'x' || row[5] === 'X') status = 'vang_cp';
                    else if (row[6] === 'x' || row[6] === 'X') status = 'di_muon';

                    const note = row[7] || '';

                    const tr = tbody.querySelector(`input[name="status_${hsID}"]`)?.closest('tr');
                    if (tr) {
                        if (status !== '') {
                            const radio = tr.querySelector(`input[value="${status}"]`);
                            if (radio) {
                                radio.checked = true;
                            }
                        }
                        const noteInput = tr.querySelector('.note-input');
                        if (noteInput) noteInput.value = note;
                    }
                }
                updateStats();
                alert("Đã import dữ liệu thành công! Hãy kiểm tra và nhấn Lưu.");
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