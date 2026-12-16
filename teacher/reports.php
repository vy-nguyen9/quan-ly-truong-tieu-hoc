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

<div class="container-fluid py-4 bg-slate-50 no-print" id="reportApp" data-mode="single" data-nam-hoc="<?= htmlspecialchars($nam_hoc) ?>">
    <!-- Khối tiêu đề & Thanh công cụ -->
    <div class="card rounded-4 report-header-card mb-4">
        <div class="report-top-strip"></div>
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
                <div>
                    <h4 class="fw-bold text-navy-dark mb-1">Thống kê tình hình lớp học</h4>
                </div>

                <div class="d-flex align-items-center flex-wrap gap-2 flex-shrink-0">
                    <div class="report-segment-control" role="tablist">
                        <button class="segment-btn active" id="tab-academic" data-tab="academic" type="button">
                            Kết quả học tập
                        </button>
                        <button class="segment-btn d-none" id="tab-attendance" data-tab="attendance" type="button">
                            Chuyên cần
                        </button>
                    </div>

                    <button type="button" id="btnPrintReport" class="btn custom-btn-outline fw-semibold rounded-3 px-3 py-2 text-nowrap">
                        <i class="fa-solid fa-print"></i>
                    </button>

                    <button type="button" id="btnExportReportExcel" class="btn custom-btn-outline fw-semibold rounded-3 px-3 py-2 text-nowrap">
                        <i class="fa-solid fa-file-export"></i> 
                    </button>

                    <a href="report_compare.php" id="btnGoCompare" class="btn btn-navy-bright fw-semibold rounded-3 px-3 py-2 text-nowrap">
                        So sánh 2 học kỳ
                    </a>
                </div>
            </div>

            <!-- Thanh lọc dữ liệu -->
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

                <div class="col-sm-6 col-lg-3 d-none" id="thresholdFilterBox">
                    <label class="form-label small fw-semibold text-navy-dark">Ngưỡng cảnh báo nghỉ (buổi)</label>
                    <div class="input-group">
                        <input type="number" id="inputAbsenceThreshold" class="form-control custom-input" value="3" min="1" max="50">
                        <button class="btn btn-navy-bright fw-semibold" type="button" id="btnApplyThreshold">Áp dụng</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 1: KẾT QUẢ HỌC TẬP                                                -->
    <!-- ===================================================================== -->
    <div id="sectionAcademic">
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
                    <span class="metric-label">Lượt Hoàn thành tốt (T)</span>
                    <h2 class="metric-number mb-0 mt-2" id="kpiExcellentCount">0</h2>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="metric-tile tile-highlight rounded-4 p-4 h-100">
                    <span class="metric-label">Lượt Chưa hoàn thành (C)</span>
                    <h2 class="metric-number mb-0 mt-2" id="kpiFailCount">0</h2>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card rounded-4 main-card h-100">
                    <div class="card-header p-3">
                        <h6 class="fw-bold text-navy-dark mb-0">Phổ đánh giá theo môn học</h6>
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
                    <div class="card-header p-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold text-navy-dark mb-0">Phân nhóm học lực</h6>
                    </div>
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div id="studentTierSummary" class="mb-3">
                            <div class="d-flex justify-content-between flex-wrap gap-2 small fw-semibold mb-2">
                                <span style="color: #16A34A;">Nổi bật: <strong id="tierTopCount">0</strong> HS</span>
                                <span style="color: #0288D1;">Đạt yêu cầu: <strong id="tierMidCount">0</strong> HS</span>
                                <span style="color: #DC2626;">Cần hỗ trợ: <strong id="tierSupportCount">0</strong> HS</span>
                            </div>
                            <div class="progress rounded-pill" style="height: 12px;">
                                <div class="progress-bar" id="barTierTop" style="width: 0%; background-color: #16A34A;"></div>
                                <div class="progress-bar" id="barTierMid" style="width: 0%; background-color: #0288D1;"></div>
                                <div class="progress-bar" id="barTierSupport" style="width: 0%; background-color: #EF4444;"></div>
                            </div>
                        </div>

                        <div class="border-top pt-3 flex-grow-1 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-navy-dark">Học sinh cần lưu ý</span>
                            </div>
                            <div id="supportStudentList" class="overflow-auto" style="max-height: 215px;">
                                <div class="text-center text-muted small py-4">Đang tổng hợp dữ liệu...</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 2: THỐNG KÊ CHUYÊN CẦN (GVCN)                                     -->
    <!-- ===================================================================== -->
    <div id="sectionAttendance" class="d-none">
        <div id="exceedSummaryCard" class="card rounded-4 main-card border-danger-subtle d-none mb-4">
            <div class="card-header p-3 d-flex justify-content-between align-items-center" style="background-color: var(--status-danger-bg);">
                <h6 class="fw-bold mb-0" style="color: var(--status-danger);">
                    Danh sách học sinh nghỉ vượt ngưỡng (<span id="alertThresholdVal"></span> buổi)
                </h6>
                <span class="fw-bold small" style="color: var(--status-danger);"><span id="alertExceedCount">0</span> học sinh</span>
            </div>
            <div class="card-body p-3">
                <div class="row g-2" id="exceedStudentsGrid"></div>
            </div>
        </div>

        <div class="card rounded-4 main-card mb-4">
            <div class="card-header p-3">
                <h6 class="fw-bold text-navy-dark mb-0">Biểu đồ số buổi nghỉ học theo tháng</h6>
            </div>
            <div class="card-body p-4">
                <div class="chart-box chart-wide-box">
                    <canvas id="chartMonthlyAbsence"></canvas>
                </div>
            </div>
        </div>

        <div class="card rounded-4 main-card overflow-hidden mb-3">
            <div class="card-header p-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h6 class="fw-bold text-navy-dark mb-0">Chi tiết các buổi nghỉ học của học sinh</h6>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="chkOnlyExceedThreshold">
                        <label class="form-check-label small fw-semibold text-navy-dark" for="chkOnlyExceedThreshold">
                            Chỉ hiện học sinh nghỉ vượt ngưỡng
                        </label>
                    </div>
                </div>

                <div class="row g-2 align-items-center">
                    <div class="col-sm-6 col-md-4">
                        <input type="text" id="filterAbsenceSearch" class="form-control form-control-sm custom-input" placeholder="Tìm theo họ tên hoặc mã HS...">
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <select id="filterAbsenceType" class="form-select form-select-sm custom-input">
                            <option value="ALL">Loại nghỉ: Tất cả</option>
                            <option value="CO_PHEP">Nghỉ có phép</option>
                            <option value="KHONG_PHEP">Nghỉ không phép</option>
                        </select>
                    </div>
                    <div class="col-sm-12 col-md-3">
                        <select id="filterAbsenceMonth" class="form-select form-select-sm custom-input">
                            <option value="ALL">Tháng nghỉ: Tất cả</option>
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?= $m ?>">Tháng <?= $m ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle aves-navy-table mb-0" id="tableAttendanceStat">
                        <thead>
                            <tr>
                                <th class="text-center" width="8%">STT</th>
                                <th class="text-center" width="16%">MÃ HỌC SINH</th>
                                <th class="text-start" width="26%">HỌ VÀ TÊN</th>
                                <th class="text-center" width="16%">NGÀY NGHỈ</th>
                                <th class="text-center" width="18%">LOẠI NGHỈ</th>
                                <th class="text-center" width="16%">TỔNG NGHỈ</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyAttendanceStat">
                            <tr><td colspan="6" class="text-center py-4 text-muted">Đang tải dữ liệu...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="custom-footer-pagination" id="absencePaginationBar">
            <span class="total-items-label" id="absenceTotalLabel">Tổng số 0 mục</span>
            <div class="pagination-nav-cluster">
                <button type="button" class="page-arrow-btn" id="btnAbsPrev" title="Trang trước">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>
                <div class="page-numbers-wrap" id="absPageNumbers"></div>
                <button type="button" class="page-arrow-btn" id="btnAbsNext" title="Trang sau">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>
            </div>
            <select id="selectAbsPageSize" class="form-select form-select-sm page-size-dropdown" title="Số dòng mỗi trang">
                <option value="10" selected>10</option>
                <option value="20">20</option>
                <option value="50">50</option>
            </select>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL XEM TRƯỚC BẢN IN & KHUNG IN HÀNH CHÍNH KHỔ A4                        -->
