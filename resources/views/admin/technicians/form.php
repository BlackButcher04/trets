<?php

declare(strict_types=1);

$val = static function (string $key, string $default = '') use ($account): string {
    $value = old($key, $account[$key] ?? $default);

    return e(is_scalar($value) ? (string) $value : $default);
};

$status = (string) old('account_status', $account['account_status'] ?? 'ACTIVE');
$availability = (string) old('availability_status', $account['availability_status'] ?? 'AVAILABLE');
$allowedNotify = (bool) old('allowed_notify', $account['allowed_notify'] ?? false);
?>
<form class="form card" method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>

    <div class="form-section">
        <div class="form-section__head">
            <h2>Account details</h2>
            <p>Who the technician is and how they sign in.</p>
        </div>

        <label class="field">
            <span>Name</span>
            <input type="text" name="name" maxlength="100" required value="<?= $val('name') ?>">
        </label>

        <label class="field">
            <span>Username</span>
            <input type="text" name="username" maxlength="50" required value="<?= $val('username') ?>">
        </label>

        <label class="field">
            <span>Email address</span>
            <input type="email" name="email" maxlength="150" required value="<?= $val('email') ?>">
        </label>

        <label class="field">
            <span>Contact number</span>
            <input type="text" name="phone" maxlength="12" value="<?= $val('phone') ?>">
            <span class="field__hint">9 to 12 digits, optional.</span>
        </label>
    </div>

    <div class="form-section">
        <div class="form-section__head">
            <h2>Technician details</h2>
            <p>How they are reached and which work they handle.</p>
        </div>

        <label class="field">
            <span>Specialization</span>
            <input type="text" name="specialization" maxlength="100" required value="<?= $val('specialization') ?>">
        </label>

        <label class="field">
            <span>Team</span>
            <input type="text" name="team" maxlength="100" required value="<?= $val('team') ?>">
        </label>

        <label class="field">
            <span>Telegram chat ID</span>
            <input type="text" name="telegram_chat_id" maxlength="64" value="<?= $val('telegram_chat_id') ?>">
            <span class="field__hint">Needed for Telegram alerts.</span>
        </label>

        <label class="field">
            <span>Availability</span>
            <select name="availability_status">
                <?php foreach (['AVAILABLE', 'BUSY', 'ON_LEAVE'] as $option): ?>
                    <option value="<?= e($option) ?>"<?= $availability === $option ? ' selected' : '' ?>>
                        <?= e(str_replace('_', ' ', ucfirst(strtolower($option)))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <?php if ($isEdit): ?>
            <label class="field">
                <span>Account status</span>
                <select name="account_status">
                    <?php foreach (['ACTIVE', 'INACTIVE', 'LOCKED'] as $option): ?>
                        <option value="<?= e($option) ?>"<?= $status === $option ? ' selected' : '' ?>>
                            <?= e(ucfirst(strtolower($option))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php else: ?>
            <input type="hidden" name="account_status" value="ACTIVE">
        <?php endif; ?>

        <label class="checkbox">
            <input type="checkbox" name="allowed_notify" value="1"<?= $allowedNotify ? ' checked' : '' ?>>
            <span>Allowed to receive new-ticket notifications</span>
        </label>
    </div>

    <?php if (! $isEdit): ?>
        <p class="field__hint">
            A temporary password is generated and emailed to the technician; it must
            be replaced at first sign-in.
        </p>
    <?php endif; ?>

    <div class="actions">
        <button class="btn btn--primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create technician' ?></button>
        <a class="btn" href="<?= e(url('admin/technicians')) ?>">Cancel</a>
    </div>
</form>
