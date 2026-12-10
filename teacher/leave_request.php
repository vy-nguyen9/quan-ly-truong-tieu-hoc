<?php
session_start();
if (!isset($_SESSION['role']) || !in_array(strtoupper($_SESSION['role']), ['GV', 'BGH'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

$ma_gv = $_SESSION['user_id']; 

// 1. Thống kê số ngày nghỉ ĐƯỢC TÍNH VÀO PHÉP NĂM (tru_phep_nam = 1) trong năm hiện tại
$sql_stats = "
    SELECT SUM(DATEDIFF(d.den_ngay, d.tu_ngay) + 1) as total_days 
    FROM don_xin_nghi d
    LEFT JOIN loai_nghi_phep l ON d.ma_loai_nghi_phep = l.ma_loai_nghi_phep
    WHERE d.ma_can_bo = ? 
      AND d.trang_thai = 'da duyet' 
      AND YEAR(d.tu_ngay) = YEAR(CURDATE())
      AND (l.tru_phep_nam = 1 OR d.ma_loai_nghi_phep IS NULL)
";
$stmt_stats = mysqli_prepare($conn, $sql_stats);
mysqli_stmt_bind_param($stmt_stats, "s", $ma_gv);
mysqli_stmt_execute($stmt_stats);
$stats_result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_stats));

$tong_ngay_phep = 12; // Quỹ phép năm chuẩn
$da_nghi = $stats_result['total_days'] ? (int)$stats_result['total_days'] : 0;
$con_lai = $tong_ngay_phep - $da_nghi;

// 2. Lấy danh sách loại nghỉ phép động từ CSDL
$sql_loai_nghi = "SELECT ma_loai_nghi_phep, loai_nghi_phep, tru_phep_nam FROM loai_nghi_phep ORDER BY ma_loai_nghi_phep ASC";
$res_loai_nghi = mysqli_query($conn, $sql_loai_nghi);
$ds_loai_nghi = mysqli_fetch_all($res_loai_nghi, MYSQLI_ASSOC);

// 3. Lấy danh sách giáo viên khác cùng trường để đề xuất dạy thay
$sql_gv = "
    SELECT nd.ma_nguoi_dung, nd.ho, nd.ten 
    FROM can_bo cb
    JOIN nguoi_dung nd ON cb.ma_nguoi_dung = nd.ma_nguoi_dung
    WHERE cb.ma_nguoi_dung != ? 
      AND nd.ma_vai_tro IN ('GV', 'BGH')
      AND cb.ma_truong = (SELECT ma_truong FROM can_bo WHERE ma_nguoi_dung = ?)
    ORDER BY nd.ten, nd.ho
";
$stmt_gv = mysqli_prepare($conn, $sql_gv);
mysqli_stmt_bind_param($stmt_gv, "ss", $ma_gv, $ma_gv);
mysqli_stmt_execute($stmt_gv);
$ds_giao_vien = mysqli_fetch_all(mysqli_stmt_get_result($stmt_gv), MYSQLI_ASSOC);

// 4. Lấy lịch sử đơn xin nghỉ kèm thông tin loại nghỉ phép từ bảng loai_nghi_phep
$sql_history = "
    SELECT d.*, l.loai_nghi_phep AS ten_loai_db, l.tru_phep_nam 
    FROM don_xin_nghi d
    LEFT JOIN loai_nghi_phep l ON d.ma_loai_nghi_phep = l.ma_loai_nghi_phep
    WHERE d.ma_can_bo = ? 
    ORDER BY d.ngay_tao DESC
";
$stmt_history = mysqli_prepare($conn, $sql_history);
mysqli_stmt_bind_param($stmt_history, "s", $ma_gv);
mysqli_stmt_execute($stmt_history);
$history_list = mysqli_fetch_all(mysqli_stmt_get_result($stmt_history), MYSQLI_ASSOC);
?>

<?php include '../includes/header.php'; ?>
<link rel="stylesheet" href="../assets/css/leave_request.css">

<div class="container-fluid py-4 bg-slate-50">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0 text-navy-dark">Nghỉ phép</h4>
    </div>

    <!-- Thống kê -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 h-100 stat-card" style="border-left: 4px solid var(--navy-bright) !important;">
                <p class="text-muted fw-bold text-uppercase mb-1" style="font-size: 0.8rem;">Số ngày phép năm</p>
                <h3 class="fw-bold text-navy-dark mb-0"><?= $tong_ngay_phep ?> <span class="fs-6 text-muted fw-medium">ngày</span></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 h-100 stat-card" style="border-left: 4px solid var(--navy-medium) !important;">
                <p class="text-muted fw-bold text-uppercase mb-1" style="font-size: 0.8rem;">Đã nghỉ (Tính phép)</p>
                <h3 class="fw-bold text-navy-dark mb-0"><?= $da_nghi ?> <span class="fs-6 text-muted fw-medium">ngày</span></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 h-100 stat-card" style="border-left: 4px solid var(--navy-dark) !important;">
                <p class="text-muted fw-bold text-uppercase mb-1" style="font-size: 0.8rem;">Phép năm còn lại</p>
                <h3 class="fw-bold <?= $con_lai < 0 ? 'text-danger' : 'text-navy-dark' ?> mb-0"><?= $con_lai ?> <span class="fs-6 text-muted fw-medium">ngày</span></h3>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Cột trái: Form tạo đơn -->
        <div class="col-lg-7 col-xl-8">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden main-card">
                <div class="card-header bg-light border-bottom p-4">
                    <h5 class="fw-bold text-navy-dark mb-1">Tạo đơn xin nghỉ phép</h5>
                </div>
                <div class="card-body p-4">
                    <form id="leaveForm" enctype="multipart/form-data">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-uppercase small text-muted">Loại nghỉ phép <span class="text-danger">*</span></label>
                                <select class="form-select shadow-none custom-input" id="maLoaiNghi" name="ma_loai_nghi_phep" required>
                                    <option value="" disabled selected>-- Chọn loại nghỉ phép --</option>
                                    <?php foreach($ds_loai_nghi as $loai): ?>
                                        <option value="<?= htmlspecialchars($loai['ma_loai_nghi_phep']) ?>" 
                                                data-ten="<?= htmlspecialchars(mb_strtolower($loai['loai_nghi_phep'], 'UTF-8')) ?>"
                                                data-truphep="<?= $loai['tru_phep_nam'] ?>">
                                            <?= htmlspecialchars($loai['loai_nghi_phep']) ?>
                                            <?= $loai['tru_phep_nam'] == 0 ? ' (Không trừ phép năm)' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-uppercase small text-muted">Giáo viên dạy thay (Nếu có)</label>
                                <select class="form-select shadow-none custom-input" id="gvDayThay" name="gvDayThay">
                                    <option value="">-- Trống --</option>
                                    <?php foreach($ds_giao_vien as $gv): ?>
                                        <option value="<?= htmlspecialchars($gv['ho'] . ' ' . $gv['ten'] . ' (' . $gv['ma_nguoi_dung'] . ')') ?>">
                                            Cô/Thầy <?= htmlspecialchars($gv['ho'] . ' ' . $gv['ten']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Ô nhập loại nghỉ phép khác (Ẩn mặc định, hiện khi chọn "Khác") -->
                        <div class="mb-3 d-none" id="otherLeaveTypeGroup">
                            <label class="form-label fw-bold text-uppercase small text-muted">Nhập tên loại nghỉ phép khác <span class="text-danger">*</span></label>
                            <input type="text" class="form-control shadow-none custom-input" id="loaiNghiKhac" name="loai_nghi_khac" placeholder="Ví dụ: Nghỉ đi học nâng cao, Nghỉ việc gia đình đột xuất...">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-uppercase small text-muted">Từ ngày <span class="text-danger">*</span></label>
                                <input type="date" class="form-control shadow-none custom-input" id="tuNgay" name="tuNgay" min="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-uppercase small text-muted">Đến ngày <span class="text-danger">*</span></label>
                                <input type="date" class="form-control shadow-none custom-input" id="denNgay" name="denNgay" min="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-uppercase small text-muted">Lý do cụ thể <span class="text-danger">*</span></label>
                            <textarea class="form-control shadow-none custom-input" id="lyDo" name="lyDo" rows="3" placeholder="Trình bày lý do xin nghỉ phép..." required></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-uppercase small text-muted">Tài liệu đính kèm (Giấy khám bệnh, Giấy mời...)</label>
                            <div class="upload-box text-center p-4 rounded-3 border-2 border-dashed" id="uploadBox">
                                <i class="fa-solid fa-cloud-arrow-up fs-2 text-navy-bright mb-2"></i>
                                <p class="mb-1 fw-medium">Click để chọn file</p>
                                <p class="small text-muted mb-0">Định dạng hỗ trợ: PDF, JPG, PNG (Tối đa 5MB)</p>
                                <input type="file" id="fileDinhKem" name="fileDinhKem" class="d-none" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                            <div id="fileNameDisplay" class="text-success small mt-2 fw-bold d-none"></div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                            <button type="reset" class="btn btn-light border px-4 fw-bold text-secondary" id="btnReset">Hủy bỏ</button>
                            <button type="submit" class="btn btn-navy-dark px-4 fw-bold shadow-sm d-flex align-items-center gap-2" id="btnSubmit">
                                <i class="fa-regular fa-paper-plane"></i> Gửi Đơn Xin Phép
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Cột phải: Lịch sử -->
        <div class="col-lg-5 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden main-card h-100 d-flex flex-column">
                <div class="card-header bg-light border-bottom p-4 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-navy-dark mb-0">Lịch sử đơn từ</h6>
                    <span class="badge bg-navy-bright rounded-pill"><?= count($history_list) ?> đơn</span>
                </div>
                <div class="card-body p-3 overflow-y-auto custom-scrollbar" style="max-height: 600px;" id="historyList">
                    
                    <?php if(empty($history_list)): ?>
                        <div class="text-center text-muted p-4">
                            <p class="mb-0">Chưa có lịch sử xin nghỉ phép.</p>
                        </div>
                    <?php endif; ?>

                    <?php foreach($history_list as $don): 
                        $fullLyDo = $don['ly_do'];
                        $tenLoaiHienThi = $don['ten_loai_db'] ?? 'Nghỉ phép';
                        $lyDoChiTiet = $fullLyDo;

                        // Nếu lý do có lưu tiền tố [Loại nghỉ khác] thì bóc tách ra hiển thị
                        if(preg_match('/^\[(.*?)\]\s*(.*)$/s', $fullLyDo, $matches)) {
                            if (mb_strtolower($tenLoaiHienThi, 'UTF-8') === 'khác') {
                                $tenLoaiHienThi = "Khác: " . $matches[1];
                            }
                            $lyDoChiTiet = $matches[2];
                        }

                        $soNgay = (strtotime($don['den_ngay']) - strtotime($don['tu_ngay'])) / (60 * 60 * 24) + 1;
                        $trangThai = strtolower($don['trang_thai']);
                        
                        $bgClass = 'bg-primary bg-opacity-10 border-primary border-opacity-25';
                        $badgeClass = 'bg-primary bg-opacity-10 text-primary border border-primary border-opacity-50';
                        $lineClass = 'bg-primary opacity-50';
                        $txtStatus = 'Chờ duyệt';

                        if(str_contains($trangThai, 'da duyet') || str_contains($trangThai, 'đã duyệt')) {
                            $bgClass = 'bg-primary bg-opacity-10 border-primary border-opacity-25';
                            $badgeClass = 'bg-navy-bright text-white';
                            $lineClass = 'bg-navy-bright';
                            $txtStatus = 'Đã duyệt';
                        } elseif(str_contains($trangThai, 'tu choi') || str_contains($trangThai, 'từ chối')) {
                            $bgClass = 'bg-light border-secondary opacity-75';
                            $badgeClass = 'bg-secondary text-white';
                            $lineClass = 'bg-secondary';
                            $txtStatus = 'Từ chối';
                        }
                    ?>
                    <div class="history-item position-relative border rounded-3 p-3 mb-3 <?= $bgClass ?>">
                        <div class="position-absolute top-0 start-0 h-100 <?= $lineClass ?>" style="width: 4px; border-radius: 4px 0 0 4px;"></div>
                        <div class="d-flex justify-content-between align-items-start mb-2 ps-2">
                            <div>
                                <span class="badge <?= $badgeClass ?>"><?= $txtStatus ?></span>
                                <?php if(isset($don['tru_phep_nam']) && $don['tru_phep_nam'] == 0): ?>
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 ms-1" style="font-size: 0.65rem;">Không trừ phép</span>
                                <?php endif; ?>
                            </div>
                            <span class="text-muted small" style="font-size: 0.7rem;"><?= date('d/m/Y', strtotime($don['ngay_tao'])) ?></span>
                        </div>
                        <h6 class="fw-bold text-body mb-1 ps-2"><?= htmlspecialchars($tenLoaiHienThi) ?></h6>
                        <p class="text-muted small mb-2 ps-2">
                            <?= date('d/m', strtotime($don['tu_ngay'])) ?> - <?= date('d/m/Y', strtotime($don['den_ngay'])) ?> (<?= $soNgay ?> ngày)
                        </p>
                        <p class="text-secondary small fst-italic mb-1 ps-2 text-truncate" title="<?= htmlspecialchars($lyDoChiTiet) ?>">
                            "<?= htmlspecialchars($lyDoChiTiet) ?>"
                        </p>
                        <?php if(!empty($don['tai_lieu_dinh_kem'])): ?>
                            <div class="ps-2 mt-2">
                                <a href="<?= htmlspecialchars($don['tai_lieu_dinh_kem']) ?>" target="_blank" class="small text-decoration-none fw-medium text-navy-bright">
                                    <i class="fa-solid fa-paperclip"></i> Xem tài liệu đính kèm
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>

                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
<script src="../assets/js/leave_request.js"></script>