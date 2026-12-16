<?php
session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');
header('Content-Type: application/json; charset=utf-8');
require_once '../config/database.php';
mysqli_query($conn, "SET time_zone = '+07:00'");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Phương thức không hợp lệ.']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.']);
    exit;
}

$ma_gv = $_SESSION['user_id'];
$action = trim($_POST['action'] ?? 'create');

/**
 * Hàm hỗ trợ upload file đính kèm (tùy chọn)
 */
function handleFileUpload($fileInputName, $ma_gv) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['status' => 'none', 'path' => null];
    }

    if ($_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return ['status' => 'error', 'message' => 'Lỗi tải tệp lên hệ thống.'];
    }

    $file = $_FILES[$fileInputName];
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['status' => 'error', 'message' => 'Kích thước tệp vượt quá giới hạn 5MB.'];
    }

    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_ext)) {
        return ['status' => 'error', 'message' => 'Định dạng tệp không hợp lệ (Chỉ chấp nhận JPG, PNG, PDF, DOC, DOCX).'];
    }

    $upload_dir = '../uploads/leave_docs/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $new_filename = 'DOC_' . $ma_gv . '_' . date('YmdHis') . '_' . rand(100, 999) . '.' . $ext;
    $target_path = $upload_dir . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return ['status' => 'uploaded', 'path' => $target_path];
    }

    return ['status' => 'error', 'message' => 'Không thể lưu tệp đính kèm lên máy chủ.'];
}

// =========================================================================
// TRƯỜNG HỢP 1: XÓA ĐƠN XIN NGHỈ (Cho phép khi trang_thai = 'cho duyet' hoặc 'tu choi')
// =========================================================================
if ($action === 'delete') {
    $ma_don = trim($_POST['ma_don'] ?? '');
    if (empty($ma_don)) {
        echo json_encode(['status' => 'error', 'message' => 'Mã đơn không hợp lệ.']);
        exit;
    }

    $stmt_check = mysqli_prepare($conn, "SELECT trang_thai, tai_lieu_dinh_kem FROM don_xin_nghi WHERE ma_don = ? AND ma_can_bo = ?");
    mysqli_stmt_bind_param($stmt_check, "ss", $ma_don, $ma_gv);
    mysqli_stmt_execute($stmt_check);
    $don = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));

    if (!$don) {
        echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy đơn xin nghỉ hoặc bạn không có quyền thao tác.']);
        exit;
    }

    $trang_thai_hien_tai = strtolower(trim($don['trang_thai']));
    if (!in_array($trang_thai_hien_tai, ['cho duyet', 'tu choi'])) {
        echo json_encode(['status' => 'error', 'message' => 'Đơn đã được duyệt, không thể xóa!']);
        exit;
    }

    $stmt_del = mysqli_prepare($conn, "DELETE FROM don_xin_nghi WHERE ma_don = ? AND ma_can_bo = ? AND trang_thai IN ('cho duyet', 'tu choi')");
    mysqli_stmt_bind_param($stmt_del, "ss", $ma_don, $ma_gv);

    if (mysqli_stmt_execute($stmt_del) && mysqli_stmt_affected_rows($stmt_del) > 0) {
        if (!empty($don['tai_lieu_dinh_kem']) && file_exists($don['tai_lieu_dinh_kem'])) {
            @unlink($don['tai_lieu_dinh_kem']);
        }
        echo json_encode(['status' => 'success', 'message' => 'Đã xóa đơn xin nghỉ thành công!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Không thể xóa đơn. Vui lòng tải lại trang và thử lại.']);
    }
    exit;
}

// =========================================================================
// VALIDATE DỮ LIỆU CHUNG CHO TẠO MỚI (CREATE) VÀ CẬP NHẬT (UPDATE)
// =========================================================================
$ma_loai_nghi = trim($_POST['ma_loai_nghi_phep'] ?? '');
$tuNgay = trim($_POST['tuNgay'] ?? '');
$denNgay = trim($_POST['denNgay'] ?? '');
$lyDo = trim($_POST['lyDo'] ?? '');

if (empty($ma_loai_nghi) || empty($tuNgay) || empty($denNgay)) {
    echo json_encode(['status' => 'error', 'message' => 'Vui lòng chọn loại nghỉ phép và khoảng thời gian nghỉ.']);
    exit;
}

$dtTu = DateTime::createFromFormat('Y-m-d', $tuNgay);
$dtDen = DateTime::createFromFormat('Y-m-d', $denNgay);
if (!$dtTu || $dtTu->format('Y-m-d') !== $tuNgay || !$dtDen || $dtDen->format('Y-m-d') !== $denNgay) {
    echo json_encode(['status' => 'error', 'message' => 'Định dạng ngày nghỉ không hợp lệ.']);
    exit;
}

