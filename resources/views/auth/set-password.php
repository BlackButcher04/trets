<?php

declare(strict_types=1);
?>
<h1 class="auth-title">Create your new password</h1>
<p class="auth-lede">
    You signed in with a temporary password. Choose a new one to continue.
</p>

<?php require BASE_PATH . '/resources/views/partials/errors.php'; ?>

<form class="form" method="post" action="<?= e(url('password/set')) ?>" novalidate>
    <?= csrf_field() ?>

    <label class="field">
        <span>New password</span>
        <input type="password" name="password" autocomplete="new-password" required autofocus>
    </label>

    <label class="field">
        <span>Confirm new password</span>
        <input type="password" name="password_confirmation" autocomplete="new-password" required>
    </label>

    <div class="policy">
        <h2>Password policy</h2>
        <ul>
            <li>At least 8 characters</li>
            <li>One uppercase and one lowercase letter</li>
            <li>At least one number</li>
            <li>Different from the temporary password</li>
        </ul>
    </div>

    <button class="btn btn--primary" type="submit">Save password</button>
</form>

<form class="form-foot" method="post" action="<?= e(url('logout')) ?>">
    <?= csrf_field() ?>
    <button class="link-button" type="submit">Need to start over? Sign out</button>
</form>
