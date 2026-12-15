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

// Xử lý đường dẫn quay lại an toàn
$rawReturnUrl = trim($_GET['return_url'] ?? 'students.php');
$returnUrl = 'students.php';
if ($rawReturnUrl !== '' && !preg_match('/^(https?:)?\/\//i', $rawReturnUrl) && !str_contains($rawReturnUrl, "\n") && !str_contains($rawReturnUrl, "\r")) {
    if (preg_match('/^students\.php(\?.*)?$/', $rawReturnUrl)) {
        $returnUrl = $rawReturnUrl;
    }
}

// Lấy năm học hiện tại làm mặc định
$sql_nam_cur = "SELECT ma_nam, ngay_bat_dau, ngay_ket_thuc FROM nam_hoc WHERE CURDATE() BETWEEN ngay_bat_dau AND ngay_ket_thuc LIMIT 1";
$res_nam_cur = mysqli_query($conn, $sql_nam_cur);
$namCurRow = ($res_nam_cur && ($r = mysqli_fetch_assoc($res_nam_cur))) ? $r : null;
$nam_hien_tai = $namCurRow['ma_nam'] ?? '2026-2027';

// Kiểm tra quyền truy cập của GVCN đối với học sinh này
$sql_auth = "
    SELECT hsl.ma_nam, hsl.khoi, hsl.ma_nhom_lop, hsl.stt, hsl.ma_truong, hsl.ngay_vao_lop,
           CONCAT(hsl.khoi, hsl.ma_nhom_lop, hsl.stt) AS ten_lop,
           tr.ten_truong, CONCAT(gv.ho, ' ', gv.ten) AS ten_gvcn,
           nh.ngay_bat_dau AS nam_bat_dau, nh.ngay_ket_thuc AS nam_ket_thuc
    FROM hoc_sinh_lop hsl
    JOIN lop_hoc lh ON hsl.ma_nam = lh.ma_nam AND hsl.khoi = lh.khoi AND hsl.ma_nhom_lop = lh.ma_nhom_lop AND hsl.stt = lh.stt AND hsl.ma_truong = lh.ma_truong
    LEFT JOIN truong tr ON hsl.ma_truong = tr.ma_truong
    LEFT JOIN nguoi_dung gv ON lh.chu_nhiem = gv.ma_nguoi_dung
    LEFT JOIN nam_hoc nh ON hsl.ma_nam = nh.ma_nam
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

// Lấy thông tin lớp ứng với năm học đang chọn
$currentClass = $enrolledRows[0];
foreach ($enrolledRows as $er) {
    if ($er['ma_nam'] === $selectedYear) {
        $currentClass = $er;
        break;
    }
}

// =========================================================================
// 1. THÔNG TIN NHẬN DIỆN & LÝ LỊCH CÁ NHÂN + TẤT CẢ LOẠI ĐỊA CHỈ
// =========================================================================
$sql_profile = "
    SELECT nd.ma_nguoi_dung, nd.ho, nd.ten, nd.ngay_sinh, nd.gioi_tinh, nd.so_cccd,
           nd.sdt, nd.email, nd.anh_dai_dien,
           dt.ten_dan_toc, qt.ten_quoc_tich, dtr.ten_diem
    FROM nguoi_dung nd
    JOIN hoc_sinh hs ON nd.ma_nguoi_dung = hs.ma_nguoi_dung
    LEFT JOIN dan_toc dt ON nd.ma_dan_toc = dt.ma_dan_toc
    LEFT JOIN quoc_tich qt ON nd.ma_quoc_tich = qt.ma_quoc_tich
    LEFT JOIN diem_truong dtr ON hs.ma_diem_truong = dtr.ma_diem_truong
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

// Lấy đầy đủ tất cả loại địa chỉ
$sql_all_dc = "
    SELECT ldc.ten_loai_dia_chi, dc.so_nha_ten_duong, xp.ten_xa_phuong, tt.ten_tinh_thanh
    FROM loai_dia_chi ldc
    LEFT JOIN dia_chi_chi_tiet dc ON ldc.ma_loai_dia_chi = dc.ma_loai_dia_chi AND dc.ma_nguoi_dung = ?
    LEFT JOIN xa_phuong xp ON dc.ma_xa_phuong = xp.ma_xa_phuong
    LEFT JOIN tinh_thanh tt ON dc.ma_tinh_thanh = tt.ma_tinh_thanh
    ORDER BY ldc.ma_loai_dia_chi ASC
";
$stmt_all_dc = mysqli_prepare($conn, $sql_all_dc);
mysqli_stmt_bind_param($stmt_all_dc, "s", $ma_hs);
mysqli_stmt_execute($stmt_all_dc);
$res_all_dc = mysqli_stmt_get_result($stmt_all_dc);

$allAddresses = [];
while ($rowDc = mysqli_fetch_assoc($res_all_dc)) {
    $parts = array_filter([
        $rowDc['so_nha_ten_duong'] ?? '',
        $rowDc['ten_xa_phuong'] ?? '',
        $rowDc['ten_tinh_thanh'] ?? ''
    ]);
    $allAddresses[] = [
        'ten_loai' => $rowDc['ten_loai_dia_chi'],
        'gia_tri'  => !empty($parts) ? implode(', ', $parts) : 'Chưa cập nhật'
    ];
}

