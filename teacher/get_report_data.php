<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || !in_array(strtoupper($_SESSION['role']), ['GV', 'BGH'])) {
    echo json_encode(['status' => 'error', 'message' => 'Không có quyền truy cập']);
    exit();
}

$ma_gv     = $_SESSION['user_id'];
$user_role = strtoupper($_SESSION['role']);
$nam_hoc   = $_GET['nam_hoc'] ?? '2026-2027';
$class_key = $_GET['class_key'] ?? '';
$ma_mon    = $_GET['ma_mon'] ?? 'ALL';
$hoc_ky    = $_GET['hoc_ky'] ?? 'HK1';

$parts = explode('|', $class_key);
if (count($parts) < 3) {
    echo json_encode(['status' => 'error', 'message' => 'Lớp học không hợp lệ']);
    exit();
}

$khoi = (int)$parts[0];
$nhom = $parts[1];
$stt  = (int)$parts[2];

// 1. Kiểm tra giáo viên có phải GVCN của lớp này không & lấy tên trường
$is_cn = false;
$ten_truong = '';
$sql_lop = "
    SELECT lh.chu_nhiem, t.ten_truong
    FROM lop_hoc lh
    LEFT JOIN truong t ON lh.ma_truong = t.ma_truong
    WHERE lh.ma_nam = ? AND lh.khoi = ? AND lh.ma_nhom_lop = ? AND lh.stt = ?
    LIMIT 1
";
$stmt_lop = mysqli_prepare($conn, $sql_lop);
mysqli_stmt_bind_param($stmt_lop, "sisi", $nam_hoc, $khoi, $nhom, $stt);
mysqli_stmt_execute($stmt_lop);
if ($row_lop = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_lop))) {
    $ten_truong = trim((string)($row_lop['ten_truong'] ?? ''));
    if (($row_lop['chu_nhiem'] ?? '') === $ma_gv) {
        $is_cn = true;
    }
}

$can_view_hoc_ba = ($is_cn || $user_role === 'BGH');

// 2. Lấy danh sách môn học theo phân quyền
if ($can_view_hoc_ba) {
    $sql_sub = "
        SELECT DISTINCT mh.ma_mon, mh.ten_mon
        FROM mon_hoc mh
        WHERE mh.ma_mon IN (
            SELECT DISTINCT ma_mon_hoc FROM thoi_khoa_bieu WHERE ma_nam = ? AND khoi = ? AND ma_nhom_lop = ? AND stt = ?
            UNION
            SELECT DISTINCT dgm.ma_mon_hoc FROM danh_gia_mon_hoc dgm
            JOIN hoc_sinh_lop hsl ON dgm.ma_hoc_sinh = hsl.ma_hoc_sinh AND dgm.ma_nam = hsl.ma_nam
            WHERE hsl.ma_nam = ? AND hsl.khoi = ? AND hsl.ma_nhom_lop = ? AND hsl.stt = ?
        )
        ORDER BY mh.ten_mon ASC
    ";
    $stmt_sub = mysqli_prepare($conn, $sql_sub);
    mysqli_stmt_bind_param($stmt_sub, "sisisisi", $nam_hoc, $khoi, $nhom, $stt, $nam_hoc, $khoi, $nhom, $stt);
} else {
    $sql_sub = "
        SELECT DISTINCT tkb.ma_mon_hoc AS ma_mon, mh.ten_mon
        FROM thoi_khoa_bieu tkb
        JOIN mon_hoc mh ON tkb.ma_mon_hoc = mh.ma_mon
        WHERE tkb.ma_can_bo = ? AND tkb.ma_nam = ? AND tkb.khoi = ? AND tkb.ma_nhom_lop = ? AND tkb.stt = ?
        ORDER BY mh.ten_mon ASC
    ";
    $stmt_sub = mysqli_prepare($conn, $sql_sub);
    mysqli_stmt_bind_param($stmt_sub, "ssisi", $ma_gv, $nam_hoc, $khoi, $nhom, $stt);
}
mysqli_stmt_execute($stmt_sub);
$allowed_subjects = mysqli_fetch_all(mysqli_stmt_get_result($stmt_sub), MYSQLI_ASSOC);

$subjectMap = [];
foreach ($allowed_subjects as $s) {
    $subjectMap[$s['ma_mon']] = $s['ten_mon'];
}

$targetSubjectCodes = array_keys($subjectMap);
if ($ma_mon !== 'ALL' && isset($subjectMap[$ma_mon])) {
    $targetSubjectCodes = [$ma_mon];
}

