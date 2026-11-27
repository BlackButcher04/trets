<?php

declare(strict_types=1);
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>Users</h1>
        <p class="muted"><?= e((string) count($users)) ?> account<?= count($users) === 1 ? '' : 's' ?></p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('admin/users/create')) ?>">Add user</a>
</div>

<?php require BASE_PATH . '/resources/views/admin/partials/nav.php'; ?>

<?php if ($users === []): ?>
    <div class="card empty-state">
        <h2>No users yet</h2>
        <p class="muted">Create the first account to get started.</p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Profile</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= e($user['name']) ?></td>
                        <td class="ticket-id"><?= e($user['username']) ?></td>
                        <td><?= e($user['email']) ?></td>
                        <td><span class="badge"><?= e($user['role']) ?></span></td>
                        <td><?= e($user['account_status']) ?></td>
                        <td class="muted">
                            <?= e($user['role'] === 'ADMIN'
                                ? ($user['admin_level'] ?? '-')
                                : ($user['company_or_dept'] ?? '-')) ?>
                        </td>
                        <td class="row-actions">
                            <a href="<?= e(url('admin/users/' . $user['user_id'] . '/edit')) ?>">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