// =========================================================================
// 2. THỜI KHÓA BIỂU FULL CỦA CẢ LỚP + DỮ LIỆU ĐIỂM DANH THEO TUẦN
// =========================================================================
$classTimetable = [];
$maxPeriod = 7;

$chkTkb = mysqli_query($conn, "SHOW TABLES LIKE 'thoi_khoa_bieu'");
$chkCtTkb = mysqli_query($conn, "SHOW TABLES LIKE 'chi_tiet_tkb'");

if ($chkTkb && mysqli_num_rows($chkTkb) > 0 && $chkCtTkb && mysqli_num_rows($chkCtTkb) > 0) {
    $sql_tkb_full = "
        SELECT ct.thu, ct.tiet, mh.ten_mon, CONCAT(COALESCE(gv.ho, ''), ' ', COALESCE(gv.ten, '')) AS ten_gv
        FROM thoi_khoa_bieu tkb
        JOIN chi_tiet_tkb ct ON tkb.ma_tkb = ct.ma_tkb
        LEFT JOIN mon_hoc mh ON tkb.ma_mon_hoc = mh.ma_mon
        LEFT JOIN nguoi_dung gv ON tkb.ma_can_bo = gv.ma_nguoi_dung
        WHERE tkb.ma_nam = ? AND tkb.khoi = ? AND tkb.ma_nhom_lop = ? AND tkb.stt = ? AND tkb.ma_truong = ?
        ORDER BY ct.thu ASC, ct.tiet ASC
    ";
    $stmt_tkb_full = mysqli_prepare($conn, $sql_tkb_full);
    if ($stmt_tkb_full) {
        mysqli_stmt_bind_param(
            $stmt_tkb_full,
            "sisis",
            $selectedYear,
            $currentClass['khoi'],
            $currentClass['ma_nhom_lop'],
            $currentClass['stt'],
            $currentClass['ma_truong']
        );
        mysqli_stmt_execute($stmt_tkb_full);
        $tkbRows = mysqli_fetch_all(mysqli_stmt_get_result($stmt_tkb_full), MYSQLI_ASSOC);

        foreach ($tkbRows as $tr) {
            $thu = (int)$tr['thu'];
            $tiet = (int)$tr['tiet'];
            if ($tiet > $maxPeriod) $maxPeriod = $tiet;
            $classTimetable[$thu][$tiet] = [
                'ten_mon'   => trim((string)($tr['ten_mon'] ?? 'Môn học')),
                'giao_vien' => trim((string)($tr['ten_gv'] ?? ''))
            ];
        }
    }
}

$attSummary = ['co_mat' => 0, 'co_phep' => 0, 'khong_phep' => 0, 'tong_vang' => 0];
$attMapByDatePeriod = [];
$latestAttDate = null;

$chkDd = mysqli_query($conn, "SHOW TABLES LIKE 'diem_danh'");
if ($chkDd && mysqli_num_rows($chkDd) > 0) {
    $ddCols = [];
    $resCols = mysqli_query($conn, "SHOW COLUMNS FROM `diem_danh`");
    if ($resCols) {
        while ($c = mysqli_fetch_assoc($resCols)) {
            $ddCols[] = $c['Field'];
        }
    }

    $colDate = null;
    foreach (['ngay', 'ngay_diem_danh', 'ngay_hoc', 'ngay_nghi'] as $cand) {
        if (in_array($cand, $ddCols, true)) {
            $colDate = $cand;
            break;
        }
    }

    $colPeriod = in_array('tiet_hoc', $ddCols, true) ? 'tiet_hoc' : (in_array('tiet', $ddCols, true) ? 'tiet' : null);
    $colStatus = in_array('trang_thai', $ddCols, true) ? 'trang_thai' : null;
    $colNote   = in_array('ghi_chu', $ddCols, true) ? 'ghi_chu' : null;

    if ($colDate !== null && $colStatus !== null && in_array('ma_hoc_sinh', $ddCols, true)) {
        $selPeriod = $colPeriod !== null ? "`$colPeriod` AS tiet_dd" : "0 AS tiet_dd";
        $selNote   = $colNote !== null ? "`$colNote` AS ghi_chu" : "'' AS ghi_chu";

        $sql_dd = "SELECT `$colDate` AS ngay_dd, $selPeriod, `$colStatus` AS trang_thai, $selNote FROM `diem_danh` WHERE `ma_hoc_sinh` = ?";
        $ddParams = [$ma_hs];
        $ddTypes  = "s";

        if (in_array('ma_nam', $ddCols, true)) {
            $sql_dd .= " AND `ma_nam` = ?";
            $ddParams[] = $selectedYear;
            $ddTypes .= "s";
        }

        $sql_dd .= " ORDER BY `$colDate` DESC";

        $stmt_dd = mysqli_prepare($conn, $sql_dd);
        if ($stmt_dd) {
            mysqli_stmt_bind_param($stmt_dd, $ddTypes, ...$ddParams);
            mysqli_stmt_execute($stmt_dd);
            $ddRows = mysqli_fetch_all(mysqli_stmt_get_result($stmt_dd), MYSQLI_ASSOC);

            foreach ($ddRows as $d) {
                $dateKey = !empty($d['ngay_dd']) ? date('Y-m-d', strtotime($d['ngay_dd'])) : '';
                if ($dateKey === '') continue;

                if ($latestAttDate === null) {
                    $latestAttDate = $dateKey;
                }

                $periodNum = (int)($d['tiet_dd'] ?? 0);
                $rawStatus = trim((string)($d['trang_thai'] ?? ''));
                $lowStatus = mb_strtolower($rawStatus, 'UTF-8');
                $isPresent = in_array($lowStatus, ['có mặt', 'co mat', 'cm', '1'], true);

                if ($isPresent) {
                    $attSummary['co_mat']++;
                    $typeKey = 'present';
                    $shortLbl = 'Có mặt';
                } else {
                    $attSummary['tong_vang']++;
                    if (str_contains($lowStatus, 'không') || str_contains($lowStatus, 'khong') || $lowStatus === 'kp') {
                        $attSummary['khong_phep']++;
                        $typeKey = 'unexcused';
                        $shortLbl = 'Vắng K.phép';
                    } else {
                        $attSummary['co_phep']++;
                        $typeKey = 'excused';
                        $shortLbl = 'Vắng có phép';
                    }
                }

                $attMapByDatePeriod[$dateKey][$periodNum] = [
                    'type'    => $typeKey,
                    'label'   => $shortLbl,
                    'full'    => $rawStatus !== '' ? $rawStatus : $shortLbl,
                    'ghi_chu' => trim((string)($d['ghi_chu'] ?? ''))
                ];
            }
        }
    }
}

