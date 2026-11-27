<?php

declare(strict_types=1);

$val = static function (string $key, string $default = '') use ($account): string {
    $value = old($key, $account[$key] ?? $default);

    return e(is_scalar($value) ? (string) $value : $default);
};

$role = (string) old('role', $account['role'] ?? 'USER');
$status = (string) old('account_status', $account['account_status'] ?? 'ACTIVE');
?>
<form class="form card" method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>

    <div class="form-section">
        <div class="form-section__head">
            <h2>Account details</h2>
            <p>Who the account belongs to and how they sign in.</p>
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
            <h2>Role and access</h2>
            <p>What this account is allowed to see and do.</p>
        </div>

        <?php if ($isEdit): ?>
            <input type="hidden" name="role" value="<?= e($role) ?>">

            <label class="field">
                <span>Role</span>
                <input type="text" value="<?= e($role) ?>" disabled>
                <span class="field__hint">The role cannot be changed after the account is created.</span>
            </label>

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
            <label class="field">
                <span>Role</span>
                <select name="role">
                    <option value="USER"<?= $role === 'USER' ? ' selected' : '' ?>>User</option>
                    <option value="ADMIN"<?= $role === 'ADMIN' ? ' selected' : '' ?>>Administrator</option>
                </select>
            </label>

            <input type="hidden" name="account_status" value="ACTIVE">
        <?php endif; ?>

        <label class="field">
            <span>Company or department</span>
            <input type="text" name="company_or_dept" maxlength="100" value="<?= $val('company_or_dept') ?>">
            <span class="field__hint">Used for user accounts.</span>
        </label>

        <label class="field">
            <span>Admin level</span>
            <input type="text" name="admin_level" maxlength="50" value="<?= $val('admin_level', 'ADMIN') ?>">
            <span class="field__hint">Used for administrator accounts.</span>
        </label>
    </div>

    <?php if (! $isEdit): ?>
        <p class="field__hint">
            A temporary password is generated and emailed to the account; the user
            must replace it at first sign-in.
        </p>
    <?php endif; ?>

    <div class="actions">
        <button class="btn btn--primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create account' ?></button>
        <a class="btn" href="<?= e(url('admin/users')) ?>">Cancel</a>
    </div>
</form>
