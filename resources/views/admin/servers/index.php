<?php

declare(strict_types=1);
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>Servers</h1>
        <p class="muted"><?= e((string) count($servers)) ?> server<?= count($servers) === 1 ? '' : 's' ?></p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('admin/servers/create')) ?>">Add server</a>
</div>

<?php require BASE_PATH . '/resources/views/admin/partials/nav.php'; ?>

<?php if ($servers === []): ?>
    <div class="card empty-state">
        <h2>No servers yet</h2>
        <p class="muted">Register the machines that host the supported systems.</p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Hostname</th>
                    <th>IP address</th>
                    <th>Operating system</th>
                    <th>Environment</th>
                    <th>Status</th>
                    <th>Model</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($servers as $server): ?>
                    <tr>
                        <td><?= e($server['hostname']) ?></td>
                        <td class="ticket-id"><?= e($server['server_ip']) ?></td>
                        <td><?= e($server['server_os']) ?></td>
                        <td><span class="badge"><?= e($server['environment']) ?></span></td>
                        <td><?= e($server['server_status']) ?></td>
                        <td><?= e($server['server_model'] ?? '-') ?></td>
                        <td class="row-actions">
                            <a href="<?= e(url('admin/servers/' . $server['server_id'] . '/edit')) ?>">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
