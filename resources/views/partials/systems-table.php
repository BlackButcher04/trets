<?php

declare(strict_types=1);

/**
 * Systems table shared by the admin catalogue and the technician read-only view.
 *
 * @var list<array<string, mixed>> $systems
 * @var bool $canManage
 */
$canManage = $canManage ?? false;
?>
<?php if ($systems === []): ?>
    <div class="card empty-state">
        <h2>No systems yet</h2>
        <p class="muted">Register the systems the helpdesk supports.</p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>System</th>
                    <th>Owner department</th>
                    <th>Status</th>
                    <th>Open tickets</th>
                    <th>GitHub</th>
                    <?php if ($canManage): ?>
                        <th></th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($systems as $system): ?>
                    <tr>
                        <td><?= e($system['system_name']) ?></td>
                        <td><?= e($system['owner_department'] ?? '-') ?></td>
                        <td><span class="badge"><?= e($system['system_status']) ?></span></td>
                        <td><?= e((string) $system['open_tickets']) ?></td>
                        <td class="muted">
                            <?php if (! empty($system['system_github_link'])): ?>
                                <a href="<?= e($system['system_github_link']) ?>" target="_blank" rel="noopener">Repository</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <?php if ($canManage): ?>
                            <td class="row-actions">
                                <a href="<?= e(url('admin/systems/' . $system['system_id'] . '/edit')) ?>">Edit</a>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
