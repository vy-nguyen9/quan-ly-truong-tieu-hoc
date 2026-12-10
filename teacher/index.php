<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || !in_array(strtoupper($_SESSION['role']), ['GV', 'BGH'])) {
    header("Location: ../auth/login.php");
    exit();
}

date_default_timezone_set('Asia/Ho_Chi_Minh');
$ma_gv = $_SESSION['user_id'];

// 1. Lấy Năm học hiện tại
$sql_nam = "SELECT ma_nam FROM nam_hoc WHERE CURDATE() BETWEEN ngay_bat_dau AND ngay_ket_thuc LIMIT 1";
$result_nam = mysqli_query($conn, $sql_nam);
$nam_hoc_hien_tai = ($result_nam && ($r = mysqli_fetch_assoc($result_nam))) ? $r['ma_nam'] : '2026-2027';

// Xác định học kỳ (cho phép chuyển qua ?hk=HK1 hoặc ?hk=HK2)
$currentMonth = (int)date('m');
$hocKyMacDinh = ($currentMonth >= 8 || $currentMonth <= 1) ? 'HK1' : 'HK2';
$hocKyHienTai = (isset($_GET['hk']) && in_array($_GET['hk'], ['HK1', 'HK2'])) ? $_GET['hk'] : $hocKyMacDinh;

// 2. Lấy Lịch giảng dạy hôm nay
$currentDayOfWeek = date('N') + 1; // 2 -> 8
$sql_tkb = "
    SELECT ct.tiet, mh.ten_mon, lh.khoi, lh.stt, lh.ma_nhom_lop
    FROM chi_tiet_tkb ct
    JOIN thoi_khoa_bieu tkb ON ct.ma_tkb = tkb.ma_tkb
    JOIN mon_hoc mh ON tkb.ma_mon_hoc = mh.ma_mon
    JOIN lop_hoc lh ON tkb.ma_nam = lh.ma_nam AND tkb.khoi = lh.khoi AND tkb.ma_nhom_lop = lh.ma_nhom_lop AND tkb.stt = lh.stt AND tkb.ma_truong = lh.ma_truong
    WHERE tkb.ma_can_bo = ? AND ct.thu = ? AND tkb.ma_nam = ? AND tkb.hoc_ky = ?
    ORDER BY ct.tiet ASC
";
$stmt_tkb = mysqli_prepare($conn, $sql_tkb);
mysqli_stmt_bind_param($stmt_tkb, "siss", $ma_gv, $currentDayOfWeek, $nam_hoc_hien_tai, $hocKyHienTai);
mysqli_stmt_execute($stmt_tkb);
$lich_day_hom_nay = mysqli_fetch_all(mysqli_stmt_get_result($stmt_tkb), MYSQLI_ASSOC);

// =========================================================================
// 3. TỔNG HỢP SỐ LIỆU HỌC SINH, ĐÁNH GIÁ & HỌC SINH CẦN CHÚ Ý TRONG NĂM HỌC
// =========================================================================
$classesMap = [];

// 3a. Các lớp & môn GV giảng dạy trong năm học (từ thoi_khoa_bieu)
$sql_bm = "
    SELECT DISTINCT tkb.ma_nam, tkb.khoi, tkb.ma_nhom_lop, tkb.stt, tkb.ma_truong,
           CONCAT(tkb.khoi, tkb.ma_nhom_lop, tkb.stt) AS ten_lop,
           tkb.ma_mon_hoc, mh.ten_mon
    FROM thoi_khoa_bieu tkb
    JOIN mon_hoc mh ON tkb.ma_mon_hoc = mh.ma_mon
    WHERE tkb.ma_can_bo = ? AND tkb.ma_nam = ?
";
$stmt_bm = mysqli_prepare($conn, $sql_bm);
mysqli_stmt_bind_param($stmt_bm, "ss", $ma_gv, $nam_hoc_hien_tai);
mysqli_stmt_execute($stmt_bm);
$res_bm = mysqli_fetch_all(mysqli_stmt_get_result($stmt_bm), MYSQLI_ASSOC);