<!-- ========================================================================= -->
<div class="modal fade no-print" id="printPreviewModal" tabindex="-1" aria-labelledby="printPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy-dark" id="printPreviewModalLabel">
                    <i class="fa-solid fa-file-lines me-2"></i>Xem trước bản in báo cáo (Khổ A4)
                </h5>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-navy-bright fw-semibold px-3" id="btnTriggerBrowserPrint">
                        <i class="fa-solid fa-print me-1"></i> In / Lưu PDF
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
            </div>

            <div class="modal-body bg-secondary-subtle p-3 p-md-4" id="printPreviewModalBody">
                <div id="printBusinessNotice" class="alert alert-warning small mb-3 d-none" role="alert"></div>

                <!-- Vùng nội dung văn bản hành chính A4 -->
                <div id="printReportSheet" class="a4-admin-sheet mx-auto">
                    <div class="admin-header-row">
                        <div class="admin-header-left">
                            <div class="admin-governing-body" id="printGoverningBody">..................................................</div>
                            <div class="admin-school-name" id="printSchoolName">TRƯỜNG TIỂU HỌC ..............................</div>
                            <div class="admin-underline-left"></div>
                        </div>
                        <div class="admin-header-right">
                            <div class="admin-national-title">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
                            <div class="admin-national-motto">Độc lập - Tự do - Hạnh phúc</div>
                            <div class="admin-underline-right"></div>
                        </div>
                    </div>

                    <div class="admin-doc-title-block">
                        <h2 class="admin-doc-title" id="printDocTitle">DANH SÁCH TỔNG HỢP KẾT QUẢ ĐÁNH GIÁ VÀ RÈN LUYỆN HỌC SINH</h2>
                        <div class="admin-doc-meta" id="printDocMeta">
                            <span>Năm học: <strong id="printMetaYear">...</strong></span>
                            <span class="mx-3">|</span>
                            <span>Lớp: <strong id="printMetaClass">...</strong></span>
                            <span id="printMetaTermWrap">
                                <span class="mx-3">|</span>
                                <span>Học kỳ: <strong id="printMetaTerm">...</strong></span>
                            </span>
                        </div>
                    </div>

                    <table class="admin-report-table">
                        <thead id="printReportTableHead">
                            <tr>
                                <th style="width: 5%;">STT</th>
                                <th style="width: 23%;">Họ và tên</th>
                                <th style="width: 12%;">Ngày sinh</th>
                                <th style="width: 9%;">Giới tính</th>
                                <th style="width: 20%;">Đánh giá kết quả giáo dục</th>
                                <th style="width: 20%;">Danh hiệu</th>
                                <th style="width: 11%;">Được lên lớp</th>
                            </tr>
                        </thead>
                        <tbody id="printReportTableBody">
                            <tr>
                                <td colspan="7" class="text-center">Đang tải dữ liệu...</td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="admin-signature-section">
                        <div class="admin-sign-col-left">
                            <div class="admin-sign-role">GIÁO VIÊN CHỦ NHIỆM</div>
                            <div class="admin-sign-note">(Ký và ghi rõ họ tên)</div>
                            <div class="admin-sign-space"></div>
                        </div>
                        <div class="admin-sign-col-right">
                            <div class="admin-sign-date">................, ngày ...... tháng ...... năm 20....</div>
                            <div class="admin-sign-role">HIỆU TRƯỞNG</div>
                            <div class="admin-sign-note">(Ký và đóng dấu)</div>
                            <div class="admin-sign-space"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>
<script src="<?= $base_url ?>assets/js/reports.js?v=<?= time() ?>"></script>
<?php include '../includes/footer.php'; ?>