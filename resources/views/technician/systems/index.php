<?php

declare(strict_types=1);

$canManage = false;
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Technician</p>
        <h1>System info</h1>
        <p class="muted">
            <?= e((string) count($systems)) ?> system<?= count($systems) === 1 ? '' : 's' ?>
            &middot; View only &mdash; an administrator manages this catalogue.
        </p>
    </div>
</div>

<?php require BASE_PATH . '/resources/views/partials/systems-table.php'; ?>
