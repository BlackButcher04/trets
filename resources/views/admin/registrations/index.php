<?php

declare(strict_types=1);
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>Registrations</h1>
        <p class="muted"><?= e((string) count($registrations)) ?> registration<?= count($registrations) === 1 ? '' : 's' ?></p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('admin/registrations/create')) ?>">Add registration</a>
</div>

<?php require BASE_PATH . '/resources/views/admin/partials/nav.php'; ?>

<?php if ($registrations === []): ?>
    <div class="card empty-state">
        <h2>No registrations yet</h2>
        <p class="muted">Register a user for a system so they can raise tickets against it.</p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>System</th>
                    <th>Status</th>
                    <th>Registered at</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($registrations as $registration): ?>
                    <tr>
                        <td>
                            <?= e($registration['user_name']) ?>
                            <span class="muted">(<?= e($registration['username']) ?>)</span>
                        </td>
                        <td><?= e($registration['system_name']) ?></td>
                        <td><span class="badge"><?= e($registration['register_status']) ?></span></td>
                        <td class="muted"><?= e(format_datetime($registration['registered_at'])) ?></td>
                        <td class="row-actions">
                            <a href="<?= e(url('admin/registrations/' . $registration['register_id'] . '/edit')) ?>">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
