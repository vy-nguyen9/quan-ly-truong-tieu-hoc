<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['role']) || !in_array(strtoupper($_SESSION['role']), ['GV', 'BGH'])) {
    echo json_encode(['status' => 'error', 'message' => 'Không có quyền truy cập!']);
    exit();
}

require_once '../config/database.php';

$action   = $_POST['action'] ?? '';
$lopData  = $_POST['lopData'] ?? '';
$namHoc   = $_POST['namHoc'] ?? '';
$hocKy    = $_POST['hocKy'] ?? 'HK1';
$pageType = $_POST['pageType'] ?? '';
$maMon    = $_POST['maMon'] ?? '';
$maGv     = $_SESSION['user_id'] ?? '';

function normalizeMucDatServer($val, $pageType)
{
    $s = trim((string)($val ?? ''));
    if ($s === '') return null;
    $s = mb_strtolower($s, 'UTF-8');
    $map = [
        'à' => 'a', 'á' => 'a', 'ạ' => 'a', 'ả' => 'a', 'ã' => 'a',
        'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ậ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a',
        'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ặ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a',
        'è' => 'e', 'é' => 'e', 'ẹ' => 'e', 'ẻ' => 'e', 'ẽ' => 'e',
        'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ệ' => 'e', 'ể' => 'e', 'ễ' => 'e',
        'ì' => 'i', 'í' => 'i', 'ị' => 'i', 'ỉ' => 'i', 'ĩ' => 'i',
        'ò' => 'o', 'ó' => 'o', 'ọ' => 'o', 'ỏ' => 'o', 'õ' => 'o',
        'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ộ' => 'o', 'ổ' => 'o', 'ỗ' => 'o',
        'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ợ' => 'o', 'ở' => 'o', 'ỡ' => 'o',
        'ù' => 'u', 'ú' => 'u', 'ụ' => 'u', 'ủ' => 'u', 'ũ' => 'u',
        'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ự' => 'u', 'ử' => 'u', 'ữ' => 'u',
        'ỳ' => 'y', 'ý' => 'y', 'ỵ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y',
        'đ' => 'd'
    ];
    $s = preg_replace('/\s+/', ' ', strtr($s, $map));

    if ($pageType === 'subject') {
        if (in_array($s, ['1', 't', 'tot'], true)) return 'T';
        if (in_array($s, ['2', 'h', 'd', 'dat', 'hoan thanh'], true)) return 'H';
        if (in_array($s, ['3', 'c', 'can co gang', 'ccg'], true)) return 'C';
        return null;
    } else {
        if (in_array($s, ['1', 't', 'tot'], true)) return 'T';
        if (in_array($s, ['2', 'd', 'dat'], true)) return 'Đ';
        if (in_array($s, ['3', 'c', 'can co gang', 'ccg'], true)) return 'C';
        return null;
    }
}

function normalizeDiemServer($val)
{
    $s = str_replace(',', '.', trim((string)($val ?? '')));
    if ($s === '' || $s === '.') return null;

    if (preg_match('/^\d{2,}$/', $s)) {
        if ($s === '10' || preg_match('/^100+$/', $s)) {
            $s = '10';
        } else {
            $s = $s[0] . '.' . substr($s, 1);
        }
    }

    if (!is_numeric($s)) return null;
    $num = max(0, min(10, (float)$s));
    return (float)round($num);
}

function canMonNhapDiemServer($hinhThuc, $khoi)
{
    $ht = trim((string)$hinhThuc);
    $k  = (int)$khoi;
    if ($ht === 'diem_va_chu' || $ht === 'Điểm số & Nhận xét') return true;
    if ($ht === 'diem_va_chu_tu_k3' && $k >= 3) return true;
    if ($ht === 'diem_va_chu_tu_k4' && $k >= 4) return true;
    return false;
}

function getLockedStudentsMap($conn, $namHoc)
{
    $lockedMap = [];
    if (empty($namHoc)) return $lockedMap;

    $stmt = mysqli_prepare($conn, "SELECT ma_hoc_sinh FROM hoc_ba WHERE ma_nam = ? AND da_chot = 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $namHoc);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $lockedMap[$row['ma_hoc_sinh']] = true;
        }
    }
    return $lockedMap;
}

