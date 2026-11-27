<?php

declare(strict_types=1);
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>Deployments</h1>
        <p class="muted"><?= e((string) count($deployments)) ?> deployment<?= count($deployments) === 1 ? '' : 's' ?></p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('admin/deployments/create')) ?>">Add deployment</a>
</div>

<?php require BASE_PATH . '/resources/views/admin/partials/nav.php'; ?>

<?php if ($deployments === []): ?>
    <div class="card empty-state">
        <h2>No deployments yet</h2>
        <p class="muted">Link a system to the server that hosts it.</p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>System</th>
                    <th>Server</th>
                    <th>Type</th>
                    <th>Date</th>
                    <th>Port</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($deployments as $deployment): ?>
                    <tr>
                        <td><?= e($deployment['system_name']) ?></td>
                        <td>
                            <?= e($deployment['hostname']) ?>
                            <span class="muted">(<?= e($deployment['server_ip']) ?>)</span>
                        </td>
                        <td><?= e($deployment['deploy_type'] ?? '-') ?></td>
                        <td class="muted"><?= e($deployment['deploy_date'] ?? '-') ?></td>
                        <td class="ticket-id"><?= e($deployment['system_service_port'] ?? '-') ?></td>
                        <td class="row-actions">
                            <a href="<?= e(url('admin/deployments/' . $deployment['deployment_id'] . '/edit')) ?>">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
