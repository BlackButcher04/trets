<?php

declare(strict_types=1);

$val = static function (string $key, string $default = '') use ($issueType): string {
    $value = old($key, $issueType[$key] ?? $default);

    return e(is_scalar($value) ? (string) $value : $default);
};

$priorityId = (int) old('priority_id', $issueType['priority_id'] ?? 0);
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1><?= e($title) ?></h1>
    </div>
    <a class="btn" href="<?= e(url('admin/issue-types')) ?>">Cancel</a>
</div>

<?php require BASE_PATH . '/resources/views/admin/partials/nav.php'; ?>

<form class="form card" method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>

    <div class="form-grid">
        <label class="field">
            <span>Issue type name</span>
            <input type="text" name="issue_name" maxlength="100" required value="<?= $val('issue_name') ?>">
        </label>

        <label class="field">
            <span>Priority</span>
            <select name="priority_id">
                <option value="">Choose a priority</option>
                <?php foreach ($priorities as $priority): ?>
                    <option value="<?= e((string) $priority['priority_id']) ?>"
                        <?= $priorityId === (int) $priority['priority_id'] ? 'selected' : '' ?>>
                        <?= e($priority['priority_name']) ?> (<?= e((string) $priority['sla_hours']) ?> h SLA)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>

    <label class="field">
        <span>Description</span>
        <input type="text" name="issue_description" maxlength="255" value="<?= $val('issue_description') ?>">
        <span class="field__hint">Up to 255 characters.</span>
    </label>

    <fieldset class="fieldset">
        <legend>Systems where this issue type is available</legend>
        <?php if ($systems === []): ?>
            <p class="muted">No systems have been registered yet.</p>
        <?php else: ?>
            <div class="checkbox-grid">
                <?php foreach ($systems as $system): ?>
                    <label class="checkbox">
                        <input type="checkbox" name="systems[]"
                               value="<?= e((string) $system['system_id']) ?>"
                            <?= in_array((int) $system['system_id'], $selected, true) ? 'checked' : '' ?>>
                        <span>
                            <?= e($system['system_name']) ?>
                            (<?= e($system['system_status']) ?>)
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </fieldset>

    <div class="actions">
        <button class="btn btn--primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create issue type' ?></button>
        <a class="btn" href="<?= e(url('admin/issue-types')) ?>">Cancel</a>
    </div>
</form>
