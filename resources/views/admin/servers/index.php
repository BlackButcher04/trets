<?php

declare(strict_types=1);

$canManage = true;
?>
<div class="page-head">
    <div>
        <p class="muted"><?= e((string) count($servers)) ?> server<?= count($servers) === 1 ? '' : 's' ?></p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('admin/servers/create')) ?>">Add server</a>
</div>

<?php require BASE_PATH . '/resources/views/partials/servers-table.php'; ?>
