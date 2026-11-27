<?php

declare(strict_types=1);
?>
<h1>Set a new password</h1>
<p class="lede">Your temporary password must be replaced before you continue.</p>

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

    <p class="field__hint">
        At least 8 characters, including one uppercase letter, one lowercase letter
        and one digit.
    </p>

    <button class="btn btn--primary btn--block" type="submit">Save password</button>
</form>
