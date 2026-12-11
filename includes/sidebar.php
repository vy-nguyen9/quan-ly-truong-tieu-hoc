<?php
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

$path_prefix = ($current_dir === 'grade_subject') ? '../' : '';
$grade_path = ($current_dir === 'grade_subject') ? '' : 'grade_subject/';
$base_url = (isset($depth) && $depth > 0) ? str_repeat('../', $depth) : '../';

$nam_hoc_sb = $header_nam_hoc ?? (date('Y') . '-' . (date('Y') + 1));
$is_chu_nhiem = false;
$user_role = strtoupper($_SESSION['role'] ?? '');

if (isset($_SESSION['user_id']) && isset($conn) && in_array($user_role, ['GV', 'BGH', 'NV'])) {
    $sql_check_cn = "SELECT 1 FROM lop_hoc WHERE chu_nhiem = ? AND ma_nam = ? LIMIT 1";
    $stmt_cn = mysqli_prepare($conn, $sql_check_cn);
    if ($stmt_cn) {
        mysqli_stmt_bind_param($stmt_cn, "ss", $_SESSION['user_id'], $nam_hoc_sb);
        mysqli_stmt_execute($stmt_cn);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt_cn)) > 0) {
            $is_chu_nhiem = true;
        }
        mysqli_stmt_close($stmt_cn);
    }
}

$is_grade_active = in_array($current_page, [
    'grade_subject.php',
    'grade_quality.php',
    'grade_ability.php',
    'grade_reward.php'
]);
?>

<script>
    if (window.innerWidth > 991.98 && localStorage.getItem('aves_sidebar_collapsed') === 'true') {
        const wrapper = document.querySelector('.wrapper');
        if (wrapper) {
            wrapper.classList.add('sidebar-collapsed', 'no-transition');
        }
    }
</script>

<style>
    .sidebar-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(2px);
        z-index: 1035;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.25s ease, visibility 0.25s ease;
    }

    .sidebar-backdrop.show {
        opacity: 1;
        visibility: visible;
    }

    @media (max-width: 991.98px) {
        #sidebarToggle {
            display: none !important;
        }
        .sidebar-brand {
            justify-content: center;
        }
    }
</style>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<aside class="sidebar" id="sidebar">
    <!-- Brand -->
    <div class="sidebar-brand">
        <img
            src="<?= htmlspecialchars($base_url) ?>assets/images/logo-aves.png"
            alt="AVES Logo"
            class="sidebar-logo">

        <button
            type="button"
            class="sidebar-toggle"
            id="sidebarToggle"
            title="Thu gọn / Mở rộng sidebar"
            aria-label="Thu gọn sidebar"
            aria-expanded="true">
            <i class="fas fa-chevron-left"></i>
        </button>
    </div>

    <!-- Navigation -->
    <div class="sidebar-menu">
        <nav class="nav flex-column">
            <?php if (in_array($user_role, ['GV'])): ?>
                <a class="nav-link <?= ($current_page == 'index.php') ? 'active' : '' ?>" href="<?= $path_prefix ?>index.php" title="Tổng quan">
                    <span class="nav-icon"><i class="fas fa-house"></i></span>
                    <span class="nav-label">Tổng quan</span>
                </a>
                <a class="nav-link <?= ($current_page == 'class_list.php') ? 'active' : '' ?>" href="<?= $path_prefix ?>class_list.php" title="Danh sách lớp">
                    <span class="nav-icon"><i class="fas fa-chalkboard"></i></span>
                    <span class="nav-label">Danh sách lớp</span>
                </a>
                <?php if ($is_chu_nhiem): ?>
                    <a class="nav-link <?= ($current_page == 'students.php') ? 'active' : '' ?>" href="<?= $path_prefix ?>students.php" title="Hồ sơ học sinh">
                        <span class="nav-icon"><i class="fas fa-user-graduate"></i></span>
                        <span class="nav-label">Hồ sơ học sinh</span>
                    </a>
                <?php endif; ?>
                <a class="nav-link <?= ($current_page == 'attendance.php') ? 'active' : '' ?>" href="<?= $path_prefix ?>attendance.php" title="Điểm danh">
                    <span class="nav-icon"><i class="fas fa-clipboard-check"></i></span>
                    <span class="nav-label">Điểm danh</span>
                </a>
                <a class="nav-link <?= ($current_page == 'schedule.php') ? 'active' : '' ?>" href="<?= $path_prefix ?>schedule.php" title="Thời khóa biểu">
                    <span class="nav-icon"><i class="fas fa-calendar-days"></i></span>
                    <span class="nav-label">Thời khóa biểu</span>
                </a>
                <a class="nav-link <?= $is_grade_active ? 'active' : '' ?>" href="<?= $grade_path ?>grade_subject.php" title="Sổ đánh giá học sinh">
                    <span class="nav-icon"><i class="fas fa-book-open"></i></span>
                    <span class="nav-label">Sổ đánh giá HS</span>
                </a>
                <?php if ($is_chu_nhiem): ?>
                    <a class="nav-link <?= ($current_page == 'transcript.php') ? 'active' : '' ?>" href="<?= $path_prefix ?>transcript.php" title="Học bạ">
                        <span class="nav-icon"><i class="fas fa-file-lines"></i></span>
                        <span class="nav-label">Học bạ</span>
                    </a>
                <?php endif; ?>
                <a class="nav-link <?= ($current_page == 'leave_request.php') ? 'active' : '' ?>" href="<?= $path_prefix ?>leave_request.php" title="Xin nghỉ phép">
                    <span class="nav-icon"><i class="fas fa-envelope-open-text"></i></span>
                    <span class="nav-label">Xin nghỉ phép</span>
                </a>
            <?php elseif ($user_role === 'HS'): ?>
                <a class="nav-link <?= ($current_page == 'schedule_student.php') ? 'active' : '' ?>" href="<?= $path_prefix ?>schedule_student.php" title="Thời khóa biểu">
                    <span class="nav-icon"><i class="fas fa-calendar-days"></i></span>
                    <span class="nav-label">Thời khóa biểu</span>
                </a>
                <a class="nav-link <?= ($current_page == 'results.php') ? 'active' : '' ?>" href="<?= $path_prefix ?>results.php" title="Kết quả học tập">
                    <span class="nav-icon"><i class="fas fa-chart-column"></i></span>
                    <span class="nav-label">Kết quả học tập</span>
                </a>
            <?php endif; ?>

            <a class="nav-link <?= ($current_page == 'reports.php' || $current_page == 'report_compare.php') ? 'active' : '' ?>" href="<?= $path_prefix ?>reports.php" title="Thống kê tình hình lớp">
                <span class="nav-icon"><i class="fas fa-chart-pie"></i></span>
                <span class="nav-label">Thống kê</span>
            </a>
            <a class="nav-link <?= ($current_page == 'notifications.php') ? 'active' : '' ?>" href="<?= $path_prefix ?>notifications.php" title="Thông báo">
                <span class="nav-icon"><i class="fas fa-bell"></i></span>
                <span class="nav-label">Thông báo</span>
            </a>
        </nav>
    </div>
</aside>