function getPcnlSuggestionsByCriterion($conn, $prefixLike)
{
    $pool = [];
    $sql = "
        SELECT ma_pcnl, muc_dat, nhan_xet, COUNT(*) AS cnt
        FROM (
            SELECT ma_pcnl COLLATE utf8mb4_unicode_ci AS ma_pcnl,
                   muc_dat_giua_ky COLLATE utf8mb4_unicode_ci AS muc_dat,
                   nhan_xet_giua_ky COLLATE utf8mb4_unicode_ci AS nhan_xet
            FROM danh_gia_pcnl
            WHERE ma_pcnl LIKE ? AND muc_dat_giua_ky IN ('T','Đ','C') AND nhan_xet_giua_ky IS NOT NULL AND TRIM(nhan_xet_giua_ky) != ''
            UNION ALL
            SELECT ma_pcnl COLLATE utf8mb4_unicode_ci AS ma_pcnl,
                   muc_dat_cuoi_ky COLLATE utf8mb4_unicode_ci AS muc_dat,
                   nhan_xet_cuoi_ky COLLATE utf8mb4_unicode_ci AS nhan_xet
            FROM danh_gia_pcnl
            WHERE ma_pcnl LIKE ? AND muc_dat_cuoi_ky IN ('T','Đ','C') AND nhan_xet_cuoi_ky IS NOT NULL AND TRIM(nhan_xet_cuoi_ky) != ''
        ) t
        GROUP BY ma_pcnl, muc_dat, nhan_xet
        ORDER BY ma_pcnl ASC, muc_dat ASC, cnt DESC
    ";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $prefixLike, $prefixLike);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $code = $row['ma_pcnl'];
        $lvl  = $row['muc_dat'];
        if (!isset($pool[$code][$lvl])) $pool[$code][$lvl] = [];
        if (count($pool[$code][$lvl]) < 5) {
            $pool[$code][$lvl][] = [
                'text'  => $row['nhan_xet'],
                'count' => (int)$row['cnt']
            ];
        }
    }
    return $pool;
}

function getSubjectSuggestions($conn, $maMon)
{
    $pool = ['T' => [], 'H' => [], 'C' => []];
    if (empty($maMon)) return $pool;

    $sql = "
        SELECT muc_dat, nhan_xet, COUNT(*) AS cnt
        FROM (
            SELECT muc_dat_giua_ky COLLATE utf8mb4_unicode_ci AS muc_dat,
                   TRIM(nhan_xet_giua_ky) COLLATE utf8mb4_unicode_ci AS nhan_xet
            FROM danh_gia_mon_hoc
            WHERE ma_mon_hoc = ? AND muc_dat_giua_ky IN ('T','H','C') AND nhan_xet_giua_ky IS NOT NULL AND TRIM(nhan_xet_giua_ky) != ''
            UNION ALL
            SELECT muc_dat_cuoi_ky COLLATE utf8mb4_unicode_ci AS muc_dat,
                   TRIM(nhan_xet_cuoi_ky) COLLATE utf8mb4_unicode_ci AS nhan_xet
            FROM danh_gia_mon_hoc
            WHERE ma_mon_hoc = ? AND muc_dat_cuoi_ky IN ('T','H','C') AND nhan_xet_cuoi_ky IS NOT NULL AND TRIM(nhan_xet_cuoi_ky) != ''
        ) t
        GROUP BY muc_dat, nhan_xet
        ORDER BY muc_dat ASC, cnt DESC
    ";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ss", $maMon, $maMon);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $lvl = $row['muc_dat'];
            if (isset($pool[$lvl]) && count($pool[$lvl]) < 5) {
                $pool[$lvl][] = [
                    'text'  => $row['nhan_xet'],
                    'count' => (int)$row['cnt']
                ];
            }
        }
    }
    return $pool;
}