foreach ($res_bm as $b) {
    $key = "{$b['ma_nam']}|{$b['khoi']}|{$b['ma_nhom_lop']}|{$b['stt']}|{$b['ma_truong']}";
    if (!isset($classesMap[$key])) {
        $classesMap[$key] = [
            'ma_nam'      => $b['ma_nam'],
            'khoi'        => (int)$b['khoi'],
            'ma_nhom_lop' => $b['ma_nhom_lop'],
            'stt'         => (int)$b['stt'],
            'ma_truong'   => $b['ma_truong'],
            'ten_lop'     => $b['ten_lop'],
            'is_cn'       => false,
            'mon_hoc'     => []
        ];
    }
    $classesMap[$key]['mon_hoc'][$b['ma_mon_hoc']] = $b['ten_mon'];
}

// 3b. Nếu GV có chủ nhiệm lớp trong năm học, gộp thêm
$sql_cn = "
    SELECT ma_nam, khoi, ma_nhom_lop, stt, ma_truong,
           CONCAT(khoi, ma_nhom_lop, stt) AS ten_lop
    FROM lop_hoc
    WHERE chu_nhiem = ? AND ma_nam = ?
";
$stmt_cn = mysqli_prepare($conn, $sql_cn);
mysqli_stmt_bind_param($stmt_cn, "ss", $ma_gv, $nam_hoc_hien_tai);
mysqli_stmt_execute($stmt_cn);
$res_cn = mysqli_fetch_all(mysqli_stmt_get_result($stmt_cn), MYSQLI_ASSOC);

foreach ($res_cn as $c) {
    $key = "{$c['ma_nam']}|{$c['khoi']}|{$c['ma_nhom_lop']}|{$c['stt']}|{$c['ma_truong']}";
    if (!isset($classesMap[$key])) {
        $classesMap[$key] = [
            'ma_nam'      => $c['ma_nam'],
            'khoi'        => (int)$c['khoi'],
            'ma_nhom_lop' => $c['ma_nhom_lop'],
            'stt'         => (int)$c['stt'],
            'ma_truong'   => $c['ma_truong'],
            'ten_lop'     => $c['ten_lop'],
            'is_cn'       => true,
            'mon_hoc'     => []
        ];
    } else {
        $classesMap[$key]['is_cn'] = true;
    }
}

$uniqueStudents = [];
$so_da_danh_gia = 0;
$so_chua_danh_gia = 0;
$ds_can_chu_y = [];

// Tự động dò tên cột bảng danh_gia_mon_hoc để tránh lệch schema
$dgmCols = [];
$resCols = mysqli_query($conn, "SHOW COLUMNS FROM danh_gia_mon_hoc");
if ($resCols) {
    while ($col = mysqli_fetch_assoc($resCols)) {
        $dgmCols[] = $col['Field'];
    }
}
$colMon = in_array('ma_mon', $dgmCols) ? 'ma_mon' : (in_array('ma_mon_hoc', $dgmCols) ? 'ma_mon_hoc' : 'ma_mon');
$colMuc = in_array('muc_dat_cuoi_ky', $dgmCols) ? 'muc_dat_cuoi_ky' : (in_array('muc_dat_duoc', $dgmCols) ? 'muc_dat_duoc' : null);
$colDiem = in_array('diem_cuoi_ky', $dgmCols) ? 'diem_cuoi_ky' : (in_array('diem_ktdk', $dgmCols) ? 'diem_ktdk' : null);

// Tự động dò bảng điểm danh
$ddCols = [];
$resDdCols = mysqli_query($conn, "SHOW COLUMNS FROM diem_danh");
if ($resDdCols) {
    while ($col = mysqli_fetch_assoc($resDdCols)) {
        $ddCols[] = $col['Field'];
    }
}
$hasDiemDanh = !empty($ddCols);

