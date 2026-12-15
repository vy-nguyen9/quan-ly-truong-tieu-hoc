<?php
ob_start();
session_start();
ini_set('display_errors', 0);
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json; charset=utf-8');

require_once '../config/database.php';

function sendJson($payload) {
    if (ob_get_length()) ob_clean();
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit();
}

function tableExists($conn, $table) {
    $safe = mysqli_real_escape_string($conn, $table);
    $res = mysqli_query($conn, "SHOW TABLES LIKE '$safe'");
    return $res && mysqli_num_rows($res) > 0;
}

function getTableColumns($conn, $table) {
    $cols = [];
    if (!tableExists($conn, $table)) return $cols;
    $res = mysqli_query($conn, "SHOW COLUMNS FROM `$table`");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $cols[] = $row['Field'];
        }
    }
    return $cols;
}

if (!isset($_SESSION['user_id']) || !in_array(strtoupper($_SESSION['role'] ?? ''), ['GV', 'BGH'])) {
    sendJson(['status' => 'error', 'message' => 'Phiên đăng nhập hết hạn hoặc không có quyền truy cập.']);
}

$ma_gv   = $_SESSION['user_id'];
$ma_hs   = trim($_GET['ma_hs'] ?? '');
$nam_hoc = trim($_GET['nam_hoc'] ?? '2026-2027');

if ($ma_hs === '') {
    sendJson(['status' => 'error', 'message' => 'Thiếu mã học sinh.']);
}

// 1. Kiểm tra quyền GVCN
$sql_check = "
    SELECT hsl.khoi, hsl.ma_nhom_lop, hsl.stt, CONCAT(hsl.khoi, hsl.ma_nhom_lop, hsl.stt) AS ten_lop, hsl.ngay_vao_lop
    FROM hoc_sinh_lop hsl
    JOIN lop_hoc lh ON hsl.ma_nam = lh.ma_nam AND hsl.khoi = lh.khoi AND hsl.ma_nhom_lop = lh.ma_nhom_lop AND hsl.stt = lh.stt AND hsl.ma_truong = lh.ma_truong
    WHERE hsl.ma_hoc_sinh = ? AND lh.chu_nhiem = ? AND hsl.ma_nam = ?
    LIMIT 1
";
$stmt_check = mysqli_prepare($conn, $sql_check);
if (!$stmt_check) {
    sendJson(['status' => 'error', 'message' => 'Lỗi truy vấn lớp học: ' . mysqli_error($conn)]);
}
mysqli_stmt_bind_param($stmt_check, "sss", $ma_hs, $ma_gv, $nam_hoc);
mysqli_stmt_execute($stmt_check);
$lop_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));

if (!$lop_info) {
    sendJson(['status' => 'error', 'message' => 'Bạn không có quyền xem hồ sơ học sinh này.']);
}

// 2. Thông tin cá nhân + Đầy đủ các loại địa chỉ
$sql_info = "
    SELECT nd.ma_nguoi_dung, nd.ho, nd.ten, nd.ngay_sinh, nd.gioi_tinh, nd.so_cccd, nd.sdt, nd.email, nd.anh_dai_dien,
           dt.ten_dan_toc, qt.ten_quoc_tich, dtr.ten_diem
    FROM nguoi_dung nd
    LEFT JOIN hoc_sinh hs ON nd.ma_nguoi_dung = hs.ma_nguoi_dung
    LEFT JOIN dan_toc dt ON nd.ma_dan_toc = dt.ma_dan_toc
    LEFT JOIN quoc_tich qt ON nd.ma_quoc_tich = qt.ma_quoc_tich
    LEFT JOIN diem_truong dtr ON hs.ma_diem_truong = dtr.ma_diem_truong
    WHERE nd.ma_nguoi_dung = ?
    LIMIT 1
";
$stmt_info = mysqli_prepare($conn, $sql_info);
if (!$stmt_info) {
    sendJson(['status' => 'error', 'message' => 'Lỗi truy vấn thông tin cá nhân: ' . mysqli_error($conn)]);
}
mysqli_stmt_bind_param($stmt_info, "s", $ma_hs);
mysqli_stmt_execute($stmt_info);
$profile = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_info)) ?: [];

