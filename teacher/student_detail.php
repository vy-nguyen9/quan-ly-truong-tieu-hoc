<?php
session_start();
if (!isset($_SESSION['role']) || !in_array(strtoupper($_SESSION['role']), ['GV', 'BGH'])) {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/database.php';

$ma_gv = $_SESSION['user_id'];
$ma_hs = trim($_GET['id'] ?? '');
$base_url = '../';

if ($ma_hs === '') {
    header("Location: students.php");
    exit();
}

// Lấy năm học hiện tại làm mặc định
$sql_nam_cur = "SELECT ma_nam FROM nam_hoc WHERE CURDATE() BETWEEN ngay_bat_dau AND ngay_ket_thuc LIMIT 1";
$res_nam_cur = mysqli_query($conn, $sql_nam_cur);
$nam_hien_tai = ($res_nam_cur && ($r = mysqli_fetch_assoc($res_nam_cur))) ? $r['ma_nam'] : '2026-2027';

// Kiểm tra quyền truy cập của GVCN đối với học sinh này
$sql_auth = "
    SELECT hsl.ma_nam, hsl.khoi, hsl.ma_nhom_lop, hsl.stt, hsl.ma_truong, hsl.ngay_vao_lop,
           CONCAT(hsl.khoi, hsl.ma_nhom_lop, hsl.stt) AS ten_lop,
           tr.ten_truong, CONCAT(gv.ho, ' ', gv.ten) AS ten_gvcn
    FROM hoc_sinh_lop hsl
    JOIN lop_hoc lh ON hsl.ma_nam = lh.ma_nam AND hsl.khoi = lh.khoi AND hsl.ma_nhom_lop = lh.ma_nhom_lop AND hsl.stt = lh.stt AND hsl.ma_truong = lh.ma_truong
    LEFT JOIN truong tr ON hsl.ma_truong = tr.ma_truong
    LEFT JOIN nguoi_dung gv ON lh.chu_nhiem = gv.ma_nguoi_dung
    WHERE hsl.ma_hoc_sinh = ? AND lh.chu_nhiem = ?
    ORDER BY hsl.ma_nam DESC
";
$stmt_auth = mysqli_prepare($conn, $sql_auth);
mysqli_stmt_bind_param($stmt_auth, "ss", $ma_hs, $ma_gv);
mysqli_stmt_execute($stmt_auth);
$enrolledRows = mysqli_fetch_all(mysqli_stmt_get_result($stmt_auth), MYSQLI_ASSOC);

if (empty($enrolledRows)) {
    die("Lỗi phân quyền: Thầy/cô không được phân công chủ nhiệm học sinh này.");
}

// Danh sách năm học học sinh có dữ liệu lớp
$availableYears = array_column($enrolledRows, 'ma_nam');
$selectedYear = (isset($_GET['nam']) && in_array($_GET['nam'], $availableYears, true))
    ? $_GET['nam']
    : (in_array($nam_hien_tai, $availableYears, true) ? $nam_hien_tai : $availableYears[0]);

$selectedTerm = (isset($_GET['hk']) && in_array($_GET['hk'], ['HK1', 'HK2'], true)) ? $_GET['hk'] : 'HK1';
$selectedMonth = (isset($_GET['thang']) && ctype_digit($_GET['thang']) && (int)$_GET['thang'] >= 1 && (int)$_GET['thang'] <= 12)
    ? (int)$_GET['thang']
    : 0; // 0 = Toàn năm học đang chọn

// Lấy thông tin lớp ứng với năm học đang chọn
$currentClass = $enrolledRows[0];
foreach ($enrolledRows as $er) {
    if ($er['ma_nam'] === $selectedYear) {
        $currentClass = $er;
        break;
    }
}

// 1. THÔNG TIN NHẬN DIỆN & LÝ LỊCH CÁ NHÂN
$sql_profile = "
    SELECT nd.ma_nguoi_dung, nd.ho, nd.ten, nd.ngay_sinh, nd.gioi_tinh, nd.so_cccd,
           nd.sdt, nd.email, nd.anh_dai_dien,
           dt.ten_dan_toc, qt.ten_quoc_tich, dtr.ten_diem,
           dc.so_nha_ten_duong, xp.ten_xa_phuong, tt.ten_tinh_thanh
    FROM nguoi_dung nd
    JOIN hoc_sinh hs ON nd.ma_nguoi_dung = hs.ma_nguoi_dung
    LEFT JOIN dan_toc dt ON nd.ma_dan_toc = dt.ma_dan_toc
    LEFT JOIN quoc_tich qt ON nd.ma_quoc_tich = qt.ma_quoc_tich
    LEFT JOIN diem_truong dtr ON hs.ma_diem_truong = dtr.ma_diem_truong
    LEFT JOIN dia_chi_chi_tiet dc ON nd.ma_nguoi_dung = dc.ma_nguoi_dung AND dc.ma_loai_dia_chi = 'LDC001'
    LEFT JOIN xa_phuong xp ON dc.ma_xa_phuong = xp.ma_xa_phuong
    LEFT JOIN tinh_thanh tt ON dc.ma_tinh_thanh = tt.ma_tinh_thanh
    WHERE nd.ma_nguoi_dung = ?
    LIMIT 1
";
$stmt_prof = mysqli_prepare($conn, $sql_profile);
mysqli_stmt_bind_param($stmt_prof, "s", $ma_hs);
mysqli_stmt_execute($stmt_prof);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_prof));