foreach ($classesMap as $cls) {
    $sql_hs = "
        SELECT hsl.ma_hoc_sinh, CONCAT(nd.ho, ' ', nd.ten) AS ho_ten
        FROM hoc_sinh_lop hsl
        JOIN hoc_sinh hs ON hsl.ma_hoc_sinh = hs.ma_nguoi_dung
        JOIN nguoi_dung nd ON hs.ma_nguoi_dung = nd.ma_nguoi_dung
        WHERE hsl.ma_nam = ? AND hsl.khoi = ? AND hsl.ma_nhom_lop = ? AND hsl.stt = ?
        ORDER BY nd.ten ASC, nd.ho ASC
    ";
    $stmt_hs = mysqli_prepare($conn, $sql_hs);
    mysqli_stmt_bind_param($stmt_hs, "sisi", $cls['ma_nam'], $cls['khoi'], $cls['ma_nhom_lop'], $cls['stt']);
    mysqli_stmt_execute($stmt_hs);
    $students = mysqli_fetch_all(mysqli_stmt_get_result($stmt_hs), MYSQLI_ASSOC);

    foreach ($students as $st) {
        $ma_hs = $st['ma_hoc_sinh'];
        $uniqueStudents[$ma_hs] = true;

        $chua_xong_hk_nay = false;
        $ly_do_chu_y = [];

        // A. Kiểm tra đánh giá môn học GV dạy
        if (!empty($dgmCols) && !empty($cls['mon_hoc'])) {
            $selectFields = ["hoc_ky"];
            if ($colMuc) $selectFields[] = $colMuc;
            if ($colDiem) $selectFields[] = $colDiem;
            $fieldSql = implode(", ", $selectFields);

            $sql_dgm = "SELECT {$fieldSql} FROM danh_gia_mon_hoc WHERE ma_hoc_sinh = ? AND {$colMon} = ? AND ma_nam = ?";
            $stmt_dgm = mysqli_prepare($conn, $sql_dgm);

            foreach ($cls['mon_hoc'] as $ma_mon => $ten_mon) {
                mysqli_stmt_bind_param($stmt_dgm, "sss", $ma_hs, $ma_mon, $nam_hoc_hien_tai);
                mysqli_stmt_execute($stmt_dgm);
                $rows_dgm = mysqli_fetch_all(mysqli_stmt_get_result($stmt_dgm), MYSQLI_ASSOC);

                $byTerm = [];
                foreach ($rows_dgm as $r) {
                    $byTerm[strtoupper(trim($r['hoc_ky']))] = $r;
                }

                // Kiểm tra học kỳ hiện tại
                $cur = $byTerm[$hocKyHienTai] ?? null;
                $valMuc = ($cur && $colMuc) ? trim((string)($cur[$colMuc] ?? '')) : '';
                $valDiem = ($cur && $colDiem && $cur[$colDiem] !== null && $cur[$colDiem] !== '') ? (float)$cur[$colDiem] : null;

                if (!$cur || ($valMuc === '' && $valDiem === null)) {
                    $chua_xong_hk_nay = true;
                } else {
                    $mucUpper = mb_strtoupper($valMuc);
                    if ($mucUpper === 'C' || str_contains($mucUpper, 'CHƯA') || ($valDiem !== null && $valDiem < 5)) {
                        $ly_do_chu_y[] = [
                            'text' => "Điểm/Mức thấp môn {$ten_mon} ({$hocKyHienTai})" . ($valDiem !== null ? ": {$valDiem}" : ''),
                            'type' => 'danger'
                        ];
                    }
                }

                // Nếu đang ở HK2, kiểm tra thêm điểm thấp ở kỳ trước (HK1)
                if ($hocKyHienTai === 'HK2' && isset($byTerm['HK1'])) {
                    $prev = $byTerm['HK1'];
                    $pMuc = $colMuc ? mb_strtoupper(trim((string)($prev[$colMuc] ?? ''))) : '';
                    $pDiem = ($colDiem && $prev[$colDiem] !== null && $prev[$colDiem] !== '') ? (float)$prev[$colDiem] : null;
                    if ($pMuc === 'C' || str_contains($pMuc, 'CHƯA') || ($pDiem !== null && $pDiem < 5)) {
                        $ly_do_chu_y[] = [
                            'text' => "Điểm thấp kỳ trước môn {$ten_mon} (HK1)" . ($pDiem !== null ? ": {$pDiem}" : ''),
                            'type' => 'warning'
                        ];
                    }
                }
            }
        }

        // B. Nếu GVCN không trực tiếp dạy môn nào ở lớp chủ nhiệm, kiểm tra bảng danh_gia_pcnl
        if ($cls['is_cn'] && empty($cls['mon_hoc'])) {
            $sql_pcnl = "SELECT COUNT(*) AS cnt FROM danh_gia_pcnl WHERE ma_hoc_sinh = ? AND ma_nam = ? AND hoc_ky = ?";
            $stmt_pcnl = @mysqli_prepare($conn, $sql_pcnl);
            if ($stmt_pcnl) {
                mysqli_stmt_bind_param($stmt_pcnl, "sss", $ma_hs, $nam_hoc_hien_tai, $hocKyHienTai);
                mysqli_stmt_execute($stmt_pcnl);
                $cnt_pcnl = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_pcnl))['cnt'] ?? 0);
                if ($cnt_pcnl === 0) {
                    $chua_xong_hk_nay = true;
                }
            }
        }

        // C. Kiểm tra nghỉ học nhiều (từ 2 buổi vắng trở lên)
        if ($hasDiemDanh && in_array('trang_thai', $ddCols)) {
            $sql_vang = "
                SELECT COUNT(*) AS so_buoi_vang
                FROM diem_danh
                WHERE ma_hoc_sinh = ? AND ma_nam = ?
                  AND LOWER(TRIM(trang_thai)) NOT IN ('có mặt', 'co mat', 'cm', '1')
            ";
            $stmt_vang = @mysqli_prepare($conn, $sql_vang);
            if ($stmt_vang) {
                mysqli_stmt_bind_param($stmt_vang, "ss", $ma_hs, $nam_hoc_hien_tai);
                mysqli_stmt_execute($stmt_vang);
                $so_buoi_vang = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_vang))['so_buoi_vang'] ?? 0);
                if ($so_buoi_vang >= 2) {
                    $ly_do_chu_y[] = [
                        'text' => "Nghỉ học nhiều ({$so_buoi_vang} buổi)",
                        'type' => 'danger'
                    ];
                }
            }
        }

        if ($chua_xong_hk_nay) {
            $so_chua_danh_gia++;
        } else {
            $so_da_danh_gia++;
        }

        if (!empty($ly_do_chu_y)) {
            $ds_can_chu_y[] = [
                'ma_hoc_sinh' => $ma_hs,
                'ho_ten'      => $st['ho_ten'],
                'ten_lop'     => $cls['ten_lop'],
                'reasons'     => $ly_do_chu_y
            ];
        }
    }
}

