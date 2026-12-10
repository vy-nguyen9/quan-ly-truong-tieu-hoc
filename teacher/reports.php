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

// Lấy năm học hiện tại
$sql_nam = "SELECT ma_nam FROM nam_hoc WHERE CURDATE() BETWEEN ngay_bat_dau AND ngay_ket_thuc LIMIT 1";
$res_nam = mysqli_query($conn, $sql_nam);
$nam_hoc = ($res_nam && ($r = mysqli_fetch_assoc($res_nam))) ? $r['ma_nam'] : '2026-2027';

// Lấy danh sách lớp GV phụ trách
$classes = [];

$sql_cn = "SELECT khoi, ma_nhom_lop, stt, CONCAT(khoi, ma_nhom_lop, stt) AS ten_lop FROM lop_hoc WHERE chu_nhiem = ? AND ma_nam = ?";
$stmt_cn = mysqli_prepare($conn, $sql_cn);
mysqli_stmt_bind_param($stmt_cn, "ss", $ma_gv, $nam_hoc);
mysqli_stmt_execute($stmt_cn);
foreach (mysqli_fetch_all(mysqli_stmt_get_result($stmt_cn), MYSQLI_ASSOC) as $c) {
    $key = "{$c['khoi']}|{$c['ma_nhom_lop']}|{$c['stt']}";
    $classes[$key] = ['key' => $key, 'ten_lop' => $c['ten_lop'], 'is_cn' => true];
}

$sql_bm = "SELECT DISTINCT khoi, ma_nhom_lop, stt, CONCAT(khoi, ma_nhom_lop, stt) AS ten_lop FROM thoi_khoa_bieu WHERE ma_can_bo = ? AND ma_nam = ?";
$stmt_bm = mysqli_prepare($conn, $sql_bm);
mysqli_stmt_bind_param($stmt_bm, "ss", $ma_gv, $nam_hoc);
mysqli_stmt_execute($stmt_bm);
foreach (mysqli_fetch_all(mysqli_stmt_get_result($stmt_bm), MYSQLI_ASSOC) as $b) {
    $key = "{$b['khoi']}|{$b['ma_nhom_lop']}|{$b['stt']}";
    if (!isset($classes[$key])) {
        $classes[$key] = ['key' => $key, 'ten_lop' => $b['ten_lop'], 'is_cn' => false];
    }
}
ksort($classes);

$selectedClass = $_GET['class'] ?? (array_key_first($classes) ?: '');
$selectedTerm  = (isset($_GET['hk']) && in_array($_GET['hk'], ['HK1', 'HK2'])) ? $_GET['hk'] : 'HK1';

include '../includes/header.php';
?>

<link rel="stylesheet" href="<?= $base_url ?>assets/css/reports.css?v=<?= time() ?>">

