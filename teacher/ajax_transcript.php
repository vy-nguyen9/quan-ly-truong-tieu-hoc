<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');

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

        // Lấy danh sách HS
        $sql_hs = "SELECT nd.ma_nguoi_dung as ma_hs, nd.ho, nd.ten, nd.ngay_sinh 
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

        // Lấy trạng thái chốt 
        $da_chot_lop = 0;
        if(count($students) > 0) {
            $sql_check = "SELECT COUNT(*) as so_luong_chot FROM hoc_ba hb JOIN hoc_sinh_lop hsl ON hb.ma_hoc_sinh = hsl.ma_hoc_sinh WHERE hsl.ma_nam = ? AND hsl.khoi = ? AND hsl.ma_nhom_lop = ? AND hsl.stt = ? AND hsl.ma_truong = ? AND hb.ma_nam = ? AND hb.da_chot = 1";
            $stmt_check = mysqli_prepare($conn, $sql_check);
            mysqli_stmt_bind_param($stmt_check, "ssssss", $namHoc, $lopData[0], $lopData[1], $lopData[2], $lopData[3], $namHoc);
            mysqli_stmt_execute($stmt_check);
            $res_check = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));
            
            // Chỉ khi 100% học sinh trong danh sách hiện tại đều đã chốt thì mới ẩn nút "Ký chốt cả lớp"
            if ($res_check && $res_check['so_luong_chot'] == count($students)) {
                $da_chot_lop = 1;
            }
        }

        // Lấy trạng thái chốt riêng lẻ
        $sql_hb = "SELECT ma_hoc_sinh, da_chot, duoc_len_lop FROM hoc_ba WHERE ma_nam = ?";
        $stmt_hb = mysqli_prepare($conn, $sql_hb);
        mysqli_stmt_bind_param($stmt_hb, "s", $namHoc);
        mysqli_stmt_execute($stmt_hb);
        $hb_data = mysqli_fetch_all(mysqli_stmt_get_result($stmt_hb), MYSQLI_ASSOC);
        $hb_map = [];
        foreach ($hb_data as $h) { 
            $hb_map[$h['ma_hoc_sinh']] = [
                'da_chot' => $h['da_chot'], 
                'duoc_len_lop' => $h['duoc_len_lop']
            ]; 
        }

        foreach ($students as &$hs) {
            $hs['da_chot'] = $hb_map[$hs['ma_hs']]['da_chot'] ?? 0;
            $hs['duoc_len_lop'] = $hb_map[$hs['ma_hs']]['duoc_len_lop'] ?? 0;
        }
        
        echo json_encode(['status' => 'success', 'data' => $students, 'da_chot' => $da_chot_lop]);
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
        
        $khoi = $lopData[0];
        $ma_nhom_lop = $lopData[1];
        $stt = $lopData[2];
        $ma_truong = $lopData[3];

        $sql_gvcn = "SELECT chu_nhiem FROM lop_hoc WHERE ma_nam = ? AND khoi = ? AND ma_nhom_lop = ? AND stt = ? AND ma_truong = ?";
        $stmt_gvcn = mysqli_prepare($conn, $sql_gvcn);
        mysqli_stmt_bind_param($stmt_gvcn, "sssss", $namHoc, $khoi, $ma_nhom_lop, $stt, $ma_truong);
        mysqli_stmt_execute($stmt_gvcn);
        $res_gvcn = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_gvcn));

        if (!$res_gvcn || $res_gvcn['chu_nhiem'] !== $ma_nguoi_dung) {
            echo json_encode(['status' => 'error', 'message' => 'Lỗi: Không có quyền chủ nhiệm.']);
            exit;
        }

        if ($action === 'chot_hoc_ba_toan_lop') {
            $sql_hs = "SELECT ma_hoc_sinh FROM hoc_sinh_lop WHERE ma_nam = ? AND khoi = ? AND ma_nhom_lop = ? AND stt = ? AND ma_truong = ?";
            $stmt_hs = mysqli_prepare($conn, $sql_hs);
            mysqli_stmt_bind_param($stmt_hs, "sssss", $namHoc, $khoi, $ma_nhom_lop, $stt, $ma_truong);
            mysqli_stmt_execute($stmt_hs);
            $ds_hoc_sinh = mysqli_fetch_all(mysqli_stmt_get_result($stmt_hs), MYSQLI_ASSOC);
        } else {
            $ds_hoc_sinh = [['ma_hoc_sinh' => $ma_hs_req]];
        }

        if (count($ds_hoc_sinh) === 0) {
            echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy học sinh.']);
            exit;
        }

        // Lấy danh sách Môn Học Bắt Buộc cho Khối này
        $sql_mon_khoi = "SELECT ma_mon FROM mon_hoc_khoi WHERE khoi = ?";
        $stmt_mon_khoi = mysqli_prepare($conn, $sql_mon_khoi);
        mysqli_stmt_bind_param($stmt_mon_khoi, "i", $khoi);
        mysqli_stmt_execute($stmt_mon_khoi);
        $mon_bat_buoc = array_column(mysqli_fetch_all(mysqli_stmt_get_result($stmt_mon_khoi), MYSQLI_ASSOC), 'ma_mon');
        $tong_so_mon_can_nhap = count($mon_bat_buoc);

        mysqli_begin_transaction($conn);
        try {
            foreach ($ds_hoc_sinh as $hs) {
                $ma_hs = $hs['ma_hoc_sinh'];
                
                // Thu thập điểm của học sinh (Kỳ 2)
                $sql_dmon = "SELECT ma_mon_hoc, diem_cuoi_ky, muc_dat_cuoi_ky, nhan_xet_cuoi_ky FROM danh_gia_mon_hoc WHERE ma_hoc_sinh = ? AND ma_nam = ? AND hoc_ky = 'HK2'";
                $stmt_dm = mysqli_prepare($conn, $sql_dmon);
                mysqli_stmt_bind_param($stmt_dm, "ss", $ma_hs, $namHoc);
                mysqli_stmt_execute($stmt_dm);
                $diem_mon = mysqli_fetch_all(mysqli_stmt_get_result($stmt_dm), MYSQLI_ASSOC);

                $so_mon_c = 0; $so_mon_t = 0; $mon_da_nhap = 0;
                $diem_thap_nhat = 10; $has_diem = false;
                
                // Lấy hình thức đánh giá từ CSDL kết hợp với khối học hiện tại
                $sql_hinh_thuc = "SELECT ma_mon, hinh_thuc_danh_gia FROM mon_hoc";
                $res_ht = mysqli_query($conn, $sql_hinh_thuc);
                $mon_co_diem = [];
                
                while($row_ht = mysqli_fetch_assoc($res_ht)) {
                    if ($row_ht['hinh_thuc_danh_gia'] === 'diem_va_chu') {
                        $mon_co_diem[] = $row_ht['ma_mon'];
                    } elseif ($row_ht['hinh_thuc_danh_gia'] === 'diem_va_chu_tu_k3' && in_array($khoi, [3, 4, 5])) {
                        $mon_co_diem[] = $row_ht['ma_mon'];
                    } elseif ($row_ht['hinh_thuc_danh_gia'] === 'diem_va_chu_tu_k4' && in_array($khoi, [4, 5])) {
                        $mon_co_diem[] = $row_ht['ma_mon'];
                    }
                }

                foreach($diem_mon as $dm) {
                    if (!in_array($dm['ma_mon_hoc'], $mon_bat_buoc)) continue;
                    
                    $co_muc_dat = !empty($dm['muc_dat_cuoi_ky']);
                    $can_diem = in_array($dm['ma_mon_hoc'], $mon_co_diem);
                    $co_diem = ($dm['diem_cuoi_ky'] !== null && trim($dm['diem_cuoi_ky']) !== '');
                    $co_nhan_xet = (trim($dm['nhan_xet_cuoi_ky']) !== '');

                    // FIX TẬN GỐC: Học bạ yêu cầu phải có đủ Mức đạt + Nhận xét + (Điểm nếu là môn cho điểm) mới tính là đã nhập
                    if ($co_muc_dat && $co_nhan_xet && (!$can_diem || $co_diem)) {
                        $mon_da_nhap++;
                        if($dm['muc_dat_cuoi_ky'] === 'C') $so_mon_c++;
                        elseif($dm['muc_dat_cuoi_ky'] === 'T') $so_mon_t++;
                    }
                    
                    // Chỉ lấy điểm của các môn có yêu cầu điểm số để xét danh hiệu
                    if($can_diem && $co_diem) {
                        $has_diem = true;
                        if ((float)$dm['diem_cuoi_ky'] < $diem_thap_nhat) {
                            $diem_thap_nhat = (float)$dm['diem_cuoi_ky'];
                        }
                    }
                }

                // Thu thập PCNL (Đã bổ sung truy vấn lấy nhan_xet_cuoi_ky)
                $sql_dpcnl = "SELECT ma_pcnl, muc_dat_cuoi_ky as muc_dat, nhan_xet_cuoi_ky as nhan_xet FROM danh_gia_pcnl WHERE ma_hoc_sinh = ? AND ma_nam = ? AND hoc_ky = 'HK2'";
                $stmt_dp = mysqli_prepare($conn, $sql_dpcnl);
                mysqli_stmt_bind_param($stmt_dp, "ss", $ma_hs, $namHoc);
                mysqli_stmt_execute($stmt_dp);
                $diem_pcnl = mysqli_fetch_all(mysqli_stmt_get_result($stmt_dp), MYSQLI_ASSOC);

                $so_pcnl_c = 0; $so_pcnl_t = 0; $tong_pcnl = 0;
                foreach($diem_pcnl as $dp) {
                    if (in_array($dp['ma_pcnl'], ['PC01','PC02','PC03','PC04','PC05','NL01','NL02','NL03'])) {
                        // FIX: Yêu cầu PCNL phải có ĐỦ cả Mức đạt VÀ Nhận xét mới tính là đã nhập
                        if (!empty($dp['muc_dat']) && trim($dp['nhan_xet']) !== '') {
                            $tong_pcnl++;
                            if($dp['muc_dat'] === 'C') $so_pcnl_c++;
                            elseif($dp['muc_dat'] === 'T') $so_pcnl_t++;
                        }
                    }
                }

                // Đếm ngày nghỉ để ghi vào CSDL chốt học bạ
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

                // 1. Kiểm tra Nhập đủ
                if ($mon_da_nhap < $tong_so_mon_can_nhap || $tong_pcnl < 8) {
                    throw new Exception("Học sinh [{$ma_hs}] chưa đủ điểm HK2 để xét. (Môn: {$mon_da_nhap}/{$tong_so_mon_can_nhap} | PCNL: {$tong_pcnl}/8) - Vui lòng kiểm tra lại ô Nhận xét hoặc Điểm số.");
                }

                // 2. Thuật toán Xếp loại 
                $len_lop = 0;
                $danh_hieu = '';
                
                // Nếu nghỉ từ 45 ngày trở xuống mới được xét lên lớp và xét học lực
                if ($tong_ngay_nghi <= 45) {
                    if ($so_mon_c == 0 && $so_pcnl_c == 0 && (!$has_diem || $diem_thap_nhat >= 5)) {
                        $len_lop = 1; 
                        
                        if ($so_mon_t == $tong_so_mon_can_nhap && $so_pcnl_t == 8 && $has_diem && $diem_thap_nhat >= 9) {
                            $danh_hieu = 'Học sinh Xuất sắc';
                        } elseif ($so_mon_t == $tong_so_mon_can_nhap && $so_pcnl_t == 8 && $has_diem && $diem_thap_nhat >= 7) {
                            $danh_hieu = 'Học sinh Tiêu biểu';
                        }
                    }
                }

                $nam_gon = str_replace('-', '', $namHoc);
                $ma_hb = "HB_" . $ma_hs . "_" . $nam_gon;
                if (strlen($ma_hb) > 20) {
                    $ma_hb = substr('HB' . substr(hash('crc32b', $ma_hs . '|' . $namHoc), 0, 8) . $nam_gon, 0, 20);
                } 
                
                $sql_up_hb = "
                    INSERT INTO hoc_ba (ma_hoc_ba, ma_hoc_sinh, ma_nam, khoi, ma_nhom_lop, stt, danh_hieu, duoc_len_lop, da_chot, ngay_chot, ma_truong)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, CURRENT_TIMESTAMP, ?)
                    ON DUPLICATE KEY UPDATE 
                    danh_hieu = VALUES(danh_hieu),
                    duoc_len_lop = VALUES(duoc_len_lop),
                    da_chot = 1,
                    ngay_chot = CURRENT_TIMESTAMP
                ";
                $stmt_up_hb = mysqli_prepare($conn, $sql_up_hb);
                mysqli_stmt_bind_param($stmt_up_hb, "sssssssss", $ma_hb, $ma_hs, $namHoc, $khoi, $ma_nhom_lop, $stt, $danh_hieu, $len_lop, $ma_truong);
                if (!mysqli_stmt_execute($stmt_up_hb)) {
                    throw new Exception(mysqli_stmt_error($stmt_up_hb));
                }
            }
            mysqli_commit($conn);
            echo json_encode(['status' => 'success', 'message' => 'Đã thực hiện Ký chốt thành công!']);
        } catch (Exception $e) {
            mysqli_rollback($conn);
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        exit;
    }
}
?>