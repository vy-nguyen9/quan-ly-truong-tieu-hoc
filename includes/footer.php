</main> <!-- Đóng thẻ main từ header.php -->
    </div> <!-- Đóng thẻ div main-content -->
</div> <!-- Đóng thẻ div wrapper -->

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Script điều khiển chung cho toàn bộ hệ thống (Dark Mode & Sidebar) -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    // =========================================================
    // 1. ĐIỀU KHIỂN SIDEBAR THỐNG NHẤT (DESKTOP & MOBILE/ZOOM)
    // =========================================================
    const wrapper = document.querySelector('.wrapper');
    const sidebar = document.getElementById('sidebar');
    const desktopToggle = document.getElementById('sidebarToggle');
    const mobileToggle = document.getElementById('mobileSidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');
    const storageKey = 'aves_sidebar_collapsed';

    function isDesktop() {
        return window.innerWidth > 991.98;
    }

    function openMobileSidebar() {
        if (!sidebar) return;
        sidebar.classList.add('show');
        if (backdrop) backdrop.classList.add('show');
    }

    function closeMobileSidebar() {
        if (!sidebar) return;
        sidebar.classList.remove('show');
        if (backdrop) backdrop.classList.remove('show');
    }

    function syncSidebarLayout() {
        if (!wrapper) return;
        if (isDesktop()) {
            closeMobileSidebar();
            const isCollapsed = localStorage.getItem(storageKey) === 'true';
            wrapper.classList.toggle('sidebar-collapsed', isCollapsed);
        } else {
            wrapper.classList.remove('sidebar-collapsed');
        }
    }

    // Khởi tạo trạng thái ban đầu & mở lại hiệu ứng mượt
    syncSidebarLayout();
    if (wrapper) {
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                wrapper.classList.remove('no-transition');
            });
        });
    }

    // Nút mũi tên (<) trên Desktop: thu gọn / mở rộng sidebar
    if (desktopToggle && wrapper) {
        desktopToggle.addEventListener('click', function(e) {
            e.preventDefault();
            if (!isDesktop()) {
                closeMobileSidebar();
                return;
            }
            const nextState = !wrapper.classList.contains('sidebar-collapsed');
            wrapper.classList.toggle('sidebar-collapsed', nextState);
            localStorage.setItem(storageKey, String(nextState));
        });
    }

    // Nút 3 gạch (☰) ở Header khi zoom lớn / màn hình nhỏ
    if (mobileToggle && sidebar) {
        mobileToggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            if (sidebar.classList.contains('show')) {
                closeMobileSidebar();
            } else {
                openMobileSidebar();
            }
        });
    }

    // Bấm ra vùng tối bên ngoài hoặc nhấn phím ESC để đóng sidebar
    if (backdrop) {
        backdrop.addEventListener('click', closeMobileSidebar);
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('show')) {
            closeMobileSidebar();
        }
    });

    window.addEventListener('resize', syncSidebarLayout);

    // =========================================================
    // 2. ĐIỀU KHIỂN DARK MODE
    // =========================================================
    const darkModeToggle = document.getElementById('darkModeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const htmlElement = document.documentElement;

    const savedTheme = localStorage.getItem('eduprimary_theme') || 'light';
    htmlElement.setAttribute('data-bs-theme', savedTheme);
    updateThemeIcon(savedTheme);

    if (darkModeToggle) {
        darkModeToggle.addEventListener('click', function(e) {
            e.preventDefault();
            const currentTheme = htmlElement.getAttribute('data-bs-theme');
            const newTheme = (currentTheme === 'light') ? 'dark' : 'light';
            
            htmlElement.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('eduprimary_theme', newTheme);
            updateThemeIcon(newTheme);
        });
    }

    function updateThemeIcon(theme) {
        if (!themeIcon) return;
        if (theme === 'dark') {
            themeIcon.classList.remove('fa-moon', 'text-secondary');
            themeIcon.classList.add('fa-sun', 'text-warning');
            if (darkModeToggle) darkModeToggle.setAttribute('title', 'Chuyển sang chế độ sáng');
        } else {
            themeIcon.classList.remove('fa-sun', 'text-warning');
            themeIcon.classList.add('fa-moon', 'text-secondary');
            if (darkModeToggle) darkModeToggle.setAttribute('title', 'Chuyển sang chế độ tối');
        }
    }
});
</script>

</body>
</html>