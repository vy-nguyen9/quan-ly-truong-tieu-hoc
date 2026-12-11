<?php
session_start();
if (!isset($_SESSION['role']) || !in_array(strtoupper($_SESSION['role']), ['GV', 'BGH'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

$user_id = $_SESSION['user_id'];
$msg = '';
$msgType = '';

// Lấy danh mục cho các Dropdown
$dt_list = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM dan_toc"), MYSQLI_ASSOC);
$qt_list = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM quoc_tich"), MYSQLI_ASSOC);
$mh_list = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM mon_hoc ORDER BY ten_mon ASC"), MYSQLI_ASSOC);
$vt_list = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM vi_tri_lam_viec"), MYSQLI_ASSOC);
$ncv_list = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM nhom_chuc_vu"), MYSQLI_ASSOC);
$ht_list = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM hinh_thuc_hop_dong"), MYSQLI_ASSOC);
$tr_list = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM truong"), MYSQLI_ASSOC);
$tinh_list = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM tinh_thanh ORDER BY ten_tinh_thanh ASC"), MYSQLI_ASSOC);
$xa_array = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM xa_phuong ORDER BY ten_xa_phuong ASC"), MYSQLI_ASSOC);

// Lấy tất cả loại địa chỉ từ bảng loai_dia_chi
$loai_dc_list = [];
$res_ldc = mysqli_query($conn, "SELECT * FROM loai_dia_chi ORDER BY ma_loai_dia_chi ASC");
if ($res_ldc) {
    while ($row = mysqli_fetch_assoc($res_ldc)) {
        $loai_dc_list[] = $row;
    }
}

// Hàm hỗ trợ viết hoa chữ cái đầu tiếng Việt chuẩn UTF-8
function ucfirst_utf8($str)
{
    $str = trim($str ?? '');
    if ($str === '') return '';
    return mb_strtoupper(mb_substr($str, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($str, 1, null, 'UTF-8');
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
    // Thông tin người dùng
    $ho = trim($_POST['ho'] ?? '');
    $ten = trim($_POST['ten'] ?? '');
    $ngay_sinh = !empty($_POST['ngay_sinh']) ? $_POST['ngay_sinh'] : null;
    $gioi_tinh = trim($_POST['gioi_tinh'] ?? '');
    $so_cccd = trim($_POST['so_cccd'] ?? '');
    $sdt = trim($_POST['sdt'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($so_cccd === '') $so_cccd = null;
    if ($email === '') $email = null;
    $ma_quoc_tich = !empty($_POST['ma_quoc_tich']) ? $_POST['ma_quoc_tich'] : null;
    $ma_dan_toc = !empty($_POST['ma_dan_toc']) ? $_POST['ma_dan_toc'] : null;

    // Mảng địa chỉ theo từng loại địa chỉ
    $posted_addresses = $_POST['addresses'] ?? [];

    // Thông tin cán bộ
    $ngay_vao_truong = !empty($_POST['ngay_vao_truong']) ? $_POST['ngay_vao_truong'] : null;
    $mon_day = !empty($_POST['mon_day']) ? $_POST['mon_day'] : null;
    $ma_vi_tri_lam = !empty($_POST['ma_vi_tri_lam']) ? $_POST['ma_vi_tri_lam'] : null;
    $ma_nhom_chuc_vu = !empty($_POST['ma_nhom_chuc_vu']) ? $_POST['ma_nhom_chuc_vu'] : null;
    $ma_hinh_thuc = !empty($_POST['ma_hinh_thuc']) ? $_POST['ma_hinh_thuc'] : null;
    $ma_truong = !empty($_POST['ma_truong']) ? $_POST['ma_truong'] : null;

    $matKhauMoi = $_POST['MatKhauMoi'] ?? '';
    $nhapLaiMatKhau = $_POST['NhapLaiMatKhau'] ?? '';
    $errors = [];

    if (!empty($matKhauMoi) && $matKhauMoi !== $nhapLaiMatKhau) {
        $errors[] = "Mật khẩu nhập lại không khớp.";
    }

    // Xử lý Upload Ảnh đại diện (Ưu tiên Base64 từ Cropper, dự phòng $_FILES)
    $anh_dai_dien_path = saveBase64Image(
        $_POST['cropped_avatar_base64'] ?? '',
        '../uploads/avatars/',
        'uploads/avatars/',
        'avatar_' . $user_id
    );

    if (!$anh_dai_dien_path && isset($_FILES['AnhDaiDien']) && $_FILES['AnhDaiDien']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['AnhDaiDien']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $uploadDir = '../uploads/avatars/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $newFileName = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['AnhDaiDien']['tmp_name'], $uploadDir . $newFileName)) {
                $anh_dai_dien_path = 'uploads/avatars/' . $newFileName;
            }
        } else {
            $errors[] = "Ảnh đại diện chỉ nhận JPG, PNG, WEBP.";
        }
    }

    // Xử lý Upload Chữ ký (Ưu tiên Base64 từ Cropper, dự phòng $_FILES)
    $chu_ky_path = saveBase64Image(
        $_POST['cropped_sig_base64'] ?? '',
        '../uploads/signatures/',
        'uploads/signatures/',
        'sig_' . $user_id
    );

    if (!$chu_ky_path && isset($_FILES['ChuKySo']) && $_FILES['ChuKySo']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['ChuKySo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $uploadDir = '../uploads/signatures/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $newFileName = 'sig_' . $user_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['ChuKySo']['tmp_name'], $uploadDir . $newFileName)) {
                $chu_ky_path = 'uploads/signatures/' . $newFileName;
            }
        } else {
            $errors[] = "Chữ ký chỉ nhận JPG, PNG, WEBP.";
        }
    }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
            // Update Nguoi Dung
            if ($anh_dai_dien_path) {
                $sql_nd = "UPDATE nguoi_dung SET ho=?, ten=?, ngay_sinh=?, gioi_tinh=?, so_cccd=?, sdt=?, email=?, ma_quoc_tich=?, ma_dan_toc=?, anh_dai_dien=? WHERE ma_nguoi_dung=?";
                $stmt_nd = mysqli_prepare($conn, $sql_nd);
                mysqli_stmt_bind_param($stmt_nd, "sssssssssss", $ho, $ten, $ngay_sinh, $gioi_tinh, $so_cccd, $sdt, $email, $ma_quoc_tich, $ma_dan_toc, $anh_dai_dien_path, $user_id);
            } else {
                $sql_nd = "UPDATE nguoi_dung SET ho=?, ten=?, ngay_sinh=?, gioi_tinh=?, so_cccd=?, sdt=?, email=?, ma_quoc_tich=?, ma_dan_toc=? WHERE ma_nguoi_dung=?";
                $stmt_nd = mysqli_prepare($conn, $sql_nd);
                mysqli_stmt_bind_param($stmt_nd, "ssssssssss", $ho, $ten, $ngay_sinh, $gioi_tinh, $so_cccd, $sdt, $email, $ma_quoc_tich, $ma_dan_toc, $user_id);
            }
            if (!mysqli_stmt_execute($stmt_nd)) {
                throw new Exception(mysqli_stmt_error($stmt_nd));
            }

            if ($ma_truong === null || $ma_truong === '') {
                $stmt_giu_truong = mysqli_prepare($conn, "SELECT ma_truong FROM can_bo WHERE ma_nguoi_dung = ?");
                mysqli_stmt_bind_param($stmt_giu_truong, "s", $user_id);
                mysqli_stmt_execute($stmt_giu_truong);
                $row_truong = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_giu_truong));
                $ma_truong = $row_truong['ma_truong'] ?? null;
            }

            // Xóa toàn bộ địa chỉ cũ của giáo viên để lưu danh sách mới
            $sql_del_dc = "DELETE FROM dia_chi_chi_tiet WHERE ma_nguoi_dung = ?";
            $stmt_del_dc = mysqli_prepare($conn, $sql_del_dc);
            mysqli_stmt_bind_param($stmt_del_dc, "s", $user_id);
            if (!mysqli_stmt_execute($stmt_del_dc)) {
                throw new Exception(mysqli_stmt_error($stmt_del_dc));
            }

            // Lưu từng loại địa chỉ
            $sql_ins_dc = "INSERT INTO dia_chi_chi_tiet (ma_nguoi_dung, ma_loai_dia_chi, ma_tinh_thanh, ma_xa_phuong, so_nha_ten_duong) VALUES (?, ?, ?, ?, ?)";
            $stmt_ins_dc = mysqli_prepare($conn, $sql_ins_dc);

            foreach ($loai_dc_list as $ldc) {
                $ma_ldc  = $ldc['ma_loai_dia_chi'];
                $ten_ldc = $ldc['ten_loai_dia_chi'] ?? ($ldc['ten_loai'] ?? 'Địa chỉ');
                $addr    = $posted_addresses[$ma_ldc] ?? [];

                $tinh  = !empty($addr['ma_tinh_thanh']) ? trim($addr['ma_tinh_thanh']) : null;
                $xa    = !empty($addr['ma_xa_phuong']) ? trim($addr['ma_xa_phuong']) : null;
                $sonha = trim($addr['so_nha'] ?? '');

                if ($tinh === null && $xa === null) {
                    continue;
                }

                if ($tinh === null || $xa === null) {
                    throw new Exception("Vui lòng chọn đầy đủ Tỉnh/Thành phố và Xã/Phường cho mục \"{$ten_ldc}\".");
                }

                mysqli_stmt_bind_param($stmt_ins_dc, "sssss", $user_id, $ma_ldc, $tinh, $xa, $sonha);
                if (!mysqli_stmt_execute($stmt_ins_dc)) {
                    throw new Exception(mysqli_stmt_error($stmt_ins_dc));
                }
            }

            // Update Can Bo
            if ($chu_ky_path) {
                $sql_cb = "UPDATE can_bo SET ngay_vao_truong=?, mon_day=?, ma_vi_tri_lam=?, ma_nhom_chuc_vu=?, ma_hinh_thuc=?, ma_truong=?, chu_ky=? WHERE ma_nguoi_dung=?";
                $stmt_cb = mysqli_prepare($conn, $sql_cb);
                mysqli_stmt_bind_param($stmt_cb, "ssssssss", $ngay_vao_truong, $mon_day, $ma_vi_tri_lam, $ma_nhom_chuc_vu, $ma_hinh_thuc, $ma_truong, $chu_ky_path, $user_id);
            } else {
                $sql_cb = "UPDATE can_bo SET ngay_vao_truong=?, mon_day=?, ma_vi_tri_lam=?, ma_nhom_chuc_vu=?, ma_hinh_thuc=?, ma_truong=? WHERE ma_nguoi_dung=?";
                $stmt_cb = mysqli_prepare($conn, $sql_cb);
                mysqli_stmt_bind_param($stmt_cb, "sssssss", $ngay_vao_truong, $mon_day, $ma_vi_tri_lam, $ma_nhom_chuc_vu, $ma_hinh_thuc, $ma_truong, $user_id);
            }
            if (!mysqli_stmt_execute($stmt_cb)) {
                throw new Exception(mysqli_stmt_error($stmt_cb));
            }

            // Update Password
            if (!empty($matKhauMoi)) {
                $hash = password_hash($matKhauMoi, PASSWORD_DEFAULT);
                $sql_pw = "UPDATE tai_khoan SET mat_khau=? WHERE ma_nguoi_dung=?";
                $stmt_pw = mysqli_prepare($conn, $sql_pw);
                mysqli_stmt_bind_param($stmt_pw, "ss", $hash, $user_id);
                mysqli_stmt_execute($stmt_pw);
            }

            // GHI ĐÈ SESSION ẢNH ĐẠI DIỆN NẾU CÓ UPLOAD ẢNH MỚI
            if ($anh_dai_dien_path) {
                $_SESSION['user_avatar'] = $anh_dai_dien_path;
            }

            mysqli_commit($conn);
            $msg = "Cập nhật hồ sơ cá nhân thành công!";
            $msgType = "success";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $msg = "Lỗi: " . $e->getMessage();
            $msgType = "danger";
        }
    } else {
        $msg = implode("<br>", $errors);
        $msgType = "danger";
    }
}