$todayStr = date('Y-m-d');
$defaultRefDate = $todayStr;
if (!empty($currentClass['nam_bat_dau']) && !empty($currentClass['nam_ket_thuc'])) {
    if ($todayStr < $currentClass['nam_bat_dau'] || $todayStr > $currentClass['nam_ket_thuc']) {
        $defaultRefDate = $latestAttDate ?: $currentClass['nam_bat_dau'];
    }
} elseif ($latestAttDate !== null) {
    $defaultRefDate = $latestAttDate;
}

$refTs = strtotime($defaultRefDate);
$dow = (int)date('N', $refTs);
$initialMonday = date('Y-m-d', strtotime('-' . ($dow - 1) . ' days', $refTs));

// =========================================================================
// 3. KẾT QUẢ HỌC TẬP CÁC MÔN
// =========================================================================
$mhCols = [];
$resMhCols = mysqli_query($conn, "SHOW COLUMNS FROM `mon_hoc`");
if ($resMhCols) {
    while ($c = mysqli_fetch_assoc($resMhCols)) {
        $mhCols[] = $c['Field'];
    }
}
$selMhEval = in_array('hinh_thuc_danh_gia', $mhCols, true)
    ? "mh.hinh_thuc_danh_gia AS mh_hinh_thuc"
    : (in_array('loai_danh_gia', $mhCols, true) ? "mh.loai_danh_gia AS mh_hinh_thuc" : "'' AS mh_hinh_thuc");

$sql_subjects = "
    SELECT DISTINCT mh.ma_mon, mh.ten_mon, $selMhEval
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

function isCommentOnlySubject(string $tenMon, string $htDg = '', int $khoi = 1): bool
{
    $evalLow = mb_strtolower(trim($htDg), 'UTF-8');
    if ($evalLow !== '') {
        if ($evalLow === 'diem_va_chu_tu_k3') {
            return $khoi < 3;
        }
        if ($evalLow === 'diem_va_chu_tu_k4') {
            return $khoi < 4;
        }
        if (str_contains($evalLow, 'nhận xét') || str_contains($evalLow, 'nhan xet') || $evalLow === 'nx' || $evalLow === 'chi_nhan_xet') {
            return true;
        }
        if (str_contains($evalLow, 'điểm') || str_contains($evalLow, 'diem')) {
            return false;
        }
    }

    $nameLow = mb_strtolower(trim($tenMon), 'UTF-8');
    $commentKeywords = [
        'âm nhạc', 'mĩ thuật', 'mỹ thuật', 'đạo đức', 'giáo dục thể chất',
        'thể dục', 'hoạt động trải nghiệm', 'tự nhiên và xã hội', 'thủ công',
        'kĩ thuật', 'kỹ thuật', 'tiếng pháp', 'ngoại ngữ'
    ];
    foreach ($commentKeywords as $kw) {
        if (str_contains($nameLow, $kw)) {
            return true;
        }
    }
    if ($khoi < 3 && (str_contains($nameLow, 'tiếng anh') || str_contains($nameLow, 'tin học'))) {
        return true;
    }
    return false;
}