// Truy vấn tất cả loại địa chỉ (không trả về mã loại địa chỉ)
$sql_dc_all = "
    SELECT ldc.ten_loai_dia_chi, dc.so_nha_ten_duong, xp.ten_xa_phuong, tt.ten_tinh_thanh
    FROM loai_dia_chi ldc
    LEFT JOIN dia_chi_chi_tiet dc ON ldc.ma_loai_dia_chi = dc.ma_loai_dia_chi AND dc.ma_nguoi_dung = ?
    LEFT JOIN xa_phuong xp ON dc.ma_xa_phuong = xp.ma_xa_phuong
    LEFT JOIN tinh_thanh tt ON dc.ma_tinh_thanh = tt.ma_tinh_thanh
    ORDER BY ldc.ma_loai_dia_chi ASC
";
$stmt_dc_all = mysqli_prepare($conn, $sql_dc_all);
mysqli_stmt_bind_param($stmt_dc_all, "s", $ma_hs);
mysqli_stmt_execute($stmt_dc_all);
$res_dc_all = mysqli_stmt_get_result($stmt_dc_all);

$danh_sach_dia_chi = [];
$dia_chi_lines = [];
while ($r_dc = mysqli_fetch_assoc($res_dc_all)) {
    $parts = array_filter([
        $r_dc['so_nha_ten_duong'] ?? '',
        $r_dc['ten_xa_phuong'] ?? '',
        $r_dc['ten_tinh_thanh'] ?? ''
    ]);
    $text_dc = !empty($parts) ? implode(', ', $parts) : 'Chưa cập nhật';
    $danh_sach_dia_chi[] = [
        'ten_loai' => $r_dc['ten_loai_dia_chi'],
        'dia_chi'  => $text_dc
    ];
    $dia_chi_lines[] = $r_dc['ten_loai_dia_chi'] . ': ' . $text_dc;
}

$personal = [
    'ma_hs'             => $profile['ma_nguoi_dung'] ?? $ma_hs,
    'ho_ten'            => trim(($profile['ho'] ?? '') . ' ' . ($profile['ten'] ?? '')),
    'ngay_sinh'         => !empty($profile['ngay_sinh']) ? date('d/m/Y', strtotime($profile['ngay_sinh'])) : '---',
    'gioi_tinh'         => $profile['gioi_tinh'] ?? '---',
    'so_cccd'           => $profile['so_cccd'] ?? '---',
    'sdt'               => $profile['sdt'] ?? '---',
    'email'             => $profile['email'] ?? '---',
    'dan_toc'           => $profile['ten_dan_toc'] ?? '---',
    'quoc_tich'         => $profile['ten_quoc_tich'] ?? '---',
    'diem_truong'       => $profile['ten_diem'] ?? '---',
    'ten_lop'           => $lop_info['ten_lop'],
    'ngay_vao_lop'      => !empty($lop_info['ngay_vao_lop']) ? date('d/m/Y', strtotime($lop_info['ngay_vao_lop'])) : '---',
    'dia_chi'           => !empty($dia_chi_lines) ? implode(' | ', $dia_chi_lines) : '---',
    'danh_sach_dia_chi' => $danh_sach_dia_chi,
    'anh_dai_dien'      => $profile['anh_dai_dien'] ?? ''
];

// 3. Kết quả học tập các môn & Đối chiếu qua các học kỳ
$subjectsMap = [];
$termSummary = [
    'HK1' => ['T' => 0, 'H' => 0, 'C' => 0, 'tong_diem' => 0, 'so_mon_diem' => 0],
    'HK2' => ['T' => 0, 'H' => 0, 'C' => 0, 'tong_diem' => 0, 'so_mon_diem' => 0]
];

