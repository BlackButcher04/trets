<?php

declare(strict_types=1);

$val = static function (string $key, string $default = '') use ($account): string {
    $value = old($key, $account[$key] ?? $default);

    return e(is_scalar($value) ? (string) $value : $default);
};

$status = (string) old('account_status', $account['account_status'] ?? 'ACTIVE');
?>
<form class="form card" method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>

    <input type="hidden" name="role" value="ADMIN">

    <div class="form-section">
        <div class="form-section__head">
            <h2>Account details</h2>
            <p>Who the administrator is and how they sign in.</p>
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
            <h2>Administrator details</h2>
            <p>The level this account is recorded under and whether it is active.</p>
        </div>

        <label class="field">
            <span>Role</span>
            <input type="text" value="Administrator" disabled>
            <span class="field__hint">Administrator accounts only; users and technicians have their own pages.</span>
        </label>

        <label class="field">
            <span>Admin level</span>
            <input type="text" name="admin_level" maxlength="50" required value="<?= $val('admin_level', 'ADMIN') ?>">
            <span class="field__hint">For example SUPER_ADMIN or ADMIN.</span>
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
    </div>

    <?php if (! $isEdit): ?>
        <p class="field__hint">
            A temporary password is generated and emailed to the administrator; it must
            be replaced at first sign-in.
        </p>
    <?php endif; ?>

    <div class="actions">
        <button class="btn btn--primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create administrator' ?></button>
        <a class="btn" href="<?= e(url('admin/admins')) ?>">Cancel</a>
    </div>
</form>