// =========================================================================
// 0. LẤY TẤT CẢ NHẬN XÉT TỪ TRƯỚC TỚI GIỜ CỦA GIÁO VIÊN (CHO MODAL DOUBLE-CLICK)
// =========================================================================
if ($action === 'get_teacher_comment_history') {
    $mucDat = strtoupper(trim($_POST['mucDat'] ?? ''));
    $maPcnl = trim($_POST['maPcnl'] ?? '');

    if (empty($maGv) || empty($mucDat)) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Vui lòng chọn Mức đạt được trước khi mở kho nhận xét!'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $items = [];

    if ($pageType === 'subject') {
        if (empty($maMon) || !in_array($mucDat, ['T', 'H', 'C'], true)) {
            echo json_encode(['status' => 'error', 'message' => 'Thiếu thông tin môn học hoặc mức đạt (T, H, C)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $sql = "
            SELECT nhan_xet, COUNT(*) AS tan_suat
            FROM (
                SELECT TRIM(dg.nhan_xet_giua_ky) COLLATE utf8mb4_unicode_ci AS nhan_xet
                FROM danh_gia_mon_hoc dg
                JOIN hoc_sinh_lop hsl
                    ON dg.ma_hoc_sinh = hsl.ma_hoc_sinh AND dg.ma_nam = hsl.ma_nam
                JOIN phan_cong_day pcd
                    ON pcd.ma_nam = hsl.ma_nam
                   AND pcd.khoi = hsl.khoi
                   AND pcd.ma_nhom_lop = hsl.ma_nhom_lop
                   AND pcd.stt = hsl.stt
                   AND pcd.ma_truong = hsl.ma_truong
                   AND pcd.ma_mon = dg.ma_mon_hoc
                   AND pcd.hoc_ky = dg.hoc_ky
                WHERE pcd.ma_nguoi_dung = ?
                  AND dg.ma_mon_hoc = ?
                  AND dg.muc_dat_giua_ky = ?
                  AND dg.nhan_xet_giua_ky IS NOT NULL
                  AND TRIM(dg.nhan_xet_giua_ky) != ''
                UNION ALL
                SELECT TRIM(dg.nhan_xet_cuoi_ky) COLLATE utf8mb4_unicode_ci AS nhan_xet
                FROM danh_gia_mon_hoc dg
                JOIN hoc_sinh_lop hsl
                    ON dg.ma_hoc_sinh = hsl.ma_hoc_sinh AND dg.ma_nam = hsl.ma_nam
                JOIN phan_cong_day pcd
                    ON pcd.ma_nam = hsl.ma_nam
                   AND pcd.khoi = hsl.khoi
                   AND pcd.ma_nhom_lop = hsl.ma_nhom_lop
                   AND pcd.stt = hsl.stt
                   AND pcd.ma_truong = hsl.ma_truong
                   AND pcd.ma_mon = dg.ma_mon_hoc
                   AND pcd.hoc_ky = dg.hoc_ky
                WHERE pcd.ma_nguoi_dung = ?
                  AND dg.ma_mon_hoc = ?
                  AND dg.muc_dat_cuoi_ky = ?
                  AND dg.nhan_xet_cuoi_ky IS NOT NULL
                  AND TRIM(dg.nhan_xet_cuoi_ky) != ''
            ) AS hist
            GROUP BY nhan_xet
            ORDER BY tan_suat DESC, nhan_xet ASC
        ";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssssss", $maGv, $maMon, $mucDat, $maGv, $maMon, $mucDat);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $items[] = ['text' => $row['nhan_xet'], 'count' => (int)$row['tan_suat']];
        }
    } elseif ($pageType === 'quality' || $pageType === 'ability') {
        if (empty($maPcnl) || !in_array($mucDat, ['T', 'Đ', 'C'], true)) {
            echo json_encode(['status' => 'error', 'message' => 'Thiếu thông tin tiêu chí hoặc mức đạt (T, Đ, C)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $sql = "
            SELECT nhan_xet, COUNT(*) AS tan_suat
            FROM (
                SELECT TRIM(dg.nhan_xet_giua_ky) COLLATE utf8mb4_unicode_ci AS nhan_xet
                FROM danh_gia_pcnl dg
                JOIN hoc_sinh_lop hsl
                    ON dg.ma_hoc_sinh = hsl.ma_hoc_sinh AND dg.ma_nam = hsl.ma_nam
                JOIN lop_hoc lh
                    ON lh.ma_nam = hsl.ma_nam
                   AND lh.khoi = hsl.khoi
                   AND lh.ma_nhom_lop = hsl.ma_nhom_lop
                   AND lh.stt = hsl.stt
                   AND lh.ma_truong = hsl.ma_truong
                WHERE lh.chu_nhiem = ?
                  AND dg.ma_pcnl = ?
                  AND dg.muc_dat_giua_ky = ?
                  AND dg.nhan_xet_giua_ky IS NOT NULL
                  AND TRIM(dg.nhan_xet_giua_ky) != ''
                UNION ALL
                SELECT TRIM(dg.nhan_xet_cuoi_ky) COLLATE utf8mb4_unicode_ci AS nhan_xet
                FROM danh_gia_pcnl dg
                JOIN hoc_sinh_lop hsl
                    ON dg.ma_hoc_sinh = hsl.ma_hoc_sinh AND dg.ma_nam = hsl.ma_nam
                JOIN lop_hoc lh
                    ON lh.ma_nam = hsl.ma_nam
                   AND lh.khoi = hsl.khoi
                   AND lh.ma_nhom_lop = hsl.ma_nhom_lop
                   AND lh.stt = hsl.stt
                   AND lh.ma_truong = hsl.ma_truong
                WHERE lh.chu_nhiem = ?
                  AND dg.ma_pcnl = ?
                  AND dg.muc_dat_cuoi_ky = ?
                  AND dg.nhan_xet_cuoi_ky IS NOT NULL
                  AND TRIM(dg.nhan_xet_cuoi_ky) != ''
            ) AS hist
            GROUP BY nhan_xet
            ORDER BY tan_suat DESC, nhan_xet ASC
        ";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssssss", $maGv, $maPcnl, $mucDat, $maGv, $maPcnl, $mucDat);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $items[] = ['text' => $row['nhan_xet'], 'count' => (int)$row['tan_suat']];
        }
    }

    echo json_encode(['status' => 'success', 'data' => $items], JSON_UNESCAPED_UNICODE);
    exit();
}

// =========================================================================
// 1. LẤY DANH SÁCH MÔN HỌC ĐƯỢC PHÂN CÔNG DẠY (CHO TRANG grade_subject.php)
// =========================================================================
if ($action === 'get_subjects') {
    $parts = explode('_', $lopData);
    $khoi      = (int)($parts[0] ?? 0);
    $nhom      = $parts[1] ?? '';
    $stt       = (int)($parts[2] ?? 0);
    $ma_truong = $parts[3] ?? '';

    $sql = "
        SELECT DISTINCT mh.ma_mon, mh.ten_mon, mh.hinh_thuc_danh_gia
        FROM phan_cong_day pcd
        JOIN mon_hoc mh ON pcd.ma_mon = mh.ma_mon
        WHERE pcd.ma_nguoi_dung = ?
          AND pcd.ma_nam = ?
          AND pcd.hoc_ky = ?
          AND pcd.khoi = ?
          AND pcd.ma_nhom_lop = ?
          AND pcd.stt = ?
          AND pcd.ma_truong = ?
        ORDER BY mh.ma_mon ASC
    ";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sssisis", $maGv, $namHoc, $hocKy, $khoi, $nhom, $stt, $ma_truong);
    mysqli_stmt_execute($stmt);
    $data = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    echo json_encode(['status' => 'success', 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit();
}

// =========================================================================
// 2. LẤY DANH SÁCH HỌC SINH & ĐIỂM / ĐÁNH GIÁ
// =========================================================================
if ($action === 'get_students_grade') {
    if (empty($lopData)) {
        echo json_encode(['status' => 'error', 'message' => 'Chưa chọn lớp!']);
        exit();
    }

    $parts = explode('_', $lopData);
    $khoi      = (int)($parts[0] ?? 0);
    $nhom      = $parts[1] ?? '';
    $stt       = (int)($parts[2] ?? 0);
    $ma_truong = $parts[3] ?? '';

    $tenTruong = 'TRƯỜNG TIỂU HỌC';
    if ($ma_truong !== '') {
        $stmt_tr = mysqli_prepare($conn, "SELECT ten_truong FROM truong WHERE ma_truong = ? LIMIT 1");
        if ($stmt_tr) {
            mysqli_stmt_bind_param($stmt_tr, "s", $ma_truong);
            mysqli_stmt_execute($stmt_tr);
            $row_tr = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_tr));
            if (!empty($row_tr['ten_truong'])) {
                $tenTruong = $row_tr['ten_truong'];
            }
        }
    }

    $sql_hs = "
        SELECT hs.ma_nguoi_dung AS ma_hs, nd.ho, nd.ten
        FROM hoc_sinh_lop hsl
        JOIN hoc_sinh hs ON hsl.ma_hoc_sinh = hs.ma_nguoi_dung
        JOIN nguoi_dung nd ON hs.ma_nguoi_dung = nd.ma_nguoi_dung
        WHERE hsl.ma_nam = ? AND hsl.khoi = ? AND hsl.ma_nhom_lop = ? AND hsl.stt = ? AND hsl.ma_truong = ?
        ORDER BY nd.ten ASC, nd.ho ASC
    ";
    $stmt_hs = mysqli_prepare($conn, $sql_hs);
    mysqli_stmt_bind_param($stmt_hs, "sisis", $namHoc, $khoi, $nhom, $stt, $ma_truong);
    mysqli_stmt_execute($stmt_hs);
    $students = mysqli_fetch_all(mysqli_stmt_get_result($stmt_hs), MYSQLI_ASSOC);

    $lockedMap = getLockedStudentsMap($conn, $namHoc);
    $lockedCount = 0;
    foreach ($students as &$st) {
        $isLocked = isset($lockedMap[$st['ma_hs']]);
        $st['da_chot'] = $isLocked ? 1 : 0;
        if ($isLocked) $lockedCount++;
    }
    unset($st);
    $daChotLop = (count($students) > 0 && $lockedCount === count($students));

    if ($pageType === 'quality' || $pageType === 'ability') {
        $prefixLike = ($pageType === 'quality') ? 'PC%' : 'NL%';

        $criteria = [];
        $stmt_c = mysqli_prepare($conn, "SELECT ma_pcnl, ten_pcnl FROM pham_chat_nang_luc WHERE ma_pcnl LIKE ? ORDER BY ma_pcnl ASC");
        mysqli_stmt_bind_param($stmt_c, "s", $prefixLike);
        mysqli_stmt_execute($stmt_c);
        $res_c = mysqli_stmt_get_result($stmt_c);
        while ($r = mysqli_fetch_assoc($res_c)) {
            $criteria[] = $r;
        }

        $stmt_dg = mysqli_prepare($conn, "SELECT * FROM danh_gia_pcnl WHERE ma_nam = ? AND hoc_ky = ? AND ma_pcnl LIKE ?");
        mysqli_stmt_bind_param($stmt_dg, "sss", $namHoc, $hocKy, $prefixLike);
        mysqli_stmt_execute($stmt_dg);
        $res_dg = mysqli_stmt_get_result($stmt_dg);

        $dgMap = [];
        while ($r = mysqli_fetch_assoc($res_dg)) {
            $dgMap[$r['ma_hoc_sinh']][$r['ma_pcnl']] = $r;
        }

        foreach ($students as &$st) {
            $id = $st['ma_hs'];
            foreach ($criteria as $c) {
                $code = $c['ma_pcnl'];
                $st["gk_{$code}"]    = $dgMap[$id][$code]['muc_dat_giua_ky'] ?? '';
                $st["nx_gk_{$code}"] = $dgMap[$id][$code]['nhan_xet_giua_ky'] ?? '';
                $st["ck_{$code}"]    = $dgMap[$id][$code]['muc_dat_cuoi_ky'] ?? '';
                $st["nx_ck_{$code}"] = $dgMap[$id][$code]['nhan_xet_cuoi_ky'] ?? '';
            }
        }
        unset($st);

        echo json_encode([
            'status'      => 'success',
            'ten_truong'  => $tenTruong,
            'data'        => $students,
            'criteria'    => $criteria,
            'da_chot_lop' => $daChotLop,
            'suggestions' => getPcnlSuggestionsByCriterion($conn, $prefixLike)
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($pageType === 'subject') {
        $stmt_kq = mysqli_prepare($conn, "SELECT * FROM danh_gia_mon_hoc WHERE ma_nam = ? AND hoc_ky = ? AND ma_mon_hoc = ?");
        mysqli_stmt_bind_param($stmt_kq, "sss", $namHoc, $hocKy, $maMon);
        mysqli_stmt_execute($stmt_kq);
        $res_kq = mysqli_stmt_get_result($stmt_kq);

        $kqMap = [];
        while ($r = mysqli_fetch_assoc($res_kq)) {
            $kqMap[$r['ma_hoc_sinh']] = $r;
        }

        foreach ($students as &$st) {
            $id = $st['ma_hs'];
            $st['muc_dat_gk'] = $kqMap[$id]['muc_dat_giua_ky'] ?? '';
            $st['nx_gk']      = $kqMap[$id]['nhan_xet_giua_ky'] ?? '';
            $st['muc_dat_ck'] = $kqMap[$id]['muc_dat_cuoi_ky'] ?? '';
            $st['diem_ck']    = $kqMap[$id]['diem_cuoi_ky'] ?? '';
            $st['nx_ck']      = $kqMap[$id]['nhan_xet_cuoi_ky'] ?? '';
        }
        unset($st);

        echo json_encode([
            'status'      => 'success',
            'ten_truong'  => $tenTruong,
            'data'        => $students,
            'da_chot_lop' => $daChotLop,
            'suggestions' => getSubjectSuggestions($conn, $maMon)
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
}

// =========================================================================
// 3. LƯU DỮ LIỆU HOẶC IMPORT EXCEL (CHẶN NẾU HỌC BẠ ĐÃ KÝ CHỐT)
// =========================================================================
if ($action === 'save_grades' || $action === 'import_excel') {
    $rows = json_decode($_POST['saveData'] ?? $_POST['importData'] ?? '[]', true);

    if (empty($rows)) {
        echo json_encode(['status' => 'error', 'message' => 'Không có dữ liệu để lưu!']);
        exit();
    }

    $validStudentsMap = [];

    // Kiểm tra chéo dữ liệu lớp/học sinh/môn học từ CSDL khi import_excel
    if ($action === 'import_excel') {
        $parts = explode('_', $lopData);
        $khoi      = (int)($parts[0] ?? 0);
        $nhom      = $parts[1] ?? '';
        $stt       = (int)($parts[2] ?? 0);
        $ma_truong = $parts[3] ?? '';

        $stmt_valid_hs = mysqli_prepare($conn, "
            SELECT hs.ma_nguoi_dung AS ma_hs, nd.ho, nd.ten
            FROM hoc_sinh_lop hsl
            JOIN hoc_sinh hs ON hsl.ma_hoc_sinh = hs.ma_nguoi_dung
            JOIN nguoi_dung nd ON hs.ma_nguoi_dung = nd.ma_nguoi_dung
            WHERE hsl.ma_nam = ? AND hsl.khoi = ? AND hsl.ma_nhom_lop = ? AND hsl.stt = ? AND hsl.ma_truong = ?
        ");
        mysqli_stmt_bind_param($stmt_valid_hs, "sisis", $namHoc, $khoi, $nhom, $stt, $ma_truong);
        mysqli_stmt_execute($stmt_valid_hs);
        $res_valid_hs = mysqli_stmt_get_result($stmt_valid_hs);

        while ($rowHs = mysqli_fetch_assoc($res_valid_hs)) {
            $validStudentsMap[trim($rowHs['ma_hs'])] = [
                'ho'  => trim((string)$rowHs['ho']),
                'ten' => trim((string)$rowHs['ten'])
            ];
        }

        $seenIds = [];
        $rowErrors = [];

        foreach ($rows as $idx => $r) {
            $ma_hs = trim((string)($r['ma_hs'] ?? ''));
            $ho    = trim((string)($r['ho'] ?? ''));
            $ten   = trim((string)($r['ten'] ?? ''));
            $rowNo = $idx + 1;

            if ($ma_hs === '' || !isset($validStudentsMap[$ma_hs])) {
                $rowErrors[] = "Dòng {$rowNo}: Mã học sinh '{$ma_hs}' không tồn tại trong lớp.";
                continue;
            }

            if (isset($seenIds[$ma_hs])) {
                $rowErrors[] = "Dòng {$rowNo}: Trùng lặp mã học sinh '{$ma_hs}' ({$ho} {$ten}).";
                continue;
            }
            $seenIds[$ma_hs] = true;

            $dbHo  = mb_strtolower(preg_replace('/\s+/', ' ', $validStudentsMap[$ma_hs]['ho']), 'UTF-8');
            $dbTen = mb_strtolower(preg_replace('/\s+/', ' ', $validStudentsMap[$ma_hs]['ten']), 'UTF-8');
            $inHo  = mb_strtolower(preg_replace('/\s+/', ' ', $ho), 'UTF-8');
            $inTen = mb_strtolower(preg_replace('/\s+/', ' ', $ten), 'UTF-8');

            if ($inHo !== $dbHo || $inTen !== $dbTen) {
                $rowErrors[] = "Dòng {$rowNo}: Mã HS '{$ma_hs}' trên hệ thống là '{$validStudentsMap[$ma_hs]['ho']} {$validStudentsMap[$ma_hs]['ten']}', không khớp với '{$ho} {$ten}' trong file.";
            }
        }

        if (!empty($rowErrors)) {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Dữ liệu học sinh trong file Excel không hợp lệ, vui lòng kiểm tra lại:',
                'errors'  => array_slice($rowErrors, 0, 15)
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        if ($pageType === 'subject') {
            $hasScoreColInFile = (($_POST['hasScoreColumn'] ?? '0') === '1');
            $dotImport = trim((string)($_POST['dotImport'] ?? 'all'));

            $stmt_mon = mysqli_prepare($conn, "
                SELECT DISTINCT mh.ma_mon, mh.ten_mon, mh.hinh_thuc_danh_gia
                FROM phan_cong_day pcd
                JOIN mon_hoc mh ON pcd.ma_mon = mh.ma_mon
                WHERE pcd.ma_nguoi_dung = ?
                  AND pcd.ma_nam = ?
                  AND pcd.hoc_ky = ?
                  AND pcd.khoi = ?
                  AND pcd.ma_nhom_lop = ?
                  AND pcd.stt = ?
                  AND pcd.ma_truong = ?
                  AND mh.ma_mon = ?
                LIMIT 1
            ");
            mysqli_stmt_bind_param($stmt_mon, "sssisiss", $maGv, $namHoc, $hocKy, $khoi, $nhom, $stt, $ma_truong, $maMon);
            mysqli_stmt_execute($stmt_mon);
            $monInfo = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_mon));

            if (!$monInfo) {
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Bạn không được phân công giảng dạy môn học này ở lớp và học kỳ đang chọn!'
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }

            $monCanNhapDiem = canMonNhapDiemServer($monInfo['hinh_thuc_danh_gia'], $khoi);

            if ($hasScoreColInFile && !$monCanNhapDiem) {
                echo json_encode([
                    'status'  => 'error',
                    'message' => "Môn \"{$monInfo['ten_mon']}\" chỉ đánh giá bằng nhận xét (không có điểm số), không khớp với cấu trúc file Excel có cột Điểm CK!"
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }

            if (!$hasScoreColInFile && $monCanNhapDiem && ($dotImport === 'all' || $dotImport === 'cuoi_ky')) {
                echo json_encode([
                    'status'  => 'error',
                    'message' => "Môn \"{$monInfo['ten_mon']}\" yêu cầu có cột Điểm CK ở cuối kỳ, không khớp với cấu trúc file Excel chỉ nhận xét!"
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
        }
    }

    $lockedMap = getLockedStudentsMap($conn, $namHoc);
    $unlockedRows = [];
    $skippedLockedStudents = [];

    foreach ($rows as $r) {
        $ma_hs = trim((string)($r['ma_hs'] ?? ''));
        if ($ma_hs !== '' && isset($lockedMap[$ma_hs])) {
            $hoTen = isset($validStudentsMap[$ma_hs])
                ? trim($validStudentsMap[$ma_hs]['ho'] . ' ' . $validStudentsMap[$ma_hs]['ten'])
                : trim((string)($r['ho'] ?? '') . ' ' . (string)($r['ten'] ?? ''));
            $skippedLockedStudents[] = [
                'ma_hs'  => $ma_hs,
                'ho_ten' => $hoTen ?: $ma_hs
            ];
            continue;
        }
        $unlockedRows[] = $r;
    }

    if (empty($unlockedRows)) {
        $lockedErrList = array_map(
            fn($st) => "Học sinh {$st['ho_ten']} (Mã HS: {$st['ma_hs']}) đã được ký chốt học bạ nên không thể nhập/import.",
            $skippedLockedStudents
        );
        $lockedErrList[] = "Hãy liên hệ Quản trị viên để mở khóa chốt học bạ nếu cần điều chỉnh.";

        echo json_encode([
            'status'                  => 'error',
            'message'                 => 'Học bạ đã được ký chốt, không thể nhập hoặc chỉnh sửa điểm!',
            'errors'                  => $lockedErrList,
            'skipped_locked_students' => $skippedLockedStudents
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($pageType === 'quality' || $pageType === 'ability') {
        $prefixLike = ($pageType === 'quality') ? 'PC%' : 'NL%';

        $stmt_c = mysqli_prepare($conn, "SELECT ma_pcnl FROM pham_chat_nang_luc WHERE ma_pcnl LIKE ? ORDER BY ma_pcnl ASC");
        mysqli_stmt_bind_param($stmt_c, "s", $prefixLike);
        mysqli_stmt_execute($stmt_c);
        $codes = array_column(mysqli_fetch_all(mysqli_stmt_get_result($stmt_c), MYSQLI_ASSOC), 'ma_pcnl');

        $sql_upsert = "
            INSERT INTO danh_gia_pcnl (ma_hoc_sinh, hoc_ky, ma_nam, ma_pcnl, muc_dat_giua_ky, nhan_xet_giua_ky, muc_dat_cuoi_ky, nhan_xet_cuoi_ky)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                muc_dat_giua_ky = VALUES(muc_dat_giua_ky),
                nhan_xet_giua_ky = VALUES(nhan_xet_giua_ky),
                muc_dat_cuoi_ky = VALUES(muc_dat_cuoi_ky),
                nhan_xet_cuoi_ky = VALUES(nhan_xet_cuoi_ky)
        ";
        $stmt_up = mysqli_prepare($conn, $sql_upsert);

        foreach ($unlockedRows as $r) {
            $ma_hs = $r['ma_hs'];
            foreach ($codes as $code) {
                $md_gk = normalizeMucDatServer($r["gk_{$code}"] ?? '', $pageType);
                $nx_gk = trim($r["nx_gk_{$code}"] ?? '') ?: null;
                $md_ck = normalizeMucDatServer($r["ck_{$code}"] ?? '', $pageType);
                $nx_ck = trim($r["nx_ck_{$code}"] ?? '') ?: null;

                if ($md_gk !== null || $nx_gk !== null || $md_ck !== null || $nx_ck !== null) {
                    mysqli_stmt_bind_param($stmt_up, "ssssssss", $ma_hs, $hocKy, $namHoc, $code, $md_gk, $nx_gk, $md_ck, $nx_ck);
                    mysqli_stmt_execute($stmt_up);
                }
            }
        }

        $msg = 'Lưu đánh giá thành công!';
        if (!empty($skippedLockedStudents)) {
            $names = implode(', ', array_map(fn($s) => "{$s['ho_ten']} ({$s['ma_hs']})", $skippedLockedStudents));
            $msg .= " Đã bỏ qua " . count($skippedLockedStudents) . " học sinh đã ký chốt học bạ: {$names}.";
        }

        echo json_encode([
            'status'                  => 'success',
            'message'                 => $msg,
            'imported_count'          => count($unlockedRows),
            'skipped_locked_students' => $skippedLockedStudents,
            'suggestions'             => getPcnlSuggestionsByCriterion($conn, $prefixLike)
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($pageType === 'subject') {
        $sql_upsert = "
            INSERT INTO danh_gia_mon_hoc (ma_hoc_sinh, hoc_ky, ma_nam, ma_mon_hoc, muc_dat_giua_ky, nhan_xet_giua_ky, muc_dat_cuoi_ky, diem_cuoi_ky, nhan_xet_cuoi_ky)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                muc_dat_giua_ky = VALUES(muc_dat_giua_ky),
                nhan_xet_giua_ky = VALUES(nhan_xet_giua_ky),
                muc_dat_cuoi_ky = VALUES(muc_dat_cuoi_ky),
                diem_cuoi_ky = VALUES(diem_cuoi_ky),
                nhan_xet_cuoi_ky = VALUES(nhan_xet_cuoi_ky)
        ";
        $stmt_up = mysqli_prepare($conn, $sql_upsert);

        foreach ($unlockedRows as $r) {
            $ma_hs   = $r['ma_hs'];
            $md_gk   = normalizeMucDatServer($r['muc_dat_gk'] ?? '', 'subject');
            $nx_gk   = trim($r['nx_gk'] ?? '') ?: null;
            $md_ck   = normalizeMucDatServer($r['muc_dat_ck'] ?? '', 'subject');
            $diem_ck = normalizeDiemServer($r['diem_ck'] ?? '');
            $nx_ck   = trim($r['nx_ck'] ?? '') ?: null;

            mysqli_stmt_bind_param($stmt_up, "sssssssds", $ma_hs, $hocKy, $namHoc, $maMon, $md_gk, $nx_gk, $md_ck, $diem_ck, $nx_ck);
            mysqli_stmt_execute($stmt_up);
        }

        $msg = 'Lưu điểm môn học thành công!';
        if (!empty($skippedLockedStudents)) {
            $names = implode(', ', array_map(fn($s) => "{$s['ho_ten']} ({$s['ma_hs']})", $skippedLockedStudents));
            $msg .= " Đã bỏ qua " . count($skippedLockedStudents) . " học sinh đã ký chốt học bạ: {$names}.";
        }

        echo json_encode([
            'status'                  => 'success',
            'message'                 => $msg,
            'imported_count'          => count($unlockedRows),
            'skipped_locked_students' => $skippedLockedStudents,
            'suggestions'             => getSubjectSuggestions($conn, $maMon)
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
}

echo json_encode(['status' => 'error', 'message' => 'Yêu cầu không hợp lệ!']);