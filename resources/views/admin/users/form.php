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

    <input type="hidden" name="role" value="USER">

    <div class="form-section">
        <div class="form-section__head">
            <h2>Account details</h2>
            <p>Who the user is and how they sign in.</p>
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
            <h2>User details</h2>
            <p>Where the user works and whether the account is active.</p>
        </div>

        <label class="field">
            <span>Role</span>
            <input type="text" value="User" disabled>
            <span class="field__hint">Customer accounts only; administrators have their own page.</span>
        </label>

        <label class="field">
            <span>Company or department</span>
            <input type="text" name="company_or_dept" maxlength="100" value="<?= $val('company_or_dept') ?>">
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
            A temporary password is generated and emailed to the account; the user
            must replace it at first sign-in.
        </p>
    <?php endif; ?>

    <div class="actions">
        <button class="btn btn--primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create account' ?></button>
        <a class="btn" href="<?= e(url('admin/users')) ?>">Cancel</a>
    </div>
</form>