if (tableExists($conn, 'danh_gia_mon_hoc') && tableExists($conn, 'mon_hoc')) {
    $dgmCols = getTableColumns($conn, 'danh_gia_mon_hoc');
    $selGkDiem = in_array('diem_giua_ky', $dgmCols) ? 'dgm.diem_giua_ky' : 'NULL AS diem_giua_ky';
    $selGkMuc  = in_array('muc_dat_giua_ky', $dgmCols) ? 'dgm.muc_dat_giua_ky' : 'NULL AS muc_dat_giua_ky';
    $selGkNx   = in_array('nhan_xet_giua_ky', $dgmCols) ? 'dgm.nhan_xet_giua_ky' : 'NULL AS nhan_xet_giua_ky';
    $selCkDiem = in_array('diem_cuoi_ky', $dgmCols) ? 'dgm.diem_cuoi_ky' : 'NULL AS diem_cuoi_ky';
    $selCkMuc  = in_array('muc_dat_cuoi_ky', $dgmCols) ? 'dgm.muc_dat_cuoi_ky' : 'NULL AS muc_dat_cuoi_ky';
    $selNx     = in_array('nhan_xet_cuoi_ky', $dgmCols) ? 'dgm.nhan_xet_cuoi_ky' : (in_array('nhan_xet', $dgmCols) ? 'dgm.nhan_xet AS nhan_xet_cuoi_ky' : 'NULL AS nhan_xet_cuoi_ky');

    $sql_dgm = "
        SELECT dgm.ma_mon_hoc, mh.ten_mon, dgm.hoc_ky,
               $selGkDiem, $selGkMuc, $selGkNx, $selCkDiem, $selCkMuc, $selNx
        FROM danh_gia_mon_hoc dgm
        JOIN mon_hoc mh ON dgm.ma_mon_hoc = mh.ma_mon
        WHERE dgm.ma_hoc_sinh = ? AND dgm.ma_nam = ?
        ORDER BY mh.ten_mon ASC, dgm.hoc_ky ASC
    ";
    $stmt_dgm = mysqli_prepare($conn, $sql_dgm);
    if ($stmt_dgm) {
        mysqli_stmt_bind_param($stmt_dgm, "ss", $ma_hs, $nam_hoc);
        mysqli_stmt_execute($stmt_dgm);
        $rows_dgm = mysqli_fetch_all(mysqli_stmt_get_result($stmt_dgm), MYSQLI_ASSOC);

        foreach ($rows_dgm as $r) {
            $mon = $r['ma_mon_hoc'];
            $hk  = strtoupper(trim($r['hoc_ky'] ?? ''));
            if (!isset($subjectsMap[$mon])) {
                $subjectsMap[$mon] = [
                    'ma_mon'  => $mon,
                    'ten_mon' => $r['ten_mon'],
                    'HK1'     => null,
                    'HK2'     => null
                ];
            }

            $muc  = strtoupper(trim((string)($r['muc_dat_cuoi_ky'] ?? '')));
            $diem = ($r['diem_cuoi_ky'] !== null && $r['diem_cuoi_ky'] !== '') ? (float)$r['diem_cuoi_ky'] : null;
            $diemGk = ($r['diem_giua_ky'] !== null && $r['diem_giua_ky'] !== '') ? (float)$r['diem_giua_ky'] : null;

            $subjectsMap[$mon][$hk] = [
                'diem_gk'  => $diemGk !== null ? (string)round($diemGk) : '-',
                'muc_gk'   => $r['muc_dat_giua_ky'] ?: '-',
                'diem_ck'  => $diem !== null ? (string)round($diem) : '-',
                'muc_ck'   => $muc ?: '-',
                'nhan_xet' => !empty(trim((string)($r['nhan_xet_cuoi_ky'] ?? '')))
                                ? trim((string)$r['nhan_xet_cuoi_ky'])
                                : trim((string)($r['nhan_xet_giua_ky'] ?? ''))
            ];

            if (isset($termSummary[$hk])) {
                if (in_array($muc, ['T', 'H', 'C'])) {
                    $termSummary[$hk][$muc]++;
                }
                if ($diem !== null) {
                    $termSummary[$hk]['tong_diem'] += round($diem);
                    $termSummary[$hk]['so_mon_diem']++;
                }
            }
        }
    }
}

foreach (['HK1', 'HK2'] as $hk) {
    $cnt = $termSummary[$hk]['so_mon_diem'];
    if ($cnt > 0) {
        $tb = number_format($termSummary[$hk]['tong_diem'] / $cnt, 2);
        $termSummary[$hk]['diem_tb'] = rtrim(rtrim($tb, '0'), '.');
    } else {
        $termSummary[$hk]['diem_tb'] = '---';
    }
}