// 3. Lấy danh sách học sinh (kèm ngày sinh, giới tính cho báo cáo hành chính & Excel)
$sql_hs = "
    SELECT hsl.ma_hoc_sinh,
           CONCAT(nd.ho, ' ', nd.ten) AS ho_ten,
           nd.ngay_sinh,
           nd.gioi_tinh
    FROM hoc_sinh_lop hsl
    JOIN nguoi_dung nd ON hsl.ma_hoc_sinh = nd.ma_nguoi_dung
    WHERE hsl.ma_nam = ? AND hsl.khoi = ? AND hsl.ma_nhom_lop = ? AND hsl.stt = ?
    ORDER BY nd.ten ASC, nd.ho ASC
";
$stmt_hs = mysqli_prepare($conn, $sql_hs);
mysqli_stmt_bind_param($stmt_hs, "sisi", $nam_hoc, $khoi, $nhom, $stt);
mysqli_stmt_execute($stmt_hs);
$students = mysqli_fetch_all(mysqli_stmt_get_result($stmt_hs), MYSQLI_ASSOC);

// 3B. Lấy dữ liệu tổng hợp Học bạ cả năm (chỉ áp dụng cho GVCN / BGH)
$hocBaMap = [];
if ($can_view_hoc_ba && !empty($students)) {
    $sql_hb = "
        SELECT ma_hoc_sinh, ket_qua_ca_nam, danh_hieu, duoc_len_lop, da_chot
        FROM hoc_ba
        WHERE ma_nam = ? AND khoi = ? AND ma_nhom_lop = ? AND stt = ?
    ";
    $stmt_hb = mysqli_prepare($conn, $sql_hb);
    mysqli_stmt_bind_param($stmt_hb, "sisi", $nam_hoc, $khoi, $nhom, $stt);
    mysqli_stmt_execute($stmt_hb);
    foreach (mysqli_fetch_all(mysqli_stmt_get_result($stmt_hb), MYSQLI_ASSOC) as $hb) {
        $hocBaMap[$hb['ma_hoc_sinh']] = $hb;
    }
}

$studentNames = [];
$studentTermSummary = [];
$reportStudents = [];

foreach ($students as $st) {
    $id = $st['ma_hoc_sinh'];
    $studentNames[$id] = $st['ho_ten'];
    $studentTermSummary[$id] = [
        'ma_hoc_sinh' => $id,
        'ho_ten'      => $st['ho_ten'],
        'count_t'     => 0,
        'count_h'     => 0,
        'count_c'     => 0,
        'mon_c'       => []
    ];

    $ngaySinhFormatted = '';
    if (!empty($st['ngay_sinh']) && $st['ngay_sinh'] !== '0000-00-00') {
        $ts = strtotime($st['ngay_sinh']);
        if ($ts !== false) {
            $ngaySinhFormatted = date('d/m/Y', $ts);
        }
    }

    $gtRaw = trim((string)($st['gioi_tinh'] ?? ''));
    $gtLower = mb_strtolower($gtRaw, 'UTF-8');
    if (in_array($gtLower, ['nam', 'm', 'male', '1'], true)) {
        $gioiTinhFormatted = 'Nam';
    } elseif (in_array($gtLower, ['nữ', 'nu', 'f', 'female', '0'], true)) {
        $gioiTinhFormatted = 'Nữ';
    } else {
        $gioiTinhFormatted = $gtRaw;
    }

    $kqGiaoDuc = '';
    $danhHieu = '';
    $duocLenLop = false;
    if ($can_view_hoc_ba && isset($hocBaMap[$id])) {
        $kqGiaoDuc = trim((string)($hocBaMap[$id]['ket_qua_ca_nam'] ?? ''));
        $danhHieu  = trim((string)($hocBaMap[$id]['danh_hieu'] ?? ''));
        if ($hocBaMap[$id]['duoc_len_lop'] !== null && (int)$hocBaMap[$id]['duoc_len_lop'] === 1) {
            $duocLenLop = true;
        }
    }

    $reportStudents[] = [
        'ma_hoc_sinh'      => $id,
        'ho_ten'           => $st['ho_ten'],
        'ngay_sinh'        => $ngaySinhFormatted,
        'gioi_tinh'        => $gioiTinhFormatted,
        'ket_qua_giao_duc' => $kqGiaoDuc,
        'danh_hieu'        => $danhHieu,
        'duoc_len_lop'     => $duocLenLop
    ];
}

