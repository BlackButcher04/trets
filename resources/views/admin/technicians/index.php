<?php

declare(strict_types=1);
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>Technicians</h1>
        <p class="muted"><?= e((string) count($technicians)) ?> technician<?= count($technicians) === 1 ? '' : 's' ?></p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('admin/technicians/create')) ?>">Add technician</a>
</div>

<?php require BASE_PATH . '/resources/views/admin/partials/nav.php'; ?>

<?php if ($technicians === []): ?>
    <div class="card empty-state">
        <h2>No technicians yet</h2>
        <p class="muted">Add a technician so tickets can be assigned.</p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Specialization</th>
                    <th>Team</th>
                    <th>Notify</th>
                    <th>Availability</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($technicians as $technician): ?>
                    <tr>
                        <td><?= e($technician['name']) ?></td>
                        <td class="ticket-id"><?= e($technician['username']) ?></td>
                        <td><?= e($technician['specialization'] ?? '-') ?></td>
                        <td><?= e($technician['team'] ?? '-') ?></td>
                        <td><?= ! empty($technician['allowed_notify']) ? 'Allowed' : 'Muted' ?></td>
                        <td><?= e($technician['availability_status'] ?? '-') ?></td>
                        <td><?= e($technician['account_status']) ?></td>
                        <td class="row-actions">
                            <a href="<?= e(url('admin/technicians/' . $technician['user_id'] . '/edit')) ?>">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
