<?php

declare(strict_types=1);

/** @var string $content */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Sign in') ?> &middot; <?= e(config('app.name', 'TRETS')) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-body">
<main class="auth-shell">
    <div class="auth-brand">
        <span class="brand__mark" aria-hidden="true">T</span>
        <span class="brand__text"><?= e(config('app.name', 'TRETS')) ?></span>
    </div>

    <div class="auth-card">
        <?php require BASE_PATH . '/resources/views/partials/flash.php'; ?>
        <?= $content ?>
    </div>

    <p class="auth-foot muted">Ticket Reporting Tracking System</p>
</main>
</body>
</html>
