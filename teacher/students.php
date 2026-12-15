<?php
session_start();
if (!isset($_SESSION['role']) || !in_array(strtoupper($_SESSION['role']), ['GV', 'BGH'])) {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/database.php';

$ma_gv = $_SESSION['user_id'];
$base_url = '../';

$sql_nam = "SELECT ma_nam FROM nam_hoc WHERE CURDATE() BETWEEN ngay_bat_dau AND ngay_ket_thuc LIMIT 1";
$result_nam = mysqli_query($conn, $sql_nam);
$nam_hoc_hien_tai = ($result_nam && ($r = mysqli_fetch_assoc($result_nam))) ? $r['ma_nam'] : '2026-2027';

// Lấy danh sách lớp giáo viên đang chủ nhiệm trong năm học hiện tại
$sql_lop = "
    SELECT lh.khoi, lh.ma_nhom_lop, lh.stt, lh.ma_truong,
           CONCAT(lh.khoi, '_', lh.ma_nhom_lop, '_', lh.stt, '_', lh.ma_truong) AS lop_key,
           CONCAT(lh.khoi, lh.ma_nhom_lop, lh.stt) AS ten_lop
    FROM lop_hoc lh
    WHERE lh.chu_nhiem = ? AND lh.ma_nam = ?
    ORDER BY lh.khoi ASC, lh.ma_nhom_lop ASC, lh.stt ASC
";
$stmt_lop = mysqli_prepare($conn, $sql_lop);
mysqli_stmt_bind_param($stmt_lop, "ss", $ma_gv, $nam_hoc_hien_tai);
mysqli_stmt_execute($stmt_lop);
$ds_lop_cn = mysqli_fetch_all(mysqli_stmt_get_result($stmt_lop), MYSQLI_ASSOC);

$selectedLopKey = trim($_GET['lop'] ?? '');
$lop_cn = null;
if (!empty($ds_lop_cn)) {
    $lop_cn = $ds_lop_cn[0];
    foreach ($ds_lop_cn as $l) {
        if ($l['lop_key'] === $selectedLopKey) {
            $lop_cn = $l;
            break;
        }
    }
}

$students = [];
$searchKeyword = trim($_GET['search'] ?? '');
$genderFilter  = trim($_GET['gender'] ?? '');
$letterFilter  = strtoupper(trim($_GET['letter'] ?? ''));

$alphabetList = ['A','Ă','Â','B','C','D','Đ','E','Ê','G','H','I','K','L','M','N','O','Ô','Ơ','P','Q','R','S','T','U','Ư','V','X','Y'];

if ($lop_cn) {
    $sql_hs = "
        SELECT nd.ma_nguoi_dung AS ma_hs, nd.ho, nd.ten, nd.ngay_sinh, nd.gioi_tinh,
               nd.sdt, nd.anh_dai_dien, hsl.ngay_vao_lop
        FROM hoc_sinh_lop hsl
        JOIN nguoi_dung nd ON hsl.ma_hoc_sinh = nd.ma_nguoi_dung
        WHERE hsl.ma_nam = ? AND hsl.khoi = ? AND hsl.ma_nhom_lop = ? AND hsl.stt = ? AND hsl.ma_truong = ?
    ";

    $params = [$nam_hoc_hien_tai, $lop_cn['khoi'], $lop_cn['ma_nhom_lop'], $lop_cn['stt'], $lop_cn['ma_truong']];
    $types  = "sssss";

    if ($searchKeyword !== '') {
        $sql_hs .= " AND (nd.ma_nguoi_dung LIKE ? OR CONCAT(nd.ho, ' ', nd.ten) LIKE ?)";
        $kw = "%" . $searchKeyword . "%";
        array_push($params, $kw, $kw);
        $types .= "ss";
    }

    if ($genderFilter !== '' && in_array($genderFilter, ['Nam', 'Nữ'], true)) {
        $sql_hs .= " AND nd.gioi_tinh = ?";
        $params[] = $genderFilter;
        $types .= "s";
    }

    if ($letterFilter !== '' && in_array($letterFilter, $alphabetList, true)) {
        $sql_hs .= " AND UPPER(LEFT(TRIM(nd.ten), 1)) = ?";
        $params[] = $letterFilter;
        $types .= "s";
    }

    $sql_hs .= " ORDER BY nd.ten ASC, nd.ho ASC";
    $stmt = mysqli_prepare($conn, $sql_hs);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $students = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}

$totalStudents = count($students);
$hasActiveFilter = ($searchKeyword !== '' || $genderFilter !== '' || $letterFilter !== '');

// Lưu lại đường dẫn hiện tại kèm toàn bộ bộ lọc để các trang con quay về đúng trạng thái
$currentQuery = $_SERVER['QUERY_STRING'] ?? '';
$currentReturnUrl = 'students.php' . ($currentQuery !== '' ? ('?' . $currentQuery) : '');
?>

<?php include '../includes/header.php'; ?>
<link rel="stylesheet" href="<?= $base_url ?>assets/css/student_directory.css?v=<?= time() ?>">

<div class="container-fluid py-4 px-lg-4 editorial-page-wrap">

    <!-- TIÊU ĐỀ NẰM NGOÀI KHỐI TRẮNG -->
    <div class="mb-3">
        <h1 class="page-outside-title mb-0">Hồ sơ học sinh</h1>
    </div>

    <?php if (!$lop_cn): ?>
        <div class="editorial-notice-box">
            <h5 class="fw-bold text-navy-dark mb-1">Chưa có lớp chủ nhiệm được phân công</h5>
            <p class="text-secondary mb-0">Tài khoản của thầy/cô hiện chưa được phân công chủ nhiệm lớp nào trong năm học <?= htmlspecialchars($nam_hoc_hien_tai) ?>.</p>
        </div>
    <?php else: ?>

        <!-- KHỐI TRẮNG BỘ LỌC & TÌM KIẾM -->
        <section class="directory-filter-strip mb-4" aria-label="Bộ lọc học sinh">
            <form method="GET" action="students.php" class="row g-3 align-items-end">
                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label for="filterClass" class="form-label fw-semibold text-navy-dark">Lớp chủ nhiệm</label>
                    <select id="filterClass" name="lop" class="form-select custom-input editorial-input" onchange="this.form.submit()">
                        <?php foreach ($ds_lop_cn as $l): ?>
                            <option value="<?= htmlspecialchars($l['lop_key']) ?>" <?= $l['lop_key'] === $lop_cn['lop_key'] ? 'selected' : '' ?>>
                                Lớp <?= htmlspecialchars($l['ten_lop']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-4 col-md-8 col-sm-6">
                    <label for="filterSearch" class="form-label fw-semibold text-navy-dark">Tìm kiếm</label>
                    <input
                        type="text"
                        id="filterSearch"
                        name="search"
                        class="form-control custom-input editorial-input"
                        placeholder="Nhập họ tên hoặc mã học sinh..."
                        value="<?= htmlspecialchars($searchKeyword) ?>"
                    >
                </div>

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label for="filterGender" class="form-label fw-semibold text-navy-dark">Giới tính</label>
                    <select id="filterGender" name="gender" class="form-select custom-input editorial-input">
                        <option value="">Tất cả</option>
                        <option value="Nam" <?= $genderFilter === 'Nam' ? 'selected' : '' ?>>Nam</option>
                        <option value="Nữ" <?= $genderFilter === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label for="filterLetter" class="form-label fw-semibold text-navy-dark">Chữ cái đầu tên</label>
                    <select id="filterLetter" name="letter" class="form-select custom-input editorial-input">
                        <option value="">Tất cả (A - Z)</option>
                        <?php foreach ($alphabetList as $ch): ?>
                            <option value="<?= $ch ?>" <?= $letterFilter === $ch ? 'selected' : '' ?>>Chữ <?= $ch ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 col-sm-12 d-flex gap-2">
                    <button type="submit" class="btn btn-navy-bright fw-semibold editorial-input flex-grow-1">
                        Hiển thị
                    </button>
                    <?php if ($hasActiveFilter): ?>
                        <a href="students.php?lop=<?= urlencode($lop_cn['lop_key']) ?>" class="btn custom-btn-outline fw-semibold editorial-input d-inline-flex align-items-center justify-content-center px-3" title="Xóa bộ lọc">
                            Xóa lọc
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <!-- LƯỚI THẺ HỒ SƠ HỌC SINH -->
        <?php if (empty($students)): ?>
            <div class="empty-state-panel py-5">
                <h5 class="fw-bold text-navy-dark mb-1">Không tìm thấy học sinh phù hợp</h5>
                <p class="text-muted mb-3">Thầy/cô vui lòng kiểm tra lại điều kiện lọc hoặc nhấn xóa lọc để xem toàn bộ lớp.</p>
                <a href="students.php?lop=<?= urlencode($lop_cn['lop_key']) ?>" class="btn custom-btn-outline fw-semibold px-4">Xem toàn bộ lớp</a>
            </div>
        <?php else: ?>
            <section class="student-cards-grid" id="studentCardsGrid" aria-label="Danh sách thẻ hồ sơ học sinh">
                <?php foreach ($students as $idx => $hs):
                    $fullName = trim($hs['ho'] . ' ' . $hs['ten']);
                    $partsName = explode(' ', $fullName);
                    $initials = mb_strtoupper(mb_substr(end($partsName), 0, 1, 'UTF-8'), 'UTF-8');
                    $avatarPath = !empty($hs['anh_dai_dien']) ? ($base_url . ltrim($hs['anh_dai_dien'], '/')) : '';
                    $ngaySinhText = !empty($hs['ngay_sinh']) ? date('d/m/Y', strtotime($hs['ngay_sinh'])) : 'Chưa cập nhật ngày sinh';
                    $gioiTinh = $hs['gioi_tinh'] ?? '';
                    $detailUrl = 'student_detail.php?id=' . urlencode($hs['ma_hs']) . '&return_url=' . urlencode($currentReturnUrl);
                    $editUrl   = 'student_edit.php?id=' . urlencode($hs['ma_hs']) . '&return_url=' . urlencode($currentReturnUrl);
                ?>
                    <article class="student-profile-card">
                        <!-- Khung ảnh 3x4 -->
                        <div class="card-photo-stage">
                            <span class="card-order-num"><?= $idx + 1 ?></span>
                            <?php if ($gioiTinh === 'Nam' || $gioiTinh === 'Nữ'): ?>
                                <span class="card-gender-text <?= $gioiTinh === 'Nam' ? 'is-male' : 'is-female' ?>">
                                    <?= htmlspecialchars($gioiTinh) ?>
                                </span>
                            <?php endif; ?>

                            <div class="photo-frame-3x4">
                                <?php if ($avatarPath !== ''): ?>
                                    <img src="<?= htmlspecialchars($avatarPath) ?>" alt="Ảnh học sinh <?= htmlspecialchars($fullName) ?>" class="photo-3x4-img">
                                <?php else: ?>
                                    <div class="photo-3x4-placeholder" aria-hidden="true">
                                        <span class="placeholder-initial"><?= htmlspecialchars($initials) ?></span>
                                        <span class="placeholder-caption">Chưa có ảnh</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Đường kẻ ngang phân tách -->
                        <hr class="card-editorial-divider">

                        <!-- Thông tin chính giữa thẻ -->
                        <div class="card-identity-block">
                            <h2 class="card-student-name"><?= htmlspecialchars($fullName) ?></h2>
                            <div class="card-student-id"><?= htmlspecialchars($hs['ma_hs']) ?></div>
                            <div class="card-student-dob"><?= htmlspecialchars($ngaySinhText) ?></div>
                        </div>

                        <!-- 2 liên kết gạch chân liền mạch -->
                        <div class="card-actions-footer">
                            <a href="<?= htmlspecialchars($detailUrl) ?>" class="card-text-link link-detail">
                                Xem chi tiết
                            </a>
                            <a href="<?= htmlspecialchars($editUrl) ?>" class="card-text-link link-edit">
                                Sửa hồ sơ
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>

            <!-- THANH PHÂN TRANG -->
            <div class="custom-footer-pagination mt-4" id="directoryPaginationBar">
                <span class="total-items-label" id="paginationTotalLabel">Tổng số <?= $totalStudents ?> mục</span>

                <div class="pagination-nav-cluster" id="paginationNavCluster">
                    <button type="button" class="page-arrow-btn" id="btnPrevPage" aria-label="Trang trước">&lsaquo;</button>
                    <div class="page-numbers-wrap" id="directoryPaginationList"></div>
                    <button type="button" class="page-arrow-btn" id="btnNextPage" aria-label="Trang sau">&rsaquo;</button>
                </div>

                <div class="page-size-select-wrap">
                    <select id="pageSizeSelect" class="form-select page-size-dropdown" aria-label="Số thẻ hiển thị mỗi trang">
                        <option value="5">5</option>
                        <option value="10" selected>10</option>
                        <option value="20">20</option>
                        <option value="30">30</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
            </div>
        <?php endif; ?>

    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
<script src="<?= $base_url ?>assets/js/student_directory.js?v=<?= time() ?>"></script>