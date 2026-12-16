<?php
session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');

if (!isset($_SESSION['role']) || !in_array(strtoupper($_SESSION['role']), ['GV', 'BGH'])) {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/database.php';

$ma_gv = $_SESSION['user_id'];
$ma_hs = $_GET['id'] ?? '';
if (empty($ma_hs)) die("Không có mã học sinh.");

// Mốc ngày sinh tối đa cho học sinh: tối thiểu 6 tuổi tính đến hôm nay (không giới hạn tối đa)
$max_dob_hs = date('Y-m-d', strtotime('-6 years'));
$today_str = date('Y-m-d');

// Xử lý đường dẫn quay lại an toàn (chỉ cho phép quay về students.php hoặc student_detail.php nội bộ)
$rawReturnUrl = trim($_POST['return_url'] ?? ($_GET['return_url'] ?? 'students.php'));
$returnUrl = 'students.php';
if ($rawReturnUrl !== '' && !preg_match('/^(https?:)?\/\//i', $rawReturnUrl) && !str_contains($rawReturnUrl, "\n") && !str_contains($rawReturnUrl, "\r")) {
    if (preg_match('/^(students\.php|student_detail\.php)(\?.*)?$/', $rawReturnUrl)) {
        $returnUrl = $rawReturnUrl;
    }
}

$sql_nam = "SELECT ma_nam FROM nam_hoc WHERE CURDATE() BETWEEN ngay_bat_dau AND ngay_ket_thuc LIMIT 1";
$result_nam = mysqli_query($conn, $sql_nam);
$nam_hoc_hien_tai = mysqli_fetch_assoc($result_nam)['ma_nam'] ?? '2026-2027';

// BẢO MẬT: Kiểm tra học sinh này có thuộc lớp giáo viên đang chủ nhiệm không
$sql_check = "SELECT hsl.ma_nam 
              FROM hoc_sinh_lop hsl 
              JOIN lop_hoc lh ON hsl.ma_nam=lh.ma_nam AND hsl.khoi=lh.khoi AND hsl.ma_nhom_lop=lh.ma_nhom_lop AND hsl.stt=lh.stt AND hsl.ma_truong=lh.ma_truong 
              WHERE hsl.ma_hoc_sinh = ? AND lh.chu_nhiem = ? AND lh.ma_nam = ?";
$stmt_check = mysqli_prepare($conn, $sql_check);
mysqli_stmt_bind_param($stmt_check, "sss", $ma_hs, $ma_gv, $nam_hoc_hien_tai);
mysqli_stmt_execute($stmt_check);
if (!mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check))) {
    die("Lỗi bảo mật: Bạn không có quyền chỉnh sửa hồ sơ học sinh này.");
}

$msg = '';
$msgType = '';
$invalidFields = [];
$duplicateFields = [];
$invalidAddrBoxes = [];

// Lấy danh mục
$dt_list = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM dan_toc"), MYSQLI_ASSOC);
$qt_list = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM quoc_tich"), MYSQLI_ASSOC);
$tinh_list = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM tinh_thanh ORDER BY ten_tinh_thanh ASC"), MYSQLI_ASSOC);
$xa_list = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM xa_phuong ORDER BY ten_xa_phuong ASC"), MYSQLI_ASSOC);
$diem_truong_list = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM diem_truong"), MYSQLI_ASSOC);

// Lấy tất cả loại địa chỉ từ bảng loai_dia_chi
$loai_dc_list = [];
$res_ldc = mysqli_query($conn, "SELECT * FROM loai_dia_chi ORDER BY ma_loai_dia_chi ASC");
if ($res_ldc) {
    while ($row = mysqli_fetch_assoc($res_ldc)) {
        $loai_dc_list[] = $row;
    }
}