// Truy vấn lấy dữ liệu hiện tại (Nguoi dung + Can bo)
$sql = "SELECT nd.*, cb.* 
        FROM nguoi_dung nd 
        JOIN can_bo cb ON nd.ma_nguoi_dung = cb.ma_nguoi_dung 
        WHERE nd.ma_nguoi_dung = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$user) die("Lỗi: Không tìm thấy thông tin giáo viên.");

// Lấy tất cả địa chỉ hiện có của giáo viên, gom nhóm theo ma_loai_dia_chi
$sql_dc = "SELECT * FROM dia_chi_chi_tiet WHERE ma_nguoi_dung = ?";
$stmt_dc = mysqli_prepare($conn, $sql_dc);
mysqli_stmt_bind_param($stmt_dc, "s", $user_id);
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
    <div class="mb-4">
        <h4 class="fw-bold text-navy-dark mb-1">Hồ sơ cá nhân</h4>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-<?= $msgType ?> border-0 shadow-sm mb-4 fw-bold">
            <?= $msg ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="row g-4" id="profileForm">
        <!-- KHỐI TRÁI: THÔNG TIN CHI TIẾT -->
        <div class="col-xl-8 col-lg-7">

            <div class="card p-4 shadow-sm border-0 mb-4 main-card">
                <h6 class="fw-bold text-navy-bright mb-3 section-title">1. Thông tin lý lịch cá nhân</h6>
                <div class="row g-3 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Họ đệm</label>
                        <input type="text" name="ho" class="form-control custom-input fw-bold" value="<?= htmlspecialchars($user['ho']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tên</label>
                        <input type="text" name="ten" class="form-control custom-input fw-bold" value="<?= htmlspecialchars($user['ten']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Ngày sinh</label>
                        <input type="date" name="ngay_sinh" class="form-control custom-input" value="<?= $user['ngay_sinh'] ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Giới tính</label>
                        <select name="gioi_tinh" class="form-select custom-input">
                            <option value="">-- Chọn --</option>
                            <option value="Nam" <?= $user['gioi_tinh'] == 'Nam' ? 'selected' : '' ?>>Nam</option>
                            <option value="Nữ" <?= $user['gioi_tinh'] == 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Số CCCD</label>
                        <input type="text" name="so_cccd" class="form-control custom-input" value="<?= htmlspecialchars($user['so_cccd'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Dân tộc</label>
                        <select name="ma_dan_toc" id="selectDanToc" class="form-select custom-input searchable-select">
                            <option value="">-- Chọn Dân tộc --</option>
                            <?php foreach ($dt_list as $dt): ?>
                                <option value="<?= $dt['ma_dan_toc'] ?>" <?= $user['ma_dan_toc'] == $dt['ma_dan_toc'] ? 'selected' : '' ?>><?= htmlspecialchars($dt['ten_dan_toc']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Quốc tịch</label>
                        <select name="ma_quoc_tich" id="selectQuocTich" class="form-select custom-input searchable-select">
                            <option value="">-- Chọn Quốc tịch --</option>
                            <?php foreach ($qt_list as $qt): ?>
                                <option value="<?= $qt['ma_quoc_tich'] ?>" <?= $user['ma_quoc_tich'] == $qt['ma_quoc_tich'] ? 'selected' : '' ?>><?= htmlspecialchars($qt['ten_quoc_tich']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- CARD ĐỊA CHỈ & LIÊN HỆ -->
            <div class="card p-4 shadow-sm border-0 mb-4 main-card">
                <h6 class="fw-bold text-navy-bright mb-3 section-title">2. Thông tin liên lạc & Địa chỉ</h6>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Số điện thoại</label>
                        <input type="text" name="sdt" class="form-control custom-input" value="<?= htmlspecialchars($user['sdt'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control custom-input" value="<?= htmlspecialchars($user['email'] ?? '') ?>">
                    </div>
                </div>

                <!-- Hiển thị đầy đủ các loại địa chỉ từ bảng loai_dia_chi -->
                <?php foreach ($loai_dc_list as $ldc):
                    $ma_ldc = $ldc['ma_loai_dia_chi'];
                    $ten_ldc = $ldc['ten_loai_dia_chi'] ?? ($ldc['ten_loai'] ?? 'Địa chỉ');
                    $cur_dc = $dia_chi_map[$ma_ldc] ?? [];
                    $sel_tinh = $cur_dc['ma_tinh_thanh'] ?? '';
                    $sel_xa = $cur_dc['ma_xa_phuong'] ?? '';
                    $val_sonha = $cur_dc['so_nha_ten_duong'] ?? '';
                ?>
                    <div class="border rounded-3 p-3 mb-3">
                        <div class="fw-bold text-navy-dark mb-2">
                            <?= htmlspecialchars($ten_ldc) ?>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Tỉnh / Thành phố</label>
                                <select name="addresses[<?= htmlspecialchars($ma_ldc) ?>][ma_tinh_thanh]"
                                    class="form-select custom-input searchable-select addr-tinh-select"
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
                                    class="form-select custom-input searchable-select addr-xa-select"
                                    data-selected="<?= htmlspecialchars($sel_xa) ?>">
                                    <option value="">-- Chọn Xã/Phường --</option>
                                    <?php foreach ($xa_array as $x): ?>
                                        <option value="<?= htmlspecialchars($x['ma_xa_phuong']) ?>" <?= $sel_xa == $x['ma_xa_phuong'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($x['ten_xa_phuong']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-semibold">Số nhà, Tên đường, Thôn xóm</label>
                                <input type="text"
                                    name="addresses[<?= htmlspecialchars($ma_ldc) ?>][so_nha]"
                                    class="form-control custom-input"
                                    autocomplete="off"
                                    placeholder="Nhập địa chỉ chi tiết..."
                                    value="<?= htmlspecialchars($val_sonha) ?>">
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="card p-4 shadow-sm border-0 mb-4 main-card">
                <h6 class="fw-bold text-navy-bright mb-3 section-title">3. Thông tin công tác</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-muted">Mã cán bộ / giáo viên</label>
                        <input type="text" class="form-control readonly-input fw-bold" value="<?= htmlspecialchars($user_id) ?>" readonly title="Mã hệ thống không thể chỉnh sửa">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Trường công tác</label>
                        <select name="ma_truong" class="form-select custom-input searchable-select">
                            <option value="">-- Chọn trường --</option>
                            <?php foreach ($tr_list as $tr): ?>
                                <option value="<?= $tr['ma_truong'] ?>" <?= $user['ma_truong'] == $tr['ma_truong'] ? 'selected' : '' ?>><?= htmlspecialchars($tr['ten_truong']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Ngày vào trường</label>
                        <input type="date" name="ngay_vao_truong" class="form-control custom-input" value="<?= $user['ngay_vao_truong'] ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Môn dạy / Chuyên môn chính</label>
                        <select name="mon_day" class="form-select custom-input searchable-select">
                            <option value="">-- Dạy nhiều môn (GVCN) / Không cố định --</option>
                            <?php foreach ($mh_list as $mh): ?>
                                <option value="<?= $mh['ma_mon'] ?>" <?= $user['mon_day'] == $mh['ma_mon'] ? 'selected' : '' ?>><?= htmlspecialchars($mh['ten_mon']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Vị trí làm việc</label>
                        <select name="ma_vi_tri_lam" class="form-select custom-input">
                            <option value="">-- Trống --</option>
                            <?php foreach ($vt_list as $vt): ?>
                                <option value="<?= $vt['ma_vi_tri_lam'] ?>" <?= $user['ma_vi_tri_lam'] == $vt['ma_vi_tri_lam'] ? 'selected' : '' ?>><?= htmlspecialchars($vt['vi_tri_lam_viec']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Nhóm chức vụ</label>
                        <select name="ma_nhom_chuc_vu" class="form-select custom-input">
                            <option value="">-- Trống --</option>
                            <?php foreach ($ncv_list as $ncv): ?>
                                <option value="<?= $ncv['ma_nhom_chuc_vu'] ?>" <?= $user['ma_nhom_chuc_vu'] == $ncv['ma_nhom_chuc_vu'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(ucfirst_utf8($ncv['nhom_chuc_vu'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Hình thức hợp đồng</label>
                        <select name="ma_hinh_thuc" class="form-select custom-input">
                            <option value="">-- Trống --</option>
                            <?php foreach ($ht_list as $ht): ?>
                                <option value="<?= $ht['ma_hinh_thuc'] ?>" <?= $user['ma_hinh_thuc'] == $ht['ma_hinh_thuc'] ? 'selected' : '' ?>><?= htmlspecialchars($ht['hinh_thuc_hop_dong']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- KHỐI PHẢI: ẢNH ĐẠI DIỆN, CHỮ KÝ, MẬT KHẨU -->
        <div class="col-xl-4 col-lg-5">

            <!-- ẢNH ĐẠI DIỆN -->
            <div class="card p-4 shadow-sm border-0 mb-4 text-center main-card">
                <h6 class="fw-bold text-navy-dark mb-3 border-bottom pb-2 text-start">Ảnh đại diện</h6>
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
                            <i class="fa-solid fa-user-tie"></i>
                        </div>
                    </div>
                </div>
                <div class="text-start">
                    <input type="file" name="AnhDaiDien" class="form-control custom-input form-control-sm" accept=".jpg, .jpeg, .png, .webp" id="avatarInput">
                    <input type="hidden" name="cropped_avatar_base64" id="croppedAvatarBase64">
                </div>
            </div>

            <!-- CHỮ KÝ ĐIỆN TỬ -->
            <div class="card p-4 shadow-sm border-0 mb-4 text-center main-card">
                <h6 class="fw-bold text-navy-dark mb-3 border-bottom pb-2 text-start">Chữ ký điện tử</h6>
                <div class="mb-3 d-flex justify-content-center align-items-center border rounded p-2 signature-preview-box">
                    <?php
                    $sigRel = ltrim($user['chu_ky'] ?? '', '/');
                    $hasSig = !empty($sigRel) && file_exists('../' . $sigRel);
                    ?>
                    <img src="<?= $hasSig ? $base_url . htmlspecialchars($sigRel) : '' ?>"
                        alt="Chữ ký số"
                        class="signature-img <?= $hasSig ? '' : 'd-none' ?>"
                        id="sigPreviewImg">
                    <span class="text-muted small <?= $hasSig ? 'd-none' : '' ?>" id="sigPlaceholder">
                        <i class="fa-solid fa-pen-nib me-1"></i> Chưa cập nhật chữ ký số
                    </span>
                </div>
                <div class="text-start">
                    <input type="file" name="ChuKySo" class="form-control custom-input form-control-sm" accept=".jpg, .jpeg, .png, .webp" id="sigInput">
                    <input type="hidden" name="cropped_sig_base64" id="croppedSigBase64">
                    <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">Nên dùng ảnh nét ký trên nền trắng hoặc file PNG không nền.</small>
                </div>
            </div>

            <!-- MẬT KHẨU -->
            <div class="card p-4 shadow-sm border-0 main-card">
                <h6 class="fw-bold text-danger mb-3 border-bottom pb-2">Thay đổi mật khẩu</h6>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Mật khẩu mới</label>
                    <input type="password" name="MatKhauMoi" class="form-control custom-input" placeholder="Bỏ trống nếu không đổi...">
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-semibold">Nhập lại mật khẩu mới</label>
                    <input type="password" name="NhapLaiMatKhau" class="form-control custom-input" placeholder="Xác nhận mật khẩu...">
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-navy-bright fw-bold"><i class="fa-solid fa-floppy-disk me-1"></i> Lưu thay đổi</button>
                    <a href="index.php" class="btn btn-outline-secondary fw-bold bg-white">Hủy bỏ</a>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>

<script>
    window.PROFILE_CONFIG = {
        xaList: <?= json_encode($xa_array, JSON_UNESCAPED_UNICODE) ?>
    };
</script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
<script src="<?= $base_url ?>assets/js/profile.js"></script>