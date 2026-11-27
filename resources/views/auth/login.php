<?php

declare(strict_types=1);
?>
<h1>Sign in</h1>
<p class="lede">Use the account issued by your administrator.</p>

<?php require BASE_PATH . '/resources/views/partials/errors.php'; ?>

<form class="form" method="post" action="<?= e(url('login')) ?>" novalidate>
    <?= csrf_field() ?>

    <label class="field">
        <span>Username</span>
        <input type="text" name="username" value="<?= e(old('username')) ?>"
               autocomplete="username" required autofocus>
    </label>

    <label class="field">
        <span>Password</span>
        <input type="password" name="password" autocomplete="current-password" required>
    </label>

    <button class="btn btn--primary btn--block" type="submit">Sign in</button>
</form>

<p class="form-foot">
    <a href="<?= e(url('forgot-password')) ?>">Forgot password?</a>
</p>
