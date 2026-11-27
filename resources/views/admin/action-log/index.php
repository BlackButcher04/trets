<?php

declare(strict_types=1);

$query = http_build_query($filters);
$exportBase = url('admin/action-log/download');
$exportQuery = $query !== '' ? $query . '&' : '';
$pageUrl = static function (int $target) use ($filters): string {
    return url('admin/action-log?' . http_build_query([...$filters, 'page' => $target]));
};
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>Action log</h1>
        <p class="muted"><?= e((string) $total) ?> record<?= $total === 1 ? '' : 's' ?></p>
    </div>
</div>

<?php require BASE_PATH . '/resources/views/admin/partials/nav.php'; ?>

<form class="filters" method="get" action="<?= e(url('admin/action-log')) ?>">
    <label class="field field--inline">
        <span>User</span>
        <select name="user_id">
            <option value="">All users</option>
            <?php foreach ($users as $user): ?>
                <option value="<?= e((string) $user['user_id']) ?>"
                    <?= (int) ($filters['user_id'] ?? 0) === (int) $user['user_id'] ? 'selected' : '' ?>>
                    <?= e($user['name']) ?> (<?= e($user['username']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label class="field field--inline">
        <span>Action</span>
        <select name="action_type">
            <option value="">All actions</option>
            <?php foreach ($actionTypes as $actionType): ?>
                <option value="<?= e($actionType) ?>"
                    <?= ($filters['action_type'] ?? '') === $actionType ? 'selected' : '' ?>>
                    <?= e($actionType) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label class="field field--inline">
        <span>From</span>
        <input type="date" name="date_from" value="<?= e((string) ($filters['date_from'] ?? '')) ?>">
    </label>

    <label class="field field--inline">
        <span>To</span>
        <input type="date" name="date_to" value="<?= e((string) ($filters['date_to'] ?? '')) ?>">
    </label>

    <button class="btn" type="submit">Filter</button>
    <a class="btn" href="<?= e($exportBase . '?' . $exportQuery . 'format=xls') ?>">Export Excel</a>
    <a class="btn" href="<?= e($exportBase . '?' . $exportQuery . 'format=pdf') ?>">Export PDF</a>
</form>

<?php if ($rows === []): ?>
    <div class="card empty-state">
        <h2>No action log record is available</h2>
        <p class="muted">Try a wider date range or remove the filters.</p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>User</th>
                    <th>Role</th>
                    <th>Action</th>
                    <th>Module</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="muted"><?= e(format_datetime($row['created_at'], 'd M Y, H:i:s')) ?></td>
                        <td><?= e($row['user_name'] ?? 'System') ?></td>
                        <td><span class="badge"><?= e($row['user_role_snapshot']) ?></span></td>
                        <td><?= e($row['action_type']) ?></td>
                        <td><?= e($row['module']) ?></td>
                        <td class="muted"><?= e($row['description'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?>
                <a class="pagination__link" href="<?= e($pageUrl($page - 1)) ?>">Previous</a>
            <?php endif; ?>

            <span class="pagination__link is-current">Page <?= e((string) $page) ?> of <?= e((string) $pages) ?></span>

            <?php if ($page < $pages): ?>
                <a class="pagination__link" href="<?= e($pageUrl($page + 1)) ?>">Next</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
