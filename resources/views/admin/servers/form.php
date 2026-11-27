<?php

declare(strict_types=1);

$val = static function (string $key, string $default = '') use ($server): string {
    $value = old($key, $server[$key] ?? $default);

    return e(is_scalar($value) ? (string) $value : $default);
};

$environment = (string) old('environment', $server['environment'] ?? 'PRODUCTION');
$status = (string) old('server_status', $server['server_status'] ?? 'ACTIVE');
?>
<form class="form card" method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>

    <div class="form-section">
        <div class="form-section__head">
            <h2>Server identity</h2>
            <p>Where the machine lives and how it is addressed.</p>
        </div>

        <label class="field">
            <span>Hostname</span>
            <input type="text" name="hostname" maxlength="100" required value="<?= $val('hostname') ?>">
        </label>

        <label class="field">
            <span>IP address</span>
            <input type="text" name="server_ip" maxlength="15" required value="<?= $val('server_ip') ?>">
            <span class="field__hint">IPv4, for example 10.10.0.11.</span>
        </label>

        <label class="field">
            <span>Operating system</span>
            <input type="text" name="server_os" maxlength="100" required value="<?= $val('server_os') ?>">
        </label>

        <label class="field">
            <span>Environment</span>
            <select name="environment">
                <?php foreach (['PRODUCTION', 'STAGING', 'DEVELOPMENT', 'TESTING'] as $option): ?>
                    <option value="<?= e($option) ?>"<?= $environment === $option ? ' selected' : '' ?>>
                        <?= e(ucfirst(strtolower($option))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="field">
            <span>Status</span>
            <select name="server_status">
                <?php foreach (['ACTIVE', 'MAINTENANCE', 'INACTIVE', 'DECOMMISSIONED'] as $option): ?>
                    <option value="<?= e($option) ?>"<?= $status === $option ? ' selected' : '' ?>>
                        <?= e(ucfirst(strtolower($option))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="field">
            <span>Model</span>
            <input type="text" name="server_model" maxlength="100" value="<?= $val('server_model') ?>">
        </label>
    </div>

    <div class="form-section">
        <div class="form-section__head">
            <h2>Capacity and health</h2>
            <p>Hardware summary and the status reported for each part.</p>
        </div>

        <label class="field">
            <span>CPU</span>
            <input type="text" name="server_cpu" maxlength="100" value="<?= $val('server_cpu') ?>">
        </label>

        <label class="field">
            <span>CPU status</span>
            <input type="text" name="server_cpu_status" maxlength="50" value="<?= $val('server_cpu_status') ?>">
        </label>

        <label class="field">
            <span>Memory</span>
            <input type="text" name="server_memory" maxlength="50" value="<?= $val('server_memory') ?>">
        </label>

        <label class="field">
            <span>Memory status</span>
            <input type="text" name="server_memory_status" maxlength="50" value="<?= $val('server_memory_status') ?>">
        </label>

        <label class="field">
            <span>Storage</span>
            <input type="text" name="server_storage" maxlength="50" value="<?= $val('server_storage') ?>">
        </label>

        <label class="field">
            <span>Storage status</span>
            <input type="text" name="server_storage_status" maxlength="50" value="<?= $val('server_storage_status') ?>">
        </label>

        <label class="field">
            <span>Uptime</span>
            <input type="text" name="server_uptime" maxlength="50" value="<?= $val('server_uptime') ?>">
        </label>
    </div>

    <div class="form-section">
        <div class="form-section__head">
            <h2>Remote access</h2>
            <p>Interface and vault references used by the operations team.</p>
        </div>

        <label class="field">
            <span>Network interface</span>
            <input type="text" name="server_network_interface" maxlength="50" value="<?= $val('server_network_interface') ?>">
        </label>

        <label class="field">
            <span>Remote ID</span>
            <input type="text" name="server_remote_id" maxlength="100" value="<?= $val('server_remote_id') ?>">
        </label>

        <label class="field">
            <span>Vault reference</span>
            <input type="text" name="server_remote_vault_ref" maxlength="255" value="<?= $val('server_remote_vault_ref') ?>">
        </label>
    </div>

    <div class="actions">
        <button class="btn btn--primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create server' ?></button>
        <a class="btn" href="<?= e(url('admin/servers')) ?>">Cancel</a>
    </div>
</form>