$today = date('Y-m-d');
if ($tuNgay < $today) {
    echo json_encode(['status' => 'error', 'message' => 'Ngày bắt đầu nghỉ phải từ hôm nay (' . date('d/m/Y') . ') trở về sau!']);
    exit;
}

if ($denNgay < $tuNgay) {
    echo json_encode(['status' => 'error', 'message' => 'Đến ngày phải lớn hơn hoặc bằng ngày bắt đầu nghỉ!']);
    exit;
}

// BỔ SUNG: Lấy mốc thời gian của năm học hiện tại và ràng buộc ngày nghỉ
$sql_nam_hoc = "SELECT ma_nam, ngay_bat_dau, ngay_ket_thuc 
                FROM nam_hoc 
                WHERE CURDATE() BETWEEN ngay_bat_dau AND ngay_ket_thuc 
                LIMIT 1";
$res_nh = mysqli_query($conn, $sql_nam_hoc);
$nam_hoc_ht = ($res_nh) ? mysqli_fetch_assoc($res_nh) : null;

if (!$nam_hoc_ht) {
    $res_nh_fallback = mysqli_query($conn, "SELECT ma_nam, ngay_bat_dau, ngay_ket_thuc FROM nam_hoc ORDER BY ngay_bat_dau DESC LIMIT 1");
    $nam_hoc_ht = ($res_nh_fallback) ? mysqli_fetch_assoc($res_nh_fallback) : null;
}

if ($nam_hoc_ht) {
    $nh_start = $nam_hoc_ht['ngay_bat_dau'];
    $nh_end = $nam_hoc_ht['ngay_ket_thuc'];

    if ($tuNgay < $nh_start || $tuNgay > $nh_end || $denNgay < $nh_start || $denNgay > $nh_end) {
        $nh_start_fmt = date('d/m/Y', strtotime($nh_start));
        $nh_end_fmt = date('d/m/Y', strtotime($nh_end));
        echo json_encode([
            'status' => 'error',
            'message' => "Thời gian nghỉ chỉ được phép chọn trong phạm vi năm học hiện tại (từ {$nh_start_fmt} đến {$nh_end_fmt})!"
        ]);
        exit;
    }
}

$stmt_loai = mysqli_prepare($conn, "SELECT loai_nghi_phep FROM loai_nghi_phep WHERE ma_loai_nghi_phep = ?");
mysqli_stmt_bind_param($stmt_loai, "s", $ma_loai_nghi);
mysqli_stmt_execute($stmt_loai);
if (!mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_loai))) {
    echo json_encode(['status' => 'error', 'message' => 'Loại nghỉ phép không hợp lệ.']);
    exit;
}

// =========================================================================
// TRƯỜNG HỢP 2: CẬP NHẬT ĐƠN XIN NGHỈ (Chỉ cho phép khi trang_thai = 'cho duyet')
// =========================================================================
if ($action === 'update') {
    $ma_don = trim($_POST['ma_don'] ?? '');
    if (empty($ma_don)) {
        echo json_encode(['status' => 'error', 'message' => 'Thiếu mã đơn cần cập nhật.']);
        exit;
    }

    $stmt_check = mysqli_prepare($conn, "SELECT trang_thai, tai_lieu_dinh_kem FROM don_xin_nghi WHERE ma_don = ? AND ma_can_bo = ?");
    mysqli_stmt_bind_param($stmt_check, "ss", $ma_don, $ma_gv);
    mysqli_stmt_execute($stmt_check);
    $don = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));

    if (!$don) {
        echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy đơn xin nghỉ.']);
        exit;
    }

    if (strtolower(trim($don['trang_thai'])) !== 'cho duyet') {
        echo json_encode(['status' => 'error', 'message' => 'Đơn đã được duyệt hoặc từ chối, không thể chỉnh sửa!']);
        exit;
    }

    // Kiểm tra trùng ngày với các đơn đã duyệt hoặc chờ duyệt khác
    $sql_overlap = "SELECT tu_ngay, den_ngay, trang_thai FROM don_xin_nghi 
                    WHERE ma_can_bo = ? AND ma_don != ? 
                      AND trang_thai IN ('cho duyet', 'da duyet') 
                      AND (tu_ngay <= ? AND den_ngay >= ?)
                    LIMIT 1";
    $stmt_ov = mysqli_prepare($conn, $sql_overlap);
    mysqli_stmt_bind_param($stmt_ov, "ssss", $ma_gv, $ma_don, $denNgay, $tuNgay);
    mysqli_stmt_execute($stmt_ov);
    $ov_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_ov));
    if ($ov_row) {
        $tt_label = (strtolower(trim($ov_row['trang_thai'])) === 'da duyet') ? 'đã được duyệt' : 'đang chờ duyệt';
        $range_str = date('d/m/Y', strtotime($ov_row['tu_ngay'])) . ' - ' . date('d/m/Y', strtotime($ov_row['den_ngay']));
        echo json_encode([
            'status' => 'error',
            'message' => "Khoảng thời gian này bị trùng với đơn {$tt_label} ({$range_str}) của bạn!"
        ]);
        exit;
    }

    $uploadResult = handleFileUpload('fileDinhKem', $ma_gv);
    if ($uploadResult['status'] === 'error') {
        echo json_encode(['status' => 'error', 'message' => $uploadResult['message']]);
        exit;
    }

    $file_path = $don['tai_lieu_dinh_kem'];
    if ($uploadResult['status'] === 'uploaded') {
        if (!empty($file_path) && file_exists($file_path)) {
            @unlink($file_path);
        }
        $file_path = $uploadResult['path'];
    }

    $sql_update = "UPDATE don_xin_nghi 
                   SET ma_loai_nghi_phep = ?, tu_ngay = ?, den_ngay = ?, ly_do = ?, tai_lieu_dinh_kem = ? 
                   WHERE ma_don = ? AND ma_can_bo = ? AND trang_thai = 'cho duyet'";
    $stmt_upd = mysqli_prepare($conn, $sql_update);
    mysqli_stmt_bind_param($stmt_upd, "sssssss", $ma_loai_nghi, $tuNgay, $denNgay, $lyDo, $file_path, $ma_don, $ma_gv);

    if (mysqli_stmt_execute($stmt_upd)) {
        echo json_encode(['status' => 'success', 'message' => 'Cập nhật đơn xin nghỉ thành công!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống khi cập nhật đơn.']);
    }
    exit;
}

