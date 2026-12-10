<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lopData']) && isset($_POST['namHoc'])) {
    $namHoc = $_POST['namHoc'];
    $lopData = explode('_', $_POST['lopData']); // Format: khoi_manhomlop_stt hoặc khoi_manhomlop_stt_matruong

    if (count($lopData) >= 3) {
        $khoi = $lopData[0];
        $ma_nhom_lop = $lopData[1];
        $stt = $lopData[2];
        $ma_truong = $lopData[3] ?? null;

        // Nếu chưa truyền ma_truong từ JS, lấy theo giáo viên đang đăng nhập
        if (empty($ma_truong) && !empty($_SESSION['user_id'])) {
            $sql_tr = "SELECT ma_truong FROM can_bo WHERE ma_nguoi_dung = ? LIMIT 1";
            $stmt_tr = mysqli_prepare($conn, $sql_tr);
            mysqli_stmt_bind_param($stmt_tr, "s", $_SESSION['user_id']);
            mysqli_stmt_execute($stmt_tr);
            $row_tr = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_tr));
            $ma_truong = $row_tr['ma_truong'] ?? null;
        }

        if (!empty($ma_truong)) {
            $sql = "
                SELECT nd.ho, nd.ten, nd.gioi_tinh, DATE_FORMAT(nd.ngay_sinh, '%d/%m/%Y') as ngay_sinh
                FROM hoc_sinh_lop hsl
                JOIN nguoi_dung nd ON hsl.ma_hoc_sinh = nd.ma_nguoi_dung
                WHERE hsl.ma_nam = ?
                  AND hsl.ma_truong = ?
                  AND hsl.khoi = ?
                  AND hsl.ma_nhom_lop = ?
                  AND hsl.stt = ?
                ORDER BY nd.ten ASC, nd.ho ASC
            ";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sssss", $namHoc, $ma_truong, $khoi, $ma_nhom_lop, $stt);
            mysqli_stmt_execute($stmt);
            $students = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

            $sql_info = "
                SELECT tr.ten_truong, CONCAT(nd.ho, ' ', nd.ten) AS ten_gvcn
                FROM lop_hoc lh
                JOIN truong tr ON lh.ma_truong = tr.ma_truong
                LEFT JOIN nguoi_dung nd ON lh.chu_nhiem = nd.ma_nguoi_dung
                WHERE lh.ma_nam = ? AND lh.ma_truong = ? AND lh.khoi = ? AND lh.ma_nhom_lop = ? AND lh.stt = ?
                LIMIT 1
            ";
            $stmt_info = mysqli_prepare($conn, $sql_info);
            mysqli_stmt_bind_param($stmt_info, "sssss", $namHoc, $ma_truong, $khoi, $ma_nhom_lop, $stt);
            mysqli_stmt_execute($stmt_info);
            $class_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_info));
        } else {
            $sql = "
                SELECT nd.ho, nd.ten, nd.gioi_tinh, DATE_FORMAT(nd.ngay_sinh, '%d/%m/%Y') as ngay_sinh
                FROM hoc_sinh_lop hsl
                JOIN nguoi_dung nd ON hsl.ma_hoc_sinh = nd.ma_nguoi_dung
                WHERE hsl.ma_nam = ?
                  AND hsl.khoi = ?
                  AND hsl.ma_nhom_lop = ?
                  AND hsl.stt = ?
                ORDER BY nd.ten ASC, nd.ho ASC
            ";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssss", $namHoc, $khoi, $ma_nhom_lop, $stt);
            mysqli_stmt_execute($stmt);
            $students = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

            $sql_info = "
                SELECT tr.ten_truong, CONCAT(nd.ho, ' ', nd.ten) AS ten_gvcn
                FROM lop_hoc lh
                JOIN truong tr ON lh.ma_truong = tr.ma_truong
                LEFT JOIN nguoi_dung nd ON lh.chu_nhiem = nd.ma_nguoi_dung
                WHERE lh.ma_nam = ? AND lh.khoi = ? AND lh.ma_nhom_lop = ? AND lh.stt = ?
                LIMIT 1
            ";
            $stmt_info = mysqli_prepare($conn, $sql_info);
            mysqli_stmt_bind_param($stmt_info, "ssss", $namHoc, $khoi, $ma_nhom_lop, $stt);
            mysqli_stmt_execute($stmt_info);
            $class_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_info));
        }

        echo json_encode([
            'status' => 'success',
            'data' => $students,
            'school_name' => $class_info['ten_truong'] ?? 'TRƯỜNG TIỂU HỌC',
            'teacher_name' => $class_info['ten_gvcn'] ?? 'Chưa phân công'
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Dữ liệu đầu vào không hợp lệ']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Yêu cầu không hợp lệ']);
}