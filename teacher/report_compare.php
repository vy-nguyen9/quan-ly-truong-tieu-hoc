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

$chk_lop = mysqli_query($conn, "SELECT 1 FROM lop_hoc WHERE chu_nhiem = '$ma_gv' AND ma_nam = '$nam_hoc' LIMIT 1");
if (!$chk_lop || mysqli_num_rows($chk_lop) === 0) {
    $res_latest = mysqli_query($conn, "SELECT ma_nam FROM lop_hoc WHERE chu_nhiem = '$ma_gv' ORDER BY ma_nam DESC LIMIT 1");
    if ($res_latest && ($r2 = mysqli_fetch_assoc($res_latest))) {
        $nam_hoc = $r2['ma_nam'];
    }
}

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
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div class="d-flex align-items-center gap-3">
                    <a href="reports.php?class=<?= urlencode($selectedClass) ?>" id="btnBackReports" class="btn custom-btn-outline fw-semibold rounded-3 px-3 py-2 text-nowrap">
                        <i class="fa-solid fa-arrow-left me-1"></i> Quay lại
                    </a>
                    <div>
                        <h4 class="fw-bold text-navy-dark mb-0">So sánh kết quả Học kỳ 1 &amp; Học kỳ 2</h4>
                        <!-- <p class="text-muted small mb-0">Tổng hợp sự tiến bộ toàn diện mọi mặt và đối chiếu mức đạt (T, H, C) qua hai học kỳ</p> -->
                    </div>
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

    <!-- 3 Thẻ chỉ số biến động theo từng học sinh -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="metric-tile tile-primary rounded-4 p-4 h-100">
                <span class="metric-label">Học sinh có tiến bộ</span>
                <h2 class="metric-number mb-0 mt-2" id="kpiImprovedCount">0</h2>
            </div>
        </div>

        <div class="col-md-4">
            <div class="metric-tile tile-highlight rounded-4 p-4 h-100">
                <span class="metric-label">Học sinh có môn giảm sút</span>
                <h2 class="metric-number mb-0 mt-2" id="kpiDeclinedCount">0</h2>
            </div>
        </div>

        <div class="col-md-4">
            <div class="metric-tile tile-secondary rounded-4 p-4 h-100">
                <span class="metric-label">Học sinh giữ vững mức đạt</span>
                <h2 class="metric-number mb-0 mt-2" id="kpiStableCount">0</h2>
            </div>
        </div>
    </div>

    <!-- KHỐI TỔNG HỢP HỌC SINH TIẾN BỘ TOÀN DIỆN MỌI MẶT (MÔN HỌC + PHẨM CHẤT + NĂNG LỰC) -->
    <div class="card rounded-4 main-card mb-4">
        <div class="card-header p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold text-navy-dark mb-0">
                    Tổng hợp học sinh tiến bộ
                <!-- <span class="text-muted" style="font-size: 0.78rem;">Ghi nhận các học sinh có ít nhất 1 mặt tăng bậc từ HK1 sang HK2 và không có mặt nào bị giảm sút</span> -->
            </div>
            <span class="fw-bold small" style="color: #0D9488;" id="holisticImprovedTotal">0 học sinh</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-2" id="holisticImprovedGrid">
                <div class="col-12 text-center text-muted small py-3">Đang tổng hợp dữ liệu...</div>
            </div>
        </div>
    </div>

    <!-- 1. Biểu đồ cột đối chiếu số lượng mức đạt giữa HK1 và HK2 -->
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

    <!-- 2. Khối Biến động kết quả theo môn học: Sơ đồ + Bảng chi tiết -->
    <div class="card rounded-4 main-card overflow-hidden mb-3">
        <div class="card-header p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="fw-bold text-navy-dark mb-0">Biến động kết quả học sinh theo từng môn (HK1 &rarr; HK2)</h6>
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn custom-btn-outline active filter-trend-btn" data-trend="ALL">Tất cả</button>
                <button type="button" class="btn custom-btn-outline filter-trend-btn" data-trend="UP">Tiến bộ</button>
                <button type="button" class="btn custom-btn-outline filter-trend-btn" data-trend="DOWN">Giảm sút</button>
            </div>
        </div>

        <div class="card-body p-4 border-bottom">
            <div class="chart-box" style="height: 260px;">
                <canvas id="chartSubjectTrend"></canvas>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle aves-navy-table mb-0" id="tableStudentTrend">
                    <thead>
                        <tr>
                            <th class="text-center" width="7%">STT</th>
                            <th class="text-center" width="15%">MÃ HỌC SINH</th>
                            <th class="text-start" width="23%">HỌ VÀ TÊN</th>
                            <th class="text-start" width="19%">MÔN HỌC</th>
                            <th class="text-center" width="12%">HỌC KỲ 1</th>
                            <th class="text-center" width="12%">HỌC KỲ 2</th>
                            <th class="text-center" width="12%">ĐÁNH GIÁ</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyStudentTrend">
                        <tr><td colspan="7" class="text-center py-4 text-muted">Đang tải dữ liệu...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="custom-footer-pagination" id="trendPaginationBar">
        <span class="total-items-label" id="trendTotalLabel">Tổng số 0 mục</span>
        <div class="pagination-nav-cluster">
            <button type="button" class="page-arrow-btn" id="btnTrendPrev" title="Trang trước">
                <i class="fa-solid fa-chevron-left"></i>
            </button>
            <div class="page-numbers-wrap" id="trendPageNumbers"></div>
            <button type="button" class="page-arrow-btn" id="btnTrendNext" title="Trang sau">
                <i class="fa-solid fa-chevron-right"></i>
            </button>
        </div>
        <select id="selectTrendPageSize" class="form-select form-select-sm page-size-dropdown" title="Số dòng mỗi trang">
            <option value="10" selected>10</option>
            <option value="20">20</option>
            <option value="50">50</option>
        </select>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="<?= $base_url ?>assets/js/reports.js?v=<?= time() ?>"></script>
<?php include '../includes/footer.php'; ?>