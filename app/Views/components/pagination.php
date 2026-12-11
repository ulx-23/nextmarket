<?php
/** @var int $page */
/** @var int $totalPages */
$currentPage = (int) ($page ?? 1);
$maxPages    = (int) ($totalPages ?? 1);
if ($maxPages <= 1) {
    return;
}
$queryParams = $_GET;
$buildUrl = static function (int $targetPage) use ($queryParams): string {
    $queryParams['page'] = $targetPage;
    return current_url() . '?' . http_build_query($queryParams);
};
?>
<nav aria-label="Navigasi halaman" class="mt-4 pt-2">
    <ul class="pagination justify-content-center align-items-center gap-1 mb-0">
        <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
            <a class="page-link rounded-3 border px-3 py-2 text-dark" href="<?= $currentPage > 1 ? esc($buildUrl($currentPage - 1), 'attr') : '#' ?>" aria-label="Sebelumnya">
                <i class="bi bi-chevron-left small"></i>
            </a>
        </li>
        <?php
        $start = max(1, $currentPage - 2);
        $end   = min($maxPages, $currentPage + 2);
        for ($i = $start; $i <= $end; $i++):
            $isActive = ($i === $currentPage);
        ?>
            <li class="page-item <?= $isActive ? 'active' : '' ?>">
                <a class="page-link rounded-3 border px-3 py-2 fw-semibold <?= $isActive ? 'bg-nm-primary border-0 text-white shadow-sm' : 'text-dark bg-white' ?>" href="<?= esc($buildUrl($i), 'attr') ?>"><?= $i ?></a>
            </li>
        <?php endfor; ?>
        <li class="page-item <?= $currentPage >= $maxPages ? 'disabled' : '' ?>">
            <a class="page-link rounded-3 border px-3 py-2 text-dark" href="<?= $currentPage < $maxPages ? esc($buildUrl($currentPage + 1), 'attr') : '#' ?>" aria-label="Berikutnya">
                <i class="bi bi-chevron-right small"></i>
            </a>
        </li>
    </ul>
</nav>
