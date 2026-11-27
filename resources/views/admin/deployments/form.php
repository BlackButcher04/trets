<?php

declare(strict_types=1);

$val = static function (string $key, string $default = '') use ($deployment): string {
    $value = old($key, $deployment[$key] ?? $default);

    return e(is_scalar($value) ? (string) $value : $default);
};

$systemId = (int) old('system_id', $deployment['system_id'] ?? 0);
$serverId = (int) old('server_id', $deployment['server_id'] ?? 0);
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1><?= e($title) ?></h1>
    </div>
    <a class="btn" href="<?= e(url('admin/deployments')) ?>">Cancel</a>
</div>

<?php require BASE_PATH . '/resources/views/admin/partials/nav.php'; ?>

<form class="form card" method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>

    <div class="form-grid">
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
            <span>Server</span>
            <select name="server_id" required>
                <option value="">Choose a server</option>
                <?php foreach ($servers as $server): ?>
                    <option value="<?= e((string) $server['server_id']) ?>"
                        <?= $serverId === (int) $server['server_id'] ? 'selected' : '' ?>>
                        <?= e($server['hostname']) ?> (<?= e($server['server_ip']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="field">
            <span>Deploy type</span>
            <input type="text" name="deploy_type" maxlength="50" value="<?= $val('deploy_type') ?>"
                   placeholder="Blue-Green, Rolling, Primary...">
        </label>

        <label class="field">
            <span>Deploy date</span>
            <input type="date" name="deploy_date" value="<?= $val('deploy_date') ?>">
        </label>

        <label class="field">
            <span>Service port</span>
            <input type="number" name="system_service_port" min="1" max="65535"
                   value="<?= $val('system_service_port') ?>">
        </label>
    </div>

    <div class="actions">
        <button class="btn btn--primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create deployment' ?></button>
        <a class="btn" href="<?= e(url('admin/deployments')) ?>">Cancel</a>
    </div>
</form>
