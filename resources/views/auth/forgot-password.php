<?php

declare(strict_types=1);
?>
<p class="eyebrow">Password reset</p>
<h1 class="auth-title">Reset your password</h1>
<p class="auth-lede">
    Enter the email address registered with your account. A temporary password
    will be sent to it.
</p>

<?php require BASE_PATH . '/resources/views/partials/errors.php'; ?>

<form class="form" method="post" action="<?= e(url('forgot-password')) ?>" novalidate>
    <?= csrf_field() ?>

    <label class="field">
        <span>Email address</span>
        <input type="email" name="email" value="<?= e(old('email')) ?>"
               placeholder="name@organisation.edu" autocomplete="email" required autofocus>
    </label>

    <button class="btn btn--primary" type="submit">Send temporary password</button>
</form>

<p class="auth-foot">
    <a href="<?= e(url('login')) ?>">&larr; Back to sign in</a>
</p>
<p class="auth-foot">
    The temporary password must be replaced at first sign-in.
</p>