$fullName = trim(($student['ho'] ?? '') . ' ' . ($student['ten'] ?? ''));
$partsName = explode(' ', $fullName);
$initials = mb_strtoupper(mb_substr(end($partsName), 0, 1, 'UTF-8'), 'UTF-8');
$avatarUrl = !empty($student['anh_dai_dien']) ? ($base_url . ltrim($student['anh_dai_dien'], '/')) : '';

$addressParts = array_filter([
    $student['so_nha_ten_duong'] ?? '',
    $student['ten_xa_phuong'] ?? '',
    $student['ten_tinh_thanh'] ?? ''
]);
$fullAddress = !empty($addressParts) ? implode(', ', $addressParts) : 'Chưa cập nhật địa chỉ';

// 2. KẾT QUẢ HỌC TẬP CÁC MÔN (Lấy toàn bộ môn của lớp trong TKB + danh_gia_mon_hoc để phân biệt môn chưa nhập điểm)
$sql_subjects = "
    SELECT DISTINCT mh.ma_mon, mh.ten_mon
    FROM mon_hoc mh
    WHERE mh.ma_mon IN (
        SELECT DISTINCT ma_mon_hoc FROM thoi_khoa_bieu
        WHERE ma_nam = ? AND khoi = ? AND ma_nhom_lop = ? AND stt = ?
        UNION
        SELECT DISTINCT ma_mon_hoc FROM danh_gia_mon_hoc
        WHERE ma_hoc_sinh = ? AND ma_nam = ?
    )
    ORDER BY mh.ten_mon ASC
";
$stmt_sub = mysqli_prepare($conn, $sql_subjects);
mysqli_stmt_bind_param(
    $stmt_sub,
    "sisiss",
    $selectedYear,
    $currentClass['khoi'],
    $currentClass['ma_nhom_lop'],
    $currentClass['stt'],
    $ma_hs,
    $selectedYear
);
mysqli_stmt_execute($stmt_sub);
$subjectList = mysqli_fetch_all(mysqli_stmt_get_result($stmt_sub), MYSQLI_ASSOC);

// Lấy điểm đánh giá của học sinh trong năm học đang chọn (cả HK1 và HK2)
$sql_grades = "
    SELECT ma_mon_hoc, hoc_ky, diem_giua_ky, muc_dat_giua_ky, nhan_xet_giua_ky,
           diem_cuoi_ky, muc_dat_cuoi_ky, nhan_xet_cuoi_ky, hinh_thuc_danh_gia
    FROM danh_gia_mon_hoc
    WHERE ma_hoc_sinh = ? AND ma_nam = ?
";
$stmt_gr = mysqli_prepare($conn, $sql_grades);
mysqli_stmt_bind_param($stmt_gr, "ss", $ma_hs, $selectedYear);
mysqli_stmt_execute($stmt_gr);
$gradeRows = mysqli_fetch_all(mysqli_stmt_get_result($stmt_gr), MYSQLI_ASSOC);

$gradesBySubject = [];
foreach ($gradeRows as $gr) {
    $hk = strtoupper(trim($gr['hoc_ky']));
    $gradesBySubject[$gr['ma_mon_hoc']][$hk] = $gr;
}

