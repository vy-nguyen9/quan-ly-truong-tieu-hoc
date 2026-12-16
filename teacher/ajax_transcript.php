<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');

/**
 * Hàm tính kết quả đánh giá giáo dục cả năm, xét lên lớp và điều kiện danh hiệu
 * theo Điều 9 & Điều 13 Thông tư 27/2020/TT-BGDĐT
 */
function danhGiaCuoiNamHocSinh($conn, $ma_hs, $namHoc, $khoi, $mon_bat_buoc, $mon_co_diem) {
    $tong_so_mon_can_nhap = count($mon_bat_buoc);

    // 1. Lấy kết quả đánh giá môn học HK1 và HK2
    $sql_dmon = "SELECT ma_mon_hoc, hoc_ky, diem_cuoi_ky, muc_dat_cuoi_ky, nhan_xet_cuoi_ky
                 FROM danh_gia_mon_hoc
                 WHERE ma_hoc_sinh = ? AND ma_nam = ? AND hoc_ky IN ('HK1', 'HK2')";
    $stmt_dm = mysqli_prepare($conn, $sql_dmon);
    mysqli_stmt_bind_param($stmt_dm, "ss", $ma_hs, $namHoc);
    mysqli_stmt_execute($stmt_dm);
    $rows_dm = mysqli_fetch_all(mysqli_stmt_get_result($stmt_dm), MYSQLI_ASSOC);

    $mon_hk1 = [];
    $mon_hk2 = [];
    foreach ($rows_dm as $dm) {
        if (!in_array($dm['ma_mon_hoc'], $mon_bat_buoc, true)) continue;
        $hk = strtoupper(trim($dm['hoc_ky']));
        if ($hk === 'HK1') $mon_hk1[$dm['ma_mon_hoc']] = $dm;
        elseif ($hk === 'HK2') $mon_hk2[$dm['ma_mon_hoc']] = $dm;
    }

    $so_mon_c = 0;
    $so_mon_t = 0;
    $mon_da_nhap = 0;
    $diem_thap_nhat = 10;
    $has_diem = false;
    $co_tien_bo_mon = false;
    $rank_mon = ['C' => 1, 'H' => 2, 'T' => 3];

    foreach ($mon_bat_buoc as $ma_mon) {
        if (!isset($mon_hk2[$ma_mon])) continue;
        $dm = $mon_hk2[$ma_mon];

        $muc_dat = strtoupper(trim((string)($dm['muc_dat_cuoi_ky'] ?? '')));
        $co_muc_dat = ($muc_dat !== '');
        $can_diem = in_array($ma_mon, $mon_co_diem, true);
        $co_diem = ($dm['diem_cuoi_ky'] !== null && trim((string)$dm['diem_cuoi_ky']) !== '');
        $co_nhan_xet = (trim((string)($dm['nhan_xet_cuoi_ky'] ?? '')) !== '');

        if ($co_muc_dat && $co_nhan_xet && (!$can_diem || $co_diem)) {
            $mon_da_nhap++;
            if ($muc_dat === 'C') $so_mon_c++;
            elseif ($muc_dat === 'T') $so_mon_t++;
        }

        if ($can_diem && $co_diem) {
            $has_diem = true;
            $d = (float)$dm['diem_cuoi_ky'];
            if ($d < $diem_thap_nhat) {
                $diem_thap_nhat = $d;
            }
        }

        // Kiểm tra tiến bộ mức đạt môn học từ HK1 -> HK2
        if (isset($mon_hk1[$ma_mon])) {
            $m1 = strtoupper(trim((string)($mon_hk1[$ma_mon]['muc_dat_cuoi_ky'] ?? '')));
            if (($rank_mon[$muc_dat] ?? 0) > ($rank_mon[$m1] ?? 0) && ($rank_mon[$m1] ?? 0) > 0) {
                $co_tien_bo_mon = true;
            }
        }
    }

    // 2. Lấy kết quả đánh giá PCNL HK1 và HK2
    $sql_dpcnl = "SELECT ma_pcnl, hoc_ky, muc_dat_cuoi_ky AS muc_dat, nhan_xet_cuoi_ky AS nhan_xet
                  FROM danh_gia_pcnl
                  WHERE ma_hoc_sinh = ? AND ma_nam = ? AND hoc_ky IN ('HK1', 'HK2')";
    $stmt_dp = mysqli_prepare($conn, $sql_dpcnl);
    mysqli_stmt_bind_param($stmt_dp, "ss", $ma_hs, $namHoc);
    mysqli_stmt_execute($stmt_dp);
    $rows_dp = mysqli_fetch_all(mysqli_stmt_get_result($stmt_dp), MYSQLI_ASSOC);

    $pcnl_codes = ['PC01', 'PC02', 'PC03', 'PC04', 'PC05', 'NL01', 'NL02', 'NL03'];
    $pcnl_hk1 = [];
    $pcnl_hk2 = [];
    foreach ($rows_dp as $dp) {
        if (!in_array($dp['ma_pcnl'], $pcnl_codes, true)) continue;
        $hk = strtoupper(trim($dp['hoc_ky']));
        if ($hk === 'HK1') $pcnl_hk1[$dp['ma_pcnl']] = $dp;
        elseif ($hk === 'HK2') $pcnl_hk2[$dp['ma_pcnl']] = $dp;
    }

    $so_pcnl_c = 0;
    $so_pcnl_t = 0;
    $tong_pcnl = 0;
    $co_tien_bo_pcnl = false;
    $rank_pcnl = ['C' => 1, 'Đ' => 2, 'D' => 2, 'T' => 3];

    foreach ($pcnl_codes as $code) {
        if (!isset($pcnl_hk2[$code])) continue;
        $dp = $pcnl_hk2[$code];
        $muc = mb_strtoupper(trim((string)($dp['muc_dat'] ?? '')), 'UTF-8');

        if ($muc !== '' && trim((string)($dp['nhan_xet'] ?? '')) !== '') {
            $tong_pcnl++;
            if ($muc === 'C') $so_pcnl_c++;
            elseif ($muc === 'T') $so_pcnl_t++;
        }

        if (isset($pcnl_hk1[$code])) {
            $m1 = mb_strtoupper(trim((string)($pcnl_hk1[$code]['muc_dat'] ?? '')), 'UTF-8');
            if (($rank_pcnl[$muc] ?? 0) > ($rank_pcnl[$m1] ?? 0) && ($rank_pcnl[$m1] ?? 0) > 0) {
                $co_tien_bo_pcnl = true;
            }
        }
    }

    // 3. Đếm tổng số ngày nghỉ cả năm
    $sql_dd = "
        SELECT SUM(buoi_nghi_sang + buoi_nghi_chieu) / 2.0 AS tong_ngay_nghi
        FROM (
            SELECT
                CASE WHEN COUNT(CASE WHEN tiet_hoc BETWEEN 1 AND 4 THEN 1 END) > 0
                      AND COUNT(CASE WHEN tiet_hoc BETWEEN 1 AND 4 AND LOWER(trang_thai) NOT LIKE '%vắng%' THEN 1 END) = 0
                THEN 1 ELSE 0 END AS buoi_nghi_sang,
                CASE WHEN COUNT(CASE WHEN tiet_hoc BETWEEN 5 AND 8 THEN 1 END) > 0
                      AND COUNT(CASE WHEN tiet_hoc BETWEEN 5 AND 8 AND LOWER(trang_thai) NOT LIKE '%vắng%' THEN 1 END) = 0
                THEN 1 ELSE 0 END AS buoi_nghi_chieu
            FROM diem_danh WHERE ma_hoc_sinh = ? AND ma_nam = ? GROUP BY ngay
        ) AS tk
    ";
    $stmt_dd = mysqli_prepare($conn, $sql_dd);
    mysqli_stmt_bind_param($stmt_dd, "ss", $ma_hs, $namHoc);
    mysqli_stmt_execute($stmt_dd);
    $res_dd = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_dd));
    $tong_ngay_nghi = $res_dd['tong_ngay_nghi'] !== null ? (float)$res_dd['tong_ngay_nghi'] : 0;

    $du_dieu_kien_xet = ($mon_da_nhap >= $tong_so_mon_can_nhap && $tong_pcnl >= 8);

    // 4. Phân loại kết quả giáo dục cả năm theo Điều 9 Thông tư 27/2020/TT-BGDĐT
    $ket_qua_ca_nam = '';
    $len_lop = 0;
    $tu_dong_xuat_sac = false;
    $du_dieu_kien_tieu_bieu = false;

    if ($tong_ngay_nghi > 45) {
        $ket_qua_ca_nam = 'Chưa hoàn thành';
        $len_lop = 0;
    } elseif ($du_dieu_kien_xet) {
        if ($so_mon_c === 0 && $so_pcnl_c === 0 && (!$has_diem || $diem_thap_nhat >= 5)) {
            $len_lop = 1;

            if ($so_mon_t === $tong_so_mon_can_nhap && $so_pcnl_t === 8 && (!$has_diem || $diem_thap_nhat >= 9)) {
                $ket_qua_ca_nam = 'Hoàn thành xuất sắc';
                $tu_dong_xuat_sac = true;
            } elseif ($so_mon_t === $tong_so_mon_can_nhap && $so_pcnl_t === 8 && (!$has_diem || $diem_thap_nhat >= 7)) {
                $ket_qua_ca_nam = 'Hoàn thành tốt';
                // Điều 13: Hoàn thành tốt + xuất sắc >= 1 môn hoặc tiến bộ rõ rệt >= 1 PCNL/môn
                if ($so_mon_t >= 1 || $co_tien_bo_pcnl || $co_tien_bo_mon) {
                    $du_dieu_kien_tieu_bieu = true;
                }
            } else {
                $ket_qua_ca_nam = 'Hoàn thành';
            }
        } else {
            $ket_qua_ca_nam = 'Chưa hoàn thành';
            $len_lop = 0;
        }
    }

    return [
        'du_dieu_kien_xet'       => $du_dieu_kien_xet,
        'mon_da_nhap'            => $mon_da_nhap,
        'tong_so_mon_can_nhap'   => $tong_so_mon_can_nhap,
        'tong_pcnl'              => $tong_pcnl,
        'ket_qua_ca_nam'         => $ket_qua_ca_nam,
        'duoc_len_lop'           => $len_lop,
        'tu_dong_xuat_sac'       => $tu_dong_xuat_sac,
        'du_dieu_kien_tieu_bieu' => $du_dieu_kien_tieu_bieu
    ];
}