// 4. Tổng hợp mức đạt môn học theo Thông tư 27 (Chỉ dùng T, H, C)
$subjectStats = [];
foreach ($targetSubjectCodes as $code) {
    $subjectStats[$code] = ['ten_mon' => $subjectMap[$code], 'T' => 0, 'H' => 0, 'C' => 0];
}

$termCompare = [
    'HK1' => ['T' => 0, 'H' => 0, 'C' => 0],
    'HK2' => ['T' => 0, 'H' => 0, 'C' => 0]
];

$totalPass = 0;
$totalFail = 0;
$countT = 0;
$countC = 0;
$studentGrades = [];

if (!empty($targetSubjectCodes) && !empty($studentNames)) {
    $inSubjects = "'" . implode("','", array_map(fn($c) => mysqli_real_escape_string($conn, $c), $targetSubjectCodes)) . "'";
    $inStudents = "'" . implode("','", array_map(fn($s) => mysqli_real_escape_string($conn, $s), array_keys($studentNames))) . "'";

    $sql_dgm = "
        SELECT ma_hoc_sinh, ma_mon_hoc, hoc_ky, muc_dat_cuoi_ky, diem_cuoi_ky
        FROM danh_gia_mon_hoc
        WHERE ma_nam = ? AND ma_mon_hoc IN ($inSubjects) AND ma_hoc_sinh IN ($inStudents)
    ";
    $stmt_dgm = mysqli_prepare($conn, $sql_dgm);
    mysqli_stmt_bind_param($stmt_dgm, "s", $nam_hoc);
    mysqli_stmt_execute($stmt_dgm);
    $rows_dgm = mysqli_fetch_all(mysqli_stmt_get_result($stmt_dgm), MYSQLI_ASSOC);

    foreach ($rows_dgm as $r) {
        $hs   = $r['ma_hoc_sinh'];
        $mon  = $r['ma_mon_hoc'];
        $hk   = strtoupper(trim($r['hoc_ky']));
        $muc  = strtoupper(trim((string)($r['muc_dat_cuoi_ky'] ?? '')));
        $diem = ($r['diem_cuoi_ky'] !== null && $r['diem_cuoi_ky'] !== '') ? (float)$r['diem_cuoi_ky'] : null;

        if ($muc === '' && $diem !== null) {
            if ($diem >= 8) $muc = 'T';
            elseif ($diem >= 5) $muc = 'H';
            else $muc = 'C';
        }

        if (in_array($muc, ['T', 'H', 'C'])) {
            if (isset($termCompare[$hk])) {
                $termCompare[$hk][$muc]++;
            }
            if ($hk === $hoc_ky) {
                $subjectStats[$mon][$muc]++;
                if ($muc === 'T') {
                    $countT++;
                    $studentTermSummary[$hs]['count_t']++;
                } elseif ($muc === 'H') {
                    $studentTermSummary[$hs]['count_h']++;
                } elseif ($muc === 'C') {
                    $totalFail++;
                    $countC++;
                    $studentTermSummary[$hs]['count_c']++;
                    $studentTermSummary[$hs]['mon_c'][] = $subjectMap[$mon] ?? $mon;
                }

                if ($muc !== 'C') {
                    $totalPass++;
                }
            }
        }

        $studentGrades[$hs][$mon][$hk] = $muc;
    }
}

// 4B. Lấy thêm dữ liệu Phẩm chất & Năng lực (danh_gia_pcnl)
$holisticUp   = [];
$holisticDown = [];
$traitRankMap = ['C' => 1, 'Đ' => 2, 'D' => 2, 'T' => 3];

