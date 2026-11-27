<?php

declare(strict_types=1);

/** @var int $page @var int $pages @var string|null $statusFilter */
if (($pages ?? 1) <= 1) {
    return;
}

$link = static function (int $target): string {
    return url('tickets?' . http_build_query(array_filter([
        'status' => $statusFilter ?? null,
        'page' => $target,
    ])));
};

$start = max(1, $page - 2);
$end = min($pages, $page + 2);
?>
<nav class="pagination" aria-label="Pagination">
    <?php if ($page > 1): ?>
        <a class="pagination__link" href="<?= e($link($page - 1)) ?>">Previous</a>
    <?php endif; ?>

    <?php if ($start > 1): ?>
        <a class="pagination__link" href="<?= e($link(1)) ?>">1</a>
        <?php if ($start > 2): ?><span class="pagination__gap">...</span><?php endif; ?>
    <?php endif; ?>

    <?php for ($target = $start; $target <= $end; $target++): ?>
        <?php if ($target === $page): ?>
            <span class="pagination__link is-current" aria-current="page"><?= e((string) $target) ?></span>
        <?php else: ?>
            <a class="pagination__link" href="<?= e($link($target)) ?>"><?= e((string) $target) ?></a>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if ($end < $pages): ?>
        <?php if ($end < $pages - 1): ?><span class="pagination__gap">...</span><?php endif; ?>
        <a class="pagination__link" href="<?= e($link($pages)) ?>"><?= e((string) $pages) ?></a>
    <?php endif; ?>

    <?php if ($page < $pages): ?>
        <a class="pagination__link" href="<?= e($link($page + 1)) ?>">Next</a>
    <?php endif; ?>
</nav>
