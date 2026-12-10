document.addEventListener("DOMContentLoaded", function() {
    const form = document.getElementById('leaveForm');
    const maLoaiNghiSelect = document.getElementById('maLoaiNghi');
    const otherLeaveTypeGroup = document.getElementById('otherLeaveTypeGroup');
    const loaiNghiKhacInput = document.getElementById('loaiNghiKhac');
    
    const uploadBox = document.getElementById('uploadBox');
    const fileInput = document.getElementById('fileDinhKem');
    const fileNameDisplay = document.getElementById('fileNameDisplay');
    const btnSubmit = document.getElementById('btnSubmit');
    const btnReset = document.getElementById('btnReset');

    const tuNgay = document.getElementById('tuNgay');
    const denNgay = document.getElementById('denNgay');

    // Hiển thị ô nhập khi chọn loại nghỉ phép là "Khác" (dựa theo data-ten từ CSDL, không hardcode mã)
    maLoaiNghiSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const tenLoai = (selectedOption.getAttribute('data-ten') || '').trim();

        if (tenLoai === 'khác') {
            otherLeaveTypeGroup.classList.remove('d-none');
            loaiNghiKhacInput.setAttribute('required', 'required');
            loaiNghiKhacInput.focus();
        } else {
            otherLeaveTypeGroup.classList.add('d-none');
            loaiNghiKhacInput.removeAttribute('required');
            loaiNghiKhacInput.value = '';
        }
    });

    // Reset form
    btnReset.addEventListener('click', function() {
        otherLeaveTypeGroup.classList.add('d-none');
        loaiNghiKhacInput.removeAttribute('required');
        fileNameDisplay.classList.add('d-none');
        fileNameDisplay.innerHTML = '';
    });

    // UI Trigger cho File Upload
    uploadBox.addEventListener('click', () => fileInput.click());
    
    fileInput.addEventListener('change', function() {
        if (this.files && this.files.length > 0) {
            const file = this.files[0];
            if (file.size > 5 * 1024 * 1024) {
                alert("Kích thước file vượt quá 5MB. Vui lòng chọn file khác.");
                this.value = "";
                fileNameDisplay.classList.add('d-none');
            } else {
                fileNameDisplay.innerHTML = `<i class="fa-solid fa-check"></i> Đã chọn file: ${file.name}`;
                fileNameDisplay.classList.remove('d-none');
            }
        }
    });

    // Ràng buộc Ngày tháng
    tuNgay.addEventListener('change', function() {
        if (denNgay.value && this.value > denNgay.value) {
            denNgay.value = this.value;
        }
        denNgay.min = this.value;
    });

    // Xử lý gửi Form
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        if (tuNgay.value > denNgay.value) {
            alert("Ngày bắt đầu không được lớn hơn ngày kết thúc!");
            return;
        }

        // Lấy toàn bộ dữ liệu form (bao gồm cả fileDinhKem nếu có)
        const formData = new FormData(form);

        const originalBtnText = btnSubmit.innerHTML;
        btnSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang gửi...';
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