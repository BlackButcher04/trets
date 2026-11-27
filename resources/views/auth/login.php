<?php

declare(strict_types=1);
?>
<h1 class="auth-title">Welcome back</h1>
<p class="auth-lede">Sign in with the account your administrator created for you.</p>

<?php require BASE_PATH . '/resources/views/partials/errors.php'; ?>

<form class="form" method="post" action="<?= e(url('login')) ?>" novalidate>
    <?= csrf_field() ?>

    <label class="field">
        <span>Username</span>
        <input type="text" name="username" value="<?= e(old('username')) ?>"
               placeholder="e.g. aisyah.rahman" autocomplete="username" required autofocus>
    </label>

    <label class="field">
        <span>Password</span>
        <input type="password" name="password" autocomplete="current-password" required>
    </label>

    <div class="auth-row">
        <span></span>
        <a href="<?= e(url('forgot-password')) ?>">Forgot password?</a>
    </div>

    <button class="btn btn--primary" type="submit">Sign in</button>
</form>

<p class="auth-foot">
    Accounts are created and disabled by your administrator.<br>
    Having trouble? Contact the IT helpdesk.
</p>
