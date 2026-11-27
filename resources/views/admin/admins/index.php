<?php

declare(strict_types=1);
?>
<div class="page-head">
    <div>
        <p class="muted"><?= e((string) count($admins)) ?> administrator<?= count($admins) === 1 ? '' : 's' ?></p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('admin/admins/create')) ?>">Add admin</a>
</div>

<?php if ($admins === []): ?>
    <div class="card empty-state">
        <h2>No administrators yet</h2>
        <p class="muted">Add an administrator to help manage the system.</p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Admin level</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($admins as $admin): ?>
                    <tr>
                        <td><?= e($admin['name']) ?></td>
                        <td class="ticket-id"><?= e($admin['username']) ?></td>
                        <td><?= e($admin['email']) ?></td>
                        <td class="muted"><?= e($admin['admin_level'] ?? '-') ?></td>
                        <td><?= e($admin['account_status']) ?></td>
                        <td class="row-actions">
                            <a href="<?= e(url('admin/admins/' . $admin['user_id'] . '/edit')) ?>">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
