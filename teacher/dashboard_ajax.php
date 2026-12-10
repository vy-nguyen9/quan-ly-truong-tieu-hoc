<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || !in_array(strtoupper($_SESSION['role']), ['GV', 'BGH'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Phiên đăng nhập hết hạn']);
    exit();
}

$ma_gv = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

if ($action !== 'get_dashboard_summary') {
    echo json_encode(['status' => 'error', 'message' => 'Yêu cầu không hợp lệ']);
    exit();
}

try {
    $nam_hoc = $_GET['nam_hoc'] ?? '2026-2027';
    $hoc_ky  = $_GET['hoc_ky'] ?? 'HK1';

    $classesMap = [];

    // 1. Các lớp & môn giáo viên giảng dạy trong năm học (theo Thời khóa biểu)
    $sql_bm = "
        SELECT DISTINCT tkb.ma_nam, tkb.khoi, tkb.ma_nhom_lop, tkb.stt, tkb.ma_truong,
               CONCAT(tkb.khoi, tkb.ma_nhom_lop, tkb.stt) AS ten_lop,
               tkb.ma_mon_hoc, mh.ten_mon
        FROM thoi_khoa_bieu tkb
        JOIN mon_hoc mh ON tkb.ma_mon_hoc = mh.ma_mon
        WHERE tkb.ma_can_bo = ? AND tkb.ma_nam = ?
    ";
    $stmt_bm = mysqli_prepare($conn, $sql_bm);
    mysqli_stmt_bind_param($stmt_bm, "ss", $ma_gv, $nam_hoc);
    mysqli_stmt_execute($stmt_bm);
    $res_bm = mysqli_fetch_all(mysqli_stmt_get_result($stmt_bm), MYSQLI_ASSOC);

    $ds_ten_mon = [];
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
        $ds_ten_mon[$b['ma_mon_hoc']] = $b['ten_mon'];
    }

    // 2. Nếu giáo viên có chủ nhiệm lớp nào trong năm, gộp thêm vào danh sách
    $sql_cn = "
        SELECT ma_nam, khoi, ma_nhom_lop, stt, ma_truong,
               CONCAT(khoi, ma_nhom_lop, stt) AS ten_lop
        FROM lop_hoc
        WHERE chu_nhiem = ? AND ma_nam = ?
    ";
    $stmt_cn = mysqli_prepare($conn, $sql_cn);
    mysqli_stmt_bind_param($stmt_cn, "ss", $ma_gv, $nam_hoc);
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

    if (empty($classesMap)) {
        echo json_encode([
            'status'   => 'ok',
            'has_data' => false
        ]);
        exit();
    }

    // Đếm tổng học sinh duy nhất giáo viên dạy/quản lý trong năm học
    $uniqueStudents = [];
    $da_danh_gia = 0;
    $chua_danh_gia = 0;
    $ds_can_chu_y = [];
    $ds_ten_lop = [];

    // Chuẩn bị sẵn các statement tái sử dụng
    $sql_hs = "
        SELECT hs.ma_hoc_sinh, hs.ho_ten
        FROM hoc_sinh_lop hsl
        JOIN hoc_sinh hs ON hsl.ma_hoc_sinh = hs.ma_hoc_sinh
        WHERE hsl.ma_nam = ? AND hsl.khoi = ? AND hsl.ma_nhom_lop = ? AND hsl.stt = ? AND hsl.ma_truong = ?
        ORDER BY hs.ho_ten ASC
    ";
    $stmt_hs = mysqli_prepare($conn, $sql_hs);

    // Kiểm tra đánh giá môn học (cả kỳ hiện tại & kỳ trước nếu đang ở HK2)
    $sql_dgm = "
        SELECT hoc_ky, muc_dat_duoc, diem_ktdk
        FROM danh_gia_mon_hoc
        WHERE ma_hoc_sinh = ? AND ma_mon = ? AND ma_nam = ?
    ";
    $stmt_dgm = mysqli_prepare($conn, $sql_dgm);

    // Đếm số buổi nghỉ học trong năm học (trang_thai khác Có mặt)
    $sql_vang = "
        SELECT COUNT(*) AS so_buoi_vang
        FROM diem_danh
        WHERE ma_hoc_sinh = ? AND ma_nam = ?
          AND LOWER(TRIM(trang_thai)) NOT IN ('có mặt', 'co mat', 'cm', '1')
    ";
    $stmt_vang = mysqli_prepare($conn, $sql_vang);

    // Kiểm tra PCNL nếu GVCN
    $sql_pcnl = "
        SELECT COUNT(*) AS cnt
        FROM danh_gia_pcnl
        WHERE ma_hoc_sinh = ? AND ma_nam = ? AND hoc_ky = ?
    ";
    $stmt_pcnl = mysqli_prepare($conn, $sql_pcnl);

    foreach ($classesMap as $cls) {
        $ds_ten_lop[] = $cls['ten_lop'];

        mysqli_stmt_bind_param($stmt_hs, "sisis", $cls['ma_nam'], $cls['khoi'], $cls['ma_nhom_lop'], $cls['stt'], $cls['ma_truong']);
        mysqli_stmt_execute($stmt_hs);
        $students = mysqli_fetch_all(mysqli_stmt_get_result($stmt_hs), MYSQLI_ASSOC);

        foreach ($students as $st) {
            $ma_hs = $st['ma_hoc_sinh'];
            $uniqueStudents[$ma_hs] = true;

            $thieu_danh_gia_hk_nay = false;
            $ly_do_chu_y = [];

            // A. Kiểm tra đánh giá các môn GV này dạy ở lớp đó
            foreach ($cls['mon_hoc'] as $ma_mon => $ten_mon) {
                mysqli_stmt_bind_param($stmt_dgm, "sss", $ma_hs, $ma_mon, $nam_hoc);
                mysqli_stmt_execute($stmt_dgm);
                $rows_dgm = mysqli_fetch_all(mysqli_stmt_get_result($stmt_dgm), MYSQLI_ASSOC);

                $mapByTerm = [];
                foreach ($rows_dgm as $r) {
                    $mapByTerm[strtoupper(trim($r['hoc_ky']))] = $r;
                }

                // 1. Trạng thái đánh giá học kỳ hiện tại
                $curEval = $mapByTerm[$hoc_ky] ?? null;
                if (!$curEval || (empty(trim((string)$curEval['muc_dat_duoc'])) && $curEval['diem_ktdk'] === null)) {
                    $thieu_danh_gia_hk_nay = true;
                } else {
                    $muc = mb_strtoupper(trim((string)$curEval['muc_dat_duoc']));
                    $diem = $curEval['diem_ktdk'] !== null ? (float)$curEval['diem_ktdk'] : null;
                    if ($muc === 'C' || str_contains($muc, 'CHƯA') || ($diem !== null && $diem < 5)) {
                        $ly_do_chu_y[] = [
                            'text' => "Điểm thấp môn {$ten_mon} ({$hoc_ky})" . ($diem !== null ? ": {$diem}" : ''),
                            
                        ];
                    }
                }

                // 2. Nếu đang ở HK2, kiểm tra thêm điểm thấp ở kỳ trước (HK1)
                if ($hoc_ky === 'HK2' && isset($mapByTerm['HK1'])) {
                    $prevEval = $mapByTerm['HK1'];
                    $prevMuc = mb_strtoupper(trim((string)$prevEval['muc_dat_duoc']));
                    $prevDiem = $prevEval['diem_ktdk'] !== null ? (float)$prevEval['diem_ktdk'] : null;
                    if ($prevMuc === 'C' || str_contains($prevMuc, 'CHƯA') || ($prevDiem !== null && $prevDiem < 5)) {
                        $ly_do_chu_y[] = [
                            'text' => "Điểm/Mức thấp kỳ trước môn {$ten_mon} (HK1)" . ($prevDiem !== null ? ": {$prevDiem}" : ''),
                            'type' => 'warning'
                        ];
                    }
                }
            }

            // B. Nếu là GVCN và chưa dạy tiết môn nào ở lớp, kiểm tra PCNL
            if ($cls['is_cn']) {
                mysqli_stmt_bind_param($stmt_pcnl, "sss", $ma_hs, $nam_hoc, $hoc_ky);
                mysqli_stmt_execute($stmt_pcnl);
                $cnt_pcnl = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_pcnl))['cnt'] ?? 0);
                if ($cnt_pcnl === 0) {
                    $thieu_danh_gia_hk_nay = true;
                }
            }

            // C. Kiểm tra số buổi nghỉ học (vắng từ 2 buổi trở lên)
            mysqli_stmt_bind_param($stmt_vang, "ss", $ma_hs, $nam_hoc);
            mysqli_stmt_execute($stmt_vang);
            $so_buoi_vang = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_vang))['so_buoi_vang'] ?? 0);

            if ($so_buoi_vang >= 2) {
                $ly_do_chu_y[] = [
                    'text' => "Nghỉ học nhiều ({$so_buoi_vang} buổi)",
                    'type' => 'danger'
                ];
            }

            if ($thieu_danh_gia_hk_nay) {
                $chua_danh_gia++;
            } else {
                $da_danh_gia++;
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

    $tong_hs = count($uniqueStudents);
    $tong_luot_dg = $da_danh_gia + $chua_danh_gia;
    $ti_le_dg = $tong_luot_dg > 0 ? round(($da_danh_gia / $tong_luot_dg) * 100) : 0;

    echo json_encode([
        'status'   => 'ok',
        'has_data' => true,
        'scope'    => [
            'classes'  => array_values(array_unique($ds_ten_lop)),
            'subjects' => array_values(array_unique($ds_ten_mon))
        ],
        'tong_hs'  => $tong_hs,
        'evaluation' => [
            'completed' => $da_danh_gia,
            'pending'   => $chua_danh_gia,
            'percent'   => $ti_le_dg
        ],
        'attention_list' => $ds_can_chu_y
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => $e->getMessage()
    ]);
}