function getMonBatBuocVaMonCoDiem($conn, $khoi) {
    $sql_mon_khoi = "SELECT ma_mon FROM mon_hoc_khoi WHERE khoi = ?";
    $stmt_mon_khoi = mysqli_prepare($conn, $sql_mon_khoi);
    mysqli_stmt_bind_param($stmt_mon_khoi, "i", $khoi);
    mysqli_stmt_execute($stmt_mon_khoi);
    $mon_bat_buoc = array_column(mysqli_fetch_all(mysqli_stmt_get_result($stmt_mon_khoi), MYSQLI_ASSOC), 'ma_mon');

    $res_ht = mysqli_query($conn, "SELECT ma_mon, hinh_thuc_danh_gia FROM mon_hoc");
    $mon_co_diem = [];
    while ($row_ht = mysqli_fetch_assoc($res_ht)) {
        if ($row_ht['hinh_thuc_danh_gia'] === 'diem_va_chu') {
            $mon_co_diem[] = $row_ht['ma_mon'];
        } elseif ($row_ht['hinh_thuc_danh_gia'] === 'diem_va_chu_tu_k3' && in_array((int)$khoi, [3, 4, 5], true)) {
            $mon_co_diem[] = $row_ht['ma_mon'];
        } elseif ($row_ht['hinh_thuc_danh_gia'] === 'diem_va_chu_tu_k4' && in_array((int)$khoi, [4, 5], true)) {
            $mon_co_diem[] = $row_ht['ma_mon'];
        }
    }

    return [$mon_bat_buoc, $mon_co_diem];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ==========================================
    // 1. TẢI DỮ LIỆU HỌC BẠ (DANH SÁCH)
    // ==========================================
    if ($action === 'get_danh_sach_hoc_ba') {
        $namHoc = $_POST['namHoc'];
        $lopData = explode('_', $_POST['lopData']);
        $searchKeyword = trim($_POST['searchKeyword'] ?? '');

        if (count($lopData) < 4) {
            echo json_encode(['status' => 'error', 'message' => 'Dữ liệu lớp không hợp lệ.']);
            exit;
        }

        $khoi = (int)$lopData[0];

        $sql_hs = "SELECT nd.ma_nguoi_dung AS ma_hs, nd.ho, nd.ten, nd.ngay_sinh
                   FROM hoc_sinh_lop hsl
                   JOIN nguoi_dung nd ON hsl.ma_hoc_sinh = nd.ma_nguoi_dung
                   WHERE hsl.ma_nam = ? AND hsl.khoi = ? AND hsl.ma_nhom_lop = ? AND hsl.stt = ? AND hsl.ma_truong = ?";

        $params = [$namHoc, $lopData[0], $lopData[1], $lopData[2], $lopData[3]];
        $types = "sssss";

        if ($searchKeyword !== '') {
            $sql_hs .= " AND (nd.ma_nguoi_dung LIKE ? OR nd.ho LIKE ? OR nd.ten LIKE ?)";
            $kw = "%" . $searchKeyword . "%";
            array_push($params, $kw, $kw, $kw);
            $types .= "sss";
        }
        $sql_hs .= " ORDER BY nd.ten ASC, nd.ho ASC";

        $stmt = mysqli_prepare($conn, $sql_hs);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $students = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

        // Kiểm tra chốt toàn lớp
        $da_chot_lop = 0;
        if (count($students) > 0) {
            $sql_check = "SELECT COUNT(*) AS so_luong_chot
                          FROM hoc_ba hb
                          JOIN hoc_sinh_lop hsl ON hb.ma_hoc_sinh = hsl.ma_hoc_sinh AND hb.ma_nam = hsl.ma_nam
                          WHERE hsl.ma_nam = ? AND hsl.khoi = ? AND hsl.ma_nhom_lop = ? AND hsl.stt = ? AND hsl.ma_truong = ? AND hb.da_chot = 1";
            $stmt_check = mysqli_prepare($conn, $sql_check);
            mysqli_stmt_bind_param($stmt_check, "sssss", $namHoc, $lopData[0], $lopData[1], $lopData[2], $lopData[3]);
            mysqli_stmt_execute($stmt_check);
            $res_check = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));

            if ($res_check && (int)$res_check['so_luong_chot'] === count($students)) {
                $da_chot_lop = 1;
            }
        }

        // Lấy dữ liệu đã lưu trong bảng hoc_ba
        $sql_hb = "SELECT ma_hoc_sinh, ket_qua_ca_nam, danh_hieu, da_chot, duoc_len_lop FROM hoc_ba WHERE ma_nam = ?";
        $stmt_hb = mysqli_prepare($conn, $sql_hb);
        mysqli_stmt_bind_param($stmt_hb, "s", $namHoc);
        mysqli_stmt_execute($stmt_hb);
        $hb_data = mysqli_fetch_all(mysqli_stmt_get_result($stmt_hb), MYSQLI_ASSOC);
        $hb_map = [];
        foreach ($hb_data as $h) {
            $hb_map[$h['ma_hoc_sinh']] = $h;
        }

        [$mon_bat_buoc, $mon_co_diem] = getMonBatBuocVaMonCoDiem($conn, $khoi);

        foreach ($students as &$hs) {
            $ma_hs = $hs['ma_hs'];
            $eval = danhGiaCuoiNamHocSinh($conn, $ma_hs, $namHoc, $khoi, $mon_bat_buoc, $mon_co_diem);

            $da_chot = (int)($hb_map[$ma_hs]['da_chot'] ?? 0);
            $hs['da_chot'] = $da_chot;

            if ($da_chot === 1) {
                $hs['ket_qua_ca_nam'] = $hb_map[$ma_hs]['ket_qua_ca_nam'] ?: $eval['ket_qua_ca_nam'];
                $hs['danh_hieu'] = $hb_map[$ma_hs]['danh_hieu'] ?? '';
                $hs['duoc_len_lop'] = (int)($hb_map[$ma_hs]['duoc_len_lop'] ?? 0);
            } else {
                $hs['ket_qua_ca_nam'] = $eval['ket_qua_ca_nam'];
                $hs['danh_hieu'] = $eval['tu_dong_xuat_sac'] ? 'Học sinh Xuất sắc' : '';
                $hs['duoc_len_lop'] = $eval['duoc_len_lop'];
            }

            $hs['du_dieu_kien_xet'] = $eval['du_dieu_kien_xet'];
            $hs['du_dieu_kien_tieu_bieu'] = $eval['du_dieu_kien_tieu_bieu'];
        }

        echo json_encode(['status' => 'success', 'data' => $students, 'da_chot' => $da_chot_lop], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ==========================================
    // 2. KÝ CHỐT HỌC BẠ (CẢ LỚP HOẶC CÁ NHÂN)
    // ==========================================
    if ($action === 'chot_hoc_ba_toan_lop' || $action === 'chot_hoc_ba_ca_nhan') {
        $ma_nguoi_dung = $_SESSION['user_id'];
        $namHoc = $_POST['namHoc'];
        $lopData = explode('_', $_POST['lopData']);
        $ma_hs_req = $_POST['ma_hs'] ?? '';

        $tieu_bieu_ids = json_decode($_POST['tieu_bieu_ids'] ?? '[]', true);
        if (!is_array($tieu_bieu_ids)) {
            $tieu_bieu_ids = [];
        }

        $khoi = (int)$lopData[0];
        $ma_nhom_lop = $lopData[1];
        $stt = $lopData[2];
        $ma_truong = $lopData[3];

        $sql_gvcn = "SELECT chu_nhiem FROM lop_hoc WHERE ma_nam = ? AND khoi = ? AND ma_nhom_lop = ? AND stt = ? AND ma_truong = ?";
        $stmt_gvcn = mysqli_prepare($conn, $sql_gvcn);
        mysqli_stmt_bind_param($stmt_gvcn, "sisis", $namHoc, $khoi, $ma_nhom_lop, $stt, $ma_truong);
        mysqli_stmt_execute($stmt_gvcn);
        $res_gvcn = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_gvcn));

        if (!$res_gvcn || $res_gvcn['chu_nhiem'] !== $ma_nguoi_dung) {
            echo json_encode(['status' => 'error', 'message' => 'Lỗi: Không có quyền chủ nhiệm.']);
            exit;
        }

        if ($action === 'chot_hoc_ba_toan_lop') {
            $sql_hs = "SELECT ma_hoc_sinh FROM hoc_sinh_lop WHERE ma_nam = ? AND khoi = ? AND ma_nhom_lop = ? AND stt = ? AND ma_truong = ?";
            $stmt_hs = mysqli_prepare($conn, $sql_hs);
            mysqli_stmt_bind_param($stmt_hs, "sisis", $namHoc, $khoi, $ma_nhom_lop, $stt, $ma_truong);
            mysqli_stmt_execute($stmt_hs);
            $ds_hoc_sinh = mysqli_fetch_all(mysqli_stmt_get_result($stmt_hs), MYSQLI_ASSOC);
        } else {
            $ds_hoc_sinh = [['ma_hoc_sinh' => $ma_hs_req]];
        }

        if (count($ds_hoc_sinh) === 0) {
            echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy học sinh.']);
            exit;
        }

        [$mon_bat_buoc, $mon_co_diem] = getMonBatBuocVaMonCoDiem($conn, $khoi);

        mysqli_begin_transaction($conn);
        try {
            foreach ($ds_hoc_sinh as $hs) {
                $ma_hs = $hs['ma_hoc_sinh'];
                $eval = danhGiaCuoiNamHocSinh($conn, $ma_hs, $namHoc, $khoi, $mon_bat_buoc, $mon_co_diem);

                if (!$eval['du_dieu_kien_xet']) {
                    throw new Exception("Học sinh [{$ma_hs}] chưa đủ dữ liệu HK2 để xét. (Môn: {$eval['mon_da_nhap']}/{$eval['tong_so_mon_can_nhap']} | PCNL: {$eval['tong_pcnl']}/8) - Vui lòng kiểm tra lại ô Nhận xét hoặc Điểm số.");
                }

                $ket_qua_ca_nam = $eval['ket_qua_ca_nam'];
                $len_lop = $eval['duoc_len_lop'];
                $danh_hieu = '';

                if ($eval['tu_dong_xuat_sac']) {
                    $danh_hieu = 'Học sinh Xuất sắc';
                } elseif ($eval['du_dieu_kien_tieu_bieu'] && in_array($ma_hs, $tieu_bieu_ids, true)) {
                    $danh_hieu = 'Học sinh Tiêu biểu hoàn thành tốt trong học tập và rèn luyện';
                }

                $nam_gon = str_replace('-', '', $namHoc);
                $ma_hb = "HB_" . $ma_hs . "_" . $nam_gon;
                if (strlen($ma_hb) > 20) {
                    $ma_hb = substr('HB' . substr(hash('crc32b', $ma_hs . '|' . $namHoc), 0, 8) . $nam_gon, 0, 20);
                }

                $sql_up_hb = "
                    INSERT INTO hoc_ba (ma_hoc_ba, ma_hoc_sinh, ma_nam, khoi, ma_nhom_lop, stt, ket_qua_ca_nam, danh_hieu, duoc_len_lop, da_chot, ngay_chot, ma_truong)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, CURRENT_TIMESTAMP, ?)
                    ON DUPLICATE KEY UPDATE
                        ket_qua_ca_nam = VALUES(ket_qua_ca_nam),
                        danh_hieu = VALUES(danh_hieu),
                        duoc_len_lop = VALUES(duoc_len_lop),
                        da_chot = 1,
                        ngay_chot = CURRENT_TIMESTAMP
                ";
                $stmt_up_hb = mysqli_prepare($conn, $sql_up_hb);
                mysqli_stmt_bind_param(
                    $stmt_up_hb,
                    "sssisissis",
                    $ma_hb,
                    $ma_hs,
                    $namHoc,
                    $khoi,
                    $ma_nhom_lop,
                    $stt,
                    $ket_qua_ca_nam,
                    $danh_hieu,
                    $len_lop,
                    $ma_truong
                );
                if (!mysqli_stmt_execute($stmt_up_hb)) {
                    throw new Exception(mysqli_stmt_error($stmt_up_hb));
                }
            }

            mysqli_commit($conn);
            echo json_encode(['status' => 'success', 'message' => 'Đã thực hiện Ký chốt và lưu Kết quả cả năm / Danh hiệu thành công!']);
        } catch (Exception $e) {
            mysqli_rollback($conn);
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        exit;
    }
}
?>