// =========================================================================
// 4. ĐÁNH GIÁ PHẨM CHẤT & NĂNG LỰC (CHIA 2 CỘT: PHẨM CHẤT | NĂNG LỰC)
// =========================================================================
$pcnlGroups = ['pham_chat' => [], 'nang_luc' => []];
$hasPcnlData = false;

$defaultPcnlCatalog = [
    'PC01' => ['ten' => 'Yêu nước', 'nhom' => 'pham_chat'],
    'PC02' => ['ten' => 'Nhân ái', 'nhom' => 'pham_chat'],
    'PC03' => ['ten' => 'Chăm chỉ', 'nhom' => 'pham_chat'],
    'PC04' => ['ten' => 'Trung thực', 'nhom' => 'pham_chat'],
    'PC05' => ['ten' => 'Trách nhiệm', 'nhom' => 'pham_chat'],
    'NL01' => ['ten' => 'Tự chủ và tự học', 'nhom' => 'nang_luc'],
    'NL02' => ['ten' => 'Giao tiếp và hợp tác', 'nhom' => 'nang_luc'],
    'NL03' => ['ten' => 'Giải quyết vấn đề và sáng tạo', 'nhom' => 'nang_luc'],
    'NL04' => ['ten' => 'Năng lực ngôn ngữ', 'nhom' => 'nang_luc'],
    'NL05' => ['ten' => 'Năng lực tính toán', 'nhom' => 'nang_luc'],
    'NL06' => ['ten' => 'Năng lực khoa học', 'nhom' => 'nang_luc'],
    'NL07' => ['ten' => 'Năng lực công nghệ', 'nhom' => 'nang_luc'],
    'NL08' => ['ten' => 'Năng lực tin học', 'nhom' => 'nang_luc'],
    'NL09' => ['ten' => 'Năng lực thẩm mĩ', 'nhom' => 'nang_luc'],
    'NL10' => ['ten' => 'Năng lực thể chất', 'nhom' => 'nang_luc'],
];

