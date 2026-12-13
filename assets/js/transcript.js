document.addEventListener("DOMContentLoaded", function() {
    const currentLop = document.getElementById('currentLop').value;
    const namHoc = document.getElementById('namHocCurrent').value;
    const searchKeyword = document.getElementById('searchKeyword').value;
    const tbody = document.getElementById('hocBaListBody');
    const statusChot = document.getElementById('statusChot');
    const btnChotHocBaToanLop = document.getElementById('btnChotHocBaToanLop');
    const alertBox = document.getElementById('transcriptAlertBox');

    let alertAutoHideTimer = null;

    function showAlert(type, message, autoHideMs = 0) {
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
        alertBox.innerHTML = `
            <div class="fw-bold">${escapeHtml(message)}</div>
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
        alertBox.innerHTML = '';
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[m]);
    }

    if (currentLop) {
        loadDanhSachHocBa();
    }

    if (btnChotHocBaToanLop) {
        btnChotHocBaToanLop.addEventListener('click', function() {
            if(confirm("XÁC NHẬN KÝ CHỐT HỌC BẠ LỚP:\nSau khi chốt, dữ liệu sẽ bị KHÓA và không thể thay đổi điểm số học kỳ 2 nữa. Bạn có chắc chắn?")) {
                hideAlert();
                const originalText = btnChotHocBaToanLop.innerHTML;
                btnChotHocBaToanLop.innerHTML = 'Đang xử lý...';
                btnChotHocBaToanLop.disabled = true;

                const formData = new FormData();
                formData.append('action', 'chot_hoc_ba_toan_lop');
                formData.append('lopData', currentLop);
                formData.append('namHoc', namHoc);

                fetch('ajax_transcript.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(res => {
                    if (res.status === 'success') {
                        showAlert('success', res.message, 4000);
                        loadDanhSachHocBa();
                    } else {
                        showAlert('danger', res.message);
                        btnChotHocBaToanLop.innerHTML = originalText;
                        btnChotHocBaToanLop.disabled = false;
                    }
                })
                .catch(err => {
                    showAlert('danger', "Lỗi kết nối máy chủ.");
                    btnChotHocBaToanLop.innerHTML = originalText;
                    btnChotHocBaToanLop.disabled = false;
                });
            }
        });
    }

    function loadDanhSachHocBa() {
        const formData = new FormData();
        formData.append('action', 'get_danh_sach_hoc_ba');
        formData.append('lopData', currentLop);
        formData.append('namHoc', namHoc);
        formData.append('searchKeyword', searchKeyword);

        fetch('ajax_transcript.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if(res.status === 'success') {
                const dsHocSinh = res.data;
                const daChotLop = res.da_chot;

                if(statusChot && btnChotHocBaToanLop) {
                    statusChot.classList.remove('d-none');
                    if(daChotLop) {
                        statusChot.className = 'fw-bold text-success mt-1';
                        statusChot.innerHTML = 'Đã chốt toàn lớp';
                        btnChotHocBaToanLop.classList.add('d-none');
                    } else {
                        statusChot.className = 'fw-bold text-muted mt-1';
                        statusChot.innerHTML = 'Chưa chốt toàn lớp';
                        btnChotHocBaToanLop.classList.remove('d-none');
                        btnChotHocBaToanLop.disabled = false;
                        btnChotHocBaToanLop.innerHTML = 'Ký chốt cả lớp';
                    }
                }

                renderTable(dsHocSinh, daChotLop);
            } else {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${escapeHtml(res.message)}</td></tr>`;
            }
        })
        .catch(err => {
            console.error(err);
            tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">Lỗi kết nối máy chủ.</td></tr>`;
        });
    }

    function renderTable(dsHocSinh, daChotLop) {
        tbody.innerHTML = '';
        if(dsHocSinh.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Không tìm thấy học sinh nào.</td></tr>';
            return;
        }

        dsHocSinh.forEach((hs, idx) => {
            const tr = document.createElement('tr');
            
            let trangThaiText = '';
            let btnAction = `<a href="transcript_view.php?hs=${hs.ma_hs}&lop=${currentLop}" target="_blank" class="btn btn-sm custom-btn-outline mb-1 me-1 px-3">Xem</a>`;
            
            if (hs.da_chot == 1) {
                trangThaiText = `<span class="text-success fw-bold d-block mb-1">Đã ký & Chốt</span>`;
            } else {
                trangThaiText = `<span class="text-muted fw-bold d-block mb-1">Chưa chốt</span>`;
                if(!daChotLop) {
                    btnAction += `<button class="btn btn-sm btn-navy-bright mb-1 me-1 px-3" onclick="kyChotCaNhan('${hs.ma_hs}')">Ký</button>`;
                }
            }

            let statusLenLop = (hs.duoc_len_lop == 1) 
                ? `<span class="fw-bold small d-block" style="color: var(--navy-bright);">Được lên lớp</span>` 
                : `<span class="text-muted fw-semibold small d-block">Chưa xét/Ở lại</span>`;

            let ngaySinhStr = hs.ngay_sinh ? new Date(hs.ngay_sinh).toLocaleDateString('vi-VN') : '---';

            tr.innerHTML = `
                <td class="fw-bold text-muted">${idx + 1}</td>
                <td class="fw-bold" style="color: inherit;">${hs.ma_hs}</td>
                <td class="fw-semibold student-name text-start" style="color: inherit;">${hs.ho} ${hs.ten}</td>
                <td class="small text-muted">${ngaySinhStr}</td>
                <td>${trangThaiText}${statusLenLop}</td>
                <td class="text-center">${btnAction}</td>
            `;
            tbody.appendChild(tr);
        });
    }

    window.kyChotCaNhan = function(maHs) {
        if(confirm(`Xác nhận ký chốt học bạ cho học sinh ${maHs}?`)) {
            hideAlert();
            const formData = new FormData();
            formData.append('action', 'chot_hoc_ba_ca_nhan');
            formData.append('lopData', currentLop);
            formData.append('namHoc', namHoc);
            formData.append('ma_hs', maHs);

            fetch('ajax_transcript.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    showAlert('success', res.message, 4000);
                    loadDanhSachHocBa();
                } else {
                    showAlert('danger', res.message);
                }
            })
            .catch(err => {
                showAlert('danger', "Lỗi kết nối máy chủ.");
            });
        }
    }
});