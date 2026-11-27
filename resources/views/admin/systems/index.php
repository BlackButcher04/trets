<?php

declare(strict_types=1);

$canManage = true;
?>
<div class="page-head">
    <div>
        <p class="muted"><?= e((string) count($systems)) ?> system<?= count($systems) === 1 ? '' : 's' ?></p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('admin/systems/create')) ?>">Add system</a>
</div>

<?php require BASE_PATH . '/resources/views/partials/systems-table.php'; ?>
