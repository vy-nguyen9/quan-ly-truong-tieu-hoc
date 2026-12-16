document.addEventListener("DOMContentLoaded", function() {
    const form = document.getElementById('leaveForm');
    const formCard = document.getElementById('formCard');
    const formTitle = document.getElementById('formTitle');
    const editModeBadge = document.getElementById('editModeBadge');
    const formAction = document.getElementById('formAction');
    const editMaDon = document.getElementById('editMaDon');

    const maLoaiNghi = document.getElementById('maLoaiNghi');
    const tuNgay = document.getElementById('tuNgay');
    const denNgay = document.getElementById('denNgay');
    const lyDo = document.getElementById('lyDo');

    const uploadBox = document.getElementById('uploadBox');
    const fileInput = document.getElementById('fileDinhKem');
    const fileNameDisplay = document.getElementById('fileNameDisplay');
    const currentFileNotice = document.getElementById('currentFileNotice');

    const btnSubmit = document.getElementById('btnSubmit');
    const btnReset = document.getElementById('btnReset');
    const btnCancelEdit = document.getElementById('btnCancelEdit');

    // Modal elements
    const detailModalEl = document.getElementById('leaveDetailModal');
    const detailModal = detailModalEl ? new bootstrap.Modal(detailModalEl) : null;
    const modalTenLoai = document.getElementById('modalTenLoai');
    const modalTrangThai = document.getElementById('modalTrangThai');
    const modalThoiGian = document.getElementById('modalThoiGian');
    const modalNgayGui = document.getElementById('modalNgayGui');
    const modalLyDo = document.getElementById('modalLyDo');
    const modalFileGroup = document.getElementById('modalFileGroup');
    const modalFileLink = document.getElementById('modalFileLink');
    const modalPendingActions = document.getElementById('modalPendingActions');
    const modalBtnEdit = document.getElementById('modalBtnEdit');
    const modalBtnDelete = document.getElementById('modalBtnDelete');

    let selectedLeaveData = null;

    // ---------------------------------------------------------
    // HÀM HỖ TRỢ NGÀY THÁNG, NĂM HỌC HIỆN TẠI & KIỂM TRA TRÙNG PHẠM VI NGHỈ
    // ---------------------------------------------------------
    const todayStr = tuNgay.dataset.today || new Date().toLocaleDateString('en-CA');
    const defaultMinStart = tuNgay.dataset.defaultMin || todayStr;
    const nhStartStr = tuNgay.dataset.nhStart || '';
    const nhEndStr = tuNgay.dataset.nhEnd || '';

    function formatDateVN(isoDate) {
        if (!isoDate || !isoDate.includes('-')) return isoDate || '';
        const [y, m, d] = isoDate.split('-');
        return `${d}/${m}/${y}`;
    }

    function addDaysISO(isoDate, days) {
        const [y, m, d] = isoDate.split('-').map(Number);
        const dt = new Date(y, m - 1, d + days);
        const yy = dt.getFullYear();
        const mm = String(dt.getMonth() + 1).padStart(2, '0');
        const dd = String(dt.getDate()).padStart(2, '0');
        return `${yy}-${mm}-${dd}`;
    }

    // Lấy danh sách các đơn đã duyệt / chờ duyệt từ DOM để kiểm tra trùng ngay lập tức
    const rows = Array.from(document.querySelectorAll('.leave-clickable-row'));

    function computeMinStartDate(excludeMaDon = '') {
        let baseMin = todayStr;
        if (nhStartStr && nhStartStr > baseMin) {
            baseMin = nhStartStr;
        }

        let maxEnd = null;
        rows.forEach(r => {
            if (excludeMaDon && r.dataset.madon === excludeMaDon) return;
            const status = (r.dataset.status || '').trim();
            const end = r.dataset.denngay || '';
            if ((status === 'da duyet' || status === 'cho duyet') && end >= todayStr) {
                if (!maxEnd || end > maxEnd) {
                    maxEnd = end;
                }
            }
        });

        const nextAfterActive = maxEnd ? addDaysISO(maxEnd, 1) : baseMin;
        return nextAfterActive > baseMin ? nextAfterActive : baseMin;
    }

    function findConflictingLeave(startStr, endStr, excludeMaDon = '') {
        for (const r of rows) {
            if (excludeMaDon && r.dataset.madon === excludeMaDon) continue;
            const status = (r.dataset.status || '').trim();
            if (status !== 'da duyet' && status !== 'cho duyet') continue;

            const rStart = r.dataset.tungay || '';
            const rEnd = r.dataset.denngay || '';
            // Giao nhau nếu: rStart <= endStr && rEnd >= startStr
            if (rStart <= endStr && rEnd >= startStr) {
                return {
                    status,
                    thoiGianText: r.dataset.thoigiantext || `${formatDateVN(rStart)} - ${formatDateVN(rEnd)}`
                };
            }
        }
        return null;
    }

    function syncDateConstraints() {
        const minStart = tuNgay.min || defaultMinStart;
        if (tuNgay.value && tuNgay.value < minStart) {
            tuNgay.value = minStart;
        }
        if (nhEndStr && tuNgay.value && tuNgay.value > nhEndStr) {
            tuNgay.value = nhEndStr;
        }

        const effectiveMinEnd = tuNgay.value ? tuNgay.value : minStart;
        denNgay.min = effectiveMinEnd;
        if (nhEndStr) {
            denNgay.max = nhEndStr;
        }

        if (denNgay.value && denNgay.value < effectiveMinEnd) {
            denNgay.value = effectiveMinEnd;
        }
        if (nhEndStr && denNgay.value && denNgay.value > nhEndStr) {
            denNgay.value = nhEndStr;
        }
    }

    tuNgay.min = defaultMinStart;
    denNgay.min = defaultMinStart;
    if (nhEndStr) {
        tuNgay.max = nhEndStr;
        denNgay.max = nhEndStr;
    }

    tuNgay.addEventListener('change', syncDateConstraints);
    denNgay.addEventListener('change', function() {
        const minEnd = denNgay.min || tuNgay.value || tuNgay.min || defaultMinStart;
        if (this.value && this.value < minEnd) {
            this.value = minEnd;
        }
        if (nhEndStr && this.value && this.value > nhEndStr) {
            this.value = nhEndStr;
        }
    });

    // ---------------------------------------------------------
    // PHÂN TRANG BẢNG LỊCH SỬ (ĐỒNG BỘ MẪU HỆ THỐNG)
    // ---------------------------------------------------------
    const paginationControls = document.getElementById('paginationControls');
    const pageSizeSelect = document.getElementById('pageSizeSelect');

    let currentPage = 1;
    let pageSize = pageSizeSelect ? parseInt(pageSizeSelect.value, 10) : 10;

    function renderPagination() {
        const totalItems = rows.length;
        if (!paginationControls) return;

        if (totalItems === 0) {
            paginationControls.innerHTML = '';
            return;
        }

        const totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
        if (currentPage > totalPages) currentPage = totalPages;

        const startIdx = (currentPage - 1) * pageSize;
        const endIdx = startIdx + pageSize;

        rows.forEach((row, index) => {
            if (index >= startIdx && index < endIdx) {
                row.style.display = '';
                const sttCell = row.querySelector('.row-stt');
                if (sttCell) sttCell.textContent = index + 1;
            } else {
                row.style.display = 'none';
            }
        });

        let html = '';

        html += `<button type="button" class="page-nav-btn" data-page="${currentPage - 1}" ${currentPage === 1 ? 'disabled' : ''} aria-label="Trang trước">
                    <i class="fa-solid fa-chevron-left fa-xs"></i>
                 </button>`;

        const pagesToShow = [];
        for (let p = 1; p <= totalPages; p++) {
            if (p === 1 || p === totalPages || (p >= currentPage - 1 && p <= currentPage + 1)) {
                pagesToShow.push(p);
            } else if (pagesToShow[pagesToShow.length - 1] !== '...') {
                pagesToShow.push('...');
            }
        }

        pagesToShow.forEach(p => {
            if (p === '...') {
                html += `<span class="px-1 text-secondary small">...</span>`;
            } else {
                html += `<button type="button" class="page-nav-btn ${p === currentPage ? 'active' : ''}" data-page="${p}">${p}</button>`;
            }
        });

        html += `<button type="button" class="page-nav-btn" data-page="${currentPage + 1}" ${currentPage === totalPages ? 'disabled' : ''} aria-label="Trang sau">
                    <i class="fa-solid fa-chevron-right fa-xs"></i>
                 </button>`;

        paginationControls.innerHTML = html;

        paginationControls.querySelectorAll('.page-nav-btn[data-page]').forEach(btn => {
            btn.addEventListener('click', function() {
                if (this.disabled) return;
                const targetPage = parseInt(this.dataset.page, 10);
                if (!isNaN(targetPage) && targetPage >= 1 && targetPage <= totalPages) {
                    currentPage = targetPage;
                    renderPagination();
                }
            });
        });
    }

    if (pageSizeSelect) {
        pageSizeSelect.addEventListener('change', function() {
            pageSize = parseInt(this.value, 10) || 10;
            currentPage = 1;
            renderPagination();
        });
    }

    renderPagination();

    // ---------------------------------------------------------
    // XỬ LÝ FORM TẠO / CẬP NHẬT ĐƠN
    // ---------------------------------------------------------
    function resetToCreateMode() {
        form.reset();
        formAction.value = 'create';
        editMaDon.value = '';

        const minStart = computeMinStartDate('');
        tuNgay.min = minStart;
        denNgay.min = minStart;
        if (nhEndStr) {
            tuNgay.max = nhEndStr;
            denNgay.max = nhEndStr;
        }

        formCard.classList.remove('card-editing');
        editModeBadge.classList.add('d-none');
        btnCancelEdit.classList.add('d-none');
        btnReset.classList.remove('d-none');

        formTitle.innerHTML = 'Tạo đơn xin nghỉ phép';
        btnSubmit.innerHTML = 'Gửi đơn xin nghỉ';

        fileNameDisplay.classList.add('d-none');
        fileNameDisplay.innerHTML = '';
        currentFileNotice.classList.add('d-none');
        currentFileNotice.innerHTML = '';
    }

    btnReset.addEventListener('click', function() {
        fileNameDisplay.classList.add('d-none');
        fileNameDisplay.innerHTML = '';
        const minStart = computeMinStartDate('');
        tuNgay.min = minStart;
        denNgay.min = minStart;
        if (nhEndStr) {
            tuNgay.max = nhEndStr;
            denNgay.max = nhEndStr;
        }
    });

    btnCancelEdit.addEventListener('click', function() {
        resetToCreateMode();
    });

    uploadBox.addEventListener('click', () => fileInput.click());

    fileInput.addEventListener('change', function() {
        if (this.files && this.files.length > 0) {
            const file = this.files[0];
            if (file.size > 5 * 1024 * 1024) {
                alert("Kích thước file vượt quá 5MB. Vui lòng chọn file khác.");
                this.value = "";
                fileNameDisplay.classList.add('d-none');
            } else {
                fileNameDisplay.innerHTML = `<i class="fa-solid fa-check"></i> Đã chọn tệp mới: ${file.name}`;
                fileNameDisplay.classList.remove('d-none');
            }
        }
    });

    // Click vào từng dòng trong bảng lịch sử để mở Modal chi tiết
    rows.forEach(row => {
        row.addEventListener('click', function() {
            selectedLeaveData = {
                maDon: this.dataset.madon,
                loai: this.dataset.loai,
                tenLoai: this.dataset.tenloai,
                start: this.dataset.tungay,
                end: this.dataset.denngay,
                thoiGianText: this.dataset.thoigiantext,
                ngayGui: this.dataset.ngaygui,
                reason: this.dataset.lydo,
                existingFile: this.dataset.file,
                status: this.dataset.status
            };

            modalTenLoai.textContent = selectedLeaveData.tenLoai;
            modalThoiGian.textContent = selectedLeaveData.thoiGianText;
            modalNgayGui.textContent = selectedLeaveData.ngayGui;
            modalLyDo.textContent = selectedLeaveData.reason ? selectedLeaveData.reason : 'Không có';

            if (selectedLeaveData.status === 'cho duyet') {
                modalTrangThai.innerHTML = '<span class="status-text-pending">Chờ duyệt</span>';
                modalPendingActions.classList.remove('d-none');
                if (modalBtnDelete) modalBtnDelete.classList.remove('d-none');
                if (modalBtnEdit) modalBtnEdit.classList.remove('d-none');
            } else if (selectedLeaveData.status === 'da duyet') {
                modalTrangThai.innerHTML = '<span class="status-text-approved">Đã duyệt</span>';
                modalPendingActions.classList.add('d-none');
            } else {
                // Trạng thái 'tu choi': cho phép Xóa đơn, ẩn nút Chỉnh sửa
                modalTrangThai.innerHTML = '<span class="status-text-rejected">Từ chối</span>';
                modalPendingActions.classList.remove('d-none');
                if (modalBtnDelete) modalBtnDelete.classList.remove('d-none');
                if (modalBtnEdit) modalBtnEdit.classList.add('d-none');
            }

            if (selectedLeaveData.existingFile) {
                modalFileLink.href = selectedLeaveData.existingFile;
                modalFileGroup.classList.remove('d-none');
            } else {
                modalFileGroup.classList.add('d-none');
            }

            if (detailModal) {
                detailModal.show();
            }
        });
    });

    // Nút Chỉnh sửa trong Modal -> Nạp dữ liệu lên Form
    if (modalBtnEdit) {
        modalBtnEdit.addEventListener('click', function() {
            if (!selectedLeaveData) return;

            if (detailModal) {
                detailModal.hide();
            }

            formAction.value = 'update';
            editMaDon.value = selectedLeaveData.maDon;

            const minStartForEdit = computeMinStartDate(selectedLeaveData.maDon);
            tuNgay.min = minStartForEdit;
            if (nhEndStr) {
                tuNgay.max = nhEndStr;
                denNgay.max = nhEndStr;
            }

            maLoaiNghi.value = selectedLeaveData.loai;
            tuNgay.value = selectedLeaveData.start;
            denNgay.min = selectedLeaveData.start || minStartForEdit;
            denNgay.value = selectedLeaveData.end;
            lyDo.value = selectedLeaveData.reason;

            fileInput.value = '';
            fileNameDisplay.classList.add('d-none');
            if (selectedLeaveData.existingFile) {
                const fileName = selectedLeaveData.existingFile.split('/').pop();
                currentFileNotice.innerHTML = `<i class="fa-solid fa-paperclip"></i> Đang giữ tệp cũ: ${fileName} (Chọn tệp mới nếu muốn thay thế)`;
                currentFileNotice.classList.remove('d-none');
            } else {
                currentFileNotice.classList.add('d-none');
            }

            formCard.classList.add('card-editing');
            editModeBadge.classList.remove('d-none');
            btnCancelEdit.classList.remove('d-none');
            btnReset.classList.add('d-none');

            formTitle.innerHTML = `<i class="fa-solid fa-pen-to-square me-2 text-navy-bright"></i>Cập nhật đơn xin nghỉ`;
            btnSubmit.innerHTML = '<i class="fa-solid fa-floppy-disk me-1"></i>Lưu thay đổi';

            formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    // Nút Xóa đơn trong Modal
    if (modalBtnDelete) {
        modalBtnDelete.addEventListener('click', function() {
            if (!selectedLeaveData) return;

            if (!confirm('Bạn có chắc chắn muốn xóa đơn xin nghỉ này không? Hành động này không thể hoàn tác.')) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('ma_don', selectedLeaveData.maDon);

            fetch('ajax_leave_request.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                alert(res.message);
                if (res.status === 'success') {
                    window.location.reload();
                }
            })
            .catch(err => {
                console.error(err);
                alert("Đã xảy ra lỗi kết nối. Vui lòng thử lại.");
            });
        });
    }

    // Submit Form (Tạo mới hoặc Cập nhật)
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        if (tuNgay.value < todayStr) {
            alert(`Ngày bắt đầu nghỉ phải từ hôm nay (${formatDateVN(todayStr)}) trở về sau!`);
            return;
        }

        if (denNgay.value < tuNgay.value) {
            alert("Đến ngày phải lớn hơn hoặc bằng ngày bắt đầu nghỉ!");
            return;
        }

        // BỔ SUNG: Kiểm tra phạm vi năm học hiện tại trước khi gửi
        if ((nhStartStr && (tuNgay.value < nhStartStr || denNgay.value < nhStartStr)) ||
            (nhEndStr && (tuNgay.value > nhEndStr || denNgay.value > nhEndStr))) {
            alert(`Thời gian nghỉ chỉ được phép chọn trong phạm vi năm học hiện tại (${formatDateVN(nhStartStr)} - ${formatDateVN(nhEndStr)})!`);
            return;
        }

        const excludeId = (formAction.value === 'update') ? editMaDon.value : '';
        const conflict = findConflictingLeave(tuNgay.value, denNgay.value, excludeId);
        if (conflict) {
            const label = (conflict.status === 'da duyet') ? 'đã được duyệt' : 'đang chờ duyệt';
            alert(`Không thể gửi đơn! Khoảng thời gian bạn chọn bị trùng với đơn ${label} (${conflict.thoiGianText}) của bạn.`);
            return;
        }

        const formData = new FormData(form);
        const originalBtnText = btnSubmit.innerHTML;
        btnSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang xử lý...';
        btnSubmit.disabled = true;

        fetch('ajax_leave_request.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(res => {
            alert(res.message);
            if (res.status === 'success') {
                window.location.reload();
            } else {
                btnSubmit.innerHTML = originalBtnText;
                btnSubmit.disabled = false;
            }
        })
        .catch(err => {
            console.error(err);
            alert("Đã xảy ra lỗi kết nối. Vui lòng thử lại.");
            btnSubmit.innerHTML = originalBtnText;
            btnSubmit.disabled = false;
        });
    });
});