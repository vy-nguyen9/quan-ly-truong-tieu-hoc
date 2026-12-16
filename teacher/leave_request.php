<?php
session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Kiểm tra quyền truy cập (GV hoặc BGH) đồng bộ với hệ thống
if (!isset($_SESSION['role']) || !in_array(strtoupper($_SESSION['role']), ['GV', 'BGH'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';
mysqli_query($conn, "SET time_zone = '+07:00'");

$ma_gv = $_SESSION['user_id'];

// 1. Lấy danh sách loại nghỉ phép
$ds_loai_nghi = [];
$res_loai = mysqli_query($conn, "SELECT * FROM loai_nghi_phep ORDER BY ma_loai_nghi_phep ASC");
if ($res_loai) {
    while ($row = mysqli_fetch_assoc($res_loai)) {
        $ds_loai_nghi[] = $row;
    }
}

// 2. Lấy lịch sử đơn xin nghỉ của giáo viên hiện tại
$ds_don = [];
$sql_don = "SELECT d.*, l.loai_nghi_phep, l.tru_phep_nam 
            FROM don_xin_nghi d 
            LEFT JOIN loai_nghi_phep l ON d.ma_loai_nghi_phep = l.ma_loai_nghi_phep 
            WHERE d.ma_can_bo = ? 
            ORDER BY d.ngay_tao DESC";
$stmt_don = mysqli_prepare($conn, $sql_don);
mysqli_stmt_bind_param($stmt_don, "s", $ma_gv);
mysqli_stmt_execute($stmt_don);
$res_don = mysqli_stmt_get_result($stmt_don);
if ($res_don) {
    while ($row = mysqli_fetch_assoc($res_don)) {
        $ds_don[] = $row;
    }
}

// 3. Tính 3 chỉ số nghỉ phép năm (Tổng phép năm / Đã nghỉ / Còn lại)
$tong_ngay_phep = 12;
$so_ngay_da_nghi = 0;
$nam_hien_tai = date('Y');

foreach ($ds_don as $don) {
    $tt = strtolower(trim($don['trang_thai']));
    $tru_phep = isset($don['tru_phep_nam']) ? (int)$don['tru_phep_nam'] : 1;

    if ($tt === 'da duyet' && $tru_phep === 1 && date('Y', strtotime($don['tu_ngay'])) === $nam_hien_tai) {
        $start_ts = strtotime($don['tu_ngay']);
        $end_ts = strtotime($don['den_ngay']);
        if ($end_ts >= $start_ts) {
            $so_ngay_da_nghi += (int)floor(($end_ts - $start_ts) / 86400) + 1;
        }
    }
}
$so_ngay_con_lai = max(0, $tong_ngay_phep - $so_ngay_da_nghi);

// 4. Lấy mốc thời gian của năm học hiện tại và tính giới hạn min/max trên lịch
$today_str = date('Y-m-d');
$nh_start_date = '';
$nh_end_date = '';

$sql_nh = "SELECT ma_nam, ngay_bat_dau, ngay_ket_thuc 
           FROM nam_hoc 
           WHERE CURDATE() BETWEEN ngay_bat_dau AND ngay_ket_thuc 
           LIMIT 1";
$res_nh = mysqli_query($conn, $sql_nh);
$nam_hoc_ht = ($res_nh) ? mysqli_fetch_assoc($res_nh) : null;

if (!$nam_hoc_ht) {
    $res_nh_fb = mysqli_query($conn, "SELECT ma_nam, ngay_bat_dau, ngay_ket_thuc FROM nam_hoc ORDER BY ngay_bat_dau DESC LIMIT 1");
    $nam_hoc_ht = ($res_nh_fb) ? mysqli_fetch_assoc($res_nh_fb) : null;
}

if ($nam_hoc_ht) {
    $nh_start_date = $nam_hoc_ht['ngay_bat_dau'];
    $nh_end_date = $nam_hoc_ht['ngay_ket_thuc'];
}

$min_start_date = $today_str;
if ($nh_start_date !== '' && $nh_start_date > $min_start_date) {
    $min_start_date = $nh_start_date;
}

$max_active_end = null;
foreach ($ds_don as $don) {
    $tt = strtolower(trim($don['trang_thai']));
    if (in_array($tt, ['da duyet', 'cho duyet']) && $don['den_ngay'] >= $today_str) {
        if ($max_active_end === null || $don['den_ngay'] > $max_active_end) {
            $max_active_end = $don['den_ngay'];
        }
    }
}

if ($max_active_end !== null) {
    $next_after_active = date('Y-m-d', strtotime($max_active_end . ' +1 day'));
    if ($next_after_active > $min_start_date) {
        $min_start_date = $next_after_active;
    }
}
?>

<?php include '../includes/header.php'; ?>

<link rel="stylesheet" href="../assets/css/leave_request.css?v=<?= time() ?>">

<div class="container-fluid py-4 bg-slate-50">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0 text-navy-dark">Xin nghỉ phép</h4>
    </div>

    <!-- 3 THẺ CHỈ SỐ NGHỈ PHÉP NĂM (ĐỒNG BỘ KPI DASHBOARD) -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card rounded-4 h-100 kpi-box kpi-primary">
                <div class="card-body p-4">
                    <span class="kpi-title d-block mb-2">Tổng ngày nghỉ phép năm</span>
                    <h2 class="fw-bold kpi-value mb-0">
                        <?= $tong_ngay_phep ?> <span class="fs-6 fw-normal kpi-unit">ngày</span>
                    </h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card rounded-4 h-100 kpi-box kpi-secondary">
                <div class="card-body p-4">
                    <span class="kpi-title d-block mb-2">Đã nghỉ</span>
                    <h2 class="fw-bold kpi-value mb-0">
                        <?= $so_ngay_da_nghi ?> <span class="fs-6 fw-normal kpi-unit">ngày</span>
                    </h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card rounded-4 h-100 kpi-box kpi-accent">
                <div class="card-body p-4">
                    <span class="kpi-title d-block mb-2">Còn lại</span>
                    <h2 class="fw-bold kpi-value mb-0">
                        <?= $so_ngay_con_lai ?> <span class="fs-6 fw-normal kpi-unit">ngày</span>
                    </h2>
                </div>
            </div>
        </div>
    </div>

    <!-- FORM TẠO / CẬP NHẬT ĐƠN XIN NGHỈ -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden main-card mb-4" id="formCard">
        <div class="card-header bg-light border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-navy-dark" id="formTitle">
                Tạo đơn xin nghỉ phép
            </h5>
            <span class="badge badge-editing px-3 py-1 rounded-pill d-none" id="editModeBadge">
                Đang chỉnh sửa đơn
            </span>
        </div>
        <div class="card-body p-4">
            <form id="leaveForm" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="ma_don" id="editMaDon" value="">

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-uppercase small text-secondary">
                            Loại nghỉ phép <span class="text-danger">*</span>
                        </label>
                        <select class="form-select shadow-none custom-input" id="maLoaiNghi" name="ma_loai_nghi_phep" required>
                            <option value="" disabled selected>-- Chọn loại nghỉ phép --</option>
                            <?php foreach($ds_loai_nghi as $loai): ?>
                                <option value="<?= htmlspecialchars($loai['ma_loai_nghi_phep']) ?>" 
                                        data-truphep="<?= $loai['tru_phep_nam'] ?>">
                                    <?= htmlspecialchars($loai['loai_nghi_phep']) ?>
                                    <?= $loai['tru_phep_nam'] == 0 ? ' (Không trừ phép năm)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-uppercase small text-secondary">
                            Từ ngày <span class="text-danger">*</span>
                        </label>
                        <input type="date"
                               class="form-control shadow-none custom-input"
                               id="tuNgay"
                               name="tuNgay"
                               min="<?= htmlspecialchars($min_start_date) ?>"
                               <?= $nh_end_date !== '' ? 'max="' . htmlspecialchars($nh_end_date) . '"' : '' ?>
                               data-today="<?= htmlspecialchars($today_str) ?>"
                               data-default-min="<?= htmlspecialchars($min_start_date) ?>"
                               data-nh-start="<?= htmlspecialchars($nh_start_date) ?>"
                               data-nh-end="<?= htmlspecialchars($nh_end_date) ?>"
                               required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-uppercase small text-secondary">
                            Đến ngày <span class="text-danger">*</span>
                        </label>
                        <input type="date"
                               class="form-control shadow-none custom-input"
                               id="denNgay"
                               name="denNgay"
                               min="<?= htmlspecialchars($min_start_date) ?>"
                               <?= $nh_end_date !== '' ? 'max="' . htmlspecialchars($nh_end_date) . '"' : '' ?>
                               required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold text-uppercase small text-secondary">
                        Lý do cụ thể
                    </label>
                    <textarea class="form-control shadow-none custom-input" id="lyDo" name="lyDo" rows="3" 
                              placeholder="Nhập lý do xin nghỉ nếu cần thiết..."></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold text-uppercase small text-secondary">
                        Tài liệu / Minh chứng đính kèm
                    </label>
                    <div class="upload-box text-center p-3 rounded-3" id="uploadBox">
                        <i class="fa-solid fa-cloud-arrow-up fs-3 text-navy-bright mb-2"></i>
                        <p class="mb-1 small text-secondary">Nhấn vào đây để chọn tệp đính kèm (Ảnh, PDF, Word - Tối đa 5MB)</p>
                        <input type="file" class="d-none" id="fileDinhKem" name="fileDinhKem" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                        <div id="fileNameDisplay" class="small text-success fw-semibold mt-1 d-none"></div>
                        <div id="currentFileNotice" class="small text-navy-bright fw-semibold mt-1 d-none"></div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn custom-btn-outline px-4 d-none" id="btnCancelEdit">
                        Hủy sửa
                    </button>
                    <button type="reset" class="btn custom-btn-outline px-4" id="btnReset">
                        Làm mới
                    </button>
                    <button type="submit" class="btn btn-navy-bright px-4 fw-semibold shadow-sm" id="btnSubmit">
                        Gửi đơn xin nghỉ
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- DANH SÁCH LỊCH SỬ ĐƠN XIN NGHỈ (ĐỒNG BỘ BẢNG HỆ THỐNG) -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden main-card">
        <div class="card-header bg-light border-bottom py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 fw-bold text-navy-dark">
                Lịch sử đơn xin nghỉ của bạn
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive custom-scrollbar">
                <table class="brand-grid-table" id="leaveHistoryTable">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 65px;">STT</th>
                            <th style="width: 24%;">Loại nghỉ phép</th>
                            <th class="text-center" style="width: 22%;">Thời gian nghỉ</th>
                            <th>Lý do & Ghi chú</th>
                            <th class="text-center" style="width: 15%;">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody id="leaveHistoryBody">
                        <?php if (empty($ds_don)): ?>
                            <tr id="emptyRow">
                                <td colspan="5" class="text-center py-4 text-muted">
                                    Bạn chưa có đơn xin nghỉ phép nào.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php 
                            $stt = 1;
                            foreach ($ds_don as $don): 
                                $trang_thai = strtolower(trim($don['trang_thai']));
                                $raw_ly_do = trim($don['ly_do'] ?? '');

                                $tu_ngay_fmt = date('d/m/Y', strtotime($don['tu_ngay']));
                                $den_ngay_fmt = date('d/m/Y', strtotime($don['den_ngay']));
                                $thoi_gian_text = ($tu_ngay_fmt === $den_ngay_fmt) 
                                    ? $tu_ngay_fmt 
                                    : ($tu_ngay_fmt . ' - ' . $den_ngay_fmt);
                                $ngay_gui_fmt = date('d/m/Y H:i', strtotime($don['ngay_tao']));
                                $ten_loai_nghi = $don['loai_nghi_phep'] ?? $don['ma_loai_nghi_phep'];
                            ?>
                            <tr class="leave-clickable-row"
                                id="row-<?= htmlspecialchars($don['ma_don']) ?>"
                                data-madon="<?= htmlspecialchars($don['ma_don']) ?>"
                                data-loai="<?= htmlspecialchars($don['ma_loai_nghi_phep']) ?>"
                                data-tenloai="<?= htmlspecialchars($ten_loai_nghi) ?>"
                                data-tungay="<?= htmlspecialchars($don['tu_ngay']) ?>"
                                data-denngay="<?= htmlspecialchars($don['den_ngay']) ?>"
                                data-thoigiantext="<?= htmlspecialchars($thoi_gian_text) ?>"
                                data-ngaygui="<?= htmlspecialchars($ngay_gui_fmt) ?>"
                                data-lydo="<?= htmlspecialchars($raw_ly_do) ?>"
                                data-file="<?= htmlspecialchars($don['tai_lieu_dinh_kem'] ?? '') ?>"
                                data-status="<?= htmlspecialchars($trang_thai) ?>">
                                <td class="text-center text-secondary fw-medium row-stt"><?= $stt++ ?></td>
                                <td>
                                    <span class="fw-bold text-navy-dark">
                                        <?= htmlspecialchars($ten_loai_nghi) ?>
                                    </span>
                                </td>
                                <td class="text-center fw-semibold text-body">
                                    <?= $thoi_gian_text ?>
                                </td>
                                <td>
                                    <?php if ($raw_ly_do !== ''): ?>
                                        <div class="text-body"><?= nl2br(htmlspecialchars($raw_ly_do)) ?></div>
                                    <?php else: ?>
                                        <span class="text-secondary fst-italic">Không có</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($trang_thai === 'cho duyet'): ?>
                                        <span class="status-text-pending">Chờ duyệt</span>
                                    <?php elseif ($trang_thai === 'da duyet'): ?>
                                        <span class="status-text-approved">Đã duyệt</span>
                                    <?php else: ?>
                                        <span class="status-text-rejected">Từ chối</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- FOOTER PHÂN TRANG ĐỒNG BỘ MẪU HỆ THỐNG -->
        <div class="card-footer bg-white border-top py-3 px-4 d-flex justify-content-end align-items-center gap-3 flex-wrap">
            <span class="small text-secondary fw-semibold" id="totalItemsText">
                Tổng số <?= count($ds_don) ?> mục
            </span>

            <div class="d-flex align-items-center gap-1" id="paginationControls"></div>

            <select class="form-select form-select-sm shadow-none pagination-size-select" id="pageSizeSelect" aria-label="Số mục mỗi trang">
                <option value="5">5</option>
                <option value="10" selected>10</option>
                <option value="20">20</option>
                <option value="50">50</option>
            </select>
        </div>
    </div>
</div>

<!-- MODAL XEM CHI TIẾT / SỬA / XÓA ĐƠN XIN NGHỈ -->
<div class="modal fade" id="leaveDetailModal" tabindex="-1" aria-labelledby="leaveDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-navy-dark" id="leaveDetailModalLabel">
                    Chi tiết đơn xin nghỉ
                </h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <div class="detail-label">Loại nghỉ phép</div>
                        <div class="detail-value fw-bold text-navy-dark" id="modalTenLoai"></div>
                    </div>
                    <div class="col-6">
                        <div class="detail-label">Trạng thái</div>
                        <div class="detail-value" id="modalTrangThai"></div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <div class="detail-label">Thời gian nghỉ</div>
                        <div class="detail-value" id="modalThoiGian"></div>
                    </div>
                    <div class="col-6">
                        <div class="detail-label">Thời điểm gửi đơn</div>
                        <div class="detail-value text-secondary" id="modalNgayGui"></div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="detail-label">Lý do xin nghỉ</div>
                    <div class="p-3 rounded-3 bg-light border detail-value" id="modalLyDo" style="white-space: pre-line;"></div>
                </div>

                <div id="modalFileGroup" class="d-none">
                    <div class="detail-label">Tài liệu / Minh chứng đính kèm</div>
                    <a href="#" target="_blank" id="modalFileLink" class="btn btn-sm custom-btn-outline mt-1">
                        <i class="fa-solid fa-paperclip me-1"></i>Mở xem tệp đính kèm
                    </a>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3 d-flex justify-content-between">
                <div id="modalPendingActions" class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-delete-brand px-3" id="modalBtnDelete">
                        Xóa đơn
                    </button>
                    <button type="button" class="btn btn-sm btn-navy-bright px-3" id="modalBtnEdit">
                        Chỉnh sửa đơn
                    </button>
                </div>
                <button type="button" class="btn btn-sm custom-btn-outline px-3 ms-auto" data-bs-dismiss="modal">
                    Đóng
                </button>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
<script src="../assets/js/leave_request.js?v=<?= time() ?>"></script>