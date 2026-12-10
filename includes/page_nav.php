<?php
/**
 * Hiển thị tiêu đề trang kèm Breadcrumb điều hướng
 * @param string $title Tiêu đề chính của trang
 * @param array $breadcrumbs Mảng các cấp điều hướng ['Tên hiển thị' => 'link.php', 'Trang hiện tại' => '']
 */
function renderPageHeader($title, $breadcrumbs = [], $subtitle = '') {
    ?>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
        <div>
            <?php if (!empty($breadcrumbs)): ?>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0" style="font-size: 0.85rem;">
                        <?php foreach ($breadcrumbs as $label => $url): ?>
                            <?php if (!empty($url)): ?>
                                <li class="breadcrumb-item">
                                    <a href="<?= htmlspecialchars($url) ?>" class="text-decoration-none text-navy-bright">
                                        <?= htmlspecialchars($label) ?>
                                    </a>
                                </li>
                            <?php else: ?>
                                <li class="breadcrumb-item active text-muted" aria-current="page">
                                    <?= htmlspecialchars($label) ?>
                                </li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ol>
                </nav>
            <?php endif; ?>

            <h4 class="fw-bold text-navy-dark mb-0"><?= htmlspecialchars($title) ?></h4>
            <?php if (!empty($subtitle)): ?>
                <p class="text-muted small mb-0 mt-1"><?= htmlspecialchars($subtitle) ?></p>
            <?php endif; ?>
        </div>
    </div>
    <?php
}