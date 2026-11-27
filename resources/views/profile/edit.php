<?php

declare(strict_types=1);

$val = static function (string $key, string $default = '') use ($account): string {
    $value = old($key, $account[$key] ?? $default);

    return e(is_scalar($value) ? (string) $value : $default);
};
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Account</p>
        <h1>My profile</h1>
    </div>
    <a class="btn" href="<?= e(url(\App\Core\Auth::home())) ?>">Back to dashboard</a>
</div>

<section class="card">
    <h2>Profile information</h2>
    <p class="muted">Your name, username and role cannot be changed here.</p>

    <form class="form" method="post" action="<?= e(url('profile')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="form-grid">
            <label class="field">
                <span>Name</span>
                <input type="text" value="<?= e($account['name']) ?>" disabled>
            </label>

            <label class="field">
                <span>Username</span>
                <input type="text" value="<?= e($account['username']) ?>" disabled>
            </label>

            <label class="field">
                <span>Role</span>
                <input type="text" value="<?= e($account['role']) ?>" disabled>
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

        <div class="actions">
            <button class="btn btn--primary" type="submit">Save profile</button>
        </div>
    </form>
</section>

<section class="card">
    <h2>Change password</h2>

    <form class="form" method="post" action="<?= e(url('profile/password')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="form-grid">
            <label class="field">
                <span>Current password</span>
                <input type="password" name="current_password" autocomplete="current-password" required>
            </label>

            <label class="field">
                <span>New password</span>
                <input type="password" name="password" autocomplete="new-password" required>
            </label>

            <label class="field">
                <span>Confirm new password</span>
                <input type="password" name="password_confirmation" autocomplete="new-password" required>
            </label>
        </div>

        <p class="field__hint">
            At least 8 characters, including one uppercase letter, one lowercase
            letter and one digit.
        </p>

        <div class="actions">
            <button class="btn btn--primary" type="submit">Update password</button>
        </div>
    </form>
</section>
