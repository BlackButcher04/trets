<?php

declare(strict_types=1);

$canManage = false;
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Technician</p>
        <h1>Server info</h1>
        <p class="muted">
            <?= e((string) count($servers)) ?> server<?= count($servers) === 1 ? '' : 's' ?>
            &middot; View only &mdash; an administrator manages this inventory.
        </p>
    </div>
</div>

<?php require BASE_PATH . '/resources/views/partials/servers-table.php'; ?>