if (!empty($studentNames)) {
    $inStudents = "'" . implode("','", array_map(fn($s) => mysqli_real_escape_string($conn, $s), array_keys($studentNames))) . "'";

    $chkPCNL = mysqli_query($conn, "SHOW TABLES LIKE 'danh_gia_pcnl'");
    if ($chkPCNL && mysqli_num_rows($chkPCNL) > 0) {
        $sql_pcnl = "
            SELECT dg.ma_hoc_sinh, dg.ma_pcnl, COALESCE(pcnl.ten_pcnl, dg.ma_pcnl) AS ten_pcnl, dg.hoc_ky, dg.muc_dat_cuoi_ky
            FROM danh_gia_pcnl dg
            LEFT JOIN pham_chat_nang_luc pcnl ON dg.ma_pcnl = pcnl.ma_pcnl
            WHERE dg.ma_nam = ? AND dg.ma_hoc_sinh IN ($inStudents)
        ";
        $stmt_pcnl = @mysqli_prepare($conn, $sql_pcnl);
        if ($stmt_pcnl) {
            mysqli_stmt_bind_param($stmt_pcnl, "s", $nam_hoc);
            mysqli_stmt_execute($stmt_pcnl);
            $pcnlMap = [];
            foreach (mysqli_fetch_all(mysqli_stmt_get_result($stmt_pcnl), MYSQLI_ASSOC) as $row) {
                $hk = strtoupper(trim($row['hoc_ky']));
                $pcnlMap[$row['ma_hoc_sinh']][$row['ma_pcnl']]['name'] = $row['ten_pcnl'];
                $pcnlMap[$row['ma_hoc_sinh']][$row['ma_pcnl']][$hk] = mb_strtoupper(trim((string)($row['muc_dat_cuoi_ky'] ?? '')), 'UTF-8');
            }
            foreach ($pcnlMap as $hs => $items) {
                foreach ($items as $code => $item) {
                    if (isset($item['HK1'], $item['HK2'])) {
                        $r1 = $traitRankMap[$item['HK1']] ?? 0;
                        $r2 = $traitRankMap[$item['HK2']] ?? 0;
                        if ($r1 > 0 && $r2 > 0) {
                            $prefix = str_starts_with(strtoupper($code), 'PC') ? 'PC' : 'NL';
                            if ($r2 > $r1) $holisticUp[$hs][] = "{$prefix}: {$item['name']} ({$item['HK1']}→{$item['HK2']})";
                            elseif ($r2 < $r1) $holisticDown[$hs][] = "{$prefix}: {$item['name']} ({$item['HK1']}→{$item['HK2']})";
                        }
                    }
                }
            }
        }
    }
}

// 5. So sánh HK1 -> HK2 theo mức đạt & Tổng hợp học sinh tiến bộ toàn diện
$rankMap = ['C' => 1, 'H' => 2, 'T' => 3];
$trends = [];
$improvedCount = 0;
$declinedCount = 0;
$stableCount   = 0;

$holisticImprovedStudents = [];
$holisticDeclinedStudents = [];

$subjectTrendChart = [];
foreach ($targetSubjectCodes as $code) {
    $subjectTrendChart[$code] = [
        'ten_mon' => $subjectMap[$code],
        'up'      => 0,
        'down'    => 0
    ];
}

foreach ($students as $st) {
    $hs = $st['ma_hoc_sinh'];
    $mons = $studentGrades[$hs] ?? [];

    $hsUpCount   = 0;
    $hsDownCount = 0;
    $hasPair     = false;
    $upDetails   = [];
    $downDetails = [];

    foreach ($mons as $mon => $terms) {
        if (isset($terms['HK1']) && isset($terms['HK2'])) {
            $m1 = $terms['HK1'];
            $m2 = $terms['HK2'];
            $r1 = $rankMap[$m1] ?? 0;
            $r2 = $rankMap[$m2] ?? 0;

            if ($r1 === 0 || $r2 === 0) continue;
            $hasPair = true;

            $trend = 'SAME';
            if ($r2 > $r1) {
                $trend = 'UP';
                $hsUpCount++;
                $upDetails[] = ($subjectMap[$mon] ?? $mon) . " ({$m1}→{$m2})";
                if (isset($subjectTrendChart[$mon])) $subjectTrendChart[$mon]['up']++;
            } elseif ($r2 < $r1) {
                $trend = 'DOWN';
                $hsDownCount++;
                $downDetails[] = ($subjectMap[$mon] ?? $mon) . " ({$m1}→{$m2})";
                if (isset($subjectTrendChart[$mon])) $subjectTrendChart[$mon]['down']++;
            }

            if ($trend !== 'SAME') {
                $trends[] = [
                    'ma_hoc_sinh' => $hs,
                    'ho_ten'      => $studentNames[$hs] ?? $hs,
                    'ten_mon'     => $subjectMap[$mon] ?? $mon,
                    'hk1_text'    => $m1,
                    'hk2_text'    => $m2,
                    'trend'       => $trend
                ];
            }
        }
    }

    if ($hasPair) {
        if ($hsDownCount > 0 && $hsDownCount >= $hsUpCount) {
            $declinedCount++;
        } elseif ($hsUpCount > 0) {
            $improvedCount++;
        } else {
            $stableCount++;
        }
    }

    $allUp   = array_merge($upDetails, $holisticUp[$hs] ?? []);
    $allDown = array_merge($downDetails, $holisticDown[$hs] ?? []);

    if (!empty($allUp) && empty($allDown)) {
        $holisticImprovedStudents[] = [
            'ma_hoc_sinh' => $hs,
            'ho_ten'      => $studentNames[$hs] ?? $hs,
            'up_count'    => count($allUp),
            'highlights'  => $allUp
        ];
    } elseif (!empty($allDown)) {
        $holisticDeclinedStudents[] = [
            'ma_hoc_sinh' => $hs,
            'ho_ten'      => $studentNames[$hs] ?? $hs,
            'down_count'  => count($allDown),
            'highlights'  => $allDown
        ];
    }
}

