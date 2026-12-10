document.addEventListener('DOMContentLoaded', function () {
    const app = document.getElementById('studentListApp');
    const modalEl = document.getElementById('studentSummaryModal');
    if (!app || !modalEl) return;

    const namHoc = app.dataset.namHoc;
    const modal = new bootstrap.Modal(modalEl);
    const modalTitle = document.getElementById('summaryModalTitle');
    const modalBody = document.getElementById('summaryModalBody');
    const btnEditProfile = document.getElementById('btnModalEditProfile');

    // Bắt sự kiện click vào hàng học sinh (bỏ qua cột chứa nút Sửa hồ sơ)
    document.querySelectorAll('.student-clickable-row').forEach(row => {
        row.addEventListener('click', function (e) {
            if (e.target.closest('.no-row-trigger') || e.target.closest('a, button')) {
                return;
            }
            const maHs = this.dataset.maHs;
            if (maHs) {
                openStudentSummary(maHs);
            }
        });
    });

    async function openStudentSummary(maHs) {
        modalTitle.textContent = 'Hồ sơ học tập tổng hợp';
        modalBody.innerHTML = '<div class="text-center py-5 text-muted">Đang tải hồ sơ học sinh...</div>';
        btnEditProfile.href = `student_edit.php?id=${encodeURIComponent(maHs)}`;
        modal.show();

        try {
            const params = new URLSearchParams({ ma_hs: maHs, nam_hoc: namHoc });
            const res = await fetch(`get_student_summary.php?${params.toString()}`);
            const rawText = await res.text();

            let data;
            try {
                data = JSON.parse(rawText);
            } catch (e) {
                modalBody.innerHTML = `<div class="alert alert-danger mb-0"><strong>Lỗi phản hồi từ máy chủ (HTTP ${res.status}):</strong><pre class="small mt-2 mb-0">${escapeHtml(rawText.slice(0, 400))}</pre></div>`;
                return;
            }

            if (data.status !== 'success') {
                modalBody.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(data.message || 'Không thể tải dữ liệu')}</div>`;
                return;
            }

            modalTitle.textContent = `Hồ sơ tổng hợp: ${data.personal.ho_ten}`;
            modalBody.innerHTML = buildSummaryHtml(data);
        } catch (err) {
            modalBody.innerHTML = `<div class="alert alert-danger mb-0">Lỗi kết nối mạng: ${escapeHtml(err.message)}</div>`;
        }
    }

    function buildSummaryHtml(data) {
        const p = data.personal;
        const initials = p.ho_ten.split(' ').slice(-1)[0]?.charAt(0)?.toUpperCase() || 'H';
        const avatarHtml = p.anh_dai_dien
            ? `<img src="../${escapeHtml(p.anh_dai_dien)}" alt="Avatar" class="summary-avatar-circle">`
            : `<div class="summary-avatar-circle">${escapeHtml(initials)}</div>`;

        // 1. Khối thông tin cá nhân
        const personalHtml = `
            <div class="summary-profile-banner mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    ${avatarHtml}
                    <div>
                        <h5 class="fw-bold mb-1 text-white">${escapeHtml(p.ho_ten)}</h5>
                        <div class="small text-white text-opacity-75">
                            Mã HS: <strong>${escapeHtml(p.ma_hs)}</strong> &bull; Lớp <strong>${escapeHtml(p.ten_lop)}</strong> &bull; Năm học ${escapeHtml(namHoc)}
                        </div>
                    </div>
                </div>
                <div class="text-md-end small text-white text-opacity-90">
                    <div>Ngày sinh: <strong>${escapeHtml(p.ngay_sinh)}</strong> (${escapeHtml(p.gioi_tinh)})</div>
                    <div>SĐT Phụ huynh: <strong>${escapeHtml(p.sdt)}</strong></div>
                </div>
            </div>

            <div class="summary-section-block">
                <div class="summary-section-header">1. Thông tin cá nhân</div>
                <div class="p-3">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="info-grid-item d-flex justify-content-between"><span class="text-muted">Số định danh (CCCD):</span><span class="fw-semibold">${escapeHtml(p.so_cccd)}</span></div>
                            <div class="info-grid-item d-flex justify-content-between"><span class="text-muted">Dân tộc / Quốc tịch:</span><span class="fw-semibold">${escapeHtml(p.dan_toc)} / ${escapeHtml(p.quoc_tich)}</span></div>
                            <div class="info-grid-item d-flex justify-content-between"><span class="text-muted">Email liên hệ:</span><span class="fw-semibold">${escapeHtml(p.email)}</span></div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-grid-item d-flex justify-content-between"><span class="text-muted">Ngày vào lớp:</span><span class="fw-semibold">${escapeHtml(p.ngay_vao_lop)}</span></div>
                            <div class="info-grid-item d-flex justify-content-between"><span class="text-muted">Điểm trường:</span><span class="fw-semibold">${escapeHtml(p.diem_truong)}</span></div>
                            <div class="info-grid-item d-flex justify-content-between"><span class="text-muted">Địa chỉ thường trú:</span><span class="fw-semibold text-end">${escapeHtml(p.dia_chi)}</span></div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // 2. Kết quả học tập các môn
        let subjectRows = '<tr><td colspan="6" class="text-center py-3 text-muted">Chưa có dữ liệu đánh giá môn học.</td></tr>';
        if (data.subjects.length > 0) {
            subjectRows = data.subjects.map(s => {
                const hk1 = s.HK1 || { diem_gk: '-', diem_ck: '-', muc_ck: '-', nhan_xet: '' };
                const hk2 = s.HK2 || { diem_gk: '-', diem_ck: '-', muc_ck: '-', nhan_xet: '' };
                const note = hk2.nhan_xet || hk1.nhan_xet || '---';
                return `
                    <tr>
                        <td class="text-start fw-semibold text-navy-dark">${escapeHtml(s.ten_mon)}</td>
                        <td class="text-center">${escapeHtml(hk1.diem_ck)}</td>
                        <td class="text-center">${renderLevelBadge(hk1.muc_ck)}</td>
                        <td class="text-center">${escapeHtml(hk2.diem_ck)}</td>
                        <td class="text-center">${renderLevelBadge(hk2.muc_ck)}</td>
                        <td class="text-start small text-muted">${escapeHtml(note)}</td>
                    </tr>
                `;
            }).join('');
        }

        const subjectsHtml = `
            <div class="summary-section-block">
                <div class="summary-section-header">2. Kết quả học tập các môn</div>
                <div class="table-responsive">
                    <table class="table align-middle custom-sys-table mb-0">
                        <thead class="table-navy-custom">
                            <tr>
                                <th class="text-start" width="24%">Môn học</th>
                                <th class="text-center" width="12%">Điểm HK1</th>
                                <th class="text-center" width="12%">Mức HK1</th>
                                <th class="text-center" width="12%">Điểm HK2</th>
                                <th class="text-center" width="12%">Mức HK2</th>
                                <th class="text-start" width="28%">Nhận xét giáo viên</th>
                            </tr>
                        </thead>
                        <tbody>${subjectRows}</tbody>
                    </table>
                </div>
            </div>
        `;

        // 3. Đối chiếu kết quả qua các học kỳ
        const ts = data.term_summary;
        const termCompareHtml = `
            <div class="summary-section-block">
                <div class="summary-section-header">3. Tổng hợp kết quả qua các học kỳ</div>
                <div class="p-3">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="term-compare-box">
                                <div class="fw-bold text-navy-dark mb-2">Học kỳ 1</div>
                                <div class="d-flex justify-content-between small mb-1"><span>Điểm trung bình các môn:</span><strong>${escapeHtml(ts.HK1.diem_tb)}</strong></div>
                                <div class="d-flex justify-content-between small"><span>Số môn đạt mức (T / H / C):</span><strong>${ts.HK1.T} T &bull; ${ts.HK1.H} H &bull; ${ts.HK1.C} C</strong></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="term-compare-box">
                                <div class="fw-bold text-navy-dark mb-2">Học kỳ 2</div>
                                <div class="d-flex justify-content-between small mb-1"><span>Điểm trung bình các môn:</span><strong>${escapeHtml(ts.HK2.diem_tb)}</strong></div>
                                <div class="d-flex justify-content-between small"><span>Số môn đạt mức (T / H / C):</span><strong>${ts.HK2.T} T &bull; ${ts.HK2.H} H &bull; ${ts.HK2.C} C</strong></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // 4. Đánh giá Phẩm chất & Năng lực
        let pcnlRows = '<tr><td colspan="4" class="text-center py-3 text-muted">Chưa có dữ liệu đánh giá phẩm chất, năng lực.</td></tr>';
        if (data.pcnl.length > 0) {
            pcnlRows = data.pcnl.map(item => `
                <tr>
                    <td class="text-center fw-semibold">${escapeHtml(item.hoc_ky)}</td>
                    <td class="text-start fw-semibold text-navy-dark">${escapeHtml(item.ten_tc)}</td>
                    <td class="text-center">${renderLevelBadge(item.muc_dat)}</td>
                    <td class="text-start small text-muted">${escapeHtml(item.nhan_xet || '---')}</td>
                </tr>
            `).join('');
        }

        const pcnlHtml = `
            <div class="summary-section-block">
                <div class="summary-section-header">4. Đánh giá phẩm chất, năng lực</div>
                <div class="table-responsive">
                    <table class="table align-middle custom-sys-table mb-0">
                        <thead class="table-navy-custom">
                            <tr>
                                <th class="text-center" width="14%">Học kỳ</th>
                                <th class="text-start" width="32%">Phẩm chất / Năng lực</th>
                                <th class="text-center" width="16%">Mức đạt</th>
                                <th class="text-start" width="38%">Nhận xét</th>
                            </tr>
                        </thead>
                        <tbody>${pcnlRows}</tbody>
                    </table>
                </div>
            </div>
        `;

        // 5. Lịch sử điểm danh & nghỉ học
        const att = data.attendance;
        let attRows = '<tr><td colspan="3" class="text-center py-3 text-muted">Chưa có dữ liệu điểm danh.</td></tr>';
        if (att.lich_su.length > 0) {
            attRows = att.lich_su.map(d => `
                <tr>
                    <td class="text-center fw-semibold">${escapeHtml(d.ngay)}</td>
                    <td class="text-center">
                        <span class="level-pill ${d.is_absent ? 'pill-c' : 'pill-t'}">${escapeHtml(d.trang_thai)}</span>
                    </td>
                    <td class="text-start small text-muted">${escapeHtml(d.ghi_chu || '---')}</td>
                </tr>
            `).join('');
        }

        const attendanceHtml = `
            <div class="summary-section-block mb-0">
                <div class="summary-section-header d-flex justify-content-between align-items-center">
                    <span>5. Lịch sử điểm danh và nghỉ học</span>
                    <span class="small fw-semibold">
                        Tổng nghỉ: <strong class="text-danger">${att.tong_nghi}</strong> buổi (Có phép: ${att.co_phep} &bull; Không phép: ${att.khong_phep})
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle custom-sys-table mb-0">
                        <thead class="table-navy-custom">
                            <tr>
                                <th class="text-center" width="22%">Ngày</th>
                                <th class="text-center" width="28%">Trạng thái</th>
                                <th class="text-start" width="50%">Ghi chú / Lý do</th>
                            </tr>
                        </thead>
                        <tbody>${attRows}</tbody>
                    </table>
                </div>
            </div>
        `;

        return personalHtml + subjectsHtml + termCompareHtml + pcnlHtml + attendanceHtml;
    }

    function renderLevelBadge(val) {
        const up = String(val || '').toUpperCase().trim();
        if (up === 'T' || up.includes('TỐT')) return `<span class="level-pill pill-t">${escapeHtml(val)}</span>`;
        if (up === 'H' || up.includes('ĐẠT') || up.includes('HOÀN THÀNH')) return `<span class="level-pill pill-h">${escapeHtml(val)}</span>`;
        if (up === 'C' || up.includes('CHƯA')) return `<span class="level-pill pill-c">${escapeHtml(val)}</span>`;
        return `<span class="fw-semibold">${escapeHtml(val || '-')}</span>`;
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[m]);
    }
});