// 3. ĐÁNH GIÁ PHẨM CHẤT & NĂNG LỰC (Tận dụng dữ liệu thực tế nếu bảng tồn tại)
$pcnlGroups = ['pham_chat' => [], 'nang_luc' => [], 'khac' => []];
$hasPcnlData = false;

$chkPcnl = mysqli_query($conn, "SHOW TABLES LIKE 'danh_gia_pcnl'");
if ($chkPcnl && mysqli_num_rows($chkPcnl) > 0) {
    // Dò bảng danh mục tiêu chí nếu có
    $tcMeta = [];
    $chkTc = mysqli_query($conn, "SHOW TABLES LIKE 'tieu_chi_pcnl'");
    if ($chkTc && mysqli_num_rows($chkTc) > 0) {
        $resTc = mysqli_query($conn, "SELECT * FROM tieu_chi_pcnl");
        while ($tc = mysqli_fetch_assoc($resTc)) {
            $code = $tc['ma_tieu_chi'] ?? ($tc['ma_pcnl'] ?? null);
            if ($code) {
                $tcMeta[$code] = [
                    'ten'  => $tc['ten_tieu_chi'] ?? ($tc['ten_pcnl'] ?? $code),
                    'nhom' => mb_strtolower($tc['loai'] ?? ($tc['nhom'] ?? ''))
                ];
            }
        }
    }

    $sql_pcnl = "SELECT * FROM danh_gia_pcnl WHERE ma_hoc_sinh = ? AND ma_nam = ?";
    $stmt_pcnl = @mysqli_prepare($conn, $sql_pcnl);
    if ($stmt_pcnl) {
        mysqli_stmt_bind_param($stmt_pcnl, "ss", $ma_hs, $selectedYear);
        mysqli_stmt_execute($stmt_pcnl);
        $rowsPcnl = mysqli_fetch_all(mysqli_stmt_get_result($stmt_pcnl), MYSQLI_ASSOC);

        $groupedItems = [];
        foreach ($rowsPcnl as $p) {
            $hasPcnlData = true;
            $code = $p['ma_tieu_chi'] ?? ($p['ma_pcnl'] ?? ($p['ten_tieu_chi'] ?? 'TC'));
            $hk = strtoupper(trim($p['hoc_ky'] ?? 'HK1'));
            if (!isset($groupedItems[$code])) {
                $groupedItems[$code] = [
                    'ten'  => $tcMeta[$code]['ten'] ?? $code,
                    'nhom' => $tcMeta[$code]['nhom'] ?? '',
                    'HK1'  => null,
                    'HK2'  => null
                ];
            }
            $groupedItems[$code][$hk] = [
                'muc_gk'   => $p['muc_dat_giua_ky'] ?? ($p['giua_ky'] ?? null),
                'muc_ck'   => $p['muc_dat_cuoi_ky'] ?? ($p['muc_dat'] ?? ($p['xep_loai'] ?? null)),
                'nhan_xet' => $p['nhan_xet_cuoi_ky'] ?? ($p['nhan_xet'] ?? '')
            ];
        }

        foreach ($groupedItems as $item) {
            $nhomText = $item['nhom'] . ' ' . mb_strtolower($item['ten']);
            if (str_contains($nhomText, 'phẩm chất') || str_contains($nhomText, 'pham chat') || str_contains($nhomText, 'yêu nước') || str_contains($nhomText, 'nhân ái') || str_contains($nhomText, 'chăm chỉ') || str_contains($nhomText, 'trung thực') || str_contains($nhomText, 'trách nhiệm')) {
                $pcnlGroups['pham_chat'][] = $item;
            } elseif (str_contains($nhomText, 'năng lực') || str_contains($nhomText, 'nang luc') || str_contains($nhomText, 'tự chủ') || str_contains($nhomText, 'giao tiếp') || str_contains($nhomText, 'giải quyết')) {
                $pcnlGroups['nang_luc'][] = $item;
            } else {
                $pcnlGroups['khac'][] = $item;
            }
        }
    }
}

// 4. LỊCH SỬ ĐIỂM DANH & CHUYÊN CẦN (Tự động dò đúng tên cột trong bảng diem_danh)
$attSummary = ['co_mat' => 0, 'co_phep' => 0, 'khong_phep' => 0, 'tong_vang' => 0];
$attHistory = [];
$hasAttendanceTable = false;

