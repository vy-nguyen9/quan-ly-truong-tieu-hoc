<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ==========================================
    // 1. LẤY DANH SÁCH MÔN HỌC
    // ==========================================
    if ($action === 'get_subjects') {
        $namHoc = $_POST['namHoc'];
        $ma_gv = $_SESSION['user_id'];
        $lopData = explode('_', $_POST['lopData']); 
        if (count($lopData) < 4) { echo json_encode(['status' => 'error', 'message' => 'Dữ liệu lớp không hợp lệ.']); exit; }

        $sql = "SELECT DISTINCT pcd.ma_mon, mh.ten_mon, mh.hinh_thuc_danh_gia 
                FROM phan_cong_day pcd 
                JOIN mon_hoc mh ON pcd.ma_mon = mh.ma_mon 
                WHERE pcd.ma_nguoi_dung = ? AND pcd.ma_nam = ? AND pcd.khoi = ? AND pcd.ma_nhom_lop = ? AND pcd.stt = ? AND pcd.ma_truong = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssssss", $ma_gv, $namHoc, $lopData[0], $lopData[1], $lopData[2], $lopData[3]);
        mysqli_stmt_execute($stmt);
        echo json_encode(['status' => 'success', 'data' => mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC)]);
        exit;
    }

    // ==========================================
    // 2. LẤY DANH SÁCH HỌC SINH + ĐIỂM SỐ
    // ==========================================
    if ($action === 'get_students_grade') {
        $namHoc = $_POST['namHoc'];
        $hocKy = $_POST['hocKy'];
        $pageType = $_POST['pageType'];
        $lopData = explode('_', $_POST['lopData']);
        $maMon = $_POST['maMon'] ?? '';

        if (count($lopData) < 4) { echo json_encode(['status' => 'error', 'message' => 'Dữ liệu lớp không hợp lệ.']); exit; }

        $sql_hs = "SELECT nd.ma_nguoi_dung as ma_hs, nd.ho, nd.ten FROM hoc_sinh_lop hsl JOIN nguoi_dung nd ON hsl.ma_hoc_sinh = nd.ma_nguoi_dung WHERE hsl.ma_nam = ? AND hsl.khoi = ? AND hsl.ma_nhom_lop = ? AND hsl.stt = ? AND hsl.ma_truong = ? ORDER BY nd.ten ASC, nd.ho ASC";
        $stmt = mysqli_prepare($conn, $sql_hs);
        mysqli_stmt_bind_param($stmt, "sssss", $namHoc, $lopData[0], $lopData[1], $lopData[2], $lopData[3]);
        mysqli_stmt_execute($stmt);
        $students = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

        // NẾU LÀ TRANG MÔN HỌC
        if ($pageType === 'subject' && !empty($maMon)) {
            $sql_diem = "SELECT ma_hoc_sinh, muc_dat_giua_ky as muc_dat_gk, nhan_xet_giua_ky as nx_gk, muc_dat_cuoi_ky as muc_dat_ck, diem_cuoi_ky as diem_ck, nhan_xet_cuoi_ky as nx_ck FROM danh_gia_mon_hoc WHERE ma_mon_hoc = ? AND ma_nam = ? AND hoc_ky = ?";
            $stmt_diem = mysqli_prepare($conn, $sql_diem);
            mysqli_stmt_bind_param($stmt_diem, "sss", $maMon, $namHoc, $hocKy);
            mysqli_stmt_execute($stmt_diem);
            $diem_data = mysqli_fetch_all(mysqli_stmt_get_result($stmt_diem), MYSQLI_ASSOC);
            
            $diem_map = [];
            foreach ($diem_data as $d) $diem_map[$d['ma_hoc_sinh']] = $d;

            foreach ($students as &$hs) {
                if (isset($diem_map[$hs['ma_hs']])) {
                    $d = $diem_map[$hs['ma_hs']];
                    if ($d['diem_ck'] !== null && $d['diem_ck'] !== '' && (float)$d['diem_ck'] != 0) {
                        $d['diem_ck'] = (int) round((float)$d['diem_ck']); 
                    } else {
                        $d['diem_ck'] = '';
                    }
                    $hs = array_merge($hs, $d);
                }
            }
        } 
        // NẾU LÀ TRANG PHẨM CHẤT / NĂNG LỰC
        else if ($pageType === 'quality' || $pageType === 'ability') {
            $sql_pcnl = "SELECT ma_hoc_sinh, ma_pcnl, muc_dat_giua_ky, nhan_xet_giua_ky, muc_dat_cuoi_ky, nhan_xet_cuoi_ky FROM danh_gia_pcnl WHERE ma_nam = ? AND hoc_ky = ?";
            $stmt_pcnl = mysqli_prepare($conn, $sql_pcnl);
            mysqli_stmt_bind_param($stmt_pcnl, "ss", $namHoc, $hocKy);
            mysqli_stmt_execute($stmt_pcnl);
            $pcnl_data = mysqli_fetch_all(mysqli_stmt_get_result($stmt_pcnl), MYSQLI_ASSOC);
            
            $pcnl_map = [];
            foreach ($pcnl_data as $d) {
                $pcnl_map[$d['ma_hoc_sinh']][$d['ma_pcnl']] = $d;
            }

            foreach ($students as &$hs) {
                if (isset($pcnl_map[$hs['ma_hs']])) {
                    $d = $pcnl_map[$hs['ma_hs']];
                    
                    if ($pageType === 'quality') {
                        for($i=1; $i<=5; $i++) {
                            $code = sprintf('PC%02d', $i);
                            $hs["gk_{$code}"] = $d[$code]['muc_dat_giua_ky'] ?? '';
                            $hs["ck_{$code}"] = $d[$code]['muc_dat_cuoi_ky'] ?? '';
                        }
                        $hs["nx_gk"] = $d['PC01']['nhan_xet_giua_ky'] ?? '';
                        $hs["nx_ck"] = $d['PC01']['nhan_xet_cuoi_ky'] ?? '';
                    } else {
                        for($i=1; $i<=3; $i++) {
                            $code = sprintf('NL%02d', $i);
                            $hs["gk_{$code}"] = $d[$code]['muc_dat_giua_ky'] ?? '';
                            $hs["ck_{$code}"] = $d[$code]['muc_dat_cuoi_ky'] ?? '';
                        }
                        $hs["nx_gk"] = $d['NL01']['nhan_xet_giua_ky'] ?? '';
                        $hs["nx_ck"] = $d['NL01']['nhan_xet_cuoi_ky'] ?? '';
                    }
                }
            }
        }
        
        echo json_encode(['status' => 'success', 'data' => $students]);
        exit;
    }

    // ==========================================
    // 3. LƯU & IMPORT EXCEL 
    // ==========================================
    if ($action === 'save_grades' || $action === 'import_excel') {
        $namHoc = $_POST['namHoc'];
        $hocKy = $_POST['hocKy'];
        $pageType = $_POST['pageType'];
        $lopData = explode('_', $_POST['lopData']);
        $maMon = $_POST['maMon'] ?? '';
        
        $dataKey = ($action === 'import_excel') ? 'importData' : 'saveData';
        $dataList = json_decode($_POST[$dataKey], true);
        
        if (count($lopData) < 4 || !is_array($dataList)) {
            echo json_encode(['status' => 'error', 'message' => 'Dữ liệu không hợp lệ.']);
            exit;
        }

        $sql_khoa = "SELECT han_khoa_diem FROM khoa_diem WHERE ma_truong = ? AND ma_nam = ? AND hoc_ky = ?";
        $stmt_khoa = mysqli_prepare($conn, $sql_khoa);
        mysqli_stmt_bind_param($stmt_khoa, "sss", $lopData[3], $namHoc, $hocKy);
        mysqli_stmt_execute($stmt_khoa);
        $res_khoa = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_khoa));

        if (!$res_khoa) {
            echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy thông tin khóa điểm.']);
            exit;
        }
        if (strtotime(date('Y-m-d')) > strtotime($res_khoa['han_khoa_diem'])) {
            echo json_encode(['status' => 'error', 'message' => 'Đã hết hạn nhập/sửa điểm.']);
            exit;
        }

        mysqli_begin_transaction($conn);
        try {
            $so_dong_thanh_cong = 0;
            $danh_sach_loi = [];

            foreach ($dataList as $row) {
                $ma_hs = $row['ma_hs'];

                if ($action === 'import_excel') {
                    $sql_check_hs = "SELECT ho, ten FROM nguoi_dung WHERE ma_nguoi_dung = ?";
                    $stmt_chk = mysqli_prepare($conn, $sql_check_hs);
                    mysqli_stmt_bind_param($stmt_chk, "s", $ma_hs);
                    mysqli_stmt_execute($stmt_chk);
                    $hs_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_chk));

                    if (!$hs_info || ($hs_info['ho'] != trim($row['ho']) || $hs_info['ten'] != trim($row['ten']))) {
                        $danh_sach_loi[] = "Học sinh {$ma_hs}: Thông tin không khớp.";
                        continue;
                    }
                }

                // --- MÔN HỌC ---
                if ($pageType === 'subject') {
                    $muc_dat_gk = strtoupper(trim($row['muc_dat_gk'] ?? ''));
                    if ($muc_dat_gk === '1') $muc_dat_gk = 'T'; elseif ($muc_dat_gk === '2') $muc_dat_gk = 'H'; elseif ($muc_dat_gk === '3') $muc_dat_gk = 'C';

                    $muc_dat_ck = strtoupper(trim($row['muc_dat_ck'] ?? ''));
                    if ($muc_dat_ck === '1') $muc_dat_ck = 'T'; elseif ($muc_dat_ck === '2') $muc_dat_ck = 'H'; elseif ($muc_dat_ck === '3') $muc_dat_ck = 'C';

                    $diem_ck = trim($row['diem_ck'] ?? '');
                    if ($diem_ck !== '') {
                        $diem_ck = (int) round((float)$diem_ck); 
                        if ($diem_ck < 0 || $diem_ck > 10) { $danh_sach_loi[] = "Học sinh {$ma_hs}: Điểm phải từ 0-10."; continue; }
                    } else $diem_ck = null;

                    $nx_gk = trim($row['nx_gk'] ?? '');
                    $nx_ck = trim($row['nx_ck'] ?? '');

                    $sql_update = "
                        INSERT INTO danh_gia_mon_hoc (ma_hoc_sinh, ma_mon_hoc, hoc_ky, ma_nam, muc_dat_giua_ky, nhan_xet_giua_ky, muc_dat_cuoi_ky, diem_cuoi_ky, nhan_xet_cuoi_ky, ngay_cap_nhat)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                        ON DUPLICATE KEY UPDATE 
                        muc_dat_giua_ky = VALUES(muc_dat_giua_ky),
                        nhan_xet_giua_ky = VALUES(nhan_xet_giua_ky),
                        muc_dat_cuoi_ky = VALUES(muc_dat_cuoi_ky),
                        diem_cuoi_ky = VALUES(diem_cuoi_ky),
                        nhan_xet_cuoi_ky = VALUES(nhan_xet_cuoi_ky),
                        ngay_cap_nhat = CURRENT_TIMESTAMP
                    ";
                    $stmt_up = mysqli_prepare($conn, $sql_update);
                    mysqli_stmt_bind_param($stmt_up, "sssssssss", $ma_hs, $maMon, $hocKy, $namHoc, $muc_dat_gk, $nx_gk, $muc_dat_ck, $diem_ck, $nx_ck);
                    if (!mysqli_stmt_execute($stmt_up)) {
                        throw new Exception(mysqli_stmt_error($stmt_up));
                    }
                    $so_dong_thanh_cong++;
                } 
                // --- PHẨM CHẤT / NĂNG LỰC ---
                else { 
                    $valid_letters = ['T', 'Đ', 'C'];
                    $has_error = false;
                    $colCount = ($pageType === 'quality') ? 5 : 3;
                    
                    $nx_gk = trim($row['nx_gk'] ?? '');
                    $nx_ck = trim($row['nx_ck'] ?? '');
                    
                    for ($i = 1; $i <= $colCount; $i++) {
                        $code = ($pageType === 'quality') ? sprintf('PC%02d', $i) : sprintf('NL%02d', $i);
                        
                        $val_gk = strtoupper(trim($row["gk_{$code}"] ?? ''));
                        if ($val_gk === '' && isset($row[($pageType==='quality'?'GK_PC':'GK_NL').$i])) {
                            $val_gk = strtoupper(trim($row[($pageType==='quality'?'GK_PC':'GK_NL').$i]));
                        }
                        if ($val_gk === '1') $val_gk = 'T'; elseif ($val_gk === '2' || $val_gk === 'D') $val_gk = 'Đ'; elseif ($val_gk === '3') $val_gk = 'C';

                        $val_ck = strtoupper(trim($row["ck_{$code}"] ?? ''));
                        if ($val_ck === '' && isset($row[($pageType==='quality'?'CK_PC':'CK_NL').$i])) {
                            $val_ck = strtoupper(trim($row[($pageType==='quality'?'CK_PC':'CK_NL').$i]));
                        }
                        if ($val_ck === '1') $val_ck = 'T'; elseif ($val_ck === '2' || $val_ck === 'D') $val_ck = 'Đ'; elseif ($val_ck === '3') $val_ck = 'C';
                        
                        if (($val_gk !== '' && !in_array($val_gk, $valid_letters)) || ($val_ck !== '' && !in_array($val_ck, $valid_letters))) {
                            $danh_sach_loi[] = "Học sinh {$ma_hs}: Đánh giá {$code} không hợp lệ.";
                            $has_error = true; break;
                        }
                    }

                    if (!$has_error) {
                        for ($i = 1; $i <= $colCount; $i++) {
                            $code = ($pageType === 'quality') ? sprintf('PC%02d', $i) : sprintf('NL%02d', $i);
                            
                            $val_gk = strtoupper(trim($row["gk_{$code}"] ?? ''));
                            if ($val_gk === '' && isset($row[($pageType==='quality'?'GK_PC':'GK_NL').$i])) {
                                $val_gk = strtoupper(trim($row[($pageType==='quality'?'GK_PC':'GK_NL').$i]));
                            }
                            if ($val_gk === '1') $val_gk = 'T'; elseif ($val_gk === '2' || $val_gk === 'D') $val_gk = 'Đ'; elseif ($val_gk === '3') $val_gk = 'C';

                            $val_ck = strtoupper(trim($row["ck_{$code}"] ?? ''));
                            if ($val_ck === '' && isset($row[($pageType==='quality'?'CK_PC':'CK_NL').$i])) {
                                $val_ck = strtoupper(trim($row[($pageType==='quality'?'CK_PC':'CK_NL').$i]));
                            }
                            if ($val_ck === '1') $val_ck = 'T'; elseif ($val_ck === '2' || $val_ck === 'D') $val_ck = 'Đ'; elseif ($val_ck === '3') $val_ck = 'C';

                            $sql_pcnl = "
                                INSERT INTO danh_gia_pcnl (ma_hoc_sinh, hoc_ky, ma_nam, ma_pcnl, muc_dat_giua_ky, nhan_xet_giua_ky, muc_dat_cuoi_ky, nhan_xet_cuoi_ky)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                                ON DUPLICATE KEY UPDATE 
                                muc_dat_giua_ky = VALUES(muc_dat_giua_ky), nhan_xet_giua_ky = VALUES(nhan_xet_giua_ky),
                                muc_dat_cuoi_ky = VALUES(muc_dat_cuoi_ky), nhan_xet_cuoi_ky = VALUES(nhan_xet_cuoi_ky)
                            ";
                            $stmt_pcnl = mysqli_prepare($conn, $sql_pcnl);
                            mysqli_stmt_bind_param($stmt_pcnl, "ssssssss", $ma_hs, $hocKy, $namHoc, $code, $val_gk, $nx_gk, $val_ck, $nx_ck);
                            if (!mysqli_stmt_execute($stmt_pcnl)) {
                                throw new Exception(mysqli_stmt_error($stmt_pcnl));
                            }
                        }
                        $so_dong_thanh_cong++;
                    }
                }
            }

            if (count($danh_sach_loi) > 0) {
                mysqli_rollback($conn);
                $err_msg = ($action === 'import_excel') ? "Import thất bại. Vui lòng sửa lỗi:\n" : "Lưu thất bại do sai dữ liệu:\n";
                echo json_encode(['status' => 'error', 'message' => $err_msg . implode("\n", $danh_sach_loi)]);
            } else {
                mysqli_commit($conn);
                $msg = ($action === 'import_excel') ? "Import thành công {$so_dong_thanh_cong} dòng." : "Cập nhật dữ liệu thành công.";
                echo json_encode(['status' => 'success', 'message' => $msg]);
            }

        } catch (Exception $e) {
            mysqli_rollback($conn);
            echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
        }
        exit;
    }
}
?>