$tong_hoc_sinh = count($uniqueStudents);
$gradeSubjectUrl = ($base_url ?? '/ql_truong_tieuhoc/') . 'teacher/grade_subject/grade_subject.php';
?>

<?php include '../includes/header.php'; ?>
<link rel="stylesheet" href="<?= $base_url ?>assets/css/dashboard.css?v=<?= time() ?>">

<div class="container-fluid py-4 bg-slate-50" id="dashboardRoot">

    <!-- Banner chào mừng -->
    <div class="welcome-banner sky-night rounded-4 p-4 mb-4 shadow-sm position-relative overflow-hidden" id="skyBanner">
        <div class="sky-scene" aria-hidden="true">
            <div class="sky-stars">
                <span class="star st1"></span><span class="star st2"></span>
                <span class="star st3"></span><span class="star st4"></span>
                <span class="star st5"></span><span class="star st6"></span>
                <span class="star st7"></span><span class="star st8"></span>
                <span class="star st9"></span><span class="star st10"></span>
            </div>
            <div class="celestial-body" id="celestialBody">
                <div class="sun-orb"></div>
                <div class="moon-orb"></div>
            </div>
        </div>

        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 position-relative" style="z-index: 3;">
            <div>
                <h4 class="fw-bold text-white mb-1">Tổng quan</h4>
                <p class="text-white text-opacity-90 mb-0">
                    Xin chào, <span class="fw-bold text-white"><?= htmlspecialchars($_SESSION['user_name']) ?></span>! Chúc bạn một ngày làm việc hiệu quả.
                </p>
            </div>
            <div class="d-none d-md-block text-md-end banner-clock-box px-3 py-2 rounded-3">
                <h4 class="fw-bold text-white mb-0 font-monospace" id="clock">--:--:--</h4>
                <small class="text-white text-opacity-75" id="currentDateFull">Hôm nay</small>
            </div>
        </div>
    </div>

    <!-- 4 THẺ CHỈ SỐ NỔI BẬT -->
    <div class="row g-3 mb-4">
        <!-- 1. Tổng số học sinh giảng dạy trong năm (Không gắn link) -->
        <div class="col-sm-6 col-xl-3">
            <div class="card rounded-4 h-100 kpi-box kpi-primary">
                <div class="card-body p-4">
                    <span class="kpi-title d-block mb-2">Tổng số học sinh</span>
                    <h2 class="fw-bold kpi-value mb-0">
                        <?= $tong_hoc_sinh ?> <span class="fs-6 fw-normal kpi-unit">học sinh</span>
                    </h2>
                </div>
            </div>
        </div>

        <!-- 2. Đã được đánh giá -> Link tới grade_subject.php -->
        <div class="col-sm-6 col-xl-3">
            <a href="<?= htmlspecialchars($gradeSubjectUrl) ?>" class="text-decoration-none d-block h-100">
                <div class="card rounded-4 h-100 kpi-box kpi-secondary kpi-clickable">
                    <div class="card-body p-4">
                        <span class="kpi-title d-block mb-2">Đã được đánh giá (<?= $hocKyHienTai ?>)</span>
                        <h2 class="fw-bold kpi-value mb-0">
                            <?= $so_da_danh_gia ?> <span class="fs-6 fw-normal kpi-unit">học sinh</span>
                        </h2>
                    </div>
                </div>
            </a>
        </div>

        <!-- 3. Chưa đánh giá -->
        <div class="col-sm-6 col-xl-3">
            <a href="<?= htmlspecialchars($gradeSubjectUrl) ?>" class="text-decoration-none d-block h-100">
                <div class="card rounded-4 h-100 kpi-box kpi-accent kpi-clickable">
                    <div class="card-body p-4">
                        <span class="kpi-title d-block mb-2">Chưa đánh giá (<?= $hocKyHienTai ?>)</span>
                        <h2 class="fw-bold kpi-value mb-0">
                            <?= $so_chua_danh_gia ?> <span class="fs-6 fw-normal kpi-unit">học sinh</span>
                        </h2>
                    </div>
                </div>
            </a>
        </div>

        <!-- 4. Học sinh cần chú ý -->
        <div class="col-sm-6 col-xl-3">
            <a href="#attentionSection" class="text-decoration-none d-block h-100">
                <div class="card rounded-4 h-100 kpi-box kpi-highlight kpi-clickable">
                    <div class="card-body p-4">
                        <span class="kpi-title d-block mb-2">Học sinh cần chú ý</span>
                        <h2 class="fw-bold kpi-value mb-0">
                            <?= count($ds_can_chu_y) ?> <span class="fs-6 fw-normal kpi-unit">học sinh</span>
                        </h2>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- CỘT TRÁI (8 CỘT): DANH SÁCH HỌC SINH CẦN CHÚ Ý -->
        <div class="col-xl-8 col-lg-7">
            <div class="card rounded-4 main-card" id="attentionSection">
                <div class="card-header border-bottom p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="fw-bold text-navy-dark mb-0">
                        Danh sách học sinh cần chú ý (<?= count($ds_can_chu_y) ?>)
                    </h6>
                    <div class="d-flex align-items-center gap-2">
                        <div class="btn-group btn-group-sm" role="group" aria-label="Chọn học kỳ">
                            <a href="?hk=HK1" class="btn custom-btn-outline term-switch-btn <?= $hocKyHienTai === 'HK1' ? 'active' : '' ?>">Học kỳ 1</a>
                            <a href="?hk=HK2" class="btn custom-btn-outline term-switch-btn <?= $hocKyHienTai === 'HK2' ? 'active' : '' ?>">Học kỳ 2</a>
                        </div>
                        <a href="<?= htmlspecialchars($gradeSubjectUrl) ?>" class="btn btn-sm btn-navy-bright fw-semibold">Sổ đánh giá HS</a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle custom-sys-table dashboard-table mb-0">
                            <thead class="table-navy-custom">
                                <tr>
                                    <th width="15%" class="text-center">Mã HS</th>
                                    <th width="30%" class="text-start">Họ và tên</th>
                                    <th width="13%" class="text-center">Lớp</th>
                                    <th width="42%" class="text-start">Nội dung cần chú ý</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($ds_can_chu_y)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            Không có học sinh cần chú ý.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($ds_can_chu_y as $hs): ?>
                                        <tr>
                                            <td class="text-center fw-semibold text-muted"><?= htmlspecialchars($hs['ma_hoc_sinh']) ?></td>
                                            <td class="text-start fw-semibold text-navy-dark"><?= htmlspecialchars($hs['ho_ten']) ?></td>
                                            <td class="text-center fw-semibold text-navy-dark"><?= htmlspecialchars($hs['ten_lop']) ?></td>
                                            <td class="text-start fw-semibold">
                                                <?php foreach ($hs['reasons'] as $r): ?>
                                                    <div><?= htmlspecialchars($r['text']) ?></div>
                                                <?php endforeach; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- CỘT PHẢI (4 CỘT): LỊCH GIẢNG DẠY NẰM TRÊN CUỐN LỊCH -->
        <div class="col-xl-4 col-lg-5">

            <!-- Lịch giảng dạy hôm nay -->
            <div class="card rounded-4 mb-4 main-card">
                <div class="card-header border-bottom p-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-navy-dark mb-0">Lịch giảng dạy hôm nay (Thứ <?= $currentDayOfWeek == 8 ? 'CN' : $currentDayOfWeek ?>)</h6>
                    <a href="schedule.php" class="btn btn-sm custom-btn-outline fw-bold">Cả tuần</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle text-center custom-sys-table dashboard-table mb-0">
                            <thead class="table-navy-custom">
                                <tr>
                                    <th width="22%">Tiết</th>
                                    <th width="48%" class="text-start">Môn học</th>
                                    <th width="30%">Lớp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($lich_day_hom_nay)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted small">
                                            Hôm nay không có lịch lên lớp.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($lich_day_hom_nay as $tiet): ?>
                                        <tr>
                                            <td class="fw-semibold text-navy-dark">Tiết <?= (int)$tiet['tiet'] ?></td>
                                            <td class="text-start fw-semibold text-navy-dark">
                                                <?= htmlspecialchars($tiet['ten_mon']) ?>
                                            </td>
                                            <td class="fw-semibold text-navy-dark">
                                                <?= htmlspecialchars($tiet['khoi'] . $tiet['ma_nhom_lop'] . $tiet['stt']) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Lịch làm việc -->
            <div class="card rounded-4 main-card">
                <div class="card-header border-bottom p-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-navy-dark mb-0">Lịch làm việc</h6>
                    <button type="button" id="btnTodayCal" class="btn btn-sm custom-btn-outline py-0 px-2 small fw-semibold">Hôm nay</button>
                </div>
                <div class="card-body p-3">
                    <div class="calendar-wrapper">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <button id="prevMonth" type="button" class="btn btn-sm btn-light border fw-bold px-2">&lsaquo;</button>
                            <h6 class="mb-0 fw-bold text-navy-dark" id="monthYear"></h6>
                            <button id="nextMonth" type="button" class="btn btn-sm btn-light border fw-bold px-2">&rsaquo;</button>
                        </div>
                        <div class="calendar-grid fw-bold text-muted border-bottom pb-2 mb-2">
                            <div class="cal-day">T2</div>
                            <div class="cal-day">T3</div>
                            <div class="cal-day">T4</div>
                            <div class="cal-day">T5</div>
                            <div class="cal-day">T6</div>
                            <div class="cal-day">T7</div>
                            <div class="cal-day text-danger">CN</div>
                        </div>
                        <div class="calendar-grid" id="calendarDays"></div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
<script src="<?= $base_url ?>assets/js/dashboard.js?v=<?= time() ?>"></script>