<div class="container-fluid py-4 bg-slate-50" id="reportApp" data-mode="single" data-nam-hoc="<?= htmlspecialchars($nam_hoc) ?>">

    <!-- Khối tiêu đề & Thanh công cụ lọc -->
    <div class="card rounded-4 report-header-card mb-4">
        <div class="report-top-strip"></div>
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 mb-4">
                <h4 class="fw-bold text-navy-dark mb-0">Báo cáo thống kê lớp học</h4>

                <div class="d-flex flex-wrap align-items-center gap-2 no-print">
                    <div class="report-segment-control" role="tablist">
                        <button class="segment-btn active" id="tab-academic" data-tab="academic" type="button">
                            Kết quả học tập
                        </button>
                        <button class="segment-btn d-none" id="tab-attendance" data-tab="attendance" type="button">
                            Chuyên cần
                        </button>
                    </div>

                    <a href="report_compare.php" id="btnGoCompare" class="btn btn-navy-bright fw-semibold rounded-3 px-3 py-2">
                        So sánh 2 học kỳ
                    </a>
                </div>
            </div>

            <!-- Thanh lọc & Xuất file / In -->
            <div class="row g-3 align-items-end pt-3 border-top">
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label small fw-semibold text-navy-dark">Lớp học</label>
                    <select id="selectClass" class="form-select custom-input">
                        <?php if (empty($classes)): ?>
                            <option value="">-- Chưa có lớp --</option>
                        <?php else: ?>
                            <?php foreach ($classes as $cls): ?>
                                <option value="<?= htmlspecialchars($cls['key']) ?>" <?= $selectedClass === $cls['key'] ? 'selected' : '' ?>>
                                    Lớp <?= htmlspecialchars($cls['ten_lop']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="col-sm-6 col-lg-3" id="subjectFilterBox">
                    <label class="form-label small fw-semibold text-navy-dark">Môn học</label>
                    <select id="selectSubject" class="form-select custom-input">
                        <option value="ALL">-- Tất cả --</option>
                    </select>
                </div>

                <div class="col-sm-6 col-lg-2" id="termFilterBox">
                    <label class="form-label small fw-semibold text-navy-dark">Học kỳ</label>
                    <select id="selectTerm" class="form-select custom-input">
                        <option value="HK1" <?= $selectedTerm === 'HK1' ? 'selected' : '' ?>>Học kỳ 1</option>
                        <option value="HK2" <?= $selectedTerm === 'HK2' ? 'selected' : '' ?>>Học kỳ 2</option>
                    </select>
                </div>

                <!-- Ngưỡng nghỉ học (Chỉ hiện ở tab Chuyên cần của GVCN) -->
                <div class="col-sm-6 col-lg-3 d-none" id="thresholdFilterBox">
                    <label class="form-label small fw-semibold text-navy-dark">Ngưỡng cảnh báo nghỉ (buổi)</label>
                    <div class="input-group">
                        <input type="number" id="inputAbsenceThreshold" class="form-control custom-input" value="3" min="1" max="50">
                        <button class="btn btn-navy-bright fw-semibold" type="button" id="btnApplyThreshold">Lọc</button>
                    </div>
                </div>

                <div class="col-sm-12 col-lg-4 ms-auto d-flex justify-content-lg-end gap-2 no-print">
                    <button type="button" id="btnExportExcel" class="btn btn-excel-brand fw-semibold px-3">
                        Xuất Excel
                    </button>
                    <button type="button" id="btnPrintReport" class="btn custom-btn-outline fw-semibold px-3">
                        In báo cáo
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 1: KẾT QUẢ HỌC TẬP THEO HỌC KỲ ĐANG CHỌN                          -->
    <!-- ===================================================================== -->
    <div id="sectionAcademic">
        <!-- 4 Thẻ chỉ số -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="metric-tile tile-primary rounded-4 p-4 h-100">
                    <span class="metric-label">Sĩ số lớp</span>
                    <h2 class="metric-number mb-0 mt-2" id="kpiTotalStudents">0</h2>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="metric-tile tile-secondary rounded-4 p-4 h-100">
                    <span class="metric-label">Tỷ lệ Đạt (T + H)</span>
                    <h2 class="metric-number mb-0 mt-2" id="kpiPassRate">0%</h2>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="metric-tile tile-accent rounded-4 p-4 h-100">
                    <span class="metric-label">Hoàn thành tốt (T)</span>
                    <h2 class="metric-number mb-0 mt-2" id="kpiExcellentCount">0</h2>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="metric-tile tile-highlight rounded-4 p-4 h-100">
                    <span class="metric-label">Chưa hoàn thành (C)</span>
                    <h2 class="metric-number mb-0 mt-2" id="kpiFailCount">0</h2>
                </div>
            </div>
        </div>

        <!-- 2 Biểu đồ trực quan -->
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card rounded-4 main-card h-100">
                    <div class="card-header p-3">
                        <h6 class="fw-bold text-navy-dark mb-0">Thống kê kết quả theo môn học (<span class="term-label-text">Học kỳ 1</span>)</h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="chart-box">
                            <canvas id="chartSubjectBreakdown"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card rounded-4 main-card h-100">
                    <div class="card-header p-3">
                        <h6 class="fw-bold text-navy-dark mb-0">Tỷ lệ Đạt / Chưa đạt (<span class="term-label-text">Học kỳ 1</span>)</h6>
                    </div>
                    <div class="card-body p-4 d-flex align-items-center justify-content-center">
                        <div class="chart-box chart-doughnut-box">
                            <canvas id="chartPassFailRatio"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bảng ẩn phục vụ Xuất Excel tổng hợp số liệu theo môn -->
        <table class="d-none" id="tableSubjectSummaryExport">
            <thead>
                <tr>
                    <th>Môn học</th>
                    <th>Hoàn thành tốt (T)</th>
                    <th>Hoàn thành (H)</th>
                    <th>Chưa hoàn thành (C)</th>
                    <th>Tổng đánh giá</th>
                </tr>
            </thead>
            <tbody id="tbodySubjectSummaryExport"></tbody>
        </table>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 2: THỐNG KÊ CHUYÊN CẦN (CHỈ HIỂN THỊ VỚI GVCN CỦA LỚP)            -->
    <!-- ===================================================================== -->
    <div id="sectionAttendance" class="d-none">
        <div id="absenceAlertBanner" class="alert alert-danger rounded-4 d-none mb-4" role="alert">
            <strong>Cảnh báo vượt ngưỡng:</strong> Có <span id="alertExceedCount" class="fw-bold">0</span> học sinh nghỉ học từ <span id="alertThresholdVal" class="fw-bold">3</span> buổi trở lên.
        </div>

        <div class="card rounded-4 main-card mb-4">
            <div class="card-header p-3">
                <h6 class="fw-bold text-navy-dark mb-0">Lịch sử nghỉ học theo tháng</h6>
            </div>
            <div class="card-body p-4">
                <div class="chart-box chart-wide-box">
                    <canvas id="chartMonthlyAbsence"></canvas>
                </div>
            </div>
        </div>

        <div class="card rounded-4 main-card">
            <div class="card-header p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="fw-bold text-navy-dark mb-0">Thống kê số buổi nghỉ của từng học sinh</h6>
                <div class="form-check form-switch mb-0 no-print">
                    <input class="form-check-input" type="checkbox" id="chkOnlyExceedThreshold">
                    <label class="form-check-label small fw-semibold text-navy-dark" for="chkOnlyExceedThreshold">
                        Lọc học sinh nghỉ nhiều (vượt ngưỡng)
                    </label>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle custom-sys-table mb-0" id="tableAttendanceStat">
                        <thead class="table-navy-custom">
                            <tr>
                                <th class="text-center" width="14%">Mã HS</th>
                                <th class="text-start" width="24%">Họ và tên</th>
                                <th class="text-center" width="12%">Có phép</th>
                                <th class="text-center" width="12%">Không phép</th>
                                <th class="text-center" width="12%">Tổng nghỉ</th>
                                <th class="text-start" width="26%">Lịch sử ngày nghỉ</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyAttendanceStat">
                            <tr><td colspan="6" class="text-center py-4 text-muted">Đang tải dữ liệu...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="<?= $base_url ?>assets/js/reports.js?v=<?= time() ?>"></script>
<?php include '../includes/footer.php'; ?>