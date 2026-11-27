<?php

declare(strict_types=1);
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>Issue types</h1>
        <p class="muted"><?= e((string) count($issueTypes)) ?> of 20 configured</p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('admin/issue-types/create')) ?>">Add issue type</a>
</div>

<?php require BASE_PATH . '/resources/views/admin/partials/nav.php'; ?>

<?php if ($issueTypes === []): ?>
    <div class="card empty-state">
        <h2>No issue types yet</h2>
        <p class="muted">Users pick an issue type when creating a ticket.</p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Issue type</th>
                    <th>Priority</th>
                    <th>Active systems</th>
                    <th>Description</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($issueTypes as $issueType): ?>
                    <tr>
                        <td><?= e($issueType['issue_name']) ?></td>
                        <td><span class="badge"><?= e($issueType['priority_name']) ?></span></td>
                        <td><?= e((string) $issueType['active_systems']) ?></td>
                        <td class="muted"><?= e($issueType['issue_description'] ?? '-') ?></td>
                        <td class="row-actions">
                            <a href="<?= e(url('admin/issue-types/' . $issueType['issue_id'] . '/edit')) ?>">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