$chkPcnl = mysqli_query($conn, "SHOW TABLES LIKE 'danh_gia_pcnl'");
if ($chkPcnl && mysqli_num_rows($chkPcnl) > 0) {
    $tcMeta = [];
    foreach (['tieu_chi_pcnl', 'pham_chat_nang_luc', 'danh_muc_pcnl', 'tieu_chi_danh_gia'] as $refTable) {
        $chkTc = mysqli_query($conn, "SHOW TABLES LIKE '$refTable'");
        if ($chkTc && mysqli_num_rows($chkTc) > 0) {
            $resTc = mysqli_query($conn, "SELECT * FROM `$refTable`");
            if ($resTc) {
                while ($tc = mysqli_fetch_assoc($resTc)) {
                    $code = strtoupper(trim((string)($tc['ma_tieu_chi'] ?? ($tc['ma_pcnl'] ?? ($tc['ma_danh_gia'] ?? ($tc['id'] ?? ''))))));
                    if ($code !== '') {
                        $ten = trim((string)($tc['ten_tieu_chi'] ?? ($tc['ten_pcnl'] ?? ($tc['ten_danh_gia'] ?? ($tc['noi_dung'] ?? '')))));
                        $nhom = mb_strtolower(trim((string)($tc['loai'] ?? ($tc['nhom'] ?? ($tc['loai_tieu_chi'] ?? '')))));
                        $tcMeta[$code] = [
                            'ten'  => $ten !== '' ? $ten : ($defaultPcnlCatalog[$code]['ten'] ?? $code),
                            'nhom' => $nhom
                        ];
                    }
                }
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
            $rawCode = strtoupper(trim((string)($p['ma_tieu_chi'] ?? ($p['ma_pcnl'] ?? ($p['ma_danh_gia'] ?? '')))));
            $directName = trim((string)($p['ten_tieu_chi'] ?? ($p['ten_pcnl'] ?? '')));
            $key = $rawCode !== '' ? $rawCode : ($directName !== '' ? $directName : 'TC');
            $hk = strtoupper(trim($p['hoc_ky'] ?? 'HK1'));

            $resolvedName = $directName !== ''
                ? $directName
                : ($tcMeta[$key]['ten'] ?? ($defaultPcnlCatalog[$key]['ten'] ?? $key));

            $resolvedGroup = $tcMeta[$key]['nhom'] ?? ($defaultPcnlCatalog[$key]['nhom'] ?? '');

            if (!isset($groupedItems[$key])) {
                $groupedItems[$key] = [
                    'code' => $key,
                    'ten'  => $resolvedName,
                    'nhom' => $resolvedGroup,
                    'HK1'  => null,
                    'HK2'  => null
                ];
            }
            $groupedItems[$key][$hk] = [
                'muc_gk'   => $p['muc_dat_giua_ky'] ?? ($p['giua_ky'] ?? null),
                'muc_ck'   => $p['muc_dat_cuoi_ky'] ?? ($p['muc_dat'] ?? ($p['xep_loai'] ?? null)),
                'nhan_xet' => $p['nhan_xet_cuoi_ky'] ?? ($p['nhan_xet'] ?? '')
            ];
        }

        foreach ($groupedItems as $item) {
            $codeUp = $item['code'];
            $nhomText = $item['nhom'] . ' ' . mb_strtolower($item['ten']);

            if (
                str_starts_with($codeUp, 'PC') ||
                str_contains($nhomText, 'pham_chat') ||
                str_contains($nhomText, 'phẩm chất') ||
                str_contains($nhomText, 'pham chat') ||
                str_contains($nhomText, 'yêu nước') ||
                str_contains($nhomText, 'nhân ái') ||
                str_contains($nhomText, 'chăm chỉ') ||
                str_contains($nhomText, 'trung thực') ||
                str_contains($nhomText, 'trách nhiệm')
            ) {
                $pcnlGroups['pham_chat'][] = $item;
            } else {
                $pcnlGroups['nang_luc'][] = $item;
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
        <!-- <a href="<?= htmlspecialchars($returnUrl) ?>" class="btn custom-btn-outline fw-semibold px-4 py-2 rounded-3">
            &larr; Quay lại danh sách
        </a> -->

        <div class="d-flex flex-wrap gap-2">
            <a href="transcript.php" class="btn custom-btn-outline fw-semibold px-4 py-2 rounded-3">
                Mở trang Học bạ
            </a>
            <a href="student_edit.php?id=<?= urlencode($ma_hs) ?>&return_url=<?= urlencode($returnUrl) ?>" class="btn btn-navy-bright fw-semibold px-4 py-2 rounded-3">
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
                        <span class="meta-key">Dân tộc</span>
                        <span class="meta-val"><?= htmlspecialchars($student['ten_dan_toc'] ?? '---') ?></span>
                    </div>
                    <div class="meta-pair">
                        <span class="meta-key">Quốc tịch</span>
                        <span class="meta-val"><?= htmlspecialchars($student['ten_quoc_tich'] ?? '---') ?></span>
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
                    <?php foreach ($allAddresses as $addrItem): ?>
                        <div class="meta-pair meta-pair-wide">
                            <span class="meta-key"><?= htmlspecialchars($addrItem['ten_loai']) ?></span>
                            <span class="meta-val"><?= htmlspecialchars($addrItem['gia_tri']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- 1. KHU VỰC ĐIỂM DANH VÀ CHUYÊN CẦN (THỜI KHÓA BIỂU TRONG TUẦN)        -->
    <!-- ===================================================================== -->
    <section class="dossier-section mb-4">
        <div class="dossier-section-head">
            <div>
                <span class="section-index">1</span>
                <h2 class="section-heading">Điểm danh và chuyên cần</h2>
            </div>

            <!-- Thanh chuyển đổi qua lại giữa các tuần -->
            <div class="week-nav-control">
                <button type="button" class="btn btn-sm custom-btn-outline px-2 py-1" id="btnPrevWeek" title="Tuần trước">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>
                <span class="week-range-label fw-bold text-navy-dark" id="weekRangeText">
                    Tuần từ <?= date('d/m/Y', strtotime($initialMonday)) ?> - <?= date('d/m/Y', strtotime('+5 days', strtotime($initialMonday))) ?>
                </span>
                <button type="button" class="btn btn-sm custom-btn-outline px-2 py-1" id="btnNextWeek" title="Tuần sau">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>
                <button type="button" class="btn btn-sm btn-navy-bright px-3 py-1 ms-1" id="btnCurrentWeek">
                    Tuần hiện tại
                </button>
            </div>
        </div>

        <div class="p-4">
            <!-- 4 Thẻ thống kê chuyên cần toàn năm học -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="att-stat-box">
                        <span class="att-stat-num text-navy-dark"><?= $attSummary['co_mat'] ?></span>
                        <span class="att-stat-lbl">Tiết có mặt (cả năm)</span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="att-stat-box">
                        <span class="att-stat-num text-danger"><?= $attSummary['tong_vang'] ?></span>
                        <span class="att-stat-lbl">Tổng tiết vắng</span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="att-stat-box">
                        <span class="att-stat-num" style="color: #0284C7;"><?= $attSummary['co_phep'] ?></span>
                        <span class="att-stat-lbl">Vắng có phép</span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="att-stat-box">
                        <span class="att-stat-num text-danger"><?= $attSummary['khong_phep'] ?></span>
                        <span class="att-stat-lbl">Vắng không phép</span>
                    </div>
                </div>
            </div>

            <!-- Chú thích màu sắc trạng thái -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 small">
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="legend-swatch swatch-normal"></span> Có mặt / Bình thường
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="legend-swatch swatch-excused"></span> Vắng có phép
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="legend-swatch swatch-unexcused"></span> Vắng không phép
                    </span>
                </div>
            </div>

            <!-- Bảng Thời khóa biểu trong tuần -->
            <div class="table-responsive">
                <table class="table align-middle mb-0 weekly-tkb-table" id="weeklyAttendanceTable">
                    <thead>
                        <tr>
                            <th class="text-center" width="10%">Tiết / Thứ</th>
                            <th class="text-center" width="15%" id="thDay2">Thứ 2</th>
                            <th class="text-center" width="15%" id="thDay3">Thứ 3</th>
                            <th class="text-center" width="15%" id="thDay4">Thứ 4</th>
                            <th class="text-center" width="15%" id="thDay5">Thứ 5</th>
                            <th class="text-center" width="15%" id="thDay6">Thứ 6</th>
                            <th class="text-center" width="15%" id="thDay7">Thứ 7</th>
                        </tr>
                    </thead>
                    <tbody id="weeklyTkbBody">
                        <!-- Render tự động bằng JS để chuyển tuần mượt mà -->
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- THANH CHUYỂN ĐỔI HỌC KỲ CHO PHẦN KẾT QUẢ HỌC TẬP & PCNL -->
    <section class="dossier-period-bar mb-4">
        <form method="GET" action="student_detail.php" class="row g-3 align-items-end">
            <input type="hidden" name="id" value="<?= htmlspecialchars($ma_hs) ?>">
            <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl) ?>">
            <div class="col-md-4 col-sm-6">
                <label for="selectTerm" class="form-label fw-semibold text-navy-dark">Học kỳ đánh giá</label>
                <select id="selectTerm" name="hk" class="form-select custom-input editorial-input" onchange="this.form.submit()">
                    <option value="HK1" <?= $selectedTerm === 'HK1' ? 'selected' : '' ?>>Học kỳ 1</option>
                    <option value="HK2" <?= $selectedTerm === 'HK2' ? 'selected' : '' ?>>Học kỳ 2</option>
                </select>
            </div>
        </form>
    </section>

    <!-- ===================================================================== -->
    <!-- 2. KHU VỰC KẾT QUẢ HỌC TẬP CÁC MÔN                                    -->
    <!-- ===================================================================== -->
    <section class="dossier-section mb-4">
        <div class="dossier-section-head">
            <div>
                <span class="section-index">2</span>
                <h2 class="section-heading">Kết quả học tập các môn</h2>
            </div>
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
                            $htDg = $dataTerm['hinh_thuc_danh_gia'] ?? ($sub['mh_hinh_thuc'] ?? '');
                            $noScoreNeeded = isCommentOnlySubject($sub['ten_mon'], (string)$htDg, (int)$currentClass['khoi']);

                            $hasAnyInput = $dataTerm !== null && (
                                $dataTerm['diem_giua_ky'] !== null ||
                                !empty($dataTerm['muc_dat_giua_ky']) ||
                                $dataTerm['diem_cuoi_ky'] !== null ||
                                !empty($dataTerm['muc_dat_cuoi_ky']) ||
                                !empty($dataTerm['nhan_xet_cuoi_ky']) ||
                                !empty($dataTerm['nhan_xet_giua_ky'])
                            );
                        ?>
                            <tr>
                                <td class="fw-bold text-navy-dark"><?= htmlspecialchars($sub['ten_mon']) ?></td>

                                <?php if (!$hasAnyInput): ?>
                                    <td colspan="5" class="text-muted fst-italic">Chưa nhập điểm / đánh giá cho <?= $selectedTerm === 'HK1' ? 'Học kỳ 1' : 'Học kỳ 2' ?></td>
                                <?php else: ?>
                                    <td class="text-center fw-semibold">
                                        <?php if ($dataTerm['diem_giua_ky'] !== null && $dataTerm['diem_giua_ky'] !== ''): ?>
                                            <?= (string)round((float)$dataTerm['diem_giua_ky']) ?>
                                        <?php elseif ($noScoreNeeded): ?>
                                            <span class="text-muted fw-normal">-</span>
                                        <?php else: ?>
                                            <span class="text-muted fw-normal">Chưa nhập</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="text-center fw-semibold">
                                        <?= !empty($dataTerm['muc_dat_giua_ky']) ? htmlspecialchars(strtoupper(trim($dataTerm['muc_dat_giua_ky']))) : '-' ?>
                                    </td>

                                    <td class="text-center fw-semibold">
                                        <?php if ($dataTerm['diem_cuoi_ky'] !== null && $dataTerm['diem_cuoi_ky'] !== ''): ?>
                                            <?= (string)round((float)$dataTerm['diem_cuoi_ky']) ?>
                                        <?php elseif ($noScoreNeeded): ?>
                                            <span class="text-muted fw-normal">-</span>
                                        <?php else: ?>
                                            <span class="text-muted fw-normal">Chưa nhập</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="text-center fw-semibold">
                                        <?= !empty($dataTerm['muc_dat_cuoi_ky']) ? htmlspecialchars(strtoupper(trim($dataTerm['muc_dat_cuoi_ky']))) : '-' ?>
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
    <!-- 3. KHU VỰC ĐÁNH GIÁ PHẨM CHẤT VÀ NĂNG LỰC (CHIA 2 BÊN)                -->
    <!-- ===================================================================== -->
    <section class="dossier-section mb-4">
        <div class="dossier-section-head">
            <div>
                <span class="section-index">3</span>
                <h2 class="section-heading">Phẩm chất và năng lực</h2>
            </div>
        </div>

        <div class="p-4">
            <?php if (!$hasPcnlData): ?>
                <div class="empty-state-panel">
                    Chưa có dữ liệu đánh giá phẩm chất và năng lực của học sinh trong năm học <?= htmlspecialchars($selectedYear) ?>.
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="pcnl-group-card h-100">
                            <h3 class="pcnl-group-title">Phẩm chất</h3>
                            <?php if (empty($pcnlGroups['pham_chat'])): ?>
                                <div class="text-muted small py-2">Chưa có dữ liệu đánh giá phẩm chất trong kỳ này.</div>
                            <?php else: ?>
                                <div class="pcnl-item-list">
                                    <?php foreach ($pcnlGroups['pham_chat'] as $item):
                                        $eval = $item[$selectedTerm] ?? ($item['HK1'] ?? null);
                                    ?>
                                        <div class="pcnl-item-row">
                                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                                <span class="fw-bold text-navy-dark"><?= htmlspecialchars($item['ten']) ?></span>
                                                <div class="d-flex gap-3 small">
                                                    <span>GK: <strong><?= htmlspecialchars(!empty($eval['muc_gk']) ? $eval['muc_gk'] : '-') ?></strong></span>
                                                    <span>CK: <strong><?= htmlspecialchars(!empty($eval['muc_ck']) ? $eval['muc_ck'] : '-') ?></strong></span>
                                                </div>
                                            </div>
                                            <?php if (!empty($eval['nhan_xet'])): ?>
                                                <div class="small text-secondary"><?= htmlspecialchars($eval['nhan_xet']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="pcnl-group-card h-100">
                            <h3 class="pcnl-group-title">Năng lực</h3>
                            <?php if (empty($pcnlGroups['nang_luc'])): ?>
                                <div class="text-muted small py-2">Chưa có dữ liệu đánh giá năng lực trong kỳ này.</div>
                            <?php else: ?>
                                <div class="pcnl-item-list">
                                    <?php foreach ($pcnlGroups['nang_luc'] as $item):
                                        $eval = $item[$selectedTerm] ?? ($item['HK1'] ?? null);
                                    ?>
                                        <div class="pcnl-item-row">
                                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                                <span class="fw-bold text-navy-dark"><?= htmlspecialchars($item['ten']) ?></span>
                                                <div class="d-flex gap-3 small">
                                                    <span>GK: <strong><?= htmlspecialchars(!empty($eval['muc_gk']) ? $eval['muc_gk'] : '-') ?></strong></span>
                                                    <span>CK: <strong><?= htmlspecialchars(!empty($eval['muc_ck']) ? $eval['muc_ck'] : '-') ?></strong></span>
                                                </div>
                                            </div>
                                            <?php if (!empty($eval['nhan_xet'])): ?>
                                                <div class="small text-secondary"><?= htmlspecialchars($eval['nhan_xet']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const classTimetable = <?= json_encode($classTimetable, JSON_UNESCAPED_UNICODE) ?>;
    const attMap = <?= json_encode($attMapByDatePeriod, JSON_UNESCAPED_UNICODE) ?>;
    const maxPeriod = <?= (int)$maxPeriod ?>;
    const defaultMondayStr = <?= json_encode($initialMonday) ?>;
    const selectedYear = <?= json_encode($selectedYear) ?>;

    const yearParts = selectedYear.split('-');
    const fallbackStart = yearParts.length === 2 ? `${yearParts[0]}-09-05` : '2000-01-01';
    const fallbackEnd   = yearParts.length === 2 ? `${yearParts[1]}-05-31` : '2099-12-31';

    const schoolStartYmd = <?= json_encode(!empty($currentClass['nam_bat_dau']) ? date('Y-m-d', strtotime($currentClass['nam_bat_dau'])) : '') ?> || fallbackStart;
    const schoolEndYmd   = <?= json_encode(!empty($currentClass['nam_ket_thuc']) ? date('Y-m-d', strtotime($currentClass['nam_ket_thuc'])) : '') ?> || fallbackEnd;

    function parseYMD(ymd) {
        const p = ymd.split('-').map(Number);
        return new Date(p[0], p[1] - 1, p[2]);
    }

    function formatYMD(d) {
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    }

    function formatDM(d) {
        const day = String(d.getDate()).padStart(2, '0');
        const m = String(d.getMonth() + 1).padStart(2, '0');
        return `${day}/${m}`;
    }

    function formatDMY(d) {
        return `${formatDM(d)}/${d.getFullYear()}`;
    }

    function addDays(baseDate, days) {
        const d = new Date(baseDate.getTime());
        d.setDate(d.getDate() + days);
        return d;
    }

    function getMondayOf(ymd) {
        const d = parseYMD(ymd);
        const dow = d.getDay() === 0 ? 7 : d.getDay();
        return addDays(d, -(dow - 1));
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[m]);
    }

    const minMonday = getMondayOf(schoolStartYmd);
    const maxMonday = getMondayOf(schoolEndYmd);

    let currentMonday = parseYMD(defaultMondayStr);
    if (currentMonday < minMonday) currentMonday = new Date(minMonday.getTime());
    if (currentMonday > maxMonday) currentMonday = new Date(maxMonday.getTime());

    const tbody = document.getElementById('weeklyTkbBody');
    const weekRangeText = document.getElementById('weekRangeText');
    const btnPrevWeek = document.getElementById('btnPrevWeek');
    const btnNextWeek = document.getElementById('btnNextWeek');
    const btnCurrentWeek = document.getElementById('btnCurrentWeek');

    function renderWeek() {
        const weekDays = [];
        for (let offset = 0; offset < 6; offset++) {
            const dObj = addDays(currentMonday, offset);
            const thuNum = offset + 2;
            const ymd = formatYMD(dObj);
            const inSchoolTerm = (ymd >= schoolStartYmd && ymd <= schoolEndYmd);

            weekDays.push({
                thu: thuNum,
                dateObj: dObj,
                ymd: ymd,
                inSchoolTerm: inSchoolTerm
            });

            const thEl = document.getElementById(`thDay${thuNum}`);
            if (thEl) {
                thEl.innerHTML = `Thứ ${thuNum}<div class="fw-normal small opacity-75">${formatDM(dObj)}</div>`;
            }
        }

        if (weekRangeText) {
            weekRangeText.textContent = `Tuần từ ${formatDMY(weekDays[0].dateObj)} - ${formatDMY(weekDays[5].dateObj)}`;
        }

        if (btnPrevWeek) {
            btnPrevWeek.disabled = (addDays(currentMonday, -7) < minMonday);
        }
        if (btnNextWeek) {
            btnNextWeek.disabled = (addDays(currentMonday, 7) > maxMonday);
        }

        let rowsHtml = '';
        for (let period = 1; period <= maxPeriod; period++) {
            rowsHtml += `<tr>`;
            rowsHtml += `<td class="text-center fw-bold text-navy-dark tkb-period-col">Tiết ${period}</td>`;

            weekDays.forEach(day => {
                if (!day.inSchoolTerm) {
                    rowsHtml += `
                        <td class="tkb-cell text-center text-muted" style="background-color: var(--bg-surface-alt);">
                            <span style="font-size: 0.76rem;">Nghỉ hè</span>
                        </td>
                    `;
                    return;
                }

                const lesson = (classTimetable[day.thu] && classTimetable[day.thu][period]) ? classTimetable[day.thu][period] : null;
                const dayAtt = attMap[day.ymd] || {};
                const attInfo = dayAtt[period] || (lesson ? dayAtt[0] : null) || null;

                let cellClass = 'tkb-cell';
                if (attInfo) {
                    if (attInfo.type === 'unexcused') {
                        cellClass += ' tkb-cell-unexcused';
                    } else if (attInfo.type === 'excused') {
                        cellClass += ' tkb-cell-excused';
                    }
                }

                if (!lesson && !attInfo) {
                    rowsHtml += `<td class="${cellClass} text-center text-muted small">&mdash;</td>`;
                } else {
                    const subjectName = lesson ? lesson.ten_mon : 'Tiết học';
                    const teacherName = (lesson && lesson.giao_vien) ? `<div class="tkb-teacher-name">${escapeHtml(lesson.giao_vien)}</div>` : '';

                    let statusHtml = '';
                    if (attInfo) {
                        const statusClass = attInfo.type === 'unexcused'
                            ? 'tkb-status-unexcused'
                            : (attInfo.type === 'excused' ? 'tkb-status-excused' : 'tkb-status-present');
                        const noteTitle = attInfo.ghi_chu ? ` title="Ghi chú: ${escapeHtml(attInfo.ghi_chu)}"` : '';
                        statusHtml = `<div class="tkb-att-status ${statusClass}"${noteTitle}>${escapeHtml(attInfo.label)}</div>`;
                    } else {
                        statusHtml = `<div class="tkb-att-status tkb-status-none">Chưa điểm danh</div>`;
                    }

                    rowsHtml += `
                        <td class="${cellClass}">
                            <div class="tkb-subject-name">${escapeHtml(subjectName)}</div>
                            ${teacherName}
                            ${statusHtml}
                        </td>
                    `;
                }
            });

            rowsHtml += `</tr>`;
        }

        if (tbody) tbody.innerHTML = rowsHtml;
    }

    btnPrevWeek?.addEventListener('click', () => {
        const prev = addDays(currentMonday, -7);
        if (prev >= minMonday) {
            currentMonday = prev;
            renderWeek();
        }
    });

    btnNextWeek?.addEventListener('click', () => {
        const next = addDays(currentMonday, 7);
        if (next <= maxMonday) {
            currentMonday = next;
            renderWeek();
        }
    });

    btnCurrentWeek?.addEventListener('click', () => {
        let target = parseYMD(defaultMondayStr);
        if (target < minMonday) target = new Date(minMonday.getTime());
        if (target > maxMonday) target = new Date(maxMonday.getTime());
        currentMonday = target;
        renderWeek();
    });

    renderWeek();
});
</script>

<?php include '../includes/footer.php'; ?>