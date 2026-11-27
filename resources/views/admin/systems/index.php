<?php

declare(strict_types=1);
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>Systems</h1>
        <p class="muted"><?= e((string) count($systems)) ?> system<?= count($systems) === 1 ? '' : 's' ?></p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('admin/systems/create')) ?>">Add system</a>
</div>

<?php require BASE_PATH . '/resources/views/admin/partials/nav.php'; ?>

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
                    <th></th>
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
                        <td class="row-actions">
                            <a href="<?= e(url('admin/systems/' . $system['system_id'] . '/edit')) ?>">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
