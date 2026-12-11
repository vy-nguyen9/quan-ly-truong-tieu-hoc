<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || !in_array(strtoupper($_SESSION['role']), ['GV', 'BGH'])) {
    echo json_encode(['status' => 'error', 'message' => 'Không có quyền truy cập']);
    exit();
}

$ma_gv     = $_SESSION['user_id'];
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

// 1. Kiểm tra giáo viên có phải GVCN của lớp này không
$is_cn = false;
$sql_cn = "SELECT 1 FROM lop_hoc WHERE chu_nhiem = ? AND ma_nam = ? AND khoi = ? AND ma_nhom_lop = ? AND stt = ? LIMIT 1";
$stmt_cn = mysqli_prepare($conn, $sql_cn);
mysqli_stmt_bind_param($stmt_cn, "ssisi", $ma_gv, $nam_hoc, $khoi, $nhom, $stt);
mysqli_stmt_execute($stmt_cn);
if (mysqli_num_rows(mysqli_stmt_get_result($stmt_cn)) > 0) {
    $is_cn = true;
}

// 2. Lấy danh sách môn học theo phân quyền
if ($is_cn) {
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

// 3. Lấy danh sách học sinh
$sql_hs = "
    SELECT hsl.ma_hoc_sinh, CONCAT(nd.ho, ' ', nd.ten) AS ho_ten
    FROM hoc_sinh_lop hsl
    JOIN nguoi_dung nd ON hsl.ma_hoc_sinh = nd.ma_nguoi_dung
    WHERE hsl.ma_nam = ? AND hsl.khoi = ? AND hsl.ma_nhom_lop = ? AND hsl.stt = ?
    ORDER BY nd.ten ASC, nd.ho ASC
";
$stmt_hs = mysqli_prepare($conn, $sql_hs);
mysqli_stmt_bind_param($stmt_hs, "sisi", $nam_hoc, $khoi, $nhom, $stt);
mysqli_stmt_execute($stmt_hs);
$students = mysqli_fetch_all(mysqli_stmt_get_result($stmt_hs), MYSQLI_ASSOC);

$studentNames = [];
$studentTermSummary = [];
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

// 4B. Lấy thêm dữ liệu Phẩm chất & Năng lực để tổng hợp tiến bộ toàn diện mọi mặt
$holisticUp   = []; // [$hs][] = 'Phẩm chất: ...'
$holisticDown = []; // [$hs][] = 'Năng lực: ...'
$traitRankMap = ['C' => 1, 'Đ' => 2, 'D' => 2, 'T' => 3];

if (!empty($studentNames)) {
    $inStudents = "'" . implode("','", array_map(fn($s) => mysqli_real_escape_string($conn, $s), array_keys($studentNames))) . "'";

    // Kiểm tra bảng danh_gia_pham_chat
    $chkPC = mysqli_query($conn, "SHOW TABLES LIKE 'danh_gia_pham_chat'");
    if ($chkPC && mysqli_num_rows($chkPC) > 0) {
        $sql_pc = "
            SELECT dgpc.ma_hoc_sinh, dgpc.ma_pham_chat, COALESCE(pc.ten_pham_chat, dgpc.ma_pham_chat) AS ten_pc, dgpc.hoc_ky, dgpc.muc_dat
            FROM danh_gia_pham_chat dgpc
            LEFT JOIN pham_chat pc ON dgpc.ma_pham_chat = pc.ma_pham_chat
            WHERE dgpc.ma_nam = ? AND dgpc.ma_hoc_sinh IN ($inStudents)
        ";
        $stmt_pc = @mysqli_prepare($conn, $sql_pc);
        if ($stmt_pc) {
            mysqli_stmt_bind_param($stmt_pc, "s", $nam_hoc);
            mysqli_stmt_execute($stmt_pc);
            $pcMap = [];
            foreach (mysqli_fetch_all(mysqli_stmt_get_result($stmt_pc), MYSQLI_ASSOC) as $row) {
                $hk = strtoupper(trim($row['hoc_ky']));
                $pcMap[$row['ma_hoc_sinh']][$row['ma_pham_chat']]['name'] = $row['ten_pc'];
                $pcMap[$row['ma_hoc_sinh']][$row['ma_pham_chat']][$hk] = mb_strtoupper(trim((string)$row['muc_dat']), 'UTF-8');
            }
            foreach ($pcMap as $hs => $items) {
                foreach ($items as $item) {
                    if (isset($item['HK1'], $item['HK2'])) {
                        $r1 = $traitRankMap[$item['HK1']] ?? 0;
                        $r2 = $traitRankMap[$item['HK2']] ?? 0;
                        if ($r1 > 0 && $r2 > 0) {
                            if ($r2 > $r1) $holisticUp[$hs][] = "PC: {$item['name']} ({$item['HK1']}→{$item['HK2']})";
                            elseif ($r2 < $r1) $holisticDown[$hs][] = "PC: {$item['name']} ({$item['HK1']}→{$item['HK2']})";
                        }
                    }
                }
            }
        }
    }

    // Kiểm tra bảng danh_gia_nang_luc
    $chkNL = mysqli_query($conn, "SHOW TABLES LIKE 'danh_gia_nang_luc'");
    if ($chkNL && mysqli_num_rows($chkNL) > 0) {
        $sql_nl = "
            SELECT dgnl.ma_hoc_sinh, dgnl.ma_nang_luc, COALESCE(nl.ten_nang_luc, dgnl.ma_nang_luc) AS ten_nl, dgnl.hoc_ky, dgnl.muc_dat
            FROM danh_gia_nang_luc dgnl
            LEFT JOIN nang_luc nl ON dgnl.ma_nang_luc = nl.ma_nang_luc
            WHERE dgnl.ma_nam = ? AND dgnl.ma_hoc_sinh IN ($inStudents)
        ";
        $stmt_nl = @mysqli_prepare($conn, $sql_nl);
        if ($stmt_nl) {
            mysqli_stmt_bind_param($stmt_nl, "s", $nam_hoc);
            mysqli_stmt_execute($stmt_nl);
            $nlMap = [];
            foreach (mysqli_fetch_all(mysqli_stmt_get_result($stmt_nl), MYSQLI_ASSOC) as $row) {
                $hk = strtoupper(trim($row['hoc_ky']));
                $nlMap[$row['ma_hoc_sinh']][$row['ma_nang_luc']]['name'] = $row['ten_nl'];
                $nlMap[$row['ma_hoc_sinh']][$row['ma_nang_luc']][$hk] = mb_strtoupper(trim((string)$row['muc_dat']), 'UTF-8');
            }
            foreach ($nlMap as $hs => $items) {
                foreach ($items as $item) {
                    if (isset($item['HK1'], $item['HK2'])) {
                        $r1 = $traitRankMap[$item['HK1']] ?? 0;
                        $r2 = $traitRankMap[$item['HK2']] ?? 0;
                        if ($r1 > 0 && $r2 > 0) {
                            if ($r2 > $r1) $holisticUp[$hs][] = "NL: {$item['name']} ({$item['HK1']}→{$item['HK2']})";
                            elseif ($r2 < $r1) $holisticDown[$hs][] = "NL: {$item['name']} ({$item['HK1']}→{$item['HK2']})";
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

    // Tổng hợp mọi mặt (Môn học + Phẩm chất + Năng lực)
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

// 6. Chuyên cần (Chỉ dành cho GVCN)
$attendanceData = null;
if ($is_cn) {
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
    'subjects'            => $allowed_subjects,
    'total_students'      => count($students),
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