// =========================================================================
// TRƯỜNG HỢP 3: TẠO MỚI ĐƠN XIN NGHỈ (CREATE)
// =========================================================================
$sql_check = "SELECT tu_ngay, den_ngay, trang_thai FROM don_xin_nghi 
              WHERE ma_can_bo = ? 
                AND trang_thai IN ('cho duyet', 'da duyet') 
                AND (tu_ngay <= ? AND den_ngay >= ?)
              LIMIT 1";
$stmt_check = mysqli_prepare($conn, $sql_check);
mysqli_stmt_bind_param($stmt_check, "sss", $ma_gv, $denNgay, $tuNgay);
mysqli_stmt_execute($stmt_check);
$conflict_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));
if ($conflict_row) {
    $tt_label = (strtolower(trim($conflict_row['trang_thai'])) === 'da duyet') ? 'đã được duyệt' : 'đang chờ duyệt';
    $range_str = date('d/m/Y', strtotime($conflict_row['tu_ngay'])) . ' - ' . date('d/m/Y', strtotime($conflict_row['den_ngay']));
    echo json_encode([
        'status' => 'error',
        'message' => "Không thể tạo đơn! Khoảng thời gian này bị trùng với đơn {$tt_label} ({$range_str}) của bạn."
    ]);
    exit;
}

$uploadResult = handleFileUpload('fileDinhKem', $ma_gv);
if ($uploadResult['status'] === 'error') {
    echo json_encode(['status' => 'error', 'message' => $uploadResult['message']]);
    exit;
}
$file_path = $uploadResult['path'];

$trang_thai = 'cho duyet';
$sql_insert = "INSERT INTO don_xin_nghi 
               (ma_don, ma_can_bo, ma_loai_nghi_phep, tu_ngay, den_ngay, ly_do, tai_lieu_dinh_kem, trang_thai, ngay_tao) 
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)";
$stmt_insert = mysqli_prepare($conn, $sql_insert);

$inserted = false;
$last_error = '';

for ($lan = 0; $lan < 8 && !$inserted; $lan++) {
    $ma_don = "DON" . substr($ma_gv, -3) . date('ymdHis');
    if ($lan > 0) {
        $ma_don = substr($ma_don, 0, 18) . str_pad((string)$lan, 2, '0', STR_PAD_LEFT);
    }
    mysqli_stmt_bind_param($stmt_insert, "ssssssss", $ma_don, $ma_gv, $ma_loai_nghi, $tuNgay, $denNgay, $lyDo, $file_path, $trang_thai);
    if (mysqli_stmt_execute($stmt_insert)) {
        $inserted = true;
    } else {
        $last_error = mysqli_stmt_error($stmt_insert);
        if (mysqli_stmt_errno($stmt_insert) !== 1062) {
            break;
        }
    }
}

if ($inserted) {
    echo json_encode(['status' => 'success', 'message' => 'Gửi đơn xin nghỉ phép thành công. Ban giám hiệu sẽ phản hồi sớm nhất!']);
} else {
    if ($file_path && file_exists($file_path)) {
        @unlink($file_path);
    }
    echo json_encode(['status' => 'error', 'message' => 'Lỗi lưu dữ liệu: ' . $last_error]);
}
exit;