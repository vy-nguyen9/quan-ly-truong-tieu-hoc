<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Phương thức không hợp lệ.']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Phiên đăng nhập hết hạn.']);
    exit;
}

$ma_gv = $_SESSION['user_id'];
$ma_loai_nghi = trim($_POST['ma_loai_nghi_phep'] ?? '');
$loai_nghi_khac = trim($_POST['loai_nghi_khac'] ?? '');
$tuNgay = $_POST['tuNgay'] ?? '';
$denNgay = $_POST['denNgay'] ?? '';
$lyDo = trim($_POST['lyDo'] ?? '');
$gvDayThay = trim($_POST['gvDayThay'] ?? '');

// Validate cơ bản
if (empty($ma_loai_nghi) || empty($tuNgay) || empty($denNgay) || empty($lyDo)) {
    echo json_encode(['status' => 'error', 'message' => 'Vui lòng điền đầy đủ thông tin bắt buộc.']);
    exit;
}

if (strtotime($tuNgay) > strtotime($denNgay)) {
    echo json_encode(['status' => 'error', 'message' => 'Ngày bắt đầu không được lớn hơn ngày kết thúc.']);
    exit;
}

// Kiểm tra mã loại nghỉ phép có tồn tại trong CSDL không (tránh hardcode)
$stmt_loai = mysqli_prepare($conn, "SELECT loai_nghi_phep FROM loai_nghi_phep WHERE ma_loai_nghi_phep = ?");
mysqli_stmt_bind_param($stmt_loai, "s", $ma_loai_nghi);
mysqli_stmt_execute($stmt_loai);
$res_loai = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_loai));

if (!$res_loai) {
    echo json_encode(['status' => 'error', 'message' => 'Loại nghỉ phép không hợp lệ.']);
    exit;
}

// Nếu tên loại nghỉ là "Khác" -> bắt buộc nhập tên loại nghỉ khác và ghép vào đầu lý do
if (mb_strtolower(trim($res_loai['loai_nghi_phep']), 'UTF-8') === 'khác') {
    if (empty($loai_nghi_khac)) {
        echo json_encode(['status' => 'error', 'message' => 'Vui lòng nhập tên loại nghỉ phép khác.']);
        exit;
    }
    $lyDo = "[" . $loai_nghi_khac . "] " . $lyDo;
}

// Ghi chú thêm người dạy thay vào lý do để BGH xem xét phân công vào bảng day_thay sau khi duyệt
if (!empty($gvDayThay)) {
    $lyDo .= " | Đề xuất GV dạy thay: " . $gvDayThay;
}

// Kiểm tra trùng thời gian với đơn đang "Chờ duyệt" hoặc "Đã duyệt"
$sql_check = "
    SELECT ma_don FROM don_xin_nghi 
    WHERE ma_can_bo = ? 
      AND trang_thai IN ('cho duyet', 'da duyet') 
      AND (tu_ngay <= ? AND den_ngay >= ?)
";
$stmt_check = mysqli_prepare($conn, $sql_check);
mysqli_stmt_bind_param($stmt_check, "sss", $ma_gv, $denNgay, $tuNgay);
mysqli_stmt_execute($stmt_check);
$result_check = mysqli_stmt_get_result($stmt_check);

if (mysqli_num_rows($result_check) > 0) {
    echo json_encode(['status' => 'error', 'message' => 'Bạn đã có đơn xin nghỉ phép đang chờ duyệt hoặc đã duyệt trùng với khoảng thời gian này!']);
    exit;
}

// Xử lý Upload file đính kèm (lưu vào cột tai_lieu_dinh_kem)
$tai_lieu_path = null;
if (isset($_FILES['fileDinhKem']) && $_FILES['fileDinhKem']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['fileDinhKem'];
    $allowed_ext = ['pdf', 'jpg', 'jpeg', 'png'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed_ext)) {
        echo json_encode(['status' => 'error', 'message' => 'Chỉ chấp nhận file định dạng PDF, JPG, PNG.']);
        exit;
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        echo json_encode(['status' => 'error', 'message' => 'Kích thước file tối đa là 5MB.']);
        exit;
    }

    $upload_dir = '../uploads/leave_docs/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $new_filename = 'DOC_' . $ma_gv . '_' . date('YmdHis') . '_' . rand(100, 999) . '.' . $ext;
    $destination = $upload_dir . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        $tai_lieu_path = $destination;
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Không thể tải lên tài liệu đính kèm.']);
        exit;
    }
}

$trang_thai = 'cho duyet';
$sql_insert = "
    INSERT INTO don_xin_nghi 
    (ma_don, ma_can_bo, ma_loai_nghi_phep, tu_ngay, den_ngay, ly_do, tai_lieu_dinh_kem, trang_thai, ngay_tao) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
";
$stmt_insert = mysqli_prepare($conn, $sql_insert);

$inserted = false;
$last_error = '';

for ($lan = 0; $lan < 8 && !$inserted; $lan++) {
    $ma_don = "DON" . substr($ma_gv, -3) . date('ymdHis');
    if ($lan > 0) {
        $ma_don = substr($ma_don, 0, 18) . str_pad((string)$lan, 2, '0', STR_PAD_LEFT);
    }
    mysqli_stmt_bind_param($stmt_insert, "ssssssss", $ma_don, $ma_gv, $ma_loai_nghi, $tuNgay, $denNgay, $lyDo, $tai_lieu_path, $trang_thai);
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
    // Xóa file đã upload nếu insert DB thất bại
    if ($tai_lieu_path && file_exists($tai_lieu_path)) {
        unlink($tai_lieu_path);
    }
    echo json_encode(['status' => 'error', 'message' => 'Lỗi lưu dữ liệu: ' . $last_error]);
}
?>