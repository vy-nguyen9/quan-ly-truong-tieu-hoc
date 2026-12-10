<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || !in_array(strtoupper($_SESSION['role']), ['GV', 'BGH'])) {
    header("Location: ../auth/login.php");
    exit();
}

date_default_timezone_set('Asia/Ho_Chi_Minh');
$ma_gv = $_SESSION['user_id'];
$base_url = '../';

$sql_nam = "SELECT ma_nam FROM nam_hoc WHERE CURDATE() BETWEEN ngay_bat_dau AND ngay_ket_thuc LIMIT 1";
$res_nam = mysqli_query($conn, $sql_nam);
$nam_hoc = ($res_nam && ($r = mysqli_fetch_assoc($res_nam))) ? $r['ma_nam'] : '2026-2027';

$classes = [];
$sql_cn = "SELECT khoi, ma_nhom_lop, stt, CONCAT(khoi, ma_nhom_lop, stt) AS ten_lop FROM lop_hoc WHERE chu_nhiem = ? AND ma_nam = ?";
$stmt_cn = mysqli_prepare($conn, $sql_cn);
mysqli_stmt_bind_param($stmt_cn, "ss", $ma_gv, $nam_hoc);
mysqli_stmt_execute($stmt_cn);
foreach (mysqli_fetch_all(mysqli_stmt_get_result($stmt_cn), MYSQLI_ASSOC) as $c) {
    $key = "{$c['khoi']}|{$c['ma_nhom_lop']}|{$c['stt']}";
    $classes[$key] = ['key' => $key, 'ten_lop' => $c['ten_lop']];
}

$sql_bm = "SELECT DISTINCT khoi, ma_nhom_lop, stt, CONCAT(khoi, ma_nhom_lop, stt) AS ten_lop FROM thoi_khoa_bieu WHERE ma_can_bo = ? AND ma_nam = ?";
$stmt_bm = mysqli_prepare($conn, $sql_bm);
mysqli_stmt_bind_param($stmt_bm, "ss", $ma_gv, $nam_hoc);
mysqli_stmt_execute($stmt_bm);
foreach (mysqli_fetch_all(mysqli_stmt_get_result($stmt_bm), MYSQLI_ASSOC) as $b) {
    $key = "{$b['khoi']}|{$b['ma_nhom_lop']}|{$b['stt']}";
    if (!isset($classes[$key])) {
        $classes[$key] = ['key' => $key, 'ten_lop' => $b['ten_lop']];
    }
}
ksort($classes);

$selectedClass = $_GET['class'] ?? (array_key_first($classes) ?: '');
include '../includes/header.php';
?>

<link rel="stylesheet" href="<?= $base_url ?>assets/css/reports.css?v=<?= time() ?>">

<div class="container-fluid py-4 bg-slate-50" id="reportApp" data-mode="compare" data-nam-hoc="<?= htmlspecialchars($nam_hoc) ?>">

    <div class="card rounded-4 report-header-card mb-4">
        <div class="report-top-strip"></div>
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div class="d-flex align-items-center gap-3">
                    <a href="reports.php?class=<?= urlencode($selectedClass) ?>" id="btnBackReports" class="btn custom-btn-outline fw-semibold rounded-3 px-3 py-2 no-print">
                        Quay lại
                    </a>
                    <h4 class="fw-bold text-navy-dark mb-0">So sánh kết quả Học kỳ 1 & Học kỳ 2</h4>
                </div>

                <div class="d-flex gap-2 no-print">
                    <button type="button" id="btnExportExcel" class="btn btn-excel-brand fw-semibold px-3">
                        Xuất Excel
                    </button>
                    <button type="button" id="btnPrintReport" class="btn custom-btn-outline fw-semibold px-3">
                        In báo cáo
                    </button>
                </div>
            </div>

            <div class="row g-3 align-items-end pt-3 border-top">
                <div class="col-sm-6 col-lg-4">
                    <label class="form-label small fw-semibold text-navy-dark">Lớp học</label>
                    <select id="selectClass" class="form-select custom-input">
                        <?php foreach ($classes as $cls): ?>
                            <option value="<?= htmlspecialchars($cls['key']) ?>" <?= $selectedClass === $cls['key'] ? 'selected' : '' ?>>
                                Lớp <?= htmlspecialchars($cls['ten_lop']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-sm-6 col-lg-4">
                    <label class="form-label small fw-semibold text-navy-dark">Môn học</label>
                    <select id="selectSubject" class="form-select custom-input">
                        <option value="ALL">-- Tất cả --</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- 3 Thẻ chỉ số biến động -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="metric-tile tile-primary rounded-4 p-4 h-100">
                <span class="metric-label">Học sinh tiến bộ</span>
                <h2 class="metric-number mb-0 mt-2" id="kpiImprovedCount">0</h2>
            </div>
        </div>

        <div class="col-md-4">
            <div class="metric-tile tile-highlight rounded-4 p-4 h-100">
                <span class="metric-label">Học sinh giảm sút</span>
                <h2 class="metric-number mb-0 mt-2" id="kpiDeclinedCount">0</h2>
            </div>
        </div>

        <div class="col-md-4">
            <div class="metric-tile tile-secondary rounded-4 p-4 h-100">
                <span class="metric-label">Giữ vững mức đạt</span>
                <h2 class="metric-number mb-0 mt-2" id="kpiStableCount">0</h2>
            </div>
        </div>
    </div>

    <!-- Biểu đồ so sánh 2 học kỳ -->
    <div class="card rounded-4 main-card mb-4">
        <div class="card-header p-3">
            <h6 class="fw-bold text-navy-dark mb-0">Biểu đồ đối chiếu số lượng mức đạt giữa HK1 và HK2</h6>
        </div>
        <div class="card-body p-4">
            <div class="chart-box chart-wide-box">
                <canvas id="chartTermComparison"></canvas>
            </div>
        </div>
    </div>

    <!-- Bảng chi tiết học sinh tiến bộ / giảm sút -->
    <div class="card rounded-4 main-card">
        <div class="card-header p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="fw-bold text-navy-dark mb-0">Danh sách học sinh biến động kết quả (HK1 &rarr; HK2)</h6>
            <div class="btn-group btn-group-sm no-print" role="group">
                <button type="button" class="btn custom-btn-outline active filter-trend-btn" data-trend="ALL">-- Tất cả --</button>
                <button type="button" class="btn custom-btn-outline filter-trend-btn" data-trend="UP">Tiến bộ</button>
                <button type="button" class="btn custom-btn-outline filter-trend-btn" data-trend="DOWN">Giảm sút</button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle custom-sys-table mb-0" id="tableStudentTrend">
                    <thead class="table-navy-custom">
                        <tr>
                            <th class="text-center" width="14%">Mã HS</th>
                            <th class="text-start" width="24%">Họ và tên</th>
                            <th class="text-start" width="20%">Môn học</th>
                            <th class="text-center" width="14%">Học kỳ 1</th>
                            <th class="text-center" width="14%">Học kỳ 2</th>
                            <th class="text-center" width="14%">Đánh giá</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyStudentTrend">
                        <tr><td colspan="6" class="text-center py-4 text-muted">Đang tải dữ liệu...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="<?= $base_url ?>assets/js/reports.js?v=<?= time() ?>"></script>
<?php include '../includes/footer.php'; ?>