// Hàm hỗ trợ lưu ảnh từ Base64 (khi người dùng cắt ảnh qua Cropper)
function saveBase64Image($base64Str, $uploadDir, $dbPrefix, $filePrefix)
{
    if (empty($base64Str)) return null;
    if (preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,/', $base64Str, $matches)) {
        $ext = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
        $rawData = base64_decode(substr($base64Str, strpos($base64Str, ',') + 1));
        if ($rawData !== false) {
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $newFileName = $filePrefix . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (file_put_contents($uploadDir . $newFileName, $rawData)) {
                return $dbPrefix . $newFileName;
            }
        }
    }
    return null;
}

// Xử lý Cập nhật
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ho = trim($_POST['ho'] ?? '');
    $ten = trim($_POST['ten'] ?? '');
    $ngay_sinh = !empty($_POST['ngay_sinh']) ? trim($_POST['ngay_sinh']) : null;
    $gioi_tinh = trim($_POST['gioi_tinh'] ?? '');
    $so_cccd = trim($_POST['so_cccd'] ?? '');
    $sdt = trim($_POST['sdt'] ?? '');
    $email = mb_strtolower(trim($_POST['email'] ?? ''), 'UTF-8');

    if ($so_cccd === '') $so_cccd = null;
    if ($sdt === '') $sdt = null;
    if ($email === '') $email = null;

    $ma_quoc_tich = !empty($_POST['ma_quoc_tich']) ? $_POST['ma_quoc_tich'] : null;
    $ma_dan_toc = !empty($_POST['ma_dan_toc']) ? $_POST['ma_dan_toc'] : null;
    $ngay_vao_lop = !empty($_POST['ngay_vao_lop']) ? trim($_POST['ngay_vao_lop']) : null;

    // Mảng địa chỉ theo từng loại địa chỉ
    $posted_addresses = $_POST['addresses'] ?? [];

    $errors = [];

    if ($ho === '') {
        $errors[] = "Họ đệm không được để trống.";
        $invalidFields[] = 'ho';
    }
    if ($ten === '') {
        $errors[] = "Tên không được để trống.";
        $invalidFields[] = 'ten';
    }

    // Kiểm tra ngày sinh hợp lệ và tối thiểu 6 tuổi
    if ($ngay_sinh !== null) {
        $dtDob = DateTime::createFromFormat('Y-m-d', $ngay_sinh);
        if (!$dtDob || $dtDob->format('Y-m-d') !== $ngay_sinh) {
            $errors[] = "Định dạng ngày sinh không hợp lệ.";
            $invalidFields[] = 'ngay_sinh';
        } elseif ($ngay_sinh > $max_dob_hs) {
            $errors[] = "Học sinh phải từ đủ 6 tuổi trở lên (ngày sinh từ " . date('d/m/Y', strtotime($max_dob_hs)) . " trở về trước).";
            $invalidFields[] = 'ngay_sinh';
        }
    }

    // Kiểm tra trùng đồng thời cả 3 trường CCCD, SĐT, Email
    $dupCheck = checkDuplicateUserFields($conn, $so_cccd, $sdt, $email, $ma_hs);
    if (!empty($dupCheck['errors'])) {
        $errors = array_merge($errors, $dupCheck['errors']);
        $duplicateFields = array_merge($duplicateFields, $dupCheck['fields']);
        $invalidFields = array_merge($invalidFields, $dupCheck['fields']);
    }

    $valid_addresses = [];
    foreach ($loai_dc_list as $ldc) {
        $ma_ldc  = $ldc['ma_loai_dia_chi'];
        $ten_ldc = $ldc['ten_loai_dia_chi'] ?? ($ldc['ten_loai'] ?? 'Địa chỉ');
        $addr    = $posted_addresses[$ma_ldc] ?? [];

        $tinh  = !empty($addr['ma_tinh_thanh']) ? trim($addr['ma_tinh_thanh']) : '';
        $xa    = !empty($addr['ma_xa_phuong']) ? trim($addr['ma_xa_phuong']) : '';
        $sonha = trim($addr['so_nha'] ?? '');

        if ($tinh === '' && $xa === '' && $sonha === '') {
            continue;
        }

        $missing_fields = [];
        if ($tinh === '')  { $missing_fields[] = 'Tỉnh / Thành phố'; $invalidFields[] = "tinh_{$ma_ldc}"; }
        if ($xa === '')    { $missing_fields[] = 'Quận / Huyện / Xã / Phường'; $invalidFields[] = "xa_{$ma_ldc}"; }
        if ($sonha === '') { $missing_fields[] = 'Số nhà, Tên đường, Thôn xóm'; $invalidFields[] = "sonha_{$ma_ldc}"; }

        if (!empty($missing_fields)) {
            $errors[] = "Mục <strong>" . htmlspecialchars($ten_ldc) . "</strong> chưa nhập đầy đủ thông tin (còn thiếu: " . implode(', ', $missing_fields) . ").";
            $invalidAddrBoxes[] = $ma_ldc;
        } else {
            $valid_addresses[] = [
                'ma_ldc' => $ma_ldc,
                'tinh'   => $tinh,
                'xa'     => $xa,
                'sonha'  => $sonha
            ];
        }
    }

    // Ảnh đại diện (Ưu tiên Base64 từ Cropper, dự phòng $_FILES)
    $anh_dai_dien_path = saveBase64Image(
        $_POST['cropped_avatar_base64'] ?? '',
        '../uploads/avatars/',
        'uploads/avatars/',
        'avatar_' . $ma_hs
    );

    if (!$anh_dai_dien_path && isset($_FILES['AnhDaiDien']) && $_FILES['AnhDaiDien']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['AnhDaiDien']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $uploadDir = '../uploads/avatars/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $newFileName = 'avatar_' . $ma_hs . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['AnhDaiDien']['tmp_name'], $uploadDir . $newFileName)) {
                $anh_dai_dien_path = 'uploads/avatars/' . $newFileName;
            }
        } else {
            $errors[] = "Ảnh đại diện chỉ nhận định dạng JPG, PNG, WEBP.";
            $invalidFields[] = 'avatarInput';
        }
    }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
            // Update Nguoi dung
            if ($anh_dai_dien_path) {
                $sql_nd = "UPDATE nguoi_dung SET ho=?, ten=?, ngay_sinh=?, gioi_tinh=?, so_cccd=?, sdt=?, email=?, ma_quoc_tich=?, ma_dan_toc=?, anh_dai_dien=? WHERE ma_nguoi_dung=?";
                $stmt_nd = mysqli_prepare($conn, $sql_nd);
                mysqli_stmt_bind_param($stmt_nd, "sssssssssss", $ho, $ten, $ngay_sinh, $gioi_tinh, $so_cccd, $sdt, $email, $ma_quoc_tich, $ma_dan_toc, $anh_dai_dien_path, $ma_hs);
            } else {
                $sql_nd = "UPDATE nguoi_dung SET ho=?, ten=?, ngay_sinh=?, gioi_tinh=?, so_cccd=?, sdt=?, email=?, ma_quoc_tich=?, ma_dan_toc=? WHERE ma_nguoi_dung=?";
                $stmt_nd = mysqli_prepare($conn, $sql_nd);
                mysqli_stmt_bind_param($stmt_nd, "ssssssssss", $ho, $ten, $ngay_sinh, $gioi_tinh, $so_cccd, $sdt, $email, $ma_quoc_tich, $ma_dan_toc, $ma_hs);
            }
            if (!mysqli_stmt_execute($stmt_nd)) {
                throw new Exception(mysqli_stmt_error($stmt_nd), mysqli_stmt_errno($stmt_nd));
            }

            // Update Hoc sinh lop
            $sql_hsl = "UPDATE hoc_sinh_lop SET ngay_vao_lop=? WHERE ma_hoc_sinh=? AND ma_nam=?";
            $stmt_hsl = mysqli_prepare($conn, $sql_hsl);
            mysqli_stmt_bind_param($stmt_hsl, "sss", $ngay_vao_lop, $ma_hs, $nam_hoc_hien_tai);
            if (!mysqli_stmt_execute($stmt_hsl)) {
                throw new Exception(mysqli_stmt_error($stmt_hsl), mysqli_stmt_errno($stmt_hsl));
            }

            // Xóa toàn bộ địa chỉ cũ của học sinh để cập nhật lại danh sách mới
            $sql_del_dc = "DELETE FROM dia_chi_chi_tiet WHERE ma_nguoi_dung = ?";
            $stmt_del_dc = mysqli_prepare($conn, $sql_del_dc);
            mysqli_stmt_bind_param($stmt_del_dc, "s", $ma_hs);
            if (!mysqli_stmt_execute($stmt_del_dc)) {
                throw new Exception(mysqli_stmt_error($stmt_del_dc), mysqli_stmt_errno($stmt_del_dc));
            }

            // Lưu từng loại địa chỉ hợp lệ
            $sql_ins_dc = "INSERT INTO dia_chi_chi_tiet (ma_nguoi_dung, ma_loai_dia_chi, ma_tinh_thanh, ma_xa_phuong, so_nha_ten_duong) VALUES (?, ?, ?, ?, ?)";
            $stmt_ins_dc = mysqli_prepare($conn, $sql_ins_dc);

            foreach ($valid_addresses as $item) {
                mysqli_stmt_bind_param($stmt_ins_dc, "sssss", $ma_hs, $item['ma_ldc'], $item['tinh'], $item['xa'], $item['sonha']);
                if (!mysqli_stmt_execute($stmt_ins_dc)) {
                    throw new Exception(mysqli_stmt_error($stmt_ins_dc), mysqli_stmt_errno($stmt_ins_dc));
                }
            }

            mysqli_commit($conn);
            $msg = "Cập nhật hồ sơ học sinh thành công!";
            $msgType = "success";
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $errInfo = formatDbError($e);
            $msg = $errInfo['message'];
            $duplicateFields = array_merge($duplicateFields, $errInfo['fields']);
            $invalidFields = array_merge($invalidFields, $errInfo['fields']);
            $msgType = "danger";
        }
    } else {
        if (count($errors) === 1) {
            $msg = $errors[0];
        } else {
            $msg = "<div class='fw-bold mb-1'>Không thể lưu hồ sơ do một số thông tin chưa hợp lệ:</div><ul class='mb-0 ps-3 fw-normal'><li>" . implode("</li><li>", $errors) . "</li></ul>";
        }
        $msgType = "danger";
    }
}