usort($holisticImprovedStudents, fn($a, $b) => $b['up_count'] <=> $a['up_count']);
usort($holisticDeclinedStudents, fn($a, $b) => $b['down_count'] <=> $a['down_count']);

// 6. Chuyên cần (Chỉ dành cho GVCN / BGH)
$attendanceData = null;
if ($can_view_hoc_ba) {
    $monthlyAbsence = array_fill(1, 12, 0);
    $studentAbsence = [];
    foreach ($students as $st) {
        $studentAbsence[$st['ma_hoc_sinh']] = [
            'ma_hoc_sinh' => $st['ma_hoc_sinh'],
            'ho_ten'      => $st['ho_ten'],
            'co_phep'     => 0,
            'khong_phep'  => 0,
            'tong_nghi'   => 0,
            'ngay_nghi'   => []
        ];
    }

    $chkTable = mysqli_query($conn, "SHOW TABLES LIKE 'diem_danh'");
    if ($chkTable && mysqli_num_rows($chkTable) > 0 && !empty($studentAbsence)) {
        $inStudents = "'" . implode("','", array_map(fn($s) => mysqli_real_escape_string($conn, $s), array_keys($studentAbsence))) . "'";
        $sql_dd = "
            SELECT ma_hoc_sinh, ngay, trang_thai
            FROM diem_danh
            WHERE ma_nam = ? AND ma_hoc_sinh IN ($inStudents)
              AND LOWER(TRIM(trang_thai)) NOT IN ('có mặt', 'co mat', 'cm', '1')
            ORDER BY ngay ASC
        ";
        $stmt_dd = @mysqli_prepare($conn, $sql_dd);
        if ($stmt_dd) {
            mysqli_stmt_bind_param($stmt_dd, "s", $nam_hoc);
            mysqli_stmt_execute($stmt_dd);
            $rows_dd = mysqli_fetch_all(mysqli_stmt_get_result($stmt_dd), MYSQLI_ASSOC);

            foreach ($rows_dd as $d) {
                $hs = $d['ma_hoc_sinh'];
                $stText = mb_strtolower(trim($d['trang_thai']));
                $month = (int)date('n', strtotime($d['ngay']));
                if (isset($monthlyAbsence[$month])) {
                    $monthlyAbsence[$month]++;
                }
                if (isset($studentAbsence[$hs])) {
                    $studentAbsence[$hs]['tong_nghi']++;
                    if (str_contains($stText, 'không') || str_contains($stText, 'khong') || $stText === 'kp') {
                        $studentAbsence[$hs]['khong_phep']++;
                    } else {
                        $studentAbsence[$hs]['co_phep']++;
                    }
                    $studentAbsence[$hs]['ngay_nghi'][] = date('d/m/Y', strtotime($d['ngay'])) . " ({$d['trang_thai']})";
                }
            }
        }
    }

    $attendanceList = array_values($studentAbsence);
    usort($attendanceList, fn($a, $b) => $b['tong_nghi'] <=> $a['tong_nghi']);

    $attendanceData = [
        'monthly'  => array_values($monthlyAbsence),
        'students' => $attendanceList
    ];
}

echo json_encode([
    'status'              => 'success',
    'is_cn'               => $is_cn,
    'can_view_hoc_ba'     => $can_view_hoc_ba,
    'ten_truong'          => $ten_truong,
    'subjects'            => $allowed_subjects,
    'total_students'      => count($students),
    'report_students'     => $reportStudents,
    'pass_fail'           => ['pass' => $totalPass, 'fail' => $totalFail],
    'count_t'             => $countT,
    'count_c'             => $countC,
    'subject_stats'       => array_values($subjectStats),
    'student_summary'     => ['students' => array_values($studentTermSummary)],
    'term_compare'        => $termCompare,
    'subject_trend_chart' => array_values($subjectTrendChart),
    'improved_count'      => $improvedCount,
    'declined_count'      => $declinedCount,
    'stable_count'        => $stableCount,
    'holistic_improved'   => $holisticImprovedStudents,
    'holistic_declined'   => $holisticDeclinedStudents,
    'trends'              => $trends,
    'attendance'          => $attendanceData
], JSON_UNESCAPED_UNICODE);