$chkDd = mysqli_query($conn, "SHOW TABLES LIKE 'diem_danh'");
if ($chkDd && mysqli_num_rows($chkDd) > 0) {
    $hasAttendanceTable = true;

    // Đọc danh sách cột thực tế của bảng diem_danh
    $ddCols = [];
    $resCols = mysqli_query($conn, "SHOW COLUMNS FROM `diem_danh`");
    if ($resCols) {
        while ($c = mysqli_fetch_assoc($resCols)) {
            $ddCols[] = $c['Field'];
        }
    }

    // Tìm đúng tên cột ngày, trạng thái, ghi chú và năm học
    $colDate = null;
    foreach (['ngay_diem_danh', 'ngay_hoc', 'ngay', 'ngay_nghi', 'thoi_gian', 'created_at'] as $cand) {
        if (in_array($cand, $ddCols, true)) {
            $colDate = $cand;
            break;
        }
    }

    $colStatus = null;
    foreach (['trang_thai', 'tinh_trang', 'loai_nghi', 'trang_thai_diem_danh'] as $cand) {
        if (in_array($cand, $ddCols, true)) {
            $colStatus = $cand;
            break;
        }
    }

    $colNote = null;
    foreach (['ghi_chu', 'ly_do', 'mo_ta', 'noi_dung'] as $cand) {
        if (in_array($cand, $ddCols, true)) {
            $colNote = $cand;
            break;
        }
    }

    if ($colDate !== null && $colStatus !== null && in_array('ma_hoc_sinh', $ddCols, true)) {
        $selectNote = $colNote !== null ? "`$colNote` AS ghi_chu" : "'' AS ghi_chu";
        $sql_dd = "SELECT `$colDate` AS ngay_dd, `$colStatus` AS trang_thai, $selectNote FROM `diem_danh` WHERE `ma_hoc_sinh` = ?";
        $ddParams = [$ma_hs];
        $ddTypes  = "s";

        if (in_array('ma_nam', $ddCols, true)) {
            $sql_dd .= " AND `ma_nam` = ?";
            $ddParams[] = $selectedYear;
            $ddTypes .= "s";
        }

        if ($selectedMonth > 0) {
            $sql_dd .= " AND MONTH(`$colDate`) = ?";
            $ddParams[] = $selectedMonth;
            $ddTypes .= "i";
        }

        $sql_dd .= " ORDER BY `$colDate` DESC";

        $stmt_dd = mysqli_prepare($conn, $sql_dd);
        if ($stmt_dd) {
            mysqli_stmt_bind_param($stmt_dd, $ddTypes, ...$ddParams);
            mysqli_stmt_execute($stmt_dd);
            $ddRows = mysqli_fetch_all(mysqli_stmt_get_result($stmt_dd), MYSQLI_ASSOC);

            foreach ($ddRows as $d) {
                $rawStatus = trim((string)($d['trang_thai'] ?? ''));
                $lowStatus = mb_strtolower($rawStatus);
                $isPresent = in_array($lowStatus, ['có mặt', 'co mat', 'cm', '1'], true);

                if ($isPresent) {
                    $attSummary['co_mat']++;
                    $typeKey = 'present';
                } else {
                    $attSummary['tong_vang']++;
                    if (str_contains($lowStatus, 'không') || str_contains($lowStatus, 'khong') || $lowStatus === 'kp') {
                        $attSummary['khong_phep']++;
                        $typeKey = 'unexcused';
                    } else {
                        $attSummary['co_phep']++;
                        $typeKey = 'excused';
                    }
                }

                $attHistory[] = [
                    'ngay'       => !empty($d['ngay_dd']) ? date('d/m/Y', strtotime($d['ngay_dd'])) : '---',
                    'trang_thai' => $rawStatus !== '' ? $rawStatus : 'Chưa rõ',
                    'ghi_chu'    => $d['ghi_chu'] ?? '',
                    'type'       => $typeKey
                ];
            }
        }
    }
}
?>

<?php include '../includes/header.php'; ?>
<link rel="stylesheet" href="<?= $base_url ?>assets/css/student_directory.css?v=<?= time() ?>">

