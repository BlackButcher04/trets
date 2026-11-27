<?php

declare(strict_types=1);

$userId = (int) old('user_id', $registration['user_id'] ?? 0);
$systemId = (int) old('system_id', $registration['system_id'] ?? 0);
$status = (string) old('register_status', $registration['register_status'] ?? 'ACTIVE');
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1><?= e($title) ?></h1>
    </div>
    <a class="btn" href="<?= e(url('admin/registrations')) ?>">Cancel</a>
</div>

<?php require BASE_PATH . '/resources/views/admin/partials/nav.php'; ?>

<form class="form card" method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>

    <div class="form-grid">
        <label class="field">
            <span>User</span>
            <select name="user_id" required>
                <option value="">Choose a user</option>
                <?php foreach ($customers as $customer): ?>
                    <option value="<?= e((string) $customer['user_id']) ?>"
                        <?= $userId === (int) $customer['user_id'] ? 'selected' : '' ?>>
                        <?= e($customer['name']) ?> (<?= e($customer['username']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="field">
            <span>System</span>
            <select name="system_id" required>
                <option value="">Choose a system</option>
                <?php foreach ($systems as $system): ?>
                    <option value="<?= e((string) $system['system_id']) ?>"
                        <?= $systemId === (int) $system['system_id'] ? 'selected' : '' ?>>
                        <?= e($system['system_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="field">
            <span>Status</span>
            <select name="register_status">
                <?php foreach (['ACTIVE', 'PENDING', 'REVOKED'] as $option): ?>
                    <option value="<?= e($option) ?>"<?= $status === $option ? ' selected' : '' ?>>
                        <?= e(ucfirst(strtolower($option))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>

    <div class="actions">
        <button class="btn btn--primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create registration' ?></button>
        <a class="btn" href="<?= e(url('admin/registrations')) ?>">Cancel</a>
    </div>
</form>
