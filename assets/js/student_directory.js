document.addEventListener('DOMContentLoaded', function () {
    const grid = document.getElementById('studentCardsGrid');
    if (!grid) return;

    const cards = Array.from(grid.querySelectorAll('article.student-profile-card'));
    const paginationList = document.getElementById('directoryPaginationList');
    const btnPrevPage = document.getElementById('btnPrevPage');
    const btnNextPage = document.getElementById('btnNextPage');
    const pageSizeSelect = document.getElementById('pageSizeSelect');

    let pageSize = pageSizeSelect ? parseInt(pageSizeSelect.value, 10) : 10;
    let currentPage = 1;
    const totalCards = cards.length;

    if (totalCards === 0 || !paginationList) return;

    function renderPage(page) {
        const totalPages = Math.max(1, Math.ceil(totalCards / pageSize));
        currentPage = Math.max(1, Math.min(page, totalPages));

        const start = (currentPage - 1) * pageSize;
        const end = start + pageSize;

        cards.forEach((card, index) => {
            card.style.display = (index >= start && index < end) ? '' : 'none';
        });

        if (btnPrevPage) btnPrevPage.disabled = (currentPage <= 1);
        if (btnNextPage) btnNextPage.disabled = (currentPage >= totalPages);

        renderPageNumbers(totalPages);
    }

    function renderPageNumbers(totalPages) {
        paginationList.innerHTML = '';

        for (let p = 1; p <= totalPages; p++) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `page-num-btn ${p === currentPage ? 'active' : ''}`;
            btn.textContent = p;
            btn.addEventListener('click', () => renderPage(p));
            paginationList.appendChild(btn);
        }
    }

    if (btnPrevPage) {
        btnPrevPage.addEventListener('click', () => {
            if (currentPage > 1) renderPage(currentPage - 1);
        });
    }

    if (btnNextPage) {
        btnNextPage.addEventListener('click', () => {
            const totalPages = Math.max(1, Math.ceil(totalCards / pageSize));
            if (currentPage < totalPages) renderPage(currentPage + 1);
        });
    }

    if (pageSizeSelect) {
        pageSizeSelect.addEventListener('change', function () {
            pageSize = parseInt(this.value, 10) || 10;
            renderPage(1);
        });
    }

    renderPage(1);
});