<div class="container-fluid py-4 px-lg-4 editorial-page-wrap">

    <!-- THANH ĐIỀU HƯỚNG QUAY LẠI & THAO TÁC NHANH -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <a href="students.php" class="btn custom-btn-outline fw-semibold px-4 py-2 rounded-3">
            &larr; Quay lại danh sách
        </a>

        <div class="d-flex flex-wrap gap-2">
            <a href="transcript.php" class="btn custom-btn-outline fw-semibold px-4 py-2 rounded-3">
                Mở trang Học bạ
            </a>
            <a href="student_edit.php?id=<?= urlencode($ma_hs) ?>" class="btn btn-navy-bright fw-semibold px-4 py-2 rounded-3">
                Chỉnh sửa hồ sơ
            </a>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- A. PHẦN THÔNG TIN NHẬN DIỆN HỌC SINH (DOSSIER HERO BANNER)            -->
    <!-- ===================================================================== -->
    <section class="dossier-hero-card mb-4">
        <div class="masthead-accent-bar"></div>
        <div class="dossier-hero-body">
            <div class="dossier-avatar-column">
                <?php if ($avatarUrl !== ''): ?>
                    <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="<?= htmlspecialchars($fullName) ?>" class="dossier-large-avatar">
                <?php else: ?>
                    <div class="dossier-large-fallback" aria-hidden="true"><?= htmlspecialchars($initials) ?></div>
                <?php endif; ?>
            </div>

            <div class="dossier-identity-column">
                <div class="dossier-kicker">
                    <span>HỒ SƠ HỌC SINH</span>
                    <span>&bull;</span>
                    <span>LỚP <?= htmlspecialchars($currentClass['ten_lop']) ?></span>
                    <span>&bull;</span>
                    <span>NĂM HỌC <?= htmlspecialchars($selectedYear) ?></span>
                </div>
                <h1 class="dossier-student-name"><?= htmlspecialchars($fullName) ?></h1>

                <div class="dossier-meta-grid mt-3">
                    <div class="meta-pair">
                        <span class="meta-key">Mã học sinh</span>
                        <span class="meta-val fw-bold"><?= htmlspecialchars($ma_hs) ?></span>
                    </div>
                    <div class="meta-pair">
                        <span class="meta-key">Ngày sinh</span>
                        <span class="meta-val"><?= !empty($student['ngay_sinh']) ? date('d/m/Y', strtotime($student['ngay_sinh'])) : 'Chưa cập nhật' ?></span>
                    </div>
                    <div class="meta-pair">
                        <span class="meta-key">Giới tính</span>
                        <span class="meta-val"><?= htmlspecialchars($student['gioi_tinh'] ?? 'Chưa cập nhật') ?></span>
                    </div>
                    <div class="meta-pair">
                        <span class="meta-key">Số định danh (CCCD)</span>
                        <span class="meta-val"><?= !empty($student['so_cccd']) ? htmlspecialchars($student['so_cccd']) : 'Chưa cập nhật' ?></span>
                    </div>
                    <div class="meta-pair">
                        <span class="meta-key">Dân tộc / Quốc tịch</span>
                        <span class="meta-val">
                            <?= htmlspecialchars($student['ten_dan_toc'] ?? '---') ?> / <?= htmlspecialchars($student['ten_quoc_tich'] ?? '---') ?>
                        </span>
                    </div>
                    <div class="meta-pair">
                        <span class="meta-key">Ngày vào lớp</span>
                        <span class="meta-val"><?= !empty($currentClass['ngay_vao_lop']) ? date('d/m/Y', strtotime($currentClass['ngay_vao_lop'])) : 'Chưa cập nhật' ?></span>
                    </div>
                    <div class="meta-pair">
                        <span class="meta-key">Điện thoại phụ huynh</span>
                        <span class="meta-val"><?= !empty($student['sdt']) ? htmlspecialchars($student['sdt']) : 'Chưa cập nhật' ?></span>
                    </div>
                    <div class="meta-pair">
                        <span class="meta-key">Email liên hệ</span>
                        <span class="meta-val"><?= !empty($student['email']) ? htmlspecialchars($student['email']) : 'Chưa cập nhật' ?></span>
                    </div>
                    <div class="meta-pair meta-pair-wide">
                        <span class="meta-key">Địa chỉ thường trú</span>
                        <span class="meta-val"><?= htmlspecialchars($fullAddress) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- THANH CHUYỂN ĐỔI NĂM HỌC & HỌC KỲ -->
    <section class="dossier-period-bar mb-4">
        <form method="GET" action="student_detail.php" class="row g-3 align-items-end">
            <input type="hidden" name="id" value="<?= htmlspecialchars($ma_hs) ?>">
            <div class="col-md-4 col-sm-6">
                <label for="selectYear" class="form-label fw-semibold text-navy-dark">Năm học xem hồ sơ</label>
                <select id="selectYear" name="nam" class="form-select custom-input editorial-input" onchange="this.form.submit()">
                    <?php foreach ($availableYears as $yr): ?>
                        <option value="<?= htmlspecialchars($yr) ?>" <?= $selectedYear === $yr ? 'selected' : '' ?>>
                            Năm học <?= htmlspecialchars($yr) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 col-sm-6">
                <label for="selectTerm" class="form-label fw-semibold text-navy-dark">Học kỳ hiển thị chi tiết</label>
                <select id="selectTerm" name="hk" class="form-select custom-input editorial-input" onchange="this.form.submit()">
                    <option value="HK1" <?= $selectedTerm === 'HK1' ? 'selected' : '' ?>>Học kỳ 1</option>
                    <option value="HK2" <?= $selectedTerm === 'HK2' ? 'selected' : '' ?>>Học kỳ 2</option>
                </select>
            </div>
            <div class="col-md-4 col-sm-12">
                <label for="selectMonth" class="form-label fw-semibold text-navy-dark">Lọc điểm danh theo tháng</label>
                <select id="selectMonth" name="thang" class="form-select custom-input editorial-input" onchange="this.form.submit()">
                    <option value="0" <?= $selectedMonth === 0 ? 'selected' : '' ?>>Tất cả các tháng trong năm</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $selectedMonth === $m ? 'selected' : '' ?>>Tháng <?= $m ?></option>
                    <?php endfor; ?>
                </select>
            </div>
        </form>
    </section>

    <!-- ===================================================================== -->
    <!-- B. KHU VỰC KẾT QUẢ HỌC TẬP CÁC MÔN                                    -->
    <!-- ===================================================================== -->
    <section class="dossier-section mb-4">
        <div class="dossier-section-head">
            <div>
                <span class="section-index">1</span>
                <h2 class="section-heading">Kết quả học tập các môn - <?= $selectedTerm === 'HK1' ? 'Học kỳ 1' : 'Học kỳ 2' ?></h2>
            </div>
            <!-- <span class="section-note">Hiển thị song song kết quả kỳ đang chọn và đối chiếu cuối kỳ cả năm</span> -->
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0 dossier-academic-table">
                <thead>
                    <tr>
                        <th width="24%">Môn học</th>
                        <th width="13%" class="text-center">Điểm Giữa kỳ</th>
                        <th width="13%" class="text-center">Mức Giữa kỳ</th>
                        <th width="13%" class="text-center">Điểm Cuối kỳ</th>
                        <th width="13%" class="text-center">Mức Cuối kỳ</th>
                        <th width="24%">Nhận xét của giáo viên</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($subjectList)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                Chưa có danh sách môn học của lớp trong năm học <?= htmlspecialchars($selectedYear) ?>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($subjectList as $sub):
                            $mCode = $sub['ma_mon'];
                            $dataTerm = $gradesBySubject[$mCode][$selectedTerm] ?? null;
                            $hasAnyInput = $dataTerm !== null && (
                                $dataTerm['diem_giua_ky'] !== null ||
                                !empty($dataTerm['muc_dat_giua_ky']) ||
                                $dataTerm['diem_cuoi_ky'] !== null ||
                                !empty($dataTerm['muc_dat_cuoi_ky']) ||
                                !empty($dataTerm['nhan_xet_cuoi_ky'])
                            );
                        ?>
                            <tr>
                                <td class="fw-bold text-navy-dark"><?= htmlspecialchars($sub['ten_mon']) ?></td>

                                <?php if (!$hasAnyInput): ?>
                                    <td colspan="5" class="text-muted fst-italic">Chưa nhập điểm / đánh giá cho <?= $selectedTerm === 'HK1' ? 'Học kỳ 1' : 'Học kỳ 2' ?></td>
                                <?php else: ?>
                                    <td class="text-center fw-semibold">
                                        <?= $dataTerm['diem_giua_ky'] !== null ? number_format((float)$dataTerm['diem_giua_ky'], 1) : '<span class="text-muted">Chưa nhập</span>' ?>
                                    </td>
                                    <td class="text-center">
                                        <?= !empty($dataTerm['muc_dat_giua_ky']) ? '<span class="grade-pill">' . htmlspecialchars($dataTerm['muc_dat_giua_ky']) . '</span>' : '<span class="text-muted">---</span>' ?>
                                    </td>
                                    <td class="text-center fw-bold text-navy-dark">
                                        <?= $dataTerm['diem_cuoi_ky'] !== null ? number_format((float)$dataTerm['diem_cuoi_ky'], 1) : '<span class="text-muted fw-normal">Chưa nhập</span>' ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if (!empty($dataTerm['muc_dat_cuoi_ky'])):
                                            $mck = strtoupper(trim($dataTerm['muc_dat_cuoi_ky']));
                                            $pillClass = ($mck === 'C') ? 'grade-pill-warn' : 'grade-pill-ok';
                                        ?>
                                            <span class="grade-pill <?= $pillClass ?>"><?= htmlspecialchars($dataTerm['muc_dat_cuoi_ky']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">---</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small">
                                        <?= !empty($dataTerm['nhan_xet_cuoi_ky']) ? htmlspecialchars($dataTerm['nhan_xet_cuoi_ky']) : (!empty($dataTerm['nhan_xet_giua_ky']) ? htmlspecialchars($dataTerm['nhan_xet_giua_ky']) : '<span class="text-muted">Chưa có nhận xét</span>') ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- C. KHU VỰC ĐÁNH GIÁ PHẨM CHẤT VÀ NĂNG LỰC                            -->
    <!-- ===================================================================== -->
    <section class="dossier-section mb-4">
        <div class="dossier-section-head">
            <div>
                <span class="section-index">2</span>
                <h2 class="section-heading">Đánh giá phẩm chất và năng lực</h2>
            </div>
        </div>

        <div class="p-4">
            <?php if (!$hasPcnlData): ?>
                <div class="empty-state-panel">
                    Chưa có dữ liệu đánh giá phẩm chất và năng lực của học sinh trong năm học <?= htmlspecialchars($selectedYear) ?>.
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php
                    $groupDefs = [
                        'pham_chat' => 'Nhóm Phẩm chất chủ yếu',
                        'nang_luc'  => 'Nhóm Năng lực cốt lõi',
                        'khac'      => 'Các tiêu chí đánh giá khác'
                    ];
                    foreach ($groupDefs as $gKey => $gTitle):
                        if (empty($pcnlGroups[$gKey])) continue;
                    ?>
                        <div class="col-lg-6">
                            <div class="pcnl-group-card h-100">
                                <h3 class="pcnl-group-title"><?= htmlspecialchars($gTitle) ?></h3>
                                <div class="pcnl-item-list">
                                    <?php foreach ($pcnlGroups[$gKey] as $item):
                                        $eval = $item[$selectedTerm] ?? ($item['HK1'] ?? null);
                                    ?>
                                        <div class="pcnl-item-row">
                                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                                <span class="fw-bold text-navy-dark"><?= htmlspecialchars($item['ten']) ?></span>
                                                <div class="d-flex gap-2">
                                                    <span class="pcnl-tag">GK: <strong><?= htmlspecialchars($eval['muc_gk'] ?? 'Chưa nhập') ?></strong></span>
                                                    <span class="pcnl-tag">CK: <strong><?= htmlspecialchars($eval['muc_ck'] ?? 'Chưa nhập') ?></strong></span>
                                                </div>
                                            </div>
                                            <?php if (!empty($eval['nhan_xet'])): ?>
                                                <div class="small text-secondary"><?= htmlspecialchars($eval['nhan_xet']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- D. KHU VỰC ĐIỂM DANH VÀ CHUYÊN CẦN                                    -->
    <!-- ===================================================================== -->
    <section class="dossier-section mb-4">
        <div class="dossier-section-head">
            <div>
                <span class="section-index">3</span>
                <h2 class="section-heading">Điểm danh và chuyên cần</h2>
            </div>
            <span class="section-note">
                <?= $selectedMonth > 0 ? "Dữ liệu tháng {$selectedMonth}" : "Toàn bộ năm học {$selectedYear}" ?>
            </span>
        </div>

        <div class="p-4">
            <?php if (!$hasAttendanceTable || empty($attHistory)): ?>
                <div class="empty-state-panel">
                    Chưa có dữ liệu điểm danh được ghi nhận trong khoảng thời gian đã chọn.
                </div>
            <?php else: ?>
                <!-- Thống kê tổng quan 4 chỉ số -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="att-stat-box">
                            <span class="att-stat-num text-navy-dark"><?= $attSummary['co_mat'] ?></span>
                            <span class="att-stat-lbl">Buổi có mặt</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="att-stat-box">
                            <span class="att-stat-num text-danger"><?= $attSummary['tong_vang'] ?></span>
                            <span class="att-stat-lbl">Tổng buổi vắng</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="att-stat-box">
                            <span class="att-stat-num text-warning-emphasis"><?= $attSummary['co_phep'] ?></span>
                            <span class="att-stat-lbl">Nghỉ có phép</span>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="att-stat-box">
                            <span class="att-stat-num text-danger"><?= $attSummary['khong_phep'] ?></span>
                            <span class="att-stat-lbl">Nghỉ không phép</span>
                        </div>
                    </div>
                </div>

                <!-- Timeline lịch sử điểm danh -->
                <div class="attendance-timeline">
                    <?php foreach ($attHistory as $entry): ?>
                        <div class="timeline-entry <?= $entry['type'] === 'present' ? 'entry-present' : 'entry-absent' ?>">
                            <div class="timeline-date"><?= htmlspecialchars($entry['ngay']) ?></div>
                            <div class="timeline-status">
                                <strong><?= htmlspecialchars($entry['trang_thai']) ?></strong>
                                <?php if (!empty($entry['ghi_chu'])): ?>
                                    <span class="text-secondary"> &mdash; <?= htmlspecialchars($entry['ghi_chu']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- E. KHU VỰC XEM TRƯỚC HỌC BẠ & CHUYỂN TỚI CHỨC NĂNG XUẤT HỌC BẠ       -->
    <!-- ===================================================================== -->
    <section class="dossier-section">
        <div class="dossier-section-head">
            <div>
                <span class="section-index">4</span>
                <h2 class="section-heading">Tổng hợp Học bạ năm học <?= htmlspecialchars($selectedYear) ?></h2>
            </div>
            <a href="transcript.php" class="btn btn-navy-bright fw-semibold px-4 py-2 rounded-3">
                Chuyển đến trang Xuất học bạ
            </a>
        </div>

        <div class="p-4">
            <div class="transcript-preview-sheet">
                <div class="row g-3 mb-3 pb-3 border-bottom">
                    <div class="col-md-4"><strong>Họ và tên học sinh:</strong> <?= htmlspecialchars($fullName) ?></div>
                    <div class="col-md-4"><strong>Lớp:</strong> <?= htmlspecialchars($currentClass['ten_lop']) ?></div>
                    <div class="col-md-4"><strong>Giáo viên chủ nhiệm:</strong> <?= htmlspecialchars($currentClass['ten_gvcn'] ?? '---') ?></div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead>
                            <tr>
                                <th width="34%">Môn học / Hoạt động giáo dục</th>
                                <th width="16%" class="text-center">Điểm CK1</th>
                                <th width="17%" class="text-center">Mức đạt CK1</th>
                                <th width="16%" class="text-center">Điểm CK2</th>
                                <th width="17%" class="text-center">Mức đạt CK2</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($subjectList)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">Chưa có dữ liệu môn học để xem trước học bạ.</td></tr>
                            <?php else: ?>
                                <?php foreach ($subjectList as $sub):
                                    $g1 = $gradesBySubject[$sub['ma_mon']]['HK1'] ?? null;
                                    $g2 = $gradesBySubject[$sub['ma_mon']]['HK2'] ?? null;
                                ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($sub['ten_mon']) ?></td>
                                        <td class="text-center"><?= ($g1 && $g1['diem_cuoi_ky'] !== null) ? number_format((float)$g1['diem_cuoi_ky'], 1) : '---' ?></td>
                                        <td class="text-center"><?= !empty($g1['muc_dat_cuoi_ky']) ? htmlspecialchars($g1['muc_dat_cuoi_ky']) : '---' ?></td>
                                        <td class="text-center"><?= ($g2 && $g2['diem_cuoi_ky'] !== null) ? number_format((float)$g2['diem_cuoi_ky'], 1) : '---' ?></td>
                                        <td class="text-center"><?= !empty($g2['muc_dat_cuoi_ky']) ? htmlspecialchars($g2['muc_dat_cuoi_ky']) : '---' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

</div>

<?php include '../includes/footer.php'; ?>