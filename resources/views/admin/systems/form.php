<?php

declare(strict_types=1);

$val = static function (string $key, string $default = '') use ($system): string {
    $value = old($key, $system[$key] ?? $default);

    return e(is_scalar($value) ? (string) $value : $default);
};

$status = (string) old('system_status', $system['system_status'] ?? 'ACTIVE');
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1><?= e($title) ?></h1>
    </div>
    <a class="btn" href="<?= e(url('admin/systems')) ?>">Cancel</a>
</div>

<?php require BASE_PATH . '/resources/views/admin/partials/nav.php'; ?>

<form class="form card" method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>

    <div class="form-grid">
        <label class="field">
            <span>System name</span>
            <input type="text" name="system_name" maxlength="100" required value="<?= $val('system_name') ?>">
        </label>

        <label class="field">
            <span>Owner department</span>
            <input type="text" name="owner_department" maxlength="100" value="<?= $val('owner_department') ?>">
        </label>

        <label class="field">
            <span>Status</span>
            <select name="system_status">
                <?php foreach (['ACTIVE', 'INACTIVE', 'MAINTENANCE'] as $option): ?>
                    <option value="<?= e($option) ?>"<?= $status === $option ? ' selected' : '' ?>>
                        <?= e(ucfirst(strtolower($option))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="field">
            <span>GitHub link</span>
            <input type="url" name="system_github_link" maxlength="255" value="<?= $val('system_github_link') ?>">
        </label>
    </div>

    <label class="field">
        <span>Description</span>
        <textarea name="system_description" rows="4" maxlength="500"><?= $val('system_description') ?></textarea>
        <span class="field__hint">Up to 500 characters.</span>
    </label>

    <div class="actions">
        <button class="btn btn--primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create system' ?></button>
        <a class="btn" href="<?= e(url('admin/systems')) ?>">Cancel</a>
    </div>
</form>
