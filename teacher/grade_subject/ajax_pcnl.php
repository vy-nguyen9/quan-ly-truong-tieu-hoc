<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../../config/database.php';

$action = $_REQUEST['action'] ?? '';

// 1. LẤY GỢI Ý NHẬN XÉT TỪ CSDL
if ($action === 'suggest') {
    $ma_pcnl = trim($_GET['ma_pcnl'] ?? '');
    $muc_dat = trim($_GET['muc_dat'] ?? '');

    if ($ma_pcnl === '' || $muc_dat === '') {
        echo json_encode(['success' => false, 'suggestions' => []]);
        exit;
    }

    $sql = "
        SELECT nhan_xet, COUNT(*) AS tan_suat
        FROM (
            SELECT nhan_xet_giua_ky AS nhan_xet 
            FROM danh_gia_pcnl 
            WHERE ma_pcnl = ? AND muc_dat_giua_ky = ? AND nhan_xet_giua_ky IS NOT NULL AND TRIM(nhan_xet_giua_ky) != ''
            UNION ALL
            SELECT nhan_xet_cuoi_ky AS nhan_xet 
            FROM danh_gia_pcnl 
            WHERE ma_pcnl = ? AND muc_dat_cuoi_ky = ? AND nhan_xet_cuoi_ky IS NOT NULL AND TRIM(nhan_xet_cuoi_ky) != ''
        ) AS tmp
        GROUP BY nhan_xet
        ORDER BY tan_suat DESC
        LIMIT 5
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $ma_pcnl, $muc_dat, $ma_pcnl, $muc_dat);
    $stmt->execute();
    $res = $stmt->get_result();

    $suggestions = [];
    while ($row = $res->fetch_assoc()) {
        $suggestions[] = $row['nhan_xet'];
    }

    echo json_encode(['success' => true, 'suggestions' => $suggestions], JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. LƯU ĐÁNH GIÁ PHẨM CHẤT / NĂNG LỰC VÀO BẢNG danh_gia_pcnl (CHẶN NẾU ĐÃ KÝ CHỐT HỌC BẠ)
if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $ma_nam = trim($_POST['ma_nam'] ?? '');
    $hoc_ky = trim($_POST['hoc_ky'] ?? '');
    $danh_gia = $_POST['danh_gia'] ?? [];

    if ($ma_nam === '' || $hoc_ky === '' || empty($danh_gia)) {
        echo json_encode(['success' => false, 'message' => 'Thiếu thông tin năm học, học kỳ hoặc dữ liệu đánh giá!']);
        exit;
    }

    // Lấy danh sách học sinh đã ký chốt học bạ (da_chot = 1)
    $lockedMap = [];
    $stmt_lock = $conn->prepare("SELECT ma_hoc_sinh FROM hoc_ba WHERE ma_nam = ? AND da_chot = 1");
    $stmt_lock->bind_param("s", $ma_nam);
    $stmt_lock->execute();
    $res_lock = $stmt_lock->get_result();
    while ($row = $res_lock->fetch_assoc()) {
        $lockedMap[$row['ma_hoc_sinh']] = true;
    }

    $sql = "
        INSERT INTO danh_gia_pcnl (ma_hoc_sinh, hoc_ky, ma_nam, ma_pcnl, muc_dat_giua_ky, nhan_xet_giua_ky, muc_dat_cuoi_ky, nhan_xet_cuoi_ky)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            muc_dat_giua_ky = VALUES(muc_dat_giua_ky),
            nhan_xet_giua_ky = VALUES(nhan_xet_giua_ky),
            muc_dat_cuoi_ky = VALUES(muc_dat_cuoi_ky),
            nhan_xet_cuoi_ky = VALUES(nhan_xet_cuoi_ky)
    ";
    $stmt = $conn->prepare($sql);

    $count = 0;
    $skippedLocked = 0;

    foreach ($danh_gia as $ma_hs => $dots) {
        if (isset($lockedMap[$ma_hs])) {
            $skippedLocked++;
            continue;
        }

        $ds_ma_pc = array_unique(array_merge(
            array_keys($dots['giua_ky'] ?? []),
            array_keys($dots['cuoi_ky'] ?? [])
        ));

        foreach ($ds_ma_pc as $ma_pcnl) {
            $md_gk = trim($dots['giua_ky'][$ma_pcnl]['muc_dat'] ?? '') ?: null;
            $nx_gk = trim($dots['giua_ky'][$ma_pcnl]['nhan_xet'] ?? '') ?: null;
            $md_ck = trim($dots['cuoi_ky'][$ma_pcnl]['muc_dat'] ?? '') ?: null;
            $nx_ck = trim($dots['cuoi_ky'][$ma_pcnl]['nhan_xet'] ?? '') ?: null;

            if ($md_gk !== null || $nx_gk !== null || $md_ck !== null || $nx_ck !== null) {
                $stmt->bind_param("ssssssss", $ma_hs, $hoc_ky, $ma_nam, $ma_pcnl, $md_gk, $nx_gk, $md_ck, $nx_ck);
                $stmt->execute();
                $count++;
            }
        }
    }

    if ($count === 0 && $skippedLocked > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Học bạ đã được ký chốt, không thể nhập hoặc chỉnh sửa đánh giá!'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $msg = "Đã lưu thành công {$count} bản ghi đánh giá vào hệ thống!";
    if ($skippedLocked > 0) {
        $msg .= " (Đã bỏ qua {$skippedLocked} học sinh đã ký chốt học bạ).";
    }

    echo json_encode([
        'success' => true,
        'message' => $msg
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Hành động không hợp lệ']);