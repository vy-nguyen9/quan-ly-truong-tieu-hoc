<?php
session_start();
if (!isset($_SESSION['role']) || !in_array(strtoupper($_SESSION['role']), ['GV', 'BGH'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

$ma_gv = $_SESSION['user_id'];

$sql_nam = "SELECT ma_nam FROM nam_hoc WHERE CURDATE() BETWEEN ngay_bat_dau AND ngay_ket_thuc LIMIT 1";
$result_nam = mysqli_query($conn, $sql_nam);
if (mysqli_num_rows($result_nam) > 0) {
    $nam_hoc_hien_tai = mysqli_fetch_assoc($result_nam)['ma_nam'];
} else {
    $sql_nam_backup = "SELECT ma_nam FROM nam_hoc ORDER BY ngay_ket_thuc DESC LIMIT 1";
    $result_nam_backup = mysqli_query($conn, $sql_nam_backup);
    $nam_hoc_hien_tai = mysqli_fetch_assoc($result_nam_backup)['ma_nam'] ?? date('Y') . '-' . (date('Y') + 1);
}

$sql_lop = "
    SELECT DISTINCT pcd.khoi, pcd.ma_nhom_lop, pcd.stt, pcd.ma_truong 
    FROM phan_cong_day pcd
    WHERE pcd.ma_nguoi_dung = ? AND pcd.ma_nam = ?
    ORDER BY pcd.khoi, pcd.ma_nhom_lop, pcd.stt
";
$stmt_lop = mysqli_prepare($conn, $sql_lop);
mysqli_stmt_bind_param($stmt_lop, "ss", $ma_gv, $nam_hoc_hien_tai);
mysqli_stmt_execute($stmt_lop);
$danh_sach_lop = mysqli_fetch_all(mysqli_stmt_get_result($stmt_lop), MYSQLI_ASSOC);

$sql_tkb = "
    SELECT tkb.ma_tkb, tkb.khoi, tkb.ma_nhom_lop, tkb.stt, tkb.ma_truong, tkb.ma_mon_hoc, ct.thu, ct.tiet 
    FROM thoi_khoa_bieu tkb
    JOIN chi_tiet_tkb ct ON tkb.ma_tkb = ct.ma_tkb
    WHERE tkb.ma_can_bo = ? AND tkb.ma_nam = ?
";
$stmt_tkb = mysqli_prepare($conn, $sql_tkb);
mysqli_stmt_bind_param($stmt_tkb, "ss", $ma_gv, $nam_hoc_hien_tai);
mysqli_stmt_execute($stmt_tkb);
$thoi_khoa_bieu_gv = mysqli_fetch_all(mysqli_stmt_get_result($stmt_tkb), MYSQLI_ASSOC);
?>

<?php include '../includes/header.php'; ?>

<link rel="stylesheet" href="<?= $base_url ?>assets/css/table_sys.css?v=<?= time() ?>">
<link rel="stylesheet" href="../assets/css/attendance.css?v=<?= time() ?>">
<script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js"></script>

<div class="container-fluid py-4 bg-slate-50">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0 text-navy-dark">Quản lý Điểm danh</h4>
        <div class="d-flex gap-2">
            <input type="file" id="importExcel" accept=".xlsx, .xls" class="d-none">
            <button class="btn btn-sm btn-outline-secondary fw-bold bg-white shadow-sm px-3" onclick="document.getElementById('importExcel').click()">
                <i class="fa-solid fa-file-import me-1"></i> Nhập dữ liệu
            </button>
            <button class="btn btn-sm btn-outline-secondary fw-bold bg-white shadow-sm px-3" id="btnExportExcel" disabled>
                <i class="fa-solid fa-file-export me-1"></i> Xuất dữ liệu
            </button>
        </div>
    </div>

    <!-- Bộ lọc -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 main-card">
        <div class="card-body p-3">
            <form id="filterForm" class="row g-3 align-items-end">
                <input type="hidden" id="namHoc" value="<?= $nam_hoc_hien_tai ?>">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold text-navy-dark">Chọn Lớp</label>
                    <select class="form-select custom-input" id="lopHoc">
                        <option value="">-- Chọn lớp cần điểm danh --</option>
                        <?php foreach ($danh_sach_lop as $lop): ?>
                            <?php $val = $lop['khoi'] . '_' . $lop['ma_nhom_lop'] . '_' . $lop['stt'] . '_' . $lop['ma_truong']; ?>
                            <option value="<?= $val ?>">Lớp <?= $lop['khoi'] . $lop['ma_nhom_lop'] . $lop['stt'] ?> (Năm <?= $nam_hoc_hien_tai ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-navy-dark">Ngày</label>
                    <input type="date" id="ngayDiemDanh" class="form-control custom-input" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-navy-dark">Tiết học</label>
                    <select class="form-select custom-input" id="tietHoc">
                        <?php for ($i = 1; $i <= 7; $i++): ?>
                            <option value="<?= $i ?>">Tiết <?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2 text-end">
                    <button type="button" class="btn btn-navy-bright text-white w-100 fw-bold shadow-sm" id="btnBatDau">
                        Bắt đầu
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Khối thông báo Alert thẩm mỹ (Thay thế alert() mặc định) -->
    <div id="attendanceAlertBox" class="d-none mb-4"></div>

    <!-- 4 Khối thông tin trước danh sách -->
    <div class="row g-3 mb-4 d-none" id="statsRow">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-transparent stat-box text-center">
                <p class="mb-1 fw-semibold text-white">Sĩ số lớp</p>
                <h4 class="mb-0 fw-bold text-white" id="statSiSo">0</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-transparent stat-box text-center">
                <p class="mb-1 fw-semibold text-white">Có mặt</p>
                <h4 class="mb-0 fw-bold text-white" id="statCoMat">0</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-transparent stat-box text-center">
                <p class="mb-1 fw-semibold text-white">Vắng không phép</p>
                <h4 class="mb-0 fw-bold text-white" id="statKhongPhep">0</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-transparent stat-box text-center">
                <p class="mb-1 fw-semibold text-white">Vắng có phép</p>
                <h4 class="mb-0 fw-bold text-white" id="statCoPhep">0</h4>
            </div>
        </div>
    </div>

    <!-- Bảng điểm danh -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden d-none main-card" id="attendanceCard">
        <div class="card-header bg-transparent border-bottom p-3">
            <h6 class="mb-0 fw-bold text-navy-dark" id="tableTitle" style="color: var(--text-color);">Danh sách học sinh</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 custom-sys-table" id="attendanceTable">
                    <thead class="table-navy-custom align-middle">
                        <tr>
                            <th class="text-center" width="5%">STT</th>
                            <th width="15%">MÃ HỌC SINH</th>
                            <th width="25%">HỌ VÀ TÊN</th>
                            <th class="text-center" width="35%">TRẠNG THÁI</th>
                            <th width="20%">GHI CHÚ</th>
                        </tr>
                    </thead>
                    <tbody id="attendanceListBody">
                        <!-- Nội dung render bằng JS -->
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-transparent border-top p-3 text-end">
            <div class="d-flex gap-2 justify-content-end">
                <button class="btn btn-sm btn-outline-secondary fw-bold bg-white shadow-sm px-3" id="btnCheckAll">
                    <i class="fa-solid fa-check-double me-1"></i> Đánh dấu tất cả có mặt
                </button>
                <button class="btn btn-sm btn-navy-bright fw-bold text-white shadow-sm px-4" id="btnSaveAttendance">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Lưu kết quả
                </button>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
<script>
    window.tkbGiaoVien = <?= json_encode($thoi_khoa_bieu_gv) ?>;
</script>
<script src="../assets/js/attendance.js?v=<?= time() ?>"></script>