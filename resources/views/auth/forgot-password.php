<?php

declare(strict_types=1);
?>
<h1>Forgot password</h1>
<p class="lede">
    Enter the email address registered to your account. A temporary password will
    be sent to it.
</p>

<?php require BASE_PATH . '/resources/views/partials/errors.php'; ?>

<form class="form" method="post" action="<?= e(url('forgot-password')) ?>" novalidate>
    <?= csrf_field() ?>

    <label class="field">
        <span>Email address</span>
        <input type="email" name="email" value="<?= e(old('email')) ?>"
               autocomplete="email" required autofocus>
    </label>

    <button class="btn btn--primary btn--block" type="submit">Send temporary password</button>
</form>

<p class="form-foot">
    <a href="<?= e(url('login')) ?>">Back to sign in</a>
</p>
