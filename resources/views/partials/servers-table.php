<?php

declare(strict_types=1);

/**
 * Servers table shared by the admin inventory and the technician read-only view.
 *
 * @var list<array<string, mixed>> $servers
 * @var bool $canManage
 */
$canManage = $canManage ?? false;
?>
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
                    <?php if ($canManage): ?>
                        <th></th>
                    <?php endif; ?>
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
                        <?php if ($canManage): ?>
                            <td class="row-actions">
                                <a href="<?= e(url('admin/servers/' . $server['server_id'] . '/edit')) ?>">Edit</a>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