// 4. Đánh giá Phẩm chất & Năng lực
$pcnlList = [];
if (tableExists($conn, 'danh_gia_pcnl')) {
    $sql_pcnl = "
        SELECT dg.*, pcnl.ten_pcnl
        FROM danh_gia_pcnl dg
        LEFT JOIN pham_chat_nang_luc pcnl ON dg.ma_pcnl = pcnl.ma_pcnl
        WHERE dg.ma_hoc_sinh = ? AND dg.ma_nam = ?
        ORDER BY dg.hoc_ky ASC, dg.ma_pcnl ASC
    ";
    $stmt_pcnl = mysqli_prepare($conn, $sql_pcnl);
    if ($stmt_pcnl) {
        mysqli_stmt_bind_param($stmt_pcnl, "ss", $ma_hs, $nam_hoc);
        mysqli_stmt_execute($stmt_pcnl);
        $rows_pcnl = mysqli_fetch_all(mysqli_stmt_get_result($stmt_pcnl), MYSQLI_ASSOC);

        foreach ($rows_pcnl as $p) {
            $mucDat = !empty(trim((string)($p['muc_dat_cuoi_ky'] ?? '')))
                ? trim((string)$p['muc_dat_cuoi_ky'])
                : (!empty(trim((string)($p['muc_dat_giua_ky'] ?? ''))) ? trim((string)$p['muc_dat_giua_ky']) : '---');
            $nhanXet = !empty(trim((string)($p['nhan_xet_cuoi_ky'] ?? '')))
                ? trim((string)$p['nhan_xet_cuoi_ky'])
                : trim((string)($p['nhan_xet_giua_ky'] ?? ''));

            $pcnlList[] = [
                'hoc_ky'   => strtoupper($p['hoc_ky'] ?? ''),
                'ten_tc'   => $p['ten_pcnl'] ?? ($p['ma_pcnl'] ?? 'Tiêu chí'),
                'muc_dat'  => $mucDat,
                'nhan_xet' => $nhanXet
            ];
        }
    }
}

// 5. Lịch sử điểm danh & nghỉ học
$attendance = [
    'co_phep'    => 0,
    'khong_phep' => 0,
    'tong_nghi'  => 0,
    'lich_su'    => []
];

if (tableExists($conn, 'diem_danh')) {
    $ddCols = getTableColumns($conn, 'diem_danh');
    $colDate = in_array('ngay_diem_danh', $ddCols) ? 'ngay_diem_danh' : (in_array('ngay', $ddCols) ? 'ngay' : null);
    $colNote = in_array('ghi_chu', $ddCols) ? 'ghi_chu' : (in_array('ly_do', $ddCols) ? 'ly_do' : 'NULL AS ghi_chu');

    if ($colDate) {
        $sql_dd = "
            SELECT `$colDate` AS ngay_dd, trang_thai, $colNote
            FROM diem_danh
            WHERE ma_hoc_sinh = ? AND ma_nam = ?
            ORDER BY `$colDate` DESC
        ";
        $stmt_dd = mysqli_prepare($conn, $sql_dd);
        if ($stmt_dd) {
            mysqli_stmt_bind_param($stmt_dd, "ss", $ma_hs, $nam_hoc);
            mysqli_stmt_execute($stmt_dd);
            $rows_dd = mysqli_fetch_all(mysqli_stmt_get_result($stmt_dd), MYSQLI_ASSOC);

            foreach ($rows_dd as $d) {
                $stRaw = trim((string)($d['trang_thai'] ?? ''));
                $stLow = mb_strtolower($stRaw);
                $isPresent = in_array($stLow, ['có mặt', 'co mat', 'cm', '1']);

                if (!$isPresent) {
                    $attendance['tong_nghi']++;
                    if (str_contains($stLow, 'không') || str_contains($stLow, 'khong') || $stLow === 'kp') {
                        $attendance['khong_phep']++;
                    } else {
                        $attendance['co_phep']++;
                    }
                }

                $attendance['lich_su'][] = [
                    'ngay'       => !empty($d['ngay_dd']) ? date('d/m/Y', strtotime($d['ngay_dd'])) : '---',
                    'trang_thai' => $stRaw ?: '---',
                    'ghi_chu'    => $d['ghi_chu'] ?? '',
                    'is_absent'  => !$isPresent
                ];
            }
        }
    }
}

sendJson([
    'status'       => 'success',
    'personal'     => $personal,
    'subjects'     => array_values($subjectsMap),
    'term_summary' => $termSummary,
    'pcnl'         => $pcnlList,
    'attendance'   => $attendance
]);