$invalidFields = array_unique($invalidFields);
$duplicateFields = array_unique($duplicateFields);

// Lấy dữ liệu hiện tại
$sql = "SELECT nd.*, hs.ma_diem_truong, hsl.ngay_vao_lop 
        FROM nguoi_dung nd 
        JOIN hoc_sinh hs ON nd.ma_nguoi_dung = hs.ma_nguoi_dung 
        JOIN hoc_sinh_lop hsl ON hs.ma_nguoi_dung = hsl.ma_hoc_sinh AND hsl.ma_nam = ?
        WHERE nd.ma_nguoi_dung = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ss", $nam_hoc_hien_tai, $ma_hs);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$user) die("Lỗi: Không tìm thấy học sinh.");

// Nếu ô nào bị trùng thì bỏ trống ô đó luôn; các ô khác vẫn giữ giá trị vừa nhập
$val_cccd  = in_array('so_cccd', $duplicateFields, true) ? '' : ($_POST['so_cccd'] ?? ($user['so_cccd'] ?? ''));
$val_sdt   = in_array('sdt', $duplicateFields, true)     ? '' : ($_POST['sdt'] ?? ($user['sdt'] ?? ''));
$val_email = in_array('email', $duplicateFields, true)   ? '' : ($_POST['email'] ?? ($user['email'] ?? ''));

// Lấy tên điểm trường hiện tại để hiển thị chỉ đọc
$ten_diem_truong_hien_tai = 'Chưa phân điểm trường';
foreach ($diem_truong_list as $dt) {
    if ($dt['ma_diem_truong'] == $user['ma_diem_truong']) {
        $ten_diem_truong_hien_tai = $dt['ten_diem'];
        break;
    }
}

// Lấy tất cả địa chỉ hiện có của học sinh, gom nhóm theo ma_loai_dia_chi
$sql_dc = "SELECT * FROM dia_chi_chi_tiet WHERE ma_nguoi_dung = ?";
$stmt_dc = mysqli_prepare($conn, $sql_dc);
mysqli_stmt_bind_param($stmt_dc, "s", $ma_hs);
mysqli_stmt_execute($stmt_dc);
$res_dc = mysqli_stmt_get_result($stmt_dc);

$dia_chi_map = [];
while ($row_dc = mysqli_fetch_assoc($res_dc)) {
    $dia_chi_map[$row_dc['ma_loai_dia_chi']] = $row_dc;
}
?>

<?php include '../includes/header.php'; ?>
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?= $base_url ?>assets/css/profile.css">

<div class="container-fluid py-4 bg-slate-50">
   
    <div id="alertContainer">
        <?php if ($msg): ?>
            <div class="alert alert-<?= $msgType ?> alert-dismissible fade show rounded-3 shadow-sm mb-4 d-flex align-items-start gap-3" role="alert">
                <div class="flex-grow-1 <?= $msgType === 'success' ? 'fw-bold' : '' ?>">
                    <?= $msg ?>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="alert" aria-label="Đóng"></button>
            </div>
        <?php endif; ?>
    </div>

    <form method="POST" action="student_edit.php?id=<?= urlencode($ma_hs) ?>&return_url=<?= urlencode($returnUrl) ?>" enctype="multipart/form-data" class="row g-4" id="profileForm">
        <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl) ?>">

        <!-- KHỐI TRÁI -->
        <div class="col-xl-8 col-lg-7">
            <!-- 1. THÔNG TIN LÝ LỊCH -->
            <div class="card p-4 shadow-sm border-0 mb-4 main-card">
                <h6 class="fw-bold text-navy-bright mb-3 section-title">1. Thông tin cơ bản</h6>
                <div class="row g-3 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Họ đệm</label>
                        <input type="text" name="ho" id="input_ho" class="form-control custom-input fw-bold <?= in_array('ho', $invalidFields, true) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($_POST['ho'] ?? $user['ho']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tên</label>
                        <input type="text" name="ten" id="input_ten" class="form-control custom-input fw-bold <?= in_array('ten', $invalidFields, true) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($_POST['ten'] ?? $user['ten']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Ngày sinh</label>
                        <input type="date" name="ngay_sinh" id="input_ngay_sinh" class="form-control custom-input <?= in_array('ngay_sinh', $invalidFields, true) ? 'is-invalid' : '' ?>" max="<?= htmlspecialchars($max_dob_hs) ?>" value="<?= htmlspecialchars($_POST['ngay_sinh'] ?? $user['ngay_sinh']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Giới tính</label>
                        <?php $cur_gt = $_POST['gioi_tinh'] ?? $user['gioi_tinh']; ?>
                        <select name="gioi_tinh" class="form-select custom-input">
                            <option value="">-- Chọn --</option>
                            <option value="Nam" <?= $cur_gt == 'Nam' ? 'selected' : '' ?>>Nam</option>
                            <option value="Nữ" <?= $cur_gt == 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Số định danh (CCCD)</label>
                        <input type="text" name="so_cccd" id="input_so_cccd" class="form-control custom-input <?= in_array('so_cccd', $invalidFields, true) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($val_cccd) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Dân tộc</label>
                        <?php $cur_dt = $_POST['ma_dan_toc'] ?? $user['ma_dan_toc']; ?>
                        <select name="ma_dan_toc" class="form-select custom-input searchable-select">
                            <option value="">-- Chọn --</option>
                            <?php foreach ($dt_list as $dt): ?>
                                <option value="<?= $dt['ma_dan_toc'] ?>" <?= $cur_dt == $dt['ma_dan_toc'] ? 'selected' : '' ?>><?= htmlspecialchars($dt['ten_dan_toc']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Quốc tịch</label>
                        <?php $cur_qt = $_POST['ma_quoc_tich'] ?? $user['ma_quoc_tich']; ?>
                        <select name="ma_quoc_tich" class="form-select custom-input searchable-select">
                            <option value="">-- Chọn --</option>
                            <?php foreach ($qt_list as $qt): ?>
                                <option value="<?= $qt['ma_quoc_tich'] ?>" <?= $cur_qt == $qt['ma_quoc_tich'] ? 'selected' : '' ?>><?= htmlspecialchars($qt['ten_quoc_tich']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 2. ĐỊA CHỈ & LIÊN HỆ PHỤ HUYNH -->
            <div class="card p-4 shadow-sm border-0 mb-4 main-card">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h6 class="fw-bold text-navy-bright mb-0 section-title">2. Thông tin liên hệ Phụ huynh & Địa chỉ</h6>
                    <span class="small text-secondary fst-italic">* Nếu nhập loại địa chỉ nào, vui lòng điền đủ Tỉnh/Thành, Xã/Phường và Số nhà/Tên đường</span>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Số điện thoại phụ huynh</label>
                        <input type="text" name="sdt" id="input_sdt" class="form-control custom-input <?= in_array('sdt', $invalidFields, true) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($val_sdt) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email phụ huynh (nếu có)</label>
                        <input type="email" name="email" id="input_email" class="form-control custom-input <?= in_array('email', $invalidFields, true) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($val_email) ?>">
                    </div>
                </div>

                <!-- Hiển thị đầy đủ tất cả các loại địa chỉ từ bảng loai_dia_chi -->
                <?php foreach ($loai_dc_list as $ldc):
                    $ma_ldc = $ldc['ma_loai_dia_chi'];
                    $ten_ldc = $ldc['ten_loai_dia_chi'] ?? ($ldc['ten_loai'] ?? 'Địa chỉ');
                    $cur_dc = $dia_chi_map[$ma_ldc] ?? [];

                    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['addresses'][$ma_ldc])) {
                        $sel_tinh  = $_POST['addresses'][$ma_ldc]['ma_tinh_thanh'] ?? '';
                        $sel_xa    = $_POST['addresses'][$ma_ldc]['ma_xa_phuong'] ?? '';
                        $val_sonha = $_POST['addresses'][$ma_ldc]['so_nha'] ?? '';
                    } else {
                        $sel_tinh  = $cur_dc['ma_tinh_thanh'] ?? '';
                        $sel_xa    = $cur_dc['ma_xa_phuong'] ?? '';
                        $val_sonha = $cur_dc['so_nha_ten_duong'] ?? '';
                    }
                    $isBoxErr = in_array($ma_ldc, $invalidAddrBoxes, true);
                ?>
                    <div class="border rounded-3 p-3 mb-3 address-group-box <?= $isBoxErr ? 'border-danger' : '' ?>" data-addr-name="<?= htmlspecialchars($ten_ldc) ?>">
                        <div class="fw-bold text-navy-dark mb-2">
                            <?= htmlspecialchars($ten_ldc) ?>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Tỉnh / Thành phố</label>
                                <select name="addresses[<?= htmlspecialchars($ma_ldc) ?>][ma_tinh_thanh]"
                                    id="input_tinh_<?= htmlspecialchars($ma_ldc) ?>"
                                    class="form-select custom-input searchable-select addr-tinh-select <?= in_array("tinh_{$ma_ldc}", $invalidFields, true) ? 'is-invalid' : '' ?>"
                                    data-target="xa_<?= htmlspecialchars($ma_ldc) ?>">
                                    <option value="">-- Chọn Tỉnh/Thành --</option>
                                    <?php foreach ($tinh_list as $t): ?>
                                        <option value="<?= htmlspecialchars($t['ma_tinh_thanh']) ?>" <?= $sel_tinh == $t['ma_tinh_thanh'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($t['ten_tinh_thanh']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Quận / Huyện / Xã / Phường</label>
                                <select id="xa_<?= htmlspecialchars($ma_ldc) ?>"
                                    name="addresses[<?= htmlspecialchars($ma_ldc) ?>][ma_xa_phuong]"
                                    class="form-select custom-input searchable-select addr-xa-select <?= in_array("xa_{$ma_ldc}", $invalidFields, true) ? 'is-invalid' : '' ?>"
                                    data-selected="<?= htmlspecialchars($sel_xa) ?>">
                                    <option value="">-- Chọn Xã/Phường --</option>
                                    <?php foreach ($xa_list as $x): ?>
                                        <option value="<?= htmlspecialchars($x['ma_xa_phuong']) ?>" <?= $sel_xa == $x['ma_xa_phuong'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($x['ten_xa_phuong']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-semibold">Số nhà, Tên đường, Thôn xóm</label>
                                <input type="text"
                                    id="input_sonha_<?= htmlspecialchars($ma_ldc) ?>"
                                    name="addresses[<?= htmlspecialchars($ma_ldc) ?>][so_nha]"
                                    class="form-control custom-input addr-sonha-input <?= in_array("sonha_{$ma_ldc}", $invalidFields, true) ? 'is-invalid' : '' ?>"
                                    autocomplete="off"
                                    placeholder="Nhập địa chỉ chi tiết..."
                                    value="<?= htmlspecialchars($val_sonha) ?>">
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- 3. THÔNG TIN NHẬP HỌC -->
            <div class="card p-4 shadow-sm border-0 main-card">
                <h6 class="fw-bold text-navy-bright mb-3 section-title">3. Thông tin học tập</h6>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-muted">Mã học sinh</label>
                        <input type="text" class="form-control readonly-input fw-bold" value="<?= htmlspecialchars($ma_hs) ?>" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Ngày vào lớp</label>
                        <input type="date" name="ngay_vao_lop" class="form-control custom-input" max="<?= htmlspecialchars($today_str) ?>" value="<?= htmlspecialchars($_POST['ngay_vao_lop'] ?? $user['ngay_vao_lop']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-muted">Điểm trường</label>
                        <input type="text" class="form-control readonly-input fw-semibold" value="<?= htmlspecialchars($ten_diem_truong_hien_tai) ?>" readonly title="Giáo viên không có quyền thay đổi điểm trường">
                    </div>
                </div>
            </div>
        </div>

        <!-- KHỐI PHẢI -->
        <div class="col-xl-4 col-lg-5">
            <!-- ẢNH ĐẠI DIỆN -->
            <div class="card p-4 shadow-sm border-0 mb-4 text-center main-card">
                <h6 class="fw-bold text-navy-dark mb-3 border-bottom pb-2 text-start">Ảnh hồ sơ học sinh</h6>
                <div class="mb-3 d-flex justify-content-center align-items-center">
                    <div class="avatar-preview-box">
                        <?php
                        $avatarRel = ltrim($user['anh_dai_dien'] ?? '', '/');
                        $hasAvatar = !empty($avatarRel) && file_exists('../' . $avatarRel);
                        ?>
                        <img src="<?= $hasAvatar ? $base_url . htmlspecialchars($avatarRel) : '' ?>"
                            alt="Avatar"
                            class="avatar-img <?= $hasAvatar ? '' : 'd-none' ?>"
                            id="avatarPreviewImg">
                        <div class="avatar-placeholder <?= $hasAvatar ? 'd-none' : '' ?>" id="avatarPlaceholder">
                            <i class="fa-solid fa-user-graduate"></i>
                        </div>
                    </div>
                </div>
                <div class="text-start">
                    <input type="file" name="AnhDaiDien" class="form-control custom-input form-control-sm mb-4 <?= in_array('avatarInput', $invalidFields, true) ? 'is-invalid' : '' ?>" accept=".jpg, .jpeg, .png, .webp" id="avatarInput">
                    <input type="hidden" name="cropped_avatar_base64" id="croppedAvatarBase64">
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-navy-bright fw-bold"><i class="fa-solid fa-floppy-disk me-1"></i> Lưu hồ sơ</button>
                    <a href="<?= htmlspecialchars($returnUrl) ?>" class="btn btn-outline-secondary fw-bold bg-white">Hủy bỏ</a>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
<script>
    window.PROFILE_CONFIG = {
        xaList: <?= json_encode($xa_list, JSON_UNESCAPED_UNICODE) ?>
    };
</script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
<script src="<?= $base_url ?>assets/js/profile.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const duplicateFields = <?= json_encode(array_values($duplicateFields)) ?>;
    const invalidFields   = <?= json_encode(array_values($invalidFields)) ?>;

    // Xóa trắng tất cả các ô bị trùng
    duplicateFields.forEach(field => {
        const el = document.getElementById('input_' + field);
        if (el) el.value = '';
    });

    // Đánh dấu đỏ tất cả các ô bị lỗi (kể cả TomSelect) và focus vào ô đầu tiên
    if (invalidFields.length > 0) {
        invalidFields.forEach(field => {
            const el = document.getElementById('input_' + field) || document.getElementById(field);
            if (el) {
                el.classList.add('is-invalid');
                if (el.tomselect && el.tomselect.wrapper) {
                    el.tomselect.wrapper.classList.add('is-invalid', 'border', 'border-danger', 'rounded');
                }
            }
        });

        const firstErrEl = document.getElementById('input_' + invalidFields[0]) || document.getElementById(invalidFields[0]);
        if (firstErrEl) {
            firstErrEl.focus();
        }
    }

    // Tự động gỡ viền đỏ khi người dùng bắt đầu sửa lại ô đó
    document.querySelectorAll('.is-invalid').forEach(el => {
        el.addEventListener('input', () => el.classList.remove('is-invalid'), { once: true });
        el.addEventListener('change', () => el.classList.remove('is-invalid'), { once: true });
    });

    const profileForm = document.getElementById('profileForm');
    const alertContainer = document.getElementById('alertContainer');
    if (!profileForm || !alertContainer) return;

    profileForm.addEventListener('submit', function (e) {
        const addressBoxes = profileForm.querySelectorAll('.address-group-box');
        const clientErrors = [];

        addressBoxes.forEach(box => {
            box.classList.remove('border-danger');
            const addrName = box.dataset.addrName || 'Địa chỉ';
            const tinhEl  = box.querySelector('.addr-tinh-select');
            const xaEl    = box.querySelector('.addr-xa-select');
            const soNhaEl = box.querySelector('.addr-sonha-input');

            const tinhVal  = (tinhEl?.value || '').trim();
            const xaVal    = (xaEl?.value || '').trim();
            const soNhaVal = (soNhaEl?.value || '').trim();

            if (tinhVal === '' && xaVal === '' && soNhaVal === '') {
                return;
            }

            const missing = [];
            if (tinhVal === '') {
                missing.push('Tỉnh / Thành phố');
                tinhEl?.classList.add('is-invalid');
                tinhEl?.tomselect?.wrapper?.classList.add('is-invalid', 'border', 'border-danger', 'rounded');
            }
            if (xaVal === '') {
                missing.push('Quận / Huyện / Xã / Phường');
                xaEl?.classList.add('is-invalid');
                xaEl?.tomselect?.wrapper?.classList.add('is-invalid', 'border', 'border-danger', 'rounded');
            }
            if (soNhaVal === '') {
                missing.push('Số nhà, Tên đường, Thôn xóm');
                soNhaEl?.classList.add('is-invalid');
            }

            if (missing.length > 0) {
                box.classList.add('border-danger');
                clientErrors.push(`Mục <strong>${escapeHtml(addrName)}</strong> chưa nhập đầy đủ thông tin (còn thiếu: ${missing.join(', ')}).`);
            }
        });

        if (clientErrors.length > 0) {
            e.preventDefault();
            const bodyHtml = clientErrors.length === 1
                ? clientErrors[0]
                : `<div class="fw-bold mb-1">Không thể lưu hồ sơ do một số thông tin chưa hợp lệ:</div><ul class="mb-0 ps-3 fw-normal"><li>${clientErrors.join('</li><li>')}</li></ul>`;

            alertContainer.innerHTML = `
                <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4 d-flex align-items-start gap-3" role="alert">
                    <div class="flex-grow-1">${bodyHtml}</div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="alert" aria-label="Đóng"></button>
                </div>
            `;
            alertContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[m]);
    }
});
</script>