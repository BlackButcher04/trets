<?php

declare(strict_types=1);

/** @var string $content */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? 'Home') ?> &middot; <?= e(config('app.name', 'TRETS')) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
    <div class="container site-header__inner">
        <a class="brand" href="<?= e(url('/')) ?>">
            <span class="brand__mark" aria-hidden="true">T</span>
            <span class="brand__text"><?= e(config('app.name', 'TRETS')) ?></span>
        </a>

        <nav class="site-nav" aria-label="Main">
            <?php if (\App\Core\Auth::check()): ?>
                <a href="<?= e(url(\App\Core\Auth::home())) ?>">Dashboard</a>
                <a href="<?= e(url('profile')) ?>">Profile</a>
                <form class="nav-logout" method="post" action="<?= e(url('logout')) ?>">
                    <?= csrf_field() ?>
                    <button class="nav-link" type="submit">Sign out</button>
                </form>
            <?php endif; ?>
            <a href="<?= e(url('health')) ?>">Health</a>
        </nav>
    </div>
</header>

<main id="main" class="container page">
    <?php require BASE_PATH . '/resources/views/partials/flash.php'; ?>
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container site-footer__inner">
        <p><?= e(config('app.name', 'TRETS')) ?> &middot; Ticket Reporting Tracking System</p>
        <p class="muted">Development scaffold &middot; <?= e(date('Y')) ?></p>
    </